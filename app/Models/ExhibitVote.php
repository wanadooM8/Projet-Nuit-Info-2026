<?php

namespace App\Models;

use Database\Factories\ExhibitVoteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Nombre de ♥ reçus par l'objet d'une année (partagé web + terminal).
 */
#[Fillable(['year', 'count'])]
class ExhibitVote extends Model
{
    /** @use HasFactory<ExhibitVoteFactory> */
    use HasFactory;

    /**
     * Totaux de votes, indexés par année (les années sans vote sont absentes).
     *
     * @return array<int, int>
     */
    public static function countsByYear(): array
    {
        return static::query()->pluck('count', 'year')->map(fn ($count): int => (int) $count)->all();
    }

    /**
     * Ajoute un vote de façon atomique et renvoie le nouveau total.
     */
    public static function cast(int $year): int
    {
        static::query()->insertOrIgnore([
            'year' => $year,
            'count' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        static::query()->where('year', $year)->increment('count');

        return (int) static::query()->where('year', $year)->value('count');
    }
}
