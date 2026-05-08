<?php
$pageTitle = 'Administration';
require_once __DIR__ . '/../../includes/header.php';
requireRole(['ADMIN']);

$pdo  = getDB();
$user = currentUser();
$tab  = $_GET['tab'] ?? 'users';
?>

<div class="page-header">
  <div class="page-header-info">
    <h1>Administration</h1>
    <p>Gestion utilisateurs · Permissions · Audit · Backup</p>
  </div>
</div>

<div class="tabs" data-tabs-parent="1">
  <button class="tab-btn <?= $tab==='users'?'active':''?>" data-tab="tab-users" onclick="setTab('users')">Utilisateurs</button>
  <button class="tab-btn <?= $tab==='permissions'?'active':''?>" data-tab="tab-permissions" onclick="setTab('permissions')">Permissions</button>
  <button class="tab-btn <?= $tab==='audit'?'active':''?>" data-tab="tab-audit" onclick="setTab('audit')">Journal Audit</button>
  <button class="tab-btn <?= $tab==='backup'?'active':''?>" data-tab="tab-backup" onclick="setTab('backup')">Backup</button>
  <button class="tab-btn <?= $tab==='agences_list'?'active':''?>" data-tab="tab-agences_list" onclick="setTab('agences_list')">Agences</button>
</div>

