<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
requireAuth();
if (!hasPermission('rapports','export')) { http_response_code(403); die('Accès refusé'); }

$pdo    = getDB();
$annee  = (int)($_GET['annee'] ?? date('Y'));
$mois   = (int)($_GET['mois']  ?? date('n'));
$decade = (int)($_GET['decade'] ?? 0);
$format = $_GET['format'] ?? 'csv';

$decFilter = $decade > 0 ? "AND s.decade=$decade" : '';
$data = $pdo->query("
    SELECT a.code, a.nom AS agence,
           SUM(s.siv_espece) AS siv_espece,
           SUM(s.interurbain) AS interurbain,
           SUM(s.bagage) AS bagage,
           SUM(s.ca_messagerie) AS messagerie,
           SUM(s.total_ca) AS total_ca,
           SUM(s.debiteur) AS debiteur,
           SUM(s.enc_debiteur) AS enc_debiteur,
           SUM(s.ecart_bagage) AS ecart_bagage,
           SUM(s.ecart_messagerie) AS ecart_messagerie,
           SUM(s.montant_verse_bagage) AS montant_verse_bagage,
           SUM(s.montant_verse_messagerie) AS montant_verse_messagerie
    FROM agences a
    LEFT JOIN saisies_agences s ON s.agence_id=a.id
        AND s.annee=$annee AND s.mois=$mois $decFilter
    WHERE a.is_active=1
    GROUP BY a.id, a.code, a.nom
    ORDER BY total_ca DESC
")->fetchAll();

if ($format === 'csv') {
    $filename = "rapport_DR_SUD_{$annee}_M{$mois}" . ($decade?"_D{$decade}":'') . '.csv';
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    echo "\xEF\xBB\xBF"; // BOM UTF-8

    $out = fopen('php://output', 'w');
    fputcsv($out, [
        'Code Agence', 'Agence', 'SIV Espèce', 'Interurbain',
        'Bagage', 'Messagerie', 'CA Total', 'Débiteur',
        'Enc. Débiteur', 'Écart Bagage', 'Écart Messagerie',
        'Montant Versé Bagage', 'Montant Versé Messagerie'
    ], ';');

    foreach ($data as $r) {
        fputcsv($out, [
            $r['code'], $r['agence'],
            number_format($r['siv_espece']??0,2,',',''),
            number_format($r['interurbain']??0,2,',',''),
            number_format($r['bagage']??0,2,',',''),
            number_format($r['messagerie']??0,2,',',''),
            number_format($r['total_ca']??0,2,',',''),
            number_format($r['debiteur']??0,2,',',''),
            number_format($r['enc_debiteur']??0,2,',',''),
            number_format($r['ecart_bagage']??0,2,',',''),
            number_format($r['ecart_messagerie']??0,2,',',''),
            number_format($r['montant_verse_bagage']??0,2,',',''),
            number_format($r['montant_verse_messagerie']??0,2,',',''),
        ], ';');
    }
    fclose($out);
}
exit;
