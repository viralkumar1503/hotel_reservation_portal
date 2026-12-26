<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Session\NullSessionHandler;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets a background request read the session without saving it.
 *
 * Chat polls while other pages are in use. If those polls saved the session
 * they could swallow a flash message, overwrite a hotel switch made at the
 * same moment, or keep an idle user signed in past the session lifetime.
 */
class KeepSessionUntouched
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->hasSession()) {
            $request->session()->setHandler(new NullSessionHandler);
        }

        return $next($request);
    }
}
