# Réseau et cache

## N1 · Polling (élevé)

- **Détecter** : `grep -rnE "setInterval|usePoll|router\.reload" resources/js`.
- **Pourquoi** : une requête toutes les n secondes par visiteur, même onglet caché.
- **Correctif** : recharger sur événement (après une action), allonger l'intervalle, suspendre si `document.hidden`.

## N2 · Requêtes en double ou en cascade (moyen)

- **Détecter** : plusieurs `fetch`/`router.visit`/`useHttp` déclenchés par le même rendu ; requêtes dans un
  `useEffect` sans dépendances stables.
- **Correctif** : une seule requête, résultats partagés ; données déjà dans les props Inertia plutôt que refetch.

## N3 · Absence de cache HTTP (élevé pour les fichiers statiques)

- **Détecter** : `curl -sI <url>/build/assets/<fichier>` sans `Cache-Control: max-age` long ; réponses
  identiques recalculées à chaque requête.
- **Pourquoi** : le navigateur retélécharge ce qui n'a pas changé.
- **Correctif** : fichiers versionnés (`public/build`, noms hachés par Vite) servis avec `Cache-Control:
  public, max-age=31536000, immutable` ; `ETag`/`Last-Modified` sur les pages stables. Pour les réponses
  qui dépendent du client (texte pour `curl`, HTML pour le navigateur), garder `Vary: User-Agent, Accept`.

## N4 · Charger ce qui ne sert pas encore (moyen)

- **Détecter** : `import` statiques de pages ou de gros composants dans le point d'entrée ; prefetch agressif.
- **Correctif** : découpage par page (Inertia le fait par défaut avec `import.meta.glob`), `lazy()` pour les
  composants rares (finale, boutique), prefetch seulement au survol.
