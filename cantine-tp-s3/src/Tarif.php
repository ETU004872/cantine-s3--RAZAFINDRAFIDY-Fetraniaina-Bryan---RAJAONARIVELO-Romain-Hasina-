<?php

declare(strict_types=1);

namespace App;

/**
 * R5, R6, R7 : calcul du montant. Entiers seulement (Ariary), jamais de flottant.
 * Ordre : base → majoration → remise → arrondi.
 */
final class Tarif
{
    /**
     * @param int $prixCouvert prix d'un couvert (table menus)
     * @param int $couverts    couverts par jour
     * @param int $jours       nombre de jours, premier et dernier compris
     * @param int $ecart       jours entre la date du jour et le premier jour
     */
    public static function montant(int $prixCouvert, int $couverts, int $jours, int $ecart): int
    {
        $repas = $couverts * $jours;

        // R5 : prix de base, majoration express de 10 % si l'écart est de 2 à 4 jours.
        $montant = $repas * $prixCouvert;
        if ($ecart >= 2 && $ecart <= 4) {
            $montant += intdiv($montant * 10, 100);
        }

        // R6 : remise grand groupe de 10 % (sur le montant après majoration) si 100 repas ou plus.
        if ($repas >= 100) {
            $montant -= intdiv($montant * 10, 100);
        }

        // R7 : arrondi à la centaine supérieure (4 950 → 5 000, 5 000 → 5 000, 5 001 → 5 100).
        return intdiv($montant + 99, 100) * 100;
    }
}
