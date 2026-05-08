<?php
$pageTitle = 'Saisie Commerciale';
require_once __DIR__ . '/../../includes/header.php';
if (!hasPermission('commercial','view')) { echo '<div class="alert alert-danger">Accès refusé.</div>'; require __DIR__.'/../../includes/footer.php'; exit; }

$pdo  = getDB();
$user = currentUser();
$id   = (int)($_GET['id'] ?? 0);
$saisie = null;
$error = $success = '';

if ($id > 0) {
    $stmt = $pdo->prepare("SELECT s.*, c.nom AS comm_nom FROM saisies_commercial s JOIN commerciaux c ON c.id=s.commercial_id WHERE s.id=?");
    $stmt->execute([$id]);
    $saisie = $stmt->fetch();
    $pageTitle = 'Modifier Saisie · ' . ($saisie['comm_nom'] ?? '');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && hasPermission('commercial','create')) {
    verifyCsrf();
    $fields = [
        'commercial_id','annee','mois','decade',
        'nouveaux_gold','nouveaux_silver','nouveaux_bronze',
        'nbr_devis','nbr_contrats',
        'recouvrement_interurbain_echu','recouvrement_interurbain_encaisse',
        'recouvrement_touristique_echu','recouvrement_touristique_encaisse',
        'recouvrement_messagerie_echu','recouvrement_messagerie_encaisse',
    ];
    $numFields = array_slice($fields, 4);
    $data = [];
    foreach ($fields as $f) {
        $data[$f] = in_array($f, $numFields) ? (float)str_replace(',','.',$_POST[$f]??0) : (int)($_POST[$f]??0);
    }
    $data['realisation_gold']   = (float)str_replace(',','.',$_POST['realisation_gold']??0);
    $data['realisation_silver'] = (float)str_replace(',','.',$_POST['realisation_silver']??0);
    $data['realisation_bronze'] = (float)str_replace(',','.',$_POST['realisation_bronze']??0);

    $check = $pdo->prepare("SELECT id FROM saisies_commercial WHERE commercial_id=? AND annee=? AND mois=? AND decade=? AND id!=?");
    $check->execute([$data['commercial_id'],$data['annee'],$data['mois'],$data['decade'],$id]);
    if ($check->fetch()) {
        $error = 'Saisie déjà existante pour cette période.';
    } else {
        try {
            if ($id > 0) {
                $set = implode(',',array_map(fn($k)=>"`$k`=?",array_keys($data)));
                $vals = array_values($data); $vals[] = $id;
                $pdo->prepare("UPDATE saisies_commercial SET $set WHERE id=?")->execute($vals);
            } else {
                $data['created_by'] = $user['id'];
                $data['statut'] = 'DRAFT';
                $cols = implode(',',array_map(fn($k)=>"`$k`",array_keys($data)));
                $ph = implode(',',array_fill(0,count($data),'?'));
                $pdo->prepare("INSERT INTO saisies_commercial ($cols) VALUES ($ph)")->execute(array_values($data));
            }
            header('Location: index.php?created=1');
            exit;
        } catch (Exception $e) {
            $error = $e->getMessage();
        }
    }
}

// Commerciaux disponibles
if (in_array($user['role'],['COMMERCIAL_LOCATION','COMMERCIAL_MESSAGERIE'])) {
    $stmt2 = $pdo->prepare("SELECT * FROM commerciaux WHERE id=?");
    $stmt2->execute([$user['entity_id']]);
    $comms = $stmt2->fetchAll();
} else {
    $comms = getCommerciaux();
}

function v2($s, $k, $d = 0) { return htmlspecialchars($s[$k] ?? $d); }
$canEdit = hasPermission('commercial','edit') && (!$saisie || in_array($saisie['statut'],['DRAFT','REJECTED']));
?>

<div class="page-header">
  <div class="page-header-info"><h1><?= $pageTitle ?></h1></div>
  <a href="index.php" class="btn btn-ghost">← Retour</a>
</div>

<?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>

