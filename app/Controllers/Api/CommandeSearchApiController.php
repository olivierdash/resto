<?php
namespace App\Controllers\Api;

use App\Controllers\Interface\ApiController;
use App\Models\CommandeModel;
use App\Utils\ApiResponse;
use App\Utils\Format;
use Flight;

class CommandeSearchApiController extends ApiController
{
    /**
     * GET /api/commandes/recherche?q=…&date_debut=…&date_fin=…&id_client=…
     */
    public function rechercher(): void
    {
        $query     = Flight::request()->query;
        $terme     = trim((string) ($query['q']          ?? ''));
        $dateDebut = trim((string) ($query['date_debut'] ?? ''));
        $dateFin   = trim((string) ($query['date_fin']   ?? ''));
        $idClient  = (int)    ($query['id_client']       ?? 0);

        $commandes = CommandeModel::rechercher(
            $terme,
            $dateDebut !== '' ? $dateDebut : null,
            $dateFin !== '' ? $dateFin : null,
            $idClient > 0 ? $idClient : null
        );

        ApiResponse::ok(array_map([$this, 'serialize'], $commandes));
    }

    /**
     * GET /api/commandes/@id — détail complet pour la page de paiement.
     */
    public function detail(string $id): void
    {
        $idCommande = (int) $id;
        if ($idCommande <= 0) {
            ApiResponse::validation(['id' => 'Identifiant invalide.']);
            return;
        }

        $cmd = CommandeModel::findAvecLignes($idCommande);
        if ($cmd === null) {
            ApiResponse::notFound('Commande introuvable.');
            return;
        }

        if (!empty($cmd['idPaiement'])) {
            ApiResponse::conflict('Cette commande est déjà payée.');
            return;
        }
        if ($cmd['statut_libelle'] !== 'cree') {
            ApiResponse::conflict("Cette commande n'est pas payable (statut : {$cmd['statut_libelle']}).");
            return;
        }

        ApiResponse::ok($this->serializeDetail($cmd));
    }

    private function serialize(array $cmd): array
    {
        return [
            'id'             => (int) $cmd['id'],
            'numeroCommande' => $cmd['numeroCommande'],
            'dateCommande'   => $cmd['dateCommande'],
            'numeroTable'    => (int) $cmd['numeroTable'],
            'client'         => $cmd['client_nom'] !== null
                ? [
                    'id'     => (int) $cmd['idClient'],
                    'nom'    => $cmd['client_nom'],
                    'prenom' => $cmd['client_prenom'],
                ]
                : null,
            'total'     => (int) $cmd['total'],
            'total_fmt' => Format::formatPrice((int) $cmd['total']),
            'statut'    => $cmd['statut_libelle'],
        ];
    }

    private function serializeDetail(array $cmd): array
    {
        $lignes = array_map(fn($l) => [
            'idPlat'         => (int) $l['idPlat'],
            'plat'           => $l['plat_libelle'],
            'categorie'      => $l['categorie_libelle'],
            'quantite'       => (int) $l['quantite'],
            'prix'           => (int) $l['prix'],
            'prix_fmt'       => Format::formatPrice((int) $l['prix']),
            'sous_total'     => (int) $l['sous_total'],
            'sous_total_fmt' => Format::formatPrice((int) $l['sous_total']),
        ], $cmd['lignes']);

        return [
            'id'             => (int) $cmd['id'],
            'numeroCommande' => $cmd['numeroCommande'],
            'dateCommande'   => $cmd['dateCommande'],
            'numeroTable'    => (int) $cmd['numeroTable'],
            'client'         => $cmd['client_nom'] !== null
                ? [
                    'id'        => isset($cmd['idClient']) ? (int) $cmd['idClient'] : null,
                    'nom'       => $cmd['client_nom'],
                    'prenom'    => $cmd['client_prenom'],
                    'telephone' => $cmd['client_telephone'],
                    'email'     => $cmd['client_email'],
                ]
                : null,
            'lignes'         => $lignes,
            'total'          => (int) $cmd['totaux']['total'],
            'total_fmt'      => Format::formatPrice((int) $cmd['totaux']['total']),
            'nb_articles'    => (int) $cmd['totaux']['nb_articles'],
        ];
    }
}
