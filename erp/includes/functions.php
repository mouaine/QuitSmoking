<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

function formatMAD(float $val, bool $compact = false): string {
    if ($compact && abs($val) >= 1_000_000) {
        return number_format($val / 1_000_000, 2, ',', ' ') . ' M';
    }
    if ($compact && abs($val) >= 1_000) {
        return number_format($val / 1_000, 1, ',', ' ') . ' K';
    }
    return number_format($val, 2, ',', ' ') . ' MAD';
}

function formatPct(float $val): string {
    return number_format($val, 2, ',', ' ') . '%';
}

function variationClass(float $val): string {
    if ($val > 0) return 'text-success';
    if ($val < 0) return 'text-danger';
    return 'text-muted';
}

function variationIcon(float $val): string {
    if ($val > 0) return '<i class="icon-trending-up"></i>';
    if ($val < 0) return '<i class="icon-trending-down"></i>';
    return '<i class="icon-minus"></i>';
}

function statutBadge(string $statut): string {
    $map = [
        'DRAFT'     => ['draft',     'Brouillon'],
        'SUBMITTED' => ['warning',   'Soumis'],
        'VALIDATED' => ['success',   'Validé'],
        'LOCKED'    => ['locked',    'Verrouillé'],
        'REJECTED'  => ['danger',    'Rejeté'],
        'PENDING'   => ['warning',   'En attente'],
        'APPROVED'  => ['success',   'Approuvé'],
        'REFUSED'   => ['danger',    'Refusé'],
    ];
    $s = $map[$statut] ?? ['muted', $statut];
    return "<span class=\"badge badge-{$s[0]}\">{$s[1]}</span>";
}

function getAgences(): array {
    static $cache = null;
    if ($cache === null) {
        $cache = getDB()->query("SELECT * FROM agences WHERE is_active=1 ORDER BY nom")->fetchAll();
    }
    return $cache;
}

function getCommerciaux(string $type = ''): array {
    $pdo = getDB();
    if ($type) {
        $stmt = $pdo->prepare("SELECT * FROM commerciaux WHERE type=? AND is_active=1 ORDER BY nom");
        $stmt->execute([$type]);
    } else {
        $stmt = $pdo->query("SELECT * FROM commerciaux WHERE is_active=1 ORDER BY nom");
    }
    return $stmt->fetchAll();
}

function getCentres(): array {
    return getDB()->query("SELECT * FROM centres_qualite WHERE is_active=1 ORDER BY nom")->fetchAll();
}

