<?php

declare(strict_types=1);

namespace Tests\Unit;

use flight\database\SimplePdo;

/**
 * Base SQLite en mémoire avec TOUTES les migrations SQLite du projet, dans l'ordre
 * (comme `php runway migrate`) : les tests voient le vrai schéma et les données initiales.
 */
final class TestDatabase
{
    public static function create(): SimplePdo
    {
        $db = new SimplePdo('sqlite::memory:');

        $files = glob(dirname(__DIR__, 2) . '/migrations/*.sql') ?: [];
        sort($files);
        foreach ($files as $file) {
            if (substr($file, -10) === '.mysql.sql') {
                continue;
            }
            $db->exec((string) file_get_contents($file));
        }

        return $db;
    }
}
