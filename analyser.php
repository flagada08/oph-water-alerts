<?php

declare(strict_types=1);

/**
 * Lit et analyse le fichier JSON des relevés
 * 
 * @param string $filePath Chemin du fichier JSON
 * @return array{alertes: array, total_surcout: float, nb_logements_traites: int}
 */
function analyserReleves(string $filePath): array
{
    if (!file_exists($filePath)) {
        throw new Exception("Fichier de données introuvable.");
    }

    $jsonContent = file_get_contents($filePath);
    $data = json_decode($jsonContent, true);

    if (!is_array($data)) {
        throw new Exception("Erreur de lecture du JSON.");
    }

    $alertes = [];
    $totalSurcout = 0.0;
    $tarifM3 = 3.50;

    foreach ($data as $releve) {
        // 1. Calculer la consommation réelle : $index_actuel - $index_ancien
        $consommation = $releve['index_actuel'] - $releve['index_ancien'];
        // 2. Vérifier si consommation > (volume_moyen_habituel * 2)
        $seuil = $releve['volume_moyen_habituel'] * 2;
        // 3. Si surconsommation :
        //    - Calculer le volume en excès (consommation - volume_moyen_habituel)
        //    - Calculer le surcoût (€)
        //    - Ajouter les infos dans le tableau $alertes
        //    - Cumuler dans $totalSurcout
        if ($consommation > $seuil) {
            $volumeExces = $consommation - $releve['volume_moyen_habituel'];
            $surcout = $volumeExces * $tarifM3;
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

/**
 * Génère et force le téléchargement d'un fichier CSV d'alertes
 * 
 * @param array $alertes Le tableau $resultat['alertes']
 * @return void
 */
function exporterAlertesCSV(array $alertes): void
{
    // 1. Définition des en-têtes HTTP pour forcer le téléchargement du fichier
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="alertes_eau_' . date('Y-m-d') . '.csv"');

    // 2. Ouverture du flux de sortie PHP
    $output = fopen('php://output', 'w');

    // Ajout du BOM UTF-8 pour qu'Excel ouvre le fichier avec les bons accents
    fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));

    // 3. Écriture de la ligne d'en-tête du tableau
    fputcsv($output, ['ID Logement', 'Locataire', 'Consommation (m3)', 'Volume Moyen (m3)', 'Surcout (€)'], ';');

    // 4. Écriture des données
    foreach ($alertes as $alerte) {
        fputcsv($output, [
            $alerte['id_logement'],
            $alerte['locataire'],
            $alerte['consommation'],
            $alerte['volume_moyen'],
            number_format($alerte['surcout'], 2, ',', '') // Formatage propre pour Excel
        ], ';');
    }

    fclose($output);
    exit; // On stoppe l'exécution du script pour ne pas envoyer le HTML d'index.php à la suite
}