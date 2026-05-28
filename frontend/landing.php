<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Parqueadero Boyacá — Sistema de Gestión</title>
  <link href="https://fonts.googleapis.com/css2?family=Exo+2:wght@300;400;600;700;900&family=Rajdhani:wght@400;600;700&family=Share+Tech+Mono&display=swap" rel="stylesheet">
  <style>
    :root {
      --primary:      #FF6B00;
      --primary-dark: #CC5200;
      --secondary:    #FFB300;
      --accent:       #00D4FF;
      --bg-deep:      #0A0C0F;
      --bg-surface:   #111418;
      --bg-card:      #181C22;
      --text-primary: #F0F2F5;
      --text-secondary:#A0A8B5;
      --success:      #22C55E;
      --font-display: 'Exo 2', sans-serif;
      --font-body:    'Rajdhani', sans-serif;
      --font-mono:    'Share Tech Mono', monospace;
    }

    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

    html, body {
      height: 100%;
      background: var(--bg-deep);
      color: var(--text-primary);
      font-family: var(--font-body);
      overflow-x: hidden;
    }

    /* ── Animated road background ─────────────────────── */
    .road-bg {
      position: fixed;
      inset: 0;
      overflow: hidden;
      z-index: 0;
    }

    /* Grid lines (parking lot markings) */
    .road-bg::before {
      content: '';
      position: absolute;
      inset: 0;
      background-image:
        linear-gradient(rgba(255,107,0,0.05) 1px, transparent 1px),
        linear-gradient(90deg, rgba(255,107,0,0.05) 1px, transparent 1px);
      background-size: 60px 60px;
      animation: gridMove 40s linear infinite;
    }

    @keyframes gridMove {
      from { transform: perspective(800px) rotateX(40deg) translateY(0); }
      to   { transform: perspective(800px) rotateX(40deg) translateY(60px); }
    }

    /* Radial glow center */
    .road-bg::after {
      content: '';
      position: absolute;
      top: 30%;
      left: 50%;
      transform: translate(-50%, -50%);
      width: 900px;
      height: 900px;
      background: radial-gradient(ellipse, rgba(255,107,0,0.12) 0%, rgba(0,212,255,0.05) 40%, transparent 70%);
      animation: breathe 6s ease-in-out infinite alternate;
      pointer-events: none;
    }

    @keyframes breathe {
      0%   { transform: translate(-50%,-50%) scale(1);    opacity: 0.7; }
      100% { transform: translate(-50%,-50%) scale(1.15); opacity: 1;   }
    }

    /* Floating particles */
    .particles {
      position: fixed;
      inset: 0;
      z-index: 0;
      pointer-events: none;
    }

    .particle {
      position: absolute;
      border-radius: 50%;
      animation: float linear infinite;
    }

    @keyframes float {
      0%   { transform: translateY(100vh) rotate(0deg);   opacity: 0; }
      10%  { opacity: 1; }
      90%  { opacity: 1; }
      100% { transform: translateY(-20px) rotate(360deg); opacity: 0; }
    }

    /* Scanning line effect */
    .scan-line {
      position: fixed;
      left: 0; right: 0;
      height: 2px;
      background: linear-gradient(90deg, transparent, var(--primary), transparent);
      opacity: 0.4;
      z-index: 1;
      animation: scan 8s ease-in-out infinite;
      pointer-events: none;
    }

    @keyframes scan {
      0%   { top: -5%; opacity: 0; }
      5%   { opacity: 0.4; }
      95%  { opacity: 0.4; }
      100% { top: 105%; opacity: 0; }
    }

    /* ── Layout ───────────────────────────────────────── */
    .wrapper {
      position: relative;
      z-index: 2;
      min-height: 100vh;
      display: flex;
      flex-direction: column;
    }

    /* ── Header bar ───────────────────────────────────── */
    .top-bar {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 20px 48px;
      border-bottom: 1px solid rgba(255,107,0,0.1);
      backdrop-filter: blur(10px);
    }

    .brand {
      display: flex;
      align-items: center;
      gap: 12px;
    }

    .brand-icon {
      width: 42px;
      height: 42px;
      background: linear-gradient(135deg, var(--primary), var(--primary-dark));
      border-radius: 12px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 22px;
      box-shadow: 0 0 20px rgba(255,107,0,0.4);
      animation: iconPulse 3s ease-in-out infinite;
    }

    @keyframes iconPulse {
      0%,100% { box-shadow: 0 0 20px rgba(255,107,0,0.4); }
      50%      { box-shadow: 0 0 40px rgba(255,107,0,0.7); }
    }

    .brand-name {
      font-family: var(--font-display);
      font-weight: 900;
      font-size: 1.2rem;
      letter-spacing: 0.5px;
    }

    .brand-tag {
      font-family: var(--font-mono);
      font-size: 0.62rem;
      color: var(--primary);
      letter-spacing: 3px;
      text-transform: uppercase;
      display: block;
    }

    .top-status {
      display: flex;
      align-items: center;
      gap: 8px;
      font-family: var(--font-mono);
      font-size: 0.75rem;
      color: var(--text-secondary);
    }

    .status-dot-live {
      width: 8px;
      height: 8px;
      border-radius: 50%;
      background: var(--success);
      box-shadow: 0 0 10px var(--success);
      animation: livePulse 1.5s ease-in-out infinite;
    }

    @keyframes livePulse {
      0%,100% { opacity:1; transform:scale(1); box-shadow: 0 0 10px var(--success); }
      50%      { opacity:0.5; transform:scale(0.8); box-shadow: 0 0 4px var(--success); }
    }

    /* ── Hero ─────────────────────────────────────────── */
    .hero {
      flex: 1;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      text-align: center;
      padding: 60px 32px;
    }

    .hero-eyebrow {
      font-family: var(--font-mono);
      font-size: 0.78rem;
      color: var(--primary);
      letter-spacing: 4px;
      text-transform: uppercase;
      margin-bottom: 24px;
      opacity: 0;
      animation: reveal 0.8s 0.3s ease forwards;
    }

    @keyframes reveal {
      from { opacity: 0; transform: translateY(20px); }
      to   { opacity: 1; transform: translateY(0); }
    }

    /* Big animated title */
    .hero-title {
      font-family: var(--font-display);
      font-weight: 900;
      font-size: clamp(3rem, 8vw, 7rem);
      line-height: 0.95;
      letter-spacing: -2px;
      margin-bottom: 24px;
      opacity: 0;
      animation: reveal 0.8s 0.5s ease forwards;
    }

    .hero-title .line1 { display: block; color: var(--text-primary); }
    .hero-title .line2 {
      display: block;
      background: linear-gradient(90deg, var(--primary), var(--secondary), var(--primary));
      background-size: 200% auto;
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      background-clip: text;
      animation: gradientShift 4s linear infinite;
    }

    @keyframes gradientShift {
      0%   { background-position: 0% center; }
      100% { background-position: 200% center; }
    }

    .hero-subtitle {
      font-size: 1.25rem;
      color: var(--text-secondary);
      max-width: 600px;
      margin: 0 auto 48px;
      line-height: 1.6;
      font-weight: 400;
      opacity: 0;
      animation: reveal 0.8s 0.7s ease forwards;
    }

    /* CTA buttons */
    .hero-cta {
      display: flex;
      gap: 16px;
      flex-wrap: wrap;
      justify-content: center;
      margin-bottom: 72px;
      opacity: 0;
      animation: reveal 0.8s 0.9s ease forwards;
    }

    .btn-hero-primary {
      display: inline-flex;
      align-items: center;
      gap: 10px;
      padding: 16px 36px;
      background: linear-gradient(135deg, var(--primary), var(--primary-dark));
      color: #fff;
      border-radius: 12px;
      font-family: var(--font-display);
      font-weight: 800;
      font-size: 1.05rem;
      text-decoration: none;
      box-shadow: 0 8px 32px rgba(255,107,0,0.4);
      transition: all 0.3s ease;
      position: relative;
      overflow: hidden;
      letter-spacing: 0.3px;
    }

    .btn-hero-primary::before {
      content: '';
      position: absolute;
      top: 0; left: -100%;
      width: 100%; height: 100%;
      background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
      transition: left 0.5s ease;
    }

    .btn-hero-primary:hover::before { left: 100%; }
    .btn-hero-primary:hover {
      transform: translateY(-4px) scale(1.02);
      box-shadow: 0 16px 48px rgba(255,107,0,0.55);
    }

    .btn-hero-secondary {
      display: inline-flex;
      align-items: center;
      gap: 10px;
      padding: 16px 36px;
      background: rgba(255,255,255,0.05);
      color: var(--text-primary);
      border: 1px solid rgba(255,255,255,0.12);
      border-radius: 12px;
      font-family: var(--font-display);
      font-weight: 700;
      font-size: 1.05rem;
      text-decoration: none;
      transition: all 0.3s ease;
      backdrop-filter: blur(10px);
    }

    .btn-hero-secondary:hover {
      background: rgba(255,107,0,0.1);
      border-color: rgba(255,107,0,0.3);
      transform: translateY(-4px);
    }

    /* ── Feature cards ────────────────────────────────── */
    .features {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 20px;
      max-width: 900px;
      width: 100%;
      margin: 0 auto;
      opacity: 0;
      animation: reveal 1s 1.1s ease forwards;
    }

    .feature-card {
      background: rgba(255,255,255,0.03);
      border: 1px solid rgba(255,255,255,0.07);
      border-radius: 16px;
      padding: 28px 24px;
      text-align: left;
      backdrop-filter: blur(12px);
      transition: all 0.3s ease;
      position: relative;
      overflow: hidden;
      text-decoration: none;
      color: inherit;
      display: block;
    }

    .feature-card::before {
      content: '';
      position: absolute;
      top: 0; left: 0; right: 0;
      height: 2px;
      background: linear-gradient(90deg, var(--primary), var(--secondary));
      transform: scaleX(0);
      transform-origin: left;
      transition: transform 0.4s ease;
    }

    .feature-card:hover::before { transform: scaleX(1); }

    .feature-card:hover {
      background: rgba(255,107,0,0.07);
      border-color: rgba(255,107,0,0.2);
      transform: translateY(-6px);
      box-shadow: 0 20px 48px rgba(0,0,0,0.4), 0 0 30px rgba(255,107,0,0.12);
    }

    .feature-icon {
      font-size: 2.2rem;
      margin-bottom: 14px;
      display: block;
      filter: drop-shadow(0 0 8px rgba(255,107,0,0.4));
    }

    .feature-title {
      font-family: var(--font-display);
      font-weight: 700;
      font-size: 1rem;
      color: var(--text-primary);
      margin-bottom: 8px;
    }

    .feature-desc {
      font-size: 0.85rem;
      color: var(--text-secondary);
      line-height: 1.5;
    }

    .feature-badge {
      display: inline-block;
      margin-top: 14px;
      padding: 3px 10px;
      background: rgba(255,107,0,0.12);
      color: var(--primary);
      border: 1px solid rgba(255,107,0,0.2);
      border-radius: 999px;
      font-family: var(--font-mono);
      font-size: 0.65rem;
      letter-spacing: 1.5px;
      text-transform: uppercase;
    }

    /* ── Car animation ────────────────────────────────── */
    .car-track {
      position: fixed;
      bottom: 0;
      left: 0;
      right: 0;
      height: 60px;
      z-index: 1;
      pointer-events: none;
      overflow: hidden;
    }

    .car-track-line {
      position: absolute;
      bottom: 28px;
      left: 0;
      right: 0;
      height: 2px;
      background: repeating-linear-gradient(90deg,
        rgba(255,179,0,0.6) 0px, rgba(255,179,0,0.6) 30px,
        transparent 30px, transparent 60px);
      animation: roadMove 1.5s linear infinite;
    }

    @keyframes roadMove {
      from { background-position: 0 0; }
      to   { background-position: 60px 0; }
    }

    .car-anim {
      position: absolute;
      bottom: 10px;
      font-size: 2rem;
      animation: carDrive 18s linear infinite;
      filter: drop-shadow(4px 0 12px rgba(255,107,0,0.6));
    }

    .car-anim-2 {
      bottom: 14px;
      font-size: 1.4rem;
      animation: carDrive2 25s linear infinite;
      opacity: 0.6;
    }

    @keyframes carDrive {
      from { left: -80px; }
      to   { left: calc(100% + 80px); }
    }

    @keyframes carDrive2 {
      from { left: calc(100% + 60px); transform: scaleX(-1); }
      to   { left: -60px; transform: scaleX(-1); }
    }

    /* ── Footer strip ─────────────────────────────────── */
    .footer-strip {
      text-align: center;
      padding: 20px;
      font-family: var(--font-mono);
      font-size: 0.68rem;
      color: rgba(255,255,255,0.2);
      letter-spacing: 2px;
      border-top: 1px solid rgba(255,255,255,0.04);
      position: relative;
      z-index: 2;
    }

    .ticker {
      overflow: hidden;
      white-space: nowrap;
      font-family: var(--font-mono);
      font-size: 0.7rem;
      color: rgba(255,107,0,0.5);
      letter-spacing: 2px;
      padding: 8px 0;
      border-top: 1px solid rgba(255,107,0,0.1);
      border-bottom: 1px solid rgba(255,107,0,0.1);
      position: relative;
      z-index: 2;
    }

    .ticker-inner {
      display: inline-block;
      animation: ticker 30s linear infinite;
    }

    @keyframes ticker {
      from { transform: translateX(100vw); }
      to   { transform: translateX(-100%); }
    }

    @media (max-width:768px) {
      .features { grid-template-columns: 1fr; }
      .top-bar  { padding: 16px 20px; }
      .hero     { padding: 40px 20px; }
      .hero-cta { flex-direction: column; align-items: center; }
    }
  </style>
