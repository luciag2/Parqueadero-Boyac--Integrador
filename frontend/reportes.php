<?php
require_once 'config.php';

// Intentar endpoint de reporte del backend (Opción 1)
$resReporte = apiRequest('/registros/reporte');
$reporte    = null;

if (apiOk($resReporte)) {
    $reporte = apiData($resReporte);
} else {
    // Fallback: calcular en PHP desde historial del día
    $resHist = apiRequest('/registros?estado=FINALIZADO');
    $hist    = apiOk($resHist) ? (apiData($resHist) ?: []) : [];

    $hoy         = date('Y-m-d');
    $salidas_hoy = array_filter($hist, fn($r) => str_starts_with($r['salida'] ?? '', $hoy));
    $salidas_hoy = array_values($salidas_hoy);

    $totalDia    = array_sum(array_column($salidas_hoy, 'tarifa'));
    $cantidad    = count($salidas_hoy);

    // Agrupar por tipo
    $porTipo = ['CARRO'=>['count'=>0,'total'=>0], 'MOTO'=>['count'=>0,'total'=>0], 'CAMION'=>['count'=>0,'total'=>0]];
    foreach ($salidas_hoy as $r) {
        $t = strtoupper($r['vehiculo']['tipo'] ?? 'CARRO');
        if (isset($porTipo[$t])) {
            $porTipo[$t]['count']++;
            $porTipo[$t]['total'] += $r['tarifa'] ?? 0;
        }
    }

    $reporte = [
        'fecha'          => $hoy,
        'totalDia'       => $totalDia,
        'cantidadSalidas'=> $cantidad,
        'porTipo'        => $porTipo,
        'registros'      => $salidas_hoy,
    ];
}

// Stats semanales para gráfico (últimos 7 días)
$resAll = apiRequest('/registros?estado=FINALIZADO');
$all    = apiOk($resAll) ? (apiData($resAll) ?: []) : [];
$semana = [];
for ($i = 6; $i >= 0; $i--) {
    $dia    = date('Y-m-d', strtotime("-{$i} days"));
    $label  = date('D', strtotime($dia));
    $regs   = array_filter($all, fn($r) => str_starts_with($r['salida'] ?? '', $dia));
    $semana[]= [
        'dia'   => $dia,
        'label' => $label,
        'total' => array_sum(array_column($regs, 'tarifa')),
        'count' => count($regs),
    ];
}
$maxVal = max(array_column($semana, 'total'), 1);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Reportes — Parqueadero Boyacá</title>
  <link rel="stylesheet" href="css/styles.css">
  <style>
    .bar-chart {
      display: flex;
      align-items: flex-end;
      gap: 12px;
      height: 180px;
      padding: 0 8px;
    }
    .bar-col {
      flex: 1;
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 6px;
      height: 100%;
      justify-content: flex-end;
    }
    .bar-fill {
      width: 100%;
      border-radius: 6px 6px 0 0;
      background: linear-gradient(180deg, var(--primary), var(--primary-dark));
      position: relative;
      min-height: 4px;
      transition: height 1s cubic-bezier(0.34,1.56,0.64,1);
      cursor: pointer;
    }
    .bar-fill.today {
      background: linear-gradient(180deg, var(--secondary), var(--primary));
      box-shadow: 0 -4px 20px var(--primary-glow);
    }
    .bar-fill:hover { opacity: 0.85; }
    .bar-val {
      font-family: var(--font-mono);
      font-size: 0.6rem;
      color: var(--text-muted);
      white-space: nowrap;
      text-align: center;
    }
    .bar-label {
      font-family: var(--font-mono);
      font-size: 0.68rem;
      color: var(--text-secondary);
      letter-spacing: 1px;
      text-transform: uppercase;
    }
  </style>
</head>
<body>
<?php require 'navbar.php'; ?>

