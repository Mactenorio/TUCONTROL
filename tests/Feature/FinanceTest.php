<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_card_payment_changes_balances_without_double_counting_spending(): void
    {
        $this->travelTo(now()->setDate(2026, 3, 15)->setTime(12, 0));
        $user = $this->user('ana');
        $this->actingAs($user);
        $this->post('/cuentas', [
            'name' => 'Banco principal', 'kind' => 'bank', 'opening' => '5000', 'from' => 'accounts',
        ])->assertRedirect('/cuentas');
        $this->post('/cuentas', [
            'name' => 'Visa', 'kind' => 'card', 'credit_limit' => '1000', 'closing_day' => 31,
            'due_day' => 20, 'from' => 'cards',
        ])->assertRedirect('/tarjetas');
        $bank = $user->accounts()->where('kind', 'bank')->firstOrFail();
        $card = $user->accounts()->where('kind', 'card')->firstOrFail();
        $expense = $user->categories()->where('type', 'expense')->firstOrFail();
        $income = $user->categories()->where('type', 'income')->firstOrFail();

        $this->post('/presupuestos', ['category_id' => $expense->id, 'month' => '2026-03', 'limit' => '1000'])
            ->assertRedirect('/presupuestos?month=2026-03');
        $this->post('/alertas/umbral', ['threshold' => '800'])->assertSessionHasNoErrors();

        $this->post('/movimientos', [
            'type' => 'expense', 'account_id' => $card->id, 'category_id' => $expense->id,
            'amount' => '850.25', 'occurred_on' => '2026-03-15', 'note' => '=2+2',
        ])->assertSessionHas('status', 'Movimiento registrado. Este gasto alcanza tu umbral de alerta.');
        $this->post('/movimientos', [
            'type' => 'income', 'account_id' => $bank->id, 'category_id' => $income->id,
            'amount' => '1000', 'occurred_on' => '2026-03-15',
        ])->assertSessionHasNoErrors();
        $this->post('/movimientos', [
            'type' => 'expense', 'account_id' => $bank->id, 'category_id' => $expense->id,
            'amount' => '100', 'occurred_on' => '2026-02-10',
        ])->assertSessionHasNoErrors();

        $this->get('/panel')->assertOk()->assertSee('Cerca del límite')->assertSee('Uso alto del crédito')->assertSee('Gasto alto');
        $review = $this->post('/transferencias', [
            'source_id' => $bank->id, 'destination_id' => $card->id,
            'amount' => '300', 'occurred_on' => '2026-03-15', 'note' => 'Pago de prueba',
        ])->assertOk()->assertSee('L 550.25')->assertSee('puede cobrar intereses');
        $this->assertDatabaseCount('transfers', 0);
        $this->post('/transferencias/confirmar', ['review' => $review->viewData('token')])
            ->assertRedirect('/movimientos');
        $this->post('/transferencias/confirmar', ['review' => $review->viewData('token')])
            ->assertSessionHas('status', 'Este pago ya estaba registrado.');
        $this->assertDatabaseCount('transfers', 1);
        $this->get('/panel')->assertOk()->assertSee('Lo más importante hoy')->assertSee('Tu último abono fue parcial.');

        $this->get('/cuentas')->assertOk()->assertSee('L 5,600.00');
        $this->get('/tarjetas')->assertOk()->assertSee('L 550.25')->assertSee('L 449.75')->assertSee('20/03/2026');
        $this->get('/movimientos')->assertOk()->assertSee('Pago de prueba');
        $this->get('/presupuestos?month=2026-03')->assertOk()->assertSee('85 %')->assertSee('L 149.75');

        $this->get('/reportes?month=2026-03')->assertOk()->assertViewHas('summary', fn ($summary) =>
            $summary['current'] === ['label' => $summary['current']['label'], 'income' => 100000, 'expense' => 85025]
            && $summary['previous']['expense'] === 10000
            && $summary['net'] === 14975);
        $this->get('/reportes?month=2026-03&account_id='.$card->id)->assertOk()
            ->assertViewHas('summary', fn ($summary) => $summary['current']['income'] === 0 && $summary['current']['expense'] === 85025);

        $csv = $this->get('/reportes/csv?month=2026-03&account_id='.$card->id)
            ->assertOk()->assertDownload('tucontrol-2026-03.csv')->streamedContent();
        $this->assertStringContainsString('850.25', $csv);
        $this->assertStringContainsString("'=2+2", $csv);
        $this->assertStringNotContainsString('Pago de prueba', $csv);
    }

    public function test_private_accounts_budgets_and_reports_cannot_be_accessed_by_another_member(): void
    {
        $ana = $this->user('ana');
        $luis = $this->user('luis');
        $own = $ana->accounts()->create(['name' => 'Efectivo Ana', 'kind' => 'cash']);
        $other = $luis->accounts()->create(['name' => 'Banco privado', 'kind' => 'bank']);
        $category = $luis->categories()->where('type', 'expense')->firstOrFail();
        $this->actingAs($luis)->post('/presupuestos', [
            'category_id' => $category->id, 'month' => today()->format('Y-m'), 'limit' => '100',
        ])->assertSessionHasNoErrors();

        $this->post('/salir')->assertRedirect('/entrar');
        $this->actingAs($ana)->post('/transferencias', [
            'source_id' => $own->id, 'destination_id' => $other->id, 'amount' => '10', 'occurred_on' => today()->toDateString(),
        ])->assertSessionHasErrors('destination_id');
        $this->post('/presupuestos', [
            'category_id' => $category->id, 'month' => today()->format('Y-m'), 'limit' => '200',
        ])->assertSessionHasErrors('category_id');
        $this->delete('/presupuestos/'.$luis->budgets()->firstOrFail()->id)->assertNotFound();
        $this->getJson('/reportes/csv?account_id='.$other->id)->assertUnprocessable();
        $this->assertDatabaseCount('transfers', 0);
        $this->assertDatabaseCount('budgets', 1);
    }

    public function test_overpayment_requires_confirmation_again_if_the_card_balance_changed(): void
    {
        $user = $this->user('ana');
        $bank = $user->accounts()->create(['name' => 'Banco', 'kind' => 'bank']);
        $card = $user->accounts()->create(['name' => 'Visa', 'kind' => 'card', 'opening_cents' => 100000]);
        $expense = $user->categories()->where('type', 'expense')->firstOrFail();
        $this->actingAs($user);
        $review = $this->post('/transferencias', [
            'source_id' => $bank->id, 'destination_id' => $card->id,
            'amount' => '1200', 'occurred_on' => today()->toDateString(),
        ])->assertOk()->assertSee('L 1,000.00')->assertSee('L 1,200.00')->assertSee('L 200.00')
            ->assertSee('Estás pagando más');
        $this->assertDatabaseCount('transfers', 0);

        $this->post('/movimientos', [
            'type' => 'expense', 'account_id' => $card->id, 'category_id' => $expense->id,
            'amount' => '100', 'occurred_on' => today()->toDateString(),
        ])->assertRedirect('/panel');
        $updated = $this->post('/transferencias/confirmar', ['review' => $review->viewData('token')])
            ->assertOk()->assertSee('La deuda cambió')->assertSee('L 1,100.00')->assertSee('L 100.00');
        $this->assertDatabaseCount('transfers', 0);

        $this->post('/transferencias/confirmar', ['review' => $updated->viewData('token')])
            ->assertSessionHas('status', 'Pago registrado. Tu saldo a favor es L 100.00.');
        $this->assertDatabaseCount('transfers', 1);
        $this->get('/tarjetas')->assertOk()->assertSee('Saldo a favor: L 100.00');
    }

    public function test_card_payments_can_be_recorded_directly_from_the_card(): void
    {
        $user = $this->user('ana');
        $card = $user->accounts()->create(['name' => 'Visa personal', 'kind' => 'card', 'opening_cents' => 20000]);
        $url = '/tarjetas/'.$card->id.'/pago';
        $this->actingAs($user);
        $this->get('/tarjetas')->assertOk()->assertSee($url)->assertSee('Registrar pago');
        $this->get($url)->assertOk()->assertSee('Ir a Bancos y efectivo');

        $bank = $user->accounts()->create(['name' => 'Banco principal', 'kind' => 'bank', 'opening_cents' => 100000]);
        $this->get($url)->assertOk()->assertSee('Visa personal')->assertSee('L 200.00')->assertSee('Banco principal');
        $this->get('/tarjetas/'.$bank->id.'/pago')->assertNotFound();
        $payment = ['source_id' => $bank->id, 'amount' => '50', 'occurred_on' => today()->toDateString()];
        $review = $this->post($url, $payment + ['destination_id' => $bank->id])->assertOk()
            ->assertSee('Este abono deja deuda pendiente')->assertSee($url);
        $this->assertDatabaseCount('transfers', 0);
        $this->post('/transferencias/confirmar', ['review' => $review->viewData('token')])->assertRedirect('/tarjetas');
        $this->post('/transferencias/confirmar', ['review' => $review->viewData('token')])
            ->assertRedirect('/tarjetas')->assertSessionHas('status', 'Este pago ya estaba registrado.');

        $this->get('/tarjetas')->assertOk()->assertSee('L 150.00');
        $this->get('/cuentas')->assertOk()->assertSee('L 950.00');
        $this->post($url, array_replace($payment, ['amount' => '150']))
            ->assertRedirect('/tarjetas')->assertSessionHas('status', 'Pago registrado. La deuda registrada quedó en cero.');
        $this->get('/cuentas')->assertOk()->assertSee('L 800.00');
        $this->assertDatabaseCount('transfers', 2);
        $this->assertDatabaseCount('movements', 0);

        $this->post('/salir')->assertRedirect('/entrar');
        $this->actingAs($this->user('luis'));
        $this->get($url)->assertNotFound();
        $this->post($url, $payment)->assertNotFound();
    }

    public function test_savings_reminder_counts_net_transfers_into_marked_accounts(): void
    {
        $user = $this->user('ana');
        $bank = $user->accounts()->create(['name' => 'Banco', 'kind' => 'bank']);
        $savings = $user->accounts()->create(['name' => 'Ahorro', 'kind' => 'bank', 'opening_cents' => 40000]);
        $second = $user->accounts()->create(['name' => 'Otra de ahorro', 'kind' => 'bank', 'opening_cents' => 20000]);
        $this->actingAs($user);
        $cash = $user->accounts()->create(['name' => 'Efectivo previo', 'kind' => 'cash', 'opening_cents' => 9000, 'is_savings' => true]);
        $this->patch('/cuentas/'.$cash->id.'/ahorro', ['is_savings' => '1'])->assertNotFound();
        $this->patch('/cuentas/'.$savings->id.'/ahorro', ['is_savings' => '1'])->assertRedirect('/cuentas');
        $this->patch('/cuentas/'.$second->id.'/ahorro', ['is_savings' => '1'])->assertRedirect('/cuentas');
        $this->post('/ahorro/meta', ['goal' => '500'])->assertRedirect('/panel');

        foreach ([[$bank, $savings, '300'], [$savings, $bank, '50'], [$savings, $second, '100'], [$bank, $cash, '25']] as [$from, $to, $amount]) {
            $this->post('/transferencias', [
                'source_id' => $from->id, 'destination_id' => $to->id,
                'amount' => $amount, 'occurred_on' => today()->toDateString(),
            ])->assertRedirect('/movimientos');
        }
        $this->get('/panel')->assertOk()
            ->assertViewHas('savings', ['target' => 50000, 'saved' => 25000, 'configured' => true])
            ->assertSee('Tu meta mensual')->assertSee('L 250.00')
            ->assertSeeInOrder(['Efectivo', 'L 115.00', 'Cuentas de ahorro', 'L 850.00', 'Ver saldo por cuenta', 'Ahorro', 'L 550.00', 'Otra de ahorro', 'L 300.00'])->assertDontSee('Efectivo previo');
    }

    private function user(string $name): User
    {
        $user = User::create(['name' => $name, 'email' => $name.'@example.test', 'password' => 'fixture-password']);
        $user->categories()->create(['type' => 'expense', 'name' => 'Universidad']);
        $user->categories()->create(['type' => 'income', 'name' => 'Salario']);
        return $user;
    }
}
