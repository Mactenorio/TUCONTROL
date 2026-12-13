<?php

namespace App\Services;

use Illuminate\Support\Str;

/**
 * Canonicalizes common Honduran spelling and colloquial expressions for intent
 * detection. The original user message must still be used for amount extraction
 * and movement notes.
 */
final class HonduranLanguageNormalizer
{
    public function normalize(string $message): string
    {
        $text = Str::ascii(mb_strtolower(trim($message)));

        $phrases = [
            '/\bse me fue\b/' => 'gaste',
            '/\bme cayo\b/' => 'recibi',
            '/\bme entro\b/' => 'recibi',
            '/\bme salio\b/' => 'gaste',
            '/\bhice un mandado\b/' => 'hice una compra',
            '/\bmandado\b/' => 'compra',
        ];
        $text = preg_replace(array_keys($phrases), array_values($phrases), $text);

        $words = [
            '/\b(?:empiras|limpiras|lumpiras|lempirias)\b/' => 'lempiras',
            '/\b(?:lps|l\s*\.?\s*p\s*\.?\s*s?\.?|hnl)\b/' => 'lempiras',
            '/\bpisto\b/' => 'dinero',
            '/\bplata\b/' => 'dinero',
            '/\bchamba\b/' => 'trabajo',
            '/\bpuya\b/' => 'moneda',
        ];

        return Str::squish(preg_replace(array_keys($words), array_values($words), $text));
    }
}
