@csrf
@if($expense)
    @method('PATCH')
    <input type="hidden" name="expected_due" value="{{ $expense->due_on->toDateString() }}">
@endif
<label class="form-label">Nombre<input name="name" class="form-control" value="{{ old('name', $expense?->name) }}" maxlength="90" placeholder="Ej. Internet de casa" required></label>
<div class="form-pair">
    <label class="form-label">Monto previsto (L)<input name="amount" class="form-control" inputmode="decimal" value="{{ old('amount', $expense ? \App\Support\Money::decimal($expense->amount_cents) : '') }}" maxlength="10" placeholder="600.00" required></label>
    <label class="form-label">Próximo vencimiento<input name="due_on" type="date" class="form-control" min="1900-01-01" value="{{ old('due_on', $expense?->due_on->toDateString() ?? today()->toDateString()) }}" required></label>
</div>
<fieldset class="entry-group"><legend>Recordatorio</legend>
<div class="form-pair">
    <label class="form-label">Frecuencia<select name="frequency" class="form-select">
        <option value="monthly" @selected(old('frequency', $expense && ! $expense->monthly_day ? 'once' : 'monthly') === 'monthly')>Cada mes</option>
        <option value="once" @selected(old('frequency', $expense && ! $expense->monthly_day ? 'once' : 'monthly') === 'once')>Una sola vez</option>
    </select></label>
    <label class="form-label">Avisarme con anticipación (días)<input name="remind_days" type="number" min="0" max="30" class="form-control" value="{{ old('remind_days', $expense?->remind_days ?? 5) }}" required></label>
</div>
<small class="text-body-secondary">Si el día elegido no existe en un mes, se usa el último día de ese mes.</small>
</fieldset>
<button class="btn btn-primary">{{ $expense ? 'Guardar cambios' : 'Programar gasto' }}</button>
