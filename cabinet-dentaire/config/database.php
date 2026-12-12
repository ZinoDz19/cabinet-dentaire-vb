<?php
declare(strict_types=1);

/**
 * Paramètres de connexion MySQL / MariaDB.
 * Valeurs par défaut de XAMPP : utilisateur "root" sans mot de passe.
 * Chaque valeur peut être remplacée par une variable d'environnement (utile pour les tests).
 */
return [
    'host'     => getenv('DB_HOST') ?: '127.0.0.1',
    'port'     => (int) (getenv('DB_PORT') ?: 3306),
    'name'     => getenv('DB_NAME') ?: 'cabinet_dentaire',
    'user'     => getenv('DB_USER') ?: 'root',
    'password' => getenv('DB_PASSWORD') !== false ? (string) getenv('DB_PASSWORD') : '',
    'charset'  => 'utf8mb4',
];
