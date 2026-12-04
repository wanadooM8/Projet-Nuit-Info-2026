---
id: OPS-06
title: README de rendu (jury + défis)
status: done
priority: P1
track: OPS
assignee: agent
deps: [OPS-02]
files: [README.md]
owner: gabriel-claude-2
claimed_at: 2026-12-04 04:42
done_at: 2026-12-04 04:44
---

## Contexte
Le jury de chaque défi doit trouver en 30 secondes comment tester ce qui le concerne.

## À faire
- Créer `README.md` : pitch, URL, captures, stack, et une section par défi (commandes curl, réglages et mode Clippy de la mascotte, casino + composante IA, fiches caméléon, skill GreenSkill), équipe, crédits et licences.

## Fini quand
- [ ] README relu par un humain (`note`).
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-03 21:20 — créée (découpage initial)
- 2026-12-04 04:13 — gabriel : Ajouter une section « Usage de l'IA » qui déclare les agents de code (Claude Code, Antigravity) et l'IA de Kairo (SPEC § 10). Casino en pause : ne pas le présenter au jury CGI comme livré.
- 2026-12-04 04:15 — gabriel : Mise à jour : pas d'IA générative dans le site (SPEC § 10). La section « Usage de l'IA » déclare seulement les agents de code utilisés pendant le développement.
- 2026-12-04 04:42 — prise par gabriel-claude-2
- 2026-12-04 04:44 — terminée par gabriel-claude-2 (HEAD 843ba71) — README.md créé. À RELIRE PAR UN HUMAIN (HUM-05) : liste de l'équipe tirée des auteurs git (à corriger), sections Boutique/GreenSkill marquées « état au moment du rendu » à compléter selon SHP/GRN, casino déclaré en pause, usage de l'IA = agents de code seulement. Pas de capture d'écran réelle : la maquette sert d'illustration, ajouter une capture du site si possible.
