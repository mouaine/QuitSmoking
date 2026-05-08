<?php
$pageTitle = 'Client';
require_once __DIR__ . '/../../includes/header.php';
if (!hasPermission('commercial','view')) { echo '<div class="alert alert-danger">Accès refusé.</div>'; require __DIR__.'/../../includes/footer.php'; exit; }

$pdo  = getDB();
$user = currentUser();
$id   = (int)($_GET['id'] ?? 0);
$client = null;

if ($id > 0) {
    $stmt = $pdo->prepare("SELECT * FROM clients WHERE id=?");
    $stmt->execute([$id]);
    $client = $stmt->fetch();
    $pageTitle = 'Client · ' . ($client['nom'] ?? '');
} else {
    $pageTitle = 'Nouveau Client';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && hasPermission('commercial','create')) {
    verifyCsrf();
    $data = [
        'commercial_id' => (int)$_POST['commercial_id'],
        'nom'           => trim($_POST['nom']),
        'type'          => $_POST['type'],
        'potentiel'     => $_POST['potentiel'],
        'statut'        => $_POST['statut'],
        'telephone'     => trim($_POST['telephone'] ?? ''),
        'email'         => trim($_POST['email'] ?? ''),
        'adresse'       => trim($_POST['adresse'] ?? ''),
        'notes'         => trim($_POST['notes'] ?? ''),
    ];
    if ($id > 0) {
        $set = implode(',',array_map(fn($k)=>"`$k`=?",array_keys($data)));
        $vals = array_values($data); $vals[] = $id;
        $pdo->prepare("UPDATE clients SET $set WHERE id=?")->execute($vals);
    } else {
        $cols = implode(',',array_map(fn($k)=>"`$k`",array_keys($data)));
        $ph = implode(',',array_fill(0,count($data),'?'));
        $pdo->prepare("INSERT INTO clients ($cols) VALUES ($ph)")->execute(array_values($data));
    }
    header('Location: index.php?tab=clients');
    exit;
}

if (in_array($user['role'],['COMMERCIAL_LOCATION','COMMERCIAL_MESSAGERIE'])) {
    $st = $pdo->prepare("SELECT * FROM commerciaux WHERE id=?");
    $st->execute([$user['entity_id']]);
    $comms = $st->fetchAll();
} else {
    $comms = getCommerciaux();
}
function vc($c,$k,$d=''){return htmlspecialchars($c[$k]??$d);}
$canEdit = hasPermission('commercial','edit');
?>

<div class="page-header">
  <div class="page-header-info"><h1><?= $pageTitle ?></h1></div>
  <a href="index.php?tab=clients" class="btn btn-ghost">← Retour</a>
</div>

<div class="card" style="max-width:700px">
  <div class="card-body">
    <form method="POST">
      <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
      <div class="form-grid">
        <div class="form-group" style="grid-column:1/-1">
          <label>Nom du Client *</label>
          <input type="text" name="nom" class="form-control" required value="<?= vc($client??[],'nom') ?>" <?= !$canEdit?'readonly':'' ?>>
        </div>
        <div class="form-group">
          <label>Commercial *</label>
          <select name="commercial_id" class="form-select" required <?= !$canEdit?'disabled':'' ?>>
            <?php foreach ($comms as $c): ?>
            <option value="<?=$c['id']?>" <?= ($client['commercial_id']??$user['entity_id'])==$c['id']?'selected':''?>><?= sanitize($c['nom']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label>Type *</label>
          <select name="type" class="form-select" required <?= !$canEdit?'disabled':'' ?>>
            <option value="TOURISTIQUE" <?= vc($client??[],'type')==='TOURISTIQUE'?'selected':''?>>Touristique</option>
            <option value="MESSAGERIE"  <?= vc($client??[],'type')==='MESSAGERIE'?'selected':''?>>Messagerie</option>
            <option value="ENTREPRISE"  <?= vc($client??[],'type')==='ENTREPRISE'?'selected':''?>>Entreprise</option>
          </select>
        </div>
        <div class="form-group">
          <label>Potentiel *</label>
          <select name="potentiel" class="form-select" required <?= !$canEdit?'disabled':'' ?>>
            <?php foreach (['FAIBLE','MOYEN','FORT','STRATEGIQUE'] as $p): ?>
            <option value="<?=$p?>" <?= vc($client??[],'potentiel')===$p?'selected':''?>><?=$p?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label>Statut</label>
          <select name="statut" class="form-select" <?= !$canEdit?'disabled':'' ?>>
            <option value="NOUVEAU" <?= vc($client??[],'statut','NOUVEAU')==='NOUVEAU'?'selected':''?>>Nouveau</option>
            <option value="ANCIEN"  <?= vc($client??[],'statut')==='ANCIEN'?'selected':''?>>Ancien</option>
          </select>
        </div>
        <div class="form-group">
          <label>Téléphone</label>
          <input type="tel" name="telephone" class="form-control" value="<?= vc($client??[],'telephone') ?>" <?= !$canEdit?'readonly':'' ?>>
        </div>
        <div class="form-group">
          <label>Email</label>
          <input type="email" name="email" class="form-control" value="<?= vc($client??[],'email') ?>" <?= !$canEdit?'readonly':'' ?>>
        </div>
        <div class="form-group" style="grid-column:1/-1">
          <label>Adresse</label>
          <textarea name="adresse" class="form-control" <?= !$canEdit?'readonly':'' ?>><?= vc($client??[],'adresse') ?></textarea>
        </div>
        <div class="form-group" style="grid-column:1/-1">
          <label>Notes</label>
          <textarea name="notes" class="form-control" <?= !$canEdit?'readonly':'' ?>><?= vc($client??[],'notes') ?></textarea>
        </div>
      </div>
      <?php if ($canEdit): ?>
      <div style="display:flex;gap:8px;justify-content:flex-end;margin-top:20px">
        <a href="index.php?tab=clients" class="btn btn-ghost">Annuler</a>
        <button type="submit" class="btn btn-primary">Enregistrer</button>
      </div>
      <?php endif; ?>
    </form>
  </div>
</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
