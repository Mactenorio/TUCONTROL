<div class="budget-meter">
    <div class="meter-heading"><strong><?php echo e($budget->category->name); ?></strong><span><?php echo e(number_format($budget->usage, 0)); ?> %</span></div>
    <progress class="<?php echo e($budget->usage >= 100 ? 'meter-over' : ($budget->usage >= 80 ? 'meter-near' : '')); ?>" max="100" value="<?php echo e(min(100, $budget->usage)); ?>" aria-label="Presupuesto de <?php echo e($budget->category->name); ?>"></progress>
    <small><?php echo e(\App\Support\Money::display($budget->spent_cents)); ?> de <?php echo e(\App\Support\Money::display($budget->limit_cents)); ?> ·
        <?php if($budget->spent_cents > $budget->limit_cents): ?>
            Exceso <?php echo e(\App\Support\Money::display($budget->spent_cents - $budget->limit_cents)); ?>

        <?php else: ?>
            Restan <?php echo e(\App\Support\Money::display($budget->limit_cents - $budget->spent_cents)); ?>

        <?php endif; ?>
    </small>
</div>
<?php /**PATH C:\Users\ruben\OneDrive\Documents\ChatGPT\PROYECTO IA\TUCONTROL\resources\views/finance/budget-meter.blade.php ENDPATH**/ ?>