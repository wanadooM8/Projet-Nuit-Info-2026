---
id: FND-03
title: Thèmes des 4 ères (design tokens CSS + Tailwind)
status: todo
priority: P1
track: FND
assignee: agent
deps: []
files: [resources/css]
owner:
claimed_at:
done_at:
---

## Contexte
Identité visuelle de chaque ère (DESIGN.md §4). Décors, mascotte, boutique et casino consomment ces variables. Activer le skill tailwindcss-development.

## À faire
- `resources/css/eras.css` importé dans `app.css` : variables sous `[data-era="1"]`…`[data-era="4"]` (fond, surface, texte, accent, bordure, rayons, ombres, polices titres/texte, effets).
- Exposer dans Tailwind v4 (`@theme` ⇒ `bg-era-surface`, `text-era-accent`…).
- Effets signature : ère I glossy/reflets ; II flat + néon ; III organique (verts, arrondis, grain léger) ; IV chrome + scanlines, classe `.era-glitch` dont l'intensité suit `--glitch` (0 → 1).
- Contrastes AA vérifiés pour chaque ère ; polices système ou ≤ 2 woff2 sous-ensemblées.
- Transition douce quand `data-era` change, désactivée si `prefers-reduced-motion`.

## Fini quand
- [ ] Les 4 thèmes existent et sont documentés en tête de fichier.
- [ ] Couples de couleurs et ratios de contraste notés dans le journal.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-03 21:20 — créée (découpage initial)
