# design.md — Musée 2006–2046

> **⚠ Décision d'équipe (04/12) : la maquette [`docs/maquettes/les-4-salles.png`](docs/maquettes/les-4-salles.png)
> fait foi pour le visuel et remplace ce document là où ils divergent.**
>
> - **Ambiances des 4 époques** (maquette) : 1 « L'écran partout » (salon orange, papier peint violet, télé
>   cathodique), 2 « Tout en réseau » (salle néon violet/cyan, ring light, cœur néon), 3 « La ville qui cultive »
>   (serre, bacs potagers, panneau solaire, vue sur la ville), 4 « La Terre réparée » (salle envahie de plantes,
>   mur ouvert sur éoliennes et collines).
> - **Autorisés désormais** (interdits au § 4) : sol visible, fenêtres et vue extérieure, mobilier de décor de
>   part et d'autre du podium. Les podiums changent de forme selon l'époque (table bois, socle hexagonal néon,
>   pot de terre, coupe flottante) avec une plaque dorée « Objet n° … ».
> - **Inchangé** : les bornes des époques (2006–2015, 2016–2025, 2026–2035, 2036–2046, cf. SPEC.md § 4), la
>   parallaxe (§ 2) et le swipe (§ 7).
> - **Mascotte : Kairo reste celle de SPEC.md § 6** (malice croissante, prise de contrôle en 2046). Les robots
>   de la maquette ne montrent que son emplacement (en bas à droite) et la bulle de dialogue.
> - Les sections ci-dessous (§ 4, § 5, § 6) seront réécrites d'après la maquette ; en attendant, suivez
>   cet encadré.

> Ce document explique le design du projet à toute IA (ou personne) qui doit le reprendre, le modifier ou le prolonger. Il décrit l'intention, les règles visuelles et surtout **l'effet de profondeur (3D simulée dans une page 2D)**, qui est l'élément le plus important du projet.

---

## 1. Le projet en une phrase

Un **musée interactif de 41 salles**, une par année, de **2006 à 2046**. Chaque salle présente **un objet** sur un podium. Toutes les **10 ans**, l'époque change : l'ambiance, les murs et les couleurs sont différents.

On se déplace **en glissant (swipe) horizontalement**, comme si on marchait dans un couloir de musée.

Fichier de référence : `musee-v3.html` (un seul fichier HTML, sans dépendance, hors polices Google Fonts).

---

## 2. L'idée centrale : de la 3D avec des éléments 2D

> **Règle n°1 : la profondeur vient du fait que les calques ne bougent pas à la même vitesse.**

On ne construit pas un vrai monde 3D. On empile des **calques 2D** et on les déplace à des **vitesses différentes** quand l'utilisateur glisse. Le cerveau lit cette différence de vitesse comme de la **profondeur** : c'est l'effet de **parallaxe**, le même que celui d'une vitre de train où les poteaux proches filent vite et les montagnes lointaines avancent à peine.

### Schéma (vue de dessus, du plus loin au plus proche)

```
 LOIN   ──►  Plafond + néons      (bouge le PLUS vite en apparence, ×0.9)
             Mur (rayures/motifs) (bouge à ×0.5)
             Panneau bas du mur   (bouge à ×0.5)
             Faisceau de lumière  (suit le podium, légèrement derrière)
 PROCHE ──►  Podium + objet       (bouge à ×1.0, c'est la référence)
```

Quand on glisse de 100 px :

- le **podium** et l'objet se décalent de **100 px** ;
- le **mur** se décale d'environ **50 px** ;
- les **néons du plafond** se décalent de **90 px** (ils sont en perspective, donc ils « défilent » vite au-dessus de la tête).

Comme le fond bouge **moins** que le podium, le podium semble **détaché et devant** le mur. C'est ça, l'illusion.

### Tableau des vitesses (facteur appliqué au défilement `--x`)

| Calque                       | Facteur  | Rôle visuel                           |
| ---------------------------- | -------- | ------------------------------------- |
| Podium + objet + plaque      | **1.0**  | Premier plan, référence de vitesse    |
| Mur (motif de fond)          | **0.5**  | Plan intermédiaire                    |
| Panneau bas du mur (lambris) | **0.5**  | Même plan que le mur                  |
| Néons / lumières du plafond  | **0.9**  | Plafond en perspective, défile vite   |
| Vignettage (bords sombres)   | 0 (fixe) | Cadre l'image, renforce la profondeur |

