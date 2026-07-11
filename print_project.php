<?php
session_start();
// Sécurité : Il faut être connecté pour exporter ou imprimer un document
if (!isset($_SESSION['user_id'])) {
    die("Accès non autorisé.");
}

$pdo = new PDO("mysql:host=localhost;dbname=coreauth_cms;charset=utf8mb4", "root", "");

// Récupération du projet ciblé
$project_id = isset($_GET['project_id']) ? intval($_GET['project_id']) : null;
if (!$project_id) {
    die("Aucun projet spécifié pour l'impression.");
}

// Extraction des métadonnées du projet
$stmtProj = $pdo->prepare("SELECT * FROM projects WHERE id = ?");
$stmtProj->execute([$project_id]);
$project = $stmtProj->fetch(PDO::FETCH_ASSOC);

if (!$project) {
    die("Projet introuvable.");
}

// SÉCURITÉ : Si ce n'est pas un admin, on vérifie s'il a le droit d'accéder à ce projet (pour le mode Droits)
if ($_SESSION['group_title'] !== 'Administrator' && $project['architecture_type'] === 'granular') {
    $stmtCheck = $pdo->prepare("SELECT id FROM project_members WHERE project_id = ? AND account_id = ?");
    $stmtCheck->execute([$project_id, $_SESSION['user_id']]);
    if (!$stmtCheck->fetch()) {
        die("Accès refusé. Vous n'êtes pas membre de ce projet.");
    }
}

// Extraction de toutes les sections assemblées
$stmt = $pdo->prepare("SELECT * FROM text_segments WHERE project_id = ? ORDER BY segment_number ASC");
$stmt->execute([$project_id]);
$segments = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Impression - <?= htmlspecialchars($project['name']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <style>
        /* Style pour l'écran (Aperçu avant impression) */
        body { background-color: #f8f9fa; font-family: 'Georgia', serif; color: #222; }
        .print-container { max-width: 800px; margin: 30px auto; background: #fff; padding: 50px; box-shadow: 0 0 10px rgba(0,0,0,0.05); }
        .no-print-zone { max-width: 800px; margin: 20px auto; }
        .segment-title { font-size: 1.1rem; color: #666; border-bottom: 1px solid #eee; padding-bottom: 5px; margin-top: 30px; }
        .segment-content { font-size: 1.05rem; line-height: 1.6; text-align: justify; margin-bottom: 20px; }
        
        /* Directives CSS Cruciales pour l'Imprimante / PDF */
        @media print {
            body { background-color: #fff; color: #000; font-size: 12pt; }
            .print-container { max-width: 100%; margin: 0; padding: 0; box-shadow: none; }
            .no-print-zone { display: none !important; } /* Cache les boutons */
            .page-break { page-break-before: always; }   /* Permet de changer de page proprement */
        }
    </style>
</head>
<body>

    <div class="container no-print-zone">
        <div class="d-flex justify-content-between align-items-center p-3 bg-dark text-white rounded shadow-sm">
            <div>
                <small class="text-muted d-block">Document consolidé</small>
                <strong><?= htmlspecialchars($project['name']) ?></strong>
            </div>
            <div>
                <button onclick="window.print();" class="btn btn-primary btn-sm me-2">🖨️ Imprimer / Exporter PDF</button>
                <button onclick="window.close();" class="btn btn-outline-light btn-sm">Fermer</button>
            </div>
        </div>
    </div>

    <div class="print-container">
        <div class="text-center mb-5">
            <h1 class="fw-bold"><?= htmlspecialchars($project['name']) ?></h1>
            <p class="text-muted italic"><?= htmlspecialchars($project['description']) ?></p>
            <hr class="my-4">
            <small class="text-secondary">Généré dynamiquement le <?= date('d/m/Y à H:i') ?></small>
        </div>

        <?php if (empty($segments)): ?>
            <p class="text-center text-muted">Ce document ne contient aucun texte pour le moment.</p>
        <?php else: ?>
            <?php foreach ($segments as $index => $seg): ?>
                
                <div class="<?= $index > 0 ? 'page-break' : '' ?>">
                    <h2 class="segment-title fw-bold text-uppercase">
                        § <?= $seg['segment_number'] ?>. <?= htmlspecialchars($seg['title']) ?>
                    </h2>
                    <div class="segment-content mt-3" style="white-space: pre-wrap;"><?= htmlspecialchars($seg['content']) ?></div>
                </div>

            <?php endforeach; ?>
        <?php endif; ?>
    </div>

</body>
</html>