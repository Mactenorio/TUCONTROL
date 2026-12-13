<?php $__env->startSection('title', 'Resumen'); ?>
<?php echo $__env->make('finance.chart-assets', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

<?php $__env->startSection('content'); ?>
<?php
    use App\Support\Money;
    $income = $summary['current']['income'];
    $expense = $summary['current']['expense'];
    $liquidity = $accounts->where('kind', '!=', 'card')->sum('net_cents');
    $debt = $accounts->where('kind', 'card')->sum(fn ($account) => max(0, -$account->net_cents));
    $expenseChange = $expense - $summary['previous']['expense'];
?>
<header class="hero finance-hero">
    <div>
        <p class="eyebrow">VISTA GENERAL · <?php echo e($month->locale('es')->translatedFormat('F Y')); ?></p>
        <h1>Hola, <?php echo e(auth()->user()->name); ?></h1>
        <p class="mb-0">Ve cuánto tienes, en qué gastas y qué pagos se acercan.</p>
    </div>
    <a class="btn btn-light hero-action" href="<?php echo e(route('movements.index')); ?>#nuevo">+ Nuevo movimiento</a>
</header>

<div class="kpi-grid">
    <section class="panel kpi"><span class="kpi-label">Saldo disponible registrado</span><strong><?php echo e(Money::display($liquidity)); ?></strong><small>Bancos y efectivo</small></section>
    <section class="panel kpi"><span class="kpi-label">Ingresos del mes</span><strong class="amount-income"><?php echo e(Money::display($income)); ?></strong><small>Entradas registradas</small></section>
    <section class="panel kpi"><span class="kpi-label">Gastos del mes</span><strong class="amount-expense"><?php echo e(Money::display($expense)); ?></strong><small><?php echo e($expenseChange === 0 ? 'Sin cambio frente al mes anterior' : Money::display(abs($expenseChange)).($expenseChange > 0 ? ' más' : ' menos').' que el mes anterior'); ?></small></section>
    <section class="panel kpi"><span class="kpi-label">Deuda en tarjetas</span><strong><?php echo e(Money::display($debt)); ?></strong><small><a href="<?php echo e(route('cards.index')); ?>">Ver mis tarjetas</a></small></section>
</div>

<div class="finance-grid">
    <section class="panel finance-card">
        <header class="section-head"><div><p class="eyebrow">TENDENCIA</p><h2>Ingresos frente a gastos</h2></div><a href="<?php echo e(route('reports.index')); ?>">Ver reportes →</a></header>
        <?php echo $__env->make('finance.trend', ['timeline' => $summary['timeline']], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    </section>

    <section class="panel finance-card">
        <header class="section-head"><div><p class="eyebrow">SEGUIMIENTO</p><h2>Alertas</h2></div><span class="soft-pill">Este mes</span></header>
        <?php $__empty_1 = true; $__currentLoopData = $alerts['limits']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $budget): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <div class="alert-item"><span class="signal <?php echo e($budget->usage >= 100 ? 'signal-red' : ''); ?>"></span><div><strong><?php echo e($budget->category->name); ?></strong><small><?php echo e($budget->usage >= 100 ? 'Límite alcanzado' : 'Cerca del límite'); ?> · <?php echo e(number_format($budget->usage, 0)); ?> % usado</small></div></div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
        <?php endif; ?>
        <?php $__currentLoopData = $alerts['cards']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $card): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <div class="alert-item"><span class="signal"></span><div><strong><?php echo e($card->name); ?></strong><small>
                <?php if($card->credit_limit_cents && -$card->net_cents >= .8 * $card->credit_limit_cents): ?> Uso alto del crédito. <?php endif; ?>
                <?php if($card->next_due && $card->next_due->lte(today()->addDays(7))): ?> Vence <?php echo e($card->next_due->format('d/m')); ?>. <?php endif; ?>
            </small></div></div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        <?php $__currentLoopData = $alerts['large']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <div class="alert-item"><span class="signal signal-red"></span><div><strong>Gasto alto · <?php echo e(Money::display($item->amount_cents)); ?></strong><small><?php echo e($item->category->name); ?> · <?php echo e($item->account->name); ?> · <?php echo e($item->occurred_on->format('d/m')); ?></small></div></div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        <?php if(! $alerts['limits']->count() && ! $alerts['cards']->count() && ! $alerts['large']->count()): ?>
            <p class="empty">Sin alertas con tus límites y movimientos actuales.</p>
        <?php endif; ?>
        <form method="post" action="<?php echo e(route('alerts.threshold')); ?>" class="inline-form mt-3">
            <?php echo csrf_field(); ?>
            <label class="form-label mb-0">Alertar por gasto desde (L)
                <input class="form-control" name="threshold" inputmode="decimal" value="<?php echo e(old('threshold', Money::decimal(auth()->user()->large_expense_cents))); ?>" required>
            </label>
            <button class="btn btn-outline-primary">Guardar</button>
        </form>
    </section>

    <section class="panel finance-card">
        <header class="section-head"><div><p class="eyebrow">ACTIVIDAD</p><h2>Últimos movimientos</h2></div><a href="<?php echo e(route('movements.index')); ?>">Ver todos →</a></header>
        <?php echo $__env->make('finance.movement-table', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    </section>

    <section class="panel finance-card">
        <header class="section-head"><div><p class="eyebrow">PLANIFICACIÓN</p><h2>Presupuestos del mes</h2></div><a href="<?php echo e(route('budgets.index')); ?>">Gestionar →</a></header>
        <?php $__empty_1 = true; $__currentLoopData = $budgets->take(4); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $budget): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <?php echo $__env->make('finance.budget-meter', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <p class="empty mb-0">Crea un límite para Universidad, Vivienda u otra categoría que quieras controlar.</p>
        <?php endif; ?>
    </section>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\ruben\OneDrive\Documents\ChatGPT\PROYECTO IA\TUCONTROL\resources\views/dashboard.blade.php ENDPATH**/ ?>