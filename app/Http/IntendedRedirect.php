<?php

declare(strict_types=1);

namespace App\Http;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class IntendedRedirect
{
    /**
     * Like redirect()->intended(), but connecting an app continues with a full page load: it can end on another
     * website, where a request made by Inertia in the background cannot follow.
     */
    public static function to(string $default): Response
    {
        $intended = session()->get('url.intended');

        if (is_string($intended)
            && Route::has('passport.authorizations.authorize')
            && Str::before($intended, '?') === route('passport.authorizations.authorize')) {
            session()->forget('url.intended');

            return Inertia::location($intended);
        }

        return redirect()->intended($default);
    }
}
