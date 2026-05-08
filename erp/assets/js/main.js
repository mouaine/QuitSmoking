/* ERP DR SUD — Main JS */

// ── Sidebar Toggle ──
const sidebar = document.getElementById('sidebar');
const toggle  = document.getElementById('sidebarToggle');
if (toggle && sidebar) {
  toggle.addEventListener('click', () => sidebar.classList.toggle('open'));
  document.addEventListener('click', e => {
    if (window.innerWidth < 768 && !sidebar.contains(e.target) && !toggle.contains(e.target)) {
      sidebar.classList.remove('open');
    }
  });
}

// ── Tabs ──
document.querySelectorAll('.tabs').forEach(tabGroup => {
  const btns   = tabGroup.querySelectorAll('.tab-btn');
  const panels = tabGroup.closest('[data-tabs-parent]') || tabGroup.parentElement;
  btns.forEach(btn => {
    btn.addEventListener('click', () => {
      const target = btn.dataset.tab;
      btns.forEach(b => b.classList.toggle('active', b === btn));
      panels.querySelectorAll('.tab-panel').forEach(p => {
        p.classList.toggle('active', p.id === target);
      });
    });
  });
});

// ── Modal ──
function openModal(id) {
  const m = document.getElementById(id);
  if (m) m.classList.add('open');
}
function closeModal(id) {
  const m = document.getElementById(id);
  if (m) m.classList.remove('open');
}
document.querySelectorAll('[data-modal-open]').forEach(btn => {
  btn.addEventListener('click', () => openModal(btn.dataset.modalOpen));
});
document.querySelectorAll('[data-modal-close]').forEach(btn => {
  btn.addEventListener('click', () => closeModal(btn.dataset.modalClose));
});
document.querySelectorAll('.modal-overlay').forEach(m => {
  m.addEventListener('click', e => { if (e.target === m) m.classList.remove('open'); });
});

// ── Toast ──
function showToast(msg, type = 'info', duration = 3500) {
  let container = document.querySelector('.toast-container');
  if (!container) {
    container = document.createElement('div');
    container.className = 'toast-container';
    document.body.appendChild(container);
  }
  const toast = document.createElement('div');
  toast.className = `toast toast-${type}`;
  toast.innerHTML = `<span>${msg}</span>`;
  container.appendChild(toast);
  setTimeout(() => { toast.style.opacity = '0'; setTimeout(() => toast.remove(), 300); }, duration);
}

