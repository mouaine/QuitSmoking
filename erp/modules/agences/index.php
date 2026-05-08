<?php
$pageTitle = 'Agences — Saisie';
require_once __DIR__ . '/../../includes/header.php';
if (!hasPermission('agences','view')) { echo '<div class="alert alert-danger">Accès refusé.</div>'; require __DIR__.'/../../includes/footer.php'; exit; }

$pdo = getDB();
$user = currentUser();

// Filtre
$fAnnee = (int)($_GET['annee'] ?? date('Y'));
$fMois  = (int)($_GET['mois']  ?? date('n'));
$fDecade = (int)($_GET['decade'] ?? 0);

// Si AGENCY, uniquement son agence
$whereAgence = '';
$bindParams  = [$fAnnee, $fMois];
if ($user['role'] === 'AGENCY') {
    $whereAgence = 'AND s.agence_id = ?';
    $bindParams[] = $user['entity_id'];
}
if ($fDecade > 0) {
    $whereAgence .= ' AND s.decade = ?';
    $bindParams[] = $fDecade;
}

$stmt = $pdo->prepare("
    SELECT s.*, a.nom AS agence_nom, a.code AS agence_code,
           u.full_name AS saisie_par
    FROM saisies_agences s
    JOIN agences a ON a.id = s.agence_id
    LEFT JOIN users u ON u.id = s.created_by
    WHERE s.annee=? AND s.mois=? $whereAgence
    ORDER BY a.nom, s.decade
");
$stmt->execute($bindParams);
$saisies = $stmt->fetchAll();
?>

<div class="page-header">
  <div class="page-header-info">
    <h1>Saisies Agences</h1>
    <p>Suivi des recettes par agence et par décade</p>
  </div>
  <div class="page-actions">
    <?php if (hasPermission('agences','create')): ?>
    <a href="saisie.php" class="btn btn-primary">
      <svg viewBox="0 0 24 24" fill="none" width="16" height="16"><line x1="12" y1="5" x2="12" y2="19" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/><line x1="5" y1="12" x2="19" y2="12" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
      Nouvelle Saisie
    </a>
    <?php endif; ?>
  </div>
</div>

<!-- Filtres -->
<div class="card" style="margin-bottom:20px">
  <div class="card-body" style="padding:16px">
    <form method="GET" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end">
      <div class="form-group">
        <label>Année</label>
        <select name="annee" class="form-select" style="width:100px">
          <?php foreach (YEARS as $y): ?>
          <option value="<?=$y?>" <?=$y===$fAnnee?'selected':''?>><?=$y?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Mois</label>
        <select name="mois" class="form-select" style="width:130px">
          <?php foreach (MOIS_FR as $m => $nm): ?>
          <option value="<?=$m?>" <?=$m===$fMois?'selected':''?>><?=$nm?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Décade</label>
        <select name="decade" class="form-select" style="width:120px">
          <option value="0">Toutes</option>
          <option value="1" <?=$fDecade===1?'selected':''?>>Décade 1</option>
          <option value="2" <?=$fDecade===2?'selected':''?>>Décade 2</option>
          <option value="3" <?=$fDecade===3?'selected':''?>>Décade 3</option>
        </select>
      </div>
      <button type="submit" class="btn btn-primary btn-sm">Filtrer</button>
    </form>
  </div>
</div>

<!-- Tableau récap -->
<div class="card">
  <div class="card-header">
    <span class="card-title">Saisies · <?= nomMois($fMois) ?> <?= $fAnnee ?></span>
    <span class="text-muted fs-sm"><?= count($saisies) ?> enregistrement(s)</span>
  </div>
  <div class="table-wrapper">
    <table>
      <thead>
        <tr>
          <th>Agence</th>
          <th>Décade</th>
          <th class="text-right">Interurbain</th>
          <th class="text-right">Bagage</th>
          <th class="text-right">Messagerie</th>
          <th class="text-right">CA Total</th>
          <th class="text-right">Éc. Bagage</th>
          <th>Statut</th>
          <th class="no-print">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($saisies)): ?>
        <tr><td colspan="9" class="text-center text-muted" style="padding:32px">Aucune saisie trouvée</td></tr>
        <?php else: ?>
        <?php
        $totals = ['interurbain'=>0,'bagage'=>0,'ca_messagerie'=>0,'total_ca'=>0,'ecart_bagage'=>0];
        foreach ($saisies as $s):
          foreach ($totals as $k => $v) $totals[$k] += (float)($s[$k] ?? 0);
        ?>
        <tr>
          <td>
            <div class="fw-semi"><?= sanitize($s['agence_nom']) ?></div>
            <div class="text-muted fs-sm"><?= sanitize($s['agence_code']) ?></div>
          </td>
          <td>D<?= $s['decade'] ?>
            <div class="text-muted fs-sm"><?= date('d/m', strtotime($s['date_debut']??'')) ?> — <?= date('d/m', strtotime($s['date_fin']??'')) ?></div>
          </td>
          <td class="num"><?= formatMAD($s['interurbain'], true) ?></td>
          <td class="num"><?= formatMAD($s['bagage'], true) ?></td>
          <td class="num"><?= formatMAD($s['ca_messagerie'], true) ?></td>
          <td class="num bold"><?= formatMAD($s['total_ca'], true) ?></td>
          <td class="num <?= $s['ecart_bagage']<0?'text-danger':'text-success' ?>"><?= formatMAD($s['ecart_bagage'], true) ?></td>
          <td><?= statutBadge($s['statut']) ?></td>
          <td class="no-print">
            <div style="display:flex;gap:4px">
              <a href="saisie.php?id=<?= $s['id'] ?>" class="btn btn-ghost btn-sm" title="Voir/Modifier">
                <svg viewBox="0 0 24 24" fill="none" width="14" height="14"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
              </a>
              <?php if ($s['statut']==='DRAFT' && hasPermission('agences','edit')): ?>
              <form method="POST" action="actions.php" style="display:inline">
                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                <input type="hidden" name="action" value="submit">
                <input type="hidden" name="id" value="<?= $s['id'] ?>">
                <button type="submit" class="btn btn-warning btn-sm" title="Soumettre">↑</button>
              </form>
              <?php endif; ?>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
        <!-- TOTAUX -->
        <tr style="background:var(--surface2);font-weight:700">
          <td colspan="2">TOTAL</td>
          <td class="num"><?= formatMAD($totals['interurbain'], true) ?></td>
          <td class="num"><?= formatMAD($totals['bagage'], true) ?></td>
          <td class="num"><?= formatMAD($totals['ca_messagerie'], true) ?></td>
          <td class="num text-primary"><?= formatMAD($totals['total_ca'], true) ?></td>
          <td class="num <?= $totals['ecart_bagage']<0?'text-danger':'text-success' ?>"><?= formatMAD($totals['ecart_bagage'], true) ?></td>
          <td colspan="2"></td>
        </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
