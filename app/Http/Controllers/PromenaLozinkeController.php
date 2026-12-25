<?php

namespace App\Http\Controllers;

use App\Concerns\PasswordValidationRules;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class PromenaLozinkeController extends Controller
{
    use PasswordValidationRules;

    public function edit(Request $request): Response|RedirectResponse
    {
        if (! $request->user()->mora_promeniti_lozinku) {
            return redirect()->route('home');
        }

        return Inertia::render('auth/PromenaLozinke', [
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        // Bez stare šifre može samo onaj ko mora da zameni privremenu.
        abort_unless($user->mora_promeniti_lozinku, 403);

        $validated = $request->validate([
            'password' => [
                ...$this->passwordRules(),
                function (string $attribute, mixed $value, Closure $fail) use ($user) {
                    if (is_string($value) && Hash::check($value, $user->password)) {
                        $fail('Nova lozinka mora da se razlikuje od privremene.');
                    }
                },
            ],
        ], [
            'password.required' => 'Unesite novu lozinku.',
            'password.confirmed' => 'Lozinke se ne poklapaju.',
            'password.min' => 'Lozinka mora imati najmanje :min karaktera.',
        ]);

        $user->forceFill([
            'password' => $validated['password'],
            'mora_promeniti_lozinku' => false,
        ])->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Lozinka je promenjena.']);

        return redirect()->route('home');
    }
}
