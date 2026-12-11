<?php
namespace App\Controllers\Api;

use App\Controllers\Interface\ApiController;
use App\Models\ClientModel;
use App\Utils\ApiResponse;
use Flight;

class ClientApiController extends ApiController
{
    /** GET /api/clients/recherche?q=... */
    public function rechercher(): void
    {
        $terme = trim((string) (Flight::request()->query['q'] ?? ''));

        $resultat = ClientModel::rechercher([
            'terme'  => $terme,
            'page'   => 1,
            'limite' => 10,
        ]);

        $clients = array_map(fn(array $c) => [
            'id'        => (int) $c['id'],
            'nom'       => $c['nom'],
            'prenom'    => $c['prenom'] ?? null,
            'telephone' => $c['telephone'] ?? null,
            'email'     => $c['email'] ?? null,
            'label'     => trim(($c['prenom'] ?? '') . ' ' . ($c['nom'] ?? '')),
        ], $resultat['clients']);

        ApiResponse::ok($clients);
    }
}
