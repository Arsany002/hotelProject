<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class Admin
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // 1. First, check if the user is logged in at all
        if (Auth::check()) {

            // 2. If logged in, check if they have the 'admin' role
            if (Auth::user()->role === 'admin') {
                return $next($request);
            }

            // 3. Logged in, but NOT an admin? Redirect to home or another page
            return redirect('/')->with('error', 'You do not have admin access.');
        }

        // 4. If not logged in, redirect to login page
        return redirect()->route('login');
    }
}
