<?php

namespace App\Controllers;

use App\Controllers\Interface\Controller;
use App\Models\ClientModel;
use Flight;

class ClientController extends Controller
{
    public function index(): void
    {
        $flash = $this->consumeFlash();

        // Récupération des paramètres de l'URL
        $terme = trim((string) (Flight::request()->query['q'] ?? ''));
        $page  = max(1, (int) (Flight::request()->query['page'] ?? 1));
        $sort  = (string) (Flight::request()->query['sort'] ?? 'nom');
        $dir   = (string) (Flight::request()->query['dir'] ?? 'asc');

        // Appel au modèle qui gère la recherche, le tri et la pagination en SQL
        $resultat = ClientModel::rechercher([
            'terme'  => $terme,
            'page'   => $page,
            'limite' => 15,
            'sort'   => $sort,
            'dir'    => $dir,
        ]);

        $this->render('manager/client.twig', [
            'titre'   => 'Gestion des clients',
            'clients' => $resultat['clients'],
            'total'   => $resultat['total'],
            'page'    => $resultat['page'],
            'pages'   => $resultat['pages'],
            'terme'   => $terme,
            'sort'    => $resultat['sort'],
            'dir'     => $resultat['dir'],
            'erreur'  => $flash['erreur'],
            'succes'  => $flash['succes'],
        ]);
    }

    public function creer(): void
    {
        $data = Flight::request()->data;

        $nom       = trim((string) ($data['nom'] ?? ''));
        $prenom    = trim((string) ($data['prenom'] ?? ''));
        $telephone = trim((string) ($data['telephone'] ?? ''));
        $email     = trim((string) ($data['email'] ?? ''));

        $wantsJson = str_contains((string) (Flight::request()->getHeader('Accept') ?? ''), 'application/json')
            || Flight::request()->ajax;

        if ($nom === '') {
            if ($wantsJson) {
                Flight::json(['erreur' => 'Le nom est obligatoire.'], 400);
            } else {
                $this->redirect('/inscription', ['erreur' => 'Le nom est obligatoire.']);
            }
            return;
        }

        try {
            $id = ClientModel::creer([
                'nom'       => $nom,
                'prenom'    => $prenom !== '' ? $prenom : null,
                'telephone' => $telephone !== '' ? $telephone : null,
                'email'     => $email !== '' ? $email : null
            ]);

            if ($wantsJson) {
                Flight::json([
                    'ok' => true,
                    'data' => [
                        'id'        => (int) $id,
                        'nom'       => $nom,
                        'prenom'    => $prenom !== '' ? $prenom : null,
                        'telephone' => $telephone !== '' ? $telephone : null,
                        'email'     => $email !== '' ? $email : null,
                        'label'     => trim($prenom . ' ' . $nom),
                    ],
                ], 201);
                return;
            }

            Flight::session()->set('id',   (int) $id);
            Flight::session()->set('nom',  $prenom . ' ' . $nom);
            $this->redirect('/', ['succes' => "Votre compte a été créé avec succès."]);
        } catch (\Throwable $e) {
            error_log('Erreur création client : ' . $e->getMessage());
            if ($wantsJson) {
                Flight::json(['erreur' => 'Impossible de créer le client.'], 500);
            } else {
                $this->redirect('/inscription', ['erreur' => 'Impossible de créer le client.']);
            }
        }
    }
}
