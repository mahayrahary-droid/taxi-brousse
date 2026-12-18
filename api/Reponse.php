<?php

class Reponse
{
    public static function ok($data, int $code = 200): void
    {
        Flight::json($data, $code);
    }

    public static function erreur(string $message, int $code): void
    {
        Flight::json(['erreur' => $message], $code);
    }

    public static function erreurV2(
        string $codeErreur,
        string $message,
        int $httpCode,
        array $champs = []
    ): void {
        $erreur = [
            'code' => $codeErreur,
            'message' => $message,
        ];

        if ($champs !== []) {
            $erreur['champs'] = $champs;
        }

        Flight::json(['erreur' => $erreur], $httpCode);
    }

    public static function erreurValidationV2(
        array $champs,
        string $message = 'Un ou plusieurs champs sont invalides.'
    ): void {
        Flight::json([
            'erreur' => [
                'code' => 'VALIDATION',
                'message' => $message,
                'champs' => $champs === [] ? (object) [] : $champs,
            ],
        ], 400);
    }
}