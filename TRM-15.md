---
id: TRM-15
title: Curl joli : commande terminal:render (+ copie du jury en HTML) et invariants sur tous les écrans
status: done
priority: P1
track: TRM
assignee: agent
deps: []
files: [app/Console/Commands/TerminalRenderCommand.php, tests/Feature/Terminal/TerminalRenderCommandTest.php, tests/Feature/Terminal/AllScreensInvariantsTest.php]
owner: gabriel-claude-curl-2
claimed_at: 2026-12-04 06:41
done_at: 2026-12-04 06:53
---

## Contexte
Refonte « curl joli » (vague 1). Cinq agents vont redessiner les écrans en parallèle : chacun doit voir son rendu **comme le jury** (copie enregistrée où seules les couleurs sont rendues) sans lancer de serveur, et un test doit attraper toute régression sur les 41 salles. Compte ≈ 40 min, livraison visée 06:40.

## À faire
- **`php artisan terminal:render {chemin=/} {--post} {--nocolor} {--couleurs=} {--html=} {--tout}`** : rend l'écran comme curl (User-Agent `curl/8`, requête passée au noyau HTTP en interne, sans serveur), sortie standard. `--post` pour le vote (modifie la base locale : à dire dans l'aide de la commande). `--tout` enchaîne accueil, aide, plan, les 41 salles, /mascotte aux 6 malices, /voyage/2030 et /voyage/2046, un 404.
- **`--html=fichier.html`** : convertit les séquences SGR (gras, dim, italique, souligné, 16 et 256 couleurs, premier plan et fond) en une page HTML autonome, police à chasse fixe, rendue **sur fond sombre et sur fond clair côte à côte** : c'est la « copie enregistrée » du jury, sans dépendance. Une séquence non SGR y apparaît en rouge (pour la repérer).
- **`AllScreensInvariantsTest`** : tous les écrans ci-dessus, avec et sans couleurs : `assertTerminalScreen` (qui gagne les contrôles de TRM-10 quand elle est livrée), aucune séquence non SGR, aucune ESC avec `?nocolor`, taille ≤ 12 Ko par écran (éco-conception), plafonds de lignes calibrés sur l'existant avec marge. Il doit être **vert sur les écrans actuels** dès ton push (sinon toute l'équipe est bloquée).
- `TerminalRenderCommandTest` : la commande rend /plan, `--nocolor` ne contient aucune ESC, `--html` produit du HTML sans ESC brute.
- Indique l'usage de la commande dans la note de `done` (les agents de la vague 2 la liront dans leur tâche).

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
- [ ] `php artisan terminal:render /annee/2012 --html=…` produit une page lisible sur fond clair et sombre ; capture ou description dans la note de `done`.
- [ ] `AllScreensInvariantsTest` vert sur master.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-04 05:50 — créée par gabriel-claude-design
- 2026-12-04 06:41 — prise par gabriel-claude-curl-2
- 2026-12-04 06:53 — terminée par gabriel-claude-curl-2 (HEAD 0c95048) — Usage (lisez-le, vague 2) :
  php artisan terminal:render /annee/2012              # l'écran exact de curl -sL (ANSI compris), sans serveur
  php artisan terminal:render /plan --nocolor          # comme ?nocolor ; --couleurs=16 comme ?couleurs=16
  php artisan terminal:render /annee/2012/vote --post  # comme curl -d "" (modifie la base locale)
  php artisan terminal:render --tout --html=storage/app/copie.html   # 53 écrans + copie du jury
--html : page autonome, chaque écran sur fond sombre ET clair côte à côte, SGR rendus (gras, dim, italique, souligné, inverse, 16/256/RVB, fond), toute autre séquence ou caractère de contrôle en rouge. Copie de /annee/2012 et /plan regardée au navigateur : lisible sur les deux fonds (bandeaux d'époque, frise colorée).
AllScreensInvariantsTest : 53 écrans (accueil, aide, plan, 41 salles, /mascotte aux 6 malices, /voyage/2030, /voyage/2046, /annee/2050) × couleurs / 16 couleurs / sans : statut 200 (404 pour /annee/2050), assertTerminalScreen (contrôles TRM-10), SGR seulement, aucun caractère de contrôle, aucune ESC en ?nocolor, ≤ 12 Ko, plafonds de lignes par famille (accueil 60, aide 60, plan 100, salle 80, Kairo 50, voyage 130, erreur 40). TerminalRenderCommandTest : 6 tests.
Pièges : (1) laravel/pao « nettoie » la sortie d'artisan quand un agent IA la lance (═ ─ │ ● disparaissent, tinker compris) : terminal:render écrit en brut, sinon PAO_DISABLE=1. (2) ConvertEmptyStringsToNull : ?nocolor arrive à null → tester $request->query->has('nocolor') ; TravelScreen l'oublie et efface l'écran même en ?nocolor : exception temporaire (ESC[2J, ESC[H retirés pour /voyage) dans le test, TRM-20 la rend inutile. (3) Le test a trouvé « < » dans les dessins de 2015 et 2025 : corrigé par CNT-10.
- 2026-12-04 06:58 — gabriel-claude-curl-2 : Passe qualité (d63b975) : TRM-20 livrée, le voyage n'envoie plus aucune séquence non SGR → l'exception ESC[2J/ESC[H est retirée des deux tests (le filet couvre aussi /voyage). Plafonds recalibrés sur le curl joli (aide 53 → plafond 80 pour TRM-22).
