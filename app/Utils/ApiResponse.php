<?php
namespace App\Utils;

use Flight;

class ApiResponse
{
    /** 200 OK — lecture, mise à jour sans création */
    public static function ok(mixed $data = null): void
    {
        self::send(200, ['data' => $data]);
    }

    /** 201 Created — ressource créée, avec header Location */
    public static function created(mixed $data = null, ?string $location = null): void
    {
        if ($location !== null) {
            Flight::response()->header('Location', $location);
        }
        self::send(201, ['data' => $data]);
    }

    /** 204 No Content — suppression réussie sans corps */
    public static function noContent(): void
    {
        Flight::response()->status(204);
        Flight::response()->header('Content-Type', 'application/json');
        // Pas de body
    }

    /** Erreurs génériques avec code stable */
    public static function error(
        int $status,
        string $message,
        array $details = []
    ): void {
        $error = ['message' => $message];
        if (!empty($details)) {
            $error['details'] = $details;
        }
        self::send($status, ['error' => $error]);
    }

    // Raccourcis sémantiques
    public static function badRequest(string $message = 'Requête invalide', array $details = []): void
    {
        self::error(400, $message, $details);
    }

    public static function unauthorized(string $message = 'Authentification requise'): void
    {
        self::error(401, $message);
    }

    public static function forbidden(string $message = 'Accès refusé'): void
    {
        self::error(403, $message);
    }

    public static function notFound(string $message = 'Ressource introuvable'): void
    {
        self::error(404, $message);
    }

    public static function conflict(string $message = 'Conflit', array $details = []): void
    {
        self::error(409, $message, $details);
    }

    public static function validation(array $fieldErrors, string $message = 'Données invalides'): void
    {
        self::error(422, $message, ['fields' => $fieldErrors]);
    }

    public static function serverError(string $message = 'Erreur interne'): void
    {
        self::error(500, $message);
    }

    private static function send(int $status, array $payload): void
    {
        Flight::json($payload, $status);
    }
}