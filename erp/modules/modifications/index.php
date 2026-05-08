<?php
$pageTitle = 'Demandes de Modification';
require_once __DIR__ . '/../../includes/header.php';

$pdo  = getDB();
$user = currentUser();
$isAdmin = $user['role'] === 'ADMIN';

// Traitement POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'request') {
        // Nouvelle demande
        $data = [
            'module'        => $_POST['module'],
            'record_id'     => (int)$_POST['record_id'],
            'champ'         => trim($_POST['champ']),
            'valeur_nouvelle' => trim($_POST['valeur_nouvelle']),
            'justification' => trim($_POST['justification']),
            'requested_by'  => $user['id'],
        ];

        // Récupérer ancienne valeur
        $tableMap = ['AGENCE'=>'saisies_agences','COMMERCIAL'=>'saisies_commercial','QUALITE'=>'saisies_qualite'];
        $table = $tableMap[$data['module']] ?? null;
        if ($table) {
            try {
                $champ = preg_replace('/[^a-zA-Z0-9_]/', '', $data['champ']); // safe
                $stmt  = $pdo->prepare("SELECT `$champ` FROM `$table` WHERE id=?");
                $stmt->execute([$data['record_id']]);
                $old = $stmt->fetchColumn();
                $data['valeur_ancienne'] = $old !== false ? (string)$old : null;
            } catch (Exception $e) {}
        }

        $cols = implode(',',array_map(fn($k)=>"`$k`",array_keys($data)));
        $ph   = implode(',',array_fill(0,count($data),'?'));
        $pdo->prepare("INSERT INTO demandes_modification ($cols) VALUES ($ph)")->execute(array_values($data));
        auditLog($user['id'],$user['username'],'MODIF_REQUEST',null,null);
        $msg = ['type'=>'success','text'=>'Demande envoyée.'];
    } elseif ($action === 'approve' && $isAdmin) {
        $id = (int)$_POST['id'];
        $stmt = $pdo->prepare("SELECT * FROM demandes_modification WHERE id=?");
        $stmt->execute([$id]);
        $req = $stmt->fetch();
        if ($req && $req['statut'] === 'PENDING') {
            // Appliquer la modification
            $tableMap = ['AGENCE'=>'saisies_agences','COMMERCIAL'=>'saisies_commercial','QUALITE'=>'saisies_qualite'];
            $table = $tableMap[$req['module']] ?? null;
            if ($table) {
                $champ = preg_replace('/[^a-zA-Z0-9_]/', '', $req['champ']);
                $pdo->prepare("UPDATE `$table` SET `$champ`=? WHERE id=?")
                    ->execute([$req['valeur_nouvelle'], $req['record_id']]);
            }
            $pdo->prepare("UPDATE demandes_modification SET statut='APPROVED', processed_by=?, processed_at=NOW() WHERE id=?")
                ->execute([$user['id'], $id]);
            auditLog($user['id'],$user['username'],'MODIF_APPROVE',null,$id,$req['champ'],$req['valeur_ancienne'],$req['valeur_nouvelle']);
            $msg = ['type'=>'success','text'=>'Modification approuvée et appliquée.'];
        }
    } elseif ($action === 'refuse' && $isAdmin) {
        $id = (int)$_POST['id'];
        $pdo->prepare("UPDATE demandes_modification SET statut='REFUSED', processed_by=?, processed_at=NOW(), refus_raison=? WHERE id=?")
            ->execute([$user['id'], trim($_POST['refus_raison'] ?? ''), $id]);
        $msg = ['type'=>'warning','text'=>'Demande refusée.'];
    }

    if (isset($msg)) {
        header('Location: index.php?msg=' . urlencode($msg['text']) . '&type=' . $msg['type']);
        exit;
    }
}

