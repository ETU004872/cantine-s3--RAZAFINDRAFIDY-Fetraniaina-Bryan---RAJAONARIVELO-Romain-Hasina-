<?php

declare(strict_types=1);

namespace App;

use PDO;

/**
 * R1, R2, R3 : validation des saisies. Chaque méthode renvoie null si tout est correct,
 * sinon le message d'erreur (qui commence par le numéro de la règle).
 */
final class Validation
{
    public const COUVERTS_MAX = 50;
    public const NOM_MAX = 40;
    public const DUREE_MAX = 5;
    public const DELAI_MIN = 2;

    /** R1 : nom (1 à 40 caractères), couverts (entier de 1 à 50), menu existant. */
    public static function r1(PDO $pdo, string $client, string $couverts, string $menu): ?string
    {
        $client = trim($client);
        $longueur = mb_strlen($client, 'UTF-8');
        if ($longueur < 1 || $longueur > self::NOM_MAX) {
            return 'R1 : le nom du client doit compter de 1 à ' . self::NOM_MAX . ' caractères.';
        }

        // Chiffres seulement : refuse « abc », « 12,5 », « -3 ». Longueur limitée avant la conversion.
        $couverts = trim($couverts);
        if (!ctype_digit($couverts) || strlen($couverts) > 3
            || (int) $couverts < 1 || (int) $couverts > self::COUVERTS_MAX) {
            return 'R1 : le nombre de couverts par jour doit être un entier de 1 à ' . self::COUVERTS_MAX . '.';
        }

        $stmt = $pdo->prepare('SELECT COUNT(*) FROM menus WHERE code = :code');
        $stmt->execute([':code' => $menu]);
        if ((int) $stmt->fetchColumn() === 0) {
            return 'R1 : ce menu n\'existe pas.';
        }

        return null;
    }

    /** R2 : dates au bon format et existantes, fin pas avant début, durée de 5 jours au plus. */
    public static function r2(string $dateDebut, string $dateFin): ?string
    {
        if (!Dates::estValide($dateDebut) || !Dates::estValide($dateFin)) {
            return 'R2 : les dates doivent être au format AAAA-MM-JJ et exister.';
        }
        if ($dateFin < $dateDebut) {
            return 'R2 : la date de fin ne peut pas être avant la date de début.';
        }
        $duree = Dates::ecart($dateDebut, $dateFin) + 1;
        if ($duree > self::DUREE_MAX) {
            return 'R2 : la durée est de ' . $duree . ' jours, le maximum est ' . self::DUREE_MAX . '.';
        }

        return null;
    }

    /** R3 : le premier jour tombe au moins 2 jours après la date du jour. */
    public static function r3(string $dateJour, string $dateDebut): ?string
    {
        if (Dates::ecart($dateJour, $dateDebut) < self::DELAI_MIN) {
            return 'R3 : le premier jour doit tomber au moins ' . self::DELAI_MIN . ' jours après la date du jour.';
        }

        return null;
    }
}
