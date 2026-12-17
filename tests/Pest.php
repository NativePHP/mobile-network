<?php

use NativePHP\Network\Tests\OutsideTestCase;
use NativePHP\Network\Tests\TestCase;

// Desktop's fake runtime and helpers, which its own tests run on,
// so a call to the bridge is answered as the app would answer.
// The suite in phpunit.outside.xml runs with none of these.
if (preg_grep('/phpunit\.outside\.xml$/', $_SERVER['argv'] ?? []) === []) {
    require_once __DIR__.'/../vendor/supernative/desktop/tests/Support/runtime.php';
    require_once __DIR__.'/../vendor/supernative/desktop/tests/Support/helpers.php';
}

uses(TestCase::class)->in('Feature');
uses(OutsideTestCase::class)->in('Outside');
