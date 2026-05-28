<?php
require_once 'config.php';

$mensaje    = null;
$tipoAlerta = 'info';
$registro   = null;
$resultado  = null;

// Pre-cargar si llegan con registro_id desde el panel
$preloadId = isset($_GET['registro_id']) ? (int)$_GET['registro_id'] : 0;

// Buscar registros activos para el combo
$resActivos = apiRequest('/registros');
$activos    = apiOk($resActivos) ? (apiData($resActivos) ?: []) : [];

// Buscar registro específico si viene por GET
if ($preloadId > 0 && empty($_POST)) {
    foreach ($activos as $r) {
        if ((int)$r['id'] === $preloadId) {
            $registro = $r;
            break;
        }
    }
}

// Buscar detalle de registro por ID (POST de búsqueda)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion'])) {

    if ($_POST['accion'] === 'buscar') {
        $buscarId = (int)($_POST['registro_id'] ?? 0);
        if ($buscarId > 0) {
            foreach ($activos as $r) {
                if ((int)$r['id'] === $buscarId) { $registro = $r; break; }
            }
            if (!$registro) {
                $mensaje    = "No se encontró un registro activo con ID #{$buscarId}.";
                $tipoAlerta = 'danger';
            }
        }
    }

    if ($_POST['accion'] === 'registrar_salida') {
        $regId = (int)($_POST['registro_id_salida'] ?? 0);
        if ($regId > 0) {
            $res = apiRequest("/registros/{$regId}/salida", 'PUT');
            if (apiOk($res)) {
                $resultado  = apiData($res);
                $mensaje    = '✅ Salida registrada correctamente. Tarifa calculada.';
                $tipoAlerta = 'success';
            } else {
                $mensaje    = 'Error registrando salida: ' . apiError($res);
                $tipoAlerta = 'danger';
            }
        }
    }
}

