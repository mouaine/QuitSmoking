<?php
$pageTitle = 'Validation';
require_once __DIR__ . '/../../includes/header.php';
if (!hasPermission('validation','view')) { echo '<div class="alert alert-danger">Accès refusé.</div>'; require __DIR__.'/../../includes/footer.php'; exit; }

$pdo  = getDB();
$user = currentUser();
$isValidator = hasPermission('validation','validate');

// Actions de validation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $isValidator) {
    verifyCsrf();
    $action   = $_POST['action'] ?? '';
    $module   = $_POST['module'] ?? '';
    $id       = (int)$_POST['id'];
    $reason   = trim($_POST['reason'] ?? '');

    $tableMap = ['AGENCE' => 'saisies_agences', 'COMMERCIAL' => 'saisies_commercial', 'QUALITE' => 'saisies_qualite'];
    $table = $tableMap[$module] ?? null;

    if ($table && $id > 0) {
        if ($action === 'validate') {
            $pdo->prepare("UPDATE `$table` SET statut='VALIDATED', validated_by=?, validated_at=NOW() WHERE id=? AND statut='SUBMITTED'")
                ->execute([$user['id'], $id]);
            auditLog($user['id'],$user['username'],'VALIDATE',$module,$id);
            $msg = 'Saisie validée.';
        } elseif ($action === 'reject') {
            $pdo->prepare("UPDATE `$table` SET statut='REJECTED', rejection_reason=? WHERE id=? AND statut='SUBMITTED'")
                ->execute([$reason ?: 'Non conforme', $id]);
            auditLog($user['id'],$user['username'],'REJECT',$module,$id,'rejection_reason','',$reason);
            $msg = 'Saisie rejetée.';
        } elseif ($action === 'lock' && $user['role'] === 'ADMIN') {
            $pdo->prepare("UPDATE `$table` SET statut='LOCKED' WHERE id=? AND statut='VALIDATED'")->execute([$id]);
            $msg = 'Saisie verrouillée.';
        }
    }
    header('Location: index.php?done=1&msg=' . urlencode($msg ?? ''));
    exit;
}

$pending = getPendingValidations();

// Récap par statut
$stats = [];
foreach (['saisies_agences','saisies_commercial','saisies_qualite'] as $t) {
    $rows = $pdo->query("SELECT statut, COUNT(*) AS n FROM `$t` GROUP BY statut")->fetchAll();
    foreach ($rows as $r) $stats[$t][$r['statut']] = $r['n'];
}
?>

<div class="page-header">
  <div class="page-header-info">
    <h1>Workflow de Validation</h1>
    <p>Draft → Soumis → Validé → Verrouillé</p>
  </div>
</div>

<?php if (isset($_GET['done'])): ?>
<div class="alert alert-success"><?= htmlspecialchars($_GET['msg'] ?? 'Action effectuée.') ?></div>
<?php endif; ?>

<!-- Compteurs -->
<div class="kpi-grid" style="margin-bottom:24px">
  <div class="kpi-card kpi-warning">
    <div class="kpi-label">En attente</div>
    <div class="kpi-value"><?= count($pending) ?></div>
    <div class="kpi-sub text-muted">À traiter</div>
  </div>
  <?php
  $totals = ['DRAFT'=>0,'SUBMITTED'=>0,'VALIDATED'=>0,'LOCKED'=>0,'REJECTED'=>0];
  foreach ($stats as $t => $s) foreach ($s as $st => $n) $totals[$st] = ($totals[$st]??0) + $n;
  ?>
  <div class="kpi-card kpi-success">
    <div class="kpi-label">Validées</div>
    <div class="kpi-value"><?= $totals['VALIDATED'] ?></div>
  </div>
  <div class="kpi-card kpi-primary">
    <div class="kpi-label">Verrouillées</div>
    <div class="kpi-value"><?= $totals['LOCKED'] ?></div>
  </div>
  <div class="kpi-card kpi-danger">
    <div class="kpi-label">Rejetées</div>
    <div class="kpi-value"><?= $totals['REJECTED'] ?></div>
  </div>