<form method="POST" id="saisieCommercialForm">
  <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

  <div class="card" style="margin-bottom:20px">
    <div class="card-header"><span class="card-title">Identification</span></div>
    <div class="card-body">
      <div class="form-grid">
        <div class="form-group">
          <label>Commercial *</label>
          <select name="commercial_id" class="form-select" required <?= !$canEdit?'disabled':'' ?>>
            <option value="">— Choisir —</option>
            <?php foreach ($comms as $c): ?>
            <option value="<?=$c['id']?>" <?= ($saisie['commercial_id']??$user['entity_id'])==$c['id']?'selected':''?>><?= sanitize($c['nom']) ?> (<?= $c['type'] ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label>Année</label>
          <select name="annee" class="form-select">
            <?php foreach (YEARS as $y): ?><option value="<?=$y?>" <?=$y==(int)v2($saisie,'annee',date('Y'))?'selected':''?>><?=$y?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label>Mois</label>
          <select name="mois" class="form-select">
            <?php foreach (MOIS_FR as $m => $nm): ?><option value="<?=$m?>" <?=$m==(int)v2($saisie,'mois',date('n'))?'selected':''?>><?=$nm?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label>Décade</label>
          <select name="decade" class="form-select">
            <option value="1" <?=v2($saisie,'decade',1)==1?'selected':''?>>D1 (1-10)</option>
            <option value="2" <?=v2($saisie,'decade',1)==2?'selected':''?>>D2 (11-20)</option>
            <option value="3" <?=v2($saisie,'decade',1)==3?'selected':''?>>D3 (21-fin)</option>
          </select>
        </div>
      </div>
    </div>
  </div>

  <!-- Prospection -->
  <div class="card" style="margin-bottom:20px">
    <div class="card-header"><span class="card-title">A. Prospection — Nouveaux Clients</span></div>
    <div class="card-body">
      <div class="form-grid">
        <div class="form-group">
          <label>🥇 Gold — Nombre</label>
          <input type="number" name="nouveaux_gold" class="form-control" min="0" value="<?= v2($saisie,'nouveaux_gold',0) ?>" <?= !$canEdit?'readonly':'' ?>>
        </div>
        <div class="form-group">
          <label>🥇 Gold — Réalisation (MAD)</label>
          <input type="number" name="realisation_gold" class="form-control" step="0.01" min="0" value="<?= v2($saisie,'realisation_gold',0) ?>" <?= !$canEdit?'readonly':'' ?>>
        </div>
        <div class="form-group">
          <label>🥈 Silver — Nombre</label>
          <input type="number" name="nouveaux_silver" class="form-control" min="0" value="<?= v2($saisie,'nouveaux_silver',0) ?>" <?= !$canEdit?'readonly':'' ?>>
        </div>
        <div class="form-group">
          <label>🥈 Silver — Réalisation</label>
          <input type="number" name="realisation_silver" class="form-control" step="0.01" min="0" value="<?= v2($saisie,'realisation_silver',0) ?>" <?= !$canEdit?'readonly':'' ?>>
        </div>
        <div class="form-group">
          <label>🥉 Bronze — Nombre</label>
          <input type="number" name="nouveaux_bronze" class="form-control" min="0" value="<?= v2($saisie,'nouveaux_bronze',0) ?>" <?= !$canEdit?'readonly':'' ?>>
        </div>
        <div class="form-group">
          <label>🥉 Bronze — Réalisation</label>
          <input type="number" name="realisation_bronze" class="form-control" step="0.01" min="0" value="<?= v2($saisie,'realisation_bronze',0) ?>" <?= !$canEdit?'readonly':'' ?>>
        </div>
      </div>
    </div>
  </div>

  <!-- Conversion -->
  <div class="card" style="margin-bottom:20px">
    <div class="card-header"><span class="card-title">B. Conversion</span></div>
    <div class="card-body">
      <div class="form-grid">
        <div class="form-group">
          <label>Nombre de Devis</label>
          <input type="number" name="nbr_devis" class="form-control" min="0" value="<?= v2($saisie,'nbr_devis',0) ?>" <?= !$canEdit?'readonly':'' ?>>
        </div>
        <div class="form-group">
          <label>Nombre Contrats Signés</label>
          <input type="number" name="nbr_contrats" class="form-control" min="0" value="<?= v2($saisie,'nbr_contrats',0) ?>" <?= !$canEdit?'readonly':'' ?>>
        </div>
        <div class="form-group">
          <label>Taux Conversion (calculé)</label>
          <input type="text" id="calc_taux_conv" class="form-control calc-field" readonly>
        </div>
      </div>
    </div>
  </div>

  <!-- Recouvrement -->
  <div class="card" style="margin-bottom:20px">
    <div class="card-header"><span class="card-title">C. Recouvrement</span></div>
    <div class="card-body">
      <?php foreach (['interurbain'=>'Interurbain','touristique'=>'Touristique','messagerie'=>'Messagerie'] as $type => $label): ?>
      <div class="section-header"><div class="section-dot"></div><h3><?= $label ?></h3></div>
      <div class="form-grid" style="margin-bottom:16px">
        <div class="form-group">
          <label>Montant Échu</label>
          <input type="number" name="recouvrement_<?=$type?>_echu" class="form-control" step="0.01" min="0"
                 value="<?= v2($saisie,"recouvrement_{$type}_echu",0) ?>" <?= !$canEdit?'readonly':'' ?>>
        </div>
        <div class="form-group">
          <label>Montant Encaissé</label>
          <input type="number" name="recouvrement_<?=$type?>_encaisse" class="form-control" step="0.01" min="0"
                 value="<?= v2($saisie,"recouvrement_{$type}_encaisse",0) ?>" <?= !$canEdit?'readonly':'' ?>>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

  <?php if ($canEdit): ?>
  <div style="display:flex;justify-content:flex-end;gap:8px;margin-bottom:24px">
    <a href="index.php" class="btn btn-ghost">Annuler</a>
    <button type="submit" class="btn btn-primary">Enregistrer</button>
  </div>
  <?php endif; ?>
</form>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
