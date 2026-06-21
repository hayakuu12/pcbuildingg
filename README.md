# PC Building — Documentation du projet

Application e-commerce de vente et configuration de composants PC, développée en PHP / MySQL avec WampServer.

---

## Prérequis

| Outil | Version minimale |  
|---|---|
| WampServer | 3.x |
| PHP | 8.1 |.
| MySQL | 5.7 / MariaDB 10.4 |
| Composer | 2.x |

---

## 1. Installation

### 1.1 Cloner / copier le projet

Placer le dossier du projet dans le répertoire web de WampServer :

```
C:\wamp64\www\pcbuilding\
```

### 1.2 Installer les dépendances Composer

Ouvrir un terminal dans le dossier du projet et exécuter :

```bash
composer install
```

Cela installe :
- **dompdf/dompdf** — génération de factures PDF
- **phpmailer/phpmailer** — envoi d'emails via SMTP

---

## 2. Base de données

### 2.1 Créer la base de données

1. Démarrer WampServer
2. Ouvrir **phpMyAdmin** : `http://localhost/phpmyadmin`
3. Importer le fichier principal :
   - Aller dans **Importer**
   - Sélectionner `database/pcbuilding.sql`
   - Cliquer sur **Exécuter**
4. Importer les migrations de fonctionnalités dans cet ordre :
   - `database/features_migration.sql` — wishlist, avis, builds sauvegardés, coupons, offres, roue, points fidélité
   - `database/membership_migration.sql` — système d'abonnement, photo de profil, téléphone

### 2.2 Tables créées

| Table | Description |
|---|---|
| `categories` | Catégories de composants (GPU, CPU, RAM…) |
| `produits` | Catalogue produits avec prix, stock, image |
| `utilisateurs` | Comptes utilisateurs (clients + admins) |
| `commandes` | Commandes passées |
| `details_commandes` | Lignes de chaque commande |
| `password_resets` | Codes de réinitialisation de mot de passe |
| `saved_builds` | Builds PC sauvegardés avec scores de performance |
| `wishlist` | Liste de souhaits par utilisateur |
| `product_reviews` | Avis et notes produits |
| `recently_viewed` | Historique de navigation (connecté ou session) |
| `coupons` | Codes de réduction (%, montant fixe, livraison offerte) |
| `offers` | Offres flash, soldes week-end, deals limités |
| `spin_rewards` | Récompenses disponibles sur la roue |
| `user_spins` | Historique des tours de roue (1/jour) |
| `loyalty_points` | Solde de points fidélité par utilisateur |
| `loyalty_transactions` | Historique des gains/dépenses de points |
| `daily_rewards` | Suivi des récompenses journalières réclamées |
| `memberships` | Plans d'abonnement disponibles |
| `user_memberships` | Abonnement actif de chaque utilisateur |
| `marketing_banners` | Bannières promotionnelles gérées par l'admin |

### 2.3 Connexion à la base de données

Le fichier `config/database.php` utilise :

```
Hôte        : localhost
Base        : pcbuilding
Utilisateur : root
Mot de passe: (vide)
```

Modifier ces valeurs si votre configuration MySQL est différente.

---

## 3. Configuration

### 3.1 Google OAuth (connexion avec Google)

