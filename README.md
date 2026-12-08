# Gargote

Application web de gestion de gargote : catalogue, clients, commandes, produits,
catégories et comptes utilisateurs. Le projet utilise PHP, Flight et SQLite.

## Prérequis

- PHP **8.1 ou supérieur** ;
- les extensions PHP `pdo_sqlite` et `mbstring` ;
- [Composer](https://getcomposer.org/).

Vérifier que les extensions sont activées :

```bash
php -m
```

La liste doit contenir `mbstring`, `PDO` et `pdo_sqlite`.

## Installation

Depuis le dossier du projet, installer les dépendances :

```bash
composer install
```

La base SQLite est créée automatiquement dans `storage/database.sqlite` au
premier démarrage. Le schéma et les données de démonstration sont chargés à
cette occasion.

## Lancement avec Apache

Configurer Apache avec le module `mod_rewrite` activé et définir le dossier
`public/` du projet comme racine du site (`DocumentRoot`). Autoriser les règles
`.htaccess` dans cette racine (`AllowOverride All`), puis redémarrer Apache.

Ouvrir ensuite l’adresse locale correspondant à la configuration Apache, par
exemple :

```text
http://localhost/
```

L’application utilise `public/.htaccess` pour diriger les URL vers son point
d’entrée `public/index.php`.

## Comptes de démonstration

Les données initiales comprennent trois comptes activés. Le mot de passe de
démonstration est identique pour chacun : `GargoteDemo!2026`.

| Rôle | Adresse e-mail |
|---|---|
| Employé | `user@gargote.test` |
| Gestionnaire | `manager@gargote.test` |
| Administrateur | `admin@gargote.test` |

Ces comptes et mots de passe sont réservés au développement local. Ne les
utilisez pas sur un serveur accessible au public.

## Base de données

Le fichier SQLite est créé à l’emplacement défini par `DB_PATH` dans
`app/config.php` ; par défaut, il s’agit de `storage/database.sqlite`.
Le schéma est dans `database/schema.sql` et les données initiales dans
`database/seed.sql`.

Pour repartir d’une base de démonstration neuve en environnement local,
arrêter le serveur, supprimer **uniquement** `storage/database.sqlite`, puis
relancer l’application. La base et les données de démonstration seront
recréées automatiquement.
