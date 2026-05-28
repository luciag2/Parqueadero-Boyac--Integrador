<!-- PARQUEADERO BOYACÁ — navbar.php (include parcial) -->
<nav class="navbar">
  <a href="index.php" class="navbar-brand">
    <div class="navbar-logo-icon">🅿️</div>
    <div class="navbar-brand-text">
      <span class="navbar-title">Parqueadero Boyacá</span>
      <span class="navbar-subtitle">Sistema de Gestión</span>
    </div>
  </a>

  <ul class="navbar-nav">
    <?= navLink('index.php',    '🏠', 'Panel') ?>
    <?= navLink('entrada.php',  '🚘', 'Entrada') ?>
    <?= navLink('salida.php',   '🚪', 'Salida') ?>
    <?= navLink('vehiculos.php','🔧', 'Vehículos') ?>
    <?= navLink('historial.php','📋', 'Historial') ?>
    <?= navLink('reportes.php', '📊', 'Reportes') ?>
  </ul>

  <div class="navbar-status">
    <span class="status-dot"></span>
    <span>SISTEMA ACTIVO</span>
  </div>
</nav>

<!-- Toast container global -->
<div id="toast-container"></div>

<!-- Confirm modal global -->
<div class="modal-overlay" id="confirm-overlay">
  <div class="modal" style="max-width:400px; text-align:center;">
    <div style="font-size:2.5rem; margin-bottom:16px;">⚠️</div>
    <div class="modal-title" style="font-size:1.1rem;" id="confirm-message">¿Está seguro?</div>
    <div class="d-flex gap-12 mt-24" style="justify-content:center;">
      <button class="btn btn-secondary" id="confirm-no">Cancelar</button>
      <button class="btn btn-danger" id="confirm-yes">Confirmar</button>
    </div>
  </div>
</div>
