<?php if(collect($timeline)->sum('income') || collect($timeline)->sum('expense')): ?>
    <div class="chart"><canvas data-trend="<?php echo e(json_encode($timeline, JSON_THROW_ON_ERROR)); ?>" role="img" aria-label="Ingresos y gastos de los últimos seis meses"></canvas></div>
    <details class="chart-data mt-3"><summary>Ver los valores de la gráfica</summary>
        <table class="table table-sm mt-2">
            <thead><tr><th>Mes</th><th class="text-end">Ingresos</th><th class="text-end">Gastos</th></tr></thead>
            <tbody><?php $__currentLoopData = $timeline; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <tr><td><?php echo e($row['label']); ?></td><td class="text-end"><?php echo e(\App\Support\Money::display($row['income'])); ?></td><td class="text-end"><?php echo e(\App\Support\Money::display($row['expense'])); ?></td></tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></tbody>
        </table>
    </details>
<?php else: ?>
    <p class="empty mb-0">Registra un ingreso o gasto para ver la tendencia de seis meses.</p>
<?php endif; ?>
<?php /**PATH C:\Users\ruben\OneDrive\Documents\ChatGPT\PROYECTO IA\TUCONTROL\resources\views/finance/trend.blade.php ENDPATH**/ ?>