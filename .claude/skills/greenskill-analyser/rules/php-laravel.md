# PHP / Laravel

## P1 · Requêtes N+1 (élevé)

- **Détecter** : `grep -rnE "foreach|->map\(|->each\(" app/ | …` puis chercher dans la boucle un accès à une
  relation (`$x->relation`, `->relation()->`) ou une requête (`::query()`, `::where`, `DB::`).
- **Pourquoi** : 1 requête par élément au lieu d'une seule : temps BDD × n, connexions, CPU.
- **Correctif** : charger avant la boucle (`with('relation')`, `whereIn`, `pluck('count', 'year')`).

```php
// Avant : 41 requêtes
foreach ($years as $year) { $votes[$year] = ExhibitVote::where('year', $year)->value('count'); }
// Après : 1 requête
$votes = ExhibitVote::query()->pluck('count', 'year');
```

## P2 · Appels HTTP ou fichiers relus dans une boucle ou à chaque requête (élevé)

- **Détecter** : `grep -rnE "Http::|file_get_contents|File::get|json_decode\(file" app/`.
- **Pourquoi** : E/S disque ou réseau répétées pour une donnée qui ne change pas entre deux requêtes.
- **Correctif** : mémoïser dans l'objet (propriété tableau, singleton du conteneur) et/ou
  `Cache::rememberForever` invalidé au déploiement. Ex. `ExhibitRepository` garde ses fiches lues en mémoire.

## P3 · Collections chargées en entier (moyen)

- **Détecter** : `->get()` / `::all()` suivis de `->count()`, `->first()`, `->filter()`, `->sum()`.
- **Pourquoi** : hydrate tous les modèles en mémoire pour un seul nombre.
- **Correctif** : `->count()`, `->exists()`, `->sum('col')` côté SQL ; `->select([...])` ; `->lazy()`/`chunk()` pour
  les gros volumes.

## P4 · Écritures inutiles (moyen)

- **Détecter** : `session()->put`, `->save()` ou `update()` à chaque GET ; `grep -rn "session(" app/Http`.
- **Pourquoi** : écriture disque/BDD (et cookie renvoyé) à chaque page vue.
- **Correctif** : n'écrire que si la valeur change (`if ($old !== $new)`), éviter la session pour les clients
  sans état (ex. `curl`), regrouper les écritures (incrément atomique `increment()`).

## P5 · Calcul répété dans les props Inertia (faible à moyen)

- **Détecter** : `inertia('…', [ … ])` qui recalcule de gros tableaux non utilisés par la page.
- **Correctif** : n'envoyer que les champs lus par le composant ; `Inertia::defer()` / `Inertia::optional()`
  pour ce qui n'est pas affiché tout de suite.
