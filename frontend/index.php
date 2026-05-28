<?php
require_once 'config.php';

// Fetch active registros
$resActivos  = apiRequest('/registros');
$activos     = apiOk($resActivos) ? (apiData($resActivos) ?: []) : [];

// Fetch historial finalizado
$resHist     = apiRequest('/registros?estado=FINALIZADO');
$historial   = apiOk($resHist) ? (apiData($resHist) ?: []) : [];

// Fetch all vehicles
$resVeh      = apiRequest('/vehiculos');
$vehiculos   = apiOk($resVeh) ? (apiData($resVeh) ?: []) : [];

$totalActivos  = count($activos);
$totalVehiculos= count($vehiculos);
$totalSalidas  = count($historial);
$ingresosDia   = array_sum(array_column($historial, 'tarifa'));

// Group by type
$countTipos = ['CARRO' => 0, 'MOTO' => 0, 'CAMION' => 0];
foreach ($activos as $r) {
    $tipo = strtoupper($r['vehiculo']['tipo'] ?? '');
    if (isset($countTipos[$tipo])) $countTipos[$tipo]++;
}

$backendOk = apiOk($resActivos);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Panel Principal — Parqueadero Boyacá</title>
  <link rel="stylesheet" href="css/styles.css">
</head>
<body>

<?php require 'navbar.php'; ?>

