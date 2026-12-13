<?php

namespace App\Services;

use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class FinancialAssistant
{
    private const MONTHS = [
        'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto',
        'septiembre', 'octubre', 'noviembre', 'diciembre',
    ];

    public function __construct(private Finance $finance) {}

    public function monthlyBudgets(User $user): string
    {
        $budgets = $this->finance->budgets($user, today()->startOfMonth());
        if ($budgets->isEmpty()) {
            return 'Aún no tienes presupuestos para este mes. Puedes crear uno en Presupuestos.';
        }
        return "Tus presupuestos de este mes:\n".$budgets->map(fn ($b) => $b->category->name
            .' · Límite '.Money::display($b->limit_cents).' · Gastado '.Money::display($b->spent_cents)
            .' · Disponible '.Money::display($b->limit_cents - $b->spent_cents))->join("\n");
    }

    public function recentMovements(User $user, ?string $type): string
    {
        $items = $user->movements()->when($type, fn ($q) => $q->where('type', $type))->with(['category', 'account'])
            ->orderByDesc('occurred_on')->orderByDesc('id')->limit(5)->get();
        if ($items->isEmpty()) {
            return 'Aún no encuentro movimientos registrados para esa consulta.';
        }
        $lines = $items->map(fn ($m) => $m->occurred_on->format('d/m/Y').' · '.$m->category->name.' · '.Money::display($m->amount_cents).' · '.$m->account->name);
        return "Estos son los registros más recientes:\n".$lines->join("\n");
    }

    public function savingsReport(User $user): string
    {
        $data = $this->finance->savings($user, today()->startOfMonth(), $this->finance->accounts($user));
        return $data['configured'] ? 'Este mes tu aporte neto a las cuentas de ahorro es '.Money::display($data['saved']).'.'
            : 'Aún no tienes una cuenta bancaria marcada para ahorro.';
    }

    public function reply(User $user, string $message): string
    {
        $question = Str::squish(Str::lower(Str::ascii($message)));
        if (preg_match('/\bpor que (?:gaste|estoy gastando) mas\b/', $question)) {
            return $this->compareSpending($user);
        }
        if (preg_match('/^(?:¿)?cuanto (?:llevo gastado|gaste) en (.+?)(?: este mes)?\??$/', $question, $matches)) {
            $category = $user->categories()->where('type', 'expense')->get()
                ->first(fn ($c) => Str::lower(Str::ascii($c->name)) === trim($matches[1], ' ?.'));
            if ($category) {
                $this->rememberExpenses($user, $category, today()->startOfMonth(), today()->endOfMonth());
                $spent = $this->finance->during($user->movements(), today()->startOfMonth())
                    ->where('category_id', $category->id)->where('type', 'expense')->sum('amount_cents');
                return 'Este mes llevas '.Money::display((int) $spent).' en '.$category->name.'.';
            }
            if (str_contains($question, 'llevo gastado')) {
                return '¿Qué categoría de gastos quieres consultar este mes? Tienes '.$user->categories()->where('type', 'expense')->pluck('name')->join(', ', ' y ').'.';
            }
        }
        $question = preg_replace('/\bsetiembre\b/', 'septiembre', $question);
        if (preg_match('/\b(donde (?:estoy gastando|gasto|gaste) mas|resumen financiero)\b/', $question)) {
            $month = today()->startOfMonth();
            if (str_contains($question, 'mes pasado')) {
                $month->subMonth();
            } elseif (preg_match('/\b(ayer|semana|enero|febrero|marzo|abril|mayo|junio|julio|agosto|septiembre|octubre|noviembre|diciembre)\b/', $question)) {
                return 'Para este resumen puedo revisar el mes actual o el mes pasado. ¿Cuál quieres consultar?';
            }
            $data = $this->finance->summary($user, $month);
            $top = $data['byCategory']->first();
            session()->forget('assistant.expenses.'.$user->id);
            if ($top) $this->rememberExpenses($user, $top->category, $month, $month->copy()->endOfMonth());
            return $month->locale('es')->translatedFormat('F Y').' · Ingresos '.Money::display($data['current']['income'])
                .' · Gastos '.Money::display($data['current']['expense']).'. '
                .($top ? 'La categoría con más gasto fue '.$top->category->name.' con '.Money::display((int) $top->total).'.' : 'Sin gastos registrados.');
        }
        $context = 'assistant.query.'.$user->id;
        $previous = session($context);
        if ($previous && $previous['expires'] < now()->timestamp) {
            session()->forget($context);
            $previous = null;
        }
        if (preg_match('/\b(pendientes?|por pagar|me falta pagar|tengo que pagar|proximos pagos)\b/', $question)) {
            session()->forget($context);
            return $this->pendingPayments($user);
        }
        $topic = match (true) {
            preg_match('/\b(transferencias?|transferi|traspasos?)\b/', $question) === 1 => 'transfers',
            preg_match('/\b(gastos?|gaste|gastado|egresos?|compras?)\b/', $question) === 1 => 'expenses',
            preg_match('/\b(ingresos?|ingrese|gane)\b/', $question) === 1 => 'income',
            preg_match('/\b(efectivo|metalico)\b/', $question) === 1 => 'cash',
            default => null,
        };

        if (!$topic && $previous && preg_match('/\b(ayer|hoy|anteayer|mes|enero|febrero|marzo|abril|mayo|junio|julio|agosto|septiembre|octubre|noviembre|diciembre)\b|\d{1,2}\/\d{1,2}/', $question)) {
            $topic = $previous['topic'];
        }
        if ($topic === null) {
            return 'Puedo consultar gastos, ingresos, transferencias y saldo en efectivo. Prueba con «¿Cuánto gasté en enero?», «¿Qué transferencias hice hoy?» o «¿Cuánto tengo en efectivo?».';
        }

        if ($topic === 'cash') {
            session()->forget($context);
            return $this->cash($user);
        }

        session()->put($context, ['topic' => $topic, 'expires' => now()->addMinutes(15)->timestamp]);
        if (preg_match('/\bmes\b.*\bayer\b|\bayer\b.*\bmes\b/', $question)) {
            return '¿Te refieres solo al día de ayer o al mes pasado completo?';
        }
        $period = $this->period($question, $topic === 'transfers');
        if ($period === null) {
            return 'Indica una fecha válida o un mes. Por ejemplo, «Transferencias del 15/01/2026», «Gastos de enero de 2026» o «Ingresos del mes pasado».';
        }
        [$start, $end, $label] = $period;

        return $topic === 'transfers'
            ? $this->transfers($user, $start, $end, $label)
            : $this->movements($user, $start, $end, $label, $topic);
    }

    private function pendingPayments(User $user): string
    {
        $pending = $user->fixedExpenses()->whereNull('completed_at')->orderBy('due_on')->orderBy('id')->limit(11)->get();
        $lines = $pending->take(10)->map(fn ($item) => '• '.$item->name.' · '.Money::display($item->amount_cents).' · '.$item->due_on->format('d/m/Y')
            .($item->due_on->isBefore(today()) ? ' (vencido)' : ''));
        $reply = $lines->isEmpty() ? 'Tu agenda de gastos fijos no tiene pagos pendientes.' : "Pagos pendientes en tu agenda:\n".$lines->join("\n");
        if ($pending->count() > 10) {
            $reply .= "\nMostré los diez primeros por vencimiento.";
        }
        $cards = $this->finance->accounts($user)->filter(fn ($account) => $account->kind === 'card' && $account->net_cents < 0);
        foreach ($cards as $card) {
            $reply .= "\n• ".$card->name.' · deuda registrada '.Money::display(-$card->net_cents)
                .($card->next_due ? ' · próxima fecha de pago '.$card->next_due->format('d/m/Y') : '');
        }
        return $reply;
    }

    private function period(string $question, bool $defaultToToday): ?array
    {
        $today = today();
        if (preg_match('/\b(entre|desde|hasta|semanas?|trimestres?|semestres?)\b/', $question)) {
            return null;
        }
        if (preg_match('/\b(\d{4})-(\d{1,2})-(\d{1,2})\b/', $question, $parts)) {
            [, $year, $month, $day] = $parts;
        } elseif (preg_match('~\b(\d{1,2})/(\d{1,2})(?:/(\d{4}))?\b(?!/)~', $question, $parts)) {
            [, $day, $month] = $parts;
            $year = $parts[3] ?? $today->year;
        }
        if (isset($year)) {
            return (int) $year >= 1000 && checkdate((int) $month, (int) $day, (int) $year)
                ? $this->day($today->copy()->setDate((int) $year, (int) $month, (int) $day))
                : null;
        }

        $months = implode('|', self::MONTHS);
        if (preg_match('/\b(?:(\d{1,2})\s+de\s+)?('.$months.')(?:\s+(?:de(?:l)?\s+)?(\d{4}))?\b/', $question, $parts)) {
            $month = array_search($parts[2], self::MONTHS, true) + 1;
            $year = (int) ($parts[3] ?? $today->year);
            $day = (int) ($parts[1] ?: 1);
            if ($year < 1000 || ! checkdate($month, $day, $year)) {
                return null;
            }
            $date = $today->copy()->setDate($year, $month, $day);

            return $parts[1] === '' ? $this->month($date) : $this->day($date);
        }

        return match (true) {
            preg_match('/\banteayer\b/', $question) === 1 => $this->day($today->subDays(2)),
            preg_match('/\bayer\b/', $question) === 1 => $this->day($today->subDay()),
            preg_match('/\bhoy\b/', $question) === 1 => $this->day($today),
            preg_match('/\bmes (?:pasado|anterior)\b/', $question) === 1 => $this->month($today->startOfMonth()->subMonth()),
            preg_match('/\b(?:este mes|mes actual)\b/', $question) === 1 => $this->month($today),
            preg_match('/\b(?:mes|ano|manana|\d+)\b/', $question) === 1 => null,
            default => $defaultToToday ? $this->day($today) : $this->month($today),
        };
    }

    private function rememberExpenses(User $user, $category, Carbon $from, Carbon $to): void
    {
        session()->put('assistant.expenses.'.$user->id, [
            'filters' => ['category_id' => $category->id, 'desde' => $from->toDateString(), 'hasta' => $to->toDateString()],
            'expires' => now()->addMinutes(15)->timestamp,
        ]);
    }

    public function expenseFollowup(User $user, string $message): ?array
    {
        $text = Str::lower(Str::ascii($message));
        if (!preg_match('/\b(?:cuales fueron|ensename|muestrame|ver|detalla|desglosa)\b.{0,32}\b(?:esas compras|esos gastos|esos movimientos|las compras|el detalle)\b/', $text)) {
            return null;
        }
        $context = session('assistant.expenses.'.$user->id);
        if (($context['expires'] ?? 0) < now()->timestamp) {
            return ['reply' => '¿De qué categoría? Puedes empezar con «¿Dónde gasto más este mes?» y después pedirme el detalle.'];
        }
        $filters = $context['filters'];
        $category = $user->categories()->findOrFail($filters['category_id']);
        $items = $user->movements()->where('type', 'expense')->where('category_id', $category->id)
            ->whereBetween('occurred_on', [$filters['desde'], $filters['hasta']])->with('account')
            ->orderByDesc('occurred_on')->orderByDesc('id')->limit(5)->get();
        $lines = $items->map(fn ($m) => $m->occurred_on->format('d/m').' · '.Money::display($m->amount_cents)
            .' · '.($m->note ?: $category->name).' · '.$m->account->name);
        return ['reply' => $category->name.' del '.$filters['desde'].' al '.$filters['hasta'].".\n"
            .($lines->isEmpty() ? 'Sin gastos activos en ese período.' : "Últimos gastos:\n".$lines->join("\n")),
            'ledger_url' => route('movements.index', $filters).'#historial'];
    }

    private function compareSpending(User $user): string
    {
        session()->forget('assistant.expenses.'.$user->id);
        $today = today();
        $current = $today->copy()->startOfMonth();
        $previous = $current->copy()->subMonth();
        $days = min($today->day, $previous->daysInMonth);
        $totals = fn ($start) => $this->finance->duringDates($user->movements(), $start, $start->copy()->addDays($days - 1))
            ->where('type', 'expense')->selectRaw('category_id, SUM(amount_cents) AS total')
            ->groupBy('category_id')->pluck('total', 'category_id');
        $now = $totals($current);
        $before = $totals($previous);
        $period = 'Comparé los primeros '.$days.' días de este mes y del anterior.';
        if ($now->isEmpty() || $before->isEmpty()) {
            return $period.' Falta gasto registrado en uno de los períodos para explicar el cambio.';
        }
        $difference = (int) ($now->sum() - $before->sum());
        $answer = $period.' Gastaste '.Money::display((int) $now->sum()).' frente a '.Money::display((int) $before->sum()).'.';
        if ($difference <= 0) {
            return $answer.($difference === 0 ? ' El gasto registrado fue igual.' : ' El gasto bajó '.Money::display(-$difference).'.');
        }
        $changes = $now->map(fn ($value, $id) => $value - $before->get($id, 0))->sortDesc();
        $category = $user->categories()->findOrFail($changes->keys()->first());
        $this->rememberExpenses($user, $category, $current, $current->copy()->addDays($days - 1));
        return $answer.' El mayor aumento fue en '.$category->name.': '.Money::display((int) $changes->first()).' más. Puedes pedirme «enséñame esas compras».';
    }

    private function day(Carbon $date): array
    {
        return [$date, $date, $date->format('d/m/Y')];
    }

    private function month(Carbon $date): array
    {
        $start = $date->copy()->startOfMonth();

        return [$start, $start->copy()->endOfMonth(), self::MONTHS[$date->month - 1].' de '.$date->year];
    }

    private function movements(User $user, Carbon $start, Carbon $end, string $label, string $topic): string
    {
        $expense = $topic === 'expenses';
        $groups = $this->finance->duringDates($user->movements(), $start, $end)
            ->where('type', $expense ? 'expense' : 'income')
            ->with('category')
            ->selectRaw('category_id, COUNT(*) AS entries, SUM(amount_cents) AS total')
            ->groupBy('category_id')->orderByDesc('total')->orderBy('category_id')->get();
        $name = $expense ? 'gastos' : 'ingresos';
        if ($groups->isEmpty()) {
            return "No encontré {$name} registrados para {$label}.";
        }

        $lines = $groups->take(5)->map(fn ($group) =>
            '• '.$group->category->name.' · '.Money::display((int) $group->total));
        $summary = ucfirst($name).' totales de '.$label.' en todas tus cuentas: '
            .Money::display((int) $groups->sum('total')).' en '.$groups->sum('entries').' movimientos.';

        return $summary."\n".$lines->implode("\n")
            .($groups->count() > 5 ? "\nMostré las 5 categorías con mayor monto." : '');
    }

    private function transfers(User $user, Carbon $start, Carbon $end, string $label): string
    {
        $query = $this->finance->duringDates($user->transfers(), $start, $end);
        $totals = (clone $query)->selectRaw('COUNT(*) AS entries, SUM(amount_cents) AS total')->first();
        if ((int) $totals->entries === 0) {
            return "No encontré transferencias ni pagos de tarjeta registrados para {$label}.";
        }

        $lines = $query->with(['source', 'destination'])->latest('occurred_on')->latest('id')->limit(8)->get()
            ->map(fn ($item) => '• '.$item->occurred_on->format('d/m/Y').' · '.$item->source->name
                .' → '.$item->destination->name.' · '.Money::display($item->amount_cents)
                .($item->destination->kind === 'card' ? ' (pago de tarjeta)' : ''));

        return "Transferencias y pagos de tarjeta de {$label}: {$totals->entries} por "
            .Money::display((int) $totals->total).".\n".$lines->implode("\n")
            .((int) $totals->entries > 8 ? "\nMostré los 8 más recientes." : '');
    }

    private function cash(User $user): string
    {
        $accounts = $this->finance->accounts($user)->where('kind', 'cash');
        if ($accounts->isEmpty()) {
            return 'Todavía no tienes cuentas de efectivo registradas en Bancos y efectivo.';
        }

        $total = Money::display((int) $accounts->sum('net_cents'));
        $lines = $accounts->map(fn ($account) => '• '.$account->name.' · '.Money::display($account->net_cents));

        return "Tu saldo actual en efectivo según tus registros es {$total}.\n".$lines->implode("\n");
    }
}
