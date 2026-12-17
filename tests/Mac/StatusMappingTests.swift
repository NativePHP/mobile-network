import Network
@testable import NetworkPlugin
import Testing

// A path as the status reads one, since a path of the system can't
// be made on demand. Each test names the interfaces it has, and
// how the system rates it, as a path of the system would do.
struct PathStandIn: NetworkPathReading {
    var status: NWPath.Status = .satisfied
    var interfaces: [NWInterface.InterfaceType] = []
    var isExpensive = false
    var isConstrained = false

    func usesInterfaceType(_ type: NWInterface.InterfaceType) -> Bool {
        interfaces.contains(type)
    }
}

@Suite("The answer for a path")
struct StatusMappingTests {
    @Test("Has the four keys of mobile, with their types")
    func keys() {
        let status = NetworkFunctions.status(of: PathStandIn(interfaces: [.wifi]))

        #expect(Set(status.keys) == ["connected", "type", "isExpensive", "isConstrained"])
        #expect(status["connected"] as? Bool == true)
        #expect(status["type"] as? String == "wifi")
        #expect(status["isExpensive"] as? Bool == false)
        #expect(status["isConstrained"] as? Bool == false)
    }

    @Test("Names the type of the interface the path uses", arguments: [
        (NWInterface.InterfaceType.wifi, "wifi"),
        (.wiredEthernet, "ethernet"),
        (.cellular, "cellular"),
        (.loopback, "unknown"),
        (.other, "unknown"),
    ])
    func type(interface: NWInterface.InterfaceType, type: String) {
        #expect(NetworkFunctions.status(of: PathStandIn(interfaces: [interface]))["type"] as? String == type)
    }

    @Test("Takes Wi-Fi before cellular, and cellular before Ethernet")
    func precedence() {
        #expect(NetworkFunctions.status(of: PathStandIn(interfaces: [.wiredEthernet, .wifi]))["type"] as? String == "wifi")
        #expect(NetworkFunctions.status(of: PathStandIn(interfaces: [.wiredEthernet, .cellular]))["type"] as? String == "cellular")
        #expect(NetworkFunctions.status(of: PathStandIn(interfaces: [.cellular, .wifi]))["type"] as? String == "wifi")
    }

    @Test("Is unknown for a path with no interface")
    func noInterface() {
        #expect(NetworkFunctions.status(of: PathStandIn(status: .unsatisfied))["type"] as? String == "unknown")
    }

    @Test("Counts only a satisfied path as connected", arguments: [
        (NWPath.Status.satisfied, true),
        (.unsatisfied, false),
        (.requiresConnection, false),
    ])
    func connected(status: NWPath.Status, connected: Bool) {
        #expect(NetworkFunctions.status(of: PathStandIn(status: status, interfaces: [.wifi]))["connected"] as? Bool == connected)
    }

    @Test("Passes on how the system rates the path")
    func ratings() {
        let metered = NetworkFunctions.status(of: PathStandIn(interfaces: [.wifi], isExpensive: true))
        let lowData = NetworkFunctions.status(of: PathStandIn(interfaces: [.wifi], isConstrained: true))

        #expect(metered["isExpensive"] as? Bool == true)
        #expect(metered["isConstrained"] as? Bool == false)
        #expect(lowData["isExpensive"] as? Bool == false)
        #expect(lowData["isConstrained"] as? Bool == true)
    }
}
