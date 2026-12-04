---
id: FND-03
title: Thèmes des 4 époques (design tokens CSS + Tailwind, d'après design.md)
status: done
priority: P1
track: FND
assignee: agent
deps: []
files: [resources/css]
owner: ethan-claude-2
claimed_at: 2026-12-04 04:29
done_at: 2026-12-04 04:39
---

## Contexte
Palettes et ambiance de chaque époque : design.md §4, §5 et §9 (fait loi). Décors, podiums, mascotte et boutique consomment ces variables. Activer le skill tailwindcss-development.

## À faire
- `resources/css/eras.css` importé dans `app.css` : variables sous `[data-era="1"]`…`[data-era="4"]` reprenant design.md §5 (mur, motif, lambris, podium, lumière) + couleurs de texte/accent pour l'interface.
- Polices de design.md §9 (Share Tech Mono, Dela Gothic One, Zen Maru Gothic, Zen Old Mincho), chargées avec `display=swap` et uniquement les graisses utiles (éco).
- Exposer dans Tailwind v4 (`@theme` ⇒ `bg-era-wall`, `text-era-accent`…).
- Variable `--glitch` (0 → 1) et classe `.era-glitch` pour la corruption de la mascotte en fin d'époque 4.
- Contrastes AA vérifiés pour le texte de chaque époque (plaque laiton comprise).

## Fini quand
- [ ] Les 4 thèmes existent, documentés en tête de fichier.
- [ ] Ratios de contraste notés dans le journal.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-03 21:20 — créée (découpage initial)
- 2026-12-04 03:30 — ethan-claude-1 : ⚠ Visuel changé (FND-04, 04/12) : suivre la maquette docs/maquettes/les-4-salles.png et design.md réécrit §5 (palettes par époque, couleur d'époque, plaques laiton/cyan/crème) et §9 : une seule police, Instrument Sans (déjà chargée), plus Share Tech Mono/Dela Gothic/Zen.
- 2026-12-04 04:29 — prise par ethan-claude-2
- 2026-12-04 04:39 — terminée par ethan-claude-2 (HEAD 04a47ee) — resources/css/eras.css importé dans app.css : jetons --era-* (color, on-color, strong, wall, wall-pattern, side, ceiling, floor, panel, accent, accent-2, pod-top/body, light, plaque, plaque-text, text, bubble-border) sous [data-era=1..4], documentés en tête. Tailwind : bg-era-wall, text-era-accent, bg-era-plaque, text-era-strong, ink, cream… (@theme inline). --glitch (0→1) + .era-glitch (teinte + tremblement 1,7/s, coupé en reduced-motion). Contrastes AA : ink/crème 14,12 ; plaques laiton 9,11 / cyan 9,39 / crème 14,12 ; bandeaux prune 7,00 / cyan-sur-nuit 9,99 (époque 2 = bandeau sombre texte cyan, comme la maquette) / terre 4,98 / vert 5,25 ; couleur d'époque sur crème ≥ 4,62. Police : Instrument Sans déjà chargée (400/500/600, design.md §9), rien ajouté. Reste : backdrop.css et corridor.css gardent leurs couleurs en dur — MUS-03..06 peuvent passer à var(--era-*).
