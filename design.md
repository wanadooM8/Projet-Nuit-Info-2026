# design.md — Musée 2006–2046

> **Référence visuelle : la maquette [`docs/maquettes/les-4-salles.png`](docs/maquettes/les-4-salles.png)**
> (décision d'équipe du 04/12). Ce document la traduit en règles. En cas de doute sur une couleur, une forme
> ou un placement, **la maquette gagne**. La mascotte reste **Kairo** (SPEC.md § 6) : les robots dessinés sur
> la maquette ne montrent que son emplacement et sa bulle.

> Ce document explique le design du projet à toute IA (ou personne) qui doit le reprendre, le modifier ou le prolonger. Il décrit l'intention, les règles visuelles et surtout **l'effet de profondeur (3D simulée dans une page 2D)**, qui est l'élément le plus important du projet.

---

## 1. Le projet en une phrase

Un **musée interactif de 41 salles**, une par année, de **2006 à 2046**. Chaque salle présente **un objet** sur un podium. Toutes les **10 ans**, l'époque change : la pièce, le mobilier, le podium et les couleurs sont différents.

On se déplace **en glissant (swipe) horizontalement**, comme si on marchait dans un couloir de musée.

Références : la maquette `docs/maquettes/les-4-salles.png` (le look) et le couloir déjà codé par MUS-01 (le mouvement : parallaxe, inertie, podiums 3D). Le prototype `musee-v3.html` n'est pas disponible (SPEC.md § 10).

---

## 2. L'idée centrale : de la 3D avec des éléments 2D

> **Règle n°1 : la profondeur vient du fait que les calques ne bougent pas à la même vitesse.**

On ne construit pas un vrai monde 3D. On empile des **calques 2D** et on les déplace à des **vitesses différentes** quand l'utilisateur glisse. Le cerveau lit cette différence de vitesse comme de la **profondeur** : c'est l'effet de **parallaxe**, le même que celui d'une vitre de train où les poteaux proches filent vite et les montagnes lointaines avancent à peine.

### Schéma (vue de dessus, du plus loin au plus proche)

```
 LOIN   ──►  Vue extérieure       (ciel, ville, éoliennes derrière une fenêtre, ×0.2)
             Mur du fond          (papier peint, néons, verrière, ×0.5)
             Plafond / sol        (en perspective, défilent vite près de l'écran, ×0.9)
             Mobilier de décor    (télé, lampe, bacs, plantes…, ×0.8)
             Faisceau de lumière  (suit le podium, légèrement derrière)
 PROCHE ──►  Podium + objet       (bouge à ×1.0, c'est la référence)
```

Quand on glisse de 100 px :

- le **podium** et l'objet se décalent de **100 px** ;
- le **mobilier** se décale de **80 px** ;
- le **mur du fond** se décale d'environ **50 px** ;
- la **vue par la fenêtre** se décale de **20 px** à peine ;
- le **plafond** et le **sol**, en perspective, défilent à **90 px** (ils passent « au-dessus de la tête » et « sous les pieds »).

Comme le fond bouge **moins** que le podium, le podium semble **détaché et devant** le mur. C'est ça, l'illusion.

### Tableau des vitesses (facteur appliqué au défilement `--x`)

| Calque                                     | Facteur  | Rôle visuel                          |
| ------------------------------------------ | -------- | ------------------------------------ |
| Podium + objet + plaque                    | **1.0**  | Premier plan, référence de vitesse   |
| Mobilier de décor (gauche et droite)       | **0.8**  | Juste derrière le podium             |
| Plafond et sol en perspective              | **0.9**  | Défilent vite au-dessus / au-dessous |
| Mur du fond (motif, néons, verrière)       | **0.5**  | Plan intermédiaire                   |
| Vue extérieure (par fenêtre ou mur ouvert) | **0.2**  | Très loin : bouge à peine            |
| Interface (étiquette, cadran, mascotte)    | 0 (fixe) | Ne défile pas                        |

La valeur de défilement `x` (en pixels) est écrite dans une variable CSS `--x`. Chaque calque l'utilise ainsi :

```css
background-position: calc(var(--x) * -0.5px) 0; /* mur : moitié de la vitesse */
```

**À retenir pour toute IA :** pour faire reculer un élément visuellement, on **réduit son facteur de vitesse**. Pour le rapprocher, on l'**augmente**. Ne jamais donner la même vitesse à tous les calques, sinon l'image paraît plate.

---

## 3. Les trois « astuces » 3D utilisées

### 3.1 Parallaxe des murs (2D pur)

Le mur du fond, la vue extérieure et le mobilier sont des **calques SVG ou des fonds répétés** dont la position bouge selon `--x` avec un facteur < 1. Aucun vrai 3D ici : seulement du déplacement différencié.

### 3.2 Plafond et sol en fausse perspective

Le plafond (plafonnier, néons, verrière) et le sol (parquet, dalles) sont des bandes inclinées avec une transformation CSS :

```css
transform: perspective(220px) rotateX(-52deg); /* plafond : le bas de la bande « s'éloigne » */
transform: perspective(220px) rotateX(52deg); /* sol : le haut de la bande « s'éloigne » */
```

Résultat : les lames du parquet et les néons paraissent plus petits vers le mur du fond et plus grands vers les bords de l'écran, comme dans les pièces de la maquette (point de fuite au centre, murs latéraux en biais).

### 3.3 Podiums en volume (CSS 3D, sans moteur 3D)

Chaque podium a un **dessus** visible et une **face avant** qui porte la plaque. Le conteneur a une perspective réelle :

```css
.view {
    perspective: calc(var(--u) * 100);
    perspective-origin: 50% 38%;
}
.track,
.sl,
.pod {
    transform-style: preserve-3d;
}
```

Conséquence : quand un podium est à gauche du centre, on voit son **côté droit** ; à droite du centre, son **côté gauche** ; et on voit toujours le **dessus** (caméra légèrement au-dessus). Comme un vrai objet qu'on dépasse en marchant.

La **forme du podium change avec l'époque** (§ 5) : table ronde en bois, socle hexagonal néon, gros pot en terre cuite, coupe flottante. Les formes rondes se font avec un ellipse (dessus) + un corps en SVG ou en `border-radius`, l'ombre au sol est une ellipse floue.

L'**objet** flotte au-dessus du podium, dans l'emplacement que la maquette montre en pointillés (« Votre objet ici »). Tant qu'une illustration n'existe pas, on affiche l'**emoji** de la fiche (SPEC.md § 9.2). L'objet **tourne lentement** (±32°) pour montrer son volume ; aucune rotation si `prefers-reduced-motion`.

---

## 4. Ambiance visuelle

**Mood :** une **illustration vectorielle « flat » à gros contours**, comme la maquette : aplats de couleurs franches, **contour sombre épais** (≈ 3 px à 1080p, couleur `#2b2233`) sur chaque forme, ombres portées simples en aplat (pas de flou réaliste), très peu de dégradés. Chaque salle est une **pièce vue de face** : mur du fond au centre, murs latéraux en biais, plafond en haut, sol en bas, point de fuite au centre.

**Ce qui est permis (et attendu) :**

- **Sol visible** (parquet, dalles, tapis) avec l'ombre du podium.
- **Mobilier de décor** de part et d'autre du podium, propre à l'époque (§ 5).
- **Vue extérieure** par une fenêtre, une verrière ou un mur ouvert (époques 3 et 4).
- **Boutons ← →** ronds en bas à gauche (§ 6.4), en plus du swipe.

**Ce qui reste interdit :**

- Un décor qui **passe devant le podium** ou cache la plaque.
- Des **cadres ou tableaux au mur juste derrière le podium** : l'emplacement de l'objet doit rester lisible.
- Des **images bitmap lourdes** ou de la vidéo : tout le décor est en CSS/SVG (éco-conception, SPEC.md § 2).

---

## 5. Les 4 époques (la pièce change tous les 10 ans)

Bornes inchangées (SPEC.md § 4) : **2006–2015, 2016–2025, 2026–2035, 2036–2046**. Les étiquettes de la maquette (« 2006 – 2016 »…) sont arrondies : l'étiquette affiche les bornes réelles.

| Époque | Années    | Nom de salle             | Pièce et décor (maquette)                                                                                                                                                                               | Podium                                                   | Couleur d'époque      |
| ------ | --------- | ------------------------ | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | -------------------------------------------------------- | --------------------- |
| 1      | 2006–2015 | **L'écran partout**      | Salon : murs latéraux orange, papier peint violet à motifs ronds, plafonnier crème, télé cathodique « AV 1 » sur meuble bois, lampadaire, tapis rond violet/orange, sol beige                           | Table ronde en bois (pied tonneau)                       | Prune `#8e3b6e`       |
| 2      | 2016–2025 | **Tout en réseau**       | Studio néon : murs violet nuit, panneaux acoustiques, tubes néon cyan et rose, ring light avec smartphone, cœur néon « like », casque VR sur caisson, sol en dalles sombres                             | Socle hexagonal sombre, liseré néon cyan, base néon rose | Cyan `#3fe0e0`        |
| 3      | 2026–2035 | **La ville qui cultive** | Serre urbaine : murs terre cuite, verrière en bois au plafond, grande baie sur la ville et le soleil, étagère de bacs potagers, panneau solaire sur pied, parquet clair                                 | Gros pot en terre cuite entouré de petites plantes       | Terre cuite `#b4532f` |
| 4      | 2036–2046 | **La Terre réparée**     | Salle blanche reprise par la nature : plafond éventré sur le ciel, mur gauche ouvert (briques) sur collines, éoliennes et panneaux solaires, lierre, grande plante en pot, fenêtre dorée, parquet clair | Coupe blanche flottante cerclée d'or, lierre             | Vert `#2f7a4a`        |

Palette de base par époque (à affiner à la pipette sur la maquette, tâche FND-03) :

| Époque | Mur du fond      | Murs latéraux | Sol       | Accent (néon / plante) | Texte sur fond clair    |
| ------ | ---------------- | ------------- | --------- | ---------------------- | ----------------------- |
| 1      | `#6b2d5c`        | `#d9702f`     | `#c9a27a` | `#e9a23b`              | `#2b2233`               |
| 2      | `#3a2f8f`        | `#2a2470`     | `#1c1a4a` | `#3fe0e0` / `#ff4fa0`  | `#ffffff` (fond sombre) |
| 3      | `#bfe6ea` (baie) | `#c8643a`     | `#d9a86a` | `#4f9a3e`              | `#2b2233`               |
| 4      | `#efe9dc`        | `#e6dfcf`     | `#d9a86a` | `#4a8a3c`              | `#2b2233`               |

**La malice de Kairo se lit aussi dans le décor** (SPEC.md § 4) : plus on avance, plus de petits détails « clochent » (écran qui grésille en époque 3, feuilles qui pixellisent en époque 4) ; en 2046 la prise de contrôle détourne la salle (§ 6.6). Jamais au point de gêner la lecture.

**Transition entre époques :** les 4 pièces sont superposées. La pièce suivante **apparaît en fondu** entre la dernière année d'une époque et la première de la suivante. Il n'y a pas de coupure : on traverse la frontière en marchant.

---

## 6. Éléments d'interface

Placement (maquette) : **étiquette d'époque en haut à gauche**, **cadran en haut à droite**, **boutons ← → en bas à gauche**, **Kairo et sa bulle en bas à droite**. Tous ces éléments sont **fixes** (ils ne défilent pas) et reprennent le style « sticker » : fond crème `#fbf6ea`, contour sombre épais, ombre dure décalée.

### 6.1 Étiquette d'époque (en haut à gauche)

Deux lignes empilées : un **bandeau** à la couleur de l'époque avec les années (« 2006 – 2015 », texte blanc gras), et en dessous un **cartouche crème** avec le nom de salle (« L'écran partout »). C'est aussi le **bouton du menu des années** (SPEC.md § 7) : un clic ou `M` déplie la grille des années de toutes les époques, l'année courante en surbrillance.

