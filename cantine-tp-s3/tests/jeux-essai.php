<?php

declare(strict_types=1);

// Rejoue les jeux d'essai de l'énoncé (N1-01 à N2-19) sur une base en mémoire neuve pour chaque cas.
// Lancer : php tests/jeux-essai.php   (aucun serveur nécessaire)

spl_autoload_register(static function (string $classe): void {
    $fichier = __DIR__ . '/../src/' . str_replace('App\\', '', $classe) . '.php';
    if (is_file($fichier)) {
        require $fichier;
    }
});

use App\Database;
use App\Reservations;

const JOUR = '2026-03-02';

function reserver(string $client, string $menu, string $couverts, string $debut, string $fin, string $jour = JOUR): array
{
    static $pdo;
    $pdo = Database::creer(':memory:');

    return [Reservations::reserver($pdo, [
        'client' => $client, 'menu' => $menu, 'couverts' => $couverts,
        'date_debut' => $debut, 'date_fin' => $fin, 'date_jour' => $jour,
    ]), $pdo];
}

$cas = [];
// [numéro, client, menu, couverts, début, fin, attendu]  attendu : 'R1'... ou 'OK' ou 'OK:<montant>'
$n1 = [
    ['N1-01', '', 'classique', '20', '2026-04-10', '2026-04-10', 'R1'],
    ['N1-02', '   ', 'classique', '20', '2026-04-10', '2026-04-10', 'R1'],
    ['N1-03', str_repeat('a', 41), 'classique', '20', '2026-04-10', '2026-04-10', 'R1'],
    ['N1-04', 'Rakoto', 'classique', '0', '2026-04-10', '2026-04-10', 'R1'],
    ['N1-05', 'Rakoto', 'classique', '51', '2026-04-10', '2026-04-10', 'R1'],
    ['N1-06', 'Rakoto', 'classique', 'abc', '2026-04-10', '2026-04-10', 'R1'],
    ['N1-07', 'Rakoto', 'classique', '12,5', '2026-04-10', '2026-04-10', 'R1'],
    ['N1-08', 'Rakoto', 'poulet', '20', '2026-04-10', '2026-04-10', 'R1'],
    ['N1-09', 'Rakoto', 'classique', '50', '2026-04-20', '2026-04-20', 'OK'],
    ['N1-10', 'Rakoto', 'classique', '20', '2026-04-12', '2026-04-11', 'R2'],
    ['N1-11', 'Rakoto', 'classique', '20', '2026-02-30', '2026-02-30', 'R2'],
    ['N1-12', 'Rakoto', 'classique', '20', '10/04/2026', '10/04/2026', 'R2'],
    ['N1-13', 'Rakoto', 'classique', '20', '2026-04-10', '2026-04-15', 'R2'],
    ['N1-14', 'Rakoto', 'classique', '20', '2026-04-27', '2026-05-01', 'OK'],
    ['N1-15', 'Rakoto', 'classique', '20', '2026-03-02', '2026-03-02', 'R3'],
    ['N1-16', 'Rakoto', 'classique', '20', '2026-03-03', '2026-03-03', 'R3'],
    ['N1-17', 'Rakoto', 'classique', '20', '2026-03-04', '2026-03-04', 'OK'],
    ['N1-18', 'Rakoto', 'classique', '10', '2026-03-11', '2026-03-11', 'OK'],
    ['N1-19', 'Rakoto', 'classique', '11', '2026-03-11', '2026-03-11', 'R4'],
    ['N1-20', 'Rakoto', 'classique', '10', '2026-03-12', '2026-03-14', 'OK'],
    ['N1-21', 'Rakoto', 'classique', '11', '2026-03-12', '2026-03-14', 'R4'],
    ['N1-22', 'Rakoto', 'classique', '40', '2026-03-10', '2026-03-10', 'OK'],
    ['N1-23', 'Rakoto', 'classique', '11', '2026-03-08', '2026-03-12', 'R4'],
    ['N1-24', 'Rakoto', 'classique', '50', '2026-03-20', '2026-03-22', 'OK'],
    ['N2-01', 'Rakoto', 'classique', '20', '2026-04-10', '2026-04-10', 'OK:60000'],
    ['N2-02', 'Rakoto', 'zebu', '10', '2026-04-13', '2026-04-14', 'OK:90000'],
    ['N2-03', 'Rakoto', 'classique', '10', '2026-03-07', '2026-03-07', 'OK:30000'],
    ['N2-04', 'Rakoto', 'classique', '10', '2026-03-06', '2026-03-06', 'OK:33000'],
    ['N2-05', 'Rakoto', 'zebu', '1', '2026-03-05', '2026-03-05', 'OK:5000'],
    ['N2-06', 'Rakoto', 'classique', '33', '2026-05-05', '2026-05-07', 'OK:297000'],
    ['N2-07', 'Rakoto', 'classique', '25', '2026-05-12', '2026-05-15', 'OK:270000'],
    ['N2-08', 'Rakoto', 'zebu', '21', '2026-05-18', '2026-05-22', 'OK:425300'],
    ['N2-09', 'Rakoto', 'zebu', '21', '2026-03-04', '2026-03-08', 'OK:467800'],
];

