<?php

declare(strict_types=1);

namespace Tests\Unit\Boutique;

use App\Utils\BoutiqueValidator;
use PHPUnit\Framework\TestCase;

class BoutiqueValidatorTest extends TestCase
{
    public function testProduitGivesPreciseMessages(): void
    {
        $erreurs = BoutiqueValidator::verifierProduit(
            ['nom' => '', 'categorie_id' => '99', 'prix' => '12,5', 'stock' => '-1', 'description' => str_repeat('a', 1001)],
            [1 => 'Vêtements']
        );

        $this->assertSame('Le nom est obligatoire.', $erreurs['nom']);
        $this->assertSame('Choisissez une catégorie dans la liste.', $erreurs['categorie_id']);
        $this->assertStringContainsString('nombre entier d\'Ariary', $erreurs['prix']);
        $this->assertStringContainsString('entre 0 et', $erreurs['stock']);
        $this->assertArrayHasKey('description', $erreurs);

        $this->assertSame([], BoutiqueValidator::verifierProduit(
            ['nom' => ' T-shirt ', 'categorie_id' => '1', 'prix' => '25000', 'stock' => '0', 'description' => ''],
            [1 => 'Vêtements']
        ));
    }

    public function testQuantiteAndAdresse(): void
    {
        $this->assertSame([], BoutiqueValidator::verifierQuantite('2', 5));
        $this->assertStringContainsString('entre 1 et 5', BoutiqueValidator::verifierQuantite('6', 5)['quantite']);
        $this->assertStringContainsString('entre 1 et 5', BoutiqueValidator::verifierQuantite('1.5', 5)['quantite']);
        $this->assertSame('Plus de stock disponible pour ce produit.', BoutiqueValidator::verifierQuantite('1', 0)['quantite']);

        $this->assertArrayHasKey('adresse', BoutiqueValidator::verifierAdresse('Tana'));
        $this->assertArrayHasKey('adresse', BoutiqueValidator::verifierAdresse(str_repeat('a', 256)));
        $this->assertSame([], BoutiqueValidator::verifierAdresse('Lot II A 12, Antananarivo'));

        $this->assertNull(BoutiqueValidator::entier('1e3'));
        $this->assertNull(BoutiqueValidator::entier('-4'));
        $this->assertSame(42, BoutiqueValidator::entier(' 42 '));
    }
}
