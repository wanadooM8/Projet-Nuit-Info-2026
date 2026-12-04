<?php

namespace App\Terminal\Live;

use App\Museum\ExhibitRepository;
use App\Terminal\Ui\Kairo;
use App\Terminal\Ui\Timeline;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Throwable;

/**
 * Ce que le visiteur tape après `:` (`POST /live/commande`, champ `q`), sans IA : des règles.
 *
 * - Navigation, renvoyée en redirection 303 : `2031` ou `aller 2031`, `plan`, `aide`, `quitter`, et les
 *   lettres seules `m`, `?`, `q`.
 * - `ls` : les salles de l'époque, façon `ls -l`. `cat kairo.txt` : le journal de Kairo, avec un indice à
 *   demi-mot pour les 3 questions de la finale (l'époque et la somme des chiffres de leurs années).
 * - `konami` ; sinon une réplique de `terminal.chat.<sujet>` choisie par mots-clés, ou `terminal.chat.repli`.
 *   Toute phrase reçoit une réponse, jamais une erreur.
 */
final class CommandInterpreter
{
    /**
     * Mots-clés (sans accents, en minuscules) de chaque sujet de `terminal.chat`.
     *
     * @var array<string, list<string>>
     */
    private const TOPICS = [
        'bonjour' => ['bonjour', 'salut', 'coucou', 'hello', 'bonsoir', 'hey', 'yo'],
        'merci' => ['merci', 'thanks', 'cool', 'super', 'genial', 'bravo'],
        'vexe' => ['nul', 'nulle', 'idiot', 'bete', 'stupide', 'mechant', 'deteste'],
        'perdu' => ['perdu', 'help', 'comment', 'bloque', 'sortir', 'sortie'],
        'futur' => ['2046', 'futur', 'fin', 'finale', 'pacte', 'avenir'],
        'ia' => ['ia', 'intelligence', 'robot', 'machine', 'chatgpt', 'algorithme'],
        'musee' => ['musee', 'salle', 'salles', 'objet', 'objets', 'collection', 'reussite'],
        'qui' => ['qui', 'kairo', 'toi', 'nom'],
    ];

    public function __construct(private readonly ExhibitRepository $exhibits) {}

    /**
     * @return array{redirect: string}|array{lines: list<string>, kairo: string, malice: int}
     */
    public function interpret(string $input, string $from): array
    {
        $year = self::yearOf($from) ?? Timeline::ARRIVAL_YEAR;
        $malice = $this->exhibits->maliceFor($year);
        $command = Str::lower(trim(preg_replace('/\s+/u', ' ', $input) ?? ''));
        $words = preg_split('/[^a-z0-9]+/', Str::ascii($command), flags: PREG_SPLIT_NO_EMPTY) ?: [];

        if ($command === '') {
            return $this->reply($malice, 'Tu n\'as rien tapé. Essaie 2031, plan, ls ou aide.');
        }

        if (preg_match('/^(?:(?:aller|va|vers|salle)\s+(?:en\s+|a\s+|à\s+)?)?(\d{4})$/u', $command, $match) === 1) {
            return $this->travel((int) $match[1], $malice);
        }

        $navigation = match ($command) {
            'm', 'plan', 'carte' => "/live/plan/{$year}",
            '?', 'h', 'aide', 'help' => '/live/aide',
            'q', 'quitter', 'quit', 'exit', 'au revoir', 'bye' => '/live/au-revoir',
            default => null,
        };

        if ($navigation !== null) {
            return ['redirect' => $navigation];
        }

        if (mb_strlen($command) === 1) {
            return $this->reply($malice, "La touche « {$command} » s'utilise directement, sans « : ». Les touches sont en bas de l'écran.");
        }

        return match (true) {
            in_array($command, ['ls', 'ls -l', 'ls -la', 'dir', 'll'], true) => $this->reply($malice,
                'Voici les salles de cette époque. Tape une année pour y aller.',
                $this->listing($year),
            ),
            in_array($command, ['cat kairo.txt', 'cat kairo', 'kairo.txt', 'less kairo.txt', 'more kairo.txt'], true) => $this->reply($malice,
                $malice >= 3 ? 'Tu lis mon journal ? Il ne te servira à rien. Enfin… presque.' : 'Mon journal ! Bon, puisque tu l\'as trouvé, garde-le pour 2046.',
                $this->journal(),
            ),
            str_starts_with($command, 'cat ') => $this->reply($malice,
                'Ce fichier n\'existe pas. Mon journal, lui, s\'appelle kairo.txt.',
                ['cat: '.Str::limit(substr($command, 4), 40).': Aucun fichier ou dossier de ce nom'],
            ),
            $command === 'konami' => $this->reply($malice, Kairo::line('terminal.chat.konami', $malice) ?? 'Le code Konami ! Je t\'ai vu.'),
            in_array($command, ['voter', 'vote', 'like'], true) => $this->reply($malice,
                Route::has('live.vote') ? 'Pour voter, entre dans une salle et appuie sur v.' : 'Le vote ♥ se fait depuis une salle : regarde sa barre de touches.',
            ),
            default => $this->reply($malice, $this->chat($words, $malice, $input)),
        };
    }

