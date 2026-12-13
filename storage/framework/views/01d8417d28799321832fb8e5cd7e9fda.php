<!doctype html>
<html lang="es" data-bs-theme="<?php echo e(auth()->user()?->theme ?? 'light'); ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
    <title><?php echo $__env->yieldContent('title', 'Panel'); ?> · TUCONTROL</title>
    <link rel="stylesheet" href="<?php echo e(asset('lib/bootstrap.min.css')); ?>">
    <link rel="stylesheet" href="<?php echo e(asset('css/app.css')); ?>">
    <link rel="stylesheet" href="<?php echo e(asset('css/finance.css')); ?>">
    <?php echo $__env->yieldPushContent('head'); ?>
    <script src="<?php echo e(asset('js/finance.js')); ?>" defer></script>
    <script src="<?php echo e(asset('js/app.js')); ?>" defer></script>
</head>
<body>
<div class="shell <?php echo e(auth()->check() ? 'shell-private' : ''); ?>">
    <aside class="sidebar">
        <a class="brand" href="<?php echo e(route('dashboard')); ?>"><span class="brand-mark" aria-hidden="true">T</span>TUCONTROL</a>
        <?php if(auth()->guard()->check()): ?>
        <p class="side-caption">FINANZAS PERSONALES</p>
        <nav aria-label="Menú principal">
            <?php $__currentLoopData = [
                ['dashboard', 'Resumen', 'M3 3h7v7H3z M14 3h7v7h-7z M3 14h7v7H3z M14 14h7v7h-7z'],
                ['movements.index', 'Movimientos', 'M3 7h17l-4-4 M21 17H4l4 4'],
                ['accounts.index', 'Bancos y efectivo', 'M3 9h18L12 3z M5 10v8 M12 10v8 M19 10v8 M3 21h18'],
                ['cards.index', 'Tarjetas de crédito', 'M3 5h18v14H3z M3 9h18 M6 15h4'],
                ['budgets.index', 'Presupuestos', 'M4 4h16v16H4z M8 9h8 M8 13h8 M8 17h5'],
                ['reports.index', 'Análisis y reportes', 'M4 3v17h17 M8 16v-5 M13 16V7 M18 16V4'],
                ['assistant', 'Asistente IA', 'M4 4h16v12H9l-5 4z M8 9h8 M8 12h5'],
            ]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$name, $label, $icon]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <a href="<?php echo e(route($name)); ?>" <?php if(request()->routeIs($name)): ?> aria-current="page" <?php endif; ?>>
                    <svg class="nav-icon" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"><path d="<?php echo e($icon); ?>"/></svg>
                    <?php echo e($label); ?>

                </a>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            <?php if(auth()->user()->isAdmin()): ?>
                <a href="<?php echo e(route('admin')); ?>" <?php if(request()->routeIs('admin')): ?> aria-current="page" <?php endif; ?>>Administración</a>
            <?php endif; ?>
        </nav>
        <div class="side-footer">
            <form method="post" action="<?php echo e(route('theme')); ?>">
                <?php echo csrf_field(); ?>
                <button class="btn btn-outline-light btn-sm w-100" name="theme" value="<?php echo e(auth()->user()->theme === 'dark' ? 'light' : 'dark'); ?>">Modo <?php echo e(auth()->user()->theme === 'dark' ? 'claro' : 'oscuro'); ?></button>
            </form>
            <form method="post" action="<?php echo e(route('logout')); ?>">
                <?php echo csrf_field(); ?>
                <button class="btn btn-outline-light btn-sm w-100">Cerrar sesión</button>
            </form>
        </div>
        <?php endif; ?>
    </aside>
    <main class="main">
        <?php if(session('status')): ?> <div class="alert alert-success" role="status"><?php echo e(session('status')); ?></div> <?php endif; ?>
        <?php if($errors->any()): ?>
            <div class="alert alert-danger" role="alert">
                <strong>Revisa estos datos:</strong>
                <ul class="mb-0"><?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><li><?php echo e($error); ?></li><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></ul>
            </div>
        <?php endif; ?>
        <?php echo $__env->yieldContent('content'); ?>
    </main>
</div>
</body>
</html>
<?php /**PATH C:\Users\ruben\OneDrive\Documents\ChatGPT\PROYECTO IA\TUCONTROL\resources\views/layout.blade.php ENDPATH**/ ?>