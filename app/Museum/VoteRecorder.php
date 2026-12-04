<?php

namespace App\Museum;

use App\Models\ExhibitVote;
use Illuminate\Contracts\Session\Session;

/**
 * Le vote ♥ d'un visiteur, commun au web, au curl classique et à la visite live : un vote par
 * session et par année, sur le même compteur (`ExhibitVote`).
 */
final class VoteRecorder
{
    public const SESSION_KEY = 'voted_years';

    /**
     * Années déjà votées par ce visiteur.
     *
     * @return list<int>
     */
    public function votedYears(Session $session): array
    {
        return array_values(array_map('intval', (array) $session->get(self::SESSION_KEY, [])));
    }

    public function hasVoted(Session $session, int $year): bool
    {
        return in_array($year, $this->votedYears($session), true);
    }

    /**
     * Compte le vote s'il n'a pas déjà été fait par ce visiteur ; renvoie le total de l'année.
     *
     * @return array{count: int, alreadyVoted: bool}
     */
    public function record(Session $session, int $year): array
    {
        if ($this->hasVoted($session, $year)) {
            return ['count' => $this->count($year), 'alreadyVoted' => true];
        }

        $count = ExhibitVote::cast($year);
        $session->push(self::SESSION_KEY, $year);

        return ['count' => $count, 'alreadyVoted' => false];
    }

    public function count(int $year): int
    {
        return (int) (ExhibitVote::query()->where('year', $year)->value('count') ?? 0);
    }
}
