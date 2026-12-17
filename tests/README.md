# Tests

```bash
composer test        # every suite
composer test:php    # Pest, the plugin's PHP
composer test:mac    # Swift Testing, the native code
```

`composer test` stops at the first suite that fails.

## Formatting and static analysis

```bash
composer qa           # format, analyse, test

composer format:php   # Pint, the Laravel preset
composer format:mac   # swiftlint --fix
composer analyse:php  # PHPStan with larastan, level 5, over src/
composer analyse:mac  # SwiftLint strictly, then a build with Swift warnings as errors
```

Keep a branch green on `composer qa`.

`.githooks/pre-push` runs the same checks without the formatting, so a push cannot rewrite your tree under you. A fresh clone opts in with `git config core.hooksPath .githooks`, and `git push --no-verify` skips it.

SwiftLint comes from Homebrew, not composer. Run `brew bundle`. `.swiftlint.yml` holds desktop's rules, as the plugin's Swift compiles into desktop's shell.

The plugin requires `supernative/desktop`, which is not on Packagist yet, and neither is its core. Copy `composer.json` to `composer.local.json`, add path repositories for your checkouts of the two, and install with `COMPOSER=composer.local.json composer update`. Git ignores both the file and its lock.

## `Feature/` and `Outside/`: the plugin's PHP

`composer test:php` runs two Pest suites, one after the other, as they cannot share a process.

`Feature/` runs on desktop's own test case, fake runtime and helpers, read from `vendor/supernative/desktop/tests`, so the fake runtime answers `Network.Status` as the app would. The suite covers the status and its four properties, each way a call fails loudly, a call from a PHP child, a task and a job, and the manifest and package as desktop reads them.

`Outside/`, in `phpunit.outside.xml`, runs as an app's own tests do: a plain Testbench app with no runtime, where `Network::status()` throws, and `Network::shouldReceive()` fakes it.

## `Mac/`: the native code

Swift Testing, through `swift test`. `Package.swift` builds `resources/ios/NetworkFunctions.swift`, the file the shell compiles, with `Mac/Shell/BridgeFunction.swift` standing in for the shell's protocol. The shell compiles the sources itself and never reads `Package.swift`.

`StatusMappingTests` hands the status a stand-in for a path, as a path of the system has no public initialiser. `StatusOnThisMacTests` calls `Network.Status` itself, on the network of the Mac it runs on. It shows nothing, asks for nothing, and passes online or offline.
