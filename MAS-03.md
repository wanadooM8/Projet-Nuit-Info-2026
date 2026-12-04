---
id: MAS-03
title: Malice progressive (2006 serviable → 2046 menaçante)
status: done
priority: P0
track: MAS
assignee: agent
deps: [MAS-01, MAS-02, CNT-05, ART-05]
files: [resources/js/features/mascot/malice.ts, resources/js/components/mascot/moods.ts]
owner: gabriel-claude-2
claimed_at: 2026-12-04 04:27
done_at: 2026-12-04 04:31
---

## Contexte
Le fil rouge demandé : la mascotte devient de plus en plus malicieuse au fil des années (SPEC.md §4, §6).

## À faire
- Niveau 0–5 selon l'année affichée (table `malice` d'eras.json) ⇒ humeur (`MascotArt`), corruption visuelle, choix du ton des répliques, variable CSS `--glitch`.
- Dès le niveau 3 : petits mensonges sur les objets, avoués plus tard (« …je plaisante. Quoique. »), jamais sur une aide ou un réglage.
- Les contrôles (réduire, muette, fréquence) restent TOUJOURS fonctionnels, à tous les niveaux.

## Fini quand
- [ ] Différence visible et lisible entre 2006, 2026 et 2045.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-03 21:20 — créée (découpage initial)
- 2026-12-04 04:27 — prise par gabriel-claude-2
- 2026-12-04 04:31 — terminée par gabriel-claude-2 (HEAD 7ce1642) — malice.ts (niveau via eras.json, corruption, --glitch + data-malice sur <html>, mensonges+aveux dès niveau 3 sur une salle paire sur deux), moods.ts (humeur par niveau, aide/erreurs plafonnées à sournois). Hors liste mais indispensable : engine.ts (MAS-02) ne marchait pas (clés de contexte 'museum:*' au lieu de 'room-entered', répliques en chaînes, {title} vide, jamais monté) → corrigé ; components/mascot/index.tsx monte le moteur (layout effect pour ne pas rater la 1re salle) et affiche MascotArt. SPEC § 9.5 : contrat --glitch/data-malice. Vérifié au navigateur 2006/2026/2044. Pas de first-visit (personne n'émet) : MAS-04/intro.