### 6.2 Cadran des époques (en haut à droite)

Un cadran rond en 4 quarts libellés **06 · 16 · 26 · 36**, avec une aiguille au centre. Le quart de l'époque courante est **rempli à sa couleur**, les autres sont crème. Chaque quart est un bouton : il fait voyager vers la première année de l'époque. Au changement d'époque, l'aiguille tourne (sans animation si `prefers-reduced-motion`).

Le compteur « DeLorean » de l'ancienne version n'est plus sur l'écran principal ; la tâche bonus MUS-13 peut le loger dans le panneau du menu.

### 6.3 Plaque du podium

Plaque **rectangulaire à coins arrondis** sur la face avant du podium : **année + nom de l'objet** en gras, **courte phrase** en dessous. Couleur selon l'époque, comme sur la maquette : **laiton** `#e9c46a` (époques 1 et 4), **cyan** `#3fe0e0` (époque 2), **crème** `#fbf6ea` (époque 3), toujours avec contour sombre. Les objets des années 2027+ portent la mention « objet imaginé ». Contraste texte / plaque ≥ 4,5:1.

### 6.4 Boutons ← → et indice

Deux **boutons ronds** crème à contour sombre en bas à gauche, flèche au centre : une année en arrière / en avant. Le bouton est grisé à 2006 et à 2046. Ils doublent le swipe et le clavier (accessibilité). L'indice « ← glisse pour avancer dans le temps → » s'affiche au-dessus d'eux et disparaît après la première interaction.

