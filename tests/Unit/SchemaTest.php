<?php

declare(strict_types=1);

namespace Tests\Unit;

use flight\database\SimplePdo;
use PHPUnit\Framework\TestCase;

/** schema.sql + seed.sql doivent donner la même base que les migrations. */
class SchemaTest extends TestCase
{
    private function base(): SimplePdo
    {
        $db = new SimplePdo('sqlite::memory:');
        $racine = dirname(__DIR__, 2);
        $db->exec((string) file_get_contents($racine . '/schema.sql'));
        $db->exec((string) file_get_contents($racine . '/seed.sql'));

        return $db;
    }

    private function colonnes(SimplePdo $db): array
    {
        $colonnes = [];
        $tables = $db->fetchAll("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' AND name != '_migrations'");
        foreach ($tables as $table) {
            foreach ($db->fetchAll('PRAGMA table_info(' . $table['name'] . ')') as $colonne) {
                $colonnes[] = $table['name'] . '.' . $colonne['name'] . ' ' . $colonne['type'] . ' ' . $colonne['notnull'];
            }
        }
        sort($colonnes);

        return $colonnes;
    }

    public function testSchemaIsTheSameAsTheMigrations(): void
    {
        $this->assertSame($this->colonnes(TestDatabase::create()), $this->colonnes($this->base()));
    }

    public function testSchemaListsEveryMigration(): void
    {
        $fichiers = array_map('basename', glob(dirname(__DIR__, 2) . '/migrations/*.sql') ?: []);
        $fichiers = array_filter($fichiers, static fn (string $nom): bool => substr($nom, -10) !== '.mysql.sql');
        sort($fichiers);
        $notes = [];
        foreach ($this->base()->fetchAll('SELECT name FROM _migrations ORDER BY name') as $ligne) {
            $notes[] = $ligne['name'];
        }
        sort($notes);

        $this->assertSame($fichiers, $notes);
    }

    public function testSeedAccountsAreVerified(): void
    {
        $this->assertSame(0, (int) $this->base()->fetchField('SELECT COUNT(*) FROM user WHERE email_verifie_le IS NULL'));
    }
}
