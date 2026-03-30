<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class AutoLoginForLocalDevelopment
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('auth.bypass_enabled') || $request->user() !== null) {
            return $next($request);
        }

        $user = User::query()
            ->where('email', 'test@example.com')
            ->first();

        if (! $user) {
            $user = User::query()->first();
        }

        if (! $user) {
            $user = User::query()->create([
                'name' => 'Temporary User',
                'email' => 'test@example.com',
                'password' => Hash::make(Str::random(32)),
            ]);
        }

        Auth::guard('web')->login($user, true);
        $request->setUserResolver(static fn () => $user);

        return $next($request);
    }
}
