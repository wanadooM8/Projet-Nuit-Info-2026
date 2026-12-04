---
id: TRM-10
title: Curl joli 1/5 : palette des époques en 256 couleurs, glyphes sûrs, SGR seulement
status: done
priority: P0
track: TRM
assignee: agent
deps: []
files: [app/Terminal/Canvas.php, app/Terminal/Theme.php, tests/Feature/Terminal/ThemeTest.php, tests/Concerns/InteractsWithTerminal.php, tests/Feature/Terminal/MuseumMapScreenTest.php, tests/Feature/Terminal/MuseumYearScreenTest.php, tests/Feature/Terminal/PanacheTest.php, design.md]
owner: gabriel-claude-curl-3
claimed_at: 2026-12-04 06:33
done_at: 2026-12-04 06:43
---

## Contexte
Refonte « curl joli » (vague 1, en parallèle des tâches « Curl joli 2/5 » à « 5/5 » et de l'outil `terminal:render`). Constat sur le rendu actuel : 8 couleurs ANSI par défaut sans rapport avec la palette du site ; glyphes absents des polices courantes (☰ en carré vide avec Noto Sans Mono ; Courier New n'a ni ╭ ni ▸ ◆ ╱ ‿) et emoji à largeur variable ; rien n'empêche un écran d'envoyer des séquences d'effacement (`/voyage` envoie `ESC[2J`) alors que le jury lit une copie où seules les couleurs sont rendues. Cette tâche pose la palette et le filet de sécurité de toute la refonte. Compte ≈ 45 min, livraison visée 06:40.

## À faire
1. **`App\Terminal\Theme`** : les jetons de la règle « Couleurs » ci-dessous, avec pour chacun l'hexa d'`eras.css`, un indice xterm-256 et un repli 16 couleurs.
   - `ink` #2b2233, `cream` #fbf6ea ; pour n = 1…4 : `eraN` (--era-color), `eraN-on` (--era-on-color), `eraN-accent`, `eraN-accent2`, `eraN-plaque`, `eraN-pod-top`, `eraN-pod-body` ; `love` = #ff4fa0 (accent néon de l'époque 2) ; `alert` = **le rouge du terminal lui-même** (SGR 31/41) : c'est la machine qui prend le contrôle (seule couleur hors eras.css, à justifier ainsi dans design.md § 12).
   - Indices 256 de départ (plus proche voisin en CIELAB, à ajuster à l'œil sur fond clair ET sombre) : ink 235, cream 255, era1 132, era1-accent 215, era1-plaque 179, era2 60, era2-on 44, era2-accent2 205, era3 173 (ou 130, plus sombre), era3-accent 71, era4 29, era4-accent 71, era4-accent2 179.
   - Repli 16 couleurs : era1 magenta, era2 cyan, era3 jaune, era4 vert, love magenta vif, alert rouge, ink noir, cream blanc vif.
   - Un test lit `resources/css/eras.css` et vérifie que les hexas de `Theme` y sont : le terminal ne peut plus dériver du site.
2. **`Canvas::style()`** accepte `fg:JETON` et `bg:JETON` en plus des noms actuels (bold, dim, italic, underline, red… gardés tels quels). 256 couleurs par défaut, `?couleurs=16` pour le repli, `?nocolor` et `NO_COLOR` inchangés. `new Canvas(bool)` reste compatible.
3. **Filet de sécurité des glyphes** dans `Canvas::render()` (et `Canvas::sanitize(string): string` public pour les sorties streamées) : remplace les glyphes connus hors WGL4 par un équivalent de même largeur : ╭┌ ╮┐ ╰└ ╯┘ ╱/ ╳X ▸► ◂◄ ▶► ◀◄ ◆♦ ◇◊ ◉● ◎○ ◯○ ◕● ‿_ ∴: ★* ☆* ✦* ✿* ⚛* ☄* ☰≡ ⌨# ⏱○ ⚡! ✚+ ⚖= ⛪⌂ ☀☼ ❤♥ ʳr ᵉe ₂2, le ╲ devient une barre oblique inverse, ︵ (2 colonnes) devient ^^ ; un emoji (et son U+FE0F) est retiré avec l'espace qui le suit ; tout autre glyphe hors liste devient `?` (et le test échoue).
4. **`assertTerminalScreen()`** (tests/Concerns/InteractsWithTerminal.php) vérifie en plus : seulement des séquences SGR, aucune séquence ESC avec `?nocolor`, seulement ASCII, Latin-1, Latin étendu A et WGL4. Mets à jour les tests qui épinglent un glyphe remplacé (MuseumMapScreenTest `▸ 2026 ◆` → `► 2026 ♦`, MuseumYearScreenTest emoji du titre, PanacheTest `^ ‿ ^` → `^ _ ^`) ; ne touche pas aux écrans (vague 2).
5. **design.md § 12 « Le musée en terminal (curl) »** : les règles ci-dessous, le tableau des jetons (hexa, 256, 16), la liste de glyphes, et l'anatomie commune d'un écran : bandeau d'époque en haut (étiquette + cadran) → vitrine-podium et plaque côte à côte → texte sur 72 colonnes avec marge de 4 → Kairo et sa bulle → frise 2006–2046 et navigation en bas.

### Règles du terminal (toute la refonte ; détaillées dans design.md § 12 dès que cette tâche est livrée)
- SPEC § 9.4 inchangée : ≤ 80 colonnes, `text/plain; charset=utf-8`, **aucun `<`**, réponse < 10 s, `?nocolor` = aucune séquence ESC.
- Le jury lit d'abord une **copie enregistrée où seules les couleurs sont rendues** : uniquement des séquences SGR (`ESC[…m`). Jamais d'effacement d'écran, de déplacement du curseur ni d'OSC.
- **Couleurs = jetons de `App\Terminal\Theme`** (tirés de `resources/css/eras.css`, aucune couleur inventée) : `$canvas->style($texte, 'bold fg:era1-on bg:era1')`. Jetons : `ink`, `cream`, `love` (♥), `alert` (prise de contrôle) et, pour chaque époque n = 1…4, `eraN`, `eraN-on`, `eraN-accent`, `eraN-accent2`, `eraN-plaque`, `eraN-pod-top`, `eraN-pod-body`. Tant que cette tâche n'est pas livrée, un jeton inconnu est ignoré sans erreur (comportement actuel de `Canvas::style`) : code avec les jetons dès maintenant.
- **Ne jamais supposer la couleur du fond** (terminal clair ou sombre) : le texte courant garde la couleur par défaut ; la couleur va sur des bandeaux (fond ET texte explicites) et sur des accents courts.
- **Glyphes : ASCII, lettres françaises et WGL4 uniquement** (─│┌┐└┘├┤┬┴┼ ═║╔╗╚╝╠╣╦╩╬ ▀▄█▌▐░▒▓ ■□▪▫▬ ▲►▼◄ ●○◦◘◙◊ ♥♣♦♠ ☺☻☼♪ ←↑→↓ ≡ ⌂ · • … « »). Ni coins arrondis ╭╮, ni ╱╲╳, ni ▸◆★✦☰, **ni emoji** : ils manquent dans les polices courantes (vérifié : ☰ s'affiche en carré vide avec Noto Sans Mono, et Courier New n'a même pas ╭ ▸ ◆).
- Ce qui se répète s'efface (`dim`), ce qui change ressort (le chemin, l'année).
- Le terminal défile jusqu'à la fin : **le bas de l'écran est vu en premier** et doit suffire seul (où je suis, quoi taper ensuite).
- Test anti-slop (design.md § 10.1, version terminal) : « cet écran pourrait-il être la sortie de n'importe quel outil en ligne de commande ? » Si oui, ce n'est pas fini.

