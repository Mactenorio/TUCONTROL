<?php if($movements->isEmpty()): ?>
    <p class="empty mb-0">Todavía no hay movimientos para mostrar.</p>
<?php else: ?>
    <div class="table-responsive">
        <table class="table finance-table align-middle mb-0">
            <thead><tr><th scope="col">Detalle</th><th scope="col">Cuenta</th><th scope="col">Fecha</th><th scope="col" class="text-end">Monto</th></tr></thead>
            <tbody>
                <?php $__currentLoopData = $movements; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $movement): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <tr>
                        <td><strong><?php echo e($movement->category->name); ?></strong><?php if($movement->note): ?><small class="d-block text-body-secondary"><?php echo e($movement->note); ?></small><?php endif; ?></td>
                        <td><?php echo e($movement->account->name); ?></td>
                        <td class="text-nowrap"><?php echo e($movement->occurred_on->format('d/m/Y')); ?></td>
                        <td class="text-end text-nowrap <?php echo e($movement->type === 'income' ? 'amount-income' : 'amount-expense'); ?>"><?php echo e($movement->type === 'income' ? '+' : '−'); ?><?php echo e(\App\Support\Money::display($movement->amount_cents)); ?></td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?php /**PATH C:\Users\ruben\OneDrive\Documents\ChatGPT\PROYECTO IA\TUCONTROL\resources\views/finance/movement-table.blade.php ENDPATH**/ ?>