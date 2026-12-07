<?php
// app/controllers/Controller.php

namespace App\Controllers;

use Flight;

abstract class Controller
{
    /**
     * Rend un template Twig et l'envoie au navigateur.
     */
    protected function render(string $template, array $data = []): void
    {
        echo Flight::twig()->render($template, $data);
    }

    /**
     * Réponse JSON standardisée.
     */
    protected function json(mixed $data, int $status = 200): void
    {
        Flight::json($data, $status);
    }

    /**
     * Redirection HTTP.
     */
    protected function redirect(string $url): void
    {
        Flight::redirect($url);
    }

    /**
     * Utilisateur courant (ou null).
     * Reprend les clés posées dans UtilisateurController::connecter().
     */
    protected function currentUser(): ?array
    {
        $session = Flight::session();
        $id = $session->get('id');

        if ($id === null) {
            return null;
        }

        return [
            'id'   => (int) $id,
            'nom'  => $session->get('nom'),
            'role' => (int) $session->get('role', 0),
        ];
    }

    /**
     * Vérifie que l'utilisateur a l'un des rôles requis, sinon 403.
     */
    protected function requireRole(int ...$roles): void
    {
        $user = $this->currentUser();

        if ($user === null || !in_array($user['role'], $roles, true)) {
            Flight::halt(403, 'Accès refusé.');
        }
    }
}