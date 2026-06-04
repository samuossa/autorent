<?php
session_start();
if (!isset($_SESSION['usuario_id']) || $_SESSION['rol'] !== 'admin') {
    header('Location: dashboard.php'); exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>AutoRent — Admin</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>

<nav class="navbar">
  <div class="nav-logo">🚗 AutoRent</div>
  <div class="nav-links">
    <a href="dashboard.php">Inicio</a>
    <a href="vehiculos.php">Vehículos</a>
    <a href="reservas.php">Mis reservas</a>
    <a href="admin.php" class="active">Admin</a>
    <a href="logout.php" class="btn-logout">Salir</a>
  </div>
</nav>

<main class="container">
  <h1>Panel de Administración</h1>

  <!-- Stats -->
  <div class="stats-grid" id="admin-stats">Cargando...</div>

  <!-- Agregar vehículo -->
  <section class="admin-section">
    <h2>Agregar Vehículo</h2>
    <div class="admin-form">
      <input type="text" id="a-placa"   placeholder="Placa (ej. XYZ789)">
      <input type="text" id="a-marca"   placeholder="Marca">
      <input type="text" id="a-modelo"  placeholder="Modelo">
      <input type="number" id="a-anio"  placeholder="Año" min="2000" max="2030">
      <input type="text" id="a-color"   placeholder="Color">
      <select id="a-tipo">
        <option>Sedan</option><option>SUV</option>
        <option>Pickup</option><option>Deportivo</option><option>Van</option>
      </select>
      <input type="number" id="a-precio" placeholder="Precio/día (COP)">
      <button class="btn-primary" onclick="agregarVehiculo()">Agregar</button>
    </div>
    <p id="vehiculo-msg" class="error-msg"></p>
  </section>

  <!-- Tabla de vehículos -->
  <section class="admin-section">
    <h2>Vehículos registrados</h2>
    <div class="table-wrapper">
      <table id="tabla-vehiculos">
        <thead><tr><th>ID</th><th>Placa</th><th>Marca</th><th>Modelo</th><th>Año</th><th>Tipo</th><th>Precio/día</th><th>Acción</th></tr></thead>
        <tbody id="tbody-vehiculos"></tbody>
      </table>
    </div>
  </section>

  <!-- Tabla de reservas -->
  <section class="admin-section">
    <h2>Todas las reservas</h2>
    <div class="table-wrapper">
      <table id="tabla-reservas">
        <thead><tr><th>ID</th><th>Usuario</th><th>Vehículo</th><th>Inicio</th><th>Fin</th><th>Estado</th><th>Monto</th></tr></thead>
        <tbody id="tbody-reservas"></tbody>
      </table>
    </div>
  </section>
</main>

<script>
async function cargarStats() {
  const s = await fetch('api/reservas.php?action=stats').then(r => r.json());
  document.getElementById('admin-stats').innerHTML = `
    <div class="stat-card"><span class="stat-icon">🚗</span><div class="stat-info"><span class="stat-label">Vehículos</span><span class="stat-value">${s.vehiculos}</span></div></div>
    <div class="stat-card"><span class="stat-icon">👥</span><div class="stat-info"><span class="stat-label">Usuarios</span><span class="stat-value">${s.usuarios}</span></div></div>
    <div class="stat-card"><span class="stat-icon">📋</span><div class="stat-info"><span class="stat-label">Reservas</span><span class="stat-value">${s.reservas}</span></div></div>
    <div class="stat-card"><span class="stat-icon">💰</span><div class="stat-info"><span class="stat-label">Ingresos</span><span class="stat-value">${formatCOP(s.ingresos)}</span></div></div>
  `;
}

async function cargarVehiculos() {
  const data = await fetch('api/vehiculos.php?action=todos').then(r => r.json());
  document.getElementById('tbody-vehiculos').innerHTML = data.map(v => `
    <tr>
      <td>${v.id}</td><td>${v.placa}</td><td>${v.marca}</td><td>${v.modelo}</td>
      <td>${v.anio}</td><td>${v.tipo}</td><td>${formatCOP(v.precio_dia)}</td>
      <td><button class="btn-cancelar" onclick="eliminarVehiculo(${v.id})">✕</button></td>
    </tr>
  `).join('');
}

async function cargarReservas() {
  const data = await fetch('api/reservas.php?action=todas').then(r => r.json());
  document.getElementById('tbody-reservas').innerHTML = data.map(r => `
    <tr>
      <td>#AR-${String(r.id).padStart(4,'0')}</td>
      <td>${r.usuario}</td><td>${r.marca} ${r.modelo}</td>
      <td>${r.fecha_inicio}</td><td>${r.fecha_fin}</td>
      <td><span class="${r.estado}">${r.estado}</span></td>
      <td>${formatCOP(r.monto)}</td>
    </tr>
  `).join('');
}

async function agregarVehiculo() {
  const msg = document.getElementById('vehiculo-msg');
  msg.textContent = '';
  const fd = new FormData();
  fd.append('placa',     document.getElementById('a-placa').value);
  fd.append('marca',     document.getElementById('a-marca').value);
  fd.append('modelo',    document.getElementById('a-modelo').value);
  fd.append('anio',      document.getElementById('a-anio').value);
  fd.append('color',     document.getElementById('a-color').value);
  fd.append('tipo',      document.getElementById('a-tipo').value);
  fd.append('precio_dia',document.getElementById('a-precio').value);

  const data = await fetch('api/vehiculos.php?action=agregar', { method: 'POST', body: fd }).then(r => r.json());
  if (data.ok) {
    msg.style.color = 'var(--green)';
    msg.textContent = '✅ Vehículo agregado';
    cargarVehiculos(); cargarStats();
  } else {
    msg.style.color = 'var(--red)';
    msg.textContent = data.msg;
  }
}

async function eliminarVehiculo(id) {
  if (!confirm('¿Eliminar este vehículo? Se eliminarán sus reservas.')) return;
  const fd = new FormData(); fd.append('id', id);
  await fetch('api/vehiculos.php?action=eliminar', { method: 'POST', body: fd });
  cargarVehiculos(); cargarStats();
}

function formatCOP(n) {
  return n ? '$' + Number(n).toLocaleString('es-CO') : '—';
}

cargarStats(); cargarVehiculos(); cargarReservas();
</script>
</body>
</html>