La valeur de défilement `x` (en pixels) est écrite dans une variable CSS `--x`. Chaque calque l'utilise ainsi :

```css
background-position: calc(var(--x) * -0.5px) 0; /* mur : moitié de la vitesse */
```

**À retenir pour toute IA :** pour faire reculer un élément visuellement, on **réduit son facteur de vitesse**. Pour le rapprocher, on l'**augmente**. Ne jamais donner la même vitesse à tous les calques, sinon l'image paraît plate.

---

## 3. Les trois « astuces » 3D utilisées

### 3.1 Parallaxe des murs (2D pur)

Les murs, le lambris et le plafond sont des **fonds répétés** (`repeating-linear-gradient`, `linear-gradient`) dont la position bouge selon `--x` avec un facteur < 1. Aucun vrai 3D ici : seulement du déplacement différencié.

### 3.2 Plafond en fausse perspective

Une bande de néons rectangulaires est inclinée avec une transformation CSS :

```css
transform: perspective(220px) rotateX(-52deg); /* le bas de la bande « s'éloigne » */
```

Résultat : les lumières paraissent plus petites vers le mur du fond et plus grandes vers le haut de l'écran, comme dans une vraie salle vue de face.

### 3.3 Podiums en blocs 3D (CSS 3D, sans moteur 3D)

Chaque podium est un **cube fait de 4 faces** (avant, gauche, droite, dessus). Le conteneur a une perspective réelle :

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

Conséquence : quand un podium est à gauche du centre, on voit sa **face droite** ; à droite du centre, sa **face gauche** ; et on voit toujours le **dessus** (caméra légèrement au-dessus). Comme un vrai objet qu'on dépasse en marchant.

L'**objet** est un emoji (provisoire) **empilé en 7 copies** décalées en profondeur (`translateZ`), de plus en plus sombres vers l'arrière. Vu de côté, cela donne de l'**épaisseur** (effet « jouet en plastique / brique »). L'objet **tourne lentement sur lui-même** (±32°) pour montrer ce volume.

---

## 4. Ambiance visuelle

**Mood :** un musée **semi-3D façon Roblox, mais un peu plus réaliste** : formes simples et blocs, matières lisses « plastique », couleurs franches, ombres douces, plots (studs) sur le dessus des podiums.

**Ce qui est interdit / à éviter :**

- Pas de sol visible : le **podium sort directement du bas de l'écran**.
- Pas de cadres au mur derrière le podium.
- Pas de flèches de navigation à l'écran (on swipe).
- Pas de fond extérieur (ciel, collines) : on reste **toujours dans une salle de musée**.

---

## 5. Les 4 époques (ambiance qui change tous les 10 ans)

| Époque | Années    | Salle          | Mur                          | Podium                  | Lumière     |
| ------ | --------- | -------------- | ---------------------------- | ----------------------- | ----------- |
| 1      | 2006–2015 | Salon pop      | Rayures rose pastel / crème  | Blanc lavande           | Blanc chaud |
| 2      | 2016–2025 | Galerie bois   | Beige avec moulures          | Bois clair              | Blanc doux  |
| 3      | 2026–2035 | Néon bleu      | Bleu nuit + grille néon cyan | Bleu plastique brillant | Cyan        |
| 4      | 2036–2046 | Salle cosmique | Violet profond + étoiles     | Violet sombre           | Or          |

**Transition entre époques :** les 4 salles sont superposées. La salle suivante **apparaît en fondu** entre la dernière année d'une époque et la première de la suivante. Il n'y a pas de coupure : on traverse la frontière en marchant.

---

## 6. Éléments d'interface

### 6.1 Compteur d'année « DeLorean + réveil » (en haut à gauche)

Inspiré du tableau de bord de _Retour vers le futur_, avec une touche de **vieux réveil**.

- Boîtier noir avec bordure grise, **3 lignes** de chiffres lumineux :
    - rouge **DESTINATION TIME** : année affichée ;
    - vert **PRESENT TIME** : date du jour (fixe) ;
    - jaune **LAST TIME DEPARTED** : année visitée juste avant.
- Les chiffres ont un **fantôme « 8888 »** en transparence derrière (effet afficheur à segments éteints) et un halo lumineux.
- Les chiffres **sautent** brièvement quand l'année change.
- **Effet réveil :** deux **cloches chromées** sont posées sur le boîtier. Quand on change d'**époque**, elles **sonnent** (balancement) et le boîtier **tremble**.

### 6.2 Menu (à gauche, style animé)

