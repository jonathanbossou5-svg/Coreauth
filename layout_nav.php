<?php
$current_group = $_SESSION['group_title'] ?? '';
$can_view = $_SESSION['allow_view'] ?? false;
$can_edit = $_SESSION['allow_edit'] ?? false;

// Filtrage logique des accès au menu
$menu_query = "SELECT * FROM navigation_links WHERE min_role = 'guest'";
if ($current_group === 'Administrator') {
    $menu_query .= " OR min_role IN ('user', 'admin')";
} elseif ($can_view || $can_edit) {
    $menu_query .= " OR min_role = 'user'";
}
$nav_links = $pdo->query($menu_query)->fetchAll();
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4 shadow-sm">
    <div class="container-fluid">
        <a class="navbar-brand fw-bold" href="dashboard.php">🔒 CoreAuth-CMS</a>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto">
                <?php foreach ($nav_links as $link): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= htmlspecialchars($link['target_file']) ?>">
                            <?= htmlspecialchars($link['caption']) ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
            <span class="navbar-text text-light me-3">
                👤 <?= isset($_SESSION['user_email']) ? htmlspecialchars($_SESSION['user_email'])." [".htmlspecialchars($current_group)."]" : "Anonyme" ?>
            </span>
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="terminate.php" class="btn btn-sm btn-danger">Quitter</a>
            <?php endif; ?>
        </div>
    </div>
</nav>