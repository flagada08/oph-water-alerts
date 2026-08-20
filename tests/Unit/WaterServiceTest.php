<?php

declare(strict_types=1);

namespace Tests\Unit;

use Oph\WaterAlerts\Services\WaterService;
use Exception;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class WaterServiceTest extends TestCase
{
    private string $dataFilePath;

    protected function setUp(): void
    {
        parent::setUp();

        $dataFilePath = tempnam(sys_get_temp_dir(), 'water-service-test-');

        if ($dataFilePath === false) {
            self::fail('Impossible de créer le fichier temporaire de test.');
        }

        $this->dataFilePath = $dataFilePath;
    }

    protected function tearDown(): void
    {
        if (file_exists($this->dataFilePath)) {
            unlink($this->dataFilePath);
        }

        parent::tearDown();
    }

    #[Test]
    public function itReturnsOnlyReadingsAboveTwiceTheUsualVolume(): void
    {
        file_put_contents($this->dataFilePath, json_encode([
            [
                'id_logement' => 'LOG-101',
                'locataire' => 'Jean DUPONT',
                'index_ancien' => 1200,
                'index_actuel' => 1225,
                'volume_moyen_habituel' => 10,
            ],
            [
                'id_logement' => 'LOG-102',
                'locataire' => 'Sophie MARTIN',
                'index_ancien' => 850,
                'index_actuel' => 870,
                'volume_moyen_habituel' => 10,
            ],
        ], JSON_THROW_ON_ERROR));

        $service = new WaterService($this->dataFilePath);

        $result = $service->analyserReleves();

        $this->assertSame(2, $result['nb_logements_traites']);
        $this->assertCount(1, $result['alertes']);
        $this->assertSame([
            'id_logement' => 'LOG-101',
            'locataire' => 'Jean DUPONT',
            'consommation' => 25,
            'volume_moyen' => 10,
            'surcout' => 52.5,
        ], $result['alertes'][0]);
        $this->assertSame(52.5, $result['total_surcout']);
    }

    #[Test]
    public function itThrowsWhenTheDataFileDoesNotExist(): void
    {
        unlink($this->dataFilePath);

        $service = new WaterService($this->dataFilePath);

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Fichier de données introuvable.');

        $service->analyserReleves();
    }

    #[Test]
    public function itThrowsWhenTheDataFileContainsInvalidJson(): void
    {
        file_put_contents($this->dataFilePath, '{invalid json');

        $service = new WaterService($this->dataFilePath);

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Erreur de lecture du JSON.');

        $service->analyserReleves();
    }
}
