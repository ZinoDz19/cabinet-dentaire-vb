<?php
declare(strict_types=1);

namespace App\Interfaces;

use App\Models\AbstractModel;

/**
 * Contrat commun à tous les repositories : toute classe qui l'implémente DOIT fournir ces méthodes.
 * create() et update() sont volontairement absentes : leur paramètre dépend de l'entité
 * (Patient, Soin...) et PHP interdit de restreindre le type d'un paramètre dans une classe fille.
 */
interface RepositoryInterface
{
    public function findById(int $id): ?AbstractModel;

    /** @return list<AbstractModel> */
    public function findAll(): array;

    public function delete(int $id): bool;
}
