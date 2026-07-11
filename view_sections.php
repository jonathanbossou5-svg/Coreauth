<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: editor.php"); exit; }

$pdo = new PDO("mysql:host=localhost;dbname=coreauth_cms;charset=utf8mb4", "root", "");

// 1. RECUPÉRER LA LISTE DE TOUS LES PROJETS POUR LE SÉLECTEUR DYNAMIQUE
$projects = $pdo->query("SELECT id, name, architecture_type FROM projects ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);

// 2. DÉTERMINER LE PROJET ACTIF (depuis l'URL, ou la session, ou le premier par défaut)
$project_id = isset($_GET['project_id']) ? intval($_GET['project_id']) : (isset($_SESSION['active_project_id']) ? $_SESSION['active_project_id'] : null);

if (!$project_id && !empty($projects)) {
    $project_id = $projects[0]['id'];
}

if ($project_id) {
    $_SESSION['active_project_id'] = $project_id;
}

// 3. EXTRAIRE LES MÉTADONNÉES DU PROJET SÉLECTIONNÉ
$current_project = null;
$architecture = 'segmented';
if ($project_id) {
    $stmtProj = $pdo->prepare("SELECT * FROM projects WHERE id = ?");
    $stmtProj->execute([$project_id]);
    $current_project = $stmtProj->fetch(PDO::FETCH_ASSOC);
    $architecture = $current_project['architecture_type'] ?? 'segmented';
}

// 4. SÉCURITÉ : Vérification des droits d'accès pour les projets globaux (non-admin)
if ($current_project && $_SESSION['group_title'] !== 'Administrator' && $architecture === 'granular') {
    $stmtCheckAccess = $pdo->prepare("SELECT id FROM project_members WHERE project_id = ? AND account_id = ?");
    $stmtCheckAccess->execute([$project_id, $_SESSION['user_id']]);
    if (!$stmtCheckAccess->fetch()) {
        die("<div class='container mt-5 alert alert-danger text-center'>Accès refusé. Vous n'êtes pas listé comme membre de ce projet.</div>");
    }
}

// 5. EXTRAIRE LES SECTIONS DU PROJET ACTIF
$segments = [];
if ($project_id) {
    $stmt = $pdo->prepare("SELECT * FROM text_segments WHERE project_id = ? ORDER BY segment_number ASC");
    $stmt->execute([$project_id]);
    $segments = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8"><title>Consultation Documentaire</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<?php include 'layout_nav.php'; ?>
<div class="container mt-4 pb-5">
    
    <div class="card shadow-sm border-0 mb-4 bg-dark text-white">
        <div class="card-body d-flex flex-wrap justify-content-between align-items-center py-3 gap-3">
            <div class="d-flex align-items-center gap-3">
                <h4 class="fw-bold mb-0 text-white">📖 Consultation</h4>
                <form method="GET" action="" class="mb-0">
                    <select name="project_id" class="form-select form-select-sm bg-secondary text-white border-0 fw-bold" onchange="this.form.submit()">
                        <?php foreach ($projects as $p): ?>
                            <option value="<?= $p['id'] ?>" <?= ($project_id == $p['id']) ? 'selected' : '' ?>>
                                Document : <?= htmlspecialchars($p['name']) ?> (<?= $p['architecture_type'] === 'segmented' ? '🧩' : '🔒' ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </form>
            </div>
            
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-secondary py-2 px-3">
                    <?= $architecture === 'segmented' ? '🧩 Architecture Sectionnée' : '🔒 Protection Granulaire' ?>
                </span>
                <?php if ($project_id): ?>
                    <a href="print_project.php?project_id=<?= $project_id ?>" target="_blank" class="btn btn-sm btn-light fw-bold shadow-sm">
                        🖨️ Version Imprimable / PDF
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-body">
            <div id="ajaxGlobalResponse"></div>

            <div class="d-flex flex-column gap-3">
                <?php if (empty($segments)): ?>
                    <div class="text-center text-muted py-5">
                        <h5>Aucun texte disponible</h5>
                        <p class="small mb-0">Ce projet n'a pas encore de sections initialisées.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($segments as $seg): ?>
                        <?php 
                        $can_edit_this = ($architecture === 'segmented') ? ($_SESSION['user_id'] == $seg['assigned_account_id']) : !empty($_SESSION['allow_edit']);
                        ?>
                        
                        <div class="p-3 border rounded bg-white <?= $can_edit_this ? 'border-primary border-2 shadow-sm' : 'border-light' ?>">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <h6 class="text-muted small mb-0 fw-bold">§ <?= $seg['segment_number'] ?>. <?= htmlspecialchars($seg['title']) ?></h6>
                                <?= $can_edit_this ? '<span class="badge bg-primary">Votre zone d\'édition</span>' : '' ?>
                            </div>
                            
                            <?php if ($can_edit_this): ?>
                                <textarea class="form-control mb-2 text-segment-live" data-id="<?= $seg['id'] ?>" rows="4"><?= htmlspecialchars($seg['content']) ?></textarea>
                                <button class="btn btn-sm btn-primary save-segment-btn" data-id="<?= $seg['id'] ?>">Enregistrer</button>
                            <?php else: ?>
                                <div style="white-space: pre-wrap;" class="text-secondary text-view-live" data-id="<?= $seg['id'] ?>"><?= htmlspecialchars($seg['content']) ?></div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const projectId = <?= $project_id ? $project_id : 0 ?>;

    // 1. SAUVEGARDE AJAX IMMÉDIATE
    document.querySelectorAll('.save-segment-btn').forEach(button => {
        button.addEventListener('click', function () {
            const segmentId = this.getAttribute('data-id');
            const textValue = document.querySelector(`textarea[data-id="${segmentId}"]`).value;
            button.disabled = true;

            fetch('update_segment_processor.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `segment_id=${segmentId}&content_payload=${encodeURIComponent(textValue)}`
            })
            .then(res => res.json())
            .then(data => {
                button.disabled = false;
                const notify = document.getElementById('ajaxGlobalResponse');
                if (data.status === 'success') {
                    notify.innerHTML = `<div class="alert alert-success py-1 text-center">Modifications enregistrées en base.</div>`;
                }
                setTimeout(() => notify.innerHTML = '', 2000);
            });
        });
    });

    // 2. POLLING LIVE (Mise à jour dynamique toutes les 3s du projet actif)
    if (projectId > 0) {
        setInterval(function() {
            fetch(`fetch_project_live.php?project_id=${projectId}`)
            .then(res => res.json())
            .then(segments => {
                segments.forEach(seg => {
                    const viewZone = document.querySelector(`.text-view-live[data-id="${seg.id}"]`);
                    if (viewZone) viewZone.innerText = seg.content;

                    const editZone = document.querySelector(`textarea[data-id="${seg.id}"]`);
                    if (editZone && document.activeElement !== editZone) {
                        editZone.value = seg.content;
                    }
                });
            });
        }, 3000);
    }
});
</script>
</body>
</html>