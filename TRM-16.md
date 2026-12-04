---
id: TRM-16
title: Curl joli : route courte /{année} (curl -sL …/2012)
status: done
priority: P2
track: TRM
assignee: agent
deps: []
files: [routes/web.php, SPEC.md, tests/Feature/ShortYearRouteTest.php]
owner: gabriel-claude-curl-5
claimed_at: 2026-12-04 06:43
done_at: 2026-12-04 06:47
---

## Contexte
Refonte « curl joli » (bonus). Kairo dit en curl « Tapez /{year} pour une salle » (lines.json, `terminal.greeting`), mais `/2012` renvoie un 404 : seule `/annee/2012` existe. Une route courte rend les commandes plus courtes et la promesse de Kairo vraie. Compte ≈ 20 min.

## À faire
- `GET /{year}` (4 chiffres, 2006 → 2046, même contrainte que `museum.year`), nom `museum.year.short`, redirection 302 vers `/annee/{year}` pour le web comme pour curl (`-L` suit ; le middleware terminal garde la redirection avec un corps texte).
- Aucune collision avec `/aide`, `/plan`, `/boutique`, `/mascotte`, `/voyage/…` ; 1999 et 2047 ⇒ 404 (écran d'erreur texte en curl).
- SPEC.md § 9.3 : ajoute la ligne de la route dans le même commit (contrat).
- `tests/Feature/ShortYearRouteTest.php` : web et curl, bornes, 404 hors bornes.
- Ne change pas `App\Terminal\Commands` (pris par l'accueil) : signale dans la note de `done` que les écrans peuvent afficher `/2012`.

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
- [ ] `curl -sL localhost:8000/2012` affiche la salle 2012 ; SPEC § 9.3 à jour.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-04 05:50 — créée par gabriel-claude-design
- 2026-12-04 06:43 — prise par gabriel-claude-curl-5
- 2026-12-04 06:47 — terminée par gabriel-claude-curl-5 (HEAD 1488eda) — Livré (1488eda) : GET /{year} (2006 → 2046, nom museum.year.short) dans routes/web.php, 302 vers /annee/{year} pour le web comme pour curl, requête brute gardée (?nocolor, ?couleurs=16). SPEC § 9.3 à jour. ShortYearRouteTest : web, curl (redirection texte + suivie avec ?nocolor), bornes 2006/2046, 404 pour 1999/2005/2047/5 chiffres, pas de collision (/aide, /plan, /boutique, /mascotte, /voyage). Vérifié : curl -sL localhost/2012 affiche la salle 2012. Les écrans (TRM-17, TRM-18…) peuvent afficher /2012 au lieu de /annee/2012 ; Commands non modifié. Piège : ConvertEmptyStringsToNull vide ?nocolor dans $request->query(), d'où getQueryString().
