<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Movement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FinancialAssistantTest extends TestCase
{
    use RefreshDatabase;

    public function test_assistant_uses_only_the_signed_in_users_active_movements_and_no_provider(): void
    {
        $this->travelTo(now()->setDate(2026, 2, 16)->setTime(12, 0));
        Http::fake();
        $ana = $this->user('Ana');
        $luis = $this->user('Luis');
        $this->movement($ana, 'expense', 'Universidad', '2026-01-15', 18050);
        $this->movement($ana, 'expense', 'Comida', '2026-01-20', 1950);
        $this->movement($ana, 'expense', 'Compra anulada', '2026-01-15', 70000)->delete();
        $this->movement($ana, 'expense', 'Compra de febrero', '2026-02-15', 200000);
        $this->movement($ana, 'income', 'Salario', '2026-01-15', 500000);
        $this->movement($ana, 'expense', 'Compra del año anterior', '2025-01-15', 35000);
        $this->movement($luis, 'expense', 'Compra privada', '2026-01-15', 13000);

        $payload = ['message' => '¿Cuánto gasté en enero?', 'user_id' => $luis->id];
        $this->postJson('/asistente', $payload)->assertUnauthorized();
        $this->actingAs($ana)->get('/asistente')->assertOk()->assertSee('Asistente virtual')->assertSee('Gastos del mes');
        $response = $this->postJson('/asistente', $payload)->assertOk();
        $this->assertStringContainsString('enero de 2026 en todas tus cuentas: L 200.00 en 2 movimientos', $response->json('reply'));
        $this->assertStringContainsString('Universidad · L 180.50', $response->json('reply'));
        $response->assertDontSee('Compra privada')->assertDontSee('Compra anulada')->assertDontSee('Compra de febrero');

        $this->assertStringContainsString('L 350.00', $this->ask('Gastos de enero de 2025'));
        $this->assertStringContainsString('L 5,000.00', $this->ask('Ingresos del mes pasado'));
        $daily = $this->ask('¿Cuánto gasté el 15 de enero?');
        $this->assertStringContainsString('15/01/2026 en todas tus cuentas: L 180.50', $daily);
        $this->assertStringNotContainsString('Comida', $daily);
        Http::assertNothingSent();
        $this->assertDatabaseCount('movements', 7);
    }

    public function test_assistant_lists_transfers_by_date_and_uses_the_dashboard_cash_balance(): void
    {
        $this->travelTo(now()->setDate(2026, 2, 16)->setTime(12, 0));
        $user = $this->user('Ana');
        $other = $this->user('Luis');
        $cash = $user->accounts()->create(['name' => 'Efectivo Ana', 'kind' => 'cash', 'opening_cents' => 100000]);
        $bank = $user->accounts()->create(['name' => 'Banco Ana', 'kind' => 'bank', 'opening_cents' => 90000]);
        $card = $user->accounts()->create(['name' => 'Tarjeta Ana', 'kind' => 'card', 'opening_cents' => 15000]);
        $this->movement($user, 'expense', 'Comida', '2026-02-16', 15000, $cash->id);
        $user->transfers()->create(['source_id' => $bank->id, 'destination_id' => $cash->id, 'amount_cents' => 20000, 'occurred_on' => '2026-02-16']);
        $user->transfers()->create(['source_id' => $cash->id, 'destination_id' => $card->id, 'amount_cents' => 5000, 'occurred_on' => '2026-02-16']);
        $user->transfers()->create(['source_id' => $cash->id, 'destination_id' => $bank->id, 'amount_cents' => 10000, 'occurred_on' => '2026-02-15']);
        $otherCash = $other->accounts()->create(['name' => 'Efectivo privado', 'kind' => 'cash']);
        $otherBank = $other->accounts()->create(['name' => 'Banco privado', 'kind' => 'bank']);
        $other->transfers()->create(['source_id' => $otherBank->id, 'destination_id' => $otherCash->id, 'amount_cents' => 125000, 'occurred_on' => '2026-02-16']);

        $this->actingAs($user);
        $transfers = $this->ask('Mis transferencias del día de hoy');
        $this->assertStringContainsString('16/02/2026: 2 por L 250.00', $transfers);
        $this->assertStringContainsString('Banco Ana → Efectivo Ana', $transfers);
        $this->assertStringContainsString('pago de tarjeta', $transfers);
        $this->assertStringNotContainsString('Banco privado', $transfers);
        $this->assertStringContainsString('1 por L 100.00', $this->ask('Transferencias del 15/02/2026'));
        $cash = $this->ask('¿Cuánto tendría que tener en efectivo?');
        $this->assertStringContainsString('Efectivo Ana · L 900.00', $cash);
        $this->assertStringNotContainsString('Banco Ana', $cash);
    }

    public function test_assistant_handles_empty_results_and_unrecognized_questions(): void
    {
        $this->actingAs($this->user('Ana'));
        $this->assertStringContainsString('Indica una fecha válida', $this->ask('Transferencias del 31/02/2026'));
        $this->assertStringContainsString('No encontré gastos registrados', $this->ask('Gastos de enero de 2026'));
        $this->assertStringContainsString('Todavía no tienes cuentas de efectivo', $this->ask('Cuánto tengo en efectivo'));
        $this->assertStringContainsString('Puedo consultar gastos', $this->ask('Cambia mi contraseña'));
        $this->postJson('/asistente', ['message' => ''])->assertUnprocessable();
    }

    public function test_demo_batch_requires_owner_confirmation_and_can_only_be_saved_once(): void
    {
        $ana = $this->user('Ana');
        $luis = $this->user('Luis');
        $ana->accounts()->create(['name' => 'Efectivo', 'kind' => 'cash']);
        $ana->categories()->create(['name' => 'Salario', 'type' => 'income']);
        $ana->categories()->create(['name' => 'Alimentación', 'type' => 'expense']);
        $this->actingAs($ana);
        $message = str_replace('Pago de práctica', 'Nota privada de Ana', \App\Services\DemoAssistant::EXAMPLE);

        $this->postJson('/asistente', ['message' => str_replace('85,50', '0', $message)])
            ->assertUnprocessable();
        $this->assertDatabaseCount('assistant_exchanges', 0);
        $draft = $this->postJson('/asistente', ['message' => $message])->assertOk();
        $url = $draft->json('review_url');
        $this->assertStringContainsString('L 85.50', $draft->json('reply'));
        $this->assertDatabaseCount('movements', 0);
        $this->get('/asistente')->assertOk()->assertSee($url)->assertSee('Nota privada de Ana');

        $this->post('/salir')->assertRedirect('/entrar');
        $this->actingAs($luis)->get('/asistente')->assertOk()->assertDontSee($url)->assertDontSee('Nota privada de Ana');
        $this->postJson($url, ['decision' => 'confirm'])->assertNotFound();
        $this->post('/salir')->assertRedirect('/entrar');
        $this->actingAs($ana)->postJson($url, ['decision' => 'confirm'])->assertOk()->assertJsonPath('status', 'confirmed');
        $this->postJson($url, ['decision' => 'confirm'])->assertOk()->assertJsonPath('status', 'confirmed');
        $this->assertDatabaseCount('movements', 2);
        $this->assertDatabaseHas('movements', ['user_id' => $ana->id, 'type' => 'income', 'amount_cents' => 150000]);
        $this->assertDatabaseHas('movements', ['user_id' => $ana->id, 'type' => 'expense', 'amount_cents' => 8550]);
        $this->assertStringContainsString('L 1,414.50', $this->ask('¿Cuánto tengo en efectivo?'));
        $this->get('/panel')->assertOk()->assertSee('L 1,414.50')->assertSee('Nota privada de Ana');

        $cancel = $this->postJson('/asistente', ['message' => $message])->assertOk()->json('review_url');
        $this->postJson($cancel, ['decision' => 'cancel'])->assertOk()->assertJsonPath('status', 'cancelled');
        $this->postJson($cancel, ['decision' => 'confirm'])->assertOk()->assertJsonPath('status', 'cancelled');

        $expired = $this->postJson('/asistente', ['message' => $message])->assertOk()->json('review_url');
        $this->travel(16)->minutes();
        $this->postJson($expired, ['decision' => 'confirm'])->assertOk()->assertJsonPath('status', 'cancelled');
        $this->assertDatabaseCount('movements', 2);
    }

    public function test_openai_tool_decisions_use_private_catalog_and_local_financial_data(): void
    {
        config(['assistant.mode' => 'openai', 'assistant.key' => 'testing-only', 'assistant.model' => 'fixture-model']);
        $ana = $this->user('Ana');
        $luis = $this->user('Luis');
        $account = $ana->accounts()->create(['name' => 'Efectivo', 'kind' => 'cash']);
        $private = $luis->accounts()->create(['name' => 'Cuenta privada', 'kind' => 'cash']);
        $category = $ana->categories()->create(['name' => 'Salario', 'type' => 'income']);
        $row = ['type' => 'income', 'amount' => '150.00', 'account_id' => $account->id,
            'category_id' => $category->id, 'occurred_on' => today()->toDateString(), 'note' => null];
        $tool = fn (string $name, array $args): array => ['choices' => [['message' => [
            'content' => 'Saldo inventado: L 9,000.00',
            'tool_calls' => [['function' => ['name' => $name, 'arguments' => json_encode($args, JSON_THROW_ON_ERROR)]]],
        ]]]];
        Http::fake(['https://api.openai.com/v1/chat/completions' => Http::sequence()
            ->push($tool('prepare_movements', ['movements' => [array_replace($row, ['account_id' => $private->id])]]))
            ->push($tool('prepare_movements', ['movements' => [$row]]))
            ->push($tool('query_ledger', ['question' => '¿Cuánto tengo en efectivo?']))
            ->push($tool('recent_movements', ['type' => 'income']))
            ->push($tool('monthly_budgets', ['period' => 'current_month']))
            ->push([], 401)]);

        $this->actingAs($ana)->postJson('/asistente', ['message' => 'Registra un ingreso de 150'])->assertUnprocessable();
        $this->assertStringContainsString('concepto', $this->ask('Registra un ingreso de 150'));
        $url = $this->postJson('/asistente', ['message' => 'Pago del turno de la tarde'])->assertOk()->json('review_url');
        $this->assertDatabaseCount('movements', 0);
        $this->postJson($url, ['decision' => 'confirm'])->assertOk()->assertJsonPath('status', 'confirmed');
        $reply = $this->ask('Dime mi saldo en efectivo');
        $this->assertStringContainsString('L 150.00', $reply);
        $this->assertStringNotContainsString('L 9,000.00', $reply);
        $this->assertStringContainsString('L 150.00', $this->ask('¿Y los últimos ingresos?'));
        $this->assertStringContainsString('Aún no tienes presupuestos', $this->ask('¿Cómo va mi presupuesto?'));
        Http::assertSent(fn ($request) => str_contains($request['messages'][1]['content'], 'Dime mi saldo en efectivo')
            && str_contains($request['messages'][1]['content'], 'L 150.00'));
        $this->postJson('/asistente', ['message' => '¿Y mis gastos?'])->assertServiceUnavailable();

        Http::assertSent(fn ($request) => $request['model'] === 'fixture-model'
            && str_contains($request['messages'][1]['content'], 'Efectivo')
            && ! str_contains($request['messages'][1]['content'], 'Cuenta privada'));
        $this->assertDatabaseCount('movements', 1);
    }


    public function test_conversation_understands_a_spoken_expense_and_asks_for_the_account(): void
    {
        $user = $this->user('Ana');
        $user->accounts()->create(['name' => 'Efectivo', 'kind' => 'cash']);
        $user->accounts()->create(['name' => 'Banco', 'kind' => 'bank']);
        $user->categories()->create(['name' => 'Transporte', 'type' => 'expense']);
        $this->actingAs($user);
        $this->assertStringContainsString('Qué cuenta', $this->ask('Tuve un gasto de seiscientos lempiras en una gasolinera el día de ayer'));
        $this->assertStringContainsString('concepto', $this->ask('Lo pagué en efectivo'));
        $answer = $this->postJson('/asistente', ['message' => 'Gasolina para el viaje'])->assertOk();
        $this->assertStringContainsString('L 600.00 · Efectivo · Transporte · '.today()->subDay()->toDateString(), $answer->json('reply'));
        $this->assertDatabaseCount('movements', 0);
        $this->postJson($answer->json('review_url'), ['decision' => 'confirm'])->assertOk();
        $this->assertDatabaseHas('movements', ['user_id' => $user->id, 'amount_cents' => 60000]);
    }

    public function test_spoken_period_followup_and_private_pending_payments(): void
    {
        $this->travelTo(now()->setDate(2026, 2, 16));
        $ana = $this->user('Ana');
        $other = $this->user('Luis');
        foreach ([[$ana, 'Matrícula'], [$other, 'Internet privado']] as [$owner, $name]) {
            $owner->fixedExpenses()->create(['name' => $name, 'amount_cents' => 40000, 'due_on' => '2026-02-18', 'remind_days' => 2]);
        }
        $this->actingAs($ana);
        $this->assertStringContainsString('solo al día de ayer', $this->ask('Cuánto gasté el mes de ayer'));
        $this->assertStringContainsString('enero de 2026', $this->ask('Me refiero al mes pasado'));
        $this->assertStringContainsString('15/02/2026', $this->ask('¿Y ayer?'));
        $payments = $this->ask('Qué pagos pendientes tengo');
        $this->assertStringContainsString('Matrícula · L 400.00', $payments);
        $this->assertStringNotContainsString('Internet privado', $payments);
    }

    public function test_barber_expense_asks_for_method_and_specific_card_before_confirmation(): void
    {
        $ana = $this->user('Ana');
        $ana->accounts()->create(['name' => 'Efectivo', 'kind' => 'cash']);
        $visa = $ana->accounts()->create(['name' => 'Visa BAC', 'kind' => 'card']);
        $ana->accounts()->create(['name' => 'Mastercard Ficohsa', 'kind' => 'card']);
        $ana->categories()->create(['name' => 'Cuidado personal', 'type' => 'expense']);
        $this->actingAs($ana);
        $this->assertStringContainsString('efectivo, por transferencia o con tarjeta', $this->ask('Gasté 300 lps en el barberio'));
        $choices = $this->ask('Con tarjeta de crédito');
        $this->assertStringContainsString('Visa BAC', $choices);
        $this->assertStringContainsString('Mastercard Ficohsa', $choices);
        $this->assertStringContainsString('Cuándo', $this->ask('La BAC'));
        $this->assertStringContainsString('concepto', $this->ask('hoy'));
        $draft = $this->postJson('/asistente', ['message' => 'Corte de cabello'])->assertOk();
        $this->assertStringContainsString('L 300.00 · Visa BAC · Cuidado personal', $draft->json('reply'));
        $this->assertDatabaseCount('movements', 0);
        $this->postJson($draft->json('review_url'), ['decision' => 'confirm'])->assertOk();
        $this->assertDatabaseHas('movements', ['account_id' => $visa->id, 'amount_cents' => 30000]);
    }

    public function test_local_model_returns_general_conversation_without_ledger_writes(): void
    {
        config(['assistant.mode' => 'local']);
        Http::fake(['http://language:8080/*' => Http::response(['choices' => [['message' => ['content' => 'La luz se refracta y se refleja en las gotas de agua.']]]])]);
        $this->actingAs($this->user('Ana'));
        $this->assertStringContainsString('gotas de agua', $this->ask('¿Cómo se forma un arcoíris?'));
        Http::assertSentCount(1);
        $this->assertDatabaseCount('movements', 0);
    }

    public function test_local_assistant_can_pause_a_draft_simulate_a_budget_and_correct_the_amount(): void
    {
        config(['assistant.mode' => 'local']);
        $user = $this->user('Ana');
        $user->accounts()->create(['name' => 'Efectivo', 'kind' => 'cash']);
        $category = $user->categories()->create(['name' => 'Alimentación', 'type' => 'expense']);
        \App\Models\Budget::insert(['user_id' => $user->id, 'category_id' => $category->id, 'month' => today()->startOfMonth()->toDateString(), 'limit_cents' => 100000]);
        $this->actingAs($user);
        $this->assertStringContainsString('Qué cuenta', $this->ask('Gasté 300 en alimentación ayer'));
        $this->assertStringContainsString('L 750.00', $this->ask('Si gasto 250 en alimentación, ¿cuánto me quedaría?'));
        $this->assertDatabaseCount('movements', 0);
        $this->assertStringContainsString('concepto', $this->ask('Perdón, eran 350, pagué en efectivo'));
        $draft = $this->postJson('/asistente', ['message' => 'Almuerzo familiar'])->assertOk();
        $this->assertStringContainsString('L 350.00 · Efectivo · Alimentación', $draft->json('reply'));
        $this->assertDatabaseCount('movements', 0);
        $this->postJson($draft->json('review_url'), ['decision' => 'confirm'])->assertOk();
        $this->assertDatabaseHas('movements', ['user_id' => $user->id, 'amount_cents' => 35000]);
    }

    public function test_local_assistant_normalizes_honduran_phrases_and_projects_monthly_totals(): void
    {
        $this->travelTo(now()->setDate(2026, 2, 16)->setTime(12, 0));
        config(['assistant.mode' => 'local']);
        $user = $this->user('Ana');
        $account = $user->accounts()->create(['name' => 'Efectivo', 'kind' => 'cash']);
        $category = $user->categories()->create(['name' => 'Alimentación', 'type' => 'expense']);
        $user->movements()->create([
            'account_id' => $account->id, 'category_id' => $category->id, 'type' => 'expense',
            'amount_cents' => 16000, 'occurred_on' => '2026-02-16', 'note' => 'Pulpería',
        ]);
        $this->actingAs($user);

        $projection = $this->ask('Dame la proyección financiera de este mes');
        $this->assertStringContainsString('gastos L 280.00', $projection);
        $this->assertStringContainsString('estimación lineal', $projection);
        $this->assertDatabaseCount('movements', 1);

        $normalizer = app(\App\Services\HonduranLanguageNormalizer::class);
        $this->assertSame('gaste 200 lempiras en la pulperia', $normalizer->normalize('Se me fue 200 lps en la pulpería'));
        $this->assertSame('recibi 300 lempiras', $normalizer->normalize('Me cayó 300 empiras'));
    }

    public function test_model_can_route_an_informal_purchase_to_the_review_workflow(): void
    {
        config(['assistant.mode' => 'local', 'assistant.local_url' => 'http://ollama:11434/v1/chat/completions', 'assistant.local_model' => 'qwen3:4b']);
        Http::fake(['http://ollama:11434/*' => Http::response(['choices' => [['message' => ['content' => 'gasto']]]])]);
        $user = $this->user('Ana');
        $user->accounts()->create(['name' => 'Efectivo', 'kind' => 'cash']);
        $user->categories()->create(['name' => 'Transporte', 'type' => 'expense']);
        $this->actingAs($user);
        $this->assertStringContainsString('Qué cuenta', $this->ask('El taxi de hoy me dejó la cartera más liviana: 90 lps'));
        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => $request['model'] === 'qwen3:4b' && str_contains($request['messages'][1]['content'], 'normalizacion_hondurena') && !array_key_exists('grammar', $request->data()));
        $this->assertStringContainsString('L 90.00', $this->ask('fue un gasto en efectivo'));
        $this->assertDatabaseCount('movements', 0);
    }

    public function test_noisy_spoken_amount_and_interrupted_expense_are_clarified(): void
    {
        config(['assistant.mode' => 'local']);
        $ana = $this->user('Ana');
        $ana->accounts()->create(['name' => 'Efectivo', 'kind' => 'cash']);
        $ana->categories()->create(['name' => 'Transporte', 'type' => 'expense']);
        $this->actingAs($ana);
        $this->assertStringContainsString('Entendí L 500.00', $this->ask('te quinientos le en piedras'));
        $this->assertStringContainsString('¿En qué lo gastaste?', $this->ask('si irte que hoy gaste con quinientos en'));
        $this->assertStringContainsString('Qué cuenta', $this->ask('en gasolina'));
        $this->assertStringContainsString('concepto', $this->ask('en efectivo'));
        $this->assertStringContainsString('L 500.00 · Efectivo · Transporte', $this->ask('Gasolina para clases'));
        $this->assertDatabaseCount('movements', 0);
    }

    public function test_uncertain_amount_and_method_require_clarification_and_void_previous_proposal(): void
    {
        $ana = $this->user('Ana');
        $ana->accounts()->create(['name' => 'Efectivo', 'kind' => 'cash']);
        $ana->categories()->create(['name' => 'Transporte', 'type' => 'expense']);
        $this->actingAs($ana);
        $this->assertStringContainsString('importe exacto', $this->ask('Gasté 300 o 350 en gasolina hoy'));
        $this->ask('300 lempiras');
        $this->assertStringContainsString('finalmente', $this->ask('efectivo o tarjeta'));
        $this->assertStringContainsString('concepto', $this->ask('efectivo'));
        $draft = $this->postJson('/asistente', ['message' => 'Pasaje de autobús'])->assertOk();
        $old = $draft->json('review_url');
        $this->assertNotNull($old);
        $this->assertStringContainsString('importe exacto', $this->ask('No estoy segura del monto'));
        $this->postJson($old, ['decision' => 'confirm'])->assertOk()->assertJsonPath('status', 'cancelled');
        $this->assertDatabaseCount('movements', 0);
        $new = $this->postJson('/asistente', ['message' => 'Eran 320'])->assertOk();
        $this->assertStringContainsString('L 320.00', $new->json('reply'));
        $this->assertDatabaseCount('movements', 0);
    }

    public function test_currency_and_concept_require_explicit_answers_before_an_income_can_be_saved(): void
    {
        $user = $this->user('Ruben');
        $user->accounts()->create(['name' => 'Efectivo', 'kind' => 'cash']);
        $user->categories()->create(['name' => 'Otros ingresos', 'type' => 'income']);
        $this->actingAs($user);
        $this->assertStringContainsString('lempiras', $this->ask('Quiero registrar un ingreso de 5.000 euros'));
        $this->postJson('/asistente', ['message' => 'otros ingresos'])->assertJsonPath('review_url', null);
        $this->assertStringContainsString('cuenta', $this->ask('5.000 lempiras'));
        $this->ask('Efectivo');
        $this->ask('ayer');
        $this->assertStringContainsString('concepto', $this->ask('otros ingresos'));
        $this->postJson('/asistente', ['message' => 'sí'])->assertJsonPath('review_url', null);
        $result = $this->postJson('/asistente', ['message' => 'Venta de mi bicicleta'])->assertOk();
        $this->assertStringContainsString('L 5,000.00', $result->json('reply'));
        $this->assertDatabaseCount('movements', 0);
        $this->postJson($result->json('review_url'), ['decision' => 'confirm'])->assertJsonPath('status', 'confirmed');
        $this->assertDatabaseHas('movements', ['amount_cents' => 500000, 'note' => 'Venta de mi bicicleta']);
        $old = $user->assistantExchanges()->create(['message' => 'otros ingresos', 'reply' => 'Ingreso L 5.00',
            'status' => 'pending', 'draft' => [['note' => 'Ingreso de 5.000 euros', 'amount_cents' => 500]]]);
        $this->postJson(route('assistant.review', $old->id), ['decision' => 'confirm'])->assertJsonPath('status', 'cancelled');
        $this->assertDatabaseCount('movements', 1);
    }

    public function test_hybrid_routes_use_local_models_and_scoped_closed_months(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 5));
        $ana = $this->user('Ana');
        $this->actingAs($ana);
        $this->assertStringContainsString('tres meses', $this->ask('¿Cuánto gastaré?'));
        foreach ([9 => 10000, 10 => 20000, 11 => 30000] as $month => $cents) {
            $this->movement($ana, 'expense', 'Transporte', sprintf('2026-%02d-10', $month), $cents);
        }
        $this->movement($this->user('Luis'), 'expense', 'Privado', '2026-11-01', 900000);
        $this->movement($ana, 'expense', 'Alimentación', '2026-12-01', 120000);
        $this->assertStringContainsString('esperado es L 200.00', $this->ask('¿Cuánto gastaré?'));
        $this->assertStringContainsString('Alimentación con L 1,200.00', $this->ask('¿Dónde estoy gastando más?'));
        Http::fake(['*/api/generate' => Http::response(['response' => 'Revisa tus compras de esta semana.'])]);
        $this->assertStringContainsString('Revisa tus compras', $this->ask('¿Cómo puedo ahorrar?'));
        Http::assertSent(fn ($r) => !str_contains($r['prompt'], 'Privado') && $r['stream'] === false);
        $normalizer = app(\App\Services\MoneyNormalizer::class);
        $this->assertSame('Gasté mil lempiras en pizza', $normalizer->normalize('Gasté mil varas en pizza'));
        $this->assertSame('Me pagaron 15000 lempiras', $normalizer->normalize('Me pagaron 15 mil lempiras'));
        $this->assertStringContainsString('L 500.00', $this->ask('Saqué quinientas bolas'));
        $this->assertStringContainsString('cuenta de origen', $this->ask('traslado'));
        $this->assertDatabaseCount('movements', 5);
    }

    public function test_spending_comparison_and_interruption_preserve_the_pending_expense(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 5));
        $ana = $this->user('Ana');
        $account = $ana->accounts()->create(['name' => 'Efectivo', 'kind' => 'cash']);
        $this->movement($ana, 'expense', 'Alimentación', '2026-12-02', 24000, $account->id);
        $this->movement($ana, 'expense', 'Alimentación', '2026-11-02', 10000, $account->id);
        $this->actingAs($ana);
        $this->assertStringContainsString('concepto', $this->ask('Gasté 300 en alimentación ayer en efectivo'));
        $this->assertStringContainsString('L 140.00 más', $this->ask('¿Por qué gasté más?'));
        $followup = $this->postJson('/asistente', ['message' => '¿Y cuáles fueron esas compras?'])->assertOk();
        $this->assertStringContainsString('L 240.00', $followup->json('reply'));
        $this->get($followup->json('ledger_url'))->assertOk()->assertSee('L 240.00')->assertDontSee('L 100.00');
        $this->postJson('/asistente', ['message' => 'Perdón, eran 350'])->assertOk()
            ->assertJsonPath('draft_fields.Monto', 'L 350.00')->assertJsonPath('draft_fields.Cuenta', 'Efectivo');
        $draft = $this->postJson('/asistente', ['message' => 'Compra de verduras'])->assertOk();
        $this->postJson($draft->json('review_url'), ['decision' => 'confirm'])->assertJsonPath('status', 'confirmed');
        $this->assertDatabaseHas('movements', ['amount_cents' => 35000, 'note' => 'Compra de verduras', 'account_id' => $account->id]);
        $this->assertDatabaseCount('movements', 3);
    }

    private function ask(string $message): string
    {
        return $this->postJson('/asistente', ['message' => $message])->assertOk()->json('reply');
    }

    private function movement(User $user, string $type, string $name, string $date, int $cents, ?int $accountId = null): Movement
    {
        $accountId ??= $user->accounts()->firstOrCreate(['name' => 'Banco', 'kind' => 'bank'])->id;
        $category = $user->categories()->firstOrCreate(['name' => $name, 'type' => $type]);

        return $user->movements()->create([
            'account_id' => $accountId, 'category_id' => $category->id, 'type' => $type,
            'amount_cents' => $cents, 'occurred_on' => $date,
        ]);
    }

    private function user(string $name): User
    {
        return User::create(['name' => $name, 'email' => strtolower($name).'@example.test', 'password' => 'fixture-password']);
    }
}
