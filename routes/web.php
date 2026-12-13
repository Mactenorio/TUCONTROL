<?php

use App\Http\Controllers\AssistantController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CaptureController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\FixedExpenseController;
use App\Http\Controllers\LedgerController;
use App\Http\Controllers\PasswordRecoveryController;
use App\Http\Controllers\TransferController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => to_route('dashboard'));
Route::middleware('guest')->group(function (): void {
    Route::view('/entrar', 'auth', ['register' => false])->name('login');
    Route::post('/entrar', [AuthController::class, 'login'])->middleware('throttle:8,1');
    Route::get('/recuperar-contrasena', [PasswordRecoveryController::class, 'requestForm'])->name('password.request');
    Route::post('/recuperar-contrasena', [PasswordRecoveryController::class, 'send'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/restablecer-contrasena/{token}', [PasswordRecoveryController::class, 'resetForm'])->where('token', '[a-f0-9]{64}')->name('password.reset');
    Route::post('/restablecer-contrasena', [PasswordRecoveryController::class, 'reset'])->middleware('throttle:8,1')->name('password.update');
    Route::view('/registro', 'auth', ['register' => true])->name('register');
    Route::post('/registro', [AuthController::class, 'register'])->middleware('throttle:5,1');
});

Route::middleware(['auth', 'auth.session'])->group(function (): void {
    Route::post('/salir', [AuthController::class, 'logout'])->name('logout');
    Route::get('/panel', [LedgerController::class, 'dashboard'])->name('dashboard');
    Route::get('/movimientos', [LedgerController::class, 'index'])->name('movements.index');
    Route::get('/movimientos/{movement}/editar', [LedgerController::class, 'editMovement'])->whereNumber('movement')->name('movements.edit');
    Route::patch('/movimientos/{movement}', [LedgerController::class, 'updateMovement'])->whereNumber('movement')->name('movements.update');
    Route::get('/movimientos/{movement}/historial', [LedgerController::class, 'movementHistory'])->whereNumber('movement')->name('movements.history');
    Route::delete('/movimientos/{movement}', [LedgerController::class, 'annulMovement'])->whereNumber('movement')->name('movements.annul');
    Route::post('/movimientos/{movement}/recuperar', [LedgerController::class, 'restoreMovement'])->whereNumber('movement')->name('movements.restore');
    Route::get('/capturar', [CaptureController::class, 'index'])->name('capture.index');
    Route::post('/capturar', [CaptureController::class, 'prepare'])->middleware('throttle:5,1')->name('capture.prepare');
    Route::post('/capturar/avance', [CaptureController::class, 'preview'])->middleware('throttle:30,1,voice-preview')->name('capture.preview');
    Route::post('/capturar/transcribir', [CaptureController::class, 'transcribe'])->middleware('throttle:20,1,voice')->name('capture.transcribe');
    Route::get('/cuentas', [FinanceController::class, 'accounts'])->name('accounts.index');
    Route::patch('/cuentas/{account}/saldo-inicial', [LedgerController::class, 'updateOpening'])->whereNumber('account')->name('accounts.opening');
    Route::get('/tarjetas', [FinanceController::class, 'cards'])->name('cards.index');
    Route::get('/tarjetas/{account}/pago', [TransferController::class, 'paymentForm'])->whereNumber('account')->name('cards.payment.form');
    Route::post('/tarjetas/{account}/pago', [TransferController::class, 'storePayment'])->whereNumber('account')->name('cards.payment.store');
    Route::patch('/tarjetas/{account}', [LedgerController::class, 'updateCard'])->whereNumber('account')->name('cards.update');
    Route::patch('/cuentas/{account}/ahorro', [LedgerController::class, 'updateSavingsAccount'])->whereNumber('account')->name('accounts.savings');
    Route::post('/transferencias', [TransferController::class, 'store'])->name('transfers.store');
    Route::post('/transferencias/confirmar', [TransferController::class, 'confirm'])->name('transfers.confirm');
    Route::post('/ahorro/meta', [FinanceController::class, 'savingsGoal'])->name('savings.goal');
    Route::get('/presupuestos', [FinanceController::class, 'budgets'])->name('budgets.index');
    Route::post('/presupuestos', [FinanceController::class, 'saveBudget'])->name('budgets.store');
    Route::delete('/presupuestos/{budget}', [FinanceController::class, 'deleteBudget'])->whereNumber('budget')->name('budgets.destroy');
    Route::get('/gastos-fijos', [FixedExpenseController::class, 'index'])->name('fixed.index');
    Route::post('/gastos-fijos', [FixedExpenseController::class, 'store'])->name('fixed.store');
    Route::get('/gastos-fijos/{expense}/editar', [FixedExpenseController::class, 'edit'])->whereNumber('expense')->name('fixed.edit');
    Route::patch('/gastos-fijos/{expense}', [FixedExpenseController::class, 'update'])->whereNumber('expense')->name('fixed.update');
    Route::post('/gastos-fijos/{expense}/atender', [FixedExpenseController::class, 'complete'])->whereNumber('expense')->name('fixed.complete');
    Route::delete('/gastos-fijos/{expense}', [FixedExpenseController::class, 'destroy'])->whereNumber('expense')->name('fixed.destroy');
    Route::post('/categorias', [FinanceController::class, 'category'])->name('categories.store');
    Route::post('/alertas/umbral', [FinanceController::class, 'threshold'])->name('alerts.threshold');
    Route::get('/reportes', [FinanceController::class, 'report'])->name('reports.index');
    Route::get('/reportes/csv', [FinanceController::class, 'csv'])->name('reports.csv');
    Route::post('/movimientos', [LedgerController::class, 'store'])->name('movements.store');
    Route::post('/cuentas', [LedgerController::class, 'account'])->name('accounts.store');
    Route::post('/tema', [LedgerController::class, 'theme'])->name('theme');
    Route::post('/asistente/voz', [AssistantController::class, 'speak'])->middleware('throttle:30,1,narration')->name('assistant.speak');
    Route::get('/asistente', [AssistantController::class, 'index'])->name('assistant');
    Route::post('/asistente', [AssistantController::class, 'reply'])->middleware('throttle:20,1,assistant-message')->name('assistant.reply');
    Route::post('/asistente/{exchange}/revision', [AssistantController::class, 'review'])->whereNumber('exchange')->middleware('throttle:20,1,assistant-review')->name('assistant.review');
    Route::get('/administracion', function (Request $request) {
        abort_unless($request->user()->isAdmin(), 403);
        return view('admin');
    })->name('admin');
});
