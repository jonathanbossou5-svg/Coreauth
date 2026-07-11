<?php
session_start();
$host = 'localhost'; $db = 'coreauth_cms'; $user = 'root'; $pass = '';
try {
     $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass, [
         PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
         PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
     ]);
} catch (\PDOException $e) { die("Liaison BDD échouée : " . $e->getMessage()); }

// TRAITEMENT DU FORMULAIRE DE CONNEXION
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_login'])) {
    $email = trim($_POST['login_email']);
    $password = trim($_POST['login_pass']);

    $stmt = $pdo->prepare('SELECT a.*, g.title as group_title, g.allow_view, g.allow_edit FROM accounts a LEFT JOIN user_groups g ON a.group_id = g.id WHERE a.email = ?');
    $stmt->execute([$email]);
    $account = $stmt->fetch();

    if ($account && password_verify($password, $account['secret_hash'])) {
        $_SESSION['user_id'] = $account['id'];
        $_SESSION['user_email'] = $account['email'];
        $_SESSION['group_title'] = $account['group_title'];
        $_SESSION['allow_view'] = (bool)$account['allow_view'];
        $_SESSION['allow_edit'] = (bool)$account['allow_edit'];
        
        header("Location: editor.php"); 
        exit;
    } else { 
        $feedback = "Identifiants ou privilèges incorrects."; 
    }
}

// GESTION DU PROJET ACTIF
$project_id = isset($_GET['project_id']) ? intval($_GET['project_id']) : (isset($_SESSION['active_project_id']) ? $_SESSION['active_project_id'] : null);

// Récupération de la liste des projets pour le sélecteur
$projects = $pdo->query("SELECT id, name, architecture_type FROM projects ORDER BY name ASC")->fetchAll();

// Si aucun projet n'est sélectionné mais qu'il y en a en BDD, on prend le premier
if (!$project_id && !empty($projects)) {
    $project_id = $projects[0]['id'];
}
if ($project_id) {
    $_SESSION['active_project_id'] = $project_id;
}

// Extraction du texte selon le type de projet choisi
$article = null;
$current_project = null;
$can_edit_here = false;