<!-- UTILISATEURS -->
<div id="tab-users" class="tab-panel <?= $tab==='users'?'active':''?>">
  <?php
  // Traitement user
  if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['tab_action'] ?? '') === 'user') {
      verifyCsrf();
      $act = $_POST['action_type'] ?? '';
      if ($act === 'create') {
          $pwd = password_hash($_POST['new_password'], PASSWORD_DEFAULT);
          $pdo->prepare("INSERT INTO users (username,password,full_name,email,role,entity_id,is_active) VALUES (?,?,?,?,?,?,1)")
              ->execute([
                  trim($_POST['username']), $pwd, trim($_POST['full_name']),
                  trim($_POST['email']), $_POST['role'], ($_POST['entity_id'] ?: null)
              ]);
          auditLog($user['id'],$user['username'],'CREATE_USER',null,null);
      } elseif ($act === 'toggle') {
          $uid = (int)$_POST['uid'];
          if ($uid !== $user['id']) {
              $pdo->prepare("UPDATE users SET is_active = 1 - is_active WHERE id=?")->execute([$uid]);
          }
      } elseif ($act === 'reset_pwd') {
          $uid = (int)$_POST['uid'];
          $pwd = password_hash($_POST['new_pwd'], PASSWORD_DEFAULT);
          $pdo->prepare("UPDATE users SET password=? WHERE id=?")->execute([$pwd, $uid]);
          auditLog($user['id'],$user['username'],'RESET_PWD','USER',$uid);
      }
      header("Location: index.php?tab=users&done=1");
      exit;
  }

  $users = $pdo->query("SELECT u.*, a.nom AS agence_nom, c.nom AS comm_nom, cq.nom AS centre_nom
      FROM users u
      LEFT JOIN agences a ON a.id=u.entity_id AND u.role='AGENCY'
      LEFT JOIN commerciaux c ON c.id=u.entity_id AND u.role IN ('COMMERCIAL_LOCATION','COMMERCIAL_MESSAGERIE')
      LEFT JOIN centres_qualite cq ON cq.id=u.entity_id AND u.role='CENTER'
      ORDER BY u.role, u.full_name")->fetchAll();
  ?>
  <?php if (isset($_GET['done'])): ?><div class="alert alert-success">Action effectuée.</div><?php endif; ?>

  <div class="card" style="margin-bottom:20px">
    <div class="card-header">
      <span class="card-title">Utilisateurs (<?= count($users) ?>)</span>
      <button class="btn btn-primary btn-sm" data-modal-open="modalNewUser">+ Ajouter</button>
    </div>
    <div class="table-wrapper">
      <table>
        <thead><tr><th>Nom</th><th>Login</th><th>Rôle</th><th>Entité</th><th>Dernière Connexion</th><th>Statut</th><th>Actions</th></tr></thead>
        <tbody>
          <?php foreach ($users as $u): ?>
          <tr>
            <td class="fw-semi"><?= sanitize($u['full_name']) ?></td>
            <td class="text-muted fs-sm"><?= sanitize($u['username']) ?></td>
            <td><span class="badge badge-primary"><?= $u['role'] ?></span></td>
            <td class="fs-sm"><?= sanitize($u['agence_nom'] ?? $u['comm_nom'] ?? $u['centre_nom'] ?? '—') ?></td>
            <td class="text-muted fs-sm"><?= $u['last_login'] ? date('d/m/Y H:i', strtotime($u['last_login'])) : 'Jamais' ?></td>
            <td><?= $u['is_active'] ? '<span class="badge badge-success">Actif</span>' : '<span class="badge badge-danger">Inactif</span>' ?></td>
            <td>
              <form method="POST" style="display:inline">
                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                <input type="hidden" name="tab_action" value="user">
                <input type="hidden" name="action_type" value="toggle">
                <input type="hidden" name="uid" value="<?= $u['id'] ?>">
                <button type="submit" class="btn btn-ghost btn-sm" <?= $u['id']===$user['id']?'disabled':''?>>
                  <?= $u['is_active'] ? 'Désactiver' : 'Activer' ?>
                </button>
              </form>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- PERMISSIONS -->
<div id="tab-permissions" class="tab-panel <?= $tab==='permissions'?'active':''?>">
  <?php
  $roles = ['AGENCY','COMMERCIAL_LOCATION','COMMERCIAL_MESSAGERIE','CENTER'];
  $modules = ['dashboard','agences','commercial','qualite','evenements','validation','rapports','admin'];
  $perms = $pdo->query("SELECT * FROM permissions ORDER BY role, module")->fetchAll();
  $permIdx = [];
  foreach ($perms as $p) $permIdx[$p['role']][$p['module']] = $p;

  if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['tab_action'] ?? '') === 'permissions') {
      verifyCsrf();
      foreach ($roles as $role) {
          foreach ($modules as $mod) {
              $pdo->prepare("INSERT INTO permissions (role,module,can_view,can_create,can_edit,can_validate,can_export)
                             VALUES (?,?,?,?,?,?,?)
                             ON DUPLICATE KEY UPDATE can_view=VALUES(can_view),can_create=VALUES(can_create),
                             can_edit=VALUES(can_edit),can_validate=VALUES(can_validate),can_export=VALUES(can_export)")
                  ->execute([$role,$mod,
                      isset($_POST["p_{$role}_{$mod}_view"]) ? 1 : 0,
                      isset($_POST["p_{$role}_{$mod}_create"]) ? 1 : 0,
                      isset($_POST["p_{$role}_{$mod}_edit"]) ? 1 : 0,
                      isset($_POST["p_{$role}_{$mod}_validate"]) ? 1 : 0,
                      isset($_POST["p_{$role}_{$mod}_export"]) ? 1 : 0,
                  ]);
          }
      }
      header("Location: index.php?tab=permissions&done=1");
      exit;
  }
  ?>
  <?php if (isset($_GET['done'])): ?><div class="alert alert-success">Permissions enregistrées.</div><?php endif; ?>

  <form method="POST">
    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
    <input type="hidden" name="tab_action" value="permissions">
    <div class="card">
      <div class="card-header"><span class="card-title">Matrice des Permissions</span></div>
      <div class="table-wrapper" style="font-size:.8rem">
        <table>
          <thead>
            <tr>
              <th>Module</th>
              <?php foreach ($roles as $role): ?>
              <th colspan="5" style="text-align:center"><?= $role ?></th>
              <?php endforeach; ?>
            </tr>
            <tr>
              <th></th>
              <?php foreach ($roles as $r): ?>
              <?php foreach (['V','C','E','Val','Exp'] as $a): ?>
              <th style="font-size:.65rem;text-align:center"><?=$a?></th>
              <?php endforeach; ?>
              <?php endforeach; ?>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($modules as $mod): ?>
            <tr>
              <td class="fw-semi"><?= ucfirst($mod) ?></td>
              <?php foreach ($roles as $role):
                $p = $permIdx[$role][$mod] ?? [];
                foreach (['can_view'=>'view','can_create'=>'create','can_edit'=>'edit','can_validate'=>'validate','can_export'=>'export'] as $col => $key):
              ?>
              <td style="text-align:center">
                <input type="checkbox" name="p_<?=$role?>_<?=$mod?>_<?=$key?>" <?= ($p[$col]??0)?'checked':''?>>
              </td>
              <?php endforeach; endforeach; ?>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div style="padding:16px;border-top:1px solid var(--border)">
        <button type="submit" class="btn btn-primary">Enregistrer les permissions</button>
        <span class="text-muted fs-sm" style="margin-left:12px">V=Voir, C=Créer, E=Modifier, Val=Valider, Exp=Exporter</span>
      </div>
    </div>
  </form>
</div>

<!-- AUDIT LOG -->
<div id="tab-audit" class="tab-panel <?= $tab==='audit'?'active':''?>">
  <?php
  $auditLogs = $pdo->query("SELECT * FROM audit_log ORDER BY created_at DESC LIMIT 200")->fetchAll();
  ?>
  <div class="card">
    <div class="card-header"><span class="card-title">Journal d'Audit (200 dernières entrées)</span></div>
    <div class="table-wrapper" style="font-size:.8rem">
      <table>
        <thead><tr><th>Date</th><th>Utilisateur</th><th>Action</th><th>Module</th><th>ID</th><th>Champ</th><th>Avant</th><th>Après</th><th>IP</th></tr></thead>
        <tbody>
          <?php foreach ($auditLogs as $l): ?>
          <tr>
            <td class="text-muted"><?= date('d/m/Y H:i:s', strtotime($l['created_at'])) ?></td>
            <td><?= sanitize($l['username']) ?></td>
            <td><span class="badge badge-draft"><?= $l['action'] ?></span></td>
            <td><?= $l['module'] ?? '—' ?></td>
            <td><?= $l['record_id'] ?? '—' ?></td>
            <td><?= sanitize($l['champ'] ?? '') ?></td>
            <td class="text-muted" style="max-width:120px;overflow:hidden;text-overflow:ellipsis"><?= sanitize(substr($l['valeur_avant']??'',0,50)) ?></td>
            <td style="max-width:120px;overflow:hidden;text-overflow:ellipsis"><?= sanitize(substr($l['valeur_apres']??'',0,50)) ?></td>
            <td class="text-muted"><?= sanitize($l['ip_address'] ?? '') ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- BACKUP -->
<div id="tab-backup" class="tab-panel <?= $tab==='backup'?'active':''?>">
  <div class="card" style="max-width:600px">
    <div class="card-header"><span class="card-title">Backup Base de Données</span></div>
    <div class="card-body">
      <p class="text-muted" style="margin-bottom:16px">Générez une sauvegarde complète de la base de données MySQL.</p>
      <div style="display:flex;gap:12px;margin-bottom:24px">
        <form method="POST" action="backup_action.php">
          <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
          <input type="hidden" name="type" value="manual">
          <button type="submit" class="btn btn-primary">
            <svg viewBox="0 0 24 24" fill="none" width="16" height="16"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4M7 10l5 5 5-5M12 15V3" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
            Backup Manuel
          </button>
        </form>
      </div>
      <?php
      $backupLogs = $pdo->query("SELECT b.*, u.full_name FROM backup_log b LEFT JOIN users u ON u.id=b.created_by ORDER BY b.created_at DESC LIMIT 20")->fetchAll();
      ?>
      <?php if (!empty($backupLogs)): ?>
      <div class="section-header"><div class="section-dot"></div><h3>Historique</h3></div>
      <table style="font-size:.8rem">
        <thead><tr><th>Fichier</th><th>Type</th><th>Taille</th><th>Par</th><th>Date</th></tr></thead>
        <tbody>
          <?php foreach ($backupLogs as $b): ?>
          <tr>
            <td><?= sanitize($b['filename']) ?></td>
            <td><span class="badge badge-<?= $b['type']==='MANUAL'?'primary':'info' ?>"><?= $b['type'] ?></span></td>
            <td><?= $b['size_bytes'] ? number_format($b['size_bytes']/1024, 1).' KB' : '—' ?></td>
            <td><?= sanitize($b['full_name'] ?? '—') ?></td>
            <td><?= date('d/m/Y H:i', strtotime($b['created_at'])) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <?php else: ?>
      <p class="text-muted fs-sm">Aucun backup enregistré.</p>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- LISTE AGENCES -->
<div id="tab-agences_list" class="tab-panel <?= $tab==='agences_list'?'active':''?>">
  <?php $agList = getAgences(); ?>
  <div class="card">
    <div class="card-header"><span class="card-title">Agences actives (<?= count($agList) ?>)</span></div>
    <div class="table-wrapper">
      <table>
        <thead><tr><th>Code</th><th>Nom</th><th>Ville</th><th>Région</th></tr></thead>
        <tbody>
          <?php foreach ($agList as $ag): ?>
          <tr>
            <td class="fw-semi"><?= sanitize($ag['code']) ?></td>
            <td><?= sanitize($ag['nom']) ?></td>
            <td><?= sanitize($ag['ville']) ?></td>
            <td><?= sanitize($ag['region']) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Modal Nouvel Utilisateur -->
<div class="modal-overlay" id="modalNewUser">
  <div class="modal">
    <div class="modal-header">
      <span class="modal-title">Nouvel Utilisateur</span>
      <button class="modal-close" onclick="closeModal('modalNewUser')">✕</button>
    </div>
    <form method="POST">
      <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
      <input type="hidden" name="tab_action" value="user">
      <input type="hidden" name="action_type" value="create">
      <div class="modal-body">
        <div class="form-grid">
          <div class="form-group">
            <label>Nom Complet</label>
            <input type="text" name="full_name" class="form-control" required>
          </div>
          <div class="form-group">
            <label>Identifiant</label>
            <input type="text" name="username" class="form-control" required>
          </div>
          <div class="form-group">
            <label>Mot de passe</label>
            <input type="password" name="new_password" class="form-control" required minlength="8">
          </div>
          <div class="form-group">
            <label>Email</label>
            <input type="email" name="email" class="form-control">
          </div>
          <div class="form-group">
            <label>Rôle</label>
            <select name="role" class="form-select">
              <?php foreach (['ADMIN','AGENCY','COMMERCIAL_LOCATION','COMMERCIAL_MESSAGERIE','CENTER'] as $r): ?>
              <option value="<?=$r?>"><?=$r?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label>ID Entité (agence/commercial/centre)</label>
            <input type="number" name="entity_id" class="form-control" min="1">
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-ghost" onclick="closeModal('modalNewUser')">Annuler</button>
        <button type="submit" class="btn btn-primary">Créer</button>
      </div>
    </form>
  </div>
</div>

<script>
function setTab(tab) {
  const url = new URL(window.location);
  url.searchParams.set('tab', tab);
  window.history.replaceState({}, '', url);
}
</script>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
