---
id: TRM-22
title: Curl joli : mode ?simple pour lecteurs d'écran (texte linéaire, sans cadres ni dessins)
status: in_progress
priority: P2
track: TRM
assignee: agent
deps: [TRM-17, TRM-18, TRM-19, TRM-20, TRM-21]
files: [app/Terminal/Canvas.php, app/Terminal/Ui, app/Terminal/Screens/HelpScreen.php, tests/Feature/Terminal/SimpleModeTest.php]
owner: gabriel-claude-curl-5
claimed_at: 2026-12-04 06:55
done_at:
---

## Contexte
Refonte « curl joli » (bonus accessibilité, SPEC § 2 « Ouvert à toutes et tous »). Un lecteur d'écran lit chaque `─`, `█` et `▀` des cadres et du pixel art : c'est du bruit. Un mode texte linéaire rend le musée curl utilisable par tout le monde. À ne prendre qu'une fois les écrans de la vague 2 livrés. Compte ≈ 40 min.

## À faire
- `?simple` (combinable avec `?nocolor`) : `Canvas` expose le mode ; les composants `App\Terminal\Ui\*` rendent alors une version linéaire (titres soulignés de `=`, listes à tirets, aucun cadre, aucun dessin, aucun demi-bloc, Kairo réduit à « Kairo dit : … »).
- Documente l'option dans /aide.
- `SimpleModeTest` : accueil, salle, plan, vote et 404 en `?simple` ne contiennent aucun glyphe de cadre ni de bloc, et gardent tout le texte.

### Règles du terminal (toute la refonte ; détaillées dans design.md § 12 dès que TRM-10 est livrée)
- SPEC § 9.4 inchangée : ≤ 80 colonnes, `text/plain; charset=utf-8`, **aucun `<`**, réponse < 10 s, `?nocolor` = aucune séquence ESC.
- Le jury lit d'abord une **copie enregistrée où seules les couleurs sont rendues** : uniquement des séquences SGR (`ESC[…m`). Jamais d'effacement d'écran, de déplacement du curseur ni d'OSC.
- **Couleurs = jetons de `App\Terminal\Theme`** (tirés de `resources/css/eras.css`, aucune couleur inventée) : `$canvas->style($texte, 'bold fg:era1-on bg:era1')`. Jetons : `ink`, `cream`, `love` (♥), `alert` (prise de contrôle) et, pour chaque époque n = 1…4, `eraN`, `eraN-on`, `eraN-accent`, `eraN-accent2`, `eraN-plaque`, `eraN-pod-top`, `eraN-pod-body`. Tant que TRM-10 n'est pas livrée, un jeton inconnu est ignoré sans erreur (comportement actuel de `Canvas::style`) : code avec les jetons dès maintenant.
- **Ne jamais supposer la couleur du fond** (terminal clair ou sombre) : le texte courant garde la couleur par défaut ; la couleur va sur des bandeaux (fond ET texte explicites) et sur des accents courts.
- **Glyphes : ASCII, lettres françaises et WGL4 uniquement** (─│┌┐└┘├┤┬┴┼ ═║╔╗╚╝╠╣╦╩╬ ▀▄█▌▐░▒▓ ■□▪▫▬ ▲►▼◄ ●○◦◘◙◊ ♥♣♦♠ ☺☻☼♪ ←↑→↓ ≡ ⌂ · • … « »). Ni coins arrondis ╭╮, ni ╱╲╳, ni ▸◆★✦☰, **ni emoji** : ils manquent dans les polices courantes (vérifié : ☰ s'affiche en carré vide avec Noto Sans Mono, et Courier New n'a même pas ╭ ▸ ◆).
- Ce qui se répète s'efface (`dim`), ce qui change ressort (le chemin, l'année).
- Le terminal défile jusqu'à la fin : **le bas de l'écran est vu en premier** et doit suffire seul (où je suis, quoi taper ensuite).
- Test anti-slop (design.md § 10.1, version terminal) : « cet écran pourrait-il être la sortie de n'importe quel outil en ligne de commande ? » Si oui, ce n'est pas fini.

## Fini quand
- [ ] `curl -sL "localhost:8000/annee/2012?simple&nocolor"` se lit d'une traite ; sortie collée dans la note de `done`.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-04 05:50 — créée par gabriel-claude-design
- 2026-12-04 06:55 — prise par gabriel-claude-curl-5
