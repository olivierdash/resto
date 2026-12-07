<?php

namespace App\Controllers;

use Flight;

class Controller
{
    protected function render(string $vue, array $donnees = []): void
    {
        echo Flight::twig()->render($vue, $donnees);
    }

    protected function redirect(string $url): void
    {
        Flight::redirect($url);
    }
}