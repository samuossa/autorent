<?php
// api/reservas.php — CRUD de reservas y pagos

session_start();
header('Content-Type: application/json');
require_once '../config/db.php';

if (!isset($_SESSION['usuario_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'No autorizado']);
    exit;
}

$method     = $_SERVER['REQUEST_METHOD'];
$action     = $_GET['action'] ?? '';
$usuario_id = $_SESSION['usuario_id'];
$conn       = conectar();

// ─── MIS RESERVAS ────────────────────────────────
if ($method === 'GET' && $action === 'mis_reservas') {
    $stmt = $conn->prepare(
        "SELECT r.id, r.fecha_inicio, r.fecha_fin, r.estado,
                v.marca, v.modelo, v.color, v.placa, v.precio_dia,
                p.monto, p.metodo_pago
         FROM reservas r
         JOIN vehiculos v ON v.id = r.vehiculo_id
         LEFT JOIN pagos p ON p.reserva_id = r.id
         WHERE r.usuario_id = ?
         ORDER BY r.fecha_creacion DESC"
    );
    $stmt->bind_param('i', $usuario_id);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    echo json_encode($rows);
}

// ─── TODAS LAS RESERVAS (admin) ──────────────────
elseif ($method === 'GET' && $action === 'todas') {
    if ($_SESSION['rol'] !== 'admin') {
        echo json_encode(['error' => 'Sin permisos']);
        exit;
    }
    $rows = $conn->query(
        "SELECT r.id, r.fecha_inicio, r.fecha_fin, r.estado,
                u.nombre AS usuario, v.marca, v.modelo, v.placa,
                p.monto, p.metodo_pago
         FROM reservas r
         JOIN usuarios u  ON u.id = r.usuario_id
         JOIN vehiculos v ON v.id = r.vehiculo_id
         LEFT JOIN pagos p ON p.reserva_id = r.id
         ORDER BY r.fecha_creacion DESC"
    )->fetch_all(MYSQLI_ASSOC);
    echo json_encode($rows);
}

// ─── CREAR RESERVA ───────────────────────────────
elseif ($method === 'POST' && $action === 'crear') {
    $vehiculo_id  = intval($_POST['vehiculo_id'] ?? 0);
    $fecha_inicio = $_POST['fecha_inicio'] ?? '';
    $fecha_fin    = $_POST['fecha_fin'] ?? '';
    $metodo_pago  = $_POST['metodo_pago'] ?? 'tarjeta';

    if (!$vehiculo_id || !$fecha_inicio || !$fecha_fin) {
        echo json_encode(['ok' => false, 'msg' => 'Datos incompletos']);
        exit;
    }
    if ($fecha_fin <= $fecha_inicio) {
        echo json_encode(['ok' => false, 'msg' => 'La fecha de fin debe ser posterior al inicio']);
        exit;
    }

    // Verificar disponibilidad del vehículo en esas fechas
    $chk = $conn->prepare(
        "SELECT id FROM reservas
         WHERE vehiculo_id = ? AND estado = 'activa'
         AND NOT (fecha_fin <= ? OR fecha_inicio >= ?)"
    );
    $chk->bind_param('iss', $vehiculo_id, $fecha_inicio, $fecha_fin);
    $chk->execute();
    if ($chk->get_result()->num_rows > 0) {
        echo json_encode(['ok' => false, 'msg' => 'El vehículo no está disponible en esas fechas']);
        exit;
    }

    // Calcular monto
    $precio_dia = $conn->query("SELECT precio_dia FROM vehiculos WHERE id = $vehiculo_id")->fetch_assoc()['precio_dia'];
    $dias  = (strtotime($fecha_fin) - strtotime($fecha_inicio)) / 86400;
    $monto = $dias * $precio_dia;

    // Crear reserva
    $stmt = $conn->prepare(
        "INSERT INTO reservas (usuario_id, vehiculo_id, fecha_inicio, fecha_fin) VALUES (?, ?, ?, ?)"
    );
    $stmt->bind_param('iiss', $usuario_id, $vehiculo_id, $fecha_inicio, $fecha_fin);

    if ($stmt->execute()) {
        $reserva_id = $conn->insert_id;
        // Registrar pago
        $pago = $conn->prepare("INSERT INTO pagos (reserva_id, monto, metodo_pago) VALUES (?, ?, ?)");
        $pago->bind_param('ids', $reserva_id, $monto, $metodo_pago);
        $pago->execute();
        echo json_encode(['ok' => true, 'reserva_id' => $reserva_id, 'monto' => $monto]);
    } else {
        echo json_encode(['ok' => false, 'msg' => 'Error al crear la reserva']);
    }
}

// ─── CANCELAR RESERVA ────────────────────────────
elseif ($method === 'POST' && $action === 'cancelar') {
    $reserva_id = intval($_POST['reserva_id'] ?? 0);
    $stmt = $conn->prepare(
        "UPDATE reservas SET estado = 'cancelada'
         WHERE id = ? AND usuario_id = ? AND estado = 'activa'"
    );
    $stmt->bind_param('ii', $reserva_id, $usuario_id);
    $stmt->execute();
    echo json_encode(['ok' => $stmt->affected_rows > 0]);
}

// ─── STATS ADMIN ─────────────────────────────────
elseif ($method === 'GET' && $action === 'stats') {
    if ($_SESSION['rol'] !== 'admin') {
        echo json_encode(['error' => 'Sin permisos']);
        exit;
    }
    $stats = [];
    $stats['vehiculos'] = $conn->query("SELECT COUNT(*) as n FROM vehiculos")->fetch_assoc()['n'];
    $stats['usuarios']  = $conn->query("SELECT COUNT(*) as n FROM usuarios")->fetch_assoc()['n'];
    $stats['reservas']  = $conn->query("SELECT COUNT(*) as n FROM reservas")->fetch_assoc()['n'];
    $stats['ingresos']  = $conn->query("SELECT COALESCE(SUM(monto),0) as n FROM pagos")->fetch_assoc()['n'];
    echo json_encode($stats);
}

else {
    echo json_encode(['error' => 'Acción no válida']);
}

$conn->close();
?>
