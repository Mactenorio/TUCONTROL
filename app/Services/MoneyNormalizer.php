<?php

namespace App\Services;

final class MoneyNormalizer
{
    private const UNITS = [
        'un' => 1, 'uno' => 1, 'una' => 1, 'dos' => 2, 'tres' => 3, 'cuatro' => 4,
        'cinco' => 5, 'seis' => 6, 'siete' => 7, 'ocho' => 8, 'nueve' => 9, 'diez' => 10,
        'once' => 11, 'doce' => 12, 'trece' => 13, 'catorce' => 14, 'quince' => 15,
        'dieciseis' => 16, 'dieciséis' => 16, 'diecisiete' => 17, 'dieciocho' => 18,
        'diecinueve' => 19, 'veinte' => 20, 'veintiun' => 21, 'veintiún' => 21,
        'veintiuno' => 21, 'veintidos' => 22, 'veintidós' => 22, 'veintitres' => 23,
        'veintitrés' => 23, 'veinticuatro' => 24, 'veinticinco' => 25, 'veintiseis' => 26,
        'veintiséis' => 26, 'veintisiete' => 27, 'veintiocho' => 28, 'veintinueve' => 29,
        'treinta' => 30, 'cuarenta' => 40, 'cincuenta' => 50, 'sesenta' => 60,
        'setenta' => 70, 'ochenta' => 80, 'noventa' => 90, 'cien' => 100, 'ciento' => 100,
        'doscientos' => 200, 'trescientos' => 300, 'cuatrocientos' => 400,
        'quinientos' => 500, 'seiscientos' => 600, 'setecientos' => 700,
        'ochocientos' => 800, 'novecientos' => 900,
    ];

    public function normalize(string $message): string
    {
        if (str_contains($message, '|')) {
            return $message;
        }

        $message = preg_replace('/^(?:eh+|em+|este+|pues|bueno|mira|oye|a ver)[,\s]+/iu', '', trim($message));
        $message = preg_replace('/\b(quini|seisci|seteci|ochoci|noveci|dosci|tresci|cuatroci)entas\b/iu', '$1entos', $message);

        $wordsPattern = implode('|', array_keys(self::UNITS)).'|mil';
        $message = preg_replace_callback(
            '/\b(?:'.$wordsPattern.')(?:\s+(?:y\s+)?(?:'.$wordsPattern.'))*\b/iu',
            function (array $m) {
                $phrase = mb_strtolower(trim($m[0]));
                if (in_array($phrase, ['un', 'una', 'uno'], true)) {
                    return $m[0];
                }
                $value = $this->wordsToNumber($phrase);
                return $value !== null ? (string) $value : $m[0];
            },
            $message
        );

        $message = preg_replace_callback(
            '/(?<![\d.,])\b(\d{1,4})\s+mil\b(?:\s+(\d{1,3})\b)?/iu',
            fn ($m) => (string) ((int) $m[1] * 1000 + (int) ($m[2] ?? 0)),
            $message
        );

        $message = preg_replace_callback(
            '/\b(gast[eé]|pagu[eé]|compr[eé]|invert[ií]|recib[ií]|cobr[eé])\b/iu',
            fn ($m) => match (mb_strtolower($m[0])) {
                'gaste', 'gasté' => 'Gasté',
                'pague', 'pagué' => 'Pagué',
                'compre', 'compré' => 'Compré',
                'inverti', 'invertí' => 'Invertí',
                'cobre', 'cobré' => 'Cobré',
                default => 'Recibí',
            },
            $message
        );

        $message = preg_replace('/\b(lp|lps|lempira|empiras|limpiras|lumpiras|lempirias)\b/iu', 'lempiras', $message);
        if (!preg_match('/\b(?:mexicanos?|mxn|colombianos?|cop|argentinos?|ars|chilenos?|clp)\b/iu', $message)) {
            $message = preg_replace('/(\d+(?:[.,]\d+)?)\s+pesos?\b/iu', '$1 lempiras', $message);
        }

        $message = preg_replace(
            '/\b(\d+)\s+(?:varas?|bolas?|de\s+(?:plata|pisto|lana|feria))\b/iu',
            '$1 lempiras',
            $message
        );

        return preg_replace('/\b(mi|mis|cu[aá]nt[oa]s?)\s+(?:plata|pisto|lana|billetes?|feria)\b/iu', '$1 dinero', $message);
    }

    private function wordsToNumber(string $phrase): ?int
    {
        $total = 0;
        $current = 0;
        $tokens = preg_split('/\s+/', $phrase) ?: [];

        foreach ($tokens as $token) {
            if ($token === 'y') {
                continue;
            }
            if ($token === 'mil') {
                $total += ($current === 0 ? 1 : $current) * 1000;
                $current = 0;
                continue;
            }
            if (!isset(self::UNITS[$token])) {
                return null;
            }
            $current += self::UNITS[$token];
        }

        $result = $total + $current;
        return $result > 0 ? $result : null;
    }
}