<?php
$pageTitle = 'Événements';
require_once __DIR__ . '/../../includes/header.php';
if (!hasPermission('evenements','view')) { echo '<div class="alert alert-danger">Accès refusé.</div>'; require __DIR__.'/../../includes/footer.php'; exit; }

$pdo  = getDB();
$user = currentUser();
$id   = (int)($_GET['id'] ?? 0);
$isAdmin = $user['role'] === 'ADMIN';

// Traitement POST (Admin only)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $isAdmin) {
    verifyCsrf();
    $action = $_POST['action'] ?? 'save';

    if ($action === 'delete' && $id > 0) {
        $pdo->prepare("DELETE FROM evenements WHERE id=?")->execute([$id]);
        auditLog($user['id'],$user['username'],'DELETE','EVENEMENT',$id);
        header('Location: index.php?deleted=1');
        exit;
    }

    $data = [
        'titre'            => trim($_POST['titre']),
        'type'             => $_POST['type'],
        'impact_niveau'    => $_POST['impact_niveau'],
        'impact_activite'  => $_POST['impact_activite'],
        'description'      => trim($_POST['description'] ?? ''),
        'date_debut'       => $_POST['date_debut'],
        'date_fin'         => $_POST['date_fin'] ?: null,
        'agences_concernees' => json_encode(array_map('intval', $_POST['agences_concernees'] ?? [])),
    ];
    if ($id > 0) {
        $set = implode(',',array_map(fn($k)=>"`$k`=?",array_keys($data)));
        $vals = array_values($data); $vals[] = $id;
        $pdo->prepare("UPDATE evenements SET $set WHERE id=?")->execute($vals);
    } else {
        $data['created_by'] = $user['id'];
        $cols = implode(',',array_map(fn($k)=>"`$k`",array_keys($data)));
        $ph   = implode(',',array_fill(0,count($data),'?'));
        $pdo->prepare("INSERT INTO evenements ($cols) VALUES ($ph)")->execute(array_values($data));
    }
    header('Location: index.php?saved=1');
    exit;
}

// Mode édition
if ($id > 0 || isset($_GET['new'])) {
    $ev = null;
    if ($id > 0) {
        $stmt = $pdo->prepare("SELECT * FROM evenements WHERE id=?");
        $stmt->execute([$id]);
        $ev = $stmt->fetch();
    }
    $agences = getAgences();
    $selectedAgences = json_decode($ev['agences_concernees'] ?? '[]', true) ?: [];
    function ve($e,$k,$d=''){return htmlspecialchars($e[$k]??$d);}
    $pageTitle = $id > 0 ? 'Modifier Événement' : 'Nouvel Événement';
    ?>
    <div class="page-header">
      <div class="page-header-info"><h1><?= $pageTitle ?></h1></div>
      <div class="page-actions">
        <a href="index.php" class="btn btn-ghost">← Retour</a>
        <?php if ($id > 0 && $isAdmin): ?>
        <form method="POST" style="display:inline">
          <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
          <input type="hidden" name="action" value="delete">
          <button type="submit" class="btn btn-danger btn-sm" data-confirm="Confirmer la suppression ?">Supprimer</button>
        </form>
        <?php endif; ?>
      </div>
    </div>

    <?php if (!$isAdmin): ?>
    <div class="alert alert-warning">Seul l'ADMIN peut créer/modifier des événements.</div>
    <?php else: ?>
    <div class="card" style="max-width:750px">
      <div class="card-body">
        <form method="POST">
          <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
          <div class="form-grid">
            <div class="form-group" style="grid-column:1/-1">
              <label>Titre *</label>
              <input type="text" name="titre" class="form-control" required value="<?= ve($ev??[],'titre') ?>">
            </div>
            <div class="form-group">
              <label>Type *</label>
              <select name="type" class="form-select" required>
                <?php foreach (['GREVE','PANNE','CONCURRENCE','METEO','AUTRE'] as $t): ?>
                <option value="<?=$t?>" <?= ve($ev??[],'type')===$t?'selected':''?>><?=$t?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label>Impact Niveau</label>
              <select name="impact_niveau" class="form-select">
                <?php foreach (['FAIBLE','MOYEN','CRITIQUE'] as $n): ?>
                <option value="<?=$n?>" <?= ve($ev??[],'impact_niveau','MOYEN')===$n?'selected':''?>><?=$n?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label>Impact Activité</label>
              <select name="impact_activite" class="form-select">
                <option value="POSITIF" <?= ve($ev??[],'impact_activite')==='POSITIF'?'selected':''?>>POSITIF</option>
                <option value="NEGATIF" <?= ve($ev??[],'impact_activite')==='NEGATIF'?'selected':''?>>NEGATIF</option>
              </select>
            </div>
            <div class="form-group">
              <label>Date Début *</label>
              <input type="date" name="date_debut" class="form-control" required value="<?= ve($ev??[],'date_debut',date('Y-m-d')) ?>">
            </div>
            <div class="form-group">
              <label>Date Fin</label>
              <input type="date" name="date_fin" class="form-control" value="<?= ve($ev??[],'date_fin') ?>">
            </div>
            <div class="form-group" style="grid-column:1/-1">
              <label>Description</label>
              <textarea name="description" class="form-control" rows="4"><?= ve($ev??[],'description') ?></textarea>
            </div>
            <div class="form-group" style="grid-column:1/-1">
              <label>Agences Concernées</label>
              <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:8px">
                <?php foreach ($agences as $ag): ?>
                <label style="display:flex;align-items:center;gap:8px;font-size:.875rem;cursor:pointer">
                  <input type="checkbox" name="agences_concernees[]" value="<?= $ag['id'] ?>"
                         <?= in_array($ag['id'],$selectedAgences)?'checked':'' ?>>
                  <?= sanitize($ag['nom']) ?>
                </label>
                <?php endforeach; ?>
              </div>
            </div>
          </div>
          <div style="display:flex;gap:8px;justify-content:flex-end;margin-top:20px">
            <a href="index.php" class="btn btn-ghost">Annuler</a>
            <button type="submit" class="btn btn-primary">Enregistrer</button>
          </div>
        </form>
      </div>
    </div>
    <?php endif; ?>
    <?php
    require __DIR__ . '/../../includes/footer.php';
    exit;
}