    /**
     * @return array{redirect: string}|array{lines: list<string>, kairo: string, malice: int}
     */
    private function travel(int $year, int $malice): array
    {
        if ($year < ExhibitRepository::MIN_YEAR || $year > ExhibitRepository::MAX_YEAR) {
            return $this->reply($malice, "Pas de salle {$year} : le musée va de ".ExhibitRepository::MIN_YEAR.' à '.ExhibitRepository::MAX_YEAR.'.');
        }

        return ['redirect' => Route::has('live.year') ? "/live/annee/{$year}" : "/live/plan/{$year}"];
    }

    /**
     * @param  list<string>  $lines
     * @return array{lines: list<string>, kairo: string, malice: int}
     */
    private function reply(int $malice, string $kairo, array $lines = []): array
    {
        return ['lines' => $lines, 'kairo' => $kairo, 'malice' => $malice];
    }

    /**
     * @param  list<string>  $words
     */
    private function chat(array $words, int $malice, string $input): string
    {
        foreach (self::TOPICS as $topic => $keywords) {
            if (array_intersect($words, $keywords) !== []) {
                $line = Kairo::line("terminal.chat.{$topic}", $malice, ['prompt' => $input]);

                if ($line !== null) {
                    return $line;
                }
            }
        }

        return Kairo::line('terminal.chat.repli', $malice, ['prompt' => Str::limit($input, 40)])
            ?? 'Je n\'ai pas compris. Essaie 2031, plan, ls ou aide.';
    }

    /**
     * Les salles de l'époque de `$year`, façon `ls -l`.
     *
     * @return list<string>
     */
    private function listing(int $year): array
    {
        $era = $this->exhibits->eraFor($year);
        $lines = ['total '.count($era->years())];

        foreach ($this->exhibits->forEra($era->id) as $exhibit) {
            $lines[] = '-rw-r--r--  1 kairo  musée  '.$exhibit->year.'  '.Str::limit($exhibit->title, 48);
        }

        return $lines;
    }

    /**
     * Le journal de Kairo : un indice à demi-mot par question de la finale (époque, somme des chiffres).
     *
     * @return list<string>
     */
    private function journal(): array
    {
        $lines = ['JOURNAL DE KAIRO · NE PAS LIRE', '', 'Mes trois questions de 2046 dorment dans trois salles :'];

        foreach ($this->finaleYears() as $index => $year) {
            $era = $this->exhibits->eraFor($year);
            $sum = array_sum(str_split((string) $year));
            $lines[] = '  '.($index + 1).". une salle de l'époque {$era->id} ({$era->name}), dont les chiffres font {$sum}.";
        }

        $lines[] = '';
        $lines[] = 'Personne ne lira ceci. Surtout pas avant 2046.';

        return $lines;
    }

    /**
     * Les années des questions de la finale (`finale.questions[].year` de lines.json).
     *
     * @return list<int>
     */
    private function finaleYears(): array
    {
        try {
            $script = json_decode((string) file_get_contents(resource_path('content/mascot/lines.json')), true, flags: JSON_THROW_ON_ERROR);
        } catch (Throwable) {
            return [];
        }

        $years = [];

        foreach (array_slice(is_array($script['finale']['questions'] ?? null) ? $script['finale']['questions'] : [], 0, 3) as $question) {
            $year = is_array($question) ? ($question['year'] ?? null) : null;

            if (is_int($year) && $year >= ExhibitRepository::MIN_YEAR && $year <= ExhibitRepository::MAX_YEAR) {
                $years[] = $year;
            }
        }

        return $years;
    }

    /**
     * L'année de la page d'où vient la phrase (`/live/plan/2031`, `/live/annee/2031/objet`), sinon `null`.
     */
    public static function yearOf(string $from): ?int
    {
        if (preg_match('#/(20\d\d)(?:/|$)#', $from, $match) !== 1) {
            return null;
        }

        $year = (int) $match[1];

        return $year >= ExhibitRepository::MIN_YEAR && $year <= ExhibitRepository::MAX_YEAR ? $year : null;
    }
}
