<?php
require_once 'config.php';

// Filtros de búsqueda avanzada (Opción 2)
$desde = $_GET['desde'] ?? '';
$hasta = $_GET['hasta'] ?? '';
$tipo  = $_GET['tipo']  ?? '';

// Construir endpoint con filtros
$params = ['estado=FINALIZADO'];
if ($desde) $params[] = 'desde=' . urlencode($desde);
if ($hasta) $params[] = 'hasta=' . urlencode($hasta);
if ($tipo)  $params[] = 'tipo='  . urlencode($tipo);

$endpoint  = '/registros?' . implode('&', $params);
$res       = apiRequest($endpoint);
$historial = apiOk($res) ? (apiData($res) ?: []) : [];

// Si el backend no soporta filtros, filtramos en PHP como fallback
if (!empty($desde) || !empty($hasta) || !empty($tipo)) {
    $historial = array_filter($historial, function($r) use ($desde, $hasta, $tipo) {
        $salida   = $r['salida'] ?? '';
        $vTipo    = strtoupper($r['vehiculo']['tipo'] ?? '');
        $salidaTs = strtotime($salida);

        if ($desde && $salidaTs < strtotime($desde)) return false;
        if ($hasta && $salidaTs > strtotime($hasta . ' 23:59:59')) return false;
        if ($tipo  && $vTipo !== strtoupper($tipo)) return false;
        return true;
    });
    $historial = array_values($historial);
}

