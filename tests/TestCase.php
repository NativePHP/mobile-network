<?php

namespace NativePHP\Network\Tests;

use Native\Mobile\Providers\NetworkServiceProvider;
use SuperNative\Desktop\Tests\TestCase as DesktopTestCase;

/**
 * Desktop's own test case, with this plugin registered, so a test boots
 * the app as desktop's tests do, and the bridge is answered from the
 * fake runtime which every test of desktop's own facades runs on.
 */
abstract class TestCase extends DesktopTestCase
{
    protected function getPackageProviders($app): array
    {
        return [...parent::getPackageProviders($app), NetworkServiceProvider::class];
    }
}
