// swift-tools-version:5.9
import PackageDescription

// Warnings fail the build, as in desktop's shell, which this code
// compiles into. Tools 5.9 lack a setting of their own for it,
// and a package nobody depends on may pass the flag itself.
let warningsAsErrors: [SwiftSetting] = [.unsafeFlags(["-warnings-as-errors"])]

// Only for the tests of the native code, which the shell compiles
// itself. NetworkFunctions.swift uses the shell's protocol and
// imports nothing for it, so this module gets the stand-in.
let package = Package(
    name: "NetworkPlugin",
    platforms: [.macOS(.v14)],
    targets: [
        .target(
            name: "ShellStandIn",
            path: "tests/Mac/Shell",
            swiftSettings: warningsAsErrors
        ),
        .target(
            name: "NetworkPlugin",
            dependencies: ["ShellStandIn"],
            path: "resources/ios",
            sources: ["NetworkFunctions.swift"],
            swiftSettings: warningsAsErrors + [.unsafeFlags(["-Xfrontend", "-import-module", "-Xfrontend", "ShellStandIn"])]
        ),
        .testTarget(
            name: "NetworkPluginTests",
            dependencies: ["NetworkPlugin"],
            path: "tests/Mac",
            exclude: ["Shell"],
            swiftSettings: warningsAsErrors
        ),
    ]
)