### 6.5 Kairo et sa bulle (en bas à droite)

Kairo (SPEC.md § 6) se tient **en bas à droite**, au niveau du sol. Sa **bulle** est à sa gauche : rectangle arrondi crème à contour sombre (contour **cyan** en époque 2), pointe vers Kairo, texte court (≤ 140 caractères). Sur la maquette, la bulle accueille le visiteur et présente la salle : c'est le ton de la malice 0 ; il évolue ensuite avec l'année.

### 6.6 Prise de contrôle (2046)

Pendant la finale (SPEC.md § 6), l'interface est « détournée » : couleurs d'accent virées au rouge, étiquette et cadran réécrits par Kairo. Aucun flash > 3/s, rien d'animé si `prefers-reduced-motion`, toujours sautable.

---

## 7. Interactions

| Geste                                       | Effet                                                |
| ------------------------------------------- | ---------------------------------------------------- |
| Glisser à gauche / droite (souris ou doigt) | Avancer / reculer dans le temps, avec inertie        |
| Molette, flèches ← → du clavier             | Une année à la fois                                  |
| Boutons ← → en bas à gauche                 | Une année à la fois                                  |
| Menu des années (étiquette, `M`)            | Saut direct vers une année (défilement rapide animé) |
| Quart du cadran                             | Saut vers la première année de l'époque              |
| Toucher / cliquer un podium                 | L'objet **saute** avec des étincelles ✦              |

