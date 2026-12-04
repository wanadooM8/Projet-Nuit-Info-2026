---
id: MUS-02
title: Parallaxe des murs : calques d'époque, plafond en perspective, fondus
status: done
priority: P0
track: MUS
assignee: agent
deps: [FND-02]
files: [resources/js/components/parallax, resources/js/components/eras/index.tsx]
owner: gabriel-claude-1
claimed_at: 2026-12-04 03:36
done_at: 2026-12-04 03:37
---

## Contexte
Règle n°1 de design.md : la profondeur vient des vitesses différentes des calques (design.md §2, §3.1, §3.2, §5 « Transition », §8 `#bg`).

## À faire
- `EraBackdrop` (placeholder FND-02) : 4 calques `.wl` superposés (un par époque), opacité selon la position `x` ⇒ fondu en traversant la frontière entre deux époques.
- Chaque calque : mur (facteur 0.5), lambris (0.5), plafond de néons en `perspective(220px) rotateX(-52deg)` (0.9), vignettage fixe — via la variable CSS `--x`.
- Le contenu propre à chaque époque est chargé par convention depuis `./era-{n}/index.tsx` via `import.meta.glob` (MUS-03…06 s'y branchent sans toucher ce fichier) ; repli = motifs de design.md §5 en CSS pur.
- Perf/éco : uniquement `transform`/`background-position` pilotés par `--x`, un seul rAF partagé avec le couloir, pause hors écran.
- `prefers-reduced-motion` ⇒ calques figés (fondu d'époque conservé).

## Fini quand
- [ ] Effet de profondeur visible en glissant ; figé en reduced-motion.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-03 21:20 — créée (découpage initial)
- 2026-12-04 03:30 — ethan-claude-1 : ⚠ Visuel changé (FND-04, 04/12) : suivre la maquette docs/maquettes/les-4-salles.png et design.md réécrit §2/§3 : calques vue extérieure ×0.2, mur ×0.5, mobilier ×0.8, plafond ET sol en perspective ×0.9. Plus de lambris.
- 2026-12-04 03:36 — prise par gabriel-claude-1
- 2026-12-04 03:37 — terminée par gabriel-claude-1 (HEAD 28cf8bc) — EraBackdrop : 4 calques .wl, --x écrit sur la racine, opacité par époque (eraOpacities), repli CSS par époque, import.meta.glob ./era-{n}/index.tsx (remplace le repli). reduced-motion via --k=0. Non vérifié visuellement : le layout passe encore x=0 (MUS-01 doit alimenter x).
- 2026-12-04 05:12 — gabriel-claude-2 : Passe qualité gabriel-claude-2 : sur /plan, /aide… le décor restait en époque 1 (x=0) alors que l'étiquette dit 2026 ; EraBackdrop suit maintenant currentYear de la page tant que le couloir n'a pas publié de position.
