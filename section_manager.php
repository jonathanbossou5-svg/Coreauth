<?php
session_start();
if (!isset($_SESSION['group_title']) || $_SESSION['group_title'] !== 'Administrator') { 
    die("Accès réservé à l'administrateur."); 
}

$pdo = new PDO("mysql:host=localhost;dbname=coreauth_cms;charset=utf8mb4", "root", "");
$msg = '';

// ACTION 1 : AJOUTER UNE NOUVELLE SECTION DANS UN PROJET PRÉCIS
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_section'])) {
    $title = trim($_POST['new_title']);
    $project_id = intval($_POST['project_id']);
    
    if (!empty($title) && $project_id > 0) {
        // On calcule le numéro de la prochaine section POUR CE PROJET PRÉCIS
        $count_stmt = $pdo->prepare("SELECT MAX(segment_number) as max_num FROM text_segments WHERE project_id = ?");
        $count_stmt->execute([$project_id]);
        $row = $count_stmt->fetch(PDO::FETCH_ASSOC);
        $next_number = ($row['max_num'] ?? 0) + 1;

        $stmt = $pdo->prepare('INSERT INTO text_segments (project_id, segment_number, title, content) VALUES (?, ?, ?, ?)');
        $stmt->execute([$project_id, $next_number, $title, "Contenu initial de la partie $next_number..."]);
        $msg = "<div class='alert alert-success text-center py-2'>Section #$next_number ajoutée au projet avec succès !</div>";
    }
}

// ACTION 2 : LIER / METTRE À JOUR UNE SECTION (PROJET, TITRE ET ASSIGNATION UNIQUE)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_assignment'])) {
    $segment_id = intval($_POST['segment_id']);
    $account_id = !empty($_POST['account_id']) ? intval($_POST['account_id']) : null;
    $title = trim($_POST['title']);
    $project_id = intval($_POST['project_id']);

    try {
        $stmt = $pdo->prepare('UPDATE text_segments SET title = ?, assigned_account_id = ?, project_id = ? WHERE id = ?');
        $stmt->execute([$title, $account_id, $project_id, $segment_id]);
        $msg = "<div class='alert alert-success text-center py-2'>Mise à jour de la section réussie !</div>";
    } catch (\Exception $e) {
        $msg = "<div class='alert alert-danger text-center py-2'>Erreur : Cet opérateur possède déjà une section assignée sur un projet.</div>";
    }
}

// ACTION 3 : SUPPRIMER UNE SECTION
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    $stmt = $pdo->prepare('DELETE FROM text_segments WHERE id = ?');
    $stmt->execute([$delete_id]);
    header("Location: section_manager.php");
    exit;
}

// RECUPÉRATION DES DONNÉES COMPLÈTES
$projects = $pdo->query("SELECT id, name, architecture_type FROM projects ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
$accounts = $pdo->query("SELECT id, email FROM accounts WHERE group_id != 1")->fetchAll(PDO::FETCH_ASSOC);

// Liste de toutes les sections avec le nom de leur projet associé
$querySegments = "SELECT s.*, p.name as project_name, p.architecture_type, a.email 
                  FROM text_segments s 
                  LEFT JOIN projects p ON s.project_id = p.id 
                  LEFT JOIN accounts a ON s.assigned_account_id = a.id 
                  ORDER BY p.name ASC, s.segment_number ASC";
$segments = $pdo->query($querySegments)->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8"><title>Attribution des Sections</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<?php include 'layout_nav.php'; ?>
<div class="container mt-4 pb-5">
    
    <?= $msg ?>

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-success text-white">
            <h5 class="mb-0">🧩 Créer et Assigner une Section à un Projet</h5>
        </div>
        <div class="card-body">
            <form method="POST" class="row g-3 align-items-end">
                <div class="col-md-5">
                    <label class="small fw-bold mb-1">Nom de la section / partie</label>
                    <input type="text" name="new_title" class="form-control" placeholder="Ex: Chapitre 1 : Introduction générale" required>
                </div>
                <div class="col-md-4">
                    <label class="small fw-bold mb-1">Rattacher au Projet</label>
                    <select name="project_id" class="form-select" required>
                        <option value="">-- Choisir un projet cible --</option>
                        <?php foreach ($projects as $proj): ?>
                            <option value="<?= $proj['id'] ?>">
                                <?= htmlspecialchars($proj['name']) ?> (<?= $proj['architecture_type'] === 'segmented' ? 'Sectionné' : 'Droits' ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <button type="submit" name="create_section" class="btn btn-success w-100">Créer et Lier</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-header bg-dark text-white">
            <h5 class="mb-0">📋 Cartographie des Sections en Base</h5>
        </div>
        <div class="card-body">
            <?php if (empty($segments)): ?>
                <div class="alert alert-warning text-center mb-0">Aucune section n'est configurée actuellement.</div>
            <?php else: ?>
                <div class="row g-3">
                    <?php foreach ($segments as $seg): ?>
                        <div class="col-md-4">
                            <div class="card border h-100 p-3 bg-white position-relative shadow-sm">
                                
                                <a href="?delete_id=<?= $seg['id'] ?>" class="btn btn-sm btn-outline-danger position-absolute end-0 top-0 m-2 py-0 px-2" onclick="return confirm('Supprimer définitivement cette section ?')">&times;</a>
                                
                                <form method="POST">
                                    <input type="hidden" name="segment_id" value="<?= $seg['id'] ?>">
                                    
                                    <div class="mb-2">
                                        <span class="badge bg-secondary">Bloc #<?= $seg['segment_number'] ?></span>
                                        <span class="badge bg-light text-dark border"><?= htmlspecialchars($seg['project_name'] ?? 'Orphelin') ?></span>
                                    </div>

                                    <div class="mb-2">
                                        <label class="small fw-bold">Nom du Segment</label>
                                        <input type="text" name="title" class="form-control form-control-sm" value="<?= htmlspecialchars($seg['title']) ?>" required>
                                    </div>

                                    <div class="mb-2">
                                        <label class="small fw-bold">Changer de Projet</label>
                                        <select name="project_id" class="form-select form-select-sm" required>
                                            <?php foreach ($projects as $proj): ?>
                                                <option value="<?= $proj['id'] ?>" <?= ($seg['project_id'] == $proj['id']) ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars($proj['name']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="small fw-bold">Opérateur Assigné</label>
                                        <?php if ($seg['architecture_type'] === 'granular'): ?>
                                            <select class="form-select form-select-sm" disabled>
                                                <option>Inutile (Projet avec gestion de Droits)</option>
                                            </select>
                                            <input type="hidden" name="account_id" value="">
                                        <?php else: ?>
                                            <select name="account_id" class="form-select form-select-sm">
                                                <option value="">-- Aucun (Libre) --</option>
                                                <?php foreach ($accounts as $acc): ?>
                                                    <option value="<?= $acc['id'] ?>" <?= ($seg['assigned_account_id'] == $acc['id']) ? 'selected' : '' ?>>
                                                        <?= htmlspecialchars($acc['email']) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        <?php endif; ?>
                                    </div>

                                    <button type="submit" name="update_assignment" class="btn btn-primary btn-sm w-100">Enregistrer les liaisons</button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

</div>
</body>
</html>