**Fluidité :** la position réelle `x` rattrape la position cible `tx` avec un lissage (`x += (tx - x) * 0.11`). Pendant le glissement, l'objet **s'incline** légèrement selon la vitesse (`--v`), ce qui renforce la sensation de masse.

---

## 8. Architecture technique (pour modifier le code)

```
#stage
 ├─ #bg                  → 4 pièces (une par époque, resources/js/components/eras/era-N), opacité selon la position
 │    └─ vue extérieure (×0.2)  mur du fond (×0.5)  plafond + sol en perspective (×0.9)  mobilier (×0.8)
 ├─ .view  (perspective 3D)
 │    └─ .track (défile en translate3d(-x))
 │         └─ .sl × 41 (une salle par année, largeur 100vw)
 │              └─ .spot (faisceau)  .pod (podium de l'époque + plaque .fr + objet .ow)
 ├─ étiquette d'époque + menu des années   (haut gauche, components/year-menu)
 ├─ cadran des époques                     (haut droite)
 ├─ boutons ← → + indice                   (bas gauche)
 └─ Kairo + bulle                          (bas droite, components/mascot)
```

- **Unité de taille :** `--u = min(1vh, 2.2vw)`. Toutes les tailles (podium, texte, objet) sont des multiples de `--u`, pour que la scène garde les mêmes proportions sur ordinateur et mobile.
- **Données :** un tableau JS `D` de 41 entrées `["emoji", "Nom", "Phrase"]`, de 2006 à 2046. Pour changer un objet, modifier uniquement cette ligne.
- **Époque d'une année :** `Math.min(3, Math.floor(index / 10))` (la 4ᵉ époque compte 11 années : 2036 à 2046).
- **Optimisation :** seules les salles à ±3 années de l'année courante sont visibles (`visibility:hidden` pour les autres).

---

## 9. Typographie

La maquette utilise **une seule famille sans empattements**, ronde et grasse : on garde **Instrument Sans**, déjà chargée par l'application (éco-conception : une police, 3 graisses).

