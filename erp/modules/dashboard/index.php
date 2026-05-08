<?php
$pageTitle = 'Dashboard';
require_once __DIR__ . '/../../includes/header.php';

$annee = (int)($_GET['annee'] ?? date('Y'));
$mois  = (int)($_GET['mois']  ?? date('n'));

$kpis    = getDashboardKpis($annee, $mois);
$topAg   = getTopAgences($annee, $mois, 5);
$evol    = getEvolutionMensuelle($annee);
$evolPrev = getEvolutionMensuelle($annee - 1);
$pending = getPendingValidations();

$pdo = getDB();
$events = $pdo->query("
    SELECT e.*, u.full_name AS auteur FROM evenements e
    JOIN users u ON u.id = e.created_by
    ORDER BY e.created_at DESC LIMIT 5
")->fetchAll();
?>

<!-- PERIOD FILTER -->
<div class="page-header">
  <div class="page-header-info">
    <h1>Dashboard · Pilotage DR SUD</h1>
    <p>Vue synthétique de l'activité Supratours – Direction Régionale Sud</p>
  </div>
  <form class="page-actions" method="GET">
    <select name="annee" class="form-select" style="width:100px" onchange="this.form.submit()">
      <?php foreach (YEARS as $y): ?>
      <option value="<?= $y ?>" <?= $y===$annee?'selected':'' ?>><?= $y ?></option>
      <?php endforeach; ?>
    </select>
    <select name="mois" class="form-select" style="width:130px" onchange="this.form.submit()">
      <?php foreach (MOIS_FR as $m => $nm): ?>
      <option value="<?= $m ?>" <?= $m===$mois?'selected':'' ?>><?= $nm ?></option>
      <?php endforeach; ?>
    </select>
    <button type="button" onclick="window.print()" class="btn btn-ghost btn-sm no-print">
      <svg viewBox="0 0 24 24" fill="none" width="14" height="14"><polyline points="6 9 6 2 18 2 18 9" stroke="currentColor" stroke-width="1.5"/><path d="M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2" stroke="currentColor" stroke-width="1.5"/><rect x="6" y="14" width="12" height="8" stroke="currentColor" stroke-width="1.5"/></svg>
      Imprimer
    </button>
  </form>
</div>

<!-- ALERTES -->
<?php foreach ($kpis['alerts'] as $al): ?>
<div class="alert alert-<?= $al['type'] ?>">
  <svg class="alert-icon" viewBox="0 0 24 24" fill="none"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0zM12 9v4M12 17h.01" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
  <?= htmlspecialchars($al['msg']) ?>
</div>
<?php endforeach; ?>

<!-- KPIs -->
<div class="kpi-grid">
  <div class="kpi-card kpi-primary">
    <div class="kpi-icon">
      <svg viewBox="0 0 24 24" fill="none" width="20" height="20"><line x1="12" y1="1" x2="12" y2="23" stroke="#4f46e5" stroke-width="1.5"/><path d="M17 5H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6" stroke="#4f46e5" stroke-width="1.5" stroke-linecap="round"/></svg>
    </div>
    <div class="kpi-label">CA <?= $annee ?></div>
    <div class="kpi-value"><?= formatMAD($kpis['ca_curr'], true) ?></div>
    <div class="kpi-sub <?= variationClass($kpis['variation']) ?>">
      <?= variationIcon($kpis['variation']) ?>
      <?= formatPct(abs($kpis['variation'])) ?> vs <?= $annee-1 ?>
    </div>
  </div>

  <div class="kpi-card kpi-info">
    <div class="kpi-label">CA <?= $annee-1 ?></div>
    <div class="kpi-value"><?= formatMAD($kpis['ca_prev'], true) ?></div>
    <div class="kpi-sub text-muted">Référence N-1</div>
  </div>

  <div class="kpi-card kpi-success">
    <div class="kpi-label">Taux Objectif</div>
    <div class="kpi-value"><?= formatPct($kpis['taux_obj']) ?></div>
    <div style="margin-top:8px">
      <div class="progress">
        <div class="progress-bar <?= $kpis['taux_obj']>=100?'bg-success':($kpis['taux_obj']>=75?'bg-warning':'bg-danger') ?>"
             style="width:<?= min(100, $kpis['taux_obj']) ?>%"></div>
      </div>
    </div>
  </div>

  <div class="kpi-card kpi-warning">
    <div class="kpi-label">Écart Bagage</div>
    <div class="kpi-value <?= ($kpis['current']['ecart_bagage']??0)<0?'text-danger':'text-success' ?>">
      <?= formatMAD(abs($kpis['current']['ecart_bagage']??0), true) ?>
    </div>
    <div class="kpi-sub text-muted">CA - Montant versé</div>
  </div>

  <div class="kpi-card kpi-danger">
    <div class="kpi-label">Écart Messagerie</div>
    <div class="kpi-value <?= ($kpis['current']['ecart_messagerie']??0)<0?'text-danger':'text-success' ?>">
      <?= formatMAD(abs($kpis['current']['ecart_messagerie']??0), true) ?>
    </div>
    <div class="kpi-sub text-muted">CA - Montant versé</div>
  </div>
</div>

<!-- CHARTS ROW -->
<div class="charts-grid">
  <!-- Évolution mensuelle -->
  <div class="chart-card">
    <div class="chart-title">Évolution CA mensuelle — <?= $annee ?> vs <?= $annee-1 ?></div>
    <div class="chart-container"><canvas id="chartEvolution" height="240"></canvas></div>
  </div>

  <!-- Répartition CA -->
  <div class="chart-card">
    <div class="chart-title">Répartition CA <?= nomMois($mois) ?> <?= $annee ?></div>
    <div class="chart-container"><canvas id="chartRepartition" height="240"></canvas></div>
  </div>
</div>

<!-- TOP AGENCES + ÉVÉNEMENTS -->
<div style="display:grid;grid-template-columns:1.5fr 1fr;gap:20px;margin-bottom:24px">
  <!-- Top agences -->
  <div class="card">
    <div class="card-header">
      <span class="card-title">Top Agences · <?= nomMois($mois) ?> <?= $annee ?></span>
      <a href="<?= APP_BASE_URL ?>/modules/agences/" class="btn btn-ghost btn-sm">Voir tout</a>
    </div>
    <div class="table-wrapper">
      <table>
        <thead>
          <tr>
            <th>#</th>
            <th>Agence</th>
            <th class="text-right">CA Total</th>
            <th class="text-right">Interurbain</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($topAg)): ?>
          <tr><td colspan="4" class="text-center text-muted" style="padding:24px">Aucune donnée validée</td></tr>
          <?php else: foreach ($topAg as $i => $ag): ?>
          <tr>
            <td>
              <span class="rank-badge <?= $i===0?'rank-1':($i===1?'rank-2':($i===2?'rank-3':'')) ?>"><?= $i+1 ?></span>
            </td>
            <td class="fw-semi"><?= sanitize($ag['nom']) ?></td>
            <td class="num"><?= formatMAD($ag['ca_total'], true) ?></td>
            <td class="num text-muted"><?= formatMAD($ag['ca_interurbain'], true) ?></td>
          </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Événements récents -->
  <div class="card">
    <div class="card-header">
      <span class="card-title">Événements récents</span>
      <a href="<?= APP_BASE_URL ?>/modules/evenements/" class="btn btn-ghost btn-sm">Voir tout</a>
    </div>
    <div class="card-body" style="padding:12px">
      <?php if (empty($events)): ?>
      <div class="empty-state" style="padding:24px">
        <p class="text-muted fs-sm">Aucun événement enregistré</p>
      </div>
      <?php else: foreach ($events as $ev): ?>
      <div style="display:flex;gap:10px;align-items:flex-start;padding:10px;border-radius:8px;margin-bottom:4px;background:var(--surface2)">
        <span class="badge badge-<?= $ev['impact_niveau']==='CRITIQUE'?'danger':($ev['impact_niveau']==='MOYEN'?'warning':'info') ?>"
              style="flex-shrink:0"><?= $ev['impact_niveau'] ?></span>
        <div style="flex:1;min-width:0">
          <div class="fw-semi" style="font-size:.85rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= sanitize($ev['titre']) ?></div>
          <div class="text-muted fs-sm"><?= sanitize($ev['type']) ?> · <?= date('d/m/Y', strtotime($ev['date_debut'])) ?></div>
        </div>
        <span class="badge badge-<?= $ev['impact_activite']==='POSITIF'?'success':'danger' ?>"><?= $ev['impact_activite'] ?></span>
      </div>
      <?php endforeach; endif; ?>
    </div>
  </div>
