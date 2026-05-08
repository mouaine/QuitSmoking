<?php
$pageTitle = 'Commercial';
require_once __DIR__ . '/../../includes/header.php';
if (!hasPermission('commercial','view')) { echo '<div class="alert alert-danger">Accès refusé.</div>'; require __DIR__.'/../../includes/footer.php'; exit; }

$pdo  = getDB();
$user = currentUser();
$tab  = $_GET['tab'] ?? 'saisie';

$fAnnee  = (int)($_GET['annee'] ?? date('Y'));
$fMois   = (int)($_GET['mois']  ?? date('n'));
$fDecade = (int)($_GET['decade'] ?? 0);
$fType   = $user['role'] === 'COMMERCIAL_MESSAGERIE' ? 'MESSAGERIE' : ($_GET['type'] ?? 'LOCATION');

// Commerciaux accessibles
$whereComm = $user['role'] === 'COMMERCIAL_LOCATION' || $user['role'] === 'COMMERCIAL_MESSAGERIE'
    ? "AND c.id = " . (int)$user['entity_id']
    : '';
$typeFilter = in_array($fType, ['LOCATION','MESSAGERIE']) ? "AND c.type='$fType'" : '';

$saisies = $pdo->query("
    SELECT s.*, c.nom AS comm_nom, c.type AS comm_type, c.zone
    FROM saisies_commercial s
    JOIN commerciaux c ON c.id = s.commercial_id
    WHERE s.annee=$fAnnee AND s.mois=$fMois
    " . ($fDecade ? "AND s.decade=$fDecade" : '') . "
    $whereComm $typeFilter
    ORDER BY c.nom, s.decade
")->fetchAll();

$clients = $pdo->query("
    SELECT cl.*, c.nom AS comm_nom, c.type AS comm_type,
           COALESCE(SUM(ca.ca_facture),0) AS total_facture,
           COALESCE(SUM(ca.ca_encaisse),0) AS total_encaisse
    FROM clients cl
    JOIN commerciaux c ON c.id = cl.commercial_id
    LEFT JOIN ca_clients ca ON ca.client_id = cl.id AND ca.annee = $fAnnee AND ca.mois = $fMois
    WHERE cl.is_active=1 $whereComm $typeFilter
    GROUP BY cl.id
    ORDER BY cl.potentiel DESC, cl.nom
")->fetchAll();
?>

<div class="page-header">
  <div class="page-header-info">
    <h1>Module Commercial</h1>
    <p>Suivi prospection, conversion, recouvrement et clients</p>
  </div>
  <div class="page-actions">
    <?php if (hasPermission('commercial','create')): ?>
    <a href="saisie.php" class="btn btn-primary">+ Nouvelle Saisie</a>
    <a href="client.php" class="btn btn-ghost">+ Client</a>
    <?php endif; ?>
  </div>
</div>

<!-- Filtres -->
<div class="card" style="margin-bottom:20px">
  <div class="card-body" style="padding:16px">
    <form method="GET" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end">
      <input type="hidden" name="tab" value="<?= $tab ?>">
      <div class="form-group">
        <label>Type</label>
        <select name="type" class="form-select" style="width:150px" <?= in_array($user['role'],['COMMERCIAL_LOCATION','COMMERCIAL_MESSAGERIE'])?'disabled':'' ?>>
          <option value="LOCATION" <?= $fType==='LOCATION'?'selected':''?>>Location</option>
          <option value="MESSAGERIE" <?= $fType==='MESSAGERIE'?'selected':''?>>Messagerie</option>
        </select>
      </div>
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
      <div class="form-group">
        <label>Décade</label>
        <select name="decade" class="form-select" style="width:110px">
          <option value="0">Toutes</option>
          <option value="1" <?=$fDecade===1?'selected':''?>>D1</option>
          <option value="2" <?=$fDecade===2?'selected':''?>>D2</option>
          <option value="3" <?=$fDecade===3?'selected':''?>>D3</option>
        </select>
      </div>
      <button type="submit" class="btn btn-primary btn-sm">Filtrer</button>
    </form>
  </div>
</div>

<!-- Tabs -->
<div class="tabs" data-tabs-parent="1">
  <button class="tab-btn <?= $tab==='saisie'?'active':'' ?>" data-tab="tab-saisie" onclick="switchTab('saisie')">Saisies Commerciales</button>
  <button class="tab-btn <?= $tab==='clients'?'active':'' ?>" data-tab="tab-clients" onclick="switchTab('clients')">Clients (<?= count($clients) ?>)</button>
</div>

<div id="tab-saisie" class="tab-panel <?= $tab==='saisie'?'active':'' ?>">
  <div class="card">
    <div class="card-header">
      <span class="card-title">Saisies Commerciales · <?= nomMois($fMois) ?> <?= $fAnnee ?></span>
      <span class="text-muted fs-sm"><?= count($saisies) ?> enregistrement(s)</span>
    </div>
    <div class="table-wrapper">
      <table>
        <thead>
          <tr>
            <th>Commercial</th>
            <th>Type</th>
            <th>D</th>
            <th class="text-right">Nouveaux (G/S/B)</th>
            <th class="text-right">Devis</th>
            <th class="text-right">Contrats</th>
            <th class="text-right">Taux Conv.</th>
            <th class="text-right">Recouvrement</th>
            <th>Statut</th>
            <th class="no-print">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($saisies)): ?>
          <tr><td colspan="10" class="text-center text-muted" style="padding:32px">Aucune saisie</td></tr>
          <?php else: foreach ($saisies as $s):
            $totalNouveaux = $s['nouveaux_gold'] + $s['nouveaux_silver'] + $s['nouveaux_bronze'];
            $tauxConv = $s['nbr_devis'] > 0 ? round($s['nbr_contrats'] / $s['nbr_devis'] * 100, 1) : 0;
            $totalEchu = $s['recouvrement_interurbain_echu'] + $s['recouvrement_touristique_echu'] + $s['recouvrement_messagerie_echu'];
            $totalEnc  = $s['recouvrement_interurbain_encaisse'] + $s['recouvrement_touristique_encaisse'] + $s['recouvrement_messagerie_encaisse'];
            $tauxRec   = $totalEchu > 0 ? round($totalEnc / $totalEchu * 100, 1) : 0;
          ?>
          <tr>
            <td class="fw-semi"><?= sanitize($s['comm_nom']) ?></td>
            <td><span class="badge badge-<?= $s['comm_type']==='LOCATION'?'primary':'info' ?>"><?= $s['comm_type'] ?></span></td>
            <td>D<?= $s['decade'] ?></td>
            <td class="num">
              <span class="badge" style="background:#ffd700;color:#7c4a00"><?= $s['nouveaux_gold'] ?></span>
              <span class="badge badge-draft"><?= $s['nouveaux_silver'] ?></span>
              <span class="badge" style="background:#cd7f32;color:white"><?= $s['nouveaux_bronze'] ?></span>
            </td>
            <td class="num"><?= $s['nbr_devis'] ?></td>
            <td class="num"><?= $s['nbr_contrats'] ?></td>
            <td class="num <?= $tauxConv >= 50 ? 'text-success' : 'text-danger' ?>"><?= $tauxConv ?>%</td>
            <td class="num">
              <span title="Encaissé / Échu"><?= formatMAD($totalEnc, true) ?> / <?= formatMAD($totalEchu, true) ?></span>
              <div class="progress" style="margin-top:4px;width:80px">
                <div class="progress-bar <?= $tauxRec>=80?'bg-success':($tauxRec>=50?'bg-warning':'bg-danger') ?>" style="width:<?= min(100,$tauxRec) ?>%"></div>
              </div>
            </td>
            <td><?= statutBadge($s['statut']) ?></td>
            <td class="no-print">
              <a href="saisie.php?id=<?= $s['id'] ?>" class="btn btn-ghost btn-sm">✏</a>
            </td>
          </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div id="tab-clients" class="tab-panel <?= $tab==='clients'?'active':'' ?>">
  <div class="card">
    <div class="card-header">
      <span class="card-title">Portefeuille Clients</span>
      <?php if (hasPermission('commercial','create')): ?>
      <a href="client.php" class="btn btn-primary btn-sm">+ Nouveau Client</a>
      <?php endif; ?>
    </div>
    <div class="table-wrapper">
      <table>
        <thead>
          <tr>
            <th>Client</th>
            <th>Type</th>
            <th>Potentiel</th>
            <th>Statut</th>
            <th>Commercial</th>
            <th class="text-right">CA Facturé</th>
            <th class="text-right">CA Encaissé</th>
            <th class="text-right">Taux Enc.</th>
            <th class="no-print">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($clients)): ?>
          <tr><td colspan="9" class="text-center text-muted" style="padding:32px">Aucun client</td></tr>
          <?php else: foreach ($clients as $cl):
            $tauxEnc = $cl['total_facture'] > 0 ? round($cl['total_encaisse'] / $cl['total_facture'] * 100, 1) : 0;
            $potColors = ['FAIBLE'=>'info','MOYEN'=>'warning','FORT'=>'success','STRATEGIQUE'=>'danger'];
          ?>
          <tr>
            <td class="fw-semi"><?= sanitize($cl['nom']) ?></td>
            <td><?= $cl['type'] ?></td>
            <td><span class="badge badge-<?= $potColors[$cl['potentiel']] ?? 'draft' ?>"><?= $cl['potentiel'] ?></span></td>
            <td><?= $cl['statut'] === 'NOUVEAU' ? '<span class="badge badge-success">NOUVEAU</span>' : '<span class="badge badge-draft">ANCIEN</span>' ?></td>
            <td class="text-muted fs-sm"><?= sanitize($cl['comm_nom']) ?></td>
            <td class="num"><?= formatMAD($cl['total_facture'], true) ?></td>
            <td class="num"><?= formatMAD($cl['total_encaisse'], true) ?></td>
            <td class="num <?= $tauxEnc >= 80 ? 'text-success' : ($tauxEnc >= 50 ? 'text-warning' : 'text-danger') ?>"><?= $tauxEnc ?>%</td>
            <td class="no-print">
              <a href="client.php?id=<?= $cl['id'] ?>" class="btn btn-ghost btn-sm">✏</a>
            </td>
          </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script>
function switchTab(tab) {
  const url = new URL(window.location);
  url.searchParams.set('tab', tab);
  window.history.replaceState({}, '', url);
}
</script>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
