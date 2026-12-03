<?php

namespace EtienneScherrer\Traffic\Detection;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Tells a member from a guest without resolving the user. Resolving it logs a member with an
 * expired session back in through the "remember me" cookie, which regenerates the session: after
 * the response that deletes the session the page was rendered with, and mid-request it rotates
 * the token of the form. A remember cookie alone therefore counts as signed in.
 */
class SignedIn
{
    public static function check(Request $request): bool
    {
        $guard = Auth::guard();

        return $guard->hasUser()
            || ($request->hasSession() && $request->session()->has($guard->getName()))
            || $request->cookies->has($guard->getRecallerName());
    }
}
