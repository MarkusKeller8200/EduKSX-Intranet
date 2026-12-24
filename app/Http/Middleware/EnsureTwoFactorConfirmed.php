<?php

namespace App\Http\Middleware;

use App\Auth\TwoFactor;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Zugang nur mit aktivem Konto, in dieser Sitzung bestätigtem zweitem Faktor und eigenem Passwort; sonst endet die Sitzung. */
final class EnsureTwoFactorConfirmed
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user instanceof User && $user->isActive() && $user->hasTwoFactor() && $request->session()->has(TwoFactor::SESSION_CONFIRMED)) {
            // Mit dem Einmal-Passwort geht es nur bis zum eigenen Passwort
            if ($user->password_is_temporary && ! $request->routeIs('password', 'password.update', 'two-factor.codes', 'logout')) {
                return $request->expectsJson() ? response()->json(['message' => 'Bitte zuerst ein eigenes Passwort setzen.'], 403) : redirect()->route('password');
            }

            return $next($request);
        }
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $request->expectsJson() ? response()->json(['message' => 'Anmeldung mit zweitem Faktor nötig.'], 401) : redirect('/anmelden');
    }
}
