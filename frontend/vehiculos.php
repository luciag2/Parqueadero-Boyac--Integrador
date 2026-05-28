<?php
require_once 'config.php';

$mensaje    = null;
$tipoAlerta = 'info';
$editVeh    = null;

// --- Acciones POST ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'crear') {
        $datos = [
            'placa'       => strtoupper(trim($_POST['placa'])),
            'tipo'        => $_POST['tipo'],
            'propietario' => trim($_POST['propietario']),
            'telefono'    => trim($_POST['telefono'] ?? ''),
        ];
        $res = apiRequest('/vehiculos', 'POST', $datos);
        if (apiOk($res)) {
            $mensaje    = "Vehículo '{$datos['placa']}' creado exitosamente.";
            $tipoAlerta = 'success';
        } else {
            $mensaje    = 'Error al crear vehículo: ' . apiError($res);
            $tipoAlerta = 'danger';
        }
    }

    if ($accion === 'editar') {
        $id    = (int)$_POST['id'];
        $datos = [
            'placa'       => strtoupper(trim($_POST['placa'])),
            'tipo'        => $_POST['tipo'],
            'propietario' => trim($_POST['propietario']),
            'telefono'    => trim($_POST['telefono'] ?? ''),
        ];
        $res = apiRequest("/vehiculos/{$id}", 'PUT', $datos);
        if (apiOk($res)) {
            $mensaje    = "Vehículo #{$id} actualizado correctamente.";
            $tipoAlerta = 'success';
        } else {
            $mensaje    = 'Error al actualizar: ' . apiError($res);
            $tipoAlerta = 'danger';
        }
    }

    if ($accion === 'eliminar') {
        $id  = (int)$_POST['id'];
        $res = apiRequest("/vehiculos/{$id}", 'DELETE');
        if (apiOk($res)) {
            $mensaje    = "Vehículo #{$id} eliminado del sistema.";
            $tipoAlerta = 'success';
        } else {
            $mensaje    = 'Error al eliminar: ' . apiError($res) . ' (¿tiene registros activos?)';
            $tipoAlerta = 'danger';
        }
    }
}

// Cargar vehículo para edición
if (isset($_GET['editar'])) {
    $id  = (int)$_GET['editar'];
    $res = apiRequest("/vehiculos/{$id}");
    if (apiOk($res)) {
        $editVeh = apiData($res);
    }
}

// Listar todos
$resAll    = apiRequest('/vehiculos');
$vehiculos = apiOk($resAll) ? (apiData($resAll) ?: []) : [];
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Gestión de Vehículos — Parqueadero Boyacá</title>
  <link rel="stylesheet" href="css/styles.css">
</head>
<body>
<?php require 'navbar.php'; ?>