// Calcular preview de tarifa para registro seleccionado
function calcTarifaPreview(array $reg): float {
    $tarifas = ['CARRO'=>3000,'MOTO'=>1500,'CAMION'=>5000];
    $tipo    = strtoupper($reg['vehiculo']['tipo'] ?? 'CARRO');
    $entrada = strtotime($reg['entrada'] ?? 'now');
    $minutos = max(0, (time() - $entrada) / 60);
    $horas   = max(1, (int)ceil($minutos / 60));
    return $horas * ($tarifas[$tipo] ?? 3000);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Registrar Salida — Parqueadero Boyacá</title>
  <link rel="stylesheet" href="css/styles.css">
</head>
<body>
<?php require 'navbar.php'; ?>

<main class="main-content">
  <div class="page-header fade-in">
    <div class="page-header-label">// CONTROL DE EGRESO</div>
    <h1 class="page-title">Registrar <span>Salida</span></h1>
    <p class="page-subtitle">Finaliza el registro y calcula la tarifa automáticamente</p>
  </div>

  <?php if ($mensaje && !$resultado): ?>
  <div class="alert alert-<?= $tipoAlerta ?> fade-in">
    <span class="alert-icon"><?= $tipoAlerta === 'success' ? '✅' : '❌' ?></span>
    <div><?= htmlspecialchars($mensaje) ?></div>
  </div>
  <?php endif; ?>

  <?php if ($resultado): ?>
  <!-- RECEIPT after successful exit -->
  <div class="card fade-in" style="border-color: var(--success); box-shadow: 0 0 40px rgba(34,197,94,0.15);">
    <div class="card-header" style="border-bottom-color: rgba(34,197,94,0.2);">
      <div class="card-title">
        <div class="card-icon" style="background:rgba(34,197,94,0.15);">✅</div>
        Salida Registrada — Comprobante
      </div>
      <span class="badge badge-success"><span class="badge-dot"></span> Finalizado</span>
    </div>
    <div class="card-body">
      <div style="display:grid; grid-template-columns:1fr 1fr; gap:32px; align-items:center;">
        <div>
          <div class="text-center">
            <div style="font-size:5rem; margin-bottom:12px;">
              <?= vehicleIcon($resultado['vehiculo']['tipo'] ?? '') ?>
            </div>
            <div class="plate-display" style="font-size:2rem; letter-spacing:6px; padding:12px 24px;">
              <?= htmlspecialchars($resultado['vehiculo']['placa'] ?? '') ?>
            </div>
          </div>
          <div class="mt-24">
            <div class="info-row">
              <span class="info-label">Propietario</span>
              <span class="info-value"><?= htmlspecialchars($resultado['vehiculo']['propietario'] ?? '-') ?></span>
            </div>
            <div class="info-row">
              <span class="info-label">Tipo</span>
              <span class="info-value"><?= htmlspecialchars($resultado['vehiculo']['tipo'] ?? '-') ?></span>
            </div>
            <div class="info-row">
              <span class="info-label">Entrada</span>
              <span class="info-value text-mono" style="font-size:0.85rem;"><?= htmlspecialchars($resultado['entrada'] ?? '-') ?></span>
            </div>
            <div class="info-row">
              <span class="info-label">Salida</span>
              <span class="info-value text-mono" style="font-size:0.85rem;"><?= htmlspecialchars($resultado['salida'] ?? '-') ?></span>
            </div>
          </div>
        </div>
        <div style="text-align:center; padding:32px; background:rgba(34,197,94,0.06); border-radius:var(--radius-lg); border:1px solid rgba(34,197,94,0.15);">
          <div class="text-muted mb-16" style="font-family:var(--font-mono); letter-spacing:2px; font-size:0.75rem; text-transform:uppercase;">TARIFA TOTAL</div>
          <div class="price-display" style="color:var(--success); text-shadow:0 0 20px rgba(34,197,94,0.4); font-size:3rem;">
            <?= formatCOP($resultado['tarifa'] ?? 0) ?>
          </div>
          <div class="text-muted mt-8" style="font-size:0.85rem;">IVA incluido · Pago en caja</div>
          <hr class="divider">
          <div style="font-size:0.8rem; color:var(--text-muted);">
            Registro #<?= $resultado['id'] ?> · <?= date('d/m/Y H:i') ?>
          </div>
        </div>
      </div>
      <div class="d-flex gap-12 mt-24">
        <a href="index.php" class="btn btn-secondary">← Volver al panel</a>
        <a href="salida.php" class="btn btn-primary">Registrar otra salida</a>
      </div>
    </div>
  </div>

  <?php else: ?>

  <div style="display:grid; grid-template-columns:1fr 1fr; gap:24px; align-items:start;">

    <!-- Selector de registro activo -->
    <div class="card fade-in">
      <div class="card-header">
        <div class="card-title">
          <div class="card-icon">🚪</div>
          Seleccionar Vehículo para Salida
        </div>
      </div>
      <div class="card-body">
        <?php if (empty($activos)): ?>
        <div class="empty-state" style="padding:32px 0;">
          <span class="empty-icon">🅿️</span>
          <p>No hay vehículos activos en el parqueadero.</p>
        </div>
        <?php else: ?>
        <form method="POST" action="salida.php">
          <input type="hidden" name="accion" value="buscar">
          <div class="form-group">
            <label class="form-label">Vehículo en Parqueadero</label>
            <select name="registro_id" class="form-control" required>
              <option value="">Seleccione un vehículo...</option>
              <?php foreach ($activos as $r):
                $veh = $r['vehiculo'] ?? [];
                $sel = ((int)($r['id'] ?? 0) === $preloadId) ? 'selected' : '';
              ?>
              <option value="<?= $r['id'] ?>" <?= $sel ?>>
                #<?= $r['id'] ?> — <?= htmlspecialchars($veh['placa'] ?? '') ?>
                (<?= htmlspecialchars($veh['tipo'] ?? '') ?>)
                — <?= htmlspecialchars($veh['propietario'] ?? '') ?>
              </option>
              <?php endforeach; ?>
            </select>
          </div>
          <button type="submit" class="btn btn-primary w-100">
            🔍 Buscar Registro
          </button>
        </form>

        <hr class="divider">
        <div class="text-muted" style="font-size:0.82rem; line-height:1.7;">
          <strong style="color:var(--text-secondary);">Tarifas vigentes:</strong><br>
          🚗 Carro: <?= formatCOP(3000) ?>/hora<br>
          🏍️ Moto: <?= formatCOP(1500) ?>/hora<br>
          🚛 Camión: <?= formatCOP(5000) ?>/hora<br>
          <em>Mínimo 1 hora. Se redondea hacia arriba.</em>
        </div>
        <?php endif; ?>
      </div>
    </div>

    <!-- Preview del registro -->
    <div>
      <?php if ($registro): ?>
      <?php
        $veh     = $registro['vehiculo'] ?? [];
        $tipo    = strtoupper($veh['tipo'] ?? 'CARRO');
        $preview = calcTarifaPreview($registro);
      ?>
      <div class="card" style="border-color:var(--border);">
        <div class="card-header">
          <div class="card-title">
            <div class="card-icon">👁️</div>
            Detalles del Registro #<?= $registro['id'] ?>
          </div>
          <span class="badge badge-orange"><span class="badge-dot"></span> Activo</span>
        </div>
        <div class="card-body">
          <div class="text-center mb-24">
            <div style="font-size:3.5rem; margin-bottom:8px;"><?= vehicleIcon($tipo) ?></div>
            <div class="plate-display" style="font-size:1.6rem; letter-spacing:5px; padding:10px 20px;">
              <?= htmlspecialchars($veh['placa'] ?? '') ?>
            </div>
          </div>
          <div class="info-row">
            <span class="info-label">Propietario</span>
            <span class="info-value"><?= htmlspecialchars($veh['propietario'] ?? '-') ?></span>
          </div>
          <div class="info-row">
            <span class="info-label">Tipo</span>
            <span class="info-value"><?= vehicleIcon($tipo) ?> <?= $tipo ?></span>
          </div>
          <div class="info-row">
            <span class="info-label">Hora de Entrada</span>
            <span class="info-value text-mono" style="font-size:0.85rem;"><?= htmlspecialchars($registro['entrada'] ?? '-') ?></span>
          </div>
          <div class="info-row">
            <span class="info-label">Tiempo Transcurrido</span>
            <span class="info-value">
              <span class="timer-display" data-entrada="<?= htmlspecialchars($registro['entrada'] ?? '') ?>">--:--:--</span>
            </span>
          </div>
          <div class="info-row" style="border-bottom:none;">
            <span class="info-label">Tarifa Estimada</span>
            <span class="info-value text-orange" style="font-size:1.4rem; font-weight:900;">
              <?= formatCOP($preview) ?>
            </span>
          </div>

          <div style="background:rgba(255,107,0,0.06); border:1px solid rgba(255,107,0,0.15); border-radius:var(--radius); padding:12px; margin: 16px 0; font-size:0.82rem; color:var(--text-secondary);">
            ⚠️ La tarifa final puede variar según la hora exacta de salida registrada por el sistema.
          </div>

          <form method="POST" action="salida.php" onsubmit="return confirmSalida()">
            <input type="hidden" name="accion" value="registrar_salida">
            <input type="hidden" name="registro_id_salida" value="<?= $registro['id'] ?>">
            <button type="submit" class="btn btn-danger w-100 btn-lg">
              🚪 Confirmar Salida y Cobrar
            </button>
          </form>
        </div>
      </div>
      <?php else: ?>
      <div class="card" style="min-height:300px;">
        <div class="card-body" style="display:flex; align-items:center; justify-content:center; min-height:300px;">
          <div class="empty-state">
            <span class="empty-icon">🚪</span>
            <p>Selecciona un vehículo para ver los detalles</p>
          </div>
        </div>
      </div>
      <?php endif; ?>
    </div>

  </div>
  <?php endif; ?>
</main>

<script src="js/app.js"></script>
<script>
function confirmSalida() {
  return confirm('¿Confirmar la salida del vehículo y calcular la tarifa final?');
}
</script>
</body>
</html>
