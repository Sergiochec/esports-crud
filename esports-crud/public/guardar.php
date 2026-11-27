<?php
session_start();
require_once '../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

// Verificación CSRF
if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    $_SESSION['alerta'] = ['tipo' => 'danger', 'msg_es' => 'Token de seguridad inválido (CSRF).', 'msg_en' => 'Invalid security token (CSRF).'];
    header('Location: index.php');
    exit;
}

// Recolección y sanitización básica
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$nombre = trim($_POST['nombre'] ?? '');
$videojuego = trim($_POST['videojuego'] ?? '');
$organizador = trim($_POST['organizador'] ?? '');
$region = trim($_POST['region'] ?? '');
$premio_usd = filter_input(INPUT_POST, 'premio_usd', FILTER_VALIDATE_FLOAT);
$cupo_equipos = filter_input(INPUT_POST, 'cupo_equipos', FILTER_VALIDATE_INT);
$formato = trim($_POST['formato'] ?? '');
$fecha_inicio = $_POST['fecha_inicio'] ?? '';
$estado = $_POST['estado'] ?? '';
$sede = trim($_POST['sede'] ?? '');

// Validación del lado del servidor
$estados_validos = ['Programado', 'En Curso', 'Finalizado'];
if (empty($nombre) || empty($videojuego) || empty($organizador) || empty($region) || 
    $premio_usd === false || $premio_usd < 0 || $cupo_equipos === false || $cupo_equipos < 2 || 
    empty($formato) || empty($fecha_inicio) || !in_array($estado, $estados_validos) || empty($sede)) {
    
    $_SESSION['alerta'] = ['tipo' => 'warning', 'msg_es' => 'Por favor completa todos los campos correctamente.', 'msg_en' => 'Please fill in all fields correctly.'];
    header('Location: index.php');
    exit;
}

try {
    if ($id) {
        $sql = "UPDATE torneos SET nombre=?, videojuego=?, organizador=?, region=?, premio_usd=?, cupo_equipos=?, formato=?, fecha_inicio=?, estado=?, sede=? WHERE id=?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$nombre, $videojuego, $organizador, $region, $premio_usd, $cupo_equipos, $formato, $fecha_inicio, $estado, $sede, $id]);
        $_SESSION['alerta'] = ['tipo' => 'success', 'msg_es' => 'Torneo actualizado exitosamente.', 'msg_en' => 'Tournament updated successfully.'];
    } else {
        $sql = "INSERT INTO torneos (nombre, videojuego, organizador, region, premio_usd, cupo_equipos, formato, fecha_inicio, estado, sede) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$nombre, $videojuego, $organizador, $region, $premio_usd, $cupo_equipos, $formato, $fecha_inicio, $estado, $sede]);
        $_SESSION['alerta'] = ['tipo' => 'success', 'msg_es' => 'Torneo creado exitosamente.', 'msg_en' => 'Tournament created successfully.'];
    }
} catch (PDOException $e) {
    $_SESSION['alerta'] = ['tipo' => 'danger', 'msg_es' => 'Error en base de datos.', 'msg_en' => 'Database error.'];
}

header('Location: index.php');
exit;