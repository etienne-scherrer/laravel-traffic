<?php

use EtienneScherrer\Traffic\Detection\SignedIn;
use EtienneScherrer\Traffic\Tests\Fixtures\User;
use Illuminate\Http\Request;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use Illuminate\Support\Facades\Auth;

function requestWithSession(array $cookies = [], array $session = []): Request
{
    $request = Request::create('/', 'GET', [], $cookies);
    $store = new Store('test', new ArraySessionHandler(120));
    $store->put($session);
    $request->setLaravelSession($store);

    return $request;
}

it('counts a resolved user as signed in', function () {
    Auth::guard()->setUser(new User);

    expect(SignedIn::check(requestWithSession()))->toBeTrue();
});

it('counts a session key alone as signed in', function () {
    $request = requestWithSession(session: [Auth::guard()->getName() => 1]);

    expect(SignedIn::check($request))->toBeTrue();
});

it('counts a remember cookie alone as signed in', function () {
    $request = requestWithSession([Auth::guard()->getRecallerName() => '1|token|hash']);

    expect(SignedIn::check($request))->toBeTrue();
});

it('counts a guest as not signed in', function () {
    expect(SignedIn::check(requestWithSession()))->toBeFalse();
});

it('never resolves the user from the remember cookie', function () {
    $request = requestWithSession([Auth::guard()->getRecallerName() => '1|token|hash']);

    SignedIn::check($request);

    expect(Auth::guard()->hasUser())->toBeFalse();
});