if (isset($_SESSION['user_id']) && $project_id) {
    // Infos du projet actuel
    $stmtP = $pdo->prepare("SELECT * FROM projects WHERE id = ?");
    $stmtP->execute([$project_id]);
    $current_project = $stmtP->fetch();

    if ($current_project) {
        if ($current_project['architecture_type'] === 'segmented') {
            // Mode Sectionné : On cherche la partie assignée à CE user dans CE projet
            $stmtS = $pdo->prepare('SELECT id, title as headline, content as body_text FROM text_segments WHERE project_id = ? AND assigned_account_id = ? LIMIT 1');
            $stmtS->execute([$project_id, $_SESSION['user_id']]);
            $article = $stmtS->fetch();
            if ($article) { $can_edit_here = true; }
        } else {
            // Mode Gestion de Droits : On prend le document principal (segment_number = 1)
            $stmtS = $pdo->prepare('SELECT id, title as headline, content as body_text FROM text_segments WHERE project_id = ? AND segment_number = 1 LIMIT 1');
            $stmtS->execute([$project_id]);
            $article = $stmtS->fetch();
            $can_edit_here = !empty($_SESSION['allow_edit']);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8"><title>Studio d'Édition Réseau</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<?php if (isset($_SESSION['user_id'])) include 'layout_nav.php'; ?>
<div class="container mt-4 pb-5">
    
    <?php if (!isset($_SESSION['user_id'])): ?>
        <div class="row justify-content-center mt-5"><div class="col-md-4"><div class="card p-4 shadow-sm border-0">
            <form method="POST" action="">
                <h4 class="fw-bold mb-3 text-center">Connexion Recommandée</h4>
                <?php if(isset($feedback)): ?><div class="alert alert-danger py-2 small text-center"><?=$feedback?></div><?php endif; ?>
                <div class="mb-3"><label class="small fw-bold">Adresse Email</label><input type="email" name="login_email" class="form-control" required></div>
                <div class="mb-3"><label class="small fw-bold">Mot de Passe</label><input type="password" name="login_pass" class="form-control" required></div>
                <button type="submit" name="submit_login" class="btn btn-dark w-100">Ouvrir la session</button>
            </form>
        </div></div></div>
    <?php else: ?>
        
        <div class="card p-3 shadow-sm border-0 mb-3 bg-dark text-white">
            <form method="GET" action="" class="row align-items-center g-2">
                <div class="col-md-4"><h5 class="mb-0 fw-bold">🎙️ Espace d'Édition Actif</h5></div>
                <div class="col-md-6">
                    <select name="project_id" class="form-select form-select-sm" onchange="this.form.submit()">
                        <?php foreach ($projects as $p): ?>
                            <option value="<?= $p['id'] ?>" <?= ($project_id == $p['id']) ? 'selected' : '' ?>>
                                Target : <?= htmlspecialchars($p['name']) ?> (<?= $p['architecture_type'] === 'segmented' ? 'Sectionné' : 'Par Rôles' ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 text-end">
                    <span class="badge bg-secondary"><?= htmlspecialchars($_SESSION['group_title']) ?></span>
                </div>
            </form>
        </div>

        <div class="card p-4 shadow-sm border-0">
            <div id="ajaxResponse"></div>
            
            <?php if (!$article): ?>
                <div class="p-4 text-center text-muted">
                    <h5>Aucun contenu disponible</h5>
                    <p class="small mb-0">
                        <?= ($current_project && $current_project['architecture_type'] === 'segmented') 
                            ? "Vous n'avez aucune section assignée sur ce projet pour le moment." 
                            : "Ce projet n'a pas encore été initialisé avec un document principal." ?>
                    </p>
                </div>
            <?php else: ?>
                <h3 class="fw-bold mb-1 text-primary"><?= htmlspecialchars($article['headline']) ?></h3>
                <p class="text-muted small mb-3">
                    Statut sur ce projet : <?= $can_edit_here ? '✍️ Accès en écriture autorisé' : '👁️ Mode Lecture Seule' ?>
                </p>
                
                <?php if ($can_edit_here): ?>
                    <input type="hidden" id="targetSegmentId" value="<?= $article['id'] ?>">
                    <textarea id="articleEditor" class="form-control mb-3" rows="12"><?= htmlspecialchars($article['body_text']) ?></textarea>
                    <button id="commitBtn" class="btn btn-success px-4">💾 Enregistrer sur le Projet</button>
                <?php else: ?>
                    <div class="p-3 bg-light border rounded text-secondary shadow-inner" style="white-space: pre-wrap;"><?= htmlspecialchars($article['body_text']) ?></div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const commitBtn = document.getElementById('commitBtn');
    if (commitBtn) {
        commitBtn.addEventListener('click', function () {
            const rawContent = document.getElementById('articleEditor').value;
            const segmentId = document.getElementById('targetSegmentId').value;
            
            commitBtn.disabled = true;
            commitBtn.innerText = "Traitement réseau...";

            // Redirection vers le processeur universel par segment
            fetch('update_segment_processor.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `segment_id=${segmentId}&content_payload=${encodeURIComponent(rawContent)}`
            })
            .then(res => res.json())
            .then(data => {
                commitBtn.disabled = false;
                commitBtn.innerText = "💾 Enregistrer sur le Projet";
                const notify = document.getElementById('ajaxResponse');
                if (data.status === 'success') {
                    notify.innerHTML = `<div class="alert alert-success py-2 text-center">Modifications enregistrées avec succès sur ce projet.</div>`;
                } else {
                    notify.innerHTML = `<div class="alert alert-danger py-2 text-center">Échec : ${data.message}</div>`;
                }
                setTimeout(() => notify.innerHTML = '', 3000);
            });
        });
    }
});
</script>
</body>
</html>