</div>

<!-- Liste des saisies soumises -->
<?php if (empty($pending)): ?>
<div class="card">
  <div class="empty-state" style="padding:56px">
    <svg viewBox="0 0 24 24" fill="none"><path d="M9 11l3 3L22 4M21 12v7a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2h11" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
    <h3>Tout est à jour</h3>
    <p>Aucune saisie en attente de validation.</p>
  </div>
</div>
<?php else: ?>
<div class="card">
  <div class="card-header">
    <span class="card-title">Saisies en attente <span class="badge badge-warning"><?= count($pending) ?></span></span>
  </div>
  <div class="table-wrapper">
    <table>
      <thead>
        <tr>
          <th>Module</th>
          <th>Entité</th>
          <th>Période</th>
          <th>Soumis par</th>
          <th>Le</th>
          <?php if ($isValidator): ?>
          <th class="no-print">Actions</th>
          <?php endif; ?>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($pending as $p): ?>
        <tr>
          <td><span class="badge badge-info"><?= $p['module'] ?></span></td>
          <td class="fw-semi"><?= sanitize($p['entity_nom']) ?></td>
          <td><?= nomMois($p['mois']) ?> <?= $p['annee'] ?> · D<?= $p['decade'] ?></td>
          <td class="text-muted fs-sm"><?= sanitize($p['submitter'] ?? '—') ?></td>
          <td class="text-muted fs-sm"><?= $p['submitted_at'] ? date('d/m/Y H:i', strtotime($p['submitted_at'])) : '—' ?></td>
          <?php if ($isValidator): ?>
          <td class="no-print">
            <div style="display:flex;gap:4px;align-items:center">
              <!-- Valider -->
              <form method="POST" style="display:inline">
                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                <input type="hidden" name="action" value="validate">
                <input type="hidden" name="module" value="<?= $p['module'] ?>">
                <input type="hidden" name="id" value="<?= $p['id'] ?>">
                <button type="submit" class="btn btn-success btn-sm" title="Valider">✓ Valider</button>
              </form>
              <!-- Rejeter -->
              <button type="button" class="btn btn-danger btn-sm" onclick="openRejectModal(<?= $p['id'] ?>,'<?= $p['module'] ?>')">✕ Rejeter</button>
              <?php if ($user['role'] === 'ADMIN'): ?>
              <!-- Voir détail -->
              <?php
              $detailLinks = [
                'AGENCE' => APP_BASE_URL . '/modules/agences/saisie.php?id=' . $p['id'],
                'COMMERCIAL' => APP_BASE_URL . '/modules/commercial/saisie.php?id=' . $p['id'],
                'QUALITE' => APP_BASE_URL . '/modules/qualite/index.php?id=' . $p['id'],
              ];
              ?>
              <a href="<?= $detailLinks[$p['module']] ?? '#' ?>" class="btn btn-ghost btn-sm">👁</a>
              <?php endif; ?>
            </div>
          </td>
          <?php endif; ?>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<!-- Modal Rejet -->
<div class="modal-overlay" id="rejectModal">
  <div class="modal">
    <div class="modal-header">
      <span class="modal-title">Rejeter la saisie</span>
      <button class="modal-close" onclick="closeModal('rejectModal')">✕</button>
    </div>
    <form method="POST" id="rejectForm">
      <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
      <input type="hidden" name="action" value="reject">
      <input type="hidden" name="id" id="rejectId">
      <input type="hidden" name="module" id="rejectModule">
      <div class="modal-body">
        <div class="form-group">
          <label>Motif de rejet</label>
          <textarea name="reason" class="form-control" rows="4" placeholder="Expliquez pourquoi cette saisie est rejetée..." required></textarea>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-ghost" onclick="closeModal('rejectModal')">Annuler</button>
        <button type="submit" class="btn btn-danger">Rejeter</button>
      </div>
    </form>
  </div>
</div>

<script>
function openRejectModal(id, module) {
  document.getElementById('rejectId').value = id;
  document.getElementById('rejectModule').value = module;
  openModal('rejectModal');
}
</script>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
