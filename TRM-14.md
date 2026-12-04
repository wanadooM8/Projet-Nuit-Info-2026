---
id: TRM-14
title: Curl joli 5/5 : les 4 podiums d'époque en caractères
status: in_progress
priority: P0
track: TRM
assignee: agent
deps: []
files: [app/Terminal/Ui/Podium.php, tests/Feature/Terminal/UiPodiumTest.php]
owner: gabriel-claude-curl-4
claimed_at: 2026-12-04 06:33
done_at:
---

## Contexte
Refonte « curl joli » (vague 1). Dans la salle curl, le dessin de l'objet flotte dans un grand cadre vide de 76 colonnes. Sur le site, chaque objet est posé sur **le podium de son époque** (design.md § 3.3 et § 5) : c'est l'identité du musée. Les dessins `ascii` des fiches font tous ≤ 29 colonnes × 8 lignes : on peut les poser sur un podium de ≤ 34 colonnes, à gauche de la plaque. Compte ≈ 45 min, livraison visée 06:40.

## À faire
`App\Terminal\Ui\Podium::render(Canvas, int $era, list<string> $art, int $width = 34): list<string>` (classe `final`) : le dessin centré au-dessus du podium de l'époque, ≤ 6 lignes de podium, en demi-blocs et couleurs des jetons `eraN-pod-top` / `eraN-pod-body` / `eraN-accent` :
- époque 1 : table ronde en bois, pied tonneau ;
- époque 2 : socle hexagonal sombre, liseré néon cyan, base néon rose ;
- époque 3 : gros pot en terre cuite entouré de petites plantes (♣) ;
- époque 4 : coupe blanche **flottante** cerclée d'or, un peu de lierre, ombre `░` au sol séparée par un vide.
Le dessin de l'objet garde la couleur par défaut (lisible sur tout fond) et **ses espaces de tête** (bug corrigé par TRM-09 : ne rien `trim`). Fiche sans `ascii` : petite vitrine avec l'année. Sans couleurs, chaque podium reste reconnaissable.
- `tests/Feature/Terminal/UiPodiumTest.php` : pour les 41 fiches réelles, largeur ≤ 34 et lignes de même largeur, espaces de tête conservés, aucun `<`, aucune ESC sans couleurs.
- Ne modifie ni `MuseumYearScreen` (salle, vague 2) ni les fiches JSON.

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
- [ ] Les 4 podiums sont reconnaissables en couleurs et sans ; sortie `?nocolor` d'un objet par époque (2012, 2020, 2026, 2046) collée dans la note de `done`.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-04 05:49 — créée par gabriel-claude-design
- 2026-12-04 06:33 — prise par gabriel-claude-curl-4
