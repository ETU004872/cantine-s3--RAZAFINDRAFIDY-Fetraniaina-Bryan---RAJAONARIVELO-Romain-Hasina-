<?php

declare(strict_types=1);

namespace App;

use PDO;

/**
 * R4 : la cuisine sert au plus 120 couverts par jour.
 */
final class Disponibilite
{
    public const CAPACITE = 120;

    /** Couverts déjà réservés ce jour-là. Les réservations annulées ne comptent pas. */
    public static function couvertsReserves(PDO $pdo, string $jour): int
    {
        $stmt = $pdo->prepare(
            "SELECT COALESCE(SUM(couverts), 0) FROM reservations
             WHERE statut = 'confirmee' AND date_debut <= :jour AND date_fin >= :jour2"
        );
        $stmt->execute([':jour' => $jour, ':jour2' => $jour]);

        return (int) $stmt->fetchColumn();
    }

    /** Renvoie null si chaque jour passe, sinon le message de refus R4. */
    public static function r4(PDO $pdo, string $dateDebut, string $dateFin, int $couverts): ?string
    {
        foreach (Dates::jours($dateDebut, $dateFin) as $jour) {
            $reserves = self::couvertsReserves($pdo, $jour);
            if ($reserves + $couverts > self::CAPACITE) {
                return "R4 : le $jour, $reserves couverts sont déjà réservés ; avec $couverts de plus on dépasse "
                    . self::CAPACITE . ' couverts par jour.';
            }
        }

        return null;
    }
}
