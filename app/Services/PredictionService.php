<?php

namespace App\Services;

use App\Models\User;
use App\Support\Money;

final class PredictionService
{
    public function reply(User $user): string
    {
        $month = today()->startOfMonth();
        $finance = app(Finance::class);
        $months = array_slice($finance->summary($user, $month->copy()->subMonth())['timeline'], -3);
        if (collect($months)->contains(fn ($row) => !$row['income'] && !$row['expense'])) {
            return 'Necesito registros en cada uno de los últimos tres meses completos para estimar tu gasto y tu margen de ahorro.';
        }
        $average = (int) round(array_sum(array_column($months, 'expense')) / 3);
        $income = (int) round(array_sum(array_column($months, 'income')) / 3);
        $change = $months[2]['expense'] - $months[0]['expense'];
        $trend = $change > 0 ? 'subió' : ($change < 0 ? 'bajó' : 'se mantuvo');
        $accounts = $finance->accounts($user);
        $contributions = [];
        for ($offset = 3; $offset >= 1; $offset--) {
            $savings = $finance->savings($user, $month->copy()->subMonths($offset), $accounts);
            if ($savings['configured']) {
                $contributions[] = $savings['saved'];
            }
        }
        $savingForecast = $contributions
            ? ' El aporte mensual esperado a tus cuentas de ahorro es '.Money::display((int) round(array_sum($contributions) / count($contributions))).'.'
            : ' Para proyectar aportes reales al ahorro necesitas una cuenta marcada para ahorro.';
        $history = collect($months)->map(fn ($r) => $r['label'].' · '.Money::display($r['expense']))->join('; ');
        return 'Si se mantiene el promedio de los tres últimos meses completos, el gasto mensual esperado es '.Money::display($average)
            .' y el margen de ahorro estimado (ingresos menos gastos) es '.Money::display($income - $average)
            .". Gasto registrado por mes: ".$history.". Entre el primer y el último mes el gasto ".$trend.'.'.$savingForecast.' Es una estimación basada en lo registrado.';
    }

    public function monthProjection(User $user): string
    {
        $month = today()->startOfMonth();
        $current = app(Finance::class)->summary($user, $month)['current'];
        $elapsed = max(1, today()->day);
        $days = today()->daysInMonth;
        $project = fn (int $cents): int => (int) round($cents * $days / $elapsed);
        $income = $project((int) $current['income']);
        $expense = $project((int) $current['expense']);
        $net = $income - $expense;

        return 'Proyección al cierre de '.today()->locale('es')->translatedFormat('F').', al ritmo registrado hasta hoy: ingresos '.Money::display($income).', gastos '.Money::display($expense).' y diferencia estimada '.Money::display($net).'. Es una estimación lineal basada solo en los movimientos de este mes; no considera ingresos o gastos futuros que aún no registraste.';
    }
}
