<?php
namespace App\Controllers;

use App\Models\CommandeModel;
use App\Models\PaiementModel;
use App\Models\UtilisateurModel;
use App\Controllers\Interface\Controller;
use App\Utils\Format;
use Flight;

class PaiementController extends Controller
{
    /** GET /caisse — écran d'encaissement */
    public function index(): void
    {
        $this->requireRole([UtilisateurModel::ROLE_MANAGER, UtilisateurModel::ROLE_EMPLOYE]);

        $flash = $this->consumeFlash();

        $this->render('commande/paiement.twig', [
            'titre'  => 'Encaisser une commande',
            'modes'  => PaiementModel::modes(),
            'erreur' => $flash['erreur'],
            'succes' => $flash['succes'],
        ]);
    }

    /** POST /caisse/payer — enregistre le paiement d'une commande */
    public function payer(): void
    {
        $this->requireRole([UtilisateurModel::ROLE_MANAGER, UtilisateurModel::ROLE_EMPLOYE]);

        $data       = Flight::request()->data;
        $idCommande = (int) ($data['idCommande'] ?? 0);
        $idMode     = (int) ($data['idModePaiement'] ?? 0);

        if ($idCommande <= 0 || $idMode <= 0 || !PaiementModel::findModeById($idMode)) {
            $this->flash('erreur', 'Données de paiement invalides.');
            $this->redirect('/caisse');
            return;
        }

        $cmd = CommandeModel::findAvecLignes($idCommande);
        if ($cmd === null) {
            $this->flash('erreur', 'Commande introuvable.');
            $this->redirect('/caisse');
            return;
        }
        if (!empty($cmd['idPaiement'])) {
            $this->flash('erreur', 'Cette commande est déjà payée.');
            $this->redirect('/caisse');
            return;
        }
        if ($cmd['statut_libelle'] !== 'cree') {
            $this->flash('erreur', "Cette commande n'est pas payable (statut : {$cmd['statut_libelle']}).");
            $this->redirect('/caisse');
            return;
        }

        $total = (int) $cmd['totaux']['total'];
        if ($total <= 0) {
            $this->flash('erreur', 'Le total de la commande est invalide.');
            $this->redirect('/caisse');
            return;
        }

        $db = Flight::db();
        try {
            $db->beginTransaction();

            PaiementModel::enregistrer($idCommande, $idMode, $total);

            $idValide = CommandeModel::statutParLibelle('valide');
            if ($idValide !== null) {
                CommandeModel::changerStatut($idCommande, $idValide);
            }

            $db->commit();

            $this->flash(
                'succes',
                "Commande {$cmd['numeroCommande']} encaissée : " . Format::formatPrice($total) . '.'
            );
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            error_log('Paiement commande #' . $idCommande . ' : ' . $e->getMessage());
            $this->flash('erreur', "Impossible d'encaisser la commande. Réessayez.");
        }

        $this->redirect('/caisse');
    }
}
