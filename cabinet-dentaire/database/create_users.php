<?php
declare(strict_types=1);

/**
 * Création d'un compte du personnel en ligne de commande (jamais depuis le navigateur).
 *
 * Usage : php database/create_users.php "Nom complet" email@exemple.dz "MotDePasse" secretaire
 *         php database/create_users.php "Nom complet" email@exemple.dz "MotDePasse" praticien 2
 *         (le dernier argument est l'identifiant de la fiche praticien, obligatoire pour le rôle praticien)
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Script réservé à la ligne de commande.');
}

require __DIR__ . '/../bootstrap.php';

use App\Core\Database;
use App\Enums\Role;
use App\Exceptions\AppException;
use App\Models\Utilisateur;
use App\Repositories\UtilisateurRepository;

if ($argc < 5) {
    fwrite(STDERR, "Usage : php database/create_users.php \"Nom\" email \"MotDePasse\" secretaire|praticien [praticien_id]\n");
    exit(1);
}

[, $nom, $email, $motDePasse, $roleText] = $argv;
$role = Role::tryFrom($roleText);
$praticienId = isset($argv[5]) ? (int) $argv[5] : null;

if ($role === null || filter_var($email, FILTER_VALIDATE_EMAIL) === false || strlen($motDePasse) < 8) {
    fwrite(STDERR, "Rôle invalide, e-mail invalide ou mot de passe de moins de 8 caractères.\n");
    exit(1);
}
if (($role === Role::Praticien) !== ($praticienId !== null)) {
    fwrite(STDERR, "Un compte praticien exige un identifiant de praticien ; un compte secrétaire n'en a pas.\n");
    exit(1);
}

try {
    $repository = new UtilisateurRepository(Database::getConnection());
    $user = new Utilisateur(null, $nom, $email, password_hash($motDePasse, PASSWORD_DEFAULT), $role, $praticienId);
    $id = $repository->create($user);
    echo "Compte créé (id $id) pour $email, rôle {$role->label()}.\n";
} catch (AppException $e) {
    fwrite(STDERR, 'Erreur : ' . $e->getMessage() . "\n");
    exit(1);
}
