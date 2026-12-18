<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Database;
use App\Reservations;

Flight::set('flight.views.path', __DIR__ . '/../views');

/**
 * Réaffiche la page avec la liste à jour et un message de résultat.
 */
function afficherAccueil(?string $message, string $type, array $saisie, string $dateJour): void
{
    $pdo = Database::connexion();

    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => $message,    // texte affiché en haut de page
        'type' => $type,          // 'succes' ou 'erreur'
        'saisie' => $saisie,      // valeurs à remettre dans le formulaire
        'dateJour' => $dateJour,
    ]);
}

// Page d'accueil : formulaire de réservation et liste des réservations.
Flight::route('GET /', function () {
    afficherAccueil(null, 'succes', [], '2026-03-02');
});

// Réservation : R1 à R4 (contrôles), R5 à R7 (prix).
Flight::route('POST /reserver', function () {
    $donnees = Flight::request()->data->getData();
    $dateJour = trim((string) ($donnees['date_jour'] ?? '')) ?: '2026-03-02';

    $resultat = Reservations::reserver(Database::connexion(), $donnees);

    // Succès : formulaire vidé. Refus : on remet les valeurs saisies.
    afficherAccueil(
        $resultat['message'],
        $resultat['ok'] ? 'succes' : 'erreur',
        $resultat['ok'] ? [] : $donnees,
        $dateJour
    );
});

// Annulation : R8.
Flight::route('POST /annuler/@id', function (string $id) {
    $donnees = Flight::request()->data->getData();
    $dateJour = trim((string) ($donnees['date_jour'] ?? '')) ?: '2026-03-02';

    $resultat = Reservations::annuler(Database::connexion(), $id, $dateJour);

    afficherAccueil($resultat['message'], $resultat['ok'] ? 'succes' : 'erreur', [], $dateJour);
});

Flight::start();
