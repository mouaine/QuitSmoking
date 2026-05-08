<?php
define('APP_NAME', 'ERP DR SUD');
define('APP_VERSION', 'V11');
define('APP_COMPANY', 'SUPRATOURS');
define('APP_BASE_URL', '/erp');
define('SESSION_LIFETIME', 28800); // 8 heures
define('BACKUP_DIR', __DIR__ . '/../backups/');
define('EXPORT_DIR', __DIR__ . '/../exports/');

// Années disponibles
define('YEARS', [2024, 2025, 2026]);

// Mois en français
define('MOIS_FR', [
    1 => 'Janvier', 2 => 'Février', 3 => 'Mars',
    4 => 'Avril', 5 => 'Mai', 6 => 'Juin',
    7 => 'Juillet', 8 => 'Août', 9 => 'Septembre',
    10 => 'Octobre', 11 => 'Novembre', 12 => 'Décembre'
]);

// Seuils d'alerte
define('ALERT_CA_DROP_PCT', -10);   // Alerte si CA chute > 10%
define('ALERT_ENC_MIN_PCT', 70);    // Alerte si taux encaissement < 70%
define('ALERT_ECART_MAX_PCT', 15);  // Alerte si écart versement > 15%
