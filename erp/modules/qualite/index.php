<?php
$pageTitle = 'Qualité';
require_once __DIR__ . '/../../includes/header.php';
if (!hasPermission('qualite','view')) { echo '<div class="alert alert-danger">Accès refusé.</div>'; require __DIR__.'/../../includes/footer.php'; exit; }

$pdo  = getDB();
$user = currentUser();
$id   = (int)($_GET['id'] ?? 0);
$mode = $id > 0 ? 'edit' : 'list';
$error = $success = '';

// Mode saisie/édition
if ($mode === 'edit' || isset($_GET['new'])) {
    $saisie = null;
    if ($id > 0) {
        $stmt = $pdo->prepare("SELECT s.*, c.nom AS centre_nom FROM saisies_qualite s JOIN centres_qualite c ON c.id=s.centre_id WHERE s.id=?");
        $stmt->execute([$id]);
        $saisie = $stmt->fetch();
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && hasPermission('qualite','create')) {
        verifyCsrf();
        $data = [
            'centre_id'               => (int)$_POST['centre_id'],
            'annee'                   => (int)$_POST['annee'],
            'mois'                    => (int)$_POST['mois'],
            'decade'                  => (int)$_POST['decade'],
            'reclamations_formulees'  => (int)$_POST['reclamations_formulees'],
            'reclamations_traitees'   => (int)$_POST['reclamations_traitees'],
            'actions_correctives'     => trim($_POST['actions_correctives'] ?? ''),
            'veille_concurrentielle'  => trim($_POST['veille_concurrentielle'] ?? ''),
            'incidents'               => trim($_POST['incidents'] ?? ''),
            'evenements_s1'           => trim($_POST['evenements_s1'] ?? ''),
        ];
        try {
            if ($id > 0) {
                $set = implode(',',array_map(fn($k)=>"`$k`=?",array_keys($data)));
                $vals = array_values($data); $vals[] = $id;
                $pdo->prepare("UPDATE saisies_qualite SET $set WHERE id=?")->execute($vals);
            } else {
                $data['created_by'] = $user['id'];
                $data['statut']     = 'DRAFT';
                $cols = implode(',',array_map(fn($k)=>"`$k`",array_keys($data)));
                $ph   = implode(',',array_fill(0,count($data),'?'));
                $pdo->prepare("INSERT INTO saisies_qualite ($cols) VALUES ($ph)")->execute(array_values($data));
            }
            header('Location: index.php?saved=1');
            exit;
        } catch (Exception $e) {
            $error = $e->getMessage();
        }
    }

    // Centres accessibles
    if ($user['role'] === 'CENTER') {
        $stC = $pdo->prepare("SELECT * FROM centres_qualite WHERE id=?");
        $stC->execute([$user['entity_id']]);
        $centres = $stC->fetchAll();
    } else {
        $centres = getCentres();
    }
    $pageTitle = $id > 0 ? 'Modifier Saisie Qualité' : 'Nouvelle Saisie Qualité';
    $canEdit   = hasPermission('qualite','edit') && (!$saisie || in_array($saisie['statut'],['DRAFT','REJECTED']));
    function vq($s,$k,$d=''){return htmlspecialchars($s[$k]??$d);}
    ?>

    <div class="page-header">
      <div class="page-header-info"><h1><?= $pageTitle ?></h1><?php if ($saisie): ?><p><?= statutBadge($saisie['statut']) ?></p><?php endif; ?></div>
      <a href="index.php" class="btn btn-ghost">← Retour</a>
    </div>
    <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>

    <form method="POST">
      <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
      <div class="card" style="margin-bottom:20px">
        <div class="card-header"><span class="card-title">Identification</span></div>
        <div class="card-body">
          <div class="form-grid">
            <div class="form-group">
              <label>Centre Qualité *</label>
              <select name="centre_id" class="form-select" required <?= !$canEdit?'disabled':'' ?>>
                <?php foreach ($centres as $c): ?>
                <option value="<?=$c['id']?>" <?= ($saisie['centre_id']??$user['entity_id'])==$c['id']?'selected':''?>><?= sanitize($c['nom']) ?> — <?= sanitize($c['responsable']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label>Année</label>
              <select name="annee" class="form-select">
                <?php foreach (YEARS as $y): ?><option value="<?=$y?>" <?=$y==(int)vq($saisie??[],'annee',date('Y'))?'selected':''?>><?=$y?></option><?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label>Mois</label>
              <select name="mois" class="form-select">
                <?php foreach (MOIS_FR as $m => $nm): ?><option value="<?=$m?>" <?=$m==(int)vq($saisie??[],'mois',date('n'))?'selected':''?>><?=$nm?></option><?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label>Décade</label>
              <select name="decade" class="form-select">
                <option value="1" <?=vq($saisie??[],'decade',1)==1?'selected':''?>>D1</option>
                <option value="2" <?=vq($saisie??[],'decade',1)==2?'selected':''?>>D2</option>
                <option value="3" <?=vq($saisie??[],'decade',1)==3?'selected':''?>>D3</option>
              </select>
            </div>
          </div>
        </div>
      </div>

      <div class="card" style="margin-bottom:20px">
        <div class="card-header"><span class="card-title">Réclamations</span></div>
        <div class="card-body">
          <div class="form-grid">
            <div class="form-group">
              <label>Réclamations Formulées</label>
              <input type="number" name="reclamations_formulees" class="form-control" min="0" value="<?= vq($saisie??[],'reclamations_formulees',0) ?>" <?= !$canEdit?'readonly':'' ?>>
            </div>
            <div class="form-group">
              <label>Réclamations Traitées</label>
              <input type="number" name="reclamations_traitees" class="form-control" min="0" value="<?= vq($saisie??[],'reclamations_traitees',0) ?>" <?= !$canEdit?'readonly':'' ?>>
            </div>
          </div>
          <div class="form-group" style="margin-top:12px">
            <label>Actions Correctives</label>
            <textarea name="actions_correctives" class="form-control" rows="3" <?= !$canEdit?'readonly':'' ?>><?= vq($saisie??[],'actions_correctives') ?></textarea>
          </div>
        </div>
      </div>

      <div class="card" style="margin-bottom:20px">
        <div class="card-header"><span class="card-title">Veille & Incidents</span></div>
        <div class="card-body">
          <div class="form-group" style="margin-bottom:16px">
            <label>Veille Concurrentielle</label>
            <textarea name="veille_concurrentielle" class="form-control" rows="4" <?= !$canEdit?'readonly':'' ?>><?= vq($saisie??[],'veille_concurrentielle') ?></textarea>
          </div>
          <div class="form-group" style="margin-bottom:16px">
            <label>Incidents / Difficultés</label>
            <textarea name="incidents" class="form-control" rows="4" <?= !$canEdit?'readonly':'' ?>><?= vq($saisie??[],'incidents') ?></textarea>
          </div>
          <div class="form-group">
            <label>Événements S+1 (Semaine prochaine)</label>
            <textarea name="evenements_s1" class="form-control" rows="3" <?= !$canEdit?'readonly':'' ?>><?= vq($saisie??[],'evenements_s1') ?></textarea>
          </div>
        </div>
      </div>

      <?php if ($canEdit): ?>
      <div style="display:flex;gap:8px;justify-content:flex-end;margin-bottom:24px">
        <a href="index.php" class="btn btn-ghost">Annuler</a>
        <button type="submit" class="btn btn-primary">Enregistrer</button>
      </div>
      <?php endif; ?>
    </form>

<?php
    require __DIR__ . '/../../includes/footer.php';
    exit;
}

// ── MODE LISTE ────────────────────────────────────────────
$fAnnee = (int)($_GET['annee'] ?? date('Y'));
$fMois  = (int)($_GET['mois']  ?? date('n'));
$whereC = $user['role'] === 'CENTER' ? "AND s.centre_id = " . (int)$user['entity_id'] : '';
$saisies = $pdo->query("
    SELECT s.*, cq.nom AS centre_nom, cq.responsable, u.full_name AS saisie_par
    FROM saisies_qualite s
    JOIN centres_qualite cq ON cq.id = s.centre_id
    LEFT JOIN users u ON u.id = s.created_by
    WHERE s.annee=$fAnnee AND s.mois=$fMois $whereC
    ORDER BY cq.nom, s.decade
")->fetchAll();
?>

<div class="page-header">
  <div class="page-header-info">
    <h1>Module Qualité</h1>
    <p>Réclamations · Veille · Incidents · Prévisions</p>
  </div>
  <div class="page-actions">
    <?php if (hasPermission('qualite','create')): ?>
    <a href="?new=1" class="btn btn-primary">+ Nouvelle Saisie</a>
    <?php endif; ?>
  </div>
</div>

<?php if (isset($_GET['saved'])): ?>
<div class="alert alert-success">Saisie enregistrée.</div>
<?php endif; ?>

<div class="card" style="margin-bottom:20px">
  <div class="card-body" style="padding:16px">
    <form method="GET" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end">
      <div class="form-group">
        <label>Année</label>
        <select name="annee" class="form-select" style="width:100px">
          <?php foreach (YEARS as $y): ?><option value="<?=$y?>" <?=$y===$fAnnee?'selected':''?>><?=$y?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Mois</label>
        <select name="mois" class="form-select" style="width:130px">
          <?php foreach (MOIS_FR as $m => $nm): ?><option value="<?=$m?>" <?=$m===$fMois?'selected':''?>><?=$nm?></option><?php endforeach; ?>
        </select>
      </div>
      <button type="submit" class="btn btn-primary btn-sm">Filtrer</button>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <span class="card-title">Saisies Qualité · <?= nomMois($fMois) ?> <?= $fAnnee ?></span>
  </div>
  <div class="table-wrapper">
    <table>
      <thead>
        <tr>
          <th>Centre</th>
          <th>Responsable</th>
          <th>Décade</th>
          <th class="text-right">Formulées</th>
          <th class="text-right">Traitées</th>
          <th class="text-right">Taux Trait.</th>
          <th>Statut</th>
          <th class="no-print">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($saisies)): ?>
        <tr><td colspan="8" class="text-center text-muted" style="padding:32px">Aucune saisie</td></tr>
        <?php else: foreach ($saisies as $s):
          $taux = $s['reclamations_formulees'] > 0 ? round($s['reclamations_traitees']/$s['reclamations_formulees']*100,1) : 100;
        ?>
        <tr>
          <td class="fw-semi"><?= sanitize($s['centre_nom']) ?></td>
          <td><?= sanitize($s['responsable']) ?></td>
          <td>D<?= $s['decade'] ?></td>
          <td class="num"><?= $s['reclamations_formulees'] ?></td>
          <td class="num"><?= $s['reclamations_traitees'] ?></td>
          <td class="num <?= $taux >= 80 ? 'text-success' : ($taux >= 50 ? 'text-warning' : 'text-danger') ?>"><?= $taux ?>%</td>
          <td><?= statutBadge($s['statut']) ?></td>
          <td class="no-print">
            <a href="?id=<?= $s['id'] ?>" class="btn btn-ghost btn-sm">✏ Modifier</a>
          </td>
        </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
