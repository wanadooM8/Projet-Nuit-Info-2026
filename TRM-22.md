---
id: TRM-22
title: Curl joli : mode ?simple pour lecteurs d'écran (texte linéaire, sans cadres ni dessins)
status: done
priority: P2
track: TRM
assignee: agent
deps: [TRM-17, TRM-18, TRM-19, TRM-20, TRM-21]
files: [app/Terminal/Canvas.php, app/Terminal/Ui, app/Terminal/Screens/HelpScreen.php, tests/Feature/Terminal/SimpleModeTest.php]
owner: gabriel-claude-curl-5
claimed_at: 2026-12-04 06:55
done_at: 2026-12-04 07:00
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
- 2026-12-04 07:00 — terminée par gabriel-claude-curl-5 (HEAD 4ecab06) — Livré (4ecab06). ?simple (combinable avec ?nocolor) : Canvas::$simple ; title()/heading() soulignés de =, box() sans cadre, rule() vide ; filet dans render() (glyphes U+2500–259F et carrés retirés, lignes qui n'étaient qu'un dessin supprimées, alignements écrasés, souligné =/- gardé). Composants Ui linéaires : Band (titre « ÉPOQUE n sur 4 · … »), Sticker (titre + souligné -), Columns (l'un sous l'autre), CommandList (- libellé : commande, commande seule à la ligne si > 80), Kairo (« Kairo dit : … », sprite vide), BigDigits (texte), Timeline (une phrase), Podium (rien). /aide documente ?simple. SimpleModeTest : accueil, salle, plan, vote, 404 sans aucun glyphe de cadre/bloc, texte de la fiche 2012 intégral. Reste (hors fichiers) : le podium du top 5 du plan laisse « 1 » et « 2 3 » (MuseumMapScreen) et le bandeau couleur de l'accueil n'est pas un Band (souligné un peu long). Sortie de /annee/2012?simple&nocolor :
ÉPOQUE 1 sur 4 · L'écran partout · 2006–2015 · 2012 · objet réel
================================================================

2012
CRISPR-Cas9, les ciseaux génétiques
Couper-coller l'ADN avec une précision
inédite.
Umeå (Suède) et Berkeley (États-Unis)
Emmanuelle Charpentier, Jennifer Doudna

En 2012, Emmanuelle Charpentier et Jennifer Doudna montrent comment
transformer un système de défense naturel des bactéries en ciseaux
moléculaires. Leur outil, CRISPR-Cas9, permet de modifier l'ADN avec une
précision et une simplicité jamais vues.

L'ADN est le mode d'emploi de tout être vivant. Avant 2012, corriger une
seule lettre défectueuse dans ce livre géant coûtait très cher et
prenait des mois.

Inspirées par la manière dont les bactéries découpent l'ADN des virus,
les deux chercheuses conçoivent un guide programmable qui repère
l'endroit exact à couper.

Cette découverte ouvre la voie à de nouveaux traitements contre des
maladies génétiques graves et vaut à ses autrices le prix Nobel de
chimie en 2020.

Sources
· Prix Nobel de chimie 2020
https://www.nobelprize.org/prizes/chemistry/2020/summary/

Le saviez-vous ?
----------------
L'acronyme CRISPR désigne des séquences d'ADN répétées découvertes dans les
bactéries dès la fin des années 1980.

Kairo dit : Des ciseaux si petits qu'ils coupent les lettres du vivant !
Quelle belle idée d'avoir observé les bactéries.

Frise 2006 → 2046 : vous êtes en 2012, époque 1 sur 4, arrivée en 2026.

♥ Votes pour 2012 : 0
- ◄ 2011 : curl -sL http://localhost:8931/annee/2011
- ► 2013 : curl -sL http://localhost:8931/annee/2013
- ≡ plan : curl -sL http://localhost:8931/plan
- ♥ voter : curl -sL -d "" http://localhost:8931/annee/2012/vote
- 2026-12-04 07:01 — gabriel-claude-curl-5 : Passe qualité (9f658fd) : en ?simple, MuseumMapScreen saute le dessin du podium (le top 5 reste en texte, plus de « 1 » / « 2 3 » orphelins) et l'accueil en couleurs passe par Band::plain (titre « Le Musée des Réussites · 2006 → 2046 · tu es en 2026 » souligné à la bonne longueur). SimpleModeTest étendu.