// ── LISTE ──
$events = $pdo->query("
    SELECT e.*, u.full_name AS auteur
    FROM evenements e
    JOIN users u ON u.id = e.created_by
    ORDER BY e.date_debut DESC
")->fetchAll();
?>

<div class="page-header">
  <div class="page-header-info">
    <h1>Événements</h1>
    <p>Grèves, pannes, concurrence, incidents affectant l'activité</p>
  </div>
  <?php if ($isAdmin): ?>
  <a href="?new=1" class="btn btn-primary">+ Nouvel Événement</a>
  <?php endif; ?>
</div>

<?php if (isset($_GET['saved'])): ?><div class="alert alert-success">Événement enregistré.</div><?php endif; ?>
<?php if (isset($_GET['deleted'])): ?><div class="alert alert-warning">Événement supprimé.</div><?php endif; ?>

<div class="card">
  <div class="table-wrapper">
    <table>
      <thead>
        <tr>
          <th>Titre</th>
          <th>Type</th>
          <th>Niveau</th>
          <th>Impact</th>
          <th>Dates</th>
          <th>Créé par</th>
          <th class="no-print">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($events)): ?>
        <tr><td colspan="7" class="text-center text-muted" style="padding:32px">Aucun événement</td></tr>
        <?php else: foreach ($events as $ev): ?>
        <tr>
          <td class="fw-semi"><?= sanitize($ev['titre']) ?></td>
          <td><span class="badge badge-draft"><?= $ev['type'] ?></span></td>
          <td><span class="badge badge-<?= $ev['impact_niveau']==='CRITIQUE'?'danger':($ev['impact_niveau']==='MOYEN'?'warning':'info') ?>"><?= $ev['impact_niveau'] ?></span></td>
          <td><span class="badge badge-<?= $ev['impact_activite']==='POSITIF'?'success':'danger' ?>"><?= $ev['impact_activite'] ?></span></td>
          <td class="text-muted fs-sm">
            <?= date('d/m/Y', strtotime($ev['date_debut'])) ?>
            <?= $ev['date_fin'] ? ' → '.date('d/m/Y', strtotime($ev['date_fin'])) : '' ?>
          </td>
          <td class="text-muted fs-sm"><?= sanitize($ev['auteur']) ?></td>
          <td class="no-print">
            <?php if ($isAdmin): ?>
            <a href="?id=<?= $ev['id'] ?>" class="btn btn-ghost btn-sm">✏</a>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
