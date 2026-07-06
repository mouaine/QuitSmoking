# ERP COD Maroc

ERP privé pour la gestion d'une activité e-commerce COD (paiement à la livraison) au Maroc : catalogue produits, générateur de landing pages, gestion des commandes, confirmation téléphonique, livraison, comptabilité et exports.

## Stack technique

- Laravel 11 (PHP 8.2+)
- MySQL (SQLite en local pour le développement)
- Blade + CSS premium custom (thème sombre/doré, sans dépendance à un build Node en production)
- Authentification et rôles utilisateurs natifs Laravel (admin, confirmation, livraison, comptable)

## Démarrage rapide (local)

```bash
composer install
cp .env.example .env
php artisan key:generate
# En local, DB_CONNECTION=sqlite fonctionne directement (créez database/database.sqlite vide)
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

Compte admin par défaut : `admin@erp.local` / `Admin12345!` (à changer après la première connexion).

Données de démonstration optionnelles :
```bash
php artisan db:seed --class=DemoDataSeeder
```

## Déploiement en production (o2switch / cPanel)

Voir [DEPLOIEMENT.md](./DEPLOIEMENT.md) pour le guide pas à pas complet.

## Guide d'utilisation

Voir [GUIDE_UTILISATION.md](./GUIDE_UTILISATION.md) pour la prise en main de chaque module.

## Modules

- Authentification & rôles (admin, agent confirmation, agent livraison, comptable)
- Tableau de bord (CA, commandes, taux de confirmation/livraison, graphique ventes)
- Produits (CRUD, image, prix promo, stock)
- Générateur de landing pages (URL publique, formulaire de commande COD, bouton WhatsApp)
- Commandes COD (statuts, historique, notes)
- Confirmation (interface d'appel, rappels, statistiques agents)
- Livraison (transporteur, tracking, statuts)
- Comptabilité (dépenses, paiements, marge, rapports journalier/mensuel)
- Utilisateurs & permissions
- Exports CSV filtrés
- Paramètres (entreprise, WhatsApp, devise, SEO)
