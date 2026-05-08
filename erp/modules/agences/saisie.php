<?php
require_once __DIR__ . '/../../includes/header.php';
if (!hasPermission('agences','view')) { echo '<div class="alert alert-danger">Accès refusé.</div>'; require __DIR__.'/../../includes/footer.php'; exit; }

$pdo  = getDB();
$user = currentUser();
$id   = (int)($_GET['id'] ?? 0);
$saisie = null;
$error = '';
$success = '';

if ($id > 0) {
    $stmt = $pdo->prepare("SELECT s.*, a.nom AS agence_nom FROM saisies_agences s JOIN agences a ON a.id=s.agence_id WHERE s.id=?");
    $stmt->execute([$id]);
    $saisie = $stmt->fetch();
    if (!$saisie) { echo '<div class="alert alert-danger">Saisie introuvable.</div>'; require __DIR__.'/../../includes/footer.php'; exit; }
    $pageTitle = 'Modifier Saisie · ' . $saisie['agence_nom'];
} else {
    $pageTitle = 'Nouvelle Saisie Agence';
}

// Traitement POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && hasPermission('agences','create')) {
    verifyCsrf();
    $data = [
        'agence_id'   => (int)$_POST['agence_id'],
        'annee'       => (int)$_POST['annee'],
        'mois'        => (int)$_POST['mois'],
        'decade'      => (int)$_POST['decade'],
        'date_debut'  => $_POST['date_debut'] ?: null,
        'date_fin'    => $_POST['date_fin'] ?: null,
    ];
    $numFields = [
        'siv_espece','vte_tpe','rr_pp_espece','bezs','sntl','req_far','almousafir','benc','bcne',
        'net_rembourse','debiteur','enc_debiteur','am_deposit','enc_deposit','reg_en_sntl',
        'cado','bagage','montant_verse_bagage','tpe_bagage','ca_messagerie','enc_messagerie','montant_verse_messagerie'
    ];
    foreach ($numFields as $f) $data[$f] = (float)str_replace(',', '.', $_POST[$f] ?? 0);
    $data['nbr_bordereau'] = (int)($_POST['nbr_bordereau'] ?? 0);

    // Vérification unicité
    $check = $pdo->prepare("SELECT id FROM saisies_agences WHERE agence_id=? AND annee=? AND mois=? AND decade=? AND id != ?");
    $check->execute([$data['agence_id'], $data['annee'], $data['mois'], $data['decade'], $id]);
    if ($check->fetch()) {
        $error = 'Une saisie existe déjà pour cette agence / période / décade.';
    } else {
        try {
            if ($id > 0) {
                // Update
                $set = implode(', ', array_map(fn($k) => "`$k`=?", array_keys($data)));
                $vals = array_values($data);
                $vals[] = $id;
                $pdo->prepare("UPDATE saisies_agences SET $set WHERE id=?")->execute($vals);
                auditLog($user['id'], $user['username'], 'UPDATE', 'AGENCE', $id);
                $success = 'Saisie mise à jour.';
                header('Location: index.php?updated=1');
                exit;
            } else {
                $data['created_by'] = $user['id'];
                $data['statut'] = 'DRAFT';
                $cols = implode(',', array_map(fn($k) => "`$k`", array_keys($data)));
                $placeholders = implode(',', array_fill(0, count($data), '?'));
                $pdo->prepare("INSERT INTO saisies_agences ($cols) VALUES ($placeholders)")->execute(array_values($data));
                $newId = $pdo->lastInsertId();
                auditLog($user['id'], $user['username'], 'CREATE', 'AGENCE', $newId);
                $success = 'Saisie enregistrée.';
                header('Location: index.php?created=1');
                exit;
            }
        } catch (Exception $e) {
            $error = 'Erreur lors de l\'enregistrement: ' . $e->getMessage();
        }
    }
}

$agences = $user['role'] === 'AGENCY'
    ? $pdo->prepare("SELECT * FROM agences WHERE id=?")->execute([$user['entity_id']]) ? $pdo->prepare("SELECT * FROM agences WHERE id=?")->execute([$user['entity_id']]) ? [] : [] : []
    : getAgences();

// Fix agences for AGENCY role
if ($user['role'] === 'AGENCY') {
    $stmtAg = $pdo->prepare("SELECT * FROM agences WHERE id=?");
    $stmtAg->execute([$user['entity_id']]);
    $agences = $stmtAg->fetchAll();
} else {
    $agences = getAgences();
}

$defaultAgence = $saisie['agence_id'] ?? ($user['role']==='AGENCY' ? $user['entity_id'] : '');

function v($saisie, $key, $default = '') {
    if (!$saisie) return $default;
    return htmlspecialchars($saisie[$key] ?? $default);
}

$canEdit = hasPermission('agences','edit') && (!$saisie || in_array($saisie['statut'], ['DRAFT','REJECTED']));
?>

