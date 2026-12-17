# Gargote

Application interne pour gérer les clients, le catalogue, les commandes et les comptes du personnel. Le tableau de bord du gestionnaire suit les commandes servies et leur montant en ariary.

## Installation locale

Prérequis de la démonstration

- PHP CLI 8.1 ou version compatible, avec `pdo_sqlite` et `mbstring`.
- Composer 2.
- Un dossier `storage/` et un répertoire de sessions accessibles en écriture par PHP.

Depuis la racine du dépôt :

```bash
php --ri pdo_sqlite
php --ri mbstring
composer install
php -S localhost:8080 -t public
```

Ouvrir [localhost:8080](http://localhost:8080/). Si ton système utilise plusieurs versions de PHP, lance le serveur avec celle qui dispose des extensions, par exemple `php8.1 -S localhost:8080 -t public`.

Au premier accès, le bootstrap crée `storage/database.sqlite` à partir de [schema.sql](database/schema.sql) et [seed.sql](database/seed.sql). Une base existante reçoit les migrations additives prévues par le bootstrap, notamment la table d’historique des statuts et les préférences utilisateur. Chaque utilisateur reçoit automatiquement une préférence en français avec les notifications activées. La page `/preferences` permet de choisir le français ou le malagasy et de gérer les notifications facultatives. La langue est enregistrée par compte et rechargée à chaque connexion, y compris depuis un autre navigateur. Les catalogues centralisés se trouvent dans `app/translations/` et la fonction `t()` est disponible dans les vues et contrôleurs. Les e-mails de vérification et de récupération restent actifs pour la sécurité du compte. Des triggers SQLite enregistrent aussi automatiquement la création de chaque commande et chaque changement de statut. Pour rejouer la démo sur une base neuve, arrête le serveur, renomme la base existante pour la sauvegarder et relance le serveur.

Les préférences sont liées à l’identifiant du compte, pas au navigateur. Pour contrôler leur isolation, connecte deux comptes dans des profils de navigateur distincts, choisis une langue différente pour chacun, puis reconnecte chaque compte : chacun doit retrouver son choix. L’enregistrement de la langue et des notifications facultatives se fait dans une seule mise à jour de la ligne utilisateur. Le dépôt ne contient actuellement aucun envoi de notification facultative ; les e-mails de vérification et de réinitialisation sont des messages de sécurité et ne sont pas désactivés par cette option. Les routes vérifient la connexion et le rôle requis dans leurs contrôleurs à chaque requête.

Un indicateur réseau est affiché sur toutes les pages. Il initialise son état avec `navigator.onLine`, puis écoute les événements `online` et `offline`. Comme cette API reflète l’état réseau connu du navigateur, elle ne garantit pas à elle seule que le serveur de l’application est joignable.

## Comptes de démonstration

Ces comptes fictifs sont réservés à la démo locale. Leur mot de passe commun est `GargoteDemo!2026`.

| Rôle | E-mail | Écrans principaux |
|---|---|---|
| Employé | `user@gargote.test` | Clients, catalogue, création et suivi de ses commandes |
| Gestionnaire | `manager@gargote.test` | Commandes de l’équipe, catégories, produits, tableau de bord |
| Administrateur | `admin@gargote.test` | Utilisateurs, rôles, activation des comptes |

## Parcours de démonstration

1. Depuis `/inscription`, crée un compte fictif. Il reste inactif jusqu’à son activation par l’administrateur dans `/admin/utilisateurs`.
2. Connecte-toi en employé. Crée un client depuis `/clients`, puis une commande avec deux produits dans `/commandes/nouvelle`. Vérifie les lignes et le montant sur la fiche.
3. Ouvre `/dashboard` avec le compte employé pour constater le refus d’accès, puis connecte-toi en gestionnaire.
4. Marque la commande comme servie. Dans `/dashboard`, choisis la période **Aujourd’hui**, ouvre **Servies** et compare le compteur et la somme des commandes avec la liste.
5. Avec le gestionnaire, archive le client ayant un historique. Retrouve sa fiche via le filtre **Archivés** et vérifie que ses commandes sont toujours liées.

Sur une base de démo neuve, une période couvrant tout le seed affiche 2 commandes servies, 1 en cours, 1 annulée, 21 000 Ar de ventes et 10 500 Ar de panier moyen.

## Organisation

- `public/` contient le point d’entrée et les ressources CSS et JavaScript.
- `app/routes.php` associe les URL aux actions Flight.
- `app/Controllers/` contient les actions HTTP et leurs validations.
- `app/Models/` contient les requêtes SQL et les opérations sur SQLite.
- `app/Views/` contient les pages PHP et leur mise en page.
- `app/core/` conserve les utilitaires de sécurité partagés (session, CSRF, authentification et erreurs).
- `app/config.php` définit l’emplacement de la base; `app/bootstrap.php` initialise SQLite et Flight.
- `database/` contient les scripts d’initialisation de la base locale.

[Maquettes des écrans](docs/MAQUETTES.md) · [Charte graphique](docs/CHARTE.md) · [Note de recherche](docs/NOTE_RECHERCHE.md)
