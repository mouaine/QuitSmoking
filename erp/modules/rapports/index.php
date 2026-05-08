<?php
$pageTitle = 'Rapports';
require_once __DIR__ . '/../../includes/header.php';
if (!hasPermission('rapports','view')) { echo '<div class="alert alert-danger">Accès refusé.</div>'; require __DIR__.'/../../includes/footer.php'; exit; }

$pdo   = getDB();
$user  = currentUser();
$type  = $_GET['type'] ?? 'decade';
$annee = (int)($_GET['annee'] ?? date('Y'));
$mois  = (int)($_GET['mois']  ?? date('n'));
$decade= (int)($_GET['decade'] ?? 0);
?>

<div class="page-header">
  <div class="page-header-info">
    <h1>Rapports & Analyses</h1>
    <p>Rapport décade · Comparatif N-1 · Cumuls</p>
  </div>
  <div class="page-actions no-print">
    <button onclick="window.print()" class="btn btn-ghost">
      <svg viewBox="0 0 24 24" fill="none" width="16" height="16"><polyline points="6 9 6 2 18 2 18 9" stroke="currentColor" stroke-width="1.5"/><path d="M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2" stroke="currentColor" stroke-width="1.5"/><rect x="6" y="14" width="12" height="8" stroke="currentColor" stroke-width="1.5"/></svg>
      Imprimer
    </button>
    <a href="export.php?annee=<?= $annee ?>&mois=<?= $mois ?>&decade=<?= $decade ?>&format=csv" class="btn btn-secondary">Export CSV</a>
  </div>
</div>

<!-- Filtres -->
<div class="card" style="margin-bottom:20px" id="filtreForm">
  <div class="card-body" style="padding:16px">
    <form method="GET" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end">
      <div class="form-group">
        <label>Type rapport</label>
        <select name="type" class="form-select" style="width:160px">
          <option value="decade"  <?= $type==='decade'?'selected':''?>>Rapport Décade</option>
          <option value="mensuel" <?= $type==='mensuel'?'selected':''?>>Rapport Mensuel</option>
          <option value="cumul"   <?= $type==='cumul'?'selected':''?>>Cumul Annuel</option>
          <option value="comparatif" <?= $type==='comparatif'?'selected':''?>>Comparatif N vs N-1</option>
        </select>
      </div>
      <div class="form-group">
        <label>Année</label>
        <select name="annee" class="form-select" style="width:100px">
          <?php foreach (YEARS as $y): ?><option value="<?=$y?>" <?=$y===$annee?'selected':''?>><?=$y?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Mois</label>
        <select name="mois" class="form-select" style="width:130px">
          <?php foreach (MOIS_FR as $m => $nm): ?><option value="<?=$m?>" <?=$m===$mois?'selected':''?>><?=$nm?></option><?php endforeach; ?>
        </select>
      </div>
      <?php if ($type === 'decade'): ?>
      <div class="form-group">
        <label>Décade</label>
        <select name="decade" class="form-select" style="width:110px">
          <option value="1" <?=$decade===1?'selected':''?>>D1 (1-10)</option>
          <option value="2" <?=$decade===2?'selected':''?>>D2 (11-20)</option>
          <option value="3" <?=$decade===3?'selected':''?>>D3 (21-fin)</option>
        </select>
      </div>
      <?php endif; ?>
      <button type="submit" class="btn btn-primary">Générer</button>
    </form>
  </div>
</div>

