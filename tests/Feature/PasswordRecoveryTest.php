<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\ResetAccountPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordRecoveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_link_uses_the_app_address_and_can_only_be_used_once(): void
    {
        Notification::fake();
        config(['app.url' => 'http://127.0.0.1:8000']);
        $user = $this->member();
        $message = 'Si el correo corresponde a una cuenta, recibirás un enlace para restablecer tu contraseña.';

        $this->get('/entrar')->assertOk()->assertSee('¿Olvidaste tu contraseña?')->assertSee('data-auth-theme', false);
        $this->get('/recuperar-contrasena')->assertOk()->assertSee('Solicitar enlace');
        $this->post('/recuperar-contrasena', ['email' => 'nadie@example.test'])
            ->assertRedirect('/recuperar-contrasena')->assertSessionHas('status', $message);
        Notification::assertNothingSent();

        $this->post('/recuperar-contrasena', ['email' => 'ANA@example.test'])
            ->assertRedirect('/recuperar-contrasena')->assertSessionHas('status', $message);
        $notification = Notification::sent($user, ResetAccountPassword::class)->sole();
        $url = $notification->toMail($user)->actionUrl;
        $this->assertStringStartsWith('http://127.0.0.1:8000/restablecer-contrasena/', $url);
        $this->assertDatabaseMissing('password_reset_tokens', ['token' => $notification->token]);
        $this->get($url)->assertOk()->assertSee('Guardar contraseña nueva');
        $data = [
            'email' => $user->email, 'token' => $notification->token,
            'password' => 'nueva-clave-123', 'password_confirmation' => 'nueva-clave-123',
        ];
        $this->post('/restablecer-contrasena', $data)->assertRedirect('/entrar');
        $this->assertTrue(Hash::check('nueva-clave-123', $user->fresh()->password));
        $this->assertDatabaseCount('password_reset_tokens', 0);
        $this->from($url)->post('/restablecer-contrasena', $data)->assertSessionHasErrors('email');
        $this->post('/entrar', ['email' => $user->email, 'password' => 'nueva-clave-123'])->assertRedirect('/panel');
    }

    public function test_expired_token_does_not_change_a_password(): void
    {
        $user = $this->member();
        $token = Password::createToken($user);
        $this->travel(config('auth.passwords.users.expire') + 1)->minutes();

        $this->post('/restablecer-contrasena', [
            'email' => $user->email, 'token' => $token,
            'password' => 'nueva-clave-123', 'password_confirmation' => 'nueva-clave-123',
        ])->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('fixture-password', $user->fresh()->password));
    }

    private function member(): User
    {
        return User::create(['name' => 'Ana', 'email' => 'ana@example.test', 'password' => 'fixture-password']);
    }
}
