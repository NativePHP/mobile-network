import Foundation
import Network
@testable import NetworkPlugin
import Testing

// The bridge function itself, as the shell calls it, on this Mac's
// own network. It shows nothing and asks nothing, and it passes
// whether the Mac is online or not, as a test can't know it.
@Suite("Network.Status on this Mac")
struct StatusOnThisMacTests {
    @Test("Answers with the four keys of mobile, with their types")
    func shape() throws {
        let status = try NetworkFunctions.Status().execute(parameters: [:])

        #expect(Set(status.keys) == ["connected", "type", "isExpensive", "isConstrained"])
        #expect(status["connected"] is Bool)
        #expect(status["isExpensive"] is Bool)
        #expect(status["isConstrained"] is Bool)
        #expect(["wifi", "ethernet", "cellular", "unknown"].contains(status["type"] as? String ?? ""))
    }

    @Test("Answers as the system's own path reads, well inside the two seconds")
    func matchesThePath() throws {
        let path = try #require(currentPath())
        let started = Date()
        let status = try NetworkFunctions.Status().execute(parameters: [:])

        #expect(Date().timeIntervalSince(started) < 1.5)
        #expect(status["connected"] as? Bool == (path.status == .satisfied))
        #expect(status["type"] as? String == NetworkFunctions.status(of: path)["type"] as? String)
        #expect(status["isExpensive"] as? Bool == path.isExpensive)
        #expect(status["isConstrained"] as? Bool == path.isConstrained)
    }

    @Test("Ignores any parameters, as mobile sends none")
    func parameters() throws {
        let status = try NetworkFunctions.Status().execute(parameters: ["surface": 3, "anything": "else"])

        #expect(Set(status.keys) == ["connected", "type", "isExpensive", "isConstrained"])
    }

    /// The first path that a monitor of the test's own reports, or nil
    /// when none arrives in two seconds, which is the time the code
    /// under test waits for its own monitor, before it gives up.
    private func currentPath() -> NWPath? {
        let monitor = NWPathMonitor()
        let arrived = DispatchSemaphore(value: 0)
        let box = PathBox()

        monitor.pathUpdateHandler = { path in
            box.set(path)
            arrived.signal()
        }

        monitor.start(queue: DispatchQueue(label: "NetworkPluginTests"))
        _ = arrived.wait(timeout: .now() + 2.0)
        monitor.cancel()

        return box.get()
    }
}

/// Holds the path the monitor's queue hands over, so the test's own
/// thread may read it once the wait is over, as both of them may
/// touch it at the same time when the path arrives very late.
private final class PathBox: @unchecked Sendable {
    private let lock = NSLock()
    private var path: NWPath?

    func set(_ path: NWPath) {
        lock.withLock { self.path = self.path ?? path }
    }

    func get() -> NWPath? {
        lock.withLock { path }
    }
}