</head>
<body>

<!-- Background FX -->
<div class="road-bg"></div>
<div class="scan-line"></div>

<!-- Particles -->
<div class="particles" id="particles"></div>

<!-- Car animation track -->
<div class="car-track">
  <div class="car-track-line"></div>
  <span class="car-anim">🚗</span>
  <span class="car-anim car-anim-2">🏍️</span>
</div>

<!-- Ticker -->
<div class="ticker">
  <span class="ticker-inner">
    🅿️ PARQUEADERO BOYACÁ &nbsp;&nbsp;·&nbsp;&nbsp;
    SISTEMA DE GESTIÓN v2.0 &nbsp;&nbsp;·&nbsp;&nbsp;
    ARQUITECTURA REST: PHP + JAVA &nbsp;&nbsp;·&nbsp;&nbsp;
    TARIFAS: CARRO $3.000/H · MOTO $1.500/H · CAMIÓN $5.000/H &nbsp;&nbsp;·&nbsp;&nbsp;
    SENA CIMM · PROGRAMA ADSO · REGIONAL BOYACÁ &nbsp;&nbsp;·&nbsp;&nbsp;
    🅿️ PARQUEADERO BOYACÁ &nbsp;&nbsp;·&nbsp;&nbsp;
    SISTEMA DE GESTIÓN v2.0 &nbsp;&nbsp;·&nbsp;&nbsp;
    ARQUITECTURA REST: PHP + JAVA &nbsp;&nbsp;·&nbsp;&nbsp;
  </span>
