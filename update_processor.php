<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Non authentifié.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['text_payload'])) {
    $new_content = $_POST['text_payload'];

    try {
        $pdo = new PDO("mysql:host=localhost;dbname=coreauth_cms;charset=utf8mb4", "root", "");
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        // OPTION A : Si vous voulez que le studio d'édition modifie la Partie 1 du projet principal :
        $stmt = $pdo->prepare('UPDATE text_segments SET content = ? WHERE segment_number = 1 AND project_id = 1');
        $stmt->execute([$new_content]);

        // OPTION B (Sécurité) : On met aussi à jour l'ancien article principal au cas où
        $stmt2 = $pdo->prepare('UPDATE master_articles SET body_text = ? WHERE id = 1');
        $stmt2->execute([$new_content]);

        echo json_encode(['status' => 'success']);
    } catch (\Exception $e) {
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
    exit;
}