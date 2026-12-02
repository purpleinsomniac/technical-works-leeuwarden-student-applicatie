<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    // Toon het formulier direct, zodat fout- en succesmeldingen bewaard blijven.
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials)) {
            // Bewaar bij een mislukte poging alleen het ingevulde e-mailadres.
            return back()
                ->withErrors(['email' => 'Deze inloggegevens zijn niet juist.'])
                ->onlyInput('email');
        }

        // Geef de gebruiker na het inloggen een nieuw sessienummer.
        $request->session()->regenerate();

        return redirect()->route('home');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
