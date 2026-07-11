<?php
try {
    $pdo = new PDO("mysql:host=localhost;dbname=coreauth_cms;charset=utf8mb4", "root", "");
    $pdo->exec("DELETE FROM accounts WHERE email = 'root@cms.local'");
    
    // Hachage parfait à 100% stable
    $secure_hash = password_hash('rootpass', PASSWORD_DEFAULT);
    
    $stmt = $pdo->prepare('INSERT INTO accounts (email, secret_hash, group_id) VALUES (?, ?, ?)');
    $stmt->execute(['root@cms.local', $secure_hash, 1]); // Group 1 = Administrator
    
    echo "<h3>✅ Administrateur injecté !</h3>";
    echo "Email : <b>root@cms.local</b><br>Mot de passe : <b>rootpass</b><br><br>";
    echo "<a href='dashboard.php'>Aller sur la plateforme</a>";
} catch (\Exception $e) { echo "Erreur : " . $e->getMessage(); }