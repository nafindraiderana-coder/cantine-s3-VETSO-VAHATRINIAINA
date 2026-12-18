<?php
declare(strict_types=1);
require __DIR__ . '/../vendor/autoload.php';
use App\Database;

Flight::set('flight.views.path', __DIR__ . '/../views');
Flight::route('GET /', function () {
    $pdo = Database::connexion();

    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => null,
        'type' => 'succes',
        'saisie' => [],
        'dateJour' => '2026-03-02',
    ]);
});

Flight::route('POST /reserver', function () {
    $pdo = Database::connexion();

    $client = trim($_POST['client'] ?? '');
    $menu = $_POST['menu'] ?? '';
    $couverts = $_POST['couverts'] ?? '';
    $dateDebut = $_POST['date_debut'] ?? '';
    $dateFin = $_POST['date_fin'] ?? '';
    $dateJour = $_POST['date_jour'] ?? '';

    $message = null;
    $type = 'erreur';

    $menuExiste = $pdo->prepare('SELECT COUNT(*) FROM menus WHERE code = ?');
    $menuExiste->execute([$menu]);

    if (
        strlen($client) < 1 ||
        strlen($client) > 40 ||
        !is_string($couverts) ||
        !ctype_digit($couverts) ||
        (int)$couverts < 1 ||
        (int)$couverts > 50 ||
        $menuExiste->fetchColumn() == 0
    ) {
        $message = 'Refusé — R1';
    } else {
        $debut = DateTime::createFromFormat('!Y-m-d', $dateDebut);
        $fin = DateTime::createFromFormat('!Y-m-d', $dateFin);

        if (
            !$debut ||
            !$fin ||
            $debut->format('Y-m-d') !== $dateDebut ||
            $fin->format('Y-m-d') !== $dateFin ||
            $dateFin < $dateDebut
        ) {
            $message = 'Refusé — R2';
        } else {
            $duree = (int)$debut->diff($fin)->format('%a') + 1;

            if ($duree > 5) {
                $message = 'Refusé — R2';
            } else {
                $dateLimite = DateTime::createFromFormat('!Y-m-d', $dateJour);
                $dateLimite->modify('+2 days');

                if ($debut < $dateLimite) {
                    $message = 'Refusé — R3';
                } else {
                    $capaciteDepassee = false;
                    $jour = clone $debut;

                    $requete = $pdo->prepare(
                        "SELECT COALESCE(SUM(couverts), 0)
                         FROM reservations
                         WHERE statut = 'confirmee'
                         AND date_debut <= ?
                         AND date_fin >= ?"
                    );

                    while ($jour <= $fin) {
                        $date = $jour->format('Y-m-d');
                        $requete->execute([$date, $date]);
                        $total = (int)$requete->fetchColumn();

                        if ($total + (int)$couverts > 120) {
                            $capaciteDepassee = true;
                            break;
                        }

                        $jour->modify('+1 day');
                    }

                    if ($capaciteDepassee) {
                        $message = 'Refusé — R4';
                    } else {
                        $insert = $pdo->prepare(
                            "INSERT INTO reservations
                            (client, menu, couverts, date_debut, date_fin, montant, statut, date_reservation)
                            VALUES (?, ?, ?, ?, ?, 0, 'confirmee', ?)"
                        );

                        $insert->execute([
                            $client,
                            $menu,
                            (int)$couverts,
                            $dateDebut,
                            $dateFin,
                            $dateJour
                        ]);

                        $message = 'Réservation enregistrée avec succès.';
                        $type = 'succes';
                    }
                }
            }
        }
    }

    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => $message,
        'type' => $type,
        'saisie' => $_POST,
        'dateJour' => $dateJour
    ]);
});

Flight::start();
