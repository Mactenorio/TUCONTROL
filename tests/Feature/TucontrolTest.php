<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TucontrolTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_login_and_role_guard(): void
    {
        $this->get('/panel')->assertRedirect('/entrar');
        $user = $this->register('ana');
        $this->assertSame('member', $user->role);
        $this->assertTrue(Hash::check('clave-local-123', $user->password));
        $this->assertCount(1, $user->accounts);
        $this->get('/administracion')->assertForbidden();
        $this->post('/salir')->assertRedirect('/entrar');
        $this->assertGuest();

        $this->post('/entrar', ['email' => 'ANA@example.test', 'password' => 'incorrecta'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/entrar', ['email' => 'ANA@example.test', 'password' => 'clave-local-123'])
            ->assertRedirect('/panel');
        $this->assertSame(0, $this->artisan('tucontrol:admin', ['email' => $user->email]));
        $this->actingAs($user->fresh())->get('/administracion')->assertOk();
    }

    public function test_theme_selected_during_login_is_saved_to_the_account(): void
    {
        $user = $this->register('ana');
        $this->post('/salir');
        $this->post('/entrar', [
            'email' => $user->email, 'password' => 'incorrecta', 'theme' => 'dark',
        ])->assertSessionHasErrors('email');
        $this->assertSame('light', $user->fresh()->theme);

        $credentials = ['email' => $user->email, 'password' => 'clave-local-123'];
        $this->post('/entrar', $credentials + ['theme' => 'dark'])->assertRedirect('/panel');
        $this->get('/panel')->assertOk()
            ->assertSee('data-bs-theme="dark"', false)->assertSee('role="switch"', false)
            ->assertSee('aria-checked="true"', false);
        $this->assertSame('dark', $user->fresh()->theme);

        $this->post('/salir');
        $this->post('/entrar', $credentials)->assertRedirect('/panel');
        $this->get('/panel')->assertOk()->assertSee('data-bs-theme="dark"', false);
    }

    public function test_dashboard_sums_movements_and_persists_theme(): void
    {
        $user = $this->register('ana');
        $this->post('/cuentas', ['name' => 'Banco de prueba', 'kind' => 'bank'])->assertRedirect('/panel');
        $this->assertDatabaseHas('accounts', ['user_id' => $user->id, 'name' => 'Banco de prueba']);
        $this->post('/movimientos', $this->movement($user, 'expense', '180,50'))->assertRedirect('/panel');
        $this->post('/movimientos', $this->movement($user, 'income', '1000'))->assertRedirect('/panel');
        $this->assertDatabaseHas('movements', ['user_id' => $user->id, 'amount_cents' => 18050]);
        $this->post('/tema', ['theme' => 'dark'])->assertRedirect();
        $this->get('/panel')->assertOk()->assertSee('L 819.50')->assertSee('L 180.50')
            ->assertSee('L 1,000.00')->assertSee('Ver los saldos en las tarjetas de crédito')->assertSee('data-bs-theme="dark"', false);
        $this->assertSame('dark', $user->fresh()->theme);
    }

    public function test_accounts_and_movements_are_private_even_from_admins(): void
    {
        $ana = $this->register('ana');
        $this->post('/movimientos', $this->movement($ana, 'expense', '321.04'))->assertRedirect('/panel');
        $this->post('/salir');
        $luis = $this->register('luis');
        $luis->forceFill(['role' => 'admin'])->save();
        $this->actingAs($luis)->get('/panel')->assertOk()->assertDontSee('321.04');

        $this->post('/movimientos', $this->movement($ana, 'expense', '100'))
            ->assertSessionHasErrors(['account_id', 'category_id']);
        $invalid = $this->movement($luis, 'income', '0.00');
        $invalid['type'] = 'expense';
        $this->post('/movimientos', $invalid)->assertSessionHasErrors(['category_id', 'amount']);
        $this->assertDatabaseCount('movements', 1);
    }

    private function register(string $name): User
    {
        $email = $name.'@example.test';
        $this->post('/registro', [
            'name' => $name,
            'email' => $email,
            'password' => 'clave-local-123',
            'password_confirmation' => 'clave-local-123',
            'role' => 'admin',
        ])->assertRedirect('/panel');

        return User::where('email', $email)->firstOrFail();
    }

    private function movement(User $user, string $type, string $amount): array
    {
        return [
            'type' => $type,
            'account_id' => $user->accounts()->firstOrFail()->id,
            'category_id' => $user->categories()->where('type', $type)->firstOrFail()->id,
            'amount' => $amount,
            'occurred_on' => now()->toDateString(),
        ];
    }
}
