<?php
session_start();
// Si ya hay sesión, redirigir
if (isset($_SESSION['usuario_id'])) {
    header('Location: dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>AutoRent — Inicia sesión</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body class="auth-page">

<div class="auth-card">
  <div class="auth-logo">🚗 <span>AutoRent</span></div>
  <p class="auth-sub">Alquiler de vehículos</p>

  <!-- Tabs -->
  <div class="tabs">
    <button class="tab active" onclick="switchTab('login')">Iniciar sesión</button>
    <button class="tab" onclick="switchTab('registro')">Registrarse</button>
  </div>

  <!-- Login -->
  <div id="tab-login">
    <div class="form-group">
      <label>Correo</label>
      <input type="email" id="login-correo" placeholder="correo@ejemplo.com">
    </div>
    <div class="form-group">
      <label>Contraseña</label>
      <input type="password" id="login-pass" placeholder="••••••">
    </div>
    <p id="login-error" class="error-msg"></p>
    <button class="btn-primary" onclick="login()">Iniciar sesión</button>
  </div>

  <!-- Registro -->
  <div id="tab-registro" style="display:none">
    <div class="form-group">
      <label>Nombre completo</label>
      <input type="text" id="reg-nombre" placeholder="Tu nombre">
    </div>
    <div class="form-group">
      <label>Correo</label>
      <input type="email" id="reg-correo" placeholder="correo@ejemplo.com">
    </div>
    <div class="form-group">
      <label>Contraseña (mín. 6 caracteres)</label>
      <input type="password" id="reg-pass" placeholder="••••••">
    </div>
    <p id="reg-error" class="error-msg"></p>
    <button class="btn-primary" onclick="registro()">Crear cuenta</button>
  </div>
</div>

<script>
function switchTab(tab) {
  document.getElementById('tab-login').style.display   = tab === 'login'   ? 'block' : 'none';
  document.getElementById('tab-registro').style.display = tab === 'registro' ? 'block' : 'none';
  document.querySelectorAll('.tab').forEach((t, i) => {
    t.classList.toggle('active', (i === 0) === (tab === 'login'));
  });
}

async function login() {
  const correo    = document.getElementById('login-correo').value;
  const contrasena = document.getElementById('login-pass').value;
  const err        = document.getElementById('login-error');
  err.textContent  = '';

  const fd = new FormData();
  fd.append('action', 'login');
  fd.append('correo', correo);
  fd.append('contrasena', contrasena);

  const res  = await fetch('api/auth.php', { method: 'POST', body: fd });
  const data = await res.json();

  if (data.ok) {
    window.location = 'dashboard.php';
  } else {
    err.textContent = data.msg;
  }
}

async function registro() {
  const nombre    = document.getElementById('reg-nombre').value;
  const correo    = document.getElementById('reg-correo').value;
  const contrasena = document.getElementById('reg-pass').value;
  const err        = document.getElementById('reg-error');
  err.textContent  = '';

  const fd = new FormData();
  fd.append('action', 'registro');
  fd.append('nombre', nombre);
  fd.append('correo', correo);
  fd.append('contrasena', contrasena);

  const res  = await fetch('api/auth.php', { method: 'POST', body: fd });
  const data = await res.json();

  if (data.ok) {
    window.location = 'dashboard.php';
  } else {
    err.textContent = data.msg;
  }
}

// Enter para login
document.addEventListener('keydown', e => {
  if (e.key === 'Enter') {
    const active = document.getElementById('tab-login').style.display !== 'none';
    if (active) login(); else registro();
  }
});
</script>
</body>
</html>