$echecs = 0;
$total = 0;

foreach ($n1 as [$num, $client, $menu, $couverts, $debut, $fin, $attendu]) {
    [$res, $pdo] = reserver($client, $menu, $couverts, $debut, $fin);
    $nbAvant = 10;
    $nbApres = (int) $pdo->query('SELECT COUNT(*) FROM reservations')->fetchColumn();

    if (str_starts_with($attendu, 'R')) {
        $ok = !$res['ok'] && str_starts_with($res['message'], $attendu . ' :') && $nbApres === $nbAvant;
    } else {
        $ok = $res['ok'] && $nbApres === $nbAvant + 1;
        if ($ok && str_contains($attendu, ':')) {
            $montant = (int) $pdo->query('SELECT montant FROM reservations ORDER BY id DESC LIMIT 1')->fetchColumn();
            $ok = $montant === (int) substr($attendu, 3);
            $res['message'] .= " [en base : $montant]";
        }
        if ($ok && !str_contains($attendu, ':')) {
            $ligne = $pdo->query('SELECT montant, statut, date_reservation FROM reservations ORDER BY id DESC LIMIT 1')->fetch();
            $ok = $ligne['statut'] === 'confirmee' && $ligne['date_reservation'] === JOUR;
        }
    }

    $total++;
    $echecs += $ok ? 0 : 1;
    printf("%s %s  %-9s %s\n", $ok ? 'OK  ' : 'ECHEC', $num, $attendu, $res['message']);
}

// Annulations : [numéro, id, date du jour, attendu]  attendu : 'R8' ou remboursement attendu (int)
$n2 = [
    ['N2-10', '1', '2026-03-02', 648000],
    ['N2-11', '6', '2026-03-02', 120000],
    ['N2-12', '7', '2026-03-02', 30000],
    ['N2-13', '8', '2026-03-02', 27000],
    ['N2-14', '2', '2026-03-06', 202500],
    ['N2-15', '3', '2026-03-02', 0],
    ['N2-16', '9', '2026-03-02', 0],
    ['N2-17', '5', '2026-03-02', 'R8'],
    ['N2-18', '4', '2026-03-02', 'R8'],
    ['N2-19', '99', '2026-03-02', 'R8'],
];

foreach ($n2 as [$num, $id, $jour, $attendu]) {
    $pdo = Database::creer(':memory:');
    $avant = $pdo->query('SELECT * FROM reservations WHERE id = ' . (int) $id)->fetch();
    $res = Reservations::annuler($pdo, $id, $jour);
    $nb = (int) $pdo->query('SELECT COUNT(*) FROM reservations')->fetchColumn();
    $apres = $pdo->query('SELECT * FROM reservations WHERE id = ' . (int) $id)->fetch();

    if ($attendu === 'R8') {
        $ok = !$res['ok'] && str_starts_with($res['message'], 'R8 :') && $apres == $avant && $nb === 10;
    } else {
        $ok = $res['ok'] && $nb === 10 && $apres['statut'] === 'annulee'
            && (int) $apres['remboursement'] === $attendu
            && $apres['date_annulation'] === $jour
            && $apres['montant'] === $avant['montant'];
    }

    $total++;
    $echecs += $ok ? 0 : 1;
    printf("%s %s  %-9s %s\n", $ok ? 'OK  ' : 'ECHEC', $num, (string) $attendu, $res['message']);
}

// Contrôles de sécurité : id piégé, date du jour invalide.
$pdo = Database::creer(':memory:');
foreach ([['1 OR 1=1', JOUR], ['-1', JOUR], ['1', '02/03/2026']] as [$id, $jour]) {
    $res = Reservations::annuler($pdo, $id, $jour);
    $ok = !$res['ok'];
    $total++;
    $echecs += $ok ? 0 : 1;
    printf("%s extra   id=%s jour=%s  %s\n", $ok ? 'OK  ' : 'ECHEC', $id, $jour, $res['message']);
}

printf("\n%d cas, %d échec(s)\n", $total, $echecs);
exit($echecs === 0 ? 0 : 1);
