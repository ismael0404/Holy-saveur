# 🍽️ Holy Saveur - Application de Restauration

Bienvenue dans le projet **Holy Saveur**, une application web complète de restauration (livraison, commandes en ligne, gestion par l'administrateur) conçue en PHP (PDO, POO), MySQL, vanilla JavaScript, et CSS moderne.

## 🚀 Fonctionnalités Principales

### 👤 Côté Client
- **Catalogue Dynamique :** Consultation du menu avec filtres de catégories et recherche en temps réel.
- **Panier et Commandes :** Gestion de panier en AJAX, calcul des frais de livraison, processus de checkout complet.
- **Favoris :** Ajout/retrait de plats favoris via AJAX pour les retrouver rapidement.
- **Espace Client :** Tableau de bord dynamique (historique des commandes, suivi d'état, gestion de profil).
- **Avis et Évaluations :** Possibilité de laisser une note (sur 5) et un commentaire après commande.
- **Notifications :** Système de notifications temps réel (promotions, état d'avancement de la commande, etc.).

### 🛡️ Côté Administration
- **Dashboard Global :** Vue d'ensemble (chiffre d'affaires, statistiques clés, plats populaires, nouveautés).
- **Gestion du Catalogue :** Modules complets (CRUD) pour les plats et les catégories avec upload d'images.
- **Suivi des Commandes :** Modification facile du statut d'une commande (en attente, préparation, livraison, annulée) générant automatiquement une notification chez le client.
- **Gestion des Utilisateurs :** Vue des clients inscrits, statistiques par client, désactivation/suppression de compte.
- **Notifications Admin :** Alertes dès qu'une nouvelle commande est passée.

## 🛠️ Stack Technique

- **Backend :** PHP (versions >= 7.4 ou 8.x)
- **Base de Données :** MySQL (Architecture PDO avec requêtes préparées pour la sécurité)
- **Frontend :** HTML5 Sémantique, CSS Orienté Variables (pas de framework externe, style unique), JavaScript Vanille.
- **Icônes & Polices :** Font Awesome 6 (via CDN), Google Fonts (Inter, Playfair Display).

## 📥 Installation (Environnement Local - XAMPP / WAMP)

1. **Cloner ou Déplacer le dossier :** Placez le dossier `holly saveur` dans votre répertoire de serveur web (ex: `C:\xampp\htdocs\holly saveur`).
2. **Base de Données :**
   - Ouvrez phpMyAdmin (ex: `http://localhost/phpmyadmin`).
   - Créez une nouvelle base de données nommée `holysaveur_db` (collation : `utf8mb4_unicode_ci`).
   - Importez le fichier `database.sql` situé à la racine du projet. Ce fichier créera toutes les tables nécessaires et insérera des données de démonstration.
3. **Configuration :** 
   Vérifiez le fichier `config/database.php` selon vos identifiants locaux. Par défaut :
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'holysaveur_db');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   define('BASE_URL', 'http://localhost/holly saveur'); // Modifiez si le nom du dossier est différent
   ```
4. **Lancement :** Accédez au projet via `http://localhost/holly saveur`.

## 🔐 Identifiants de Test (Démonstration)

- **Administrateur :**
  - **Email :** admin@holysaveur.com
  - **Mot de passe :** password

- **Client :**
  - **Email :** jean@test.com
  - **Mot de passe :** password

## 📂 Architecture du Projet
```text
holly saveur/
├── admin/                  # Panel Administration complet
│   ├── includes/           # Composants header/footer admin
│   └── ...                 # Pages CRUD (users, orders, products, etc.)
├── assets/                 # Fichiers statiques
│   ├── css/style.css       # Design global 
│   ├── js/script.js        # Logique front-end (AJAX, Animations)
│   └── uploads/            # Dossiers de téléchargement d'images (products, users, categories)
├── config/                 # Configuration (BDD, constantes)
├── includes/               # Logique métier & UI 
│   ├── auth.php            # Classe Auth (Inscription, Login, Sessions)
│   ├── functions.php       # Utilitaires (Nettoyage, Panier, Utils divers)
│   └── header.php / footer.php
├── database.sql            # Script SQL complet de déploiement
└── *.php                   # Pages publiques et client (index, menu, cart, checkout, dashboard)
```

## 🔒 Sécurité
- Mots de passe hashés via l'algorithme `PASSWORD_BCRYPT`.
- Prévention des attaques par injection SQL via l'utilisation stricte de requêtes préparées via PDO.
- Prévention XSS par le nettoyage des entrées et des affichages.
- Protection par vérification de rôle (accès Admin conditionné).

---
*Projet développé avec passion. 🧑‍🍳*