<main class="main-content">
  <div class="page-header fade-in">
    <div class="page-header-label">// GESTIÓN DE VEHÍCULOS</div>
    <h1 class="page-title">Vehículos <span>Registrados</span></h1>
    <p class="page-subtitle">Administra el directorio completo de vehículos del parqueadero</p>
  </div>

  <?php if ($mensaje): ?>
  <div class="alert alert-<?= $tipoAlerta ?> fade-in">
    <span class="alert-icon"><?= $tipoAlerta === 'success' ? '✅' : '❌' ?></span>
    <div><?= htmlspecialchars($mensaje) ?></div>
  </div>
  <?php endif; ?>

  <div style="display:grid; grid-template-columns:340px 1fr; gap:24px; align-items:start;">

    <!-- Formulario crear / editar -->
    <div class="card fade-in" id="form-card">
      <div class="card-header">
        <div class="card-title">
          <div class="card-icon"><?= $editVeh ? '✏️' : '➕' ?></div>
          <?= $editVeh ? 'Editar Vehículo' : 'Nuevo Vehículo' ?>
        </div>
        <?php if ($editVeh): ?>
        <a href="vehiculos.php" class="btn btn-secondary btn-sm">✕ Cancelar</a>
        <?php endif; ?>
      </div>
      <div class="card-body">
        <form method="POST" action="vehiculos.php">
          <input type="hidden" name="accion" value="<?= $editVeh ? 'editar' : 'crear' ?>">
          <?php if ($editVeh): ?>
          <input type="hidden" name="id" value="<?= $editVeh['id'] ?>">
          <?php endif; ?>

          <div class="form-group">
            <label class="form-label">Placa</label>
            <input type="text" name="placa" id="placa-veh" class="form-control"
              value="<?= htmlspecialchars($editVeh['placa'] ?? '') ?>"
              placeholder="BOY001" maxlength="10" required
              <?= $editVeh ? 'readonly style="opacity:0.6; cursor:not-allowed;"' : '' ?>
              style="font-family:var(--font-mono); letter-spacing:4px; text-transform:uppercase;">
          </div>

          <div class="form-group">
            <label class="form-label">Tipo de Vehículo</label>
            <select name="tipo" class="form-control" required>
              <option value="">Seleccione...</option>
              <?php foreach (['CARRO'=>'🚗 Carro','MOTO'=>'🏍️ Moto','CAMION'=>'🚛 Camión'] as $val=>$lbl): ?>
              <option value="<?= $val ?>" <?= ($editVeh['tipo'] ?? '') === $val ? 'selected' : '' ?>>
                <?= $lbl ?>
              </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group">
            <label class="form-label">Propietario</label>
            <input type="text" name="propietario" class="form-control" required
              value="<?= htmlspecialchars($editVeh['propietario'] ?? '') ?>"
              placeholder="Nombre completo" maxlength="100">
          </div>

          <div class="form-group">
            <label class="form-label">Teléfono</label>
            <input type="text" name="telefono" id="tel-veh" class="form-control"
              value="<?= htmlspecialchars($editVeh['telefono'] ?? '') ?>"
              placeholder="3001234567" maxlength="15">
          </div>

          <button type="submit" class="btn btn-primary w-100">
            <?= $editVeh ? '💾 Guardar Cambios' : '➕ Registrar Vehículo' ?>
          </button>
        </form>
      </div>
    </div>

    <!-- Tabla de vehículos -->
    <div class="card fade-in fade-in-delay-1">
      <div class="card-header">
        <div class="card-title">
          <div class="card-icon">📋</div>
          Directorio de Vehículos
          <span class="badge badge-orange" style="margin-left:8px;"><?= count($vehiculos) ?></span>
        </div>
        <div class="search-wrapper">
          <span class="search-icon">🔍</span>
          <input type="text" id="search-veh" class="form-control"
            placeholder="Buscar..." style="font-size:0.85rem; padding:8px 8px 8px 38px;">
        </div>
      </div>
      <div class="card-body" style="padding:0;">
        <?php if (empty($vehiculos)): ?>
        <div class="empty-state">
          <span class="empty-icon">🚗</span>
          <p>No hay vehículos registrados aún.</p>
        </div>
        <?php else: ?>
        <div class="table-wrap">
          <table id="table-veh">
            <thead>
              <tr>
                <th>ID</th><th>Placa</th><th>Tipo</th>
                <th>Propietario</th><th>Teléfono</th><th>Acciones</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($vehiculos as $v):
                $tipo = strtoupper($v['tipo'] ?? 'CARRO');
                $isEdit = ($editVeh && $editVeh['id'] === $v['id']);
              ?>
              <tr style="<?= $isEdit ? 'background:rgba(255,107,0,0.06);' : '' ?>">
                <td class="text-mono text-muted"><?= $v['id'] ?></td>
                <td><span class="plate-display"><?= htmlspecialchars($v['placa'] ?? '') ?></span></td>
                <td>
                  <div class="vehicle-type">
                    <?= vehicleIcon($tipo) ?>
                    <span><?= $tipo ?></span>
                  </div>
                </td>
                <td><?= htmlspecialchars($v['propietario'] ?? '') ?></td>
                <td class="text-mono" style="font-size:0.82rem;"><?= htmlspecialchars($v['telefono'] ?? '-') ?></td>
                <td>
                  <div class="d-flex gap-8">
                    <a href="vehiculos.php?editar=<?= $v['id'] ?>" class="btn btn-secondary btn-sm">✏️</a>
                    <form method="POST" action="vehiculos.php" style="display:inline;" onsubmit="return confirmarEliminar('<?= htmlspecialchars($v['placa']) ?>')">
                      <input type="hidden" name="accion" value="eliminar">
                      <input type="hidden" name="id" value="<?= $v['id'] ?>">
                      <button type="submit" class="btn btn-danger btn-sm">🗑️</button>
                    </form>
                    <a href="entrada.php?placa=<?= urlencode($v['placa']) ?>" class="btn btn-primary btn-sm">🚘</a>
                  </div>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php endif; ?>
      </div>
    </div>

  </div>
</main>

<script src="js/app.js"></script>
<script>
  initPlateInput('placa-veh');
  initPhoneInput('tel-veh');
  initTableSearch('search-veh', 'table-veh');

  function confirmarEliminar(placa) {
    return confirm(`¿Eliminar el vehículo con placa ${placa}? Esta acción es irreversible.`);
  }

  // Scroll al formulario si hay vehículo a editar
  <?php if ($editVeh): ?>
  document.getElementById('form-card').scrollIntoView({ behavior:'smooth', block:'start' });
  <?php endif; ?>
</script>
</body>
</html>
