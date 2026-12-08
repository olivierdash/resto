<?php
namespace App\Middleware;

use Flight;

class RoleMiddleware
{
    private array $requiredRoles = [];

    public function __construct(int ...$requiredRoles)
    {
        $this->requiredRoles = $requiredRoles;
    }

    public function before(array $params = []): void
    {
        $session = Flight::session();
        $userId  = $session->get('id');
        $role    = (int) $session->get('role', 0);

        if ($userId === null) {
            if ($this->estApi()) {
                \App\Utils\ApiResponse::unauthorized();
                exit;
            }
            Flight::redirect('/connexion');
            exit;
        }

        if (!in_array($role, $this->requiredRoles, true)) {
            if ($this->estApi()) {
                \App\Utils\ApiResponse::forbidden();
                exit;
            }
            Flight::halt(403, 'Accès refusé. Rôle insuffisant.');
        }
    }

    private function estApi(): bool
    {
        return str_starts_with(Flight::request()->url, '/api/');
    }
}