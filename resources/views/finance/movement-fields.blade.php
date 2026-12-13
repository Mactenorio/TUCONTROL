<div class="form-pair">
    <label class="form-label">Tipo<select class="form-select" name="type">
        <option value="expense" @selected(old('type', $movement?->type) === 'expense')>Gasto</option>
        <option value="income" @selected(old('type', $movement?->type) === 'income')>Ingreso</option>
    </select></label>
    <label class="form-label">Cuenta<select class="form-select" name="account_id" required>
        @foreach($accounts as $account)<option value="{{ $account->id }}" data-kind="{{ $account->kind }}" @if($movement?->type === 'income' && $movement->account_id === $account->id) data-existing-income @endif @selected(old('account_id', $movement?->account_id ?? $accountId) == $account->id)>{{ $account->name }}</option>@endforeach
    </select></label>
</div>
<label class="form-label">Categoría<select class="form-select" name="category_id" required>
    @foreach($categories as $category)<option value="{{ $category->id }}" data-type="{{ $category->type }}" @selected(old('category_id', $movement?->category_id) == $category->id)>{{ $category->name }} ({{ $category->type === 'income' ? 'ingreso' : 'gasto' }})</option>@endforeach
</select></label>
<div class="form-pair">
    <label class="form-label">Monto (L)<input name="amount" class="form-control" inputmode="decimal" value="{{ old('amount', $movement ? \App\Support\Money::decimal($movement->amount_cents) : '') }}" placeholder="180.50" maxlength="10" required></label>
    <label class="form-label">Fecha<input type="date" name="occurred_on" class="form-control" max="{{ today()->toDateString() }}" value="{{ old('occurred_on', $movement?->occurred_on->toDateString() ?? today()->toDateString()) }}" required></label>
</div>
<label class="form-label">Nota<input name="note" class="form-control" maxlength="160" value="{{ old('note', $movement?->note) }}" placeholder="Opcional"></label>
