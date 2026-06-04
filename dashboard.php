<?php
session_start();
if (!isset($_SESSION['usuario_id'])) { header('Location: index.php'); exit; }
$nombre = $_SESSION['nombre'];
$rol    = $_SESSION['rol'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>AutoRent — Dashboard</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>

<!-- NAV -->
<nav class="navbar">
  <div class="nav-logo">🚗 AutoRent</div>
  <div class="nav-links">
    <a href="dashboard.php" class="active">Inicio</a>
    <a href="vehiculos.php">Vehículos</a>
    <a href="reservas.php">Mis reservas</a>
    <?php if ($rol === 'admin'): ?>
    <a href="admin.php">Admin</a>
    <?php endif; ?>
    <a href="logout.php" class="btn-logout">Salir</a>
  </div>
</nav>

<main class="container">
  <h1>Bienvenido, <?= htmlspecialchars($nombre) ?> 👋</h1>
  <p class="subtitle">¿Qué vehículo necesitas hoy?</p>

  <!-- Stats -->
  <div class="stats-grid" id="stats">
    <div class="stat-card">
      <span class="stat-icon">🚗</span>
      <div class="stat-info">
        <span class="stat-label">Vehículos disponibles</span>
        <span class="stat-value" id="stat-vehiculos">—</span>
      </div>
    </div>
    <div class="stat-card">
      <span class="stat-icon">📋</span>
      <div class="stat-info">
        <span class="stat-label">Mis reservas</span>
        <span class="stat-value" id="stat-reservas">—</span>
      </div>
    </div>
    <div class="stat-card">
      <span class="stat-icon">✅</span>
      <div class="stat-info">
        <span class="stat-label">Estado de cuenta</span>
        <span class="stat-value" style="color:var(--green)">Activa</span>
      </div>
    </div>
  </div>

  <!-- Buscador rápido -->
  <div class="search-box">
    <h2>Buscar vehículo</h2>
    <div class="search-row">
      <input type="text" id="buscar" placeholder="Marca, modelo o placa..." oninput="buscar()">
      <button class="btn-primary" onclick="window.location='vehiculos.php'">Ver todos</button>
    </div>
    <div id="resultados-rapidos"></div>
  </div>
</main>

<script>
// Cargar stats del usuario
async function cargarStats() {
  const rv = await fetch('api/vehiculos.php?action=listar').then(r => r.json());
  document.getElementById('stat-vehiculos').textContent = rv.length;

  const rr = await fetch('api/reservas.php?action=mis_reservas').then(r => r.json());
  document.getElementById('stat-reservas').textContent = rr.length;
}

async function buscar() {
  const q   = document.getElementById('buscar').value;
  const div = document.getElementById('resultados-rapidos');
  if (q.length < 2) { div.innerHTML = ''; return; }

  const data = await fetch(`api/vehiculos.php?action=listar&q=${encodeURIComponent(q)}`).then(r => r.json());
  div.innerHTML = data.slice(0, 4).map(v => `
    <div class="mini-card" onclick="window.location='vehiculos.php'">
      <strong>${v.marca} ${v.modelo}</strong>
      <span>${v.tipo} · ${formatCOP(v.precio_dia)}/día</span>
    </div>
  `).join('') || '<p class="no-results">Sin resultados</p>';
}

function formatCOP(n) {
  return '$' + Number(n).toLocaleString('es-CO');
}

cargarStats();
</script>
</body>
</html>
