<?php

use NativePHP\Network\Exceptions\NetworkNotAvailableException;
use NativePHP\Network\Exceptions\NetworkStatusFailedException;
use NativePHP\Network\Facades\Network;
use NativePHP\Network\Network as NetworkService;
use SuperNative\Desktop\Tests\Support\FakeRuntime;

it('asks the native code for the status with no parameters', function () {
    FakeRuntime::respondTo('Network.Status', ['connected' => true, 'type' => 'wifi', 'isExpensive' => false, 'isConstrained' => false]);

    Network::status();

    expect(FakeRuntime::$calls)->toBe([['method' => 'Network.Status', 'params' => []]]);
});

it('asks again on every call', function () {
    FakeRuntime::respondTo('Network.Status', ['connected' => true, 'type' => 'wifi', 'isExpensive' => false, 'isConstrained' => false]);

    Network::status();
    Network::status();
    Network::status();

    expect(FakeRuntime::callsTo('Network.Status'))->toHaveCount(3);
});

it('returns the status as an object with the four properties of mobile', function (array $answer) {
    FakeRuntime::respondTo('Network.Status', $answer);

    $status = Network::status();

    expect($status)->toBeInstanceOf(stdClass::class)
        ->and(get_object_vars($status))->toBe($answer);
})->with([
    'wifi' => [['connected' => true, 'type' => 'wifi', 'isExpensive' => false, 'isConstrained' => false]],
    'ethernet' => [['connected' => true, 'type' => 'ethernet', 'isExpensive' => false, 'isConstrained' => false]],
    'a metered connection' => [['connected' => true, 'type' => 'wifi', 'isExpensive' => true, 'isConstrained' => false]],
    'Low Data Mode' => [['connected' => true, 'type' => 'wifi', 'isExpensive' => false, 'isConstrained' => true]],
    'cellular' => [['connected' => true, 'type' => 'cellular', 'isExpensive' => true, 'isConstrained' => false]],
    'offline' => [['connected' => false, 'type' => 'unknown', 'isExpensive' => false, 'isConstrained' => false]],
]);

it('keeps only the properties the answer has, as mobile does', function () {
    FakeRuntime::respondVerbatimTo('Network.Status', fn () => '{"connected":true}');

    $status = Network::status();

    expect(get_object_vars($status))->toBe(['connected' => true]);
});

it('returns an object with no properties for an empty answer object', function () {
    FakeRuntime::respondVerbatimTo('Network.Status', fn () => '{}');

    expect(get_object_vars(Network::status()))->toBe([]);
});

it('resolves the facade to the one service the provider binds', function () {
    expect(Network::getFacadeRoot())->toBeInstanceOf(NetworkService::class)
        ->and(app(NetworkService::class))->toBe(app(NetworkService::class));
});

describe('failing loudly', function () {
    it('throws when the build has no native code for it', function () {
        FakeRuntime::without('Network.Status');

        expect(fn () => Network::status())->toThrow(
            NetworkNotAvailableException::class,
            'Network status is not in this build of the app, so [Network.Status] cannot run. Register Native\\Mobile\\Providers\\NetworkServiceProvider in the plugins() of your NativeServiceProvider, and build the app again.',
        );
    });

    it('throws when the native code is there but gives no answer', function () {
        FakeRuntime::respondTo('Network.Status', null);

        expect(fn () => Network::status())->toThrow(NetworkStatusFailedException::class, 'The app gave no answer to [Network.Status].');
    });

    it('throws with what the app said when it refuses the call', function () {
        FakeRuntime::respondTo('Network.Status', ['error' => 'The app is quitting.']);

        expect(fn () => Network::status())->toThrow(NetworkStatusFailedException::class, 'The app refused [Network.Status]: The app is quitting.');
    });

    it('throws for an answer that is not a status, where mobile returns null', function (string $answer) {
        FakeRuntime::respondVerbatimTo('Network.Status', fn () => $answer);

        expect(fn () => Network::status())->toThrow(
            NetworkStatusFailedException::class,
            'The app answered [Network.Status] with something that is not a network status.',
        );
    })->with([
        'an empty string' => [''],
        'the string 0' => ['0'],
        'JSON null' => ['null'],
        'malformed JSON' => ['{not valid json'],
        'a list' => ['[]'],
        'true' => ['true'],
    ]);

    it('asks again after a failure', function () {
        FakeRuntime::respondTo('Network.Status', ['error' => 'The app is quitting.']);

        expect(fn () => Network::status())->toThrow(NetworkStatusFailedException::class);

        FakeRuntime::respondTo('Network.Status', ['connected' => true, 'type' => 'ethernet', 'isExpensive' => false, 'isConstrained' => false]);

        expect(Network::status()->type)->toBe('ethernet');
    });
});

describe('from every PHP', function () {
    it('reads the status from a PHP child, a task and a job, with the one bridge call and nothing forwarded', function (Closure $as) {
        FakeRuntime::respondTo('Network.Status', ['connected' => true, 'type' => 'ethernet', 'isExpensive' => false, 'isConstrained' => false]);

        $status = $as(fn () => Network::status());

        expect($status->connected)->toBeTrue()
            ->and($status->type)->toBe('ethernet')
            ->and(array_column(FakeRuntime::$calls, 'method'))->toBe(['Network.Status']);
    })->with([
        'a PHP child' => [fn (Closure $code) => asPhpChild($code)],
        'a task' => [fn (Closure $code) => withMarks(laneMarks('task.php'), $code)],
        'a job' => [fn (Closure $code) => asJobWorker($code)],
    ]);

    it('fails as loudly in a worker as in the app', function (Closure $as) {
        FakeRuntime::without('Network.Status');

        expect(thrownBy(fn () => $as(fn () => Network::status())))->toBeInstanceOf(NetworkNotAvailableException::class);
    })->with([
        'a PHP child' => [fn (Closure $code) => asPhpChild($code)],
        'a task' => [fn (Closure $code) => withMarks(laneMarks('task.php'), $code)],
        'a job' => [fn (Closure $code) => asJobWorker($code)],
    ]);
});
