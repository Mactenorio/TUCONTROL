<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\LoginReminders;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AuthController
{
    public function register(Request $request, LoginReminders $reminders): RedirectResponse
    {
        $this->normalizeEmail($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:254', 'unique:users'],
            'password' => ['bail', 'required', 'string', 'min:10', 'confirmed', \Closure::fromCallable([self::class, 'passwordLength'])],
            'theme' => ['nullable', Rule::in(['light', 'dark'])],
        ]);

        $user = DB::transaction(function () use ($data): User {
            $user = User::create(array_diff_key($data, ['theme' => true]));
            $this->saveTheme($user, $data['theme'] ?? null);
            $user->accounts()->create(['name' => 'Efectivo', 'kind' => 'cash']);
            foreach (['income' => ['Salario', 'Otros ingresos'], 'expense' => ['Alimentación', 'Transporte', 'Vivienda', 'Estudios', 'Otros gastos']] as $type => $names) {
                foreach ($names as $name) {
                    $user->categories()->create(compact('name', 'type'));
                }
            }
            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();
        return to_route('dashboard')->with('loginReminders', $reminders->for($user));
    }

    public function login(Request $request, LoginReminders $reminders): RedirectResponse
    {
        $this->normalizeEmail($request);
        $data = $request->validate([
            'email' => ['required', 'email', 'max:254'],
            'password' => ['bail', 'required', 'string', \Closure::fromCallable([self::class, 'passwordLength'])],
            'theme' => ['nullable', Rule::in(['light', 'dark'])],
        ]);

        if (! Auth::attempt(['email' => $data['email'], 'password' => $data['password']])) {
            return back()->withErrors(['email' => 'El correo o la contraseña no son correctos.'])->onlyInput('email', 'theme');
        }

        $request->session()->regenerate();
        $this->saveTheme($request->user(), $data['theme'] ?? null);
        return redirect()->intended(route('dashboard'))->with('loginReminders', $reminders->for($request->user()));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return to_route('login');
    }

    public static function passwordLength(string $attribute, string $value, \Closure $fail): void
    {
        if (strlen($value) > 72 || str_contains($value, "\0")) {
            $fail('La contraseña supera el límite de 72 bytes o contiene un carácter no válido.');
        }
    }

    private function saveTheme(User $user, ?string $theme): void
    {
        if ($theme !== null && $theme !== $user->theme) {
            $user->forceFill(compact('theme'))->save();
        }
    }

    private function normalizeEmail(Request $request): void
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => Str::lower(trim($request->input('email')))]);
        }
    }
}
