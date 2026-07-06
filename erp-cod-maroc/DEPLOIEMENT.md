# Guide de déploiement — ERP COD Maroc (o2switch / cPanel)

Ce guide décrit l'installation complète de l'application sur un hébergement mutualisé o2switch (cPanel), pour le domaine `https://erp.solutions-digital.net`.

## Prérequis

- Accès cPanel o2switch actif
- PHP 8.2 ou supérieur activé sur le domaine (cPanel > MultiPHP Manager)
- Accès SSH (recommandé) ou au minimum au Gestionnaire de fichiers + Terminal cPanel
- Composer disponible en SSH (o2switch le fournit via `composer` en SSH)
- Un nom de domaine ou sous-domaine pointant vers l'hébergement (`erp.solutions-digital.net`)

## 1. Créer la base de données MySQL

Dans cPanel :

1. **Bases de données MySQL** > créer une base, ex. `login_erp_cod_maroc`
2. Créer un utilisateur MySQL avec un mot de passe fort
3. Ajouter l'utilisateur à la base avec **tous les privilèges**
4. Notez : nom de la base, utilisateur, mot de passe (préfixés par votre login cPanel, ex. `login_erp_cod_maroc`)

## 2. Configurer le sous-domaine / domaine

1. cPanel > **Domaines** (ou Sous-domaines) > créer `erp.solutions-digital.net`
2. **Important** : pointez la racine du document (document root) vers le dossier `public/` de l'application, et non vers la racine du projet. Exemple :
   - Dossier de l'application : `/home/LOGIN/erp-cod-maroc`
   - Document root du domaine : `/home/LOGIN/erp-cod-maroc/public`

Si votre plan cPanel ne permet pas de personnaliser le document root pour un domaine, créez le sous-domaine normalement puis modifiez son document root depuis **Sous-domaines** ou **Domaines** dans cPanel.

## 3. Envoyer le code source

Deux options :

**Option A — Git (recommandé)** via le terminal SSH cPanel :
```bash
cd /home/LOGIN
git clone <url-du-depot> erp-cod-maroc
cd erp-cod-maroc
```

**Option B — Upload manuel** : compressez le dossier `erp-cod-maroc/` (sans `vendor/` ni `node_modules/`) en ZIP, envoyez-le via le Gestionnaire de fichiers cPanel, puis décompressez-le à l'emplacement choisi.

## 4. Installer les dépendances PHP

En SSH, dans le dossier du projet :
```bash
composer install --no-dev --optimize-autoloader
```

## 5. Configurer l'environnement

```bash
cp .env.example .env
nano .env   # ou éditez via le Gestionnaire de fichiers cPanel
```

Renseignez au minimum :
```
APP_URL=https://erp.solutions-digital.net
DB_DATABASE=login_erp_cod_maroc
DB_USERNAME=login_erp_user
DB_PASSWORD=le_mot_de_passe_mysql
```

Puis générez la clé d'application :
```bash
php artisan key:generate
```

## 6. Importer la base de données

```bash
php artisan migrate --seed
```

Cette commande crée toutes les tables (produits, commandes, landing pages, comptabilité, paramètres, utilisateurs) et exécute le seeder qui crée :
- Les paramètres par défaut de l'entreprise
- Le compte administrateur par défaut :
  - **Email** : `admin@erp.local`
  - **Mot de passe** : `Admin12345!`

> ⚠️ **Changez immédiatement ce mot de passe après la première connexion** (menu utilisateur > modifier votre profil, ou section Utilisateurs).

Données de démonstration optionnelles (produit + landing page + agents de test), utile uniquement en environnement de test :
```bash
php artisan db:seed --class=DemoDataSeeder
```

## 7. Lier le stockage public (images produits, logo, landing pages)

```bash
php artisan storage:link
```

Si la commande échoue (restrictions symlink sur certains hébergements mutualisés), créez un lien symbolique manuellement en SSH :
```bash
ln -s /home/LOGIN/erp-cod-maroc/storage/app/public /home/LOGIN/erp-cod-maroc/public/storage
```

## 8. Permissions des dossiers

```bash
chmod -R 755 storage bootstrap/cache
```

Le processus PHP-FPM doit pouvoir écrire dans `storage/` et `bootstrap/cache/`.

## 9. Activer le SSL (HTTPS)

Dans cPanel :
1. **SSL/TLS Status** (ou **Security > SSL/TLS**)
2. Sélectionnez le domaine `erp.solutions-digital.net`
3. Activez **AutoSSL** (Let's Encrypt gratuit, renouvellement automatique)
4. Attendez quelques minutes que le certificat soit émis, puis vérifiez `https://erp.solutions-digital.net`

## 10. Tâche planifiée (cron) — optionnel mais recommandé

Pour que les fonctionnalités futures basées sur le planificateur Laravel (rappels automatiques, purge de sessions, etc.) fonctionnent, ajoutez une tâche cron dans cPanel (**Cron Jobs**) :

- Fréquence : chaque minute (`* * * * *`)
- Commande :
```bash
cd /home/LOGIN/erp-cod-maroc && php artisan schedule:run >> /dev/null 2>&1
```

## 11. Vérification finale

- Ouvrez `https://erp.solutions-digital.net/login`
- Connectez-vous avec `admin@erp.local` / `Admin12345!`
- Changez le mot de passe admin
- Allez dans **Paramètres** pour renseigner le nom de l'entreprise, WhatsApp, email, frais de livraison par défaut
- Créez votre premier produit, puis une landing page, et testez la commande COD publique

## Mise à jour ultérieure du code

```bash
cd /home/LOGIN/erp-cod-maroc
git pull
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

## Dépannage rapide

| Problème | Solution |
|---|---|
| Page blanche / erreur 500 | Vérifiez `storage/logs/laravel.log`, permissions `storage/` et `bootstrap/cache/` |
| Images non affichées | Relancez `php artisan storage:link`, vérifiez que `public/storage` existe |
| Erreur de connexion MySQL | Vérifiez `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` dans `.env` |
| CSS non chargé | Vérifiez que le document root pointe bien vers `public/` |
