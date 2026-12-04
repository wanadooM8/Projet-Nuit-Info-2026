---
id: TRM-11
title: Curl joli 2/5 : composants de mise en page (bandeau d'époque, sticker, colonnes, commandes)
status: done
priority: P0
track: TRM
assignee: agent
deps: []
files: [app/Terminal/Ui/Band.php, app/Terminal/Ui/Sticker.php, app/Terminal/Ui/Columns.php, app/Terminal/Ui/CommandList.php, tests/Feature/Terminal/UiLayoutTest.php]
owner: gabriel-claude-curl-5
claimed_at: 2026-12-04 06:33
done_at: 2026-12-04 06:43
---

## Contexte
Refonte « curl joli » (vague 1). Aujourd'hui tout est dans le même cadre arrondi pleine largeur (vitrine, « Le saviez-vous ? », Kairo) et l'URL complète est répétée 7 fois sur l'accueil : c'est elle qu'on voit. Le site a pourtant une interface forte (design.md § 6) : étiquette d'époque en haut à gauche, cadran en haut à droite, style « sticker » (fond crème, gros contour encre, **ombre dure décalée sans flou**). Cette tâche crée les briques que les écrans de la vague 2 assembleront. Compte ≈ 45 min, livraison visée 06:40.

## À faire
Classes `final` dans `App\Terminal\Ui`, méthodes statiques recevant le `Canvas` en premier argument, qui renvoient des lignes (`list<string>`) déjà à la bonne largeur visible, avec couleurs, en `?couleurs=16` et sans couleurs. PHPDoc avec un exemple de sortie : c'est le contrat des écrans.
- **`Band`** : bandeau pleine largeur, texte à gauche et à droite. `Band::era(Canvas, Era $era, string $right = '', int $width = 80)` = l'étiquette d'époque : fond `eraN`, texte `eraN-on` en gras, à gauche `ÉPOQUE 1 · L'écran partout · 2006–2015`, à droite le cadran des époques (`● ○ ○ ○`, époque courante pleine) puis `$right` (ex. `2012 · objet réel`). `Band::plain(…)` pour les autres bandeaux (accueil, plan, vote, prise de contrôle) avec jetons de fond et de texte. Sans couleurs, il doit rester lisible comme un bandeau (bords ▐ ▌ ou trait ▀ dessous, à toi de voir).
- **`Sticker`** : cadre à coins droits (┌─┐ │ └─┘), titre dans le trait du haut, contenu renvoyé à la ligne, fond `cream` et texte `ink` quand les couleurs sont actives, et **l'ombre dure décalée** du site : une colonne `█` à droite décalée d'une ligne et une ligne `▀` dessous décalée d'une colonne, en `ink` (en `░` sans couleurs).
- **`Columns`** : deux blocs côte à côte (largeur gauche fixe, gouttière), alignés en haut, sans casser l'ANSI ni les espaces de tête.
- **`CommandList`** : liste « libellé → commande » : libellé sur ≤ 14 colonnes, puis la commande de `App\Terminal\Commands::curl()`. La partie répétée (`curl -sL https://hôte`) en `dim`, le chemin en gras : ce qui change ressort. Si ça ne tient pas sur 80 colonnes, libellé sur une ligne et commande seule sur la suivante, **jamais rognée** (TerminalCommandsFitTest, URL publique `https://projet-nuit-info.alwaysdata.net`).
- `tests/Feature/Terminal/UiLayoutTest.php` : largeurs exactes avec et sans couleurs, ombre alignée, aucune ESC sans couleurs, aucune commande rognée avec l'URL publique.
- Ne modifie aucun écran (vague 2) ni `Canvas.php` (pris par TRM-10).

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
- [ ] Les 4 composants ont leur PHPDoc avec exemple et sont couverts par UiLayoutTest.
- [ ] Un écran de démo (dans le test ou en tinker, pas commité) montre bandeau + sticker + colonnes + commandes en 80 colonnes ; sortie `?nocolor` collée dans la note de `done`.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-04 05:49 — créée par gabriel-claude-design
- 2026-12-04 06:33 — prise par gabriel-claude-curl-5
- 2026-12-04 06:43 — terminée par gabriel-claude-curl-5 (HEAD 74b60fa) — Livré (74b60fa) : App\Terminal\Ui\Band (era + plain + dial), Sticker (text/lines, $width compte l'ombre, innerWidth = width-5), Columns::pair, CommandList (render + command) ; PHPDoc avec exemples, UiLayoutTest (18 tests). Les jetons fg:/bg: s'activeront avec TRM-10 (inconnus = ignorés). Pièges : worktree neuf => php artisan wayfinder:generate --with-form et npm run build avant composer ci:check ; npm install réécrit package-lock.json (git checkout avant pull). Démo ?nocolor :
 ÉPOQUE 1 · L'écran partout · 2006–2015              ● ○ ○ ○  2012 · objet réel
▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀

   ▄▄▄▄▄▄                     ┌─ Plaque ──────────────────────────────────────┐
  █ ◘◘◘◘ █                    │ 2012 · CRISPR-Cas9                            │░
  ▀▀▀▀▀▀▀▀                    │ Couper-coller l'ADN avec une précision        │░
                              │ inédite.                                      │░
                              └───────────────────────────────────────────────┘░
                               ░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░

  Salle 2013  curl -sL https://projet-nuit-info.alwaysdata.net/annee/2013
  Le plan     curl -sL https://projet-nuit-info.alwaysdata.net/plan
  Voter ♥
    curl -sL -d "" https://projet-nuit-info.alwaysdata.net/annee/2012/vote
