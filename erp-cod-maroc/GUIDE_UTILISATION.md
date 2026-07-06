# Guide d'utilisation — ERP COD Maroc

## Connexion

Rendez-vous sur `https://erp.solutions-digital.net/login` et connectez-vous avec votre compte. Il existe 4 rôles :

| Rôle | Accès |
|---|---|
| **Administrateur** | Accès complet à tous les modules |
| **Agent confirmation** | Module Confirmation uniquement |
| **Agent livraison** | Module Livraison uniquement |
| **Comptable** | Module Comptabilité uniquement |

Tous les rôles ont accès au tableau de bord.

## Tableau de bord

Vue d'ensemble : chiffre d'affaires, commandes du jour, taux de confirmation/livraison, graphique des ventes sur 14 jours, dernières commandes, alertes (rappels en attente, stock faible).

## 1. Ajouter un produit

**Produits > Ajouter un produit** : renseignez nom, description, prix, prix promotionnel (optionnel), coût de revient (sert au calcul de marge), stock, image, statut.

## 2. Créer une landing page

**Landing pages > Créer une landing page** :
1. Sélectionnez le produit
2. Renseignez titre, sous-titre, description
3. Ajoutez des images
4. Listez les avantages (un par ligne)
5. Ajoutez des témoignages clients (format `Nom | Texte | Note`)
6. Renseignez votre numéro WhatsApp (bouton flottant sur la page)
7. Enregistrez : une URL publique est générée automatiquement (`/l/votre-slug`), partageable sur Facebook/Instagram/TikTok Ads.

La page publique affiche un formulaire de commande COD (paiement à la livraison) qui crée automatiquement une commande dans le système.

## 3. Suivre les commandes

**Commandes** : liste complète avec filtres (statut, ville, dates, recherche). Chaque commande peut être ouverte pour voir son historique complet.

Statuts possibles : Nouvelle → À confirmer → Confirmée → Expédiée → Livrée / Annulée / Refusée / Retour.

## 4. Confirmer les commandes (agent confirmation)

**Confirmation** : liste des commandes à appeler. Pour chaque commande, l'agent peut :
- Ajouter une note d'appel
- **Confirmer** (passe en statut Confirmée)
- **Rappeler** (programme un rappel à une date/heure donnée)
- **Refuser** / **Annuler**

**Statistiques agents** : taux de confirmation par agent.

## 5. Gérer la livraison (agent livraison)

**Livraison** : les commandes confirmées apparaissent dans l'onglet "À expédier". L'agent renseigne le transporteur et le numéro de suivi, puis marque la commande **Expédiée**, **Livrée** ou **Retour**.

## 6. Comptabilité

**Comptabilité** : vue d'ensemble du mois (CA, dépenses, paiements reçus, bénéfice net, marge).
- **Dépenses** : ajoutez vos dépenses (produit, publicité, livraison, salaire, autre)
- **Paiements** : enregistrez les paiements reçus, liés ou non à une commande
- **Rapport journalier / mensuel** : détail des commandes livrées et de la marge par commande
- **Export CSV** disponible depuis le menu Exports

## 7. Gérer les utilisateurs

**Utilisateurs** (administrateur uniquement) : créer un compte, choisir son rôle, activer/désactiver un compte, réinitialiser son mot de passe.

## 8. Exports

**Exports** : générez des fichiers CSV filtrés (par statut, produit, agent, période) pour les commandes, les produits ou la comptabilité — utilisables dans Excel.

## 9. Paramètres

**Paramètres** (administrateur) : nom de l'entreprise, logo, domaine, WhatsApp, email, devise (MAD), frais de livraison par défaut, informations SEO utilisées par défaut sur les landing pages.
