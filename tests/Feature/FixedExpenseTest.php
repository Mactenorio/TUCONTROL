<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FixedExpenseTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_shows_due_expenses_and_savings_only_on_first_login_of_month(): void
    {
        $this->travelTo(now()->setDate(2026, 2, 25)->setTime(12, 0));
        $user = $this->user('ana');
        $this->actingAs($user)->post('/gastos-fijos', [
            'name' => 'Internet de casa', 'amount' => '600', 'due_on' => '2026-02-28',
            'frequency' => 'monthly', 'remind_days' => 5,
        ])->assertRedirect('/gastos-fijos');
        $this->post('/gastos-fijos', [
            'name' => 'Matrícula futura', 'amount' => '2500', 'due_on' => '2026-03-20',
            'frequency' => 'once', 'remind_days' => 2,
        ])->assertRedirect('/gastos-fijos');
        $this->post('/gastos-fijos', [
            'name' => 'Servicio vencido', 'amount' => '400', 'due_on' => '2026-02-20',
            'frequency' => 'once', 'remind_days' => 0,
        ])->assertRedirect('/gastos-fijos');
        $this->get('/gastos-fijos')->assertOk()->assertSee('Internet de casa')->assertSee('Matrícula futura');
        $this->post('/salir');

        $credentials = ['email' => $user->email, 'password' => 'fixture-password'];
        $this->post('/entrar', $credentials)->assertRedirect('/panel');
        $this->get('/panel')->assertOk()
            ->assertSee('TU RESUMEN DE HOY')->assertSee('Recordatorio mensual de ahorro')
            ->assertSee('Internet de casa')->assertSee('Faltan 3 días')
            ->assertSee('Servicio vencido')->assertSee('Vencido')->assertDontSee('Matrícula futura');
        $this->get('/panel')->assertDontSee('TU RESUMEN DE HOY');

        $this->post('/salir');
        $this->post('/entrar', $credentials)->assertRedirect('/panel');
        $this->get('/panel')->assertOk()->assertSee('Internet de casa')
            ->assertDontSee('Recordatorio mensual de ahorro');

        $this->travelTo(now()->setDate(2026, 3, 1)->setTime(12, 0));
        $this->post('/salir');
        $this->post('/entrar', $credentials)->assertRedirect('/panel');
        $this->get('/panel')->assertOk()->assertSee('Recordatorio mensual de ahorro');
    }

    public function test_monthly_expenses_keep_original_day_and_only_owners_can_manage_them(): void
    {
        $user = $this->user('ana');
        $other = $this->user('luis');
        $this->actingAs($user)->post('/gastos-fijos', [
            'name' => 'Alquiler', 'amount' => '2000', 'due_on' => '2026-01-31',
            'frequency' => 'monthly', 'remind_days' => 5,
        ])->assertRedirect('/gastos-fijos');
        $expense = $user->fixedExpenses()->firstOrFail();
        $path = '/gastos-fijos/'.$expense->id;

        $this->post($path.'/atender', ['due_on' => '2026-01-31'])->assertRedirect('/gastos-fijos');
        $this->assertSame('2026-02-28', $expense->fresh()->due_on->toDateString());
        $this->post($path.'/atender', ['due_on' => '2026-01-31'])->assertRedirect('/gastos-fijos');
        $this->assertSame('2026-02-28', $expense->fresh()->due_on->toDateString());
        $this->get($path.'/editar')->assertOk()->assertSee('Alquiler');
        $this->patch($path, [
            'expected_due' => '2026-02-28', 'name' => 'Alquiler de casa', 'amount' => '2100',
            'due_on' => '2026-02-28', 'frequency' => 'monthly', 'remind_days' => 7,
        ])->assertRedirect('/gastos-fijos');
        $this->post($path.'/atender', ['due_on' => '2026-02-28'])->assertRedirect('/gastos-fijos');
        $this->assertSame('2026-03-31', $expense->fresh()->due_on->toDateString());
        $this->assertDatabaseCount('movements', 0);

        $this->post('/salir')->assertRedirect('/entrar');
        $this->actingAs($other)->get('/gastos-fijos')->assertOk()->assertDontSee('Alquiler de casa');
        $this->get($path.'/editar')->assertNotFound();
        $this->post($path.'/atender', ['due_on' => '2026-03-31'])->assertNotFound();
        $this->delete($path)->assertNotFound();
    }

    private function user(string $name): User
    {
        return User::create([
            'name' => $name, 'email' => $name.'@example.test', 'password' => 'fixture-password',
        ]);
    }
}