</div>

<!-- Main wrapper -->
<div class="wrapper">

  <!-- Top bar -->
  <header class="top-bar">
    <div class="brand">
      <div class="brand-icon">🅿️</div>
      <div>
        <span class="brand-name">Parqueadero Boyacá</span>
        <span class="brand-tag">Sistema de gestión · v2.0</span>
      </div>
    </div>
    <div class="top-status">
      <span class="status-dot-live"></span>
      SISTEMA EN LÍNEA
    </div>
  </header>

  <!-- Hero section -->
  <section class="hero">

    <div class="hero-eyebrow">⚡ Sistema de Gestión Inteligente · SENA CIMM · ADSO</div>

    <h1 class="hero-title">
      <span class="line1">PARQUEADERO</span>
      <span class="line2">BOYACÁ</span>
    </h1>

    <p class="hero-subtitle">
      Plataforma profesional para el control de ingresos, salidas y facturación de vehículos.
      Arquitectura cliente-servidor con PHP + Java REST API.
    </p>

    <div class="hero-cta">
      <a href="index.php" class="btn-hero-primary">
        🚀 Ingresar al Sistema
      </a>
      <a href="entrada.php" class="btn-hero-secondary">
        🚘 Registrar Entrada
      </a>
    </div>

    <!-- Feature cards -->
    <div class="features">
      <a href="entrada.php" class="feature-card">
        <span class="feature-icon">🚘</span>
        <div class="feature-title">Control de Acceso</div>
        <div class="feature-desc">Registro de entradas con búsqueda por placa. Detección automática de vehículos ya adentro.</div>
        <span class="feature-badge">Tiempo real</span>
      </a>

      <a href="salida.php" class="feature-card">
        <span class="feature-icon">💰</span>
        <div class="feature-title">Facturación Automática</div>
        <div class="feature-desc">Cálculo preciso de tarifas por hora según tipo de vehículo. Mínimo 1 hora, redondeo al alza.</div>
        <span class="feature-badge">COP · Automático</span>
      </a>

      <a href="reportes.php" class="feature-card">
        <span class="feature-icon">📊</span>
        <div class="feature-title">Reportes & Análisis</div>
        <div class="feature-desc">Ingresos del día, histórico semanal y desglose por tipo de vehículo. Toma decisiones con datos.</div>
        <span class="feature-badge">Dashboard</span>
      </a>

      <a href="vehiculos.php" class="feature-card">
        <span class="feature-icon">🔧</span>
        <div class="feature-title">Gestión de Vehículos</div>
        <div class="feature-desc">CRUD completo de vehículos. Registra propietarios, tipos y teléfonos en segundos.</div>
        <span class="feature-badge">CRUD · DAO</span>
      </a>

      <a href="historial.php" class="feature-card">
        <span class="feature-icon">📋</span>
        <div class="feature-title">Historial Completo</div>
        <div class="feature-desc">Búsqueda avanzada por fechas y tipo. Consulta todo el historial de entradas y salidas.</div>
        <span class="feature-badge">Filtros avanzados</span>
      </a>

      <div class="feature-card" style="cursor:default;">
        <span class="feature-icon">🔗</span>
        <div class="feature-title">Arquitectura REST</div>
        <div class="feature-desc">Frontend PHP en Apache + Backend Java en Tomcat. Comunicación segura vía HTTP/JSON con CORS.</div>
        <span class="feature-badge">API REST</span>
      </div>
    </div>

  </section>

  <footer class="footer-strip">
    SENA · CENTRO INDUSTRIAL DE MANUFACTURA Y MANTENIMIENTO · REGIONAL BOYACÁ · 2026
  </footer>

</div>

<script>
  // Generate floating particles
  const container = document.getElementById('particles');
  const colors = ['#FF6B00', '#FFB300', '#00D4FF', '#22C55E'];

  for (let i = 0; i < 30; i++) {
    const p = document.createElement('div');
    p.className = 'particle';
    const size = Math.random() * 4 + 2;
    const color = colors[Math.floor(Math.random() * colors.length)];
    p.style.cssText = `
      width: ${size}px;
      height: ${size}px;
      background: ${color};
      left: ${Math.random() * 100}%;
      opacity: 0;
      animation-duration: ${Math.random() * 15 + 10}s;
      animation-delay: ${Math.random() * 15}s;
      box-shadow: 0 0 ${size * 3}px ${color};
    `;
    container.appendChild(p);
  }
</script>
</body>
</html>
