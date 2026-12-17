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

    @Test("Answers as the system's own path reads, well inside the two seconds", .timeLimit(.minutes(1)))
    func matchesThePath() async throws {
        let path = try #require(await NWPathMonitor().first { _ in true })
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
}
