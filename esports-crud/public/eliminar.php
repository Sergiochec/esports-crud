<?php
session_start();
require_once '../config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $_SESSION['alerta'] = ['tipo' => 'danger', 'msg_es' => 'Error de validación CSRF.', 'msg_en' => 'CSRF validation error.'];
        header('Location: index.php');
        exit;
    }

    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
    if ($id) {
        $stmt = $pdo->prepare("DELETE FROM torneos WHERE id = ?");
        $stmt->execute([$id]);
        $_SESSION['alerta'] = ['tipo' => 'success', 'msg_es' => 'Torneo y sus partidas asociadas eliminados.', 'msg_en' => 'Tournament and its associated matches deleted.'];
    }
}
header('Location: index.php');
exit;