<main class="main-content">
  <div class="page-header fade-in">
    <div class="page-header-label">// ANÁLISIS FINANCIERO</div>
    <h1 class="page-title">Reportes de <span>Ingresos</span></h1>
    <p class="page-subtitle">Resumen financiero del parqueadero — <?= date('d \d\e F, Y') ?></p>
  </div>

  <!-- KPIs del día -->
  <div class="stats-grid fade-in">
    <div class="stat-card">
      <span class="stat-icon">💰</span>
      <div class="stat-label">Ingresos Hoy</div>
      <div class="stat-value orange"><?= formatCOP($reporte['totalDia'] ?? 0) ?></div>
      <div class="stat-sub">Total recaudado</div>
    </div>
    <div class="stat-card">
      <span class="stat-icon">🚗</span>
      <div class="stat-label">Salidas Hoy</div>
      <div class="stat-value green" data-count="<?= $reporte['cantidadSalidas'] ?? 0 ?>"><?= $reporte['cantidadSalidas'] ?? 0 ?></div>
      <div class="stat-sub">Vehículos cobrados</div>
    </div>
    <div class="stat-card">
      <span class="stat-icon">📈</span>
      <div class="stat-label">Ticket Promedio</div>
      <div class="stat-value blue">
        <?php
          $cnt = $reporte['cantidadSalidas'] ?? 0;
          echo $cnt > 0 ? formatCOP(($reporte['totalDia'] ?? 0) / $cnt) : '$0';
        ?>
      </div>
      <div class="stat-sub">Por vehículo</div>
    </div>
    <div class="stat-card">
      <span class="stat-icon">📅</span>
      <div class="stat-label">Fecha</div>
      <div class="stat-value" style="font-size:1.4rem; color:var(--text-primary);"><?= date('d/m/Y') ?></div>
      <div class="stat-sub"><?= date('l') ?></div>
    </div>
  </div>

  <div style="display:grid; grid-template-columns:1fr 1fr; gap:24px;">

    <!-- Gráfico semanal -->
    <div class="card fade-in fade-in-delay-1">
      <div class="card-header">
        <div class="card-title">
          <div class="card-icon">📊</div>
          Ingresos — Últimos 7 Días
        </div>
      </div>
      <div class="card-body">
        <div class="bar-chart" id="weekly-chart">
          <?php foreach ($semana as $dia):
            $pct = $maxVal > 0 ? ($dia['total'] / $maxVal * 100) : 0;
            $esHoy = $dia['dia'] === date('Y-m-d');
          ?>
          <div class="bar-col">
            <div class="bar-val"><?= $dia['total'] > 0 ? formatCOP($dia['total']) : '' ?></div>
            <div class="bar-fill <?= $esHoy ? 'today' : '' ?>"
                 style="height:0%"
                 data-pct="<?= $pct ?>%"
                 title="<?= $dia['dia'] ?>: <?= formatCOP($dia['total']) ?> (<?= $dia['count'] ?> salidas)">
            </div>
            <div class="bar-label"><?= $dia['label'] ?></div>
          </div>
          <?php endforeach; ?>
        </div>
        <div class="text-center text-muted mt-8" style="font-size:0.78rem; font-family:var(--font-mono);">
          Máximo: <?= formatCOP($maxVal) ?> · Hoy resaltado en naranja
        </div>
      </div>
    </div>

    <!-- Desglose por tipo -->
    <div class="card fade-in fade-in-delay-2">
      <div class="card-header">
        <div class="card-title">
          <div class="card-icon">🏷️</div>
          Desglose por Tipo de Vehículo (Hoy)
        </div>
      </div>
      <div class="card-body">
        <?php
          $porTipo = $reporte['porTipo'] ?? ['CARRO'=>['count'=>0,'total'=>0],'MOTO'=>['count'=>0,'total'=>0],'CAMION'=>['count'=>0,'total'=>0]];
          $totalT  = max(array_sum(array_column($porTipo,'total')), 1);
          $colorMap= ['CARRO'=>'var(--primary)','MOTO'=>'var(--accent)','CAMION'=>'var(--secondary)'];
        ?>
        <?php foreach ($porTipo as $t => $data):
          $pct = round(($data['total'] / $totalT) * 100);
        ?>
        <div style="margin-bottom:20px;">
          <div class="d-flex justify-between mb-8">
            <span style="font-family:var(--font-display); font-weight:700;">
              <?= vehicleIcon($t) ?> <?= $t ?>
            </span>
            <span class="text-mono" style="font-size:0.82rem; color:var(--text-secondary);">
              <?= $data['count'] ?> salidas · <?= formatCOP($data['total']) ?>
            </span>
          </div>
          <div style="height:8px; background:var(--bg-deep); border-radius:99px; overflow:hidden;">
            <div style="height:100%; width:<?= $pct ?>%; background:<?= $colorMap[$t] ?? 'var(--primary)' ?>; border-radius:99px; transition:width 1.2s cubic-bezier(0.34,1.56,0.64,1); box-shadow: 0 0 10px <?= $colorMap[$t] ?? 'var(--primary)' ?>55;">
            </div>
          </div>
          <div style="text-align:right; font-family:var(--font-mono); font-size:0.68rem; color:var(--text-muted); margin-top:4px;"><?= $pct ?>%</div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>

  </div>

  <!-- Detalle de salidas del día -->
  <?php if (!empty($reporte['registros'])): ?>
  <div class="card fade-in fade-in-delay-3 mt-24" style="margin-top:24px;">
    <div class="card-header">
      <div class="card-title">
        <div class="card-icon">📋</div>
        Detalle de Salidas de Hoy
        <span class="badge badge-orange" style="margin-left:8px;"><?= count($reporte['registros']) ?></span>
      </div>
      <a href="historial.php?desde=<?= date('Y-m-d') ?>&hasta=<?= date('Y-m-d') ?>" class="btn btn-secondary btn-sm">Ver en historial</a>
    </div>
    <div class="card-body" style="padding:0;">
      <div class="table-wrap">
        <table>
          <thead>
            <tr><th>ID</th><th>Placa</th><th>Tipo</th><th>Propietario</th><th>Entrada</th><th>Salida</th><th>Tarifa</th></tr>
          </thead>
          <tbody>
            <?php foreach (array_reverse($reporte['registros']) as $r):
              $veh  = $r['vehiculo'] ?? [];
              $tipo = strtoupper($veh['tipo'] ?? 'CARRO');
            ?>
            <tr>
              <td class="text-mono text-muted"><?= $r['id'] ?></td>
              <td><span class="plate-display"><?= htmlspecialchars($veh['placa'] ?? '-') ?></span></td>
              <td><?= vehicleIcon($tipo) ?> <?= $tipo ?></td>
              <td><?= htmlspecialchars($veh['propietario'] ?? '-') ?></td>
              <td class="text-mono" style="font-size:0.78rem;"><?= htmlspecialchars($r['entrada'] ?? '-') ?></td>
              <td class="text-mono" style="font-size:0.78rem;"><?= htmlspecialchars($r['salida'] ?? '-') ?></td>
              <td class="text-orange fw-bold"><?= formatCOP($r['tarifa'] ?? 0) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
          <tfoot>
            <tr style="background:rgba(255,107,0,0.06);">
              <td colspan="6" style="padding:14px 16px; font-family:var(--font-mono); font-size:0.75rem; color:var(--text-muted); text-transform:uppercase; letter-spacing:1px;">
                TOTAL DEL DÍA
              </td>
              <td style="padding:14px 16px; font-weight:900; color:var(--primary); font-family:var(--font-display); font-size:1.2rem;">
                <?= formatCOP($reporte['totalDia'] ?? 0) ?>
              </td>
            </tr>
          </tfoot>
        </table>
      </div>
    </div>
  </div>
  <?php endif; ?>

</main>

<script src="js/app.js"></script>
<script>
  // Animate bars on load
  window.addEventListener('load', () => {
    setTimeout(() => {
      document.querySelectorAll('.bar-fill').forEach((bar, i) => {
        setTimeout(() => {
          bar.style.height = bar.dataset.pct;
        }, i * 80);
      });
    }, 300);
  });
</script>
</body>
</html>
