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
    @Test("Has the four keys of mobile")
    func keys() {
        #expect(Set(NetworkFunctions.status(of: PathStandIn()).keys) == ["connected", "type", "isExpensive", "isConstrained"])
    }

    @Test("Names the interface the path uses, Wi-Fi before cellular, and cellular before Ethernet", arguments: [
        ([NWInterface.InterfaceType.wifi], "wifi"),
        ([.wiredEthernet], "ethernet"),
        ([.cellular], "cellular"),
        ([.loopback], "unknown"),
        ([.other], "unknown"),
        ([], "unknown"),
        ([.wiredEthernet, .wifi], "wifi"),
        ([.wiredEthernet, .cellular], "cellular"),
        ([.cellular, .wifi], "wifi"),
    ])
    func type(interfaces: [NWInterface.InterfaceType], type: String) {
        #expect(NetworkFunctions.status(of: PathStandIn(interfaces: interfaces))["type"] as? String == type)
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