1. Aller sur [console.cloud.google.com](https://console.cloud.google.com)
2. Créer un projet → **APIs & Services** → **Identifiants**
3. Créer un **ID client OAuth 2.0** (Application Web)
4. Ajouter l'URI de redirection autorisée :
   ```
   http://localhost/pcbuilding/views/auth/google_callback.php
   ```
5. Copier le **Client ID** et le **Client Secret**
6. Créer le fichier `config/oauth.php` :

```php
<?php
define('GOOGLE_CLIENT_ID',     'VOTRE_CLIENT_ID');
define('GOOGLE_CLIENT_SECRET', 'VOTRE_CLIENT_SECRET');
define('GOOGLE_REDIRECT_URI',  'http://localhost/pcbuilding/views/auth/google_callback.php');
```

> `config/oauth.php` est exclu du dépôt git (`.gitignore`).

---

### 3.2 Email — Réinitialisation de mot de passe (PHPMailer + Gmail)

La fonctionnalité "Mot de passe oublié" envoie un code à 6 chiffres par email.

1. Activer la **validation en deux étapes** sur le compte Gmail émetteur
2. Générer un **Mot de passe d'application** : Compte Google → Sécurité → Mots de passe des applications
3. Créer le fichier `config/mail.php` :

```php
<?php
define('MAIL_HOST',     'smtp.gmail.com');
define('MAIL_PORT',     587);
define('MAIL_USERNAME', 'votre.email@gmail.com');
define('MAIL_PASSWORD', 'mot_de_passe_application'); // 16 caractères sans espaces
define('MAIL_FROM',     'votre.email@gmail.com');
define('MAIL_FROM_NAME','PC Building');
```

> `config/mail.php` est exclu du dépôt git (`.gitignore`).

---

### 3.3 Suppression d'arrière-plan — remove.bg

Les images uploadées en administration sont automatiquement traitées par l'API remove.bg.

1. Créer un compte sur [remove.bg](https://www.remove.bg)
2. Récupérer la clé API dans le tableau de bord
3. Créer le fichier `config/removebg.php` :

```php
<?php
define('REMOVEBG_API_KEY', 'VOTRE_CLE_API');

function removeBg(string $tmpPath, string $destDir): string|false
{
    $ch = curl_init('https://api.remove.bg/v1.0/removebg');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_HTTPHEADER     => ['X-Api-Key: ' . REMOVEBG_API_KEY],
        CURLOPT_POSTFIELDS     => [
            'image_file' => new CURLFile($tmpPath),
            'size'       => 'auto',
            'format'     => 'png',
        ],
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_TIMEOUT        => 30,
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($httpCode !== 200 || empty($response)) return false;
    $filename = time() . '_removebg.png';
    file_put_contents(rtrim($destDir, '/') . '/' . $filename, $response);
    return $filename;
}
```

> `config/removebg.php` est exclu du dépôt git (`.gitignore`).  
> Le plan gratuit offre **50 crédits/mois** (1 crédit = 1 image).

---

## 4. Lancement

1. Démarrer **WampServer** (icône verte dans la barre des tâches)
2. Ouvrir le navigateur et aller sur :
   ```
   http://localhost/pcbuilding/
   ```

### Compte administrateur par défaut

Créer manuellement un compte via `http://localhost/pcbuilding/views/register.php`, puis changer son rôle en base de données :

```sql
UPDATE utilisateurs SET role = 'admin' WHERE email = 'votre@email.com';
```

---

## 5. Structure du projet

```
pcbuilding/
├── api/
│   ├── apply_coupon.php      # Application d'un code promo au panier
│   ├── loyalty.php           # Gestion des points fidélité (réclamation journalière)
│   ├── notifications.php     # Notifications in-app
│   ├── recently_viewed.php   # Historique de navigation
│   ├── reviews.php           # Avis et notes produits
│   ├── save_build.php        # Sauvegarde de builds PC Builder
│   ├── spin_wheel.php        # Roue de la chance (1 tour/jour)
│   └── wishlist.php          # Ajout / suppression liste de souhaits
├── config/
│   ├── database.php          # Connexion PDO MySQL
│   ├── seasonal.php          # Configuration des offres saisonnières
│   ├── oauth.php             # Clés Google OAuth  (non versionné)
│   ├── mail.php              # Config SMTP Gmail  (non versionné)
│   └── removebg.php          # API remove.bg      (non versionné)
├── database/
│   ├── pcbuilding.sql             # Dump complet de la base
│   ├── features_migration.sql     # Migration : nouvelles fonctionnalités
│   ├── membership_migration.sql   # Migration : abonnements & profil
│   └── migration_recu_virement.sql
├── public/
│   ├── css/style.css         # Feuille de style unique (thème sombre)
│   ├── js/
│   └── images/
│       └── produits/         # Images des produits
├── views/
│   ├── layout/
│   │   ├── header.php
│   │   └── footer.php
│   ├── admin/
│   │   ├── dashboard.php
│   │   ├── products.php / add_product.php / edit_product.php / delete_product.php
│   │   ├── orders.php / order_details.php
│   │   ├── users.php / change_role.php / toogle_user.php / deete_user.php
│   │   ├── coupons.php       # Gestion des codes promo
│   │   ├── offers.php        # Gestion des offres flash
│   │   ├── marketing.php     # Bannières promotionnelles
│   │   ├── memberships.php   # Plans d'abonnement
│   │   ├── rewards.php       # Récompenses de la roue
│   │   └── generate_invoice.php
│   ├── auth/
│   │   ├── google_callback.php
│   │   └── facebook_callback.php
│   ├── login.php / register.php / logout.php
│   ├── forgot_password.php / reset_password.php
│   ├── home.php
│   ├── products.php / product_details.php
│   ├── compare.php           # Comparateur de produits
│   ├── wishlist.php          # Liste de souhaits
│   ├── cart.php / checkout.php / confirmation.php
│   ├── pc_builder.php        # Configurateur de build
│   ├── builder_cart.php / add_build_to_card.php / add_saved_build_to_cart.php
│   ├── saved_builds.php      # Builds sauvegardés
│   ├── membership.php        # Abonnements & plans
│   └── profile.php
├── vendor/                   # Dépendances Composer (non versionné)
├── node_modules/             # Dépendances Node (non versionné)
├── composer.json
└── index.php
```

---

## 6. Fonctionnalités principales

### Catalogue & Navigation
- **Catalogue produits** — navigation par catégorie (GPU, CPU, RAM, Carte mère, SSD, Alimentation, Boîtier, NVMe)
- **Comparateur de produits** — comparer plusieurs composants côte à côte
- **Avis produits** — notation et commentaires (1 avis par utilisateur par produit)
- **Historique de navigation** — produits récemment consultés (connecté ou en session)

### PC Builder
- **Configurateur de build** — sélection de composants avec vérification de compatibilité des sockets
- **Scores de performance** — gaming, streaming, productivité et FPS estimés à 1080p
- **Builds sauvegardés** — sauvegarde, gestion et ajout rapide au panier des builds favoris

### Panier & Commandes
- **Panier** — gestion en session, checkout, confirmation de commande
- **Codes promo** — réduction en pourcentage, montant fixe ou livraison gratuite
- **Offres flash** — promotions limitées dans le temps visibles sur le catalogue

### Authentification & Compte
- **Inscription / Connexion** — formulaire classique avec hachage sécurisé
- **Google OAuth** — connexion rapide via compte Google
- **Facebook OAuth** — connexion via compte Facebook
- **Mot de passe oublié** — code à 6 chiffres envoyé par email, valide 15 minutes
- **Profil utilisateur** — photo de profil, numéro de téléphone

### Fidélité & Récompenses
- **Points fidélité** — points gagnés à l'achat et récompenses journalières (+15 pts/jour)
- **Roue de la chance** — 1 tour par jour pour gagner livraison gratuite, réductions ou coupons
- **Liste de souhaits** — sauvegarde des produits favoris pour un achat ultérieur

### Abonnements (Membership)
- **Plans d'abonnement** — niveaux avec avantages progressifs (réductions, livraison offerte, builds illimités, support prioritaire, accès anticipé)
- **Badge membre** — affiché sur le profil selon le plan souscrit

### Espace Admin
- **Tableau de bord** — vue d'ensemble des ventes et statistiques
- **Gestion produits** — ajout, modification, suppression avec suppression de fond automatique (remove.bg)
- **Gestion commandes** — suivi et génération de factures PDF
- **Gestion utilisateurs** — changement de rôle, activation / désactivation
- **Codes promo** — création et suivi d'utilisation des coupons
- **Offres flash** — planification des ventes promotionnelles
- **Marketing** — gestion des bannières promotionnelles
- **Plans d'abonnement** — configuration des niveaux de membership
- **Récompenses** — configuration des lots de la roue de la chance
- **Notifications** — envoi de notifications in-app aux utilisateurs
