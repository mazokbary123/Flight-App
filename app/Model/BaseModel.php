<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;

/**
 * Classe parente de tous les modèles.
 * Un modèle = une table. Ex. : new Produit($db) travaille sur la table « produit ».
 */
abstract class BaseModel extends ActiveRecord
{
    /** @var mixed */
    private $connection;

    /**
     * @param mixed $databaseConnection
     */
    final public function __construct($databaseConnection)
    {
        $this->connection = $databaseConnection;
        parent::__construct($databaseConnection, static::tableName());
    }

    /** Nom de la table SQL du modèle. */
    abstract protected static function tableName(): string;

    /**
     * Nouvel objet vide du même modèle, pour lancer une autre requête.
     *
     * @return static
     */
    protected function newQuery(): self
    {
        return new static($this->connection);
    }

    /**
     * Objet d'un autre modèle, sur la même base. Ex. : $this->related(PanierLigne::class)
     *
     * @template T of BaseModel
     * @param class-string<T> $class
     * @return T
     */
    protected function related(string $class): BaseModel
    {
        return new $class($this->connection);
    }

    /** Ajoute la ligne en base. La librairie donne le nouvel id en texte : on le remet en nombre. */
    public function insert(): ActiveRecord
    {
        parent::insert();
        $this->id = (int) $this->id;

        return $this;
    }
}