| Usage                                  | Police / graisse    |
| -------------------------------------- | ------------------- |
| Années (étiquette, plaque, cadran)     | Instrument Sans 600 |
| Noms de salle, titres d'objet          | Instrument Sans 600 |
| Textes (bulle, phrase de plaque, menu) | Instrument Sans 400 |

---

## 10. Règles pour une IA qui modifie ce projet

**À faire**

1. **Toujours conserver la différence de vitesse entre les calques** (voir tableau §2). C'est l'identité du projet.
2. Ajouter un nouvel élément de décor = lui choisir un **facteur de vitesse** cohérent avec sa distance supposée.
3. Garder le **podium en premier plan** (facteur 1.0) et visible jusqu'en bas de l'écran.
4. Respecter **la pièce, le mobilier, le podium et les couleurs de chaque époque** (§5, maquette) ; une nouvelle époque = une nouvelle pièce + un nouveau podium.
5. Garder le **style flat à gros contours** et le **style sticker** de l'interface (§4, §6).
6. Tester sur mobile (swipe tactile) et avec « réduire les animations » (les animations doivent pouvoir se couper).

**À ne pas faire**

- Ne pas faire passer de décor devant le podium, ni accrocher de cadre au mur juste derrière lui.
- Ne pas utiliser d'images bitmap lourdes ou de vidéo pour le décor (CSS/SVG uniquement).
- Ne pas faire bouger tous les calques à la même vitesse.
- Ne pas remplacer le swipe par un simple changement de page sans défilement.
- Ne pas casser la lisibilité de la plaque (contraste texte / laiton).

### 10.1 Anti « AI slop » : ne pas ressembler à un site généré par IA

Les sites produits par des IA se reconnaissent à leurs **choix par défaut** : la même police, le même
indigo, les mêmes cartes arrondies, les mêmes phrases creuses. Le jury le voit en deux secondes. Notre parade :
**chaque pixel vient de la maquette ou d'un choix écrit dans ce fichier**, jamais d'un réflexe de framework.

**Couleurs**

- **Interdit** : les couleurs Tailwind par défaut (`indigo-*`, `violet-*`, `purple-*`, `blue-500`, `slate-*`,
  `gray-*`…) et tout code hexadécimal inventé. **Seuls les jetons d'époque (§ 5, FND-03)** et les couleurs
  d'interface de ce fichier (`#2b2233`, `#fbf6ea`…) sont permis. Le violet du mur de l'époque 2 vient de la
  maquette : il reste un mur, jamais une couleur de bouton.