<div class="page-header">
  <div class="page-header-info">
    <h1><?= $pageTitle ?></h1>
    <?php if ($saisie): ?><p><?= statutBadge($saisie['statut']) ?></p><?php endif; ?>
  </div>
  <div class="page-actions">
    <a href="index.php" class="btn btn-ghost">← Retour</a>
  </div>
</div>

<?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
<?php if ($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>

<form method="POST" id="saisieAgenceForm">
  <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

  <!-- IDENTIFICATION -->
  <div class="card" style="margin-bottom:20px">
    <div class="card-header"><span class="card-title">Identification</span></div>
    <div class="card-body">
      <div class="form-grid">
        <div class="form-group">
          <label>Agence *</label>
          <select name="agence_id" class="form-select" required <?= !$canEdit?'disabled':'' ?>>
            <option value="">— Sélectionner —</option>
            <?php foreach ($agences as $ag): ?>
            <option value="<?= $ag['id'] ?>" <?= $ag['id']==$defaultAgence?'selected':'' ?>><?= sanitize($ag['nom']) ?> (<?= $ag['code'] ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label>Année *</label>
          <select name="annee" class="form-select" required <?= !$canEdit?'disabled':'' ?>>
            <?php foreach (YEARS as $y): ?>
            <option value="<?=$y?>" <?= $y==(int)v($saisie,'annee',date('Y'))?'selected':''?>><?=$y?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label>Mois *</label>
          <select name="mois" class="form-select" required <?= !$canEdit?'disabled':'' ?>>
            <?php foreach (MOIS_FR as $m => $nm): ?>
            <option value="<?=$m?>" <?= $m==(int)v($saisie,'mois',date('n'))?'selected':''?>><?=$nm?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label>Décade *</label>
          <select name="decade" class="form-select" required <?= !$canEdit?'disabled':'' ?>>
            <option value="1" <?= v($saisie,'decade',1)==1?'selected':''?>>Décade 1 (1-10)</option>
            <option value="2" <?= v($saisie,'decade',1)==2?'selected':''?>>Décade 2 (11-20)</option>
            <option value="3" <?= v($saisie,'decade',1)==3?'selected':''?>>Décade 3 (21-fin)</option>
          </select>
        </div>
        <div class="form-group">
          <label>Date début</label>
          <input type="date" name="date_debut" class="form-control" value="<?= v($saisie,'date_debut') ?>" <?= !$canEdit?'readonly':'' ?>>
        </div>
        <div class="form-group">
          <label>Date fin</label>
          <input type="date" name="date_fin" class="form-control" value="<?= v($saisie,'date_fin') ?>" <?= !$canEdit?'readonly':'' ?>>
        </div>
      </div>
    </div>
  </div>

  <!-- RECETTES INTERURBAIN -->
  <div class="card" style="margin-bottom:20px">
    <div class="card-header"><span class="card-title">Recettes Interurbain</span></div>
    <div class="card-body">
      <div class="form-grid">
        <?php $interFields = [
          'siv_espece'=>'SIV Espèce','vte_tpe'=>'VTE TPE','rr_pp_espece'=>'RR et PP Espèce',
          'bezs'=>'B.E.Z.S','sntl'=>'S.N.T.L','req_far'=>'Réq F.A.R',
          'almousafir'=>'ALMOUSAFIR','benc'=>'B.E.N.C','bcne'=>'B.C.N.E','net_rembourse'=>'Net Remboursé'
        ];
        foreach ($interFields as $f => $lbl): ?>
        <div class="form-group">
          <label><?= $lbl ?></label>
          <input type="number" name="<?= $f ?>" class="form-control" step="0.01" min="0"
                 value="<?= v($saisie,$f,0) ?>" <?= !$canEdit?'readonly':'' ?>>
        </div>
        <?php endforeach; ?>
      </div>
      <hr class="divider">
      <div class="form-grid" style="grid-template-columns:repeat(2,1fr)">
        <div class="form-group">
          <label>Interurbain (calculé)</label>
          <input type="text" id="calc_interurbain" class="form-control calc-field" readonly placeholder="Auto">
        </div>
      </div>
    </div>
  </div>

  <!-- DÉBITEURS / DÉPÔTS -->
  <div class="card" style="margin-bottom:20px">
    <div class="card-header"><span class="card-title">Débiteurs & Dépôts</span></div>
    <div class="card-body">
      <div class="form-grid">
        <?php $debFields = [
          'debiteur'=>'Débiteur','enc_debiteur'=>'Enc Débiteur',
          'am_deposit'=>'Am Dépôsit','enc_deposit'=>'Enc Dépôsit','reg_en_sntl'=>'Rég en SNTL'
        ];
        foreach ($debFields as $f => $lbl): ?>
        <div class="form-group">
          <label><?= $lbl ?></label>
          <input type="number" name="<?= $f ?>" class="form-control" step="0.01" min="0"
                 value="<?= v($saisie,$f,0) ?>" <?= !$canEdit?'readonly':'' ?>>
        </div>
        <?php endforeach; ?>
      </div>
      <hr class="divider">
      <div class="form-grid">
        <div class="form-group">
          <label>Taux Enc. Débiteur</label>
          <input type="text" id="calc_taux_enc_debiteur" class="form-control calc-field" readonly>
        </div>
        <div class="form-group">
          <label>Taux Enc. Dépôsit</label>
          <input type="text" id="calc_taux_enc_deposit" class="form-control calc-field" readonly>
        </div>
      </div>
    </div>
  </div>

  <!-- BAGAGE -->
  <div class="card" style="margin-bottom:20px">
    <div class="card-header"><span class="card-title">Bagage</span></div>
    <div class="card-body">
      <div class="form-grid">
        <div class="form-group"><label>Cado</label><input type="number" name="cado" class="form-control" step="0.01" min="0" value="<?= v($saisie,'cado',0) ?>" <?= !$canEdit?'readonly':'' ?>></div>
        <div class="form-group"><label>Bagage</label><input type="number" name="bagage" class="form-control" step="0.01" min="0" value="<?= v($saisie,'bagage',0) ?>" <?= !$canEdit?'readonly':'' ?>></div>
        <div class="form-group"><label>Montant Versé Bagage</label><input type="number" name="montant_verse_bagage" class="form-control" step="0.01" min="0" value="<?= v($saisie,'montant_verse_bagage',0) ?>" <?= !$canEdit?'readonly':'' ?>></div>
        <div class="form-group"><label>TPE</label><input type="number" name="tpe_bagage" class="form-control" step="0.01" min="0" value="<?= v($saisie,'tpe_bagage',0) ?>" <?= !$canEdit?'readonly':'' ?>></div>
        <div class="form-group"><label>Nbr Bordereau</label><input type="number" name="nbr_bordereau" class="form-control" min="0" value="<?= v($saisie,'nbr_bordereau',0) ?>" <?= !$canEdit?'readonly':'' ?>></div>
        <div class="form-group"><label>Écart Bagage (calculé)</label><input type="text" id="calc_ecart_bagage" class="form-control calc-field" readonly></div>
      </div>
    </div>
  </div>

  <!-- MESSAGERIE -->
  <div class="card" style="margin-bottom:20px">
    <div class="card-header"><span class="card-title">Messagerie</span></div>
    <div class="card-body">
      <div class="form-grid">
        <div class="form-group"><label>CA Messagerie</label><input type="number" name="ca_messagerie" class="form-control" step="0.01" min="0" value="<?= v($saisie,'ca_messagerie',0) ?>" <?= !$canEdit?'readonly':'' ?>></div>
        <div class="form-group"><label>Enc Messagerie</label><input type="number" name="enc_messagerie" class="form-control" step="0.01" min="0" value="<?= v($saisie,'enc_messagerie',0) ?>" <?= !$canEdit?'readonly':'' ?>></div>
        <div class="form-group"><label>Montant Versé Messagerie</label><input type="number" name="montant_verse_messagerie" class="form-control" step="0.01" min="0" value="<?= v($saisie,'montant_verse_messagerie',0) ?>" <?= !$canEdit?'readonly':'' ?>></div>
        <div class="form-group"><label>Écart Messagerie (calculé)</label><input type="text" id="calc_ecart_messagerie" class="form-control calc-field" readonly></div>
      </div>
    </div>
  </div>

  <!-- TOTAL -->
  <div class="card" style="margin-bottom:20px">
    <div class="card-header"><span class="card-title">CA Total</span></div>
    <div class="card-body">
      <div class="form-grid" style="grid-template-columns:repeat(2,1fr)">
        <div class="form-group">
          <label>CA TOTAL (calculé = Interurbain + Bagage + Messagerie)</label>
          <input type="text" id="calc_total" class="form-control calc-field" style="font-size:1.1rem;font-weight:700;color:var(--primary)" readonly>
        </div>
      </div>
    </div>
  </div>

  <?php if ($canEdit): ?>
  <div class="page-actions" style="justify-content:flex-end;margin-bottom:24px">
    <a href="index.php" class="btn btn-ghost">Annuler</a>
    <button type="submit" name="submit_action" value="save" class="btn btn-primary">
      <svg viewBox="0 0 24 24" fill="none" width="16" height="16"><path d="M19 21H5a2 2 0 01-2-2V5a2 2 0 012-2h11l5 5v11a2 2 0 01-2 2zM17 21v-8H7v8M7 3v5h8" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
      Enregistrer
    </button>
  </div>
  <?php endif; ?>
</form>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
