<?php

namespace App\Services;

use App\Support\Money;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class ExpenseDraft
{
    private const AMOUNT = '\d+(?:[.,]\d+)*';

    private const DATE = '\b(?:\d{4}[-/]\d{1,2}[-/]\d{1,2}|\d{1,2}[-/]\d{1,2}[-/]\d{4})\b';

    public function receipt(string $text, Collection $categories): array
    {
        $lines = preg_split('/\R/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $totals = [];
        $dates = [];
        foreach ($lines as $index => $line) {
            $line = $this->normalize($line);
            if (preg_match('/\bfecha\b/', $line)) {
                $dates[] = $this->date($line);
            }
            if (! preg_match('/^\s*((?:gran total|total (?:a pagar|factura|general)|importe total|monto total)|total)\b\s*[:=]?\s*(.*)$/', $line, $match)) {
                continue;
            }
            $value = trim($match[2]) ?: $this->normalize($lines[$index + 1] ?? '');
            if (preg_match('/^(?:l\.?\s*|hnl\s*)?('.self::AMOUNT.')(?:\s*(?:l\.?|hnl))?$/', $value, $found)) {
                $totals[$match[1] === 'total' ? 0 : 1][] = $this->decimal($found[1]);
            }
        }

        $candidates = array_unique(array_filter($totals[1] ?? $totals[0] ?? []));
        $dates = array_unique(array_filter($dates));
        $merchant = trim($lines[0] ?? '');
        $note = preg_match('/\p{L}{3}/u', $merchant) ? Str::limit($merchant, 160, '') : '';

        return [
            'amount' => count($candidates) === 1 ? reset($candidates) : null,
            'occurred_on' => count($dates) === 1 ? reset($dates) : $this->date($text),
            'note' => $note,
            'category_id' => $this->category($text, $categories),
        ];
    }

    public function voice(string $text, Collection $categories, ?Collection $accounts = null): array
    {
        $accounts ??= collect();
        $normalizedText = app(MoneyNormalizer::class)->normalize($text);
        $normalized = $this->normalize($normalizedText);
        $withoutDates = preg_replace('~'.self::DATE.'~u', ' ', $normalized);
        $amount = null;

        if (! preg_match('/\b(?:usd|eur|dolares?|euros?)\b|\$|€/', $withoutDates) && ! str_contains($normalizedText, '€')) {
            if (preg_match_all('/(?:l\.?\s*|hnl\s*)('.self::AMOUNT.')\b|\b('.self::AMOUNT.')\s*(?:lempiras?|lps?|hnl)\b/', $withoutDates, $currencyMatches)) {
                $found = array_values(array_filter(array_merge($currencyMatches[1], $currencyMatches[2])));
                if (count($found) === 1) {
                    $amount = $this->decimal($found[0]);
                }
            }

            if ($amount === null) {
                preg_match_all('/\b'.self::AMOUNT.'\b/', $withoutDates, $matches);
                if (count($matches[0]) === 1) {
                    $amount = $this->decimal($matches[0][0]);
                }
            }
        }

        $concept = $this->extractConcept($normalizedText, $accounts);

        return [
            'amount' => $amount,
            'occurred_on' => preg_match('~'.self::DATE.'~u', $normalized) ? $this->date($normalized)
                : today()->subDays(preg_match('/\b(?:anteayer|antier)\b/', $normalized) ? 2 : (int) preg_match('/\bayer\b/', $normalized))->toDateString(),
            'note' => $concept,
            'concept_explicit' => $concept !== null,
            'category_id' => $this->category($normalizedText, $categories),
        ];
    }

    public function extractConcept(string $text, ?Collection $accounts = null): ?string
    {
        $clean = trim($text);

        $clean = preg_replace('~'.self::DATE.'~u', ' ', $clean);
        $clean = preg_replace('/\b(?:el\s+d[ií]a\s+de\s+)?(?:hoy|ayer|anteayer|antier)\b/iu', ' ', $clean);

        if ($accounts) {
            foreach ($accounts as $account) {
                $accName = preg_quote(trim($account->name), '/');
                if ($accName !== '') {
                    $clean = preg_replace('/\b(?:con|en|de|desde|a|por|usando|la\s+cuenta|mi\s+cuenta|la\s+tarjeta|mi\s+tarjeta|tarjeta|banco|cuenta)?\s*(?:de\s+)?'.$accName.'\b/iu', ' ', $clean);
                }
            }
        }

        $clean = preg_replace('/\b(?:pagado\s+|pago\s+|fue\s+)?(?:en\s+efectivo|efectivo|por\s+transferencia|con\s+transferencia|transferencia|con\s+tarjeta(?:\s+de\s+(?:cr[eé]dito|d[eé]bito))?|tarjeta(?:\s+de\s+(?:cr[eé]dito|d[eé]bito))?|de\s+cr[eé]dito|de\s+d[eé]bito|por\s+d[eé]bito|con\s+d[eé]bito|al\s+cr[eé]dito|cuenta\s+bancaria|banco)\b/iu', ' ', $clean);

        $clean = preg_replace('/^(?:por\s+favor\s+|oye\s+|asistente\s+)?(?:an[oó]tame|ap[uú]ntame|reg[ií]strame|registra|anota|apunta|guarda|agrega|mete|pon)\s+(?:un\s+|el\s+)?(?:gasto|egreso|ingreso|pago|compra)?\s*(?:de\s+|por\s+)?/iu', '', $clean);
        $clean = preg_replace('/^(?:yo\s+)?(?:gast[eé]|pagu[eé]|compr[eé]|desembols[eé]|recib[ií]|cobr[eé]|gan[eé]|me\s+pagaron|me\s+depositaron|me\s+cobraron|me\s+cost[oó]|me\s+sali[oó]|se\s+me\s+fueron|tuve\s+un\s+(?:gasto|ingreso)|hice\s+un\s+(?:gasto|pago)|acabo\s+de\s+(?:pagar|comprar|recibir|cobrar))\b/iu', '', $clean);

        $clean = preg_replace('/(?:l\.?\s*|hnl\s*)?'.self::AMOUNT.'(?:\s*(?:lempiras?|lps?|hnl|pesos?))?\b/iu', ' ', $clean);
        $clean = preg_replace('/\b(?:lempiras?|lps?|hnl)\b/iu', ' ', $clean);

        $clean = trim($clean, " \t\n\r\0\x0B.,;:¿?¡!-");
        $clean = preg_replace('/^(?:de|en|por|para|con|un|una|unos|unas|el|la|los|las|del|al|que|fue|fueron|eran|son)\b\s*/iu', '', $clean);
        $clean = preg_replace('/\s+(?:de|en|por|para|con|el|la|los|las|del|al)$/iu', '', $clean);
        $clean = preg_replace('/\s+/u', ' ', trim($clean, " \t\n\r\0\x0B.,;:¿?¡!-"));

        if (mb_strlen($clean) < 2 || preg_match('/^(?:algo|eso|esto|dinero|efectivo|tarjeta|credito|crédito|debito|débito|banco|cuenta|transferencia|gasto|ingreso|pago|compra|cosa|cosas|tal\s+cosa)$/iu', $clean)) {
            return null;
        }

        return Str::limit(Str::ucfirst($clean), 160, '');
    }

    private function decimal(string $value): ?string
    {
        if (preg_match('/^\d{1,3}(?:,\d{3})+(?:\.\d{1,2})?$/', $value)) {
            $value = str_replace(',', '', $value);
        } elseif (preg_match('/^\d{1,3}(?:\.\d{3})+(?:,\d{1,2})?$/', $value)) {
            $value = str_replace('.', '', $value);
        }
        $value = str_replace(',', '.', $value);

        return preg_match('/^\d{1,7}(?:\.\d{1,2})?$/D', $value) && Money::cents($value) > 0
            ? Money::decimal(Money::cents($value)) : null;
    }

    private function date(string $text): ?string
    {
        preg_match_all('~'.self::DATE.'~u', $text, $matches);
        $dates = [];
        foreach ($matches[0] as $candidate) {
            $parts = preg_split('~[-/]~', $candidate);
            [$year, $month, $day] = strlen($parts[0]) === 4 ? $parts : array_reverse($parts);
            if (checkdate((int) $month, (int) $day, (int) $year)) {
                $dates[] = sprintf('%04d-%02d-%02d', $year, $month, $day);
            }
        }
        $dates = array_values(array_unique($dates));

        return count($dates) === 1 && $dates[0] <= today()->toDateString() ? $dates[0] : null;
    }

    private function category(string $text, Collection $categories): ?int
    {
        $text = $this->normalize($text);
        foreach ($categories as $category) {
            $name = preg_quote($this->normalize($category->name), '/');
            if (strlen($name) >= 3 && preg_match('/\b'.$name.'\b/', $text)) {
                return $category->id;
            }
        }

        foreach ([
            'transporte' => 'gasolinera|gasolina|gasolinazo|diesel|combustible|estacion de servicio|taxi|uber|autobus|bus|pasaje|peaje|llanta|aceite|mecanico|taller|parqueo',
            'alimentacion' => 'comida|almuerzo|almorce|cena|desayuno|restaurante|supermercado|pulperia|mercado|cafe|cafeteria|pan|refresco|pizza|pollo|hamburguesa|baleada|baleadas|despensa',
            'cuidado personal' => 'barberio|barberia|barbero|peluqueria|corte de pelo|salon|farmacia|medicina|medicamento|doctor|consulta medica',
            'estudios' => 'universidad|matricula|colegiatura|libros|cuadernos|fotocopias|impresiones|mensualidad',
            'vivienda' => 'alquiler|renta|electricidad|energia|luz|agua|internet|cable|telefono|recarga|saldo',
            'entretenimiento' => 'cine|pelicula|juego|videojuego|salida|concierto|suscripcion|netflix|spotify',
            'salario' => 'salario|sueldo|quincena|pago de nomina|planilla|bono|aguinaldo|comision',
        ] as $label => $words) {
            if (preg_match('/\b(?:'.$words.')\b/', $text)) {
                $found = $categories->first(fn ($category) => $this->normalize($category->name) === $label);
                if ($found) {
                    return $found->id;
                }
            }
        }
        return null;
    }

    private function normalize(string $text): string
    {
        return Str::ascii(mb_strtolower(trim($text)));
    }
}