<?php
if ($type === 'decade' || $type === 'mensuel') {
    $decFilter = $type === 'decade' ? ($decade > 0 ? "AND s.decade=$decade" : '') : '';
    $data = $pdo->query("
        SELECT a.nom AS agence, a.code,
               COALESCE(SUM(s.siv_espece),0) AS siv_espece,
               COALESCE(SUM(s.vte_tpe),0) AS vte_tpe,
               COALESCE(SUM(s.interurbain),0) AS interurbain,
               COALESCE(SUM(s.bagage),0) AS bagage,
               COALESCE(SUM(s.ca_messagerie),0) AS messagerie,
               COALESCE(SUM(s.total_ca),0) AS total_ca,
               COALESCE(SUM(s.enc_debiteur),0) AS enc_debiteur,
               COALESCE(SUM(s.debiteur),0) AS debiteur,
               COALESCE(SUM(s.ecart_bagage),0) AS ecart_bagage,
               COALESCE(SUM(s.ecart_messagerie),0) AS ecart_messagerie
        FROM agences a
        LEFT JOIN saisies_agences s ON s.agence_id=a.id
            AND s.annee=$annee AND s.mois=$mois $decFilter
            AND s.statut IN ('VALIDATED','LOCKED')
        WHERE a.is_active=1
        GROUP BY a.id, a.nom, a.code
        ORDER BY total_ca DESC
    ")->fetchAll();

    // Données N-1
    $dataPrev = $pdo->query("
        SELECT a.id,
               COALESCE(SUM(s.total_ca),0) AS total_ca,
               COALESCE(SUM(s.interurbain),0) AS interurbain
        FROM agences a
        LEFT JOIN saisies_agences s ON s.agence_id=a.id
            AND s.annee=" . ($annee-1) . " AND s.mois=$mois $decFilter
            AND s.statut IN ('VALIDATED','LOCKED')
        WHERE a.is_active=1
        GROUP BY a.id
    ")->fetchAll();
    $prevById = array_column($dataPrev, null, 'id');

    $totCA = array_sum(array_column($data,'total_ca'));
    $totI  = array_sum(array_column($data,'interurbain'));
    $totB  = array_sum(array_column($data,'bagage'));
    $totM  = array_sum(array_column($data,'messagerie'));
    $totEB = array_sum(array_column($data,'ecart_bagage'));
    $totEM = array_sum(array_column($data,'ecart_messagerie'));

    $decLabel = $type==='decade' ? ($decade>0 ? " · D$decade" : "") : "";
    ?>
    <div style="text-align:center;margin-bottom:20px;font-size:1.1rem;font-weight:700">
      RAPPORT <?= strtoupper($type === 'decade' ? 'DÉCADE' : 'MENSUEL') ?> — <?= strtoupper(nomMois($mois)) ?> <?= $annee ?><?= $decLabel ?><br>
      <span style="font-size:.85rem;font-weight:400;color:var(--text-muted)">SUPRATOURS — Direction Régionale Sud</span>
    </div>

    <div class="card">
      <div class="table-wrapper">
        <table>
          <thead>
            <tr>
              <th>Agence</th>
              <th class="text-right">SIV Espèce</th>
              <th class="text-right">Interurbain</th>
              <th class="text-right">Bagage</th>
              <th class="text-right">Messagerie</th>
              <th class="text-right">CA Total <?= $annee ?></th>
              <th class="text-right">CA Total <?= $annee-1 ?></th>
              <th class="text-right">Var %</th>
              <th class="text-right">Éc. Bagage</th>
              <th class="text-right">Éc. Messagerie</th>
            </tr>
          </thead>
          <tbody>
            <?php
            $agencesList = getAgences();
            $agById = array_column($agencesList, null, 'code');
            foreach ($data as $d):
              $agId   = $agById[$d['code']]['id'] ?? 0;
              $caP    = (float)($prevById[$agId]['total_ca'] ?? 0);
              $caC    = (float)$d['total_ca'];
              $var    = $caP > 0 ? (($caC - $caP) / $caP * 100) : 0;
            ?>
            <tr>
              <td class="fw-semi"><?= sanitize($d['agence']) ?></td>
              <td class="num"><?= formatMAD($d['siv_espece'], true) ?></td>
              <td class="num"><?= formatMAD($d['interurbain'], true) ?></td>
              <td class="num"><?= formatMAD($d['bagage'], true) ?></td>
              <td class="num"><?= formatMAD($d['messagerie'], true) ?></td>
              <td class="num bold text-primary"><?= formatMAD($caC, true) ?></td>
              <td class="num text-muted"><?= formatMAD($caP, true) ?></td>
              <td class="num <?= variationClass($var) ?>"><?= ($var >= 0 ? '+' : '') . number_format($var, 1, ',', ' ') ?>%</td>
              <td class="num <?= $d['ecart_bagage'] < 0 ? 'text-danger' : 'text-success' ?>"><?= formatMAD($d['ecart_bagage'], true) ?></td>
              <td class="num <?= $d['ecart_messagerie'] < 0 ? 'text-danger' : 'text-success' ?>"><?= formatMAD($d['ecart_messagerie'], true) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
          <tfoot>
            <tr>
              <td>TOTAL DR SUD</td>
              <td></td>
              <td class="num"><?= formatMAD($totI, true) ?></td>
              <td class="num"><?= formatMAD($totB, true) ?></td>
              <td class="num"><?= formatMAD($totM, true) ?></td>
              <td class="num text-primary"><?= formatMAD($totCA, true) ?></td>
              <td></td>
              <td></td>
              <td class="num <?= $totEB < 0 ? 'text-danger' : 'text-success' ?>"><?= formatMAD($totEB, true) ?></td>
              <td class="num <?= $totEM < 0 ? 'text-danger' : 'text-success' ?>"><?= formatMAD($totEM, true) ?></td>
            </tr>
          </tfoot>
        </table>
      </div>
    </div>

<?php } elseif ($type === 'cumul') { ?>
    <!-- Cumul annuel par mois -->
    <div class="card">
      <div class="card-header"><span class="card-title">Cumul Annuel <?= $annee ?></span></div>
      <div class="table-wrapper">
        <table>
          <thead>
            <tr>
              <th>Mois</th>
              <th class="text-right">Interurbain</th>
              <th class="text-right">Bagage</th>
              <th class="text-right">Messagerie</th>
              <th class="text-right">CA Total</th>
              <th class="text-right">Cumul</th>
            </tr>
          </thead>
          <?php
          $cumul = $pdo->query("
              SELECT mois,
                     SUM(interurbain) AS interurbain,
                     SUM(bagage) AS bagage,
                     SUM(ca_messagerie) AS messagerie,
                     SUM(total_ca) AS total_ca
              FROM saisies_agences
              WHERE annee=$annee AND statut IN ('VALIDATED','LOCKED')
              GROUP BY mois ORDER BY mois
          ")->fetchAll();
          $byMois = array_column($cumul, null, 'mois');
          $running = 0;
          ?>
          <tbody>
            <?php for ($m = 1; $m <= 12; $m++):
              $row = $byMois[$m] ?? ['interurbain'=>0,'bagage'=>0,'messagerie'=>0,'total_ca'=>0];
              $running += (float)$row['total_ca'];
            ?>
            <tr>
              <td><?= MOIS_FR[$m] ?></td>
              <td class="num"><?= formatMAD($row['interurbain'], true) ?></td>
              <td class="num"><?= formatMAD($row['bagage'], true) ?></td>
              <td class="num"><?= formatMAD($row['messagerie'], true) ?></td>
              <td class="num bold"><?= formatMAD($row['total_ca'], true) ?></td>
              <td class="num text-primary bold"><?= formatMAD($running, true) ?></td>
            </tr>
            <?php endfor; ?>
          </tbody>
          <tfoot>
            <tr><td>TOTAL</td><td colspan="3"></td><td></td><td class="num text-primary"><?= formatMAD($running, true) ?></td></tr>
          </tfoot>
        </table>
      </div>
    </div>

<?php } elseif ($type === 'comparatif') { ?>
    <!-- Comparatif mois par mois N vs N-1 -->
    <div class="card">
      <div class="card-header"><span class="card-title">Comparatif <?= $annee ?> vs <?= $annee-1 ?></span></div>
      <div class="table-wrapper">
        <table>
          <thead>
            <tr>
              <th>Mois</th>
              <th class="text-right">CA <?= $annee-1 ?></th>
              <th class="text-right">CA <?= $annee ?></th>
              <th class="text-right">Variation</th>
              <th class="text-right">Variation %</th>
            </tr>
          </thead>
          <?php
          $comp = $pdo->query("
              SELECT mois, annee, SUM(total_ca) AS total_ca
              FROM saisies_agences
              WHERE annee IN ($annee, " . ($annee-1) . ") AND statut IN ('VALIDATED','LOCKED')
              GROUP BY annee, mois ORDER BY mois
          ")->fetchAll();
          $byYear = [];
          foreach ($comp as $r) $byYear[$r['annee']][$r['mois']] = $r['total_ca'];
          ?>
          <tbody>
            <?php for ($m = 1; $m <= 12; $m++):
              $curr = (float)($byYear[$annee][$m] ?? 0);
              $prev = (float)($byYear[$annee-1][$m] ?? 0);
              $diff = $curr - $prev;
              $pct  = $prev > 0 ? (($diff / $prev) * 100) : 0;
            ?>
            <tr>
              <td><?= MOIS_FR[$m] ?></td>
              <td class="num text-muted"><?= formatMAD($prev, true) ?></td>
              <td class="num bold"><?= formatMAD($curr, true) ?></td>
              <td class="num <?= variationClass($diff) ?>"><?= ($diff>=0?'+':'') . formatMAD($diff, true) ?></td>
              <td class="num <?= variationClass($pct) ?>"><?= ($pct>=0?'+':'') . number_format($pct,1,',',' ') ?>%</td>
            </tr>
            <?php endfor; ?>
          </tbody>
        </table>
      </div>
    </div>
<?php } ?>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