Style **anime / sticker** : fond crème, **bordures épaisses** foncées, **ombres dures** décalées, boutons légèrement inclinés. Un bouton par époque (couleur différente) qui déplie la grille de ses années. L'année courante est en rose. Sur mobile, le menu se cache derrière un bouton ☰.

### 6.3 Plaque du podium

Plaque **dorée / laiton** sur la face avant : année, nom de l'objet, courte phrase. Police à empattements (musée). Les objets des années 2026+ sont marqués « objet imaginé ».

### 6.4 Indice

Petit texte « ← glisse pour avancer dans le temps → » qui disparaît après la première interaction.

---

## 7. Interactions

| Geste                                       | Effet                                                |
| ------------------------------------------- | ---------------------------------------------------- |
| Glisser à gauche / droite (souris ou doigt) | Avancer / reculer dans le temps, avec inertie        |
| Molette, flèches ← → du clavier             | Une année à la fois                                  |
| Menu                                        | Saut direct vers une année (défilement rapide animé) |
| Toucher / cliquer un podium                 | L'objet **saute** avec des étincelles ✦              |

**Fluidité :** la position réelle `x` rattrape la position cible `tx` avec un lissage (`x += (tx - x) * 0.11`). Pendant le glissement, l'objet **s'incline** légèrement selon la vitesse (`--v`), ce qui renforce la sensation de masse.

---

## 8. Architecture technique (pour modifier le code)

```
#stage
 ├─ #bg                  → 4 calques « .wl » (un par époque), opacité selon la position
 │    └─ .wb  (mur)  .lo (lambris)  .ce > i (plafond + néons)
 ├─ .view  (perspective 3D)
 │    └─ .track (défile en translate3d(-x))
 │         └─ .sl × 41 (une salle par année, largeur 100vw)
 │              └─ .spot (faisceau)  .pod (cube 3D : faces .le .ri .to .fr + objet .ow)
 ├─ .tm   (compteur DeLorean + cloches)
 ├─ .hint (indice)
 └─ .menu (menu animé) + #mt (bouton menu mobile)
```

- **Unité de taille :** `--u = min(1vh, 2.2vw)`. Toutes les tailles (podium, texte, objet) sont des multiples de `--u`, pour que la scène garde les mêmes proportions sur ordinateur et mobile.
- **Données :** un tableau JS `D` de 41 entrées `["emoji", "Nom", "Phrase"]`, de 2006 à 2046. Pour changer un objet, modifier uniquement cette ligne.
- **Époque d'une année :** `Math.min(3, Math.floor(index / 10))` (la 4ᵉ époque compte 11 années : 2036 à 2046).
- **Optimisation :** seules les salles à ±3 années de l'année courante sont visibles (`visibility:hidden` pour les autres).

---

## 9. Typographie

| Usage                 | Police          |
| --------------------- | --------------- |
| Chiffres du compteur  | Share Tech Mono |
| Titres du menu        | Dela Gothic One |
| Texte du menu, indice | Zen Maru Gothic |
| Plaques de musée      | Zen Old Mincho  |

---

## 10. Règles pour une IA qui modifie ce projet

**À faire**

1. **Toujours conserver la différence de vitesse entre les calques** (voir tableau §2). C'est l'identité du projet.
2. Ajouter un nouvel élément de décor = lui choisir un **facteur de vitesse** cohérent avec sa distance supposée.
3. Garder le **podium en premier plan** (facteur 1.0) et visible jusqu'en bas de l'écran.
4. Respecter les **couleurs et l'ambiance de chaque époque** (§5) ; une nouvelle époque = un nouveau calque `.wl` + une palette de podium.
5. Garder le **style anime** du menu et le **style DeLorean** du compteur.
6. Tester sur mobile (swipe tactile) et avec « réduire les animations » (les animations doivent pouvoir se couper).

**À ne pas faire**

- Ne pas remettre de flèches, de cadres au mur, de sol visible ou de décor extérieur.
- Ne pas faire bouger tous les calques à la même vitesse.
- Ne pas remplacer le swipe par un simple changement de page sans défilement.
- Ne pas casser la lisibilité de la plaque (contraste texte / laiton).

---

## 11. Pistes d'évolution

- Remplacer les emojis par de vraies illustrations ou de vrais modèles semi-3D.
- Ajouter du décor propre à chaque époque (lampes, plantes en blocs, portes de salle).
- Ajouter du son : cloche des réveils, pas, ambiance par époque.
- Ajouter un lien partageable par année.