## Fini quand
- [ ] `ThemeTest` couvre jetons, 256 / 16 / sans couleur, remplacement des glyphes et conformité à eras.css.
- [ ] Tous les écrans actuels passent le `assertTerminalScreen` renforcé sans autre changement que les glyphes remplacés.
- [ ] design.md § 12 écrit ; la sortie de `curl -sL localhost:8000/plan` (couleurs) regardée sur fond clair et sombre.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-04 05:49 — créée par gabriel-claude-design
- 2026-12-04 06:33 — prise par gabriel-claude-curl-3
- 2026-12-04 06:43 — terminée par gabriel-claude-curl-3 (HEAD a2f1ef3) — Livré (a2f1ef3). App\Terminal\Theme : jetons ink, cream, love, alert, eraN, eraN-on/-accent/-accent2/-plaque/-pod-top/-pod-body (hexa eras.css + xterm-256 + repli 16), Theme::eraToken(3,'plaque') => era3-plaque. Usage : $canvas->style($t, 'bold fg:era1-on bg:era1') ; ?couleurs=16 = repli ; new Canvas(bool, int $palette=256). Ajustements à l'oeil : era2=17 (60 donnait 3,5:1 au cyan), era3=130 (blanc lisible), era1-pod-top=180. Canvas::render() passe chaque ligne à Canvas::sanitize() (public static, à appeler sur les sorties streamées) : SGR seulement, remplacements WGL4 de même largeur (Canvas::GLYPH_REPLACEMENTS), emoji retiré avec son espace, glyphe inconnu => '?' par colonne + Canvas::unknownGlyphs() => assertTerminalScreen échoue. Cadres Canvas::box en coins droits ┌┐└┘. assertTerminalScreen : SGR seulement, aucune ESC avec ?nocolor, glyphes sûrs, aucun glyphe inconnu. design.md § 12 écrit (règles, tableau des jetons, glyphes, anatomie). Rendu regardé fond clair/sombre en 256 et 16 : bandeaux lisibles ; les teintes claires (cyan, jaunes, plaques) ne vont pas en texte sur fond par défaut (règle ajoutée § 12.1). Piège : /annee/2027 contient 你好 dans son ascii (glyphe inconnu) => tâche CNT ajoutée ; VitrineAsciiTest mis à jour (╲ ╱ => \ /). /voyage envoie encore ESC[2J en dur dans TravelScreen (TRM-20).
