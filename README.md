# Gestion des Factures — SWV TRANSPORT SARLAU
## Application PHP — Guide d'installation

---

## Prérequis
- PHP 8.0+
- MySQL 5.7+ ou MariaDB 10.3+
- Serveur web : Apache, Nginx ou XAMPP/WAMP/Laragon

---

## Installation en 5 étapes

### 1. Copier les fichiers
Copiez le dossier `gestion_factures/` dans votre répertoire web :
- XAMPP : `C:/xampp/htdocs/gestion_factures/`
- WAMP  : `C:/wamp64/www/gestion_factures/`
- Linux : `/var/www/html/gestion_factures/`

### 2. Créer la base de données
Ouvrez **phpMyAdmin** (ou MySQL Workbench) et exécutez le fichier :
```
gestion_factures/database.sql
```

### 3. Configurer la connexion
Éditez le fichier `includes/config.php` :
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'gestion_factures');
define('DB_USER', 'root');        // votre utilisateur MySQL
define('DB_PASS', '');            // votre mot de passe MySQL
```

### 4. Définir le mot de passe admin
Le fichier SQL crée l'utilisateur `admin` avec le hash PHP par défaut.  
Pour définir votre propre mot de passe, exécutez ce script PHP **une seule fois** :

```php
<?php
require 'includes/config.php';
$hash = password_hash('VotreMotDePasse', PASSWORD_DEFAULT);
getDB()->prepare("UPDATE utilisateurs SET password=? WHERE username='admin'")->execute([$hash]);
echo "Mot de passe mis à jour !";
```

Ou utilisez la page **Paramètres → Changer le mot de passe** après connexion.

**Identifiants initiaux :**
- Utilisateur : `admin`
- Mot de passe : `password`

> ⚠️ Changez le mot de passe immédiatement après la première connexion !

### 5. Ouvrir l'application
```
http://localhost/gestion_factures/
```

---

## Structure des fichiers
```
gestion_factures/
├── index.php               ← Dashboard
├── login.php               ← Page de connexion
├── logout.php              ← Déconnexion
├── database.sql            ← Script SQL (exécuter une fois)
├── includes/
│   ├── config.php          ← Configuration BDD + fonctions
│   ├── auth.php            ← Authentification
│   ├── header.php          ← En-tête HTML
│   └── footer.php          ← Pied de page HTML
├── pages/
│   ├── documents.php       ← Liste factures/devis/commandes/livraisons
│   ├── document_edit.php   ← Créer/modifier un document
│   ├── document_view.php   ← Voir/imprimer un document
│   ├── clients.php         ← Gestion clients
│   ├── produits.php        ← Catalogue produits
│   └── parametres.php      ← Paramètres entreprise
└── assets/
    ├── css/style.css       ← Styles
    └── js/app.js           ← JavaScript
```

---

## Fonctionnalités
- ✅ Dashboard avec statistiques
- ✅ Factures (création, modification, impression PDF)
- ✅ Devis / Bons de commande / Bons de livraison
- ✅ Gestion clients
- ✅ Catalogue produits
- ✅ Numérotation automatique (F2026-04-0001...)
- ✅ TVA 20% calculée automatiquement
- ✅ Montant en lettres (Dirhams)
- ✅ États de paiement (Payée / Impayée / Partielle)
- ✅ Impression / Export PDF (via navigateur)
- ✅ Authentification sécurisée

---

## Informations entreprise (pré-remplies)
- **Nom** : SWV TRANSPORT SARLAU
- **Adresse** : 209 RUE MUSTAPHA EL MAANI ETG4 Nº5 CASABLANCA
- **Email** : contact@protecopaysage.com
- **RC** : 638547 | **Patente** : 34211170 | **IF** : 66047851
- **CNSS** : 5626315 | **ICE** : 3559276000067

Ces informations sont modifiables dans **Paramètres**.
