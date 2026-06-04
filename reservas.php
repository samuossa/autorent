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
  <title>AutoRent — Mis Reservas</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>

<nav class="navbar">
  <div class="nav-logo">🚗 AutoRent</div>
  <div class="nav-links">
    <a href="dashboard.php">Inicio</a>
    <a href="vehiculos.php">Vehículos</a>
    <a href="reservas.php" class="active">Mis reservas</a>
    <?php if ($rol === 'admin'): ?><a href="admin.php">Admin</a><?php endif; ?>
    <a href="logout.php" class="btn-logout">Salir</a>
  </div>
</nav>

<main class="container">
  <h1>Mis Reservas</h1>
  <div id="lista-reservas">Cargando...</div>
</main>

<script>
async function cargarReservas() {
  const data = await fetch('api/reservas.php?action=mis_reservas').then(r => r.json());
  const div  = document.getElementById('lista-reservas');

  if (!data.length) {
    div.innerHTML = `
      <div class="empty-state">
        <p>Aún no tienes reservas.</p>
        <a href="vehiculos.php" class="btn-primary">Explorar vehículos</a>
      </div>`;
    return;
  }

  div.innerHTML = data.map(r => {
    const inicio = new Date(r.fecha_inicio);
    const fin    = new Date(r.fecha_fin);
    const hoy    = new Date();
    const diasRestantes = Math.ceil((fin - hoy) / 86400000);

    return `
    <div class="reserva-card estado-${r.estado}">
      <div class="reserva-header">
        <span class="reserva-codigo">#AR-${String(r.id).padStart(4,'0')}</span>
        <span class="reserva-estado ${r.estado}">${r.estado.toUpperCase()}</span>
      </div>
      <div class="reserva-body">
        <p><strong>🚗 ${r.marca} ${r.modelo}</strong> · ${r.color} · ${r.placa}</p>
        <p>📅 ${r.fecha_inicio} → ${r.fecha_fin}</p>
        <p>💳 ${formatCOP(r.monto)} · ${r.metodo_pago ?? '—'}</p>
        ${r.estado === 'activa' && diasRestantes > 0 ? `<p class="dias-restantes">⏳ ${diasRestantes} día(s) restante(s)</p>` : ''}
      </div>
      ${r.estado === 'activa' ? `<button class="btn-cancelar" onclick="cancelar(${r.id})">Cancelar reserva</button>` : ''}
    </div>`;
  }).join('');
}

async function cancelar(id) {
  if (!confirm('¿Seguro que quieres cancelar esta reserva?')) return;
  const fd = new FormData();
  fd.append('reserva_id', id);
  const data = await fetch('api/reservas.php?action=cancelar', { method: 'POST', body: fd }).then(r => r.json());
  if (data.ok) { cargarReservas(); } else { alert('No se pudo cancelar'); }
}

function formatCOP(n) {
  return n ? '$' + Number(n).toLocaleString('es-CO') : '—';
}

cargarReservas();
</script>
</body>
</html>
