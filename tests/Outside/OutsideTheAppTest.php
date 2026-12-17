<?php

use NativePHP\Network\Exceptions\NetworkNotAvailableException;
use NativePHP\Network\Facades\Network;

it('runs with no bridge to the native code at all', function () {
    expect(function_exists('nativephp_call'))->toBeFalse();
});

it('throws outside the app, and says how to fake the call in a test', function () {
    expect(fn () => Network::status())->toThrow(
        NetworkNotAvailableException::class,
        'Network::status() runs inside the app only, where the plugin\'s native code answers it. In your tests, fake it with Network::shouldReceive(\'status\').',
    );
});

it('can be faked in an app\'s tests, as the exception says', function () {
    Network::shouldReceive('status')->once()->andReturn((object) [
        'connected' => false,
        'type' => 'unknown',
        'isExpensive' => false,
        'isConstrained' => false,
    ]);

    expect(Network::status()->connected)->toBeFalse();
});
