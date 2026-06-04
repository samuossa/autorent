<?php
// api/auth.php — Login y Registro

session_start();
header('Content-Type: application/json');
require_once '../config/db.php';

$action = $_POST['action'] ?? '';

// ─── LOGIN ───────────────────────────────────────
if ($action === 'login') {
    $correo    = trim($_POST['correo'] ?? '');
    $contrasena = $_POST['contrasena'] ?? '';

    if (!$correo || !$contrasena) {
        echo json_encode(['ok' => false, 'msg' => 'Completa todos los campos']);
        exit;
    }

    $conn = conectar();
    $hash = hash('sha256', $contrasena);
    $stmt = $conn->prepare("SELECT id, nombre, rol FROM usuarios WHERE correo = ? AND contrasena = ?");
    $stmt->bind_param('ss', $correo, $hash);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($row = $res->fetch_assoc()) {
        $_SESSION['usuario_id'] = $row['id'];
        $_SESSION['nombre']     = $row['nombre'];
        $_SESSION['rol']        = $row['rol'];
        echo json_encode(['ok' => true, 'rol' => $row['rol']]);
    } else {
        echo json_encode(['ok' => false, 'msg' => 'Correo o contraseña incorrectos']);
    }

    $conn->close();
}

// ─── REGISTRO ────────────────────────────────────
elseif ($action === 'registro') {
    $nombre    = trim($_POST['nombre'] ?? '');
    $correo    = trim($_POST['correo'] ?? '');
    $contrasena = $_POST['contrasena'] ?? '';

    if (!$nombre || !$correo || !$contrasena) {
        echo json_encode(['ok' => false, 'msg' => 'Completa todos los campos']);
        exit;
    }
    if (strlen($contrasena) < 6) {
        echo json_encode(['ok' => false, 'msg' => 'La contraseña debe tener al menos 6 caracteres']);
        exit;
    }

    $conn = conectar();
    $hash = hash('sha256', $contrasena);

    // Verificar si el correo ya existe
    $check = $conn->prepare("SELECT id FROM usuarios WHERE correo = ?");
    $check->bind_param('s', $correo);
    $check->execute();
    if ($check->get_result()->num_rows > 0) {
        echo json_encode(['ok' => false, 'msg' => 'Ese correo ya está registrado']);
        $conn->close();
        exit;
    }

    $stmt = $conn->prepare("INSERT INTO usuarios (nombre, correo, contrasena) VALUES (?, ?, ?)");
    $stmt->bind_param('sss', $nombre, $correo, $hash);

    if ($stmt->execute()) {
        $id = $conn->insert_id;
        $_SESSION['usuario_id'] = $id;
        $_SESSION['nombre']     = $nombre;
        $_SESSION['rol']        = 'cliente';
        echo json_encode(['ok' => true, 'rol' => 'cliente']);
    } else {
        echo json_encode(['ok' => false, 'msg' => 'Error al registrar usuario']);
    }

    $conn->close();
}

// ─── LOGOUT ──────────────────────────────────────
elseif ($action === 'logout') {
    session_destroy();
    echo json_encode(['ok' => true]);
}

else {
    echo json_encode(['ok' => false, 'msg' => 'Acción no válida']);
}
?>
