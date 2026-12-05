<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;

/**
 * Base commune des modèles ActiveRecord du projet.
 *
 * Une instance ActiveRecord accumule les conditions de requête : pour une
 * requête annexe (compter, lister…) on part d'une instance neuve avec
 * newQuery(), sur la même connexion.
 */
abstract class BaseModel extends ActiveRecord
{
    /** @var mixed PDO / SimplePdo */
    private $connection;

    /**
     * @param mixed $databaseConnection PDO / SimplePdo
     */
    final public function __construct($databaseConnection)
    {
        $this->connection = $databaseConnection;
        parent::__construct($databaseConnection, static::tableName());
    }

    /** Nom de la table SQL associée. */
    abstract protected static function tableName(): string;

    /**
     * Nouvelle instance vierge du même modèle, sur la même connexion.
     *
     * @return static
     */
    protected function newQuery(): self
    {
        return new static($this->connection);
    }

    /**
     * Instancie un autre modèle sur la même connexion.
     *
     * @template T of BaseModel
     * @param class-string<T> $class
     * @return T
     */
    protected function related(string $class): BaseModel
    {
        return new $class($this->connection);
    }
}
