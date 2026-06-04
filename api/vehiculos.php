<?php
// api/vehiculos.php — CRUD de vehículos

session_start();
header('Content-Type: application/json');
require_once '../config/db.php';

// Verificar sesión
if (!isset($_SESSION['usuario_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'No autorizado']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';
$conn   = conectar();

// ─── LISTAR / BUSCAR ─────────────────────────────
if ($method === 'GET' && $action === 'listar') {
    $buscar = '%' . ($_GET['q'] ?? '') . '%';
    $stmt = $conn->prepare(
        "SELECT * FROM vehiculos WHERE disponible = 1
         AND (marca LIKE ? OR modelo LIKE ? OR placa LIKE ?)
         ORDER BY marca"
    );
    $stmt->bind_param('sss', $buscar, $buscar, $buscar);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    echo json_encode($rows);
}

// ─── AGREGAR (solo admin) ────────────────────────
elseif ($method === 'POST' && $action === 'agregar') {
    if ($_SESSION['rol'] !== 'admin') {
        echo json_encode(['ok' => false, 'msg' => 'Sin permisos']);
        exit;
    }
    $placa     = strtoupper(trim($_POST['placa'] ?? ''));
    $marca     = trim($_POST['marca'] ?? '');
    $modelo    = trim($_POST['modelo'] ?? '');
    $anio      = intval($_POST['anio'] ?? 0);
    $color     = trim($_POST['color'] ?? '');
    $tipo      = $_POST['tipo'] ?? 'Sedan';
    $precio    = floatval($_POST['precio_dia'] ?? 0);

    if (!$placa || !$marca || !$modelo || !$anio || !$precio) {
        echo json_encode(['ok' => false, 'msg' => 'Campos incompletos']);
        exit;
    }

    $stmt = $conn->prepare(
        "INSERT INTO vehiculos (placa, marca, modelo, anio, color, tipo, precio_dia)
         VALUES (?, ?, ?, ?, ?, ?, ?)"
    );
    $stmt->bind_param('sssissd', $placa, $marca, $modelo, $anio, $color, $tipo, $precio);

    if ($stmt->execute()) {
        echo json_encode(['ok' => true, 'id' => $conn->insert_id]);
    } else {
        echo json_encode(['ok' => false, 'msg' => 'Placa ya registrada o error en BD']);
    }
}

// ─── ELIMINAR (solo admin) ───────────────────────
elseif ($method === 'POST' && $action === 'eliminar') {
    if ($_SESSION['rol'] !== 'admin') {
        echo json_encode(['ok' => false, 'msg' => 'Sin permisos']);
        exit;
    }
    $id = intval($_POST['id'] ?? 0);
    $stmt = $conn->prepare("DELETE FROM vehiculos WHERE id = ?");
    $stmt->bind_param('i', $id);
    echo json_encode(['ok' => $stmt->execute()]);
}

// ─── LISTAR TODOS (admin) ────────────────────────
elseif ($method === 'GET' && $action === 'todos') {
    if ($_SESSION['rol'] !== 'admin') {
        echo json_encode(['error' => 'Sin permisos']);
        exit;
    }
    $rows = $conn->query("SELECT * FROM vehiculos ORDER BY id DESC")->fetch_all(MYSQLI_ASSOC);
    echo json_encode($rows);
}

else {
    echo json_encode(['error' => 'Acción no válida']);
}

$conn->close();
?>
