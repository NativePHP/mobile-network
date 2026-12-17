<?php

namespace NativePHP\Network\Exceptions;

use RuntimeException;

/**
 * The plugin's native code isn't there to answer, as the code runs
 * outside the app, or in a build made before it was registered.
 * Then, unlike mobile, a call never returns nothing quietly.
 */
class NetworkNotAvailableException extends RuntimeException
{
    public static function outsideTheApp(): self
    {
        return new self('Network::status() runs inside the app only, where the plugin\'s native code answers it. In your tests, fake it with Network::shouldReceive(\'status\').');
    }

    public static function notInThisBuild(): self
    {
        return new self('Network status is not in this build of the app, so [Network.Status] cannot run. Register Native\\Mobile\\Providers\\NetworkServiceProvider in the plugins() of your NativeServiceProvider, and build the app again.');
    }
}