function getDashboardKpis(int $annee, int $mois): array {
    $pdo = getDB();

    // CA courant
    $stmt = $pdo->prepare("
        SELECT
            COALESCE(SUM(total_ca), 0) AS ca_total,
            COALESCE(SUM(interurbain), 0) AS ca_interurbain,
            COALESCE(SUM(bagage), 0) AS ca_bagage,
            COALESCE(SUM(ca_messagerie), 0) AS ca_messagerie,
            COALESCE(SUM(enc_debiteur), 0) AS enc_debiteur,
            COALESCE(SUM(debiteur), 0) AS debiteur,
            COALESCE(SUM(ecart_bagage), 0) AS ecart_bagage,
            COALESCE(SUM(ecart_messagerie), 0) AS ecart_messagerie
        FROM saisies_agences
        WHERE annee=? AND mois=? AND statut IN ('VALIDATED','LOCKED')
    ");
    $stmt->execute([$annee, $mois]);
    $current = $stmt->fetch();

    // CA année précédente
    $stmt->execute([$annee - 1, $mois]);
    $prev = $stmt->fetch();

    $ca_curr = (float)($current['ca_total'] ?? 0);
    $ca_prev = (float)($prev['ca_total'] ?? 0);
    $variation = $ca_prev > 0 ? (($ca_curr - $ca_prev) / $ca_prev * 100) : 0;

    // Objectif du mois
    $obj = $pdo->prepare("SELECT COALESCE(SUM(objectif_ca),0) AS obj FROM objectifs WHERE annee=? AND mois=?");
    $obj->execute([$annee, $mois]);
    $objectif = (float)$obj->fetchColumn();
    $taux_obj = $objectif > 0 ? ($ca_curr / $objectif * 100) : 0;

    // Alertes
    $alerts = [];
    if ($variation < ALERT_CA_DROP_PCT) {
        $alerts[] = ['type' => 'danger', 'msg' => "Baisse CA de " . number_format($variation, 1) . "% vs N-1"];
    }
    $taux_enc = $ca_curr > 0 && ($current['debiteur'] ?? 0) > 0
        ? (float)$current['enc_debiteur'] / (float)$current['debiteur'] * 100
        : 100;
    if ($taux_enc < ALERT_ENC_MIN_PCT && ($current['debiteur'] ?? 0) > 0) {
        $alerts[] = ['type' => 'warning', 'msg' => "Taux encaissement débiteur faible: " . number_format($taux_enc, 1) . "%"];
    }

    return compact('current', 'prev', 'ca_curr', 'ca_prev', 'variation', 'objectif', 'taux_obj', 'alerts');
}

function getTopAgences(int $annee, int $mois, int $limit = 5): array {
    $pdo = getDB();
    $stmt = $pdo->prepare("
        SELECT a.nom, a.code, COALESCE(SUM(s.total_ca),0) AS ca_total,
               COALESCE(SUM(s.interurbain),0) AS ca_interurbain
        FROM agences a
        LEFT JOIN saisies_agences s ON s.agence_id = a.id
            AND s.annee=? AND s.mois=? AND s.statut IN ('VALIDATED','LOCKED')
        WHERE a.is_active=1
        GROUP BY a.id, a.nom, a.code
        ORDER BY ca_total DESC
        LIMIT ?
    ");
    $stmt->execute([$annee, $mois, $limit]);
    return $stmt->fetchAll();
}

function getEvolutionMensuelle(int $annee): array {
    $pdo = getDB();
    $stmt = $pdo->prepare("
        SELECT mois,
               SUM(total_ca) AS ca,
               SUM(interurbain) AS interurbain,
               SUM(bagage) AS bagage,
               SUM(ca_messagerie) AS messagerie
        FROM saisies_agences
        WHERE annee=? AND statut IN ('VALIDATED','LOCKED')
        GROUP BY mois ORDER BY mois
    ");
    $stmt->execute([$annee]);
    $rows = $stmt->fetchAll();

    // Remplir tous les mois
    $result = [];
    $byMois = array_column($rows, null, 'mois');
    for ($m = 1; $m <= 12; $m++) {
        $result[$m] = $byMois[$m] ?? ['mois' => $m, 'ca' => 0, 'interurbain' => 0, 'bagage' => 0, 'messagerie' => 0];
    }
    return $result;
}

function getRecentEvents(int $limit = 5): array {
    return getDB()->prepare("
        SELECT e.*, u.full_name AS auteur
        FROM evenements e
        JOIN users u ON u.id = e.created_by
        ORDER BY e.created_at DESC LIMIT ?
    ")->execute([$limit]) ? getDB()->prepare("
        SELECT e.*, u.full_name AS auteur
        FROM evenements e
        JOIN users u ON u.id = e.created_by
        ORDER BY e.created_at DESC LIMIT $limit
    ")->execute() ? [] : [] : [];
}

function getPendingValidations(): array {
    $pdo = getDB();
    $results = [];

    $agences = $pdo->query("
        SELECT s.id, 'AGENCE' AS module, a.nom AS entity_nom,
               s.annee, s.mois, s.decade, s.submitted_at, u.full_name AS submitter
        FROM saisies_agences s
        JOIN agences a ON a.id = s.agence_id
        LEFT JOIN users u ON u.id = s.submitted_by
        WHERE s.statut = 'SUBMITTED'
        ORDER BY s.submitted_at ASC
    ")->fetchAll();

    $commerciaux = $pdo->query("
        SELECT s.id, 'COMMERCIAL' AS module, CONCAT(c.nom, ' (', c.type, ')') AS entity_nom,
               s.annee, s.mois, s.decade, s.submitted_at, u.full_name AS submitter
        FROM saisies_commercial s
        JOIN commerciaux c ON c.id = s.commercial_id
        LEFT JOIN users u ON u.id = s.submitted_by
        WHERE s.statut = 'SUBMITTED'
        ORDER BY s.submitted_at ASC
    ")->fetchAll();

    $qualite = $pdo->query("
        SELECT s.id, 'QUALITE' AS module, cq.nom AS entity_nom,
               s.annee, s.mois, s.decade, s.submitted_at, u.full_name AS submitter
        FROM saisies_qualite s
        JOIN centres_qualite cq ON cq.id = s.centre_id
        LEFT JOIN users u ON u.id = s.submitted_by
        WHERE s.statut = 'SUBMITTED'
        ORDER BY s.submitted_at ASC
    ")->fetchAll();

    return array_merge($agences, $commerciaux, $qualite);
}

function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrf(): void {
    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(403);
        die('CSRF token invalide');
    }
}

function jsonResponse(array $data, int $code = 200): never {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function sanitize(mixed $val): string {
    return htmlspecialchars((string)$val, ENT_QUOTES, 'UTF-8');
}

function nomMois(int $m): string {
    return MOIS_FR[$m] ?? '';
}
