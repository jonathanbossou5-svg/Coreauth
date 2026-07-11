<?php
session_start();

// Protection de la page : Seul l'administrateur peut entrer
if (!isset($_SESSION['group_title']) || $_SESSION['group_title'] !== 'Administrator') { 
    die("Zone réservée aux administrateurs réseau."); 
}

$host = 'localhost'; $db = 'coreauth_cms'; $user = 'root'; $pass = '';
try {
     $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass, [
         PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
         PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
     ]);
} catch (\PDOException $e) { die("Liaison BDD échouée : " . $e->getMessage()); }

$status_msg = '';

// 1. Révocation d'un compte utilisateur
if (isset($_GET['revoke_id'])) {
    if (intval($_GET['revoke_id']) != $_SESSION['user_id']) {
        $stmt = $pdo->prepare('DELETE FROM accounts WHERE id = ?');
        $stmt->execute([$_GET['revoke_id']]);
        $status_msg = "<div class='alert alert-success py-2 text-center'>Le compte a été révoqué avec succès.</div>";
    }
}

// 2. Ajout d'un nouveau rôle (user_groups)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_group'])) {
    $stmt = $pdo->prepare('INSERT INTO user_groups (title, allow_view, allow_edit) VALUES (?, ?, ?)');
    $stmt->execute([
        trim($_POST['g_title']), 
        isset($_POST['g_view']) ? 1 : 0, 
        isset($_POST['g_edit']) ? 1 : 0
    ]);
    $status_msg = "<div class='alert alert-success py-2 text-center'>Nouveau groupe de rôles configuré !</div>";
}

// 3. Création d'un compte utilisateur
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_account'])) {
    $hashed_secret = password_hash(trim($_POST['acc_pass']), PASSWORD_DEFAULT);
    $stmt = $pdo->prepare('INSERT INTO accounts (email, secret_hash, group_id) VALUES (?, ?, ?)');
    $stmt->execute([
        trim($_POST['acc_email']), 
        $hashed_secret, 
        $_POST['acc_group_id']
    ]);
    $status_msg = "<div class='alert alert-success py-2 text-center'>Nouveau compte déployé avec succès.</div>";
}

// RECUPERATIONS DES DONNEES (Requêtes corrigées avec user_groups)
$groups = $pdo->query("SELECT * FROM user_groups")->fetchAll();
$accounts = $pdo->query("SELECT a.id, a.email, g.title as group_title FROM accounts a LEFT JOIN user_groups g ON a.group_id = g.id")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8"><title>Centre de Contrôle</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<?php include 'layout_nav.php'; ?>
<div class="container pb-5">
    <?= $status_msg ?>
    <div class="row">
        
        <div class="col-md-6 mb-4">
            <div class="card shadow-sm border-0"><div class="card-header bg-dark text-white"><h5>Matrice des Groupes</h5></div><div class="card-body">
                <form method="POST" class="mb-4">
                    <div class="mb-2"><label class="small fw-bold">Nom du groupe</label><input type="text" name="g_title" class="form-control form-control-sm" required placeholder="Ex: Auditeur"></div>
                    <div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="g_view" checked><label class="form-check-label small">Permission : Lecture</label></div>
                    <div class="form-check form-switch mb-2"><input class="form-check-input" type="checkbox" name="g_edit"><label class="form-check-label small">Permission : Écriture</label></div>
                    <button type="submit" name="add_group" class="btn btn-dark btn-sm w-100">Enregistrer le Groupe</button>
                </form>
                <table class="table table-sm border align-middle text-center">
                    <thead class="table-light"><tr><th>Groupe</th><th>Lecture</th><th>Écriture</th></tr></thead>
                    <tbody>
                        <?php foreach ($groups as $g): ?>
                            <tr>
                                <td class="text-start"><strong><?= htmlspecialchars($g['title']) ?></strong></td>
                                <td><?= $g['allow_view'] ? '✅' : '❌' ?></td>
                                <td><?= $g['allow_edit'] ? '✅' : '❌' ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div></div>
        </div>

        <div class="col-md-6 mb-4">
            <div class="card shadow-sm border-0"><div class="card-header bg-secondary text-white"><h5>Déploiement de Comptes</h5></div><div class="card-body">
                <form method="POST" class="mb-4">
                    <div class="mb-2"><label class="small fw-bold">Email</label><input type="email" name="acc_email" class="form-control form-control-sm" required autocomplete="off"></div>
                    <div class="mb-2"><label class="small fw-bold">Mot de passe</label><input type="password" name="acc_pass" class="form-control form-control-sm" required></div>
                    <div class="mb-3"><label class="small fw-bold">Groupe d'appartenance</label>
                        <select name="acc_group_id" class="form-select form-select-sm" required><option value="">-- Assigner --</option>
                            <?php foreach ($groups as $g): ?><option value="<?=$g['id']?>"><?=htmlspecialchars($g['title'])?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" name="add_account" class="btn btn-secondary btn-sm w-100">Créer l'Utilisateur</button>
                </form>
                <table class="table table-sm border align-middle">
                    <thead class="table-light"><tr><th>Compte</th><th>Privilège</th><th class="text-end">Action</th></tr></thead>
                    <tbody>
                        <?php foreach ($accounts as $acc): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($acc['email']) ?></strong></td>
                                <td><span class="badge bg-secondary"><?= htmlspecialchars($acc['group_title'] ?? 'Aucun') ?></span></td>
                                <td class="text-end">
                                    <?php if($acc['id'] != $_SESSION['user_id']): ?>
                                        <a href="?revoke_id=<?=$acc['id']?>" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="return confirm('Révoquer ce compte définitivement ?')">&times;</a>
                                    <?php else: ?>
                                        <small class="text-muted">(Vous)</small>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div></div>
        </div>

    </div>
</div>
</body>
</html>