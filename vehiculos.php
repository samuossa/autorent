<?php
session_start();
if (!isset($_SESSION['usuario_id'])) { header('Location: index.php'); exit; }
$rol = $_SESSION['rol'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>AutoRent — Vehículos</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>

<nav class="navbar">
  <div class="nav-logo">🚗 AutoRent</div>
  <div class="nav-links">
    <a href="dashboard.php">Inicio</a>
    <a href="vehiculos.php" class="active">Vehículos</a>
    <a href="reservas.php">Mis reservas</a>
    <?php if ($rol === 'admin'): ?><a href="admin.php">Admin</a><?php endif; ?>
    <a href="logout.php" class="btn-logout">Salir</a>
  </div>
</nav>

<main class="container">
  <h1>Catálogo de Vehículos</h1>

  <!-- Filtros -->
  <div class="filtros">
    <input type="text" id="filtro-texto" placeholder="Buscar por marca, modelo o placa..." oninput="cargarVehiculos()">
    <select id="filtro-orden" onchange="cargarVehiculos()">
      <option value="asc">Precio: menor a mayor</option>
      <option value="desc">Precio: mayor a menor</option>
    </select>
  </div>

  <div id="grid-vehiculos" class="vehiculos-grid">
    <p>Cargando...</p>
  </div>
</main>

<!-- Modal de reserva -->
<div id="modal" class="modal-overlay" style="display:none">
  <div class="modal">
    <button class="modal-close" onclick="cerrarModal()">✕</button>
    <h2 id="modal-titulo">Reservar vehículo</h2>
    <div class="form-group">
      <label>Fecha de recogida</label>
      <input type="date" id="fecha-inicio" onchange="calcularTotal()">
    </div>
    <div class="form-group">
      <label>Fecha de devolución</label>
      <input type="date" id="fecha-fin" onchange="calcularTotal()">
    </div>
    <div class="form-group">
      <label>Método de pago</label>
      <select id="metodo-pago">
        <option value="tarjeta">Tarjeta</option>
        <option value="efectivo">Efectivo</option>
        <option value="transferencia">Transferencia</option>
      </select>
    </div>
    <div class="resumen-pago" id="resumen" style="display:none">
      <p>Días: <strong id="dias-total">0</strong></p>
      <p>Total: <strong id="monto-total">$0</strong></p>
    </div>
    <p id="modal-error" class="error-msg"></p>
    <button class="btn-primary" onclick="confirmarReserva()">Confirmar reserva</button>
  </div>
</div>

<script>
let vehiculoSeleccionado = null;

async function cargarVehiculos() {
  const q     = document.getElementById('filtro-texto').value;
  const orden = document.getElementById('filtro-orden').value;
  const grid  = document.getElementById('grid-vehiculos');

  let data = await fetch(`api/vehiculos.php?action=listar&q=${encodeURIComponent(q)}`).then(r => r.json());

  data.sort((a, b) => orden === 'asc' ? a.precio_dia - b.precio_dia : b.precio_dia - a.precio_dia);

  if (!data.length) {
    grid.innerHTML = '<p class="no-results">No se encontraron vehículos.</p>';
    return;
  }

  grid.innerHTML = data.map(v => `
    <div class="vehiculo-card">
      <div class="vehiculo-badge ${getBadge(v)}">${getBadgeLabel(v)}</div>
      <div class="vehiculo-icon">🚗</div>
      <h3>${v.marca} ${v.modelo}</h3>
      <p class="vehiculo-info">${v.anio} · ${v.tipo} · ${v.color}</p>
      <p class="vehiculo-placa">🪪 ${v.placa}</p>
      <div class="vehiculo-precio">${formatCOP(v.precio_dia)}<span>/día</span></div>
      <button class="btn-primary" onclick='abrirModal(${JSON.stringify(v)})'>Reservar</button>
    </div>
  `).join('');
}

function getBadge(v) {
  if (v.precio_dia >= 300000) return 'badge-popular';
  if (v.anio >= 2024) return 'badge-nuevo';
  return 'badge-disponible';
}
function getBadgeLabel(v) {
  if (v.precio_dia >= 300000) return 'Popular';
  if (v.anio >= 2024) return 'Nuevo';
  return 'Disponible';
}

function abrirModal(vehiculo) {
  vehiculoSeleccionado = vehiculo;
  document.getElementById('modal-titulo').textContent = `Reservar: ${vehiculo.marca} ${vehiculo.modelo}`;
  document.getElementById('modal').style.display = 'flex';
  document.getElementById('modal-error').textContent = '';
  document.getElementById('resumen').style.display = 'none';
  // Fecha mínima: hoy
  const hoy = new Date().toISOString().split('T')[0];
  document.getElementById('fecha-inicio').min = hoy;
  document.getElementById('fecha-fin').min = hoy;
}

function cerrarModal() {
  document.getElementById('modal').style.display = 'none';
}

function calcularTotal() {
  const fi = document.getElementById('fecha-inicio').value;
  const ff = document.getElementById('fecha-fin').value;
  if (!fi || !ff || ff <= fi) { document.getElementById('resumen').style.display = 'none'; return; }

  const dias  = Math.round((new Date(ff) - new Date(fi)) / 86400000);
  const monto = dias * vehiculoSeleccionado.precio_dia;
  document.getElementById('dias-total').textContent  = dias;
  document.getElementById('monto-total').textContent = formatCOP(monto);
  document.getElementById('resumen').style.display = 'block';
}

async function confirmarReserva() {
  const fi     = document.getElementById('fecha-inicio').value;
  const ff     = document.getElementById('fecha-fin').value;
  const metodo = document.getElementById('metodo-pago').value;
  const err    = document.getElementById('modal-error');
  err.textContent = '';

  if (!fi || !ff) { err.textContent = 'Selecciona las fechas'; return; }
  if (ff <= fi)   { err.textContent = 'La fecha de fin debe ser posterior al inicio'; return; }

  const fd = new FormData();
  fd.append('vehiculo_id', vehiculoSeleccionado.id);
  fd.append('fecha_inicio', fi);
  fd.append('fecha_fin', ff);
  fd.append('metodo_pago', metodo);

  const data = await fetch('api/reservas.php?action=crear', { method: 'POST', body: fd }).then(r => r.json());

  if (data.ok) {
    cerrarModal();
    alert(`✅ Reserva confirmada!\nCódigo: #AR-${String(data.reserva_id).padStart(4,'0')}\nTotal: ${formatCOP(data.monto)}`);
    window.location = 'reservas.php';
  } else {
    err.textContent = data.msg;
  }
}

function formatCOP(n) {
  return '$' + Number(n).toLocaleString('es-CO');
}

cargarVehiculos();
</script>
</body>
</html>
