/**
 * PARQUEADERO BOYACÁ — app.js
 * Funciones globales: temporizadores, búsqueda, toasts, utils
 */

/* ── Toast system ───────────────────────────────────────── */
function showToast(title, msg = '', type = 'info', duration = 4000) {
  let container = document.getElementById('toast-container');
  if (!container) {
    container = document.createElement('div');
    container.id = 'toast-container';
    document.body.appendChild(container);
  }

  const icons = { success: '✅', danger: '❌', warning: '⚠️', info: 'ℹ️' };
  const toast = document.createElement('div');
  toast.className = `toast toast-${type}`;
  toast.innerHTML = `
    <span class="toast-icon">${icons[type] || icons.info}</span>
    <div class="toast-body">
      <div class="toast-title">${title}</div>
      ${msg ? `<div class="toast-msg">${msg}</div>` : ''}
    </div>
  `;
  container.appendChild(toast);

  setTimeout(() => {
    toast.classList.add('removing');
    setTimeout(() => toast.remove(), 350);
  }, duration);
}

/* ── Elapsed timer ──────────────────────────────────────── */
function startTimers() {
  document.querySelectorAll('[data-entrada]').forEach(el => {
    const entradaStr = el.dataset.entrada;
    if (!entradaStr) return;

    function update() {
      const entrada = new Date(entradaStr.replace(' ', 'T'));
      if (isNaN(entrada)) { el.textContent = '--:--:--'; return; }

      const diff = Math.max(0, Math.floor((Date.now() - entrada) / 1000));
      const h = Math.floor(diff / 3600);
      const m = Math.floor((diff % 3600) / 60);
      const s = diff % 60;
      el.textContent = `${String(h).padStart(2,'0')}:${String(m).padStart(2,'0')}:${String(s).padStart(2,'0')}`;
    }

    update();
    setInterval(update, 1000);
  });
}

/* ── Table search filter ────────────────────────────────── */
function initTableSearch(inputId, tableId) {
  const input = document.getElementById(inputId);
  const table = document.getElementById(tableId);
  if (!input || !table) return;

  input.addEventListener('input', function () {
    const term = this.value.toLowerCase().trim();
    table.querySelectorAll('tbody tr').forEach(row => {
      const text = row.textContent.toLowerCase();
      row.style.display = text.includes(term) ? '' : 'none';
    });
  });
}

/* ── Plate formatting (uppercase + limit) ───────────────── */
function initPlateInput(inputId) {
  const input = document.getElementById(inputId);
  if (!input) return;
  input.addEventListener('input', function () {
    const pos = this.selectionStart;
    this.value = this.value.toUpperCase().replace(/[^A-Z0-9]/g, '').slice(0, 10);
    this.setSelectionRange(pos, pos);
  });
}

/* ── Phone formatting ────────────────────────────────────── */
function initPhoneInput(inputId) {
  const input = document.getElementById(inputId);
  if (!input) return;
  input.addEventListener('input', function () {
    this.value = this.value.replace(/[^0-9+\-\s]/g, '').slice(0, 15);
  });
}

/* ── Confirm dialog helper ───────────────────────────────── */
function confirmAction(message, onConfirm) {
  const overlay = document.getElementById('confirm-overlay');
  if (!overlay) {
    // fallback
    if (confirm(message)) onConfirm();
    return;
  }
  document.getElementById('confirm-message').textContent = message;
  overlay.classList.add('active');
  document.getElementById('confirm-yes').onclick = () => {
    overlay.classList.remove('active');
    onConfirm();
  };
  document.getElementById('confirm-no').onclick = () => {
    overlay.classList.remove('active');
  };
}

/* ── Modal helpers ───────────────────────────────────────── */
function openModal(id) {
  const el = document.getElementById(id);
  if (el) el.classList.add('active');
}

function closeModal(id) {
  const el = document.getElementById(id);
  if (el) el.classList.remove('active');
}

/* ── Currency formatter ──────────────────────────────────── */
function formatCOP(amount) {
  return new Intl.NumberFormat('es-CO', {
    style: 'currency',
    currency: 'COP',
    minimumFractionDigits: 0,
    maximumFractionDigits: 0,
  }).format(amount);
}

/* ── Vehicle type icon ───────────────────────────────────── */
function vehicleIcon(tipo) {
  const map = { CARRO: '🚗', MOTO: '🏍️', CAMION: '🚛' };
  return map[tipo] || '🚗';
}

/* ── Tarifa estimada (frontend preview) ──────────────────── */
function calcTarifa(entradaStr, tipo) {
  const tarifas = { CARRO: 3000, MOTO: 1500, CAMION: 5000 };
  const entrada = new Date(entradaStr.replace(' ', 'T'));
  if (isNaN(entrada)) return 0;
  const minutos = (Date.now() - entrada) / 60000;
  const horas = Math.max(1, Math.ceil(minutos / 60));
  return horas * (tarifas[tipo] || 3000);
}

/* ── Animate counters ────────────────────────────────────── */
function animateCounter(el, target, duration = 1200) {
  const start = performance.now();
  const from = 0;
  function step(now) {
    const t = Math.min((now - start) / duration, 1);
    const eased = 1 - Math.pow(1 - t, 3);
    el.textContent = Math.round(from + (target - from) * eased);
    if (t < 1) requestAnimationFrame(step);
  }
  requestAnimationFrame(step);
}

/* ── Init on DOMContentLoaded ────────────────────────────── */
document.addEventListener('DOMContentLoaded', () => {
  startTimers();

  // Animate all stat counters
  document.querySelectorAll('[data-count]').forEach(el => {
    const target = parseFloat(el.dataset.count) || 0;
    animateCounter(el, target);
  });

  // Confirm overlay close on backdrop click
  document.querySelectorAll('.modal-overlay').forEach(overlay => {
    overlay.addEventListener('click', e => {
      if (e.target === overlay) overlay.classList.remove('active');
    });
  });

  // Mark active nav link
  const path = window.location.pathname.split('/').pop();
  document.querySelectorAll('.navbar-nav a').forEach(a => {
    const href = a.getAttribute('href') || '';
    if (href === path || (path === '' && href === 'index.php')) {
      a.classList.add('active');
    }
  });
});