</div>

<!-- VALIDATIONS EN ATTENTE -->
<?php if (!empty($pending) && hasPermission('validation','validate')): ?>
<div class="card">
  <div class="card-header">
    <span class="card-title">
      Saisies en attente de validation
      <span class="badge badge-warning" style="margin-left:8px"><?= count($pending) ?></span>
    </span>
    <a href="<?= APP_BASE_URL ?>/modules/validation/" class="btn btn-primary btn-sm">Traiter</a>
  </div>
  <div class="table-wrapper">
    <table>
      <thead><tr><th>Module</th><th>Entité</th><th>Période</th><th>Soumis le</th><th>Par</th></tr></thead>
      <tbody>
        <?php foreach (array_slice($pending, 0, 5) as $p): ?>
        <tr>
          <td><?= statutBadge('SUBMITTED') ?> <span class="badge badge-info"><?= $p['module'] ?></span></td>
          <td class="fw-semi"><?= sanitize($p['entity_nom']) ?></td>
          <td><?= nomMois($p['mois']) ?> <?= $p['annee'] ?> · D<?= $p['decade'] ?></td>
          <td class="text-muted fs-sm"><?= date('d/m/Y H:i', strtotime($p['submitted_at'] ?? 'now')) ?></td>
          <td class="text-muted fs-sm"><?= sanitize($p['submitter'] ?? '—') ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<?php
