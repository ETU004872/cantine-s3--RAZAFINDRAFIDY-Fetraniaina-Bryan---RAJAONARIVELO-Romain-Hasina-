<?php

declare(strict_types=1);

namespace App;

use PDO;

/**
 * Réserver (R1 à R7) et annuler (R8).
 * Chaque méthode renvoie ['ok' => bool, 'message' => string].
 * Un refus n'enregistre rien.
 */
final class Reservations
{
    public static function reserver(PDO $pdo, array $donnees): array
    {
        $client = trim((string) ($donnees['client'] ?? ''));
        $menu = (string) ($donnees['menu'] ?? '');
        $couverts = (string) ($donnees['couverts'] ?? '');
        $debut = trim((string) ($donnees['date_debut'] ?? ''));
        $fin = trim((string) ($donnees['date_fin'] ?? ''));
        $dateJour = trim((string) ($donnees['date_jour'] ?? ''));

        // La date du jour est un paramètre : si elle est fausse, on ne peut rien calculer.
        if (!Dates::estValide($dateJour)) {
            return self::refus('R2 : la date du jour doit être au format AAAA-MM-JJ et exister.');
        }

        // Ordre fixe : R1, R2, R3, R4. Le premier refus s'affiche seul.
        $erreur = Validation::r1($pdo, $client, $couverts, $menu)
            ?? Validation::r2($debut, $fin)
            ?? Validation::r3($dateJour, $debut);
        if ($erreur !== null) {
            return self::refus($erreur);
        }

        $nb = (int) trim($couverts);

        // Contrôle R4 et enregistrement dans la même transaction : pas de double réservation simultanée.
        $pdo->exec('BEGIN IMMEDIATE');
        try {
            $erreur = Disponibilite::r4($pdo, $debut, $fin, $nb);
            if ($erreur !== null) {
                $pdo->exec('ROLLBACK');

                return self::refus($erreur);
            }

            $stmt = $pdo->prepare('SELECT prix FROM menus WHERE code = :code');
            $stmt->execute([':code' => $menu]);
            $prix = (int) $stmt->fetchColumn();

            $montant = Tarif::montant(
                $prix,
                $nb,
                Dates::ecart($debut, $fin) + 1,
                Dates::ecart($dateJour, $debut)
            );

            $stmt = $pdo->prepare(
                "INSERT INTO reservations
                    (client, menu, couverts, date_debut, date_fin, montant, statut, date_reservation)
                 VALUES (:client, :menu, :couverts, :debut, :fin, :montant, 'confirmee', :jour)"
            );
            $stmt->execute([
                ':client' => $client,
                ':menu' => $menu,
                ':couverts' => $nb,
                ':debut' => $debut,
                ':fin' => $fin,
                ':montant' => $montant,
                ':jour' => $dateJour,
            ]);
            $id = (int) $pdo->lastInsertId();
            $pdo->exec('COMMIT');
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->exec('ROLLBACK');
            }
            throw $e;
        }

        return [
            'ok' => true,
            'message' => "Réservation n° $id confirmée pour $client. Montant : " . self::ariary($montant) . '.',
        ];
    }

    /** R8 : annulation avec remboursement selon l'écart avant le premier jour. */
    public static function annuler(PDO $pdo, string $id, string $dateJour): array
    {
        $dateJour = trim($dateJour);
        if (!Dates::estValide($dateJour)) {
            return self::refus('R8 : la date du jour doit être au format AAAA-MM-JJ et exister.');
        }

        $reservation = false;
        if (ctype_digit($id) && strlen($id) <= 12) {
            $stmt = $pdo->prepare('SELECT * FROM reservations WHERE id = :id');
            $stmt->execute([':id' => (int) $id]);
            $reservation = $stmt->fetch();
        }
        if ($reservation === false) {
            return self::refus('R8 : la réservation n° ' . $id . ' n\'existe pas.');
        }
        if ($reservation['statut'] === 'annulee') {
            return self::refus('R8 : la réservation n° ' . $id . ' est déjà annulée.');
        }

        $ecart = Dates::ecart($dateJour, $reservation['date_debut']);
        if ($ecart < 0) {
            return self::refus('R8 : la réservation n° ' . $id . ' a déjà commencé, elle ne peut plus être annulée.');
        }

        $pourcentage = $ecart >= 7 ? 100 : ($ecart >= 3 ? 50 : 0);
        $remboursement = intdiv((int) $reservation['montant'] * $pourcentage, 100);

        // On change le statut, on ne supprime rien. Le montant d'origine reste enregistré.
        $stmt = $pdo->prepare(
            "UPDATE reservations
             SET statut = 'annulee', date_annulation = :jour, remboursement = :remb
             WHERE id = :id AND statut = 'confirmee'"
        );
        $stmt->execute([':jour' => $dateJour, ':remb' => $remboursement, ':id' => (int) $id]);

        return [
            'ok' => true,
            'message' => 'Réservation n° ' . $id . ' annulée. Remboursement : '
                . self::ariary($remboursement) . " ($pourcentage %).",
        ];
    }

    private static function refus(string $message): array
    {
        return ['ok' => false, 'message' => $message];
    }

    private static function ariary(int $n): string
    {
        return number_format($n, 0, '', ' ') . ' Ar';
    }
}
