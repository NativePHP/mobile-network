<?php

namespace NativePHP\Network;

use NativePHP\Network\Exceptions\NetworkNotAvailableException;
use NativePHP\Network\Exceptions\NetworkStatusFailedException;
use stdClass;

class Network
{
    /**
     * Get the current network status.
     * Returns an object with:
     * - connected: bool - Whether device is connected to network
     * - type: string - Connection type (wifi, cellular, ethernet, unknown)
     * - isExpensive: bool - Whether connection is metered/cellular (iOS only)
     * - isConstrained: bool - Whether Low Data Mode is enabled (iOS only)
     *
     * @throws NetworkNotAvailableException|NetworkStatusFailedException
     */
    public function status(): object
    {
        if (! function_exists('nativephp_call')) {
            throw NetworkNotAvailableException::outsideTheApp();
        }

        $result = nativephp_call('Network.Status', '{}');

        // No answer at all means the build has no such function, unless
        // the app says it has one. Then this single call failed, and
        // the next call asks the app again, as nothing is stored.
        if (! is_string($result)) {
            if (function_exists('nativephp_can') && nativephp_can('Network.Status')) {
                throw new NetworkStatusFailedException('The app gave no answer to [Network.Status].');
            }

            throw NetworkNotAvailableException::notInThisBuild();
        }

        $decoded = json_decode($result);

        if (! $decoded instanceof stdClass) {
            throw new NetworkStatusFailedException('The app answered [Network.Status] with something that is not a network status.');
        }

        if (isset($decoded->error)) {
            throw new NetworkStatusFailedException('The app refused [Network.Status]: '.(is_string($decoded->error) ? $decoded->error : json_encode($decoded->error)));
        }

        return $decoded;
    }
}
