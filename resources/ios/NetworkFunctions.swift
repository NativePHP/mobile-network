import Foundation
import Network

// MARK: - Network Function Namespace

/// Functions related to network connectivity monitoring
/// Namespace: "Network.*"
enum NetworkFunctions {

    // MARK: - Network.Status

    /// Get the current network connection status
    /// Parameters: None
    /// Returns:
    ///   - connected: boolean - Whether device has network connectivity
    ///   - type: string - Connection type (wifi, cellular, ethernet, unknown)
    ///   - isExpensive: boolean - Whether connection is metered/cellular
    ///   - isConstrained: boolean - Whether Low Data Mode is enabled
    class Status: BridgeFunction {
        func execute(parameters: [String: Any]) throws -> [String: Any] {
            let monitor = NWPathMonitor()
            let semaphore = DispatchSemaphore(value: 0)
            var result: [String: Any] = [
                "connected": false,
                "type": "unknown",
                "isExpensive": false,
                "isConstrained": false
            ]

            monitor.pathUpdateHandler = { path in
                result = NetworkFunctions.status(of: path)

                semaphore.signal()
            }

            let queue = DispatchQueue(label: "NetworkMonitor")
            monitor.start(queue: queue)

            // Wait for the first update (with timeout)
            _ = semaphore.wait(timeout: .now() + 2.0)
            monitor.cancel()

            return result
        }
    }

    // The answer for one path, apart from the monitor, so that a test
    // may hand it a stand-in, as a path has no public initialiser.
    // Wi-Fi goes before cellular, and cellular before Ethernet.
    static func status(of path: NetworkPathReading) -> [String: Any] {
        // Determine connection type
        var connectionType = "unknown"
        if path.usesInterfaceType(.wifi) {
            connectionType = "wifi"
        } else if path.usesInterfaceType(.cellular) {
            connectionType = "cellular"
        } else if path.usesInterfaceType(.wiredEthernet) {
            connectionType = "ethernet"
        }

        return [
            "connected": path.status == .satisfied,
            "type": connectionType,
            "isExpensive": path.isExpensive,
            "isConstrained": path.isConstrained
        ]
    }
}

// What the status reads of a path. A path of the system has all of
// it, and a test gives its own stand-ins the same four members,
// to check the answers for paths that it cannot make itself.
protocol NetworkPathReading {
    var status: NWPath.Status { get }
    var isExpensive: Bool { get }
    var isConstrained: Bool { get }
    func usesInterfaceType(_ type: NWInterface.InterfaceType) -> Bool
}

extension NWPath: NetworkPathReading {}
