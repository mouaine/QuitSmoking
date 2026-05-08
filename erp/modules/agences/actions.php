<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
requireAuth();
verifyCsrf();

$pdo    = getDB();
$user   = currentUser();
$action = $_POST['action'] ?? '';
$id     = (int)($_POST['id'] ?? 0);

$stmt = $pdo->prepare("SELECT * FROM saisies_agences WHERE id=?");
$stmt->execute([$id]);
$saisie = $stmt->fetch();

if (!$saisie) {
    header('Location: index.php?error=not_found');
    exit;
}

switch ($action) {
    case 'submit':
        if ($saisie['statut'] === 'DRAFT' && hasPermission('agences','edit')) {
            $pdo->prepare("UPDATE saisies_agences SET statut='SUBMITTED', submitted_by=?, submitted_at=NOW() WHERE id=?")
                ->execute([$user['id'], $id]);
            auditLog($user['id'], $user['username'], 'SUBMIT', 'AGENCE', $id);
        }
        break;

    case 'withdraw':
        if ($saisie['statut'] === 'SUBMITTED' && ($saisie['submitted_by'] == $user['id'] || $user['role'] === 'ADMIN')) {
            $pdo->prepare("UPDATE saisies_agences SET statut='DRAFT', submitted_by=NULL, submitted_at=NULL WHERE id=?")
                ->execute([$id]);
            auditLog($user['id'], $user['username'], 'WITHDRAW', 'AGENCE', $id);
        }
        break;
}

header('Location: index.php?action_done=1');
exit;
