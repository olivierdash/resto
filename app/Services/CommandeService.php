<?php
namespace App\Services;

use App\Models\CommandeModel;
use App\Models\TableModel;

class CommandeService
{
    /**
     * Crée une commande à partir du panier.
     *
     * @param array<int,int> $lignes [idPlat => quantite]
     * @return array{id:int, numeroCommande:string}
     * @throws \InvalidArgumentException sur validation métier
     * @throws \RuntimeException         sur erreur d'exécution (rollback déjà fait)
     */
    public function creer(
        array $lignes,
        int $idUtilisateur,
        int $idTable,
        ?int $idClient = null
    ): array {
        $this->validate($lignes, $idUtilisateur, $idTable);

        $idStatus = CommandeModel::statutInitial();

        return CommandeModel::enregistrer($lignes, $idUtilisateur, $idTable, $idStatus, $idClient);
    }

    private function validate(array $lignes, int $idUtilisateur, int $idTable): void
    {
        if (empty($lignes)) {
            throw new \InvalidArgumentException('Le panier est vide.');
        }
        if ($idUtilisateur <= 0) {
            throw new \InvalidArgumentException('Utilisateur invalide.');
        }
        if ($idTable <= 0 || !TableModel::exists($idTable)) {
            throw new \InvalidArgumentException('Table invalide.');
        }
        foreach ($lignes as $idPlat => $qte) {
            if ((int) $qte <= 0) {
                throw new \InvalidArgumentException("Quantité invalide pour le plat #{$idPlat}.");
            }
        }
    }
}