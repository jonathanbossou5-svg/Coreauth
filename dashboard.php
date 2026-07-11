<?php
session_start();
$pdo = new PDO("mysql:host=localhost;dbname=coreauth_cms;charset=utf8mb4", "root", "");
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8"><title>Dashboard - CoreAuth</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<?php if (isset($_SESSION['user_id'])) include 'layout_nav.php'; ?>
<div class="container mt-5">
    <div class="p-5 bg-white border rounded-5 shadow-sm text-center">
        <h1 class="display-5 fw-bold text-dark">Système de Droits Globaux</h1>
        <p class="lead text-muted">Contrôle d'accès unifié et isolation du traitement de contenu.</p>
        <hr class="my-4">
        <?php if (isset($_SESSION['user_id'])): ?>
            <p class="text-success fw-bold">Session active. Vos variables de droits sont chargées.</p>
            <a href="editor.php" class="btn btn-dark btn-lg px-4">Ouvrir le Studio d'Édition</a>
        <?php else: ?>
            <p class="text-danger">Vous naviguez actuellement en tant qu'invité anonyme.</p>
            <a href="editor.php" class="btn btn-primary btn-lg px-5">S'authentifier</a>
        <?php endif; ?>
    </div>
</div>
</body>
</html>