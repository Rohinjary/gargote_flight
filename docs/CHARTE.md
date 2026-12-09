# Charte graphique Gargote

Le mot-symbole **Gargote** apparaît en Georgia gras dans l’en-tête. Les titres reprennent cette police serif et les champs, tableaux et textes courants utilisent la police système. La feuille commune est [gargote.css](../public/css/gargote.css).

| Usage | Couleur |
|---|---|
| Texte principal | Brun `#29231E` |
| Fond général | Crème `#F7F4EF` |
| Panneaux | Blanc chaud `#FFFDF9` |
| Accent principal | Terre cuite `#873B25` |
| Accent foncé et liens | Brun terre cuite `#692D1D` |
| Erreurs et actions sensibles | Rouge `#A12724` |

Les boutons suivent trois niveaux. L’action principale est pleine, l’action secondaire est bordée et la navigation légère utilise un lien. Une confirmation destructive reprend le bouton principal en rouge. Les formulaires gardent les libellés visibles, les champs et les tableaux réutilisent les styles communs, et les erreurs apparaissent près de la saisie. Les filtres se replient lorsque la largeur diminue.

Le ton est direct, avec des verbes comme **Créer la commande** ou **Confirmer l’annulation**. Les alertes combinent un intitulé explicite et une couleur. Le focus clavier reste visible et l’animation du bouton respecte la préférence de mouvement réduit.

| Contraste mesuré d’après les couleurs CSS | Rapport |
|---|---:|
| Texte principal sur fond crème | 14,14:1 |
| Texte blanc sur bouton principal | 7,83:1 |
| Texte d’aide sur fond crème | 6,33:1 |
| Texte d’alerte d’erreur sur son fond | 8,71:1 |

Les rapports ont été calculés à partir de la luminance relative sRGB. Les couples mesurés dépassent le seuil WCAG AA de 4,5:1 pour le texte courant. [WCAG 2.2, contraste minimal](https://www.w3.org/TR/WCAG22/#contrast-minimum)
