<?php

declare(strict_types=1);

namespace Oph\WaterAlerts\Services;

use Exception;

class WaterService
{

  public function __construct(private string $dataFilePath, private float $tarifM3 = 3.50)
  {
    $this->dataFilePath = $dataFilePath;
    $this->tarifM3 = $tarifM3;
  }

  public function analyserReleves(): array
  {
    if (!file_exists($this->dataFilePath)) {
      throw new Exception("Fichier de données introuvable.");
    }

    $jsonContent = file_get_contents($this->dataFilePath);
    $data = json_decode($jsonContent, true);

    if (!is_array($data)) {
      throw new Exception("Erreur de lecture du JSON.");
    }

    $alertes = [];
    $totalSurcout = 0.0;

    foreach ($data as $releve) {
      $consommation = $releve['index_actuel'] - $releve['index_ancien'];
      $seuil = $releve['volume_moyen_habituel'] * 2;

      if ($consommation > $seuil) {
        $volumeExces = $consommation - $releve['volume_moyen_habituel'];
        $surcout = $volumeExces * $this->tarifM3;
        $totalSurcout += $surcout;

        $alertes[] = [
          'id_logement' => $releve['id_logement'],
          'locataire' => $releve['locataire'],
          'consommation' => $consommation,
          'volume_moyen' => $releve['volume_moyen_habituel'],
          'surcout' => $surcout
        ];
      }
    }

    return [
      'alertes' => $alertes,
      'total_surcout' => $totalSurcout,
      'nb_logements_traites' => count($data)
    ];
  }

  public function exporterCSV(array $alertes): void
  {
    // Indique au navigateur qu'il s'agit d'un fichier CSV à télécharger
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="alertes_surconsommation_' . date('Y-m-d') . '.csv"');

    // Ouvre le flux de sortie PHP
    $file = fopen('php://output', 'w');

    // UTF-8 BOM pour assurer le bon affichage des accents dans Excel
    fprintf($file, "\xEF\xBB\xBF");

    fputcsv($file, ['Logement', 'Locataire', 'Consommation réelle', 'Moyenne habituelle', 'Surcoût estimé'], ';');

    foreach ($alertes as $alerte) {
      fputcsv($file, [
        $alerte['id_logement'],
        $alerte['locataire'],
        $alerte['consommation'],
        $alerte['volume_moyen'],
        number_format($alerte['surcout'], 2, ',', ' ')
      ], ';');
    }

    fclose($file);
    exit; // Assure que le script s'arrête après l'export
  }
}