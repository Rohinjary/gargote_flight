# Maquettes fonctionnelles Gargote

Ces maquettes basse fidélité représentent les blocs des écrans et l’ordre des actions. Les crochets représentent les contrôles que l’utilisateur peut actionner.

## Connexion et inscription

```text
Gargote                                           Connexion
                   Créer un compte
       Nom                 Prénom
       E-mail
       Téléphone
       Mot de passe        Confirmation
       [Créer mon compte]
```

L’écran de connexion affiche uniquement e-mail et mot de passe, avec un lien vers l’inscription. Les erreurs s’affichent sous les champs et l’inscription explique l’activation du compte.

## Clients et catalogue

```text
Clients
[Nom ou téléphone] [État] [Trier par] [Ordre] [Filtrer]
Liste des clients                     Ajouter un client
Nom | Téléphone | État                [Nom]
[Ouvrir la fiche]                      [Téléphone]
[Précédente] [Suivante]                 [Ajouter le client]
```

Le catalogue suit la même structure de consultation, avec recherche, catégorie et disponibilité. La fiche client présente ses coordonnées, son état et son historique de commandes.

## Liste et prise de commande

```text
Commandes
[Créer une commande]
[Client ou numéro] [État] [Du] [Au] [Filtrer]
Commande | Client | Jour retenu | État | Total
[Ouvrir la commande]

Commandes / Nouvelle commande
Client
[Nom du client] [Téléphone]
Produits
Ligne 1 [Produit] [Quantité]
Ligne 2 [Produit] [Quantité] [Retirer]
[Ajouter une ligne]
[Créer la commande]
```

La fiche commande affiche le client, l’état, les quantités et les prix historiques. Les actions disponibles dépendent du rôle et de l’état. L’annulation présente une confirmation avec un champ de motif.

## Dashboard, profil et administration

| Écran | Organisation |
|---|---|
| Tableau de bord | Commandes créées aujourd’hui, dates de période, ventes et panier moyen, liens vers les trois états, barres quotidiennes |
| Profil | Identité et préférence de pagination d’un côté, changement de mot de passe de l’autre |
| Utilisateurs | Filtres nom, rôle et état, tableau de comptes, fiche avec rôle et activation |
| Erreur | Titre lisible, indication de récupération et lien de retour |

## Version téléphone

```text
Gargote             [Se déconnecter]
[Catalogue] [Clients] [Commandes]
[Nouvelle commande] [Mon profil]

Fil d’Ariane
Nouvelle commande
[Nom du client              ]
[Téléphone                  ]

Ligne 1
[Produit                    ]
[Quantité                   ]
[Ajouter une ligne] [Créer la commande]
```

L’en-tête et les filtres se replient. Le formulaire et la liste s’empilent dans la page clients. Les tableaux larges défilent dans leur propre conteneur.
