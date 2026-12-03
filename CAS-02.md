---
id: CAS-02
title: « Vrai ou Bluff ? » : parier contre Kairo-croupier
status: blocked
priority: P1
track: CAS
assignee: agent
deps: [CAS-01, FND-01]
files: [app/Casino/TrueOrBluff, app/Http/Controllers/Casino/CasinoController.php, resources/js/pages/casino/index.tsx, resources/js/components/casino, tests/Feature/Casino/TrueOrBluffTest.php]
owner: equipe
claimed_at:
done_at:
---

## Contexte
Défi CGI : mécanique casino + IA, intégrée et utile (« une machine à sous dans un coin ne suffira pas »). Kairo présente une affirmation sur un objet ; le visiteur mise sur VRAI ou BLUFF. Plus l'année est tardive, plus l'IA bluffe, et bluffe bien ⇒ message : garder l'esprit critique face aux IA.

## À faire
- Contrôleur `CasinoController` (routes `casino.index`, `casino.play`) et page `casino/index`.
- Tirage : affirmation vraie (tirée de la fiche) ou bluff (`mascot.bluff` des fiches ; généré par `MascotBrain` de CAS-04 s'il existe, sinon pré-écrit). Probabilité de bluff = f(malice de l'année choisie).
- Révélation pédagogique : explication + lien vers la salle de l'objet ; gains/pertes de jetons ; émet `app:success {kind: 'casino-win'}` / `casino:lose`.
- Pas d'argent réel, pas de mécanique addictive truquée (pas de faux « presque gagné »).
- Tests feature : mise, solde insuffisant, gain, perte.

## Fini quand
- [ ] Une partie complète se joue au clavier ; la composante IA est expliquée dans la note du `done`.
- [ ] Définition de « fini » commune (tasks/README.md, étape 6) et code intégré sur master.

## Journal
- 2026-12-03 21:20 — créée (découpage initial)
- 2026-12-03 21:46 — BLOQUÉE par equipe — casino mis de côté pour l'instant (unblock pour le relancer)
