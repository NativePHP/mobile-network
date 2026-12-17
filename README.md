# Network Plugin for NativePHP Mobile

Network connectivity status monitoring for NativePHP Mobile applications.

## Overview

The Network API provides cross-platform network connectivity status detection, including connection type and metered status.

## Installation

```bash
composer require nativephp/mobile-network
```

## Desktop

This branch adapts the plugin for [SuperNative Desktop](https://nativephp.com/docs/desktop/3/getting-started/introduction) apps. It will change before the stable release.

### Installing on desktop

Require the `desktop` branch and register the plugin. Your app's next build includes it:

```shell
composer require nativephp/mobile-network:dev-desktop
php artisan native:plugin:register nativephp/mobile-network
```

### How desktop differs

`status()` returns the same object as on mobile, with the same four properties, and the rest of this page applies, apart from these differences.

**The namespace.** The facade is `NativePHP\Network\Facades\Network`, in place of `Native\Mobile\Facades\Network`. The service provider keeps its name, so an app's `plugins()` list does not change:

```php
use NativePHP\Network\Facades\Network;

$status = Network::status();

if ($status->connected && ! $status->isExpensive) {
    $this->syncAllData();
}
```

**It fails loudly.** Where mobile returns `null`, desktop throws. Outside your app, and in a build made before you registered the plugin, `status()` throws a `NetworkNotAvailableException`, whose message says what to do. When your app cannot answer, such as while it quits, `status()` throws a `NetworkStatusFailedException`. Both are in `NativePHP\Network\Exceptions`.

**It works from a job, an async task and a child process.** Each call goes straight to your app's native code, so `status()` answers there as it does in your app's own PHP.

**The connection type.** `type` is `wifi` or `ethernet` for those connections, and `unknown` for any other connection, or when there is none. `cellular` only appears for a cellular connection of the computer's own. `isExpensive` and `isConstrained` say how the operating system rates the connection: metered, or set to use less data.

**Testing.** Your tests run outside the app, where `status()` throws, and the helpers under [Testing](#testing), such as `withWifi()`, are mobile's. If you would like to fake the status in a test, you may use the facade's `shouldReceive()`:

```php
use NativePHP\Network\Facades\Network;

Network::shouldReceive('status')->andReturn((object) [
    'connected' => false,
    'type' => 'unknown',
    'isExpensive' => false,
    'isConstrained' => false,
]);
```

**JavaScript.** Mobile's JavaScript API is not on desktop yet. Call `Network::status()` from PHP.

## Usage

### PHP (Livewire/Blade)

```php
use Native\Mobile\Facades\Network;

// Get current network status
$status = Network::status();

if ($status->connected) {
    echo "Connected via: " . $status->type;

    if ($status->isExpensive) {
        echo " (metered connection)";
    }
} else {
    echo "No network connection";
}
```

### JavaScript (Vue/React/Inertia)

```js
import { Network } from '#nativephp';

// Get current network status
const status = await Network.status();

if (status.connected) {
    console.log(`Connected via: ${status.type}`);

    if (status.isExpensive) {
        console.log('Warning: metered connection');
    }
} else {
    console.log('No network connection');
}
```

## Response Object

The `status()` method returns an object with the following properties:

| Property | Type | Description |
|----------|------|-------------|
| `connected` | boolean | Whether device has network connectivity |
| `type` | string | Connection type: `wifi`, `cellular`, `ethernet`, or `unknown` |
| `isExpensive` | boolean | Whether connection is metered (e.g., cellular data) |
| `isConstrained` | boolean | Whether Low Data Mode is enabled (iOS only) |

## Examples

### Conditional Data Sync

```php
use Native\Mobile\Facades\Network;

public function syncData()
{
    $status = Network::status();

    if (!$status->connected) {
        // Handle no connection
        return;
    }

    if ($status->isExpensive) {
        // On cellular - sync only essential data
        $this->syncEssentialData();
    } else {
        // On WiFi - full sync
        $this->syncAllData();
    }
}
```

### JavaScript Connection Check

```js
import { Network } from '#nativephp';

async function checkBeforeDownload() {
    const status = await Network.status();

    if (!status.connected) {
        console.log('No internet connection');
        return false;
    }

    if (status.isExpensive && status.type === 'cellular') {
        console.log('On cellular data - consider warning user');
        return false;
    }

    return true;
}
```

## Platform Behavior

### Android
- Uses `ConnectivityManager` and `NetworkCapabilities`
- `isConstrained` is always `false` (not applicable)
- Requires `ACCESS_NETWORK_STATE` permission (added automatically)

### iOS
- Uses `NWPathMonitor` from Network framework
- `isConstrained` reflects Low Data Mode setting
- No special permissions required

## Testing

The plugin extends the NativePHP testing suite with network-specific helpers, so your app tests can fake connectivity and assert it was checked without knowing any bridge internals:

```php
use Native\Mobile\Testing\Native;

it('syncs everything on wifi', function () {
    Native::fakeBridge()->withWifi();

    Native::test(SyncButton::class)
        ->tap('Sync now')
        ->assertNetworkChecked();
});

it('warns instead of syncing when offline', function () {
    Native::fakeBridge()->withOffline();

    Native::test(SyncButton::class)
        ->tap('Sync now')
        ->assertSee('No connection');
});
```

### Helpers

- `withNetworkStatus(array $status = [])` — fake the raw response to `status()`. Accepts any of `connected`, `type`, `isExpensive`, `isConstrained`, `error` — the same fields the native bridge returns.
- `withWifi(array $extra = [])` — fake a connected, unmetered, unconstrained Wi-Fi status. Pass `$extra` to override individual fields.
- `withCellular(array $extra = [])` — fake a connected, metered cellular status.
- `withOffline(array $extra = [])` — fake a disconnected status (`type: 'unknown'`).
- `withError(string $error = 'Unknown error', array $extra = [])` — fake the native error path (e.g. an Android catch reporting failure to read connectivity state).
- `assertNetworkChecked()` — assert `status()` was called.

The helpers are available on `Native::fakeBridge()` and chain directly off `Native::test(...)`. They register automatically while running tests (requires a core with a macroable FakeBridge; on older cores they simply don't register).

Note that `status()` decodes the bridge's JSON response without the `true` flag, so it returns a `stdClass` object (`$status->type`), not an array — the same is true of the objects returned while faked.