// Données JSON pour Chart.js
$evolLabels  = array_map(fn($m) => substr(MOIS_FR[$m],0,3), range(1,12));
$evolCurr    = array_map(fn($d) => (float)$d['ca'], array_values($evol));
$evolPrevArr = array_map(fn($d) => (float)$d['ca'], array_values($evolPrev));
$chartEvol   = json_encode(['labels' => $evolLabels, 'curr' => $evolCurr, 'prev' => $evolPrevArr, 'year' => $annee]);

$repartition = [
    'labels' => ['Interurbain', 'Bagage', 'Messagerie'],
    'values' => [
        (float)($kpis['current']['ca_interurbain'] ?? 0),
        (float)($kpis['current']['ca_bagage'] ?? 0),
        (float)($kpis['current']['ca_messagerie'] ?? 0),
    ]
];
$chartRep = json_encode($repartition);

$inlineScript = <<<JS
(function(){
  // Chart Evolution
  const ev = $chartEvol;
  new Chart(document.getElementById('chartEvolution'), {
    type:'line',
    data:{
      labels: ev.labels,
      datasets:[
        { label: ev.year,      data: ev.curr, borderColor:'#4f46e5', backgroundColor:'rgba(79,70,229,.08)', fill:true, tension:.4, pointRadius:3 },
        { label: ev.year - 1,  data: ev.prev, borderColor:'#94a3b8', backgroundColor:'transparent', borderDash:[4,4], tension:.4, pointRadius:2 }
      ]
    },
    options:{ responsive:true, maintainAspectRatio:true,
      plugins:{ legend:{ position:'top', labels:{ font:{size:11} } } },
      scales:{ y:{ ticks:{ callback: v => v>=1e6 ? (v/1e6).toFixed(1)+'M' : v>=1e3 ? (v/1e3).toFixed(0)+'K' : v } } }
    }
  });

  // Chart Répartition
  const rp = $chartRep;
  new Chart(document.getElementById('chartRepartition'), {
    type:'doughnut',
    data:{
      labels: rp.labels,
      datasets:[{ data: rp.values, backgroundColor:['#4f46e5','#0ea5e9','#10b981'], borderWidth:0 }]
    },
    options:{ responsive:true, maintainAspectRatio:true,
      plugins:{ legend:{ position:'bottom', labels:{ font:{size:11} } },
        tooltip:{ callbacks:{ label: ctx => ctx.label + ': ' + (ctx.raw>=1e6?(ctx.raw/1e6).toFixed(2)+'M':(ctx.raw/1e3).toFixed(1)+'K') + ' MAD' } }
      }
    }
  });
})();
JS;
$extraScripts = ['https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js'];
require __DIR__ . '/../../includes/footer.php';
?>
