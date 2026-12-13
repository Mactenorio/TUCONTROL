<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MovementHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_correction_annulment_and_recovery_update_financial_totals(): void
    {
        $this->travelTo(now()->setDate(2026, 3, 15)->setTime(12, 0));
        $user = $this->member('ana');
        $cash = $user->accounts()->create(['name' => 'Mi efectivo', 'kind' => 'cash', 'opening_cents' => 100000]);
        $bank = $user->accounts()->create(['name' => 'Mi banco', 'kind' => 'bank', 'opening_cents' => 200000]);
        $category = $user->categories()->create(['name' => 'Hogar', 'type' => 'expense']);
        $otherCategory = $user->categories()->create(['name' => 'Universidad', 'type' => 'expense']);
        $this->actingAs($user);
        $data = [
            'type' => 'expense', 'account_id' => $cash->id, 'category_id' => $category->id,
            'amount' => '100', 'occurred_on' => '2026-02-15', 'note' => 'Compra original',
        ];
        $this->post('/movimientos', $data)->assertRedirect('/panel');
        $movement = $user->movements()->sole();
        $url = '/movimientos/'.$movement->id;
        $this->get('/movimientos')->assertOk()->assertSee('Detalle e historial');
        $this->get($url.'/editar')->assertOk()->assertSee('Compra original')->assertSee('value="100.00"', false);

        $this->post('/presupuestos', [
            'category_id' => $otherCategory->id, 'month' => '2026-03', 'limit' => '200',
        ])->assertSessionHasNoErrors();
        $edited = array_replace($data, [
            'amount' => '150', 'account_id' => $bank->id, 'category_id' => $otherCategory->id,
            'occurred_on' => '2026-03-15', 'note' => 'Compra corregida',
        ]);
        $this->patch($url, $edited)->assertRedirect($url.'/historial');
        $this->patch($url, $edited)->assertSessionHas('status', 'El movimiento sigue igual.');
        $this->get($url.'/historial')->assertOk()->assertSee('Editado')->assertSee('Compra original')->assertSee('Compra corregida');
        $this->get('/cuentas')->assertOk()->assertSee('L 1,000.00')->assertSee('L 1,850.00');
        $this->get('/presupuestos?month=2026-03')->assertOk()->assertSee('75 %');
        $this->get('/reportes?month=2026-03')->assertOk()->assertViewHas('summary', fn ($summary) =>
            $summary['current']['expense'] === 15000 && $summary['previous']['expense'] === 0);

        $this->delete($url)->assertRedirect($url.'/historial');
        $this->delete($url)->assertNotFound();
        $this->assertSoftDeleted('movements', ['id' => $movement->id]);
        $this->get('/movimientos')->assertOk()->assertDontSee('Compra corregida');
        $this->get('/movimientos?estado=anulados')->assertOk()->assertSee('Compra corregida')->assertSee('Ver y recuperar');
        $this->get($url.'/historial')->assertOk()->assertSee('Recuperar movimiento');
        $this->get($url.'/editar')->assertNotFound();
        $this->get('/panel')->assertOk()->assertDontSee('Compra corregida');
        $this->get('/cuentas')->assertOk()->assertSee('L 2,000.00');
        $this->get('/presupuestos?month=2026-03')->assertOk()->assertDontSee('75 %');
        $this->get('/reportes?month=2026-03')->assertOk()->assertViewHas('summary', fn ($summary) => $summary['current']['expense'] === 0);
        $csvUrl = '/reportes/csv?month=2026-03';
        $this->assertStringNotContainsString('Compra corregida', $this->get($csvUrl)->assertOk()->streamedContent());

        $this->post($url.'/recuperar')->assertRedirect($url.'/historial');
        $this->post($url.'/recuperar')->assertNotFound();
        $this->assertNotSoftDeleted('movements', ['id' => $movement->id]);
        $this->get($url.'/historial')->assertOk()->assertSeeInOrder(['Recuperado', 'Anulado', 'Editado']);
        $this->get('/presupuestos?month=2026-03')->assertOk()->assertSee('75 %');
        $this->assertStringContainsString('Compra corregida', $this->get($csvUrl)->assertOk()->streamedContent());
        $this->assertDatabaseCount('movement_changes', 3);
    }

    public function test_history_is_private_and_edits_validate_account_and_category_ownership(): void
    {
        $owner = $this->member('ana');
        $other = $this->member('luis');
        $account = $owner->accounts()->create(['name' => 'Efectivo', 'kind' => 'cash']);
        $category = $owner->categories()->create(['name' => 'Hogar', 'type' => 'expense']);
        $otherAccount = $other->accounts()->create(['name' => 'Banco', 'kind' => 'bank']);
        $otherCategory = $other->categories()->create(['name' => 'Hogar', 'type' => 'expense']);
        $data = [
            'type' => 'expense', 'account_id' => $account->id, 'category_id' => $category->id,
            'amount' => '100', 'occurred_on' => today()->toDateString(),
        ];
        $this->actingAs($owner)->post('/movimientos', $data)->assertRedirect('/panel');
        $url = '/movimientos/'.$owner->movements()->sole()->id;
        $this->patch($url, array_replace($data, [
            'account_id' => $otherAccount->id, 'category_id' => $otherCategory->id,
        ]))->assertSessionHasErrors(['account_id', 'category_id']);

        $this->post('/salir')->assertRedirect('/entrar');
        $this->actingAs($other);
        $this->get($url.'/editar')->assertNotFound();
        $this->get($url.'/historial')->assertNotFound();
        $this->patch($url, $data)->assertNotFound();
        $this->delete($url)->assertNotFound();
        $this->assertDatabaseCount('movement_changes', 0);

        $this->post('/salir')->assertRedirect('/entrar');
        $this->actingAs($owner)->delete($url)->assertRedirect();
        $this->post('/salir')->assertRedirect('/entrar');
        $this->actingAs($other)->post($url.'/recuperar')->assertNotFound();
        $this->get($url.'/historial')->assertNotFound();
        $this->assertDatabaseCount('movement_changes', 1);
    }

    private function member(string $name): User
    {
        return User::create(['name' => $name, 'email' => $name.'@example.test', 'password' => 'prueba-segura-123']);
    }
}
