<?php
declare(strict_types=1);

namespace App\Models;

/** Classe abstraite intermédiaire : toute personne a un nom et un "nom complet" propre à son type. */
abstract class Personne extends AbstractModel
{
    public function __construct(?int $id, protected string $nom)
    {
        parent::__construct($id);
    }

    public function getNom(): string
    {
        return $this->nom;
    }

    /** Polymorphisme : chaque sous-classe fournit sa propre version. */
    abstract public function getNomComplet(): string;
}
