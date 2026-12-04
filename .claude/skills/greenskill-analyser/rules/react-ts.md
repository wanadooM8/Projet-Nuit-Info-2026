# React / TypeScript

## R1 · Re-rendus inutiles (moyen)

- **Détecter** : `setState` appelé à chaque image (dans un rAF, `scroll`, `pointermove`) ;
  `grep -rnE "requestAnimationFrame|addEventListener\('(scroll|pointermove|mousemove)" resources/js`.
- **Pourquoi** : tout l'arbre du composant est recalculé 60 fois par seconde.
- **Correctif** : écrire directement le style ou une variable CSS (`node.style.setProperty('--x', …)`), garder
  la valeur dans un `useRef`, ne `setState` qu'au changement d'état réel (nouvelle salle, pas nouveau pixel).

## R2 · Listeners de défilement non passifs (moyen)

- **Détecter** : `addEventListener('(wheel|touchstart|touchmove|scroll)'` sans `{ passive: true }`.
- **Pourquoi** : le navigateur attend le JS avant de faire défiler : saccades et CPU.
- **Correctif** : `{ passive: true }` sauf si `preventDefault()` est indispensable.

## R3 · Boucle `requestAnimationFrame` jamais arrêtée (élevé)

- **Détecter** : `requestAnimationFrame(` dont le callback se relance sans condition.
- **Pourquoi** : CPU/GPU occupés en permanence, batterie vidée, même onglet caché sur certains appareils.
- **Correctif** : ne relancer que tant que la cible n'est pas atteinte ; s'arrêter si `document.hidden` ;
  `cancelAnimationFrame` au démontage. (Le couloir `use-corridor.ts` le fait : modèle à suivre.)

## R4 · Timers et abonnements non nettoyés (moyen)

- **Détecter** : `setInterval|setTimeout|addEventListener|on\(` dans un `useEffect` sans `return () => …`.
- **Pourquoi** : fuites mémoire et callbacks qui tournent après navigation (Inertia ne recharge pas la page).
- **Correctif** : renvoyer la fonction de nettoyage (`clearInterval`, `removeEventListener`, désabonnement).

## R5 · Gros JSON importé ou passé en props (moyen)

- **Détecter** : `import … from '…\.json'` dans un composant chargé partout ; props Inertia de plusieurs dizaines de Ko.
- **Pourquoi** : poids du bundle initial, parsing, mémoire.
- **Correctif** : n'importer que dans le composant qui en a besoin (chunk séparé), `import()` dynamique,
  ou servir la donnée par le serveur au moment utile.

## R6 · Rendu de tout au lieu du visible (moyen)

- **Détecter** : `.map(` sur une longue liste qui rend des éléments lourds hors écran.
- **Correctif** : ne rendre que la fenêtre utile (le couloir ne rend que ±3 salles autour de l'année courante),
  `loading="lazy"` sur les images, `content-visibility: auto` en CSS.