- **Interdit** : les dégradés violet → bleu, le **texte en dégradé**, les dégradés « aurore » en fond. Un
  dégradé n'existe que s'il est sur la maquette (ciel, lumière d'une fenêtre).
- **Interdit** : les halos lumineux (`glow`, `drop-shadow` coloré) hors des néons de l'époque 2, et le
  « mode sombre avec accents lumineux » par défaut.

**Formes et surfaces**

- **Interdit** : la carte générique `rounded-2xl` + `shadow-lg` floue + bordure grise fine. **À la place** :
  le style **sticker** (§ 6), contour `#2b2233` épais, **ombre dure décalée sans flou**, coins peu arrondis.
- **Interdit** : le verre dépoli (`backdrop-blur`, fonds semi-transparents flous).
- **Interdit** : les grilles de **trois cartes identiques** (icône + titre + 2 lignes), le « hero » centré
  avec badge-pilule au-dessus du titre, les sections empilées toutes au même gabarit. Le musée est une
  **pièce** : on place les choses dans le décor, pas dans des cartes.

**Typographie**

- **Une seule famille : Instrument Sans** (§ 9). **Interdit** : Inter, Roboto, Open Sans, Space Grotesk,
  Arial, `system-ui`, et toute police ajoutée « pour faire moderne ».
- **Interdit** : les petits sur-titres en capitales espacées (`uppercase tracking-widest`) au-dessus de chaque
  bloc, les titres géants vides de sens.

**Icônes et illustrations**

- **Interdit** : les **emojis comme icônes** (🚀 ✨ 💡 🎯), l'icône « étincelles » ✨ pour signaler l'IA,
  les pictos de bibliothèque posés tels quels sur fond pastel. **À la place** : des SVG dessinés dans le style
  du musée (aplats, gros contour), comme ART-01…05.
- **Interdit** : les illustrations « blob » abstraites, les personnages 3D en pâte à modeler, les images
  générées par IA en bitmap (et de toute façon pas de bitmap lourd, § 4).

**Mouvement**

- **Un seul grand mouvement porte le site : la parallaxe du couloir (§ 2).** Le reste reste sobre.
- **Interdit** : le fondu « fade-in-up » sur chaque élément au scroll, le zoom au survol de tout ce qui est
  cliquable, `animate-pulse` / `animate-bounce` décoratifs, les compteurs qui défilent. Une animation doit
  **dire quelque chose** (l'objet saute, Kairo réagit, la salle glitche) et se couper avec
  `prefers-reduced-motion`.

**Textes**

- **Interdit** : « Découvrez », « Plongez au cœur de », « Libérez la puissance », « révolutionnaire »,
  « sans effort », « en un clic », « l'avenir est là », les listes de trois adjectifs, les tirets cadratins
  en cascade, les fins de paragraphe en morale (« Parce que le futur, c'est maintenant. »).
- **À la place** : des phrases **concrètes et datées** (un fait, un chiffre sourcé, un nom), et la **voix de
  Kairo** (SPEC.md § 6) quand c'est lui qui parle.
- **Interdit** : les faux chiffres (« +10 000 visiteurs »), les faux témoignages, le texte de remplissage.

**Test anti-slop (à faire avant `done` sur toute tâche visuelle)**

1. Regarder l'écran et se demander : **ce composant pourrait-il apparaître sur n'importe quel autre site ?**
   Si oui, il n'est pas fini.
2. Comparer avec la maquette : chaque couleur, forme et police doit y avoir un équivalent ou une règle ici.
3. Lancer la recherche ci-dessous ; chaque résultat doit être justifié (sinon, corriger) :

```bash
grep -rnE "(indigo|violet|purple|slate|gray)-[0-9]+|bg-(gradient|linear)-to|bg-clip-text|backdrop-blur|shadow-(md|lg|xl|2xl)|rounded-(2xl|3xl)|animate-(pulse|bounce)|uppercase tracking-wid|Sparkles|[🚀✨💡🎯]|\bInter\b|Roboto|Space Grotesk" resources/js resources/css
```

---

## 11. Pistes d'évolution

- Remplacer les emojis par de vraies illustrations SVG dans le style de la maquette (ART-01…04).
- Ajouter du son : pas, ambiance par époque (coupé par défaut).
- Ajouter un lien partageable par année.

---

## 12. Le musée en terminal (curl)

Le défi « curl-moi ça » : `curl -sL https://<site>` sert le même musée en texte (SPEC.md § 9.4). Le jury lit
d'abord une **copie enregistrée de la sortie, où seules les couleurs sont rendues**, puis regarde les
animations en direct. Ces règles valent pour tous les écrans `App\Terminal\…` (refonte « curl joli », TRM-10).

### 12.1 Règles

- SPEC.md § 9.4 inchangée : **≤ 80 colonnes**, `text/plain; charset=utf-8`, **aucun `<`**, réponse < 10 s,
  `?nocolor` (ou `NO_COLOR`) = aucune séquence ESC.
- **Seulement des séquences SGR** (`ESC[…m`) : jamais d'effacement d'écran, de déplacement du curseur ni
  d'OSC (la copie du jury les afficherait en clair). `Canvas::render()` et `Canvas::sanitize()` retirent les
  autres ; `assertTerminalScreen()` échoue s'il en reste.
- **Couleurs = jetons de `App\Terminal\Theme`** (§ 12.2), jamais de code couleur écrit à la main :
  `$canvas->style($texte, 'bold fg:era1-on bg:era1')`. 256 couleurs par défaut, `?couleurs=16` pour le
  repli ANSI, `?nocolor` pour rien. Les anciens noms (`bold`, `dim`, `italic`, `underline`, `red`…) restent.
- **Ne jamais supposer la couleur du fond** (terminal clair ou sombre) : le texte courant garde la couleur
  par défaut du terminal ; la couleur va sur des **bandeaux** (fond **et** texte explicites, comme le
  bandeau d'époque § 6.1) et sur des **accents courts** (année, ♥, chemin à taper).
  Les teintes claires (`era2-accent`, `era3-accent2`, les plaques, `cream`) se lisent mal en texte sur un
  fond clair : en texte, posez-les sur un bandeau ou un fond explicite (vérifié à l'œil, TRM-10).
- **Glyphes sûrs uniquement** (§ 12.3) : ASCII, lettres françaises (Latin-1, Latin étendu A) et WGL4.
- Ce qui se répète s'efface (`dim`), ce qui change ressort (le chemin, l'année).
- Le terminal défile jusqu'à la fin : **le bas de l'écran est vu en premier** et doit suffire seul (où je
  suis, quoi taper ensuite).
- **Test anti-slop, version terminal** (§ 10.1) : « cet écran pourrait-il être la sortie de n'importe quel
  outil en ligne de commande ? » Si oui, il n'est pas fini.

### 12.2 Jetons de couleur (`App\Terminal\Theme`)

Chaque jeton reprend une couleur d'`eras.css` (un test le vérifie : le terminal ne peut plus dériver du
site). Indices 256 : plus proche voisin en CIELAB, ajusté pour que le texte `eraN-on` sur `eraN` reste
lisible (≥ 4,5:1) : **era2 = 17** (60 ne donnait que 3,5:1 au cyan), **era3 = 130** (173 trop clair sous le
blanc). Les indices 0–15 ne sont jamais utilisés en 256 couleurs : ils dépendent du thème du terminal.

| Jeton           | eras.css              | 256 | Repli 16        | Rôle                                         |
| --------------- | --------------------- | --- | --------------- | -------------------------------------------- |
| `ink`           | `#2b2233` (`--ink`)   | 235 | noir            | texte sur plaque ou bandeau clair            |
| `cream`         | `#fbf6ea` (`--cream`) | 255 | blanc vif       | fond de sticker, de bulle                    |
| `love`          | `#ff4fa0` (néon rose) | 205 | magenta vif     | le ♥ des votes                               |
| `alert`         | — rouge du terminal   | 31  | rouge (31 / 41) | prise de contrôle 2046, rien d'autre         |
| `era1`          | `#8e3b6e` prune       | 132 | magenta         | bandeau d'époque 1                           |
| `era1-on`       | `#ffffff`             | 231 | blanc vif       | texte du bandeau                             |
| `era1-accent`   | `#e9a23b`             | 215 | jaune           | accent (lampe, ambre)                        |
| `era1-accent2`  | `#e9a23b`             | 215 | jaune           | second accent                                |
| `era1-plaque`   | `#e9c46a` laiton      | 179 | jaune           | plaque                                       |
| `era1-pod-top`  | `#d9a56b`             | 180 | jaune vif       | dessus du podium                             |
| `era1-pod-body` | `#b9824f`             | 137 | jaune           | corps du podium                              |
| `era2`          | `#1c1a4a` nuit        | 17  | cyan            | bandeau d'époque 2                           |
| `era2-on`       | `#3fe0e0` cyan        | 44  | noir            | texte du bandeau (noir sur le cyan du repli) |
| `era2-accent`   | `#3fe0e0`             | 44  | cyan vif        | néon cyan                                    |
| `era2-accent2`  | `#ff4fa0`             | 205 | magenta vif     | néon rose                                    |
| `era2-plaque`   | `#3fe0e0`             | 44  | cyan            | plaque                                       |
| `era2-pod-top`  | `#2a2470`             | 61  | bleu vif        | dessus du socle                              |
| `era2-pod-body` | `#1c1a4a`             | 17  | bleu            | corps du socle                               |
| `era3`          | `#b4532f` terre cuite | 130 | jaune           | bandeau d'époque 3                           |
| `era3-on`       | `#ffffff`             | 231 | noir            | texte du bandeau (noir sur le jaune)         |
| `era3-accent`   | `#4f9a3e` plante      | 71  | vert            | plantes                                      |
| `era3-accent2`  | `#f2c94c` soleil      | 221 | jaune vif       | soleil                                       |
| `era3-plaque`   | `#fbf6ea` crème       | 255 | blanc vif       | plaque                                       |
| `era3-pod-top`  | `#d9703f`             | 173 | jaune vif       | bord du pot                                  |
| `era3-pod-body` | `#b4532f`             | 130 | jaune           | pot                                          |
| `era4`          | `#2f7a4a` vert        | 29  | vert            | bandeau d'époque 4                           |
| `era4-on`       | `#ffffff`             | 231 | noir            | texte du bandeau (noir sur le vert)          |
| `era4-accent`   | `#4a8a3c` lierre      | 71  | vert            | lierre                                       |
| `era4-accent2`  | `#e9c46a` or          | 179 | jaune           | cerclage d'or                                |
| `era4-plaque`   | `#e9c46a` laiton      | 179 | jaune           | plaque                                       |
| `era4-pod-top`  | `#fbf6ea`             | 255 | blanc vif       | coupe blanche                                |
| `era4-pod-body` | `#efe9dc`             | 254 | blanc           | pied de la coupe                             |

`alert` est la **seule couleur hors eras.css**, et c'est voulu : en 2046 ce n'est plus le musée qui parle
mais la machine, avec le rouge de **votre** terminal (SGR 31/41, même en 256 couleurs). `Theme::eraToken(3,
'plaque')` donne `era3-plaque`.

### 12.3 Glyphes

**Permis** : ASCII, Latin-1 et Latin étendu A (toutes les lettres françaises, `«` `»` `·` `°`), et WGL4,
présent dans toutes les polices à chasse fixe courantes : `─│┌┐└┘├┤┬┴┼ ═║╔╗╚╝╠╣╦╩╬ ▀▄█▌▐░▒▓ ■□▪▫▬ ▲►▼◄
●○◦◘◙◊ ♥♣♦♠ ☺☻☼♪ ←↑→↓ ≡ ⌂ • … – —`.

**Interdits** : coins arrondis `╭╮╰╯`, diagonales `╱╲╳`, `▸◆★✦☰` et **tout emoji** — vérifié : `☰` s'affiche
en carré vide avec Noto Sans Mono, et Courier New n'a ni `╭` ni `▸` ni `◆`.

Filet de sécurité (`Canvas::render()`, et `Canvas::sanitize()` pour les sorties streamées) : chaque glyphe
connu est remplacé par un équivalent de même largeur (`Canvas::GLYPH_REPLACEMENTS`) ; un emoji est retiré
avec l'espace qui le suit ; tout autre glyphe devient `?` (un par colonne) **et fait échouer
`assertTerminalScreen()`** : on corrige alors le texte ou la table.

| Interdit      | Devient   | Interdit | Devient | Interdit | Devient |
| ------------- | --------- | -------- | ------- | -------- | ------- |
| `╭ ╮ ╰ ╯`     | `┌ ┐ └ ┘` | `◆ ◇`    | `♦ ◊`   | `☰`     | `≡ `    |
| `╱ ╲ ╳`       | `/ \ X`   | `◉ ◕`    | `●`     | `⌨`      | `#`     |
| `▸ ▶`         | `►`       | `◎ ◯ ⏱`  | `○`     | `⚡`     | `! `    |
| `◂ ◀`         | `◄`       | `‿`      | `_`     | `✚ ⚖`    | `+ =`   |
| `★ ☆ ✦ ✿ ⚛ ☄` | `*`       | `∴`      | `:`     | `⛪`     | `⌂ `    |
| `☀ ❤`         | `☼ ♥`     | `︵`     | `^^`    | `ʳ ᵉ ₂`  | `r e 2` |

### 12.4 Anatomie d'un écran

Le terminal reprend la pièce du site (§ 6), de haut en bas :

```text
 2006 – 2015  L'écran partout                       [06|16|26|36]   ← bandeau d'époque + cadran
                                                                     (étiquette § 6.1, cadran § 6.2)
     vitrine-podium        │  2012 · CRISPR-Cas9                    ← podium de l'époque et plaque
     (dessin de l'objet)   │  Couper-coller l'ADN…                    côte à côte (§ 3.3, § 6.3)

    Texte de la fiche sur 72 colonnes, avec une marge de 4.           ← lecture

    Kairo ┌──────────────────────────────┐                            ← Kairo et sa bulle (§ 6.5)
          │ réplique de l'année          │
          └──────────────────────────────┘
 2006 ──────────●──────────────────────── 2046   ← 2011 · 2013 →     ← frise et navigation, vue
 curl -sL …/annee/2013    curl -sL …/plan                               en premier (bas de l'écran)
```

Pour regarder un écran : `curl -sL localhost:8000/plan`, avec `?couleurs=16` (repli) ou `?nocolor`, sur un
fond clair **et** un fond sombre.
