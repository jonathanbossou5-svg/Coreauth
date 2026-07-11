<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: editor.php"); exit; }

$pdo = new PDO("mysql:host=localhost;dbname=coreauth_cms;charset=utf8mb4", "root", "");
$msg = '';
$is_admin = (isset($_SESSION['group_title']) && $_SESSION['group_title'] === 'Administrator');

// ACTION 1 : CRÉATION D'UN NOUVEAU PROJET
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_project']) && $is_admin) {
    $p_name = trim($_POST['project_name']);
    $p_desc = trim($_POST['project_desc']);
    $p_type = $_POST['architecture_type'];

    if (!empty($p_name)) {
        try {
            $stmt = $pdo->prepare('INSERT INTO projects (name, description, architecture_type) VALUES (?, ?, ?)');
            $stmt->execute([$p_name, $p_desc, $p_type]);
            $new_id = $pdo->lastInsertId();
            
            if ($p_type === 'granular') {
                $stmt_init = $pdo->prepare('INSERT INTO text_segments (project_id, segment_number, title, content) VALUES (?, 1, "Document Principal", "Contenu protégé par rôle...")');
                $stmt_init->execute([$new_id]);
            }
            $msg = "<div class='alert alert-success text-center py-2'>Projet initialisé !</div>";
        } catch (\Exception $e) { $msg = "<div class='alert alert-danger text-center py-2'>Erreur de création.</div>"; }
    }
}

// ACTION 2 : AFFECTER UN UTILISATEUR À UN PROJET GLOBAL
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_member']) && $is_admin) {
    $proj_id = intval($_POST['target_project_id']);
    $user_id = intval($_POST['member_account_id']);

    try {
        $stmt = $pdo->prepare('INSERT INTO project_members (project_id, account_id) VALUES (?, ?)');
        $stmt->execute([$proj_id, $user_id]);
        $msg = "<div class='alert alert-success text-center py-2'>Utilisateur rattaché au projet avec succès !</div>";
    } catch (\Exception $e) {
        $msg = "<div class='alert alert-warning text-center py-2'>Cet utilisateur a déjà accès à ce projet.</div>";
    }
}

// Extraction des données pour l'affichage
$projects = $pdo->query("SELECT p.*, COUNT(s.id) as total_sections FROM projects p LEFT JOIN text_segments s ON p.id = s.project_id GROUP BY p.id ORDER BY p.created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
$accounts = $pdo->query("SELECT id, email FROM accounts WHERE group_id != 1")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8"><title>Portefeuille de Projets</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<?php include 'layout_nav.php'; ?>
<div class="container mt-4 pb-5">
    <?= $msg ?>

    <?php if ($is_admin): ?>
        <div class="row mb-4">
            <div class="col-md-7">
                <div class="card shadow-sm border-0 h-100"><div class="card-header bg-success text-white"><h6 class="mb-0">➕ Lancer un Projet</h6></div><div class="card-body">
                    <form method="POST" class="row g-2">
                        <div class="col-6"><input type="text" name="project_name" class="form-control form-control-sm" placeholder="Nom du projet" required></div>
                        <div class="col-6"><select name="architecture_type" class="form-select form-select-sm" required><option value="segmented">🧩 Texte Sectionné</option><option value="granular">🔒 Gestion de Droits</option></select></div>
                        <div class="col-12"><input type="text" name="project_desc" class="form-control form-control-sm" placeholder="Description/Objectif..."></div>
                        <div class="col-12"><button type="submit" name="create_project" class="btn btn-success btn-sm w-100">Créer</button></div>
                    </form>
                </div></div>
            </div>
            
            <div class="col-md-5">
                <div class="card shadow-sm border-0 h-100"><div class="card-header bg-primary text-white"><h6 class="mb-0">👥 Assigner un Utilisateur à un Projet</h6></div><div class="card-body">
                    <form method="POST" class="row g-2">
                        <div class="col-12"><select name="target_project_id" class="form-select form-select-sm" required><option value="">-- Choisir le Projet --</option>
                            <?php foreach($projects as $p): ?><option value="<?=$p['id']?>"><?=htmlspecialchars($p['name'])?> (<?=$p['architecture_type'] === 'segmented' ? 'Sectionné' : 'Droits'?>)</option><?php endforeach; ?>
                        </select></div>
                        <div class="col-12"><select name="member_account_id" class="form-select form-select-sm" required><option value="">-- Choisir l'Utilisateur --</option>
                            <?php foreach($accounts as $a): ?><option value="<?=$a['id']?>"><?=htmlspecialchars($a['email'])?></option><?php endforeach; ?>
                        </select></div>
                        <div class="col-12"><button type="submit" name="add_member" class="btn btn-primary btn-sm w-100">Donner l'Accès</button></div>
                    </form>
                </div></div>
            </div>
        </div>
    <?php endif; ?>

    <div class="card shadow-sm border-0"><div class="card-header bg-dark text-white"><h5 class="mb-0">🗂️ Portefeuille des Projets Actifs</h5></div><div class="card-body">
        <div class="row g-3">
            <?php foreach ($projects as $proj): ?>
                <?php 
                // Récupérer la liste des emails des membres pour ce projet précis
                $stmtM = $pdo->prepare("SELECT a.email FROM project_members pm JOIN accounts a ON pm.account_id = a.id WHERE pm.project_id = ?");
                $stmtM->execute([$proj['id']]);
                $members = $stmtM->fetchAll(PDO::FETCH_COLUMN);
                ?>
                <div class="col-md-6">
                    <div class="card border h-100 p-3 bg-white shadow-sm d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <h5 class="fw-bold text-primary mb-0"><?= htmlspecialchars($proj['name']) ?></h5>
                                <span class="badge <?= $proj['architecture_type'] === 'segmented' ? 'bg-info' : 'bg-warning' ?> text-dark">
                                    <?= $proj['architecture_type'] === 'segmented' ? '🧩 Sectionné' : '🔒 Gestion de Droits' ?>
                                </span>
                            </div>
                            <p class="text-secondary small"><?= htmlspecialchars($proj['description']) ?></p>
                            
                            <div class="mt-2">
                                <small class="fw-bold text-muted">Accès accordés à :</small>
                                <div class="d-flex flex-wrap gap-1 mt-1">
                                    <?php if(empty($members)): ?><span class="badge bg-light text-dark border">Aucun utilisateur (Libre)</span><?php endif; ?>
                                    <?php foreach($members as $m): ?><span class="badge bg-light text-secondary border"><?=htmlspecialchars($m)?></span><?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                        <div class="mt-3 border-top pt-2 d-flex justify-content-between align-items-center">
                            <small class="text-muted">Créé le : <?= date('d/m/Y', strtotime($proj['created_at'])) ?></small>
                            <a href="view_sections.php?project_id=<?= $proj['id'] ?>" class="btn btn-sm btn-outline-dark">Ouvrir &rarr;</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div></div>
</div>
</body>
</html>