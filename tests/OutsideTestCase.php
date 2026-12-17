<?php

namespace NativePHP\Network\Tests;

use Native\Mobile\Providers\NetworkServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

/**
 * A plain Laravel app with the plugin, as an app's own tests run, with
 * no desktop runtime declared, so that the bridge to native code is
 * missing, as it is in any place outside of the app's own build.
 */
abstract class OutsideTestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [NetworkServiceProvider::class];
    }
}
