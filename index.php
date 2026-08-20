<?php

declare(strict_types=1);

require_once __DIR__ . '/vendor/autoload.php';

use Oph\WaterAlerts\Services\WaterService;

$resultat = null;
$erreur = null;

try {
    $service = new WaterService(__DIR__ . '/data/releves.json');
    $resultat = $service->analyserReleves();
    // --- Traitement de la demande d'export CSV --- //
    if (isset($_GET['action']) && $_GET['action'] === 'export_csv') {
        $service->exporterCSV($resultat['alertes']);
    }
} catch (Exception $e) {
    $erreur = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <link rel="icon" href="favicon_io\android-chrome-192x192.png" type="image/x-icon">
    <title>OPH Meuse - Suivi des Consommations d'Eau</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <h1>OPH de la Meuse — Alertes Surconsommation d'Eau</h1>
      <a href="?action=export_csv" class="btn btn-success">
          📥 Exporter en CSV
      </a>
    </div>

    <?php if ($erreur): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($erreur) ?></div>
    <?php else: ?>
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="card bg-primary text-white p-3">
                    <h5>Logements contrôlés</h5>
                    <h3><?= $resultat['nb_logements_traites'] ?></h3>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card bg-warning text-dark p-3">
                    <h5>Alertes détectées</h5>
                    <h3><?= count($resultat['alertes']) ?></h3>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card bg-danger text-white p-3">
                    <h5>Surcoût total estimé</h5>
                    <h3><?= number_format($resultat['total_surcout'], 2, ',', ' ') ?> €</h3>
                </div>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <h5 class="m-0">Détail des alertes à traiter</h5>
            </div>
            <div class="card-body p-0">
                <table class="table table-striped m-0">
                    <thead>
                        <tr>
                            <th>Logement</th>
                            <th>Locataire</th>
                            <th>Consommation réelle</th>
                            <th>Moyenne habituelle</th>
                            <th>Surcoût estimé</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($resultat['alertes'])): ?>
                            <tr><td colspan="5" class="text-center p-3">Aucune anomalie détectée.</td></tr>
                        <?php else: ?>
                            <?php foreach ($resultat['alertes'] as $alerte): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($alerte['id_logement']) ?></strong></td>
                                    <td><?= htmlspecialchars($alerte['locataire']) ?></td>
                                    <td><span class="badge bg-danger"><?= $alerte['consommation'] ?> m³</span></td>
                                    <td><?= $alerte['volume_moyen'] ?> m³</td>
                                    <td><strong><?= number_format($alerte['surcout'], 2, ',', ' ') ?> €</strong></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>
</body>
</html>