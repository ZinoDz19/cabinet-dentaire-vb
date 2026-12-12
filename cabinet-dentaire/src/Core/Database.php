<?php
declare(strict_types=1);

namespace App\Core;

use App\Exceptions\DatabaseException;
use PDO;
use PDOException;

/**
 * Fournit UNE seule connexion PDO partagée (pattern Singleton simplifié).
 */
final class Database
{
    private static ?PDO $connection = null;

    private function __construct()
    {
        // Constructeur privé : on ne crée jamais d'objet Database, on appelle getConnection().
    }

    public static function getConnection(): PDO
    {
        if (self::$connection === null) {
            $c = Config::get('database');
            $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $c['host'], $c['port'], $c['name'], $c['charset']);
            try {
                self::$connection = new PDO($dsn, $c['user'], $c['password'], [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // erreurs SQL => exceptions
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false, // vraies requêtes préparées côté MySQL
                ]);
            } catch (PDOException $e) {
                // On ne propage pas le message PDO (il peut contenir l'utilisateur/hôte).
                throw new DatabaseException(
                    'Connexion à la base de données impossible. Vérifiez que MySQL est démarré et le fichier config/database.php.',
                    0,
                    $e
                );
            }
        }
        return self::$connection;
    }
}