<main class="main-content">

  <?php if (!$backendOk): ?>
  <div class="alert alert-danger fade-in">
    <span class="alert-icon">🔴</span>
    <div>
      <strong>Sin conexión al backend Java.</strong>
      Verifique que Apache Tomcat esté corriendo en <code>localhost:8080</code> y que el WAR esté desplegado correctamente.
    </div>
  </div>
  <?php endif; ?>

  <!-- Page Header -->
  <div class="page-header fade-in">
    <div class="page-header-label">// PANEL PRINCIPAL</div>
    <h1 class="page-title">Panel de <span>Control</span></h1>
    <p class="page-subtitle">Monitoreo en tiempo real del parqueadero</p>
  </div>

  <!-- Stats -->
  <div class="stats-grid">
    <div class="stat-card fade-in fade-in-delay-1">
      <span class="stat-icon">🚗</span>
      <div class="stat-label">Vehículos Adentro</div>
      <div class="stat-value orange" data-count="<?= $totalActivos ?>"><?= $totalActivos ?></div>
      <div class="stat-sub">Registros activos ahora</div>
    </div>
    <div class="stat-card fade-in fade-in-delay-2">
      <span class="stat-icon">📋</span>
      <div class="stat-label">Vehículos Registrados</div>
      <div class="stat-value blue" data-count="<?= $totalVehiculos ?>"><?= $totalVehiculos ?></div>
      <div class="stat-sub">En el sistema</div>
    </div>
    <div class="stat-card fade-in fade-in-delay-3">
      <span class="stat-icon">✅</span>
      <div class="stat-label">Salidas Hoy</div>
      <div class="stat-value green" data-count="<?= $totalSalidas ?>"><?= $totalSalidas ?></div>
      <div class="stat-sub">Registros finalizados</div>
    </div>
    <div class="stat-card fade-in fade-in-delay-4">
      <span class="stat-icon">💰</span>
      <div class="stat-label">Ingresos Acumulados</div>
      <div class="stat-value yellow"><?= formatCOP($ingresosDia) ?></div>
      <div class="stat-sub">Total recaudado</div>
    </div>
  </div>

  <!-- Quick actions -->
  <div class="d-flex gap-12 mb-24 fade-in" style="flex-wrap:wrap;">
    <a href="entrada.php" class="btn btn-primary btn-lg">🚘 Registrar Entrada</a>
    <a href="salida.php"  class="btn btn-success btn-lg">🚪 Registrar Salida</a>
    <a href="vehiculos.php" class="btn btn-secondary btn-lg">🔧 Gestionar Vehículos</a>
    <a href="reportes.php"  class="btn btn-secondary btn-lg">📊 Ver Reportes</a>
  </div>

  <!-- Active vehicles table -->
  <div class="card fade-in">
    <div class="card-header">
      <div class="card-title">
        <div class="card-icon">🅿️</div>
        Vehículos Actualmente en el Parqueadero
        <?php if ($totalActivos > 0): ?>
        <span class="badge badge-orange" style="margin-left:8px;"><?= $totalActivos ?> activos</span>
        <?php endif; ?>
      </div>
      <div class="d-flex gap-12 align-center">
        <!-- Type summary -->
        <?php foreach ($countTipos as $tipo => $cnt): if ($cnt === 0) continue; ?>
        <span class="badge badge-warning"><?= vehicleIcon($tipo) ?> <?= $cnt ?> <?= ucfirst(strtolower($tipo)) ?></span>
        <?php endforeach; ?>
        <div class="search-wrapper">
          <span class="search-icon">🔍</span>
          <input type="text" class="form-control" id="search-activos" placeholder="Buscar placa..." style="font-size:0.85rem; padding:8px 8px 8px 38px;">
        </div>
      </div>
    </div>
    <div class="card-body" style="padding:0;">
      <?php if (empty($activos)): ?>
      <div class="empty-state">
        <span class="empty-icon">🅿️</span>
        <p>El parqueadero está vacío en este momento.</p>
        <a href="entrada.php" class="btn btn-primary mt-16">Registrar primera entrada</a>
      </div>
      <?php else: ?>
      <div class="table-wrap">
        <table id="table-activos">
          <thead>
            <tr>
              <th>#</th>
              <th>Placa</th>
              <th>Tipo</th>
              <th>Propietario</th>
              <th>Teléfono</th>
              <th>Hora Entrada</th>
              <th>Tiempo</th>
              <th>Tarifa Est.</th>
              <th>Acción</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($activos as $i => $reg):
              $veh    = $reg['vehiculo'] ?? [];
              $tipo   = strtoupper($veh['tipo'] ?? 'CARRO');
              $tarifas= ['CARRO'=>3000,'MOTO'=>1500,'CAMION'=>5000];
              $tarHora= $tarifas[$tipo] ?? 3000;
            ?>
            <tr>
              <td class="text-mono text-muted"><?= $reg['id'] ?></td>
              <td><span class="plate-display"><?= htmlspecialchars($veh['placa'] ?? '-') ?></span></td>
              <td>
                <div class="vehicle-type">
                  <?= vehicleIcon($tipo) ?>
                  <span><?= htmlspecialchars($tipo) ?></span>
                </div>
              </td>
              <td><?= htmlspecialchars($veh['propietario'] ?? '-') ?></td>
              <td class="text-mono" style="font-size:0.85rem;"><?= htmlspecialchars($veh['telefono'] ?? '-') ?></td>
              <td class="text-mono" style="font-size:0.82rem;"><?= htmlspecialchars($reg['entrada'] ?? '-') ?></td>
              <td>
                <span class="timer-display" data-entrada="<?= htmlspecialchars($reg['entrada'] ?? '') ?>">--:--:--</span>
              </td>
              <td class="text-orange fw-bold text-mono">
                <?= formatCOP($tarHora) ?>/h
              </td>
              <td>
                <a href="salida.php?registro_id=<?= $reg['id'] ?>" class="btn btn-success btn-sm">
                  🚪 Salida
                </a>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Recent history -->
  <?php if (!empty($historial)): ?>
  <div class="card fade-in mt-24">
    <div class="card-header">
      <div class="card-title">
        <div class="card-icon">📋</div>
        Últimas Salidas Registradas
      </div>
      <a href="historial.php" class="btn btn-secondary btn-sm">Ver todo →</a>
    </div>
    <div class="card-body" style="padding:0;">
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Placa</th><th>Tipo</th><th>Propietario</th>
              <th>Entrada</th><th>Salida</th><th>Tarifa</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach (array_slice(array_reverse($historial), 0, 5) as $reg):
              $veh  = $reg['vehiculo'] ?? [];
              $tipo = strtoupper($veh['tipo'] ?? 'CARRO');
            ?>
            <tr>
              <td><span class="plate-display"><?= htmlspecialchars($veh['placa'] ?? '-') ?></span></td>
              <td><?= vehicleIcon($tipo) ?> <?= $tipo ?></td>
              <td><?= htmlspecialchars($veh['propietario'] ?? '-') ?></td>
              <td class="text-mono" style="font-size:0.8rem;"><?= htmlspecialchars($reg['entrada'] ?? '-') ?></td>
              <td class="text-mono" style="font-size:0.8rem;"><?= htmlspecialchars($reg['salida'] ?? '-') ?></td>
              <td class="text-orange fw-bold"><?= formatCOP($reg['tarifa'] ?? 0) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <?php endif; ?>

</main>

<script src="js/app.js"></script>
<script>
  initTableSearch('search-activos', 'table-activos');
</script>
</body>
</html>
