=== Ufo Tools Bento ===
Contributors: ufoagency
Tags: gutenberg, block, tailwind
Requires at least: 6.5
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 1.2.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Les derniers contenus d'un type public (articles, pages, types personnalisés) dans une grille bento.

== Description ==

Bloc `ufo-blocks/ufo-bento` extrait du plugin Ufo Blocks (jusqu'à la version 1.8.0). Le nom du bloc et ses attributs sont inchangés : les contenus existants restent valides.

Rendu côté serveur ; grille de 1 à 8 éléments sur 1 à 3 lignes. Contenus affichés : les plus récents du type, ou une sélection manuelle de 1 à 8 contenus dans l'ordre choisi. Tous les types de contenu publics du site sont proposés, y compris les types personnalisés du thème. Filtrage par catégorie : la première taxonomie publique et hiérarchique du type (sinon la première publique), couleur des cartes choisie dans la palette `theme.json` (contraste AA avec le texte blanc). Un thème peut fournir une image par défaut avec le filtre `ufo_bento_default_image_url`.

Le bloc apparaît dans la catégorie « UFO Blocks » de l'éditeur, que Ufo Blocks soit installé ou non.

= Tailwind CSS v4 =

Le plugin ne livre aucune CSS front. Il s'appuie sur un thème Tailwind CSS v4, qui doit scanner ses sources. Dans le fichier CSS d'entrée du thème :

`@source "../../../plugins/ufo-tools-bento/src/**/*.{js,php}";`

== Installation ==

Depuis une release : télécharger `ufo-tools-bento.zip` depuis la [dernière release](https://github.com/Vince-ALIEN/ufo-tools-bento/releases/latest) et l'envoyer dans **Extensions → Ajouter → Téléverser une extension**. Installé ainsi, le plugin se met ensuite à jour depuis les releases GitHub comme n'importe quelle extension (pas sur une copie git, pour ne jamais écraser une copie de travail).

Depuis les sources :

1. Copier le dossier `ufo-tools-bento` dans `wp-content/plugins/`.
2. `npm install && npm run build` (ou installer le zip produit par `npm run plugin-zip`).
3. Activer **Ufo Tools Bento**.

== Publier une release ==

Mettre à jour `Version` dans le fichier principal, `Stable tag`, `package.json` et le changelog ci-dessous, commiter, puis pousser le tag correspondant (`git tag v1.0.1 && git push origin v1.0.1`). Le workflow `Release` construit le zip et l'attache à la release GitHub.

== Changelog ==

= 1.2.1 =
* Titre des cartes : plus de soulignement au survol.
* Image des cartes : léger zoom au survol, comme le bloc Instantanés (`ufo-tools-instant`). Pas d'animation si l'utilisateur réduit les animations.

= 1.2.0 =
* Sélection manuelle : réglage « Contenus affichés » → « Choisis un par un », recherche par titre, 1 à 8 contenus, ordre modifiable. Attributs `mode` et `selectedPosts`.
* Grille de 1 à 8 éléments (5 au maximum avant) : 6 → 3+3, 7 → 2+3+2, 8 → 3+2+3. Le rendu de 1 à 5 éléments ne change pas.

= 1.1.1 =
* Bouton « Voir plus » des cartes : même structure que le bloc ufo-button (`.btn` + `.btn__icon`, style `is-style-secondary`), pour que le thème le style comme ses autres boutons. Il reste visuel : le lien de la carte est son titre.
* Filtre `ufo_bento_button_classes` : classes du bouton selon le thème.

= 1.1.0 =
* Le bloc propose de nouveau tous les types de contenu publics du site, dont les types personnalisés du thème (par exemple `administratif`), comme dans Ufo Blocks. La 1.0.x se limitait à `page`, `post` et `realisation`.
* Catégorie : la taxonomie est détectée pour chaque type, avec un seul attribut `category`. Les anciens attributs (`pageCategory`, `postCategory`, `adminCategory`) sont toujours lus.
* Message « aucun contenu » tiré des libellés du type de contenu.

= 1.0.1 =
* Sécurité : `render.php` s'arrête s'il est appelé directement.
* Sécurité : contournement du cache des mises à jour (« Vérifier à nouveau ») réservé aux utilisateurs qui peuvent mettre à jour les plugins.
* Lien de la release accepté seulement s'il pointe vers le dépôt du plugin.
* Désinstallation : suppression du cache de la dernière release.
* WordPress 6.5 minimum (l'éditeur du bloc utilise `useSettings`).
* Fichier `LICENSE` (GPL v2).

= 1.0.0 =
* Bloc `ufo-bento` sorti d'Ufo Blocks 1.8.0 dans son propre plugin, sans changement de rendu.
* Mises à jour depuis les releases GitHub.
