---
id: TRM-13
title: Curl joli 4/5 : Kairo en pixel art (un seul sprite, 6 humeurs, bulle)
status: done
priority: P0
track: TRM
assignee: agent
deps: []
files: [app/Terminal/Ui/Kairo.php, tests/Feature/Terminal/KairoSpriteTest.php]
owner: gabriel-claude-curl-1
claimed_at: 2026-12-04 06:32
done_at: 2026-12-04 06:46
---

## Contexte
Refonte « curl joli » (vague 1). En curl, Kairo a aujourd'hui **deux dessins différents** (sablier `╲ ◕ ◕ ╱` sur l'accueil, boîte `.─────.` sur /mascotte, visage décalé d'une colonne) et le code qui lit `lines.json` est copié trois fois (accueil, mascotte, vote). Or Kairo est un sablier dont **le sable est fait de pixels** (SPEC § 6, dessin de référence dans `resources/js/components/mascot-art/index.tsx`) : le demi-bloc ▀▄ en couleurs, c'est exactement du pixel art. Compte ≈ 50 min, livraison visée 06:45.

## À faire
`App\Terminal\Ui\Kairo` (classe `final`, méthodes statiques, `Canvas` en premier argument) :
- **`sprite(Canvas, int $malice, string $size = 'grand'): list<string>`** : pixel art en demi-blocs (▀ ▄ █ avec premier plan ET fond explicites), `grand` ≈ 11 × 8 (accueil, /mascotte), `petit` ≈ 7 × 5 (à côté d'une bulle). Cadre `ink`/`cream`, sable or (`era1-accent`) qui rougit avec la malice (`alert` à 5), écran-visage au centre. Visages sans `<` : 0 `^_^`, 1 `^_~`, 2 `¬_¬`, 3 `ò_ó`, 4 `Ò_Ó`, 5 `×_×`. Sans couleurs : même silhouette en `▀▄█░`. Esquisse :
```text
 ▄▄▄▄▄▄▄▄▄
 ▀█▓▓▓▓▓█▀    sable du haut
   ▀█▓█▀
  ┌─────┐
  │ ^_^ │     écran-visage
  └─────┘
   ▄█░█▄
 ▄█░▓▓▓░█▄    sable du bas
 ▀▀▀▀▀▀▀▀▀
```
- **`says(Canvas, string $text, int $malice, int $width = 80, string $size = 'petit'): list<string>`** : le sprite à gauche, une bulle à droite dont la pointe `◄` vise Kairo, titre de bulle = `label($malice)`.
- **`label(int $malice): string`** : garde exactement les libellés épinglés par les tests : `Kairo · serviable`, `Kairo · taquine`, `Kairo · malicieuse`, `Kairo · sournoise`, `Kairo · menaçante`, `Kairo · PRISE DE CONTRÔLE`.
- **`line(string $context, int $malice, array $variables = []): ?string`** : une réplique de `resources/content/mascot/lines.json` (`contexts.<context>` ou `terminal.greeting`), avec `{year}`, `{title}`, `{prompt}` remplacés ; `null` si absente ou fichier illisible.
- `tests/Feature/Terminal/KairoSpriteTest.php` : 6 humeurs × 2 tailles, largeurs constantes ligne à ligne, aucun `<`, version sans couleurs, `says()` ≤ 80 colonnes.
- Ne modifie pas les écrans : accueil, salle, vote et /mascotte l'adopteront en vague 2.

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
- [ ] Le sprite ressemble au Kairo du site (sablier, sable de pixels, écran-visage) en couleurs et sans ; sortie `?nocolor` des 6 humeurs collée dans la note de `done`.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-04 05:49 — créée par gabriel-claude-design
- 2026-12-04 06:32 — prise par gabriel-claude-curl-1
- 2026-12-04 06:46 — terminée par gabriel-claude-curl-1 (HEAD e44d240) — Fait (e44d240) : App\Terminal\Ui\Kairo — sprite() grand 11×9 / petit 7×5 en demi-blocs (cadre ink, chapeaux era1, verre cream, sable era1-accent dont les grains virent à alert par tramage de Bayer avec la malice, écran era2 + visage era2-on, fissures ▒ dès la malice 4), says() (bulle crème titrée label(), pointe ◄ sur l'écran-visage, resserrée sur le texte, ≤ $width), label() (libellés épinglés gardés), line() (lines.json lu une fois via once(), contexts.* ou terminal.greeting, repli sur la malice inférieure, {year}/{title}/{prompt}, < et > d'une saisie → « »). KairoSpriteTest : 12 tests. Vérifié avec le vrai Theme en 256 et 16 couleurs, fond clair et sombre ; Canvas::sanitize ne change rien. Reste : les écrans (vague 2) adoptent Kairo::says()/line() et suppriment leurs 3 copies de lecture de lines.json. Piège : worktree neuf ⇒ npm run build (manifeste Vite + routes Wayfinder) avant composer ci:check.
Sortie ?nocolor des 6 humeurs (grand puis petit) :
```text
malice 0 1 2 3 4 5
███████████ ███████████ ███████████ ███████████ ███████████ ███████████
 ██ ██ ██ ██ ██ ██ 
 ██ ██ ██ ██ ██ ██ 
 ▄▄██▄▄ ▄▄██▄▄ ▄▄██▄▄ ▄▄██▄▄ ▄▄██▄▄ ▄▄██▄▄ 
 █ ^_^ █ █ ^_~ █ █ ¬_¬ █ █ ò_ó █ █ Ò_Ó█ █×_×█ 
 ▀▀██▀▀ ▀▀██▀▀ ▀▀██▀▀ ▀▀██▀▀ ▀▀██▀▀ ▀▀██▀▀ 
 ██ ██ ██ ██ ██ ██ 
 ██ ██ ██ ██ ██ ██ 
███████████ ███████████ ███████████ ███████████ ███████████ ███████████

███████ ███████ ███████ ███████ ███████ ███████
 ▀▀ ▀▀ ▀▀ ▀▀ ▀▀ ▀▀ 
 █^_^█ █^_~█ █¬_¬█ █ò_ó█ █Ò_Ó█ █×_×█ 
 ▄▄ ▄▄ ▄▄ ▄▄ ▄▄ ▄▄ 
███████ ███████ ███████ ███████ ███████ ███████
```
