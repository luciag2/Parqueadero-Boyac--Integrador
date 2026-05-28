<?php
require_once 'config.php';

$mensaje    = null;
$tipoAlerta = 'info';
$vehiculo   = null;
$registroActivo = null;

// --- Buscar vehículo por placa ---
if (isset($_GET['placa']) && $_GET['placa'] !== '') {
    $placa = strtoupper(trim($_GET['placa']));
    $res   = apiRequest('/vehiculos?placa=' . urlencode($placa));

    if (apiOk($res)) {
        $vehiculo = apiData($res);
    } elseif ($res['status'] === 404) {
        // Vehículo no existe — mostrar formulario de creación
        $vehiculo = null;
    } else {
        $mensaje    = 'Error buscando vehículo: ' . apiError($res);
        $tipoAlerta = 'danger';
    }
}

// --- Registrar nuevo vehículo y entrada ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion'])) {

    if ($_POST['accion'] === 'crear_y_entrar') {
        // 1. Crear vehículo
        $nuevoVeh = [
            'placa'       => strtoupper(trim($_POST['placa'])),
            'tipo'        => $_POST['tipo'],
            'propietario' => trim($_POST['propietario']),
            'telefono'    => trim($_POST['telefono'] ?? ''),
        ];
        $resVeh = apiRequest('/vehiculos', 'POST', $nuevoVeh);

        if (!apiOk($resVeh)) {
            $mensaje    = 'Error creando vehículo: ' . apiError($resVeh);
            $tipoAlerta = 'danger';
        } else {
            $vehiculo = apiData($resVeh);
            // Continuar a registrar entrada
            $_POST['accion']     = 'registrar_entrada';
            $_POST['vehiculo_id']= $vehiculo['id'];
        }
    }

    if ($_POST['accion'] === 'registrar_entrada') {
        $vidId = (int) ($_POST['vehiculo_id'] ?? 0);
        if ($vidId > 0) {
            $resReg = apiRequest('/registros', 'POST', ['vehiculoId' => $vidId]);

            if ($resReg['status'] === 409) {
                // Vehículo ya está adentro — Option 3
                $registroActivo = apiData($resReg)['registroActivo'] ?? null;
                $mensaje    = apiData($resReg)['error'] ?? 'El vehículo ya se encuentra en el parqueadero.';
                $tipoAlerta = 'warning';
            } elseif (apiOk($resReg)) {
                $mensaje    = '✅ Entrada registrada exitosamente para el vehículo.';
                $tipoAlerta = 'success';
                $vehiculo   = null; // reset para nueva búsqueda
            } else {
                $mensaje    = 'Error registrando entrada: ' . apiError($resReg);
                $tipoAlerta = 'danger';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Registrar Entrada — Parqueadero Boyacá</title>
  <link rel="stylesheet" href="css/styles.css">
</head>
<body>
<?php require 'navbar.php'; ?>

<main class="main-content">
  <div class="page-header fade-in">
    <div class="page-header-label">// CONTROL DE INGRESO</div>
    <h1 class="page-title">Registrar <span>Entrada</span></h1>
    <p class="page-subtitle">Busca el vehículo por placa o regístralo si es nuevo</p>
  </div>

  <?php if ($mensaje): ?>
  <div class="alert alert-<?= $tipoAlerta ?> fade-in">
    <span class="alert-icon">
      <?= $tipoAlerta === 'success' ? '✅' : ($tipoAlerta === 'warning' ? '⚠️' : '❌') ?>
    </span>
    <div>
      <?= htmlspecialchars($mensaje) ?>
      <?php if ($registroActivo): ?>
      <br><br>
      <strong>Registro activo ID: #<?= $registroActivo ?></strong>
      <br>
      <a href="salida.php?registro_id=<?= $registroActivo ?>" class="btn btn-success btn-sm mt-8" style="display:inline-flex; margin-top:10px;">
        🚪 Ir a registrar salida → #<?= $registroActivo ?>
      </a>
      <?php endif; ?>
    </div>
  </div>
  <?php endif; ?>

  <div style="display:grid; grid-template-columns:1fr 1fr; gap:24px; align-items:start;" class="fade-in fade-in-delay-1">

    <!-- Search box -->
    <div class="card">
      <div class="card-header">
        <div class="card-title">
          <div class="card-icon">🔍</div>
          Buscar Vehículo por Placa
        </div>
      </div>
      <div class="card-body">
        <form method="GET" action="entrada.php">
          <div class="form-group">
            <label class="form-label" for="placa-search">Número de Placa</label>
            <input
              type="text"
              id="placa-search"
              name="placa"
              class="form-control"
              placeholder="Ej: BOY001"
              value="<?= htmlspecialchars($_GET['placa'] ?? '') ?>"
              maxlength="10"
              autocomplete="off"
              style="font-family:var(--font-mono); font-size:1.2rem; letter-spacing:4px; text-transform:uppercase;"
            >
          </div>
          <button type="submit" class="btn btn-primary w-100">
            🔍 Buscar Vehículo
          </button>
        </form>

        <hr class="divider">

        <div class="text-muted" style="font-size:0.85rem; line-height:1.6;">
          <strong style="color:var(--text-secondary);">Instrucciones:</strong><br>
          1. Ingresa la placa del vehículo.<br>
          2. Si existe, confirma la entrada con un clic.<br>
          3. Si no existe, completa el formulario de registro.<br>
          4. El sistema detecta si el vehículo ya está adentro.
        </div>
      </div>
    </div>

    <!-- Result panel -->
    <div>
      <?php if ($vehiculo && empty($mensaje)): ?>
      <!-- Vehículo encontrado -->
      <div class="card">
        <div class="card-header">
          <div class="card-title">
            <div class="card-icon">✅</div>
            Vehículo Encontrado
          </div>
          <span class="badge badge-success"><span class="badge-dot"></span> Registrado</span>
        </div>
        <div class="card-body">
          <div class="text-center mb-24">
            <div style="font-size:4rem; margin-bottom:8px;"><?= vehicleIcon($vehiculo['tipo'] ?? '') ?></div>
            <div class="plate-display" style="font-size:1.8rem; letter-spacing:6px; padding:10px 20px;">
              <?= htmlspecialchars($vehiculo['placa'] ?? '') ?>
            </div>
          </div>
          <div class="info-row">
            <span class="info-label">Propietario</span>
            <span class="info-value"><?= htmlspecialchars($vehiculo['propietario'] ?? '-') ?></span>
          </div>
          <div class="info-row">
            <span class="info-label">Tipo</span>
            <span class="info-value"><?= vehicleIcon($vehiculo['tipo'] ?? '') ?> <?= htmlspecialchars($vehiculo['tipo'] ?? '-') ?></span>
          </div>
          <div class="info-row">
            <span class="info-label">Teléfono</span>
            <span class="info-value text-mono"><?= htmlspecialchars($vehiculo['telefono'] ?? '-') ?></span>
          </div>
          <div class="info-row">
            <span class="info-label">Tarifa</span>
            <span class="info-value text-orange">
              <?php
                $tarifas = ['CARRO'=>3000,'MOTO'=>1500,'CAMION'=>5000];
                $tipo    = strtoupper($vehiculo['tipo'] ?? 'CARRO');
                echo formatCOP($tarifas[$tipo] ?? 3000) . '/hora';
              ?>
            </span>
          </div>

          <form method="POST" action="entrada.php" class="mt-24">
            <input type="hidden" name="accion" value="registrar_entrada">
            <input type="hidden" name="vehiculo_id" value="<?= $vehiculo['id'] ?>">
            <button type="submit" class="btn btn-primary w-100 btn-lg">
              🚘 Confirmar Entrada
            </button>
          </form>
        </div>
      </div>

      <?php elseif (isset($_GET['placa']) && $_GET['placa'] !== '' && !$vehiculo && $tipoAlerta !== 'danger'): ?>
      <!-- Vehículo NO encontrado — formulario de registro -->
      <div class="card">
        <div class="card-header">
          <div class="card-title">
            <div class="card-icon">➕</div>
            Vehículo No Registrado
          </div>
          <span class="badge badge-warning">Nuevo</span>
        </div>
        <div class="card-body">
          <div class="alert alert-warning" style="margin-bottom:20px;">
            <span class="alert-icon">ℹ️</span>
            <div>La placa <strong><?= htmlspecialchars(strtoupper($_GET['placa'])) ?></strong> no está registrada. Complete los datos para registrarla e ingresar.</div>
          </div>

          <form method="POST" action="entrada.php">
            <input type="hidden" name="accion" value="crear_y_entrar">
            <div class="form-group">
              <label class="form-label">Placa</label>
              <input type="text" name="placa" class="form-control" required
                value="<?= htmlspecialchars(strtoupper($_GET['placa'])) ?>"
                maxlength="10" id="placa-nueva"
                style="font-family:var(--font-mono); letter-spacing:4px; text-transform:uppercase;">
            </div>
            <div class="form-group">
              <label class="form-label">Tipo de Vehículo</label>
              <select name="tipo" class="form-control" required>
                <option value="">Seleccione...</option>
                <option value="CARRO">🚗 Carro — $3.000/hora</option>
                <option value="MOTO">🏍️ Moto — $1.500/hora</option>
                <option value="CAMION">🚛 Camión — $5.000/hora</option>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">Nombre del Propietario</label>
              <input type="text" name="propietario" class="form-control" required
                placeholder="Nombre completo" maxlength="100">
            </div>
            <div class="form-group">
              <label class="form-label">Teléfono</label>
              <input type="text" name="telefono" id="telefono-nueva" class="form-control"
                placeholder="3001234567" maxlength="15">
            </div>
            <button type="submit" class="btn btn-primary w-100 btn-lg">
              ➕ Registrar Vehículo y Confirmar Entrada
            </button>
          </form>
        </div>
      </div>

      <?php else: ?>
      <!-- Estado inicial -->
      <div class="card" style="min-height:300px;">
        <div class="card-body" style="display:flex; align-items:center; justify-content:center; min-height:300px;">
          <div class="empty-state">
            <span class="empty-icon">🚗</span>
            <p>Ingresa una placa para continuar</p>
          </div>
        </div>
      </div>
      <?php endif; ?>
    </div>

  </div>
</main>

<script src="js/app.js"></script>
<script>
  initPlateInput('placa-search');
  initPlateInput('placa-nueva');
  initPhoneInput('telefono-nueva');
</script>
</body>
</html>
