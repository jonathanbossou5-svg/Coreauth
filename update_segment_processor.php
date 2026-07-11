<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Non authentifié.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['segment_id']) && isset($_POST['content_payload'])) {
    $segment_id = intval($_POST['segment_id']);
    $content = $_POST['content_payload'];
    $user_id = $_SESSION['user_id'];

    try {
        $pdo = new PDO("mysql:host=localhost;dbname=coreauth_cms;charset=utf8mb4", "root", "");
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // Récupérer le segment et vérifier le type de projet associé
        $check_stmt = $pdo->prepare('SELECT s.*, p.architecture_type FROM text_segments s JOIN projects p ON s.project_id = p.id WHERE s.id = ?');
        $check_stmt->execute([$segment_id]);
        $segment = $check_stmt->fetch(PDO::FETCH_ASSOC);

        if (!$segment) {
            echo json_encode(['status' => 'error', 'message' => 'Segment introuvable.']);
            exit;
        }

        // VALIDATION DES ACCÈS SELON L'ARCHITECTURE
        $authorized = false;
        if ($segment['architecture_type'] === 'granular' && !empty($_SESSION['allow_edit'])) {
            $authorized = true; // Mode global par droit
        } elseif ($segment['architecture_type'] === 'segmented' && $segment['assigned_account_id'] == $user_id) {
            $authorized = true; // Mode utilisateur assigné unique
        }

        if ($authorized) {
            $update_stmt = $pdo->prepare('UPDATE text_segments SET content = ? WHERE id = ?');
            $update_stmt->execute([$content, $segment_id]);
            echo json_encode(['status' => 'success']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Vos droits d\'accès ne vous permettent pas d\'éditer cette zone.']);
        }
    } catch (\Exception $e) {
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
    exit;
}