<?php
namespace App\Middleware;

use flight\Engine;

class RoleMiddleware
{
    protected Engine $app;

    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    /**
     * @param array $params Les paramètres de la route (si présents).
     * @param string|array $requiredRoles Le ou les rôles autorisés pour cette route.
     */
    public function before(array $params, array $requiredRoles)
    {
        $session = $this->app->session();
        $userRole = $session->get('role'); 

        $allowedRoles = is_array($requiredRoles) ? $requiredRoles : [$requiredRoles];

        if (!in_array($userRole, $allowedRoles, true)) {
            $this->app->halt(403, 'Accès refusé. Rôle insuffisant.');
            
            // $this->app->redirect('/login');
            // exit;
        }
    }
}