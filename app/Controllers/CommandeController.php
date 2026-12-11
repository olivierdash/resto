<?php
namespace App\Controllers;

use App\Controllers\Interface\Controller;
use App\Models\TableModel;
use App\Services\CartService;
use App\Services\CommandeService;
use App\Utils\Format;
use Flight;

class CommandeController extends Controller
{
    public function index(): void
    {
        $flash    = $this->consumeFlash();
        $snapshot = (new CartService())->snapshot();

        foreach ($snapshot['lignes'] as &$ligne) {
            $ligne['prix_fmt']       = $ligne['prix'] !== null
                ? Format::formatPrice($ligne['prix']) : '—';
            $ligne['sous_total_fmt'] = Format::formatPrice($ligne['sous_total']);
        }

        $this->render('commande/index.twig', [
            'lignes'         => $snapshot['lignes'],
            'total'          => $snapshot['total_quantite'],
            'total_prix_fmt' => Format::formatPrice($snapshot['total_prix']),
            'tables'         => TableModel::all(),
            'erreur'         => $flash['erreur'],
            'succes'         => $flash['succes'],
        ]);
    }

    public function vider(): void
    {
        (new CartService())->clear();
        $this->redirect('/commande');
    }

    public function enregistrer(): void
    {
        $user = $this->currentUser();
        if ($user === null) {
            $this->flash('erreur', 'Vous devez être connecté pour commander.');
            $this->redirect('/connexion');
            return;
        }

        $data     = Flight::request()->data;
        $idTable  = (int) ($data['idTable'] ?? 0);
        $idClient = (int) ($data['idClient'] ?? 0);
        $cart     = new CartService();

        try {
            new CommandeService()->creer(
                $cart->raw(),
                $user['id'],
                $idTable,
                $idClient > 0 ? $idClient : null
            );
            $cart->clear();
            $this->flash('succes', "Commande enregistrée ");
            $this->redirect('/');
        } catch (\InvalidArgumentException $e) {
            $this->flash('erreur', $e->getMessage());
            $this->redirect('/commande');
        } catch (\Throwable $e) {
            error_log('Enregistrement commande : ' . $e->getMessage());
            $this->flash('erreur', "Impossible d'enregistrer la commande. Réessayez.");
            $this->redirect('/commande');
        }
    }
}