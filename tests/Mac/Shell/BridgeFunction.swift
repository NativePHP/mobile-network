// The protocol of desktop's shell, which a bridge function conforms
// to, as the shell declares it, so that the native code compiles
// and runs in this package's tests, without the shell around.
public protocol BridgeFunction {
    func execute(parameters: [String: Any]) throws -> [String: Any]
}
