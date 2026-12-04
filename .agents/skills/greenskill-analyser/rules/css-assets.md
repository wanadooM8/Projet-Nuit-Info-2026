# CSS, animations et ressources

## C1 · Animer des propriétés qui recalculent la mise en page (moyen)

- **Détecter** : `grep -rnE "transition:.*(width|height|top|left|margin|padding)|@keyframes" resources/`
  puis lire les propriétés animées.
- **Pourquoi** : `width`, `top`, `margin`… forcent layout + paint à chaque image.
- **Correctif** : animer `transform` et `opacity` uniquement (composition GPU).

## C2 · `will-change` abusif (faible à moyen)

- **Détecter** : `grep -rn "will-change" resources/`.
- **Pourquoi** : chaque élément devient un calque : mémoire GPU.
- **Correctif** : le réserver aux éléments réellement animés en continu (piste du couloir), jamais sur des listes.

## C3 · Animations infinies (moyen)

- **Détecter** : `grep -rnE "infinite|animate-(spin|pulse|bounce|ping)" resources/`.
- **Pourquoi** : repaint permanent, même quand personne ne regarde.
- **Correctif** : animation déclenchée par une action, ou arrêtée hors écran ; toujours coupée sous
  `@media (prefers-reduced-motion: reduce)`.

## C4 · Images et SVG lourds (moyen à élevé)

- **Détecter** : `find public -type f \( -name "*.png" -o -name "*.jpg" -o -name "*.svg" \) -size +20k`,
  et dans les SVG : `metadata`, `sodipodi`, `inkscape`, chemins à décimales longues.
- **Pourquoi** : octets transférés à chaque visite (et énergie réseau).
- **Correctif** : SVG simplifié (peu de points, entiers, pas de métadonnées d'éditeur), décor en CSS, pas de
  bitmap pour ce qui se dessine ; `loading="lazy"` hors écran.

## C5 · Polices (moyen)

- **Détecter** : nombre de familles et de graisses chargées (`fonts.bunny.net`, `@font-face`, `<link … font`).
- **Correctif** : une famille, 2–3 graisses, `font-display: swap`, sous-ensemble latin.

## C6 · CSS mort (faible)

- **Détecter** : classes définies dans un `.css` et absentes de tout `.tsx` (`grep -rn "nom-de-classe" resources/js`).
- **Correctif** : supprimer.
