<?php $__env->startSection('title', 'Bancos y efectivo'); ?>
<?php $__env->startSection('content'); ?>
<?php (use App\Support\Money); ?>
<header class="page-heading">
    <p class="eyebrow">MIS CUENTAS</p><h1>Bancos y efectivo</h1>
    <p>Saldos calculados con los movimientos que registras en TUCONTROL.</p>
</header>
<div class="kpi-grid kpi-three">
    <section class="panel kpi"><span class="kpi-label">Total registrado</span><strong><?php echo e(Money::display($accounts->sum('net_cents'))); ?></strong></section>
    <section class="panel kpi"><span class="kpi-label">En bancos</span><strong><?php echo e(Money::display($accounts->where('kind', 'bank')->sum('net_cents'))); ?></strong></section>
    <section class="panel kpi"><span class="kpi-label">En efectivo</span><strong><?php echo e(Money::display($accounts->where('kind', 'cash')->sum('net_cents'))); ?></strong></section>
</div>
<div class="finance-grid">
    <section class="panel finance-card">
        <header class="section-head"><h2>Mis saldos</h2></header>
        <?php $__empty_1 = true; $__currentLoopData = $accounts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $account): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <div class="account-row">
                <div><span class="soft-pill"><?php echo e(\App\Models\Account::KIND_LABELS[$account->kind]); ?></span><h3><?php echo e($account->name); ?></h3></div>
                <div class="text-end"><strong><?php echo e(Money::display($account->net_cents)); ?></strong><a class="d-block" href="<?php echo e(route('movements.index', ['account_id' => $account->id])); ?>">Ver movimientos →</a></div>
            </div>
            <details class="pb-3">
                <summary>Editar saldo inicial</summary>
                <form method="post" action="<?php echo e(route('accounts.opening', $account)); ?>" class="inline-form mt-2">
                    <?php echo csrf_field(); ?> <?php echo method_field('PATCH'); ?>
                    <label class="form-label mb-0">Saldo inicial (L)<input name="opening" class="form-control" inputmode="decimal" maxlength="10" value="<?php echo e(Money::decimal($account->opening_cents)); ?>"></label>
                    <button class="btn btn-outline-primary">Actualizar</button>
                </form>
            </details>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <p class="empty mb-0">Agrega una cuenta para empezar.</p>
        <?php endif; ?>
    </section>
    <section class="panel finance-card">
        <header class="section-head"><h2>Agregar cuenta</h2></header>
        <form method="post" action="<?php echo e(route('accounts.store')); ?>" class="stack">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="from" value="accounts">
            <label class="form-label">Nombre de la cuenta<input class="form-control" name="name" maxlength="70" value="<?php echo e(old('name')); ?>" placeholder="Ej. Banco principal" required></label>
            <label class="form-label">Tipo<select class="form-select" name="kind">
                <option value="bank">Banco</option><option value="cash" <?php if(old('kind') === 'cash'): echo 'selected'; endif; ?>>Efectivo</option>
            </select></label>
            <label class="form-label">Saldo inicial (L)<input class="form-control" name="opening" inputmode="decimal" maxlength="10" placeholder="0.00" value="<?php echo e(old('opening')); ?>"></label>
            <small class="text-body-secondary">Ingresa el saldo al comenzar tu registro. El saldo inicial no forma parte de los ingresos del mes.</small>
            <button class="btn btn-primary">Crear cuenta</button>
        </form>
    </section>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\ruben\OneDrive\Documents\ChatGPT\PROYECTO IA\TUCONTROL\resources\views/accounts.blade.php ENDPATH**/ ?>