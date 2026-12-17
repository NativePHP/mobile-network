<?php

use Illuminate\Filesystem\Filesystem;
use Native\Mobile\Providers\NetworkServiceProvider;
use SuperNative\Desktop\Internal\Plugin\Plugin;
use SuperNative\Desktop\Internal\Plugin\PluginDiscovery;

beforeEach(function () {
    $this->pluginPath = dirname(__DIR__, 2);
    $this->manifest = json_decode(file_get_contents($this->pluginPath.'/nativephp.json'), true, flags: JSON_THROW_ON_ERROR);
    $this->composer = json_decode(file_get_contents($this->pluginPath.'/composer.json'), true, flags: JSON_THROW_ON_ERROR);
});

describe('the manifest', function () {
    it('keeps the namespace, the bridge function and the phone sections of mobile', function () {
        expect($this->manifest['namespace'])->toBe('Network')
            ->and($this->manifest['bridge_functions'])->toBe([[
                'name' => 'Network.Status',
                'android' => 'com.nativephp.network.NetworkFunctions.Status',
                'ios' => 'NetworkFunctions.Status',
                'description' => 'Get the current network connection status',
            ]])
            ->and($this->manifest['android']['permissions'])->toBe(['android.permission.ACCESS_NETWORK_STATE'])
            ->and($this->manifest['ios']['info_plist'])->toBe([])
            ->and($this->manifest['events'])->toBe([]);
    });

    it('compiles the iOS Swift for desktop, as desktop reads the section', function () {
        $plugin = new Plugin('nativephp/mobile-network', 'dev-desktop', $this->pluginPath, $this->manifest, 'macos');

        expect($plugin->sourceRoot())->toBe($this->pluginPath.'/resources/ios')
            ->and($plugin->declaredSources())->toBe(['NetworkFunctions.swift'])
            ->and($plugin->infoPlist())->toBe([])
            ->and($plugin->components())->toBe([])
            ->and(array_column($plugin->bridgeFunctions(), 'ios', 'name'))->toBe(['Network.Status' => 'NetworkFunctions.Status']);

        foreach ($plugin->declaredSources() as $source) {
            expect($plugin->sourceRoot().'/'.$source)->toBeFile();
        }
    });

    it('has a class in the Swift for each bridge function', function () {
        $swift = file_get_contents($this->pluginPath.'/resources/ios/NetworkFunctions.swift');

        expect($swift)->toContain('enum NetworkFunctions')
            ->and($swift)->toContain('class Status: BridgeFunction');
    });

    it('reads its facade from the new namespace in the SuperNative values', function () {
        expect(array_column($this->manifest['supernative']['values'], 'read'))->toBe([
            '\\NativePHP\\Network\\Facades\\Network::status()?->connected',
            '\\NativePHP\\Network\\Facades\\Network::status()?->type',
        ])->and($this->manifest['supernative']['provider'])->toBe(NetworkServiceProvider::class);
    });
});

describe('the package', function () {
    it('requires desktop and not mobile, which desktop conflicts with', function () {
        expect($this->composer['type'])->toBe('nativephp-plugin')
            ->and($this->composer['require'])->toHaveKey('supernative/desktop')
            ->and($this->composer['require'])->not->toHaveKey('nativephp/mobile');
    });

    it('keeps the provider name of mobile, so an app\'s plugins() list still finds it', function () {
        expect($this->composer['extra']['laravel']['providers'])->toBe([NetworkServiceProvider::class])
            ->and((new ReflectionClass(NetworkServiceProvider::class))->getFileName())->toBe($this->pluginPath.'/src/NetworkServiceProvider.php');
    });

    it('is found by its package name, which native:plugin:register takes', function () {
        $app = sys_get_temp_dir().'/network-plugin-app-'.bin2hex(random_bytes(4));
        $this->beforeApplicationDestroyed(fn () => (new Filesystem)->deleteDirectory($app));

        mkdir($app.'/vendor/composer', recursive: true);

        // Composer writes the path from vendor/composer, as it does for a
        // path repository, so the walk goes up to the root of the disk
        // first, and then down from there to the plugin's checkout.
        $up = str_repeat('../', substr_count(realpath($app.'/vendor/composer'), '/'));

        file_put_contents($app.'/vendor/composer/installed.json', json_encode(['packages' => [[
            ...$this->composer,
            'version' => 'dev-desktop',
            'install-path' => $up.ltrim($this->pluginPath, '/'),
        ]]]));

        $discovery = new PluginDiscovery(new Filesystem, $app, 'macos');

        expect($discovery->providerFor('nativephp/mobile-network'))->toBe(NetworkServiceProvider::class)
            ->and(array_map(fn (Plugin $plugin) => $plugin->name, $discovery->discoverAll()))->toBe(['nativephp/mobile-network']);
    });
});
