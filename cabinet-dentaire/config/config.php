<?php
declare(strict_types=1);

/**
 * Configuration générale de l'application.
 * Ce fichier RETOURNE un tableau ; il est chargé par bootstrap.php dans la classe Config.
 */
return [
    'app' => [
        'name'     => 'DentaCare',
        'timezone' => 'Africa/Algiers',
        'currency' => 'DA',
        // Mettre true uniquement en développement : affiche les détails des erreurs.
        'debug'    => getenv('APP_DEBUG') === '1',
    ],
    'session' => [
        'name'         => 'CABINETSESSID',
        'idle_timeout' => 7200, // secondes d'inactivité avant déconnexion automatique (2 h)
    ],
    'agenda' => [
        // 0 = dimanche, 1 = lundi ... 6 = samedi (format "w" de la fonction date()).
        'open_days'        => [0, 1, 2, 3, 4], // dimanche à jeudi
        'open_time'        => '08:00',
        'close_time'       => '18:00',
        'durations'        => [15, 30, 45, 60, 90], // durées proposées (minutes)
        'default_duration' => 30,
    ],
    'rdv' => [
        // Un rendez-vous ne peut être marqué "réalisé" qu'une fois son heure de début passée.
        'realise_only_after_start' => true,
        // Autoriser la création d'un rendez-vous dans le passé ?
        'allow_past_creation'      => false,
    ],
    'pagination' => [
        'per_page' => 10,
    ],
];
