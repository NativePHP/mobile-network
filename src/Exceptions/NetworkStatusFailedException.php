<?php

namespace NativePHP\Network\Exceptions;

use RuntimeException;

/**
 * The native code is there, but this call to it did not end in a
 * status, such as when the app is quitting. The message tells
 * what the app answered. The next call asks the app again.
 */
class NetworkStatusFailedException extends RuntimeException
{
    public static function noAnswer(): self
    {
        return new self('The app gave no answer to [Network.Status].');
    }

    public static function notAStatus(): self
    {
        return new self('The app answered [Network.Status] with something that is not a network status.');
    }

    public static function refused(mixed $error): self
    {
        $reason = is_string($error) ? $error : json_encode($error);

        return new self('The app refused [Network.Status]: '.$reason);
    }
}
