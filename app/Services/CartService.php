<?php

namespace App\Services;

use App\Models\PlatModel;
use App\Utils\Format;
use Flight;

class CartService
{
    private const DEFAULT_KEY = 'commande';

    public function __construct(
        private string $sessionKey = self::DEFAULT_KEY
    ) {}

    public function raw(): array
    {
        $raw = Flight::session()->get($this->sessionKey, []);
        $out = [];
        foreach ($raw as $id => $qte) {
            $out[(int) $id] = (int) $qte;
        }
        return $out;
    }


    public function patch(int $idPlat, int $delta): void
    {
        if ($delta === 0) {
            throw new \InvalidArgumentException('delta ne peut pas être 0.');
        }
        if ($idPlat <= 0) {
            throw new \InvalidArgumentException('Identifiant de plat invalide.');
        }

        $cart = $this->raw();

        if ($delta > 0) {
            $plat = PlatModel::find($idPlat);
            if ($plat === null) {
                throw new \InvalidArgumentException("Plat #{$idPlat} introuvable.");
            }
            if ((int) $plat['desactiver'] === 1) {
                throw new \InvalidArgumentException("Plat « {$plat['libelle']} » désactivé.");
            }
            $cart[$idPlat] = ($cart[$idPlat] ?? 0) + $delta;
        } else {
            if (!isset($cart[$idPlat])) {
                throw new \InvalidArgumentException("Plat #{$idPlat} absent du panier.");
            }
            $cart[$idPlat] += $delta;
            if ($cart[$idPlat] <= 0) {
                unset($cart[$idPlat]);
            }
        }

        $this->save($cart);
    }

    /**
     * Panier complet enrichi (utilisé par show() et les pages HTML).
     * Structure aplatie : plus de clé 'plat' imbriquée.
     */
    public function snapshot(): array
    {
        $cart = $this->raw();
        if (empty($cart)) {
            return ['lignes' => [], 'total_quantite' => 0, 'total_prix' => 0];
        }

        $plats   = $this->chargerPlats(array_keys($cart));
        $lignes  = [];
        $totalPx = 0;

        $dirty = false;
        foreach ($cart as $idPlat => $quantite) {
            $plat = $plats[$idPlat] ?? null;
            // Plat supprimé/inexistant ou désactivé : on le retire du panier.
            if ($plat === null || (int) ($plat['desactiver'] ?? 0) === 1) {
                unset($cart[$idPlat]);
                $dirty = true;
                continue;
            }

            $prix      = $plat['prix'] !== null ? (int) $plat['prix'] : null;
            $sousTotal = $prix !== null ? $prix * $quantite : 0;
            $totalPx  += $sousTotal;

            $lignes[] = [
                'idPlat'     => $idPlat,
                'libelle'    => $plat['libelle'],
                'quantite'   => $quantite,
                'prix'       => $prix,
                'sous_total' => $sousTotal,
            ];
        }

        if ($dirty) {
            $this->save($cart);
        }

        return [
            'lignes'         => $lignes,
            'total_quantite' => array_sum($cart),
            'total_prix'     => $totalPx,
        ];
    }

    public function clear(): void
    {
        Flight::session()->set($this->sessionKey, []);
    }

    public function isEmpty(): bool
    {
        return empty($this->raw());
    }

    // ─── Helpers privés ─────────────────────────────────

    private function save(array $cart): void
    {
        Flight::session()->set($this->sessionKey, $cart);
    }

    /**
     * Charge les plats d'un panier en une seule requête (via v_plats).
     * @param int[] $ids
     * @return array<int, array>
     */
    private function chargerPlats(array $ids): array
    {
        if (empty($ids)) return [];

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = Flight::db()->prepare(
            "SELECT * FROM v_plats WHERE id IN ($placeholders)"
        );
        $stmt->execute($ids);

        $plats = [];
        foreach ($stmt->fetchAll() as $p) {
            $plats[(int) $p['id']] = $p;
        }
        return $plats;
    }
}