// Récupérer demandes
$where = $isAdmin ? '' : "WHERE dm.requested_by = {$user['id']}";
$demandes = $pdo->query("
    SELECT dm.*, u.full_name AS demandeur, a.full_name AS traite_par
    FROM demandes_modification dm
    JOIN users u ON u.id = dm.requested_by
    LEFT JOIN users a ON a.id = dm.processed_by
    $where
    ORDER BY dm.requested_at DESC
    LIMIT 100
")->fetchAll();
?>

<div class="page-header">
  <div class="page-header-info">
    <h1>Demandes de Modification</h1>
    <p>Workflow de modification des saisies validées</p>
  </div>
  <button class="btn btn-primary" data-modal-open="modalNewRequest">+ Nouvelle Demande</button>
</div>

<?php if (isset($_GET['msg'])): ?>
<div class="alert alert-<?= htmlspecialchars($_GET['type']??'info') ?>"><?= htmlspecialchars($_GET['msg']) ?></div>
<?php endif; ?>

<div class="card">
  <div class="card-header">
    <span class="card-title">Demandes <?= $isAdmin ? '(toutes)' : '(mes demandes)' ?></span>
  </div>
  <div class="table-wrapper">
    <table>
      <thead>
        <tr>
          <th>Module</th>
          <th>Champ</th>
          <th>Ancienne Val.</th>
          <th>Nouvelle Val.</th>
          <th>Justification</th>
          <th>Demandeur</th>
          <th>Date</th>
          <th>Statut</th>
          <?php if ($isAdmin): ?><th class="no-print">Actions</th><?php endif; ?>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($demandes)): ?>
        <tr><td colspan="9" class="text-center text-muted" style="padding:32px">Aucune demande</td></tr>
        <?php else: foreach ($demandes as $d): ?>
        <tr>
          <td><span class="badge badge-info"><?= $d['module'] ?></span> #<?= $d['record_id'] ?></td>
          <td class="fw-semi fs-sm"><?= sanitize($d['champ']) ?></td>
          <td class="text-muted fs-sm"><?= sanitize(substr($d['valeur_ancienne'] ?? '', 0, 50)) ?></td>
          <td class="text-success fs-sm"><?= sanitize(substr($d['valeur_nouvelle'], 0, 50)) ?></td>
          <td class="text-muted fs-sm"><?= sanitize(substr($d['justification'], 0, 80)) ?></td>
          <td class="fs-sm"><?= sanitize($d['demandeur']) ?></td>
          <td class="text-muted fs-sm"><?= date('d/m/Y H:i', strtotime($d['requested_at'])) ?></td>
          <td><?= statutBadge($d['statut']) ?></td>
          <?php if ($isAdmin && $d['statut'] === 'PENDING'): ?>
          <td class="no-print">
            <form method="POST" style="display:inline">
              <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
              <input type="hidden" name="action" value="approve">
              <input type="hidden" name="id" value="<?= $d['id'] ?>">
              <button type="submit" class="btn btn-success btn-sm">✓</button>
            </form>
            <button type="button" class="btn btn-danger btn-sm" onclick="openRefuseModal(<?= $d['id'] ?>)">✕</button>
          </td>
          <?php elseif ($isAdmin): ?><td></td><?php endif; ?>
        </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Modal Nouvelle Demande -->
<div class="modal-overlay" id="modalNewRequest">
  <div class="modal">
    <div class="modal-header">
      <span class="modal-title">Demande de Modification</span>
      <button class="modal-close" onclick="closeModal('modalNewRequest')">✕</button>
    </div>
    <form method="POST">
      <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
      <input type="hidden" name="action" value="request">
      <div class="modal-body">
        <div class="form-grid" style="grid-template-columns:1fr 1fr">
          <div class="form-group">
            <label>Module</label>
            <select name="module" class="form-select" required>
              <option value="AGENCE">Agence</option>
              <option value="COMMERCIAL">Commercial</option>
              <option value="QUALITE">Qualité</option>
            </select>
          </div>
          <div class="form-group">
            <label>ID de l'enregistrement</label>
            <input type="number" name="record_id" class="form-control" min="1" required>
          </div>
          <div class="form-group">
            <label>Champ à modifier</label>
            <input type="text" name="champ" class="form-control" placeholder="ex: bagage" required>
          </div>
          <div class="form-group">
            <label>Nouvelle valeur</label>
            <input type="text" name="valeur_nouvelle" class="form-control" required>
          </div>
          <div class="form-group" style="grid-column:1/-1">
            <label>Justification *</label>
            <textarea name="justification" class="form-control" rows="3" required placeholder="Expliquez pourquoi cette modification est nécessaire..."></textarea>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-ghost" onclick="closeModal('modalNewRequest')">Annuler</button>
        <button type="submit" class="btn btn-primary">Soumettre</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Refus -->
<div class="modal-overlay" id="modalRefuse">
  <div class="modal">
    <div class="modal-header">
      <span class="modal-title">Refuser la demande</span>
      <button class="modal-close" onclick="closeModal('modalRefuse')">✕</button>
    </div>
    <form method="POST" id="refuseForm">
      <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
      <input type="hidden" name="action" value="refuse">
      <input type="hidden" name="id" id="refuseId">
      <div class="modal-body">
        <div class="form-group">
          <label>Motif du refus</label>
          <textarea name="refus_raison" class="form-control" rows="3" required></textarea>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-ghost" onclick="closeModal('modalRefuse')">Annuler</button>
        <button type="submit" class="btn btn-danger">Refuser</button>
      </div>
    </form>
  </div>
</div>

<script>
function openRefuseModal(id) {
  document.getElementById('refuseId').value = id;
  openModal('modalRefuse');
}
</script>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
