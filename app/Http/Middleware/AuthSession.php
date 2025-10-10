<?php

namespace App\Http\Middleware;

use Closure, Session;

class AuthSession
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        if (Session::has('id')) {            
            return $next($request);
        } else {
            Session::flush();
            return redirect('/');
        }
    }
}
