<?php
namespace App\Services;

use App\Models\PlatModel;
use Flight;

class CartService
{
    private const SESSION_KEY = 'commande';

    /** Lecture brute : [idPlat => quantite] */
    public function raw(): array
    {
        $raw = Flight::session()->get(self::SESSION_KEY, []);
        $out = [];
        foreach ($raw as $id => $qte) {
            $out[(int) $id] = (int) $qte;
        }
        return $out;
    }

    /** Ajoute une unité. @throws \InvalidArgumentException si plat invalide */
    public function add(int $idPlat, int $quantite = 1): array
    {
        $plat = PlatModel::findWithPrix($idPlat);
        if ($plat === null) {
            throw new \InvalidArgumentException("Plat #{$idPlat} introuvable.");
        }
        if ((int) $plat['desactiver'] === 1) {
            throw new \InvalidArgumentException("Plat « {$plat['libelle']} » désactivé.");
        }

        $cart = $this->raw();
        $cart[$idPlat] = ($cart[$idPlat] ?? 0) + $quantite;
        $this->save($cart);

        return $cart;
    }

    /** Retire une unité. Ne lève pas d'exception si absent. */
    public function remove(int $idPlat, int $quantite = 1): array
    {
        $cart = $this->raw();
        if (isset($cart[$idPlat])) {
            $cart[$idPlat] -= $quantite;
            if ($cart[$idPlat] <= 0) {
                unset($cart[$idPlat]);
            }
            $this->save($cart);
        }
        return $cart;
    }

    public function clear(): void
    {
        Flight::session()->set(self::SESSION_KEY, []);
    }

    /**
     * Vue enrichie du panier : lignes + totaux.
     * Chaque ligne : plat, quantite, prix_unitaire, sous_total.
     */
    public function snapshot(): array
    {
        $lignes  = [];
        $totalPx = 0;
        $arr = $this->raw();
        $s = 0;

        foreach ($arr as $idPlat => $quantite) {
            $plat = PlatModel::findWithPrix($idPlat);
            if ($plat === null) {
                continue;
            }
            $prix      = $plat['prix'] !== null ? (int) $plat['prix'] : null;
            $sousTotal = $prix !== null ? $prix * $quantite : 0;
            $totalPx  += $sousTotal;

            $lignes[] = [
                'plat'         => $plat,
                'quantite'     => $quantite,
                'prix'         => $prix,
                'sous_total'   => $sousTotal,
            ];
            $s+= $quantite;
        }

        return [
            'lignes'          => $lignes,
            'total_quantite'  => $s,
            'total_prix'      => $totalPx,
        ];
    }

    private function save(array $cart): void
    {
        Flight::session()->set(self::SESSION_KEY, $cart);
    }
}