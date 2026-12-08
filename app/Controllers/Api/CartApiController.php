<?php

namespace App\Controllers\Api;

use App\Controllers\Interface\ApiController;
use App\Services\CartService;
use App\Utils\ApiResponse;
use App\Utils\Format;
use Flight;

class CartApiController extends ApiController
{
    /** GET /api/panier — état complet du panier */
    public function show(): void
    {
        $snapshot = (new CartService())->snapshot();
        ApiResponse::ok($this->serialize($snapshot));
    }

    public function update(string $id): void
    {
        $this->handleApi(function () use ($id) {
            $idPlat = (int) $id;
            if ($idPlat <= 0) {
                ApiResponse::validation(['id' => 'Identifiant invalide.']);
                return;
            }

            $delta = (int) (Flight::request()->data['delta'] ?? 0);
            if ($delta === 0) {
                ApiResponse::validation(
                    ['delta' => 'delta requis (entier non nul).']
                );
                return;
            }

            $cart = new CartService();
            $cart->patch($idPlat, $delta);

            $snapshot = $cart->snapshot();
            $ligne    = $this->findLigne($snapshot, $idPlat);

            ApiResponse::ok([
                'panier' => $this->serialize($snapshot),
                'ligne'  => $ligne ? $this->serializeLigne($ligne) : null,
            ]);
        });
    }

    /** DELETE /api/panier — vide le panier */
    public function clear(): void
    {
        (new CartService())->clear();
        ApiResponse::noContent();
    }

    // ─── Helpers ────────────────────────────────────

    private function findLigne(array $snapshot, int $idPlat): ?array
    {
        foreach ($snapshot['lignes'] as $ligne) {
            if ((int) $ligne['idPlat'] === $idPlat) {
                return $ligne;
            }
        }
        return null;
    }

    private function serialize(array $snapshot): array
    {
        return [
            'total_quantite' => $snapshot['total_quantite'],
            'total_prix'     => $snapshot['total_prix'],
            'total_prix_fmt' => Format::formatPrice($snapshot['total_prix']),
            'lignes'         => array_map([$this, 'serializeLigne'], $snapshot['lignes']),
        ];
    }

    private function serializeLigne(array $ligne): array
    {
        return [
            'idPlat'      => (int) $ligne['idPlat'],
            'libelle'     => $ligne['libelle'],
            'quantite'    => $ligne['quantite'],
            'prix'        => $ligne['prix'],
            'prix_fmt'    => $ligne['prix'] !== null
                ? Format::formatPrice($ligne['prix']) : null,
            'sous_total'  => $ligne['sous_total'],
            'sous_total_fmt' => Format::formatPrice($ligne['sous_total']),
        ];
    }
}
