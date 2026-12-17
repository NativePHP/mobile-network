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
     * - isExpensive: bool - Whether connection is metered/cellular
     * - isConstrained: bool - Whether Low Data Mode is enabled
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
                throw NetworkStatusFailedException::noAnswer();
            }

            throw NetworkNotAvailableException::notInThisBuild();
        }

        $decoded = json_decode($result);

        if (! $decoded instanceof stdClass) {
            throw NetworkStatusFailedException::notAStatus();
        }

        // The app refuses in mobile's shape, a status of "error" with
        // a message, or in desktop's shorter shape, that names its
        // reason under one "error" key, which is checked below.
        if (($decoded->status ?? null) === 'error') {
            throw NetworkStatusFailedException::refused($decoded->message ?? $decoded->code ?? 'no reason given');
        }

        if (isset($decoded->error)) {
            throw NetworkStatusFailedException::refused($decoded->error);
        }

        return $decoded;
    }
}
