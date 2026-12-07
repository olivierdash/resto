<?php
namespace App\Controllers\Interface;

use Flight;

abstract class Controller
{
    protected function render(string $template, array $data = []): void
    {
        echo Flight::twig()->render($template, $data);
    }

    protected function redirect(string $url): void
    {
        Flight::redirect($url);
    }

    protected function flash(string $key, string $message): void
    {
        Flight::session()->set($key, $message);
    }

    protected function consumeFlash(): array
    {
        $s = Flight::session();
        $out = ['erreur' => $s->get('erreur'), 'succes' => $s->get('succes')];
        $s->delete('erreur');
        $s->delete('succes');
        return $out;
    }

    protected function currentUser(): ?array
    {
        $s  = Flight::session();
        $id = $s->get('id');
        if ($id === null) return null;

        return [
            'id'   => (int) $id,
            'nom'  => $s->get('nom'),
            'role' => (int) $s->get('role', 0),
        ];
    }

    protected function requireRole(array $roles): void
    {
        $user = $this->currentUser();
        if ($user === null || !in_array($user['role'], $roles, true)) {
            Flight::halt(403, 'Accès refusé.');
        }
    }
}