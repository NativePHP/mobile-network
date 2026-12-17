<?php

namespace NativePHP\Network\Exceptions;

use RuntimeException;

/**
 * The native code is there, but this call to it did not end in a
 * status, such as when the app is quitting. The message tells
 * what the app answered. The next call asks the app again.
 */
class NetworkStatusFailedException extends RuntimeException {}
