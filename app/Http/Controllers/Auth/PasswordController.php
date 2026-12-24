<?php

namespace App\Http\Controllers\Auth;

use App\Access\Accounts;
use App\Http\Controllers\Controller;
use App\Models\User;
use EduKSX\Core\Auth\PasswordRules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Eigenes Passwort setzen: nach dem Einmal-Passwort Pflicht, später freiwillig. */
class PasswordController extends Controller
{
    public function edit(Request $request): Response
    {
        return Inertia::render('auth/password', ['temporary' => $this->user($request)->password_is_temporary, 'minimum' => PasswordRules::MIN_WITH_SECOND_FACTOR]);
    }

    public function update(Request $request, Accounts $accounts): RedirectResponse
    {
        $user = $this->user($request);
        $data = $request->validate([
            'current_password' => ['required', 'string', 'max:'.PasswordRules::MAX],
            'password' => ['required', 'string', 'confirmed', 'different:current_password', PasswordRules::rule(true)],
        ], ['password.different' => 'Bitte ein anderes Passwort als das bisherige wählen.', 'password.confirmed' => 'Die beiden Eingaben stimmen nicht überein.']);
        if (! Hash::check((string) $data['current_password'], $user->password)) {
            throw ValidationException::withMessages(['current_password' => 'Das bisherige Passwort stimmt nicht.']);
        }
        $accounts->changePassword($user, (string) $data['password']);
        $request->session()->regenerate(true);

        return redirect('/')->with('status', 'Ihr neues Passwort gilt ab jetzt.');
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }
}
