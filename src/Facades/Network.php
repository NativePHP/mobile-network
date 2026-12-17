<?php

namespace NativePHP\Network\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static object status()
 *
 * @see \NativePHP\Network\Network
 */
class Network extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \NativePHP\Network\Network::class;
    }
}