// ── Number formatting ──
function formatMAD(v) {
  if (Math.abs(v) >= 1e6) return (v/1e6).toFixed(2).replace('.',',') + ' M';
  if (Math.abs(v) >= 1e3) return (v/1e3).toFixed(1).replace('.',',') + ' K';
  return Number(v).toLocaleString('fr-MA', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + ' MAD';
}

// ── Auto-calculate Interurbain & Total ──
function calcAgenceTotals() {
  const fields = ['siv_espece','vte_tpe','rr_pp_espece','bezs','sntl','req_far','almousafir','benc','bcne'];
  let interurbain = 0;
  fields.forEach(f => {
    const el = document.querySelector(`[name="${f}"]`);
    interurbain += el ? parseFloat(el.value || 0) : 0;
  });
  const rembEl = document.querySelector('[name="net_rembourse"]');
  interurbain -= rembEl ? parseFloat(rembEl.value || 0) : 0;

  const bagageEl   = document.querySelector('[name="bagage"]');
  const msgEl      = document.querySelector('[name="ca_messagerie"]');
  const bagage     = bagageEl ? parseFloat(bagageEl.value || 0) : 0;
  const messagerie = msgEl    ? parseFloat(msgEl.value    || 0) : 0;
  const total      = interurbain + bagage + messagerie;

  const interEl = document.getElementById('calc_interurbain');
  const totalEl = document.getElementById('calc_total');
  if (interEl) interEl.value = interurbain.toFixed(2);
  if (totalEl) totalEl.value = total.toFixed(2);

  // Écarts
  const mvb  = document.querySelector('[name="montant_verse_bagage"]');
  const mvmEl = document.querySelector('[name="montant_verse_messagerie"]');
  const ecartBagEl = document.getElementById('calc_ecart_bagage');
  const ecartMsgEl = document.getElementById('calc_ecart_messagerie');
  if (ecartBagEl && mvb) ecartBagEl.value = (bagage - parseFloat(mvb.value||0)).toFixed(2);
  if (ecartMsgEl && mvmEl) ecartMsgEl.value = (messagerie - parseFloat(mvmEl.value||0)).toFixed(2);

  // Taux encaissement
  const debEl  = document.querySelector('[name="debiteur"]');
  const encDebEl = document.querySelector('[name="enc_debiteur"]');
  const tauxDebEl = document.getElementById('calc_taux_enc_debiteur');
  if (tauxDebEl && debEl && encDebEl) {
    const deb = parseFloat(debEl.value||0);
    const enc = parseFloat(encDebEl.value||0);
    tauxDebEl.value = deb > 0 ? ((enc/deb)*100).toFixed(2) + '%' : '0.00%';
  }

  const depEl  = document.querySelector('[name="am_deposit"]');
  const encDepEl = document.querySelector('[name="enc_deposit"]');
  const tauxDepEl = document.getElementById('calc_taux_enc_deposit');
  if (tauxDepEl && depEl && encDepEl) {
    const dep = parseFloat(depEl.value||0);
    const enc = parseFloat(encDepEl.value||0);
    tauxDepEl.value = dep > 0 ? ((enc/dep)*100).toFixed(2) + '%' : '0.00%';
  }
}

// Attach auto-calc on saisie form
document.addEventListener('DOMContentLoaded', () => {
  const form = document.getElementById('saisieAgenceForm');
  if (form) {
    form.querySelectorAll('input[type="number"]').forEach(inp => {
      inp.addEventListener('input', calcAgenceTotals);
    });
    calcAgenceTotals();
  }

  // Commercial conversion rate
  const convForm = document.getElementById('saisieCommercialForm');
  if (convForm) {
    const updateConv = () => {
      const devis    = parseFloat(convForm.querySelector('[name="nbr_devis"]')?.value || 0);
      const contrats = parseFloat(convForm.querySelector('[name="nbr_contrats"]')?.value || 0);
      const el = document.getElementById('calc_taux_conv');
      if (el) el.value = devis > 0 ? ((contrats/devis)*100).toFixed(2) + '%' : '0.00%';
    };
    convForm.querySelectorAll('[name="nbr_devis"],[name="nbr_contrats"]').forEach(i => i.addEventListener('input', updateConv));
    updateConv();
  }
});

// ── Confirm before delete/reject ──
document.querySelectorAll('[data-confirm]').forEach(el => {
  el.addEventListener('click', e => {
    if (!confirm(el.dataset.confirm)) e.preventDefault();
  });
});

// ── AJAX form submit helper ──
async function submitForm(form, url) {
  const fd = new FormData(form);
  const res = await fetch(url, { method: 'POST', body: fd,
    headers: { 'X-Requested-With': 'XMLHttpRequest' } });
  return res.json();
}

// ── Dynamic decade dates ──
function updateDecadeDates() {
  const yr  = document.querySelector('[name="annee"]')?.value;
  const mo  = document.querySelector('[name="mois"]')?.value;
  const dec = document.querySelector('[name="decade"]')?.value;
  if (!yr || !mo || !dec) return;

  const m = parseInt(mo), y = parseInt(yr), d = parseInt(dec);
  let dStart, dEnd;
  if (d === 1) { dStart = `${y}-${mo.padStart(2,'0')}-01`; dEnd = `${y}-${mo.padStart(2,'0')}-10`; }
  else if (d === 2) { dStart = `${y}-${mo.padStart(2,'0')}-11`; dEnd = `${y}-${mo.padStart(2,'0')}-20`; }
  else {
    const lastDay = new Date(y, m, 0).getDate();
    dStart = `${y}-${mo.padStart(2,'0')}-21`;
    dEnd   = `${y}-${mo.padStart(2,'0')}-${lastDay}`;
  }
  const dsEl = document.querySelector('[name="date_debut"]');
  const deEl = document.querySelector('[name="date_fin"]');
  if (dsEl) dsEl.value = dStart;
  if (deEl) deEl.value = dEnd;
}

document.querySelector('[name="annee"]')?.addEventListener('change', updateDecadeDates);
document.querySelector('[name="mois"]')?.addEventListener('change', updateDecadeDates);
document.querySelector('[name="decade"]')?.addEventListener('change', updateDecadeDates);
