<?php

use EtienneScherrer\Traffic\Traffic;
use Illuminate\Http\Request;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;

function adminRequest(bool $admin): Request
{
    $request = Request::create('/');
    $store = new Store('test', new ArraySessionHandler(120));
    $store->put('admin', $admin);
    $request->setLaravelSession($store);

    return $request;
}

it('excludes a request a registered callback claims', function () {
    Traffic::excludeWhen(fn (Request $request) => $request->session()->get('admin') === true);

    expect(Traffic::isExcluded(adminRequest(true)))->toBeTrue()
        ->and(Traffic::isExcluded(adminRequest(false)))->toBeFalse();
});

it('excludes nothing without callbacks', function () {
    expect(Traffic::isExcluded(adminRequest(true)))->toBeFalse();
});
