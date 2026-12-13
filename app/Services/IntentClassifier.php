<?php

namespace App\Services;

use Illuminate\Support\Str;

final class IntentClassifier
{
    public function classify(string $message): ?string
    {
        $text = Str::lower(Str::ascii($message));
        return match (true) {
            (bool) preg_match('/\b(?:como terminare|cuanto ingresare|como cerraria|alcanzara el dinero|me quedara a fin de mes)\b|\b(?:proyeccion|pronostico|prediccion|cuanto gastare)\b.*\b(?:este mes|fin de mes|cierre del mes)\b/', $text) => 'month_projection',
            (bool) preg_match('/\b(pronostic\w*|predec\w*|prediccion|proyecta|proyeccion|tendencia financiera|gasto esperado|ahorro esperado|cuanto (?:gastare|ahorrare))\b/', $text) => 'prediction',
            (bool) preg_match('/\b(consejos?|recomiend\w*|recomendaciones|como (?:puedo |podria )?ahorrar|analiza|resume mi|estoy haciendo mal|que gastos (?:deberia|puedo)|mejorar mis habitos)\b/', $text) => 'advice',
            (bool) preg_match('/\b(por que (?:gaste|estoy gastando) mas|cuanto llevo gastado|donde (?:estoy gastando|gasto|gaste) mas|cuanto (?:gaste|he gastado)|resumen financiero|pagos pendientes)\b/', $text) => 'dashboard',
            (bool) preg_match('/\b(ahorro|ahorre|ahorrado|ahorrar)\b/', $text) => 'savings',
            (bool) preg_match('/\b(transferi|transferencia|traspase|meti|saque|inverti)\b/', $text) => 'transfer',
            (bool) preg_match('/\b(gaste|pague|compre|gasto)\b/', $text) => 'expense',
            (bool) preg_match('/\b(recibi|cobre|me pagaron|ingreso)\b/', $text) => 'income',
            default => null,
        };
    }
}
