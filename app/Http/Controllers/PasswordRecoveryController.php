<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class PasswordRecoveryController
{
    public function requestForm(): View
    {
        return view('password-recovery');
    }

    public function send(Request $request): RedirectResponse
    {
        $this->normalizeEmail($request);
        $data = $request->validate(['email' => ['required', 'string', 'email', 'max:254']]);

        try {
            Cache::lock($this->lockName($data['email']), 15)->block(2, fn () => Password::sendResetLink($data));
        } catch (TransportExceptionInterface) {
            Log::warning('No se pudo enviar un correo de recuperación.');
        } catch (LockTimeoutException) {
            // Another request for this address is already being processed.
        }

        return to_route('password.request')->with('status',
            'Si el correo corresponde a una cuenta, recibirás un enlace para restablecer tu contraseña.');
    }

    public function resetForm(Request $request, string $token): View
    {
        $email = $request->query('email');
        return view('password-recovery', ['token' => $token, 'email' => is_string($email) ? $email : '']);
    }

    public function reset(Request $request): RedirectResponse
    {
        $this->normalizeEmail($request);
        $data = $request->validate([
            'token' => ['required', 'string', 'size:64', 'alpha_num:ascii'],
            'email' => ['required', 'string', 'email', 'max:254'],
            'password' => ['bail', 'required', 'string', 'min:10', 'confirmed', AuthController::passwordLength(...)],
        ]);

        try {
            $status = Cache::lock($this->lockName($data['email']), 15)->block(2, fn () =>
                DB::transaction(fn () => Password::reset($data, function (User $user, #[\SensitiveParameter] string $password): void {
                    $user->forceFill(['password' => $password])->setRememberToken(Str::random(60));
                    $user->save();
                    event(new PasswordReset($user));
                }))
            );
        } catch (LockTimeoutException) {
            $status = null;
        }

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withErrors(['email' => 'El enlace no es válido o ya venció. Puedes solicitar uno nuevo.'])
                ->withInput($request->only('email'));
        }

        $request->session()->regenerate();

        return to_route('login')->with('status', 'Tu contraseña se actualizó. Inicia sesión con la nueva.');
    }

    private function normalizeEmail(Request $request): void
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => Str::lower(trim($request->input('email')))]);
        }
    }

    private function lockName(string $email): string
    {
        return 'password-recovery:'.hash('sha256', $email);
    }
}