// Totales
$totalTarifa   = array_sum(array_column($historial, 'tarifa'));
$totalRegistros= count($historial);
$tiempoPromedio= 0;
if ($totalRegistros > 0) {
    $tiempos = array_map(function($r) {
        $e = strtotime($r['entrada'] ?? 'now');
        $s = strtotime($r['salida']  ?? 'now');
        return max(0, $s - $e);
    }, $historial);
    $tiempoPromedio = array_sum($tiempos) / $totalRegistros / 60; // minutos
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Historial — Parqueadero Boyacá</title>
  <link rel="stylesheet" href="css/styles.css">
</head>
<body>
<?php require 'navbar.php'; ?>

<main class="main-content">
  <div class="page-header fade-in">
    <div class="page-header-label">// HISTORIAL DE REGISTROS</div>
    <h1 class="page-title">Historial de <span>Salidas</span></h1>
    <p class="page-subtitle">Consulta y filtra todos los registros finalizados</p>
  </div>

  <!-- Stats rápidos -->
  <div class="stats-grid fade-in" style="grid-template-columns:repeat(3,1fr);">
    <div class="stat-card">
      <span class="stat-icon">📋</span>
      <div class="stat-label">Total Registros</div>
      <div class="stat-value orange"><?= $totalRegistros ?></div>
      <div class="stat-sub">en el filtro actual</div>
    </div>
    <div class="stat-card">
      <span class="stat-icon">💰</span>
      <div class="stat-label">Total Recaudado</div>
      <div class="stat-value green"><?= formatCOP($totalTarifa) ?></div>
      <div class="stat-sub">suma de tarifas</div>
    </div>
    <div class="stat-card">
      <span class="stat-icon">⏱️</span>
      <div class="stat-label">Tiempo Promedio</div>
      <div class="stat-value blue">
        <?php
          if ($tiempoPromedio >= 60) echo floor($tiempoPromedio/60) . 'h ' . floor($tiempoPromedio%60) . 'm';
          else echo floor($tiempoPromedio) . 'min';
        ?>
      </div>
      <div class="stat-sub">por vehículo</div>
    </div>
  </div>

  <!-- Filtros de búsqueda avanzada -->
  <div class="card fade-in fade-in-delay-1 mb-24">
    <div class="card-header">
      <div class="card-title">
        <div class="card-icon">🔍</div>
        Búsqueda Avanzada
      </div>
      <?php if ($desde || $hasta || $tipo): ?>
      <a href="historial.php" class="btn btn-secondary btn-sm">✕ Limpiar filtros</a>
      <?php endif; ?>
    </div>
    <div class="card-body">
      <form method="GET" action="historial.php">
        <div class="form-row">
          <div class="form-group" style="margin-bottom:0;">
            <label class="form-label">Fecha Desde</label>
            <input type="date" name="desde" class="form-control" value="<?= htmlspecialchars($desde) ?>">
          </div>
          <div class="form-group" style="margin-bottom:0;">
            <label class="form-label">Fecha Hasta</label>
            <input type="date" name="hasta" class="form-control" value="<?= htmlspecialchars($hasta) ?>">
          </div>
          <div class="form-group" style="margin-bottom:0;">
            <label class="form-label">Tipo de Vehículo</label>
            <select name="tipo" class="form-control">
              <option value="">Todos los tipos</option>
              <option value="CARRO"  <?= $tipo==='CARRO'  ? 'selected':'' ?>>🚗 Carro</option>
              <option value="MOTO"   <?= $tipo==='MOTO'   ? 'selected':'' ?>>🏍️ Moto</option>
              <option value="CAMION" <?= $tipo==='CAMION' ? 'selected':'' ?>>🚛 Camión</option>
            </select>
          </div>
          <div class="form-group" style="margin-bottom:0; display:flex; align-items:flex-end;">
            <button type="submit" class="btn btn-primary w-100">🔍 Filtrar</button>
          </div>
        </div>
      </form>
    </div>
  </div>

  <!-- Tabla historial -->
  <div class="card fade-in fade-in-delay-2">
    <div class="card-header">
      <div class="card-title">
        <div class="card-icon">📋</div>
        Registros Finalizados
        <span class="badge badge-orange" style="margin-left:8px;"><?= $totalRegistros ?></span>
      </div>
      <div class="search-wrapper">
        <span class="search-icon">🔍</span>
        <input type="text" id="search-hist" class="form-control"
          placeholder="Buscar placa..." style="font-size:0.85rem; padding:8px 8px 8px 38px;">
      </div>
    </div>
    <div class="card-body" style="padding:0;">
      <?php if (empty($historial)): ?>
      <div class="empty-state">
        <span class="empty-icon">📋</span>
        <p>No hay registros con los filtros seleccionados.</p>
      </div>
      <?php else: ?>
      <div class="table-wrap">
        <table id="table-hist">
          <thead>
            <tr>
              <th>#</th><th>Placa</th><th>Tipo</th><th>Propietario</th>
              <th>Entrada</th><th>Salida</th><th>Duración</th><th>Tarifa</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach (array_reverse($historial) as $reg):
              $veh     = $reg['vehiculo'] ?? [];
              $tipo    = strtoupper($veh['tipo'] ?? 'CARRO');
              $entTs   = strtotime($reg['entrada'] ?? 'now');
              $salTs   = strtotime($reg['salida']  ?? 'now');
              $durMin  = max(0, ($salTs - $entTs) / 60);
              $durStr  = $durMin >= 60
                       ? floor($durMin/60) . 'h ' . floor($durMin%60) . 'm'
                       : floor($durMin) . 'min';
            ?>
            <tr>
              <td class="text-mono text-muted"><?= $reg['id'] ?></td>
              <td><span class="plate-display"><?= htmlspecialchars($veh['placa'] ?? '-') ?></span></td>
              <td>
                <div class="vehicle-type">
                  <?= vehicleIcon($tipo) ?> <span><?= $tipo ?></span>
                </div>
              </td>
              <td><?= htmlspecialchars($veh['propietario'] ?? '-') ?></td>
              <td class="text-mono" style="font-size:0.78rem;"><?= htmlspecialchars($reg['entrada'] ?? '-') ?></td>
              <td class="text-mono" style="font-size:0.78rem;"><?= htmlspecialchars($reg['salida']  ?? '-') ?></td>
              <td>
                <span class="badge badge-info"><?= $durStr ?></span>
              </td>
              <td class="text-orange fw-bold text-mono"><?= formatCOP($reg['tarifa'] ?? 0) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
          <!-- Total row -->
          <tfoot>
            <tr style="background:rgba(255,107,0,0.06);">
              <td colspan="7" style="padding:14px 16px; font-family:var(--font-mono); font-size:0.75rem; color:var(--text-muted); letter-spacing:1px; text-transform:uppercase;">
                TOTAL (<?= $totalRegistros ?> registros)
              </td>
              <td style="padding:14px 16px; font-weight:900; color:var(--primary); font-family:var(--font-display); font-size:1.1rem;">
                <?= formatCOP($totalTarifa) ?>
              </td>
            </tr>
          </tfoot>
        </table>
      </div>
      <?php endif; ?>
    </div>
  </div>

</main>

<script src="js/app.js"></script>
<script>
  initTableSearch('search-hist', 'table-hist');
</script>
</body>
</html>
