<?php
namespace App\Controllers\Interface;

use App\Utils\ApiResponse;

abstract class ApiController extends Controller
{
    /**
     * Override : en contexte API, 403 doit être du JSON, pas du HTML.
     */
    protected function requireRole(array $roles): void
    {
        $user = $this->currentUser();
        if ($user === null) {
            ApiResponse::unauthorized();
            exit;
        }
        if (!in_array($user['role'], $roles, true)) {
            ApiResponse::forbidden('Rôle insuffisant.');
            exit;
        }
    }

    /** Wrapper pour capturer les exceptions métier → JSON propre. */
    protected function handleApi(callable $fn): void
    {
        try {
            $fn();
        } catch (\InvalidArgumentException $e) {
            ApiResponse::badRequest($e->getMessage());
        } catch (\RuntimeException $e) {
            error_log('API error: ' . $e->getMessage());
            ApiResponse::serverError('Erreur interne.');
        }
    }
}