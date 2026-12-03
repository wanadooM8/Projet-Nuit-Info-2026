#!/usr/bin/env php
<?php

declare(strict_types=1);

/**
 * Tableau de tâches partagé entre les agents (et les humains) de la Nuit de l'Info 2026.
 *
 * Les tâches vivent sur la branche git `tasks` (un fichier Markdown par tâche, à la racine).
 * Chaque écriture fabrique un commit au-dessus de `origin/tasks` puis le pousse en fast-forward :
 * si quelqu'un a poussé entre-temps, le push est refusé et l'opération est rejouée sur l'état
 * à jour. C'est ce qui rend `claim` atomique entre machines, clones et worktrees.
 *
 * Aide : php tasks/cli.php help
 */
if (PHP_SAPI !== 'cli') {
    exit(1);
}

date_default_timezone_set('Europe/Paris');

const FIELDS = ['id', 'title', 'status', 'priority', 'track', 'assignee', 'deps', 'files', 'owner', 'claimed_at', 'done_at'];
const LIST_FIELDS = ['deps', 'files'];
const STATUSES = ['todo', 'in_progress', 'blocked', 'done'];
const PRIORITIES = ['P0', 'P1', 'P2'];
const TRACKS = [
    'HUM' => 'Humains',
    'FND' => 'Fondations',
    'CNT' => 'Contenu',
    'ART' => 'Illustrations',
    'MUS' => 'Musée',
    'MAS' => 'Mascotte (CESI)',
    'TRM' => 'Terminal curl (Othila)',
    'CAS' => 'Casino (CGI)',
    'SHP' => 'Boutique (Decathlon)',
    'GRN' => 'GreenSkill (Salvia)',
    'OPS' => 'Déploiement & qualité',
];
const STALE_MINUTES = 90;
const EXIT_LOST_RACE = 2;
const EXIT_GIT = 3;
const EXIT_NOTHING_READY = 4;

/** Erreur métier : affichée telle quelle, jamais rejouée. */
final class TaskError extends RuntimeException {}

/** Erreur git (réseau, droits…) : affichée avec le détail de git. */
final class GitError extends RuntimeException {}

final class Config
{
    public function __construct(
        public readonly string $remote,
        public readonly string $branch,
        public readonly string $main,
        public readonly ?string $agent,
        public readonly bool $offline,
    ) {}

    /**
     * @param  array<string, string|bool>  $options
     */
    public static function fromEnvironment(array $options): self
    {
        $agent = is_string($options['as'] ?? null) ? $options['as'] : (getenv('TASKS_AGENT') ?: null);

        return new self(
            getenv('TASKS_REMOTE') ?: 'origin',
            getenv('TASKS_BRANCH') ?: 'tasks',
            getenv('TASKS_MAIN') ?: 'master',
            $agent !== null ? trim($agent) : null,
            isset($options['offline']),
        );
    }

    public function remoteRef(): string
    {
        return "refs/remotes/{$this->remote}/{$this->branch}";
    }

    public function mainRef(): string
    {
        return "refs/remotes/{$this->remote}/{$this->main}";
    }

    public function requireAgent(): string
    {
        if ($this->agent === null || $this->agent === '') {
            throw new TaskError('Qui es-tu ? Passe --as=<nom-agent> ou exporte TASKS_AGENT=<nom-agent> (ex. gabriel-claude-1).');
        }

        return $this->agent;
    }
}

final class Task
{
    /**
     * @param  array<string, string|list<string>>  $meta
     */
    public function __construct(public array $meta, public string $body, public readonly string $path) {}

    public static function parse(string $raw, string $path): self
    {
        $raw = str_replace("\r\n", "\n", $raw);

        if (! preg_match('/\A---\n(.*?)\n---\n?(.*)\z/s', $raw, $matches)) {
            throw new TaskError("Fichier de tâche illisible (frontmatter manquant) : {$path}");
        }

        $meta = [];

        foreach (explode("\n", $matches[1]) as $line) {
            if (! preg_match('/^([a-z_]+):\s*(.*)$/', $line, $field)) {
                continue;
            }

            $value = trim($field[2]);
            $meta[$field[1]] = in_array($field[1], LIST_FIELDS, true) ? parseList($value) : $value;
        }

        return new self($meta, $matches[2], $path);
    }

    public function id(): string
    {
        return (string) ($this->meta['id'] ?? basename($this->path, '.md'));
    }

    public function get(string $field): string
    {
        $value = $this->meta[$field] ?? '';

        return is_array($value) ? implode(', ', $value) : $value;
    }

    /**
     * @return list<string>
     */
    public function list(string $field): array
    {
        $value = $this->meta[$field] ?? [];

        return is_array($value) ? $value : parseList($value);
    }

    public function status(): string
    {
        return $this->get('status') ?: 'todo';
    }

    public function isHuman(): bool
    {
        return $this->get('assignee') === 'human';
    }

    public function minutesSinceClaim(): ?int
    {
        $claimedAt = DateTimeImmutable::createFromFormat('Y-m-d H:i', $this->get('claimed_at'));

        return $claimedAt === false ? null : (int) floor((time() - $claimedAt->getTimestamp()) / 60);
    }

    /**
     * @param  array<string, string|list<string>>  $changes
     */
    public function with(array $changes): self
    {
        return new self(array_merge($this->meta, $changes), $this->body, $this->path);
    }

    public function withJournal(string $entry): self
    {
        $body = rtrim($this->body);

        if (! str_contains($body, '## Journal')) {
            $body .= "\n\n## Journal";
        }

        return new self($this->meta, $body."\n- ".now().' — '.$entry."\n", $this->path);
    }

    public function lastJournalEntry(): string
    {
        preg_match_all('/^- \d{4}-\d{2}-\d{2} \d{2}:\d{2} — (.*)$/m', $this->body, $matches);

        return (string) (end($matches[1]) ?: '');
    }

    public function render(): string
    {
        $lines = ['---'];
        $keys = array_merge(FIELDS, array_diff(array_keys($this->meta), FIELDS));

        foreach ($keys as $key) {
            $value = $this->meta[$key] ?? '';
            $value = is_array($value) ? '['.implode(', ', $value).']' : $value;
            $lines[] = rtrim("{$key}: {$value}");
        }

        $lines[] = '---';
        $frontmatter = implode("\n", $lines)."\n";
        $body = ltrim($this->body, "\n");

        return $body === '' ? $frontmatter : $frontmatter."\n".$body;
    }
}

final class Board
{
    /** @var array<string, Task> */
    public array $tasks = [];

    /**
     * @param  array<string, Task>  $tasks
     */
    public function __construct(public readonly string $commit, array $tasks)
    {
        uksort($tasks, 'compareIds');
        $this->tasks = $tasks;
    }

    public function get(string $id): Task
    {
        $id = strtoupper($id);

        return $this->tasks[$id] ?? throw new TaskError("Tâche inconnue : {$id}");
    }

    /**
     * @return list<string>
     */
    public function unmetDeps(Task $task): array
    {
        return array_values(array_filter(
            $task->list('deps'),
            fn (string $dep): bool => ($this->tasks[$dep] ?? null)?->status() !== 'done',
        ));
    }

    public function isReady(Task $task): bool
    {
        return $task->status() === 'todo' && $this->unmetDeps($task) === [];
    }

    /**
     * Tâches non terminées qui attendent (directement ou non) la tâche donnée.
     *
     * @return list<string>
     */
    public function dependents(string $id): array
    {
        $found = [];
        $queue = [$id];

        while ($queue !== []) {
            $current = array_shift($queue);

            foreach ($this->tasks as $task) {
                if ($task->status() !== 'done' && ! isset($found[$task->id()]) && in_array($current, $task->list('deps'), true)) {
                    $found[$task->id()] = true;
                    $queue[] = $task->id();
                }
            }
        }

        return array_keys($found);
    }

    /**
     * Tâche en cours dont les fichiers recouvrent ceux de la tâche donnée.
     */
    public function conflictFor(Task $task): ?Task
    {
        foreach ($this->withStatus('in_progress') as $other) {
            if ($other->id() !== $task->id() && pathsOverlap($task->list('files'), $other->list('files'))) {
                return $other;
            }
        }

        return null;
    }

    /**
     * @return list<Task>
     */
    public function withStatus(string ...$statuses): array
    {
        return array_values(array_filter($this->tasks, fn (Task $task): bool => in_array($task->status(), $statuses, true)));
    }

    /**
     * @return list<Task>
     */
    public function ownedBy(string $agent): array
    {
        return array_values(array_filter(
            $this->withStatus('in_progress', 'blocked'),
            fn (Task $task): bool => strcasecmp($task->get('owner'), $agent) === 0,
        ));
    }

    /**
     * Tâches prêtes, sans conflit de fichiers, triées : priorité, puis nombre de tâches débloquées.
     *
     * @return list<Task>
     */
    public function candidates(?string $track, bool $human): array
    {
        $candidates = array_values(array_filter(
            $this->tasks,
            fn (Task $task): bool => $this->isReady($task)
                && $task->isHuman() === $human
                && ($track === null || strcasecmp($task->get('track'), $track) === 0)
                && $this->conflictFor($task) === null,
        ));

        $unblocks = [];

        foreach ($candidates as $task) {
            $unblocks[$task->id()] = count($this->dependents($task->id()));
        }

        usort($candidates, fn (Task $a, Task $b): int => (priorityRank($a) <=> priorityRank($b))
            ?: ($unblocks[$b->id()] <=> $unblocks[$a->id()])
            ?: compareIds($a->id(), $b->id()));

        return $candidates;
    }

    public function nextId(string $track): string
    {
        $max = 0;

        foreach (array_keys($this->tasks) as $id) {
            if (preg_match('/^'.preg_quote($track, '/').'-(\d+)$/', $id, $matches)) {
                $max = max($max, (int) $matches[1]);
            }
        }

        return sprintf('%s-%02d', $track, $max + 1);
    }
}

// ---------------------------------------------------------------------------
// Utilitaires
// ---------------------------------------------------------------------------

function now(): string
{
    return date('Y-m-d H:i');
}

/**
 * @return list<string>
 */
function parseList(string $value): array
{
    $value = trim(trim($value), '[]');

    return array_values(array_filter(array_map('trim', explode(',', $value)), fn (string $item): bool => $item !== ''));
}

/**
 * @param  list<string>  $a
 * @param  list<string>  $b
 */
function pathsOverlap(array $a, array $b): bool
{
    foreach ($a as $left) {
        foreach ($b as $right) {
            $left = rtrim($left, '/');
            $right = rtrim($right, '/');

            if ($left === $right || str_starts_with($left, $right.'/') || str_starts_with($right, $left.'/')) {
                return true;
            }
        }
    }

    return false;
}

function compareIds(string $a, string $b): int
{
    $tracks = array_keys(TRACKS);
    [$trackA] = explode('-', $a);
    [$trackB] = explode('-', $b);
    $rankA = array_search($trackA, $tracks, true);
    $rankB = array_search($trackB, $tracks, true);

    return (($rankA === false ? 99 : $rankA) <=> ($rankB === false ? 99 : $rankB)) ?: strnatcmp($a, $b);
}

function priorityRank(Task $task): int
{
    $rank = array_search($task->get('priority'), PRIORITIES, true);

    return $rank === false ? count(PRIORITIES) : $rank;
}

function useColor(): bool
{
    static $enabled = null;

    return $enabled ??= getenv('NO_COLOR') === false && stream_isatty(STDOUT);
}

function paint(string $text, string $style): string
{
    $codes = ['bold' => '1', 'dim' => '2', 'red' => '31', 'green' => '32', 'yellow' => '33', 'blue' => '34', 'magenta' => '35', 'cyan' => '36', 'gray' => '90'];

    return useColor() ? "\033[{$codes[$style]}m{$text}\033[0m" : $text;
}

function fit(string $text, int $width): string
{
    $text = mb_strimwidth($text, 0, $width, '…');

    return $text.str_repeat(' ', max(0, $width - mb_strwidth($text)));
}

function bar(int $done, int $total, int $width): string
{
    $filled = $total === 0 ? 0 : (int) round($done / $total * $width);

    return paint(str_repeat('█', $filled), 'green').paint(str_repeat('░', $width - $filled), 'gray');
}

function info(string $message): void
{
    fwrite(STDOUT, $message."\n");
}

function warn(string $message): void
{
    fwrite(STDERR, paint('! '.$message, 'yellow')."\n");
}

function success(string $message): void
{
    fwrite(STDOUT, paint('✓ '.$message, 'green')."\n");
}

// ---------------------------------------------------------------------------
// Git
// ---------------------------------------------------------------------------

/**
 * @param  list<string>  $args
 * @param  array<string, string>  $env
 * @return array{0: int, 1: string, 2: string}
 */
function git(array $args, ?string $stdin = null, array $env = [], bool $allowFail = false): array
{
    $process = proc_open(
        array_merge(['git'], $args),
        [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
        $pipes,
        null,
        $env === [] ? null : array_merge(getenv(), $env),
    );

    if (! is_resource($process)) {
        throw new GitError('Impossible de lancer git.');
    }

    if ($stdin !== null) {
        fwrite($pipes[0], $stdin);
    }

    fclose($pipes[0]);
    $stdout = (string) stream_get_contents($pipes[1]);
    $stderr = (string) stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $code = proc_close($process);

    if ($code !== 0 && ! $allowFail) {
        throw new GitError('git '.implode(' ', $args).' a échoué : '.trim($stderr));
    }

    return [$code, $stdout, $stderr];
}

function refExists(string $ref): bool
{
    return git(['rev-parse', '--verify', '--quiet', $ref.'^{commit}'], allowFail: true)[0] === 0;
}

function revParse(string $ref): string
{
    return trim(git(['rev-parse', $ref])[1]);
}

function fetchRefs(Config $config, bool $withMain = false): bool
{
    if ($config->offline) {
        return false;
    }

    $refspecs = ["+refs/heads/{$config->branch}:{$config->remoteRef()}"];

    if ($withMain) {
        $refspecs[] = "+refs/heads/{$config->main}:{$config->mainRef()}";
    }

    [$code, , $stderr] = git(array_merge(['fetch', '--quiet', '--no-tags', $config->remote], $refspecs), allowFail: true);

    if ($code !== 0) {
        warn("Impossible de récupérer {$config->remote} (".trim(strtok($stderr, "\n") ?: 'erreur inconnue').') — lecture de l\'état local.');

        return false;
    }

    return true;
}

/**
 * @return array<string, Task>
 */
function loadTasksAt(string $commit): array
{
    [, $listing] = git(['ls-tree', '-z', $commit]);
    $blobs = [];

    foreach (explode("\0", $listing) as $entry) {
        if ($entry === '' || ! str_contains($entry, "\t")) {
            continue;
        }

        [$info, $path] = explode("\t", $entry, 2);
        [, $type, $sha] = explode(' ', $info);

        if ($type === 'blob' && preg_match('/^[A-Z]+-\d+\.md$/', $path)) {
            $blobs[$path] = $sha;
        }
    }

    if ($blobs === []) {
        return [];
    }

    [, $raw] = git(['cat-file', '--batch'], implode("\n", $blobs)."\n");
    $tasks = [];
    $offset = 0;

    foreach (array_keys($blobs) as $path) {
        $newline = strpos($raw, "\n", $offset);
        $size = (int) explode(' ', substr($raw, $offset, $newline - $offset))[2];
        $task = Task::parse(substr($raw, $newline + 1, $size), $path);
        $tasks[$task->id()] = $task;
        $offset = $newline + 1 + $size + 1;
    }

    return $tasks;
}

function readBoard(Config $config): Board
{
    fetchRefs($config);

    if (refExists($config->remoteRef())) {
        $ref = $config->remoteRef();
    } elseif (refExists("refs/heads/{$config->branch}")) {
        warn("La branche {$config->branch} n'est pas encore publiée sur {$config->remote} : lecture de la copie locale.");
        $ref = "refs/heads/{$config->branch}";
    } else {
        throw new TaskError("Aucune branche « {$config->branch} » (ni sur {$config->remote}, ni en local). Fais un `git fetch {$config->remote}`.");
    }

    $commit = revParse($ref);

    return new Board($commit, loadTasksAt($commit));
}

/**
 * @param  array<string, string>  $changes  chemin => contenu
 */
function commitChanges(string $base, array $changes, string $message): string
{
    $index = sys_get_temp_dir().DIRECTORY_SEPARATOR.'tasks-index-'.bin2hex(random_bytes(6));
    $env = ['GIT_INDEX_FILE' => $index];

    try {
        git(['read-tree', $base], env: $env);

        foreach ($changes as $path => $content) {
            $blob = trim(git(['hash-object', '-w', '--stdin'], $content)[1]);
            git(['update-index', '--add', '--cacheinfo', "100644,{$blob},{$path}"], env: $env);
        }

        $tree = trim(git(['write-tree'], env: $env)[1]);

        return trim(git(['commit-tree', $tree, '-p', $base, '-m', $message."\n\n[skip ci]"])[1]);
    } finally {
        @unlink($index);
        @unlink($index.'.lock');
    }
}

/**
 * Lit l'état distant, applique la mutation et pousse en fast-forward. Rejoue si la course est perdue.
 *
 * @template T
 *
 * @param  callable(Board): array{changes: array<string, string>, message: string, result: T}  $mutation
 * @return T
 */
function transact(Config $config, callable $mutation): mixed
{
    if ($config->offline) {
        throw new TaskError('Écriture impossible en mode --offline.');
    }

    for ($attempt = 1; $attempt <= 8; $attempt++) {
        fetchRefs($config);

        if (! refExists($config->remoteRef())) {
            throw new TaskError("La branche « {$config->branch} » n'existe pas sur « {$config->remote} ». Publie-la une fois : git push {$config->remote} {$config->branch}");
        }

        $base = revParse($config->remoteRef());
        ['changes' => $changes, 'message' => $message, 'result' => $result] = $mutation(new Board($base, loadTasksAt($base)));

        if ($changes === []) {
            return $result;
        }

        $commit = commitChanges($base, $changes, $message);
        [$code, , $stderr] = git(['push', '--quiet', $config->remote, "{$commit}:refs/heads/{$config->branch}"], allowFail: true);

        if ($code === 0) {
            git(['update-ref', $config->remoteRef(), $commit]);

            return $result;
        }

        if (! preg_match('/rejected|non-fast-forward|fetch first|failed to update ref|cannot lock ref|stale info/i', $stderr)) {
            throw new GitError('push refusé : '.trim($stderr));
        }

        usleep(random_int(150_000, 600_000) * $attempt);
    }

    throw new GitError('Trop de modifications concurrentes, réessaie dans quelques secondes.');
}

/**
 * Vérifie que le travail local (HEAD) est bien intégré dans origin/master.
 */
function ensureIntegrated(Config $config): void
{
    fetchRefs($config, withMain: true);

    if (! refExists($config->mainRef())) {
        warn("Impossible de vérifier l'intégration : {$config->mainRef()} introuvable.");

        return;
    }

    if (git(['merge-base', '--is-ancestor', 'HEAD', $config->mainRef()], allowFail: true)[0] !== 0) {
        throw new TaskError(
            "Ton HEAD n'est pas encore dans {$config->remote}/{$config->main}. Intègre ton travail d'abord :\n"
            ."    git pull --rebase {$config->remote} {$config->main}   (puis relance les vérifs)\n"
            ."    git push {$config->remote} HEAD:{$config->main}\n"
            .'Tâche sans code ? ajoute --no-code.'
        );
    }

    if (trim(git(['status', '--porcelain'], allowFail: true)[1]) !== '') {
        warn("Ta copie de travail contient des modifications non commitées : vérifie qu'il ne manque rien sur {$config->main}.");
    }
}

// ---------------------------------------------------------------------------
// Affichage
// ---------------------------------------------------------------------------

function statusLabel(Task $task, Board $board): string
{
    return match (true) {
        $task->status() === 'done' => paint('terminée', 'green'),
        $task->status() === 'in_progress' => paint('en cours ('.$task->get('owner').')', 'cyan'),
        $task->status() === 'blocked' => paint('bloquée ('.$task->get('owner').')', 'red'),
        $board->isReady($task) => paint('prête', 'yellow'),
        default => paint('attend '.implode(', ', $board->unmetDeps($task)), 'gray'),
    };
}

function printTask(Task $task, Board $board): void
{
    $dependents = $board->dependents($task->id());

    info(paint("━━ {$task->id()} · {$task->get('title')}", 'bold'));
    info('   Statut : '.statusLabel($task, $board)."   Priorité : {$task->get('priority')}   Piste : {$task->get('track')}   Pour : ".($task->isHuman() ? 'humain' : 'agent'));

    if ($task->list('deps') !== []) {
        info('   Dépend de : '.implode(', ', $task->list('deps')));
    }

    if ($task->list('files') !== []) {
        info('   Fichiers : '.implode(', ', $task->list('files')));
    }

    if ($dependents !== []) {
        info('   Débloque : '.implode(', ', $dependents));
    }

    info('');
    info(rtrim($task->body));
    info('');
}

function renderBoard(Board $board): string
{
    $tasks = $board->tasks;
    $total = count($tasks);
    $done = count($board->withStatus('done'));
    $inProgress = $board->withStatus('in_progress');
    $blocked = $board->withStatus('blocked');
    $ready = array_values(array_filter($tasks, fn (Task $task): bool => $board->isReady($task)));
    $waiting = array_values(array_filter($tasks, fn (Task $task): bool => $task->status() === 'todo' && ! $board->isReady($task)));
    $out = [];

    $out[] = paint('━━━ NUIT DE L\'INFO 2026 · tableau des tâches ━━━', 'bold').paint('  (tasks@'.substr($board->commit, 0, 7).' · '.date('H:i').')', 'gray');
    $out[] = 'Global  '.bar($done, $total, 30).sprintf('  %d/%d  %d%%', $done, $total, $total === 0 ? 0 : (int) round($done / $total * 100))
        .paint(sprintf('   ▶ %d en cours · ✓ %d prêtes · ⏳ %d en attente · ⛔ %d bloquées', count($inProgress), count($ready), count($waiting), count($blocked)), 'gray');
    $out[] = '';
    $out[] = paint('Pistes', 'bold');

    foreach (TRACKS as $code => $name) {
        $trackTasks = array_filter($tasks, fn (Task $task): bool => $task->get('track') === $code);

        if ($trackTasks === []) {
            continue;
        }

        $trackDone = count(array_filter($trackTasks, fn (Task $task): bool => $task->status() === 'done'));
        $trackActive = count(array_filter($trackTasks, fn (Task $task): bool => $task->status() === 'in_progress'));
        $out[] = '  '.fit("{$code} {$name}", 32).bar($trackDone, count($trackTasks), 12).sprintf(' %2d/%-2d', $trackDone, count($trackTasks)).($trackActive > 0 ? paint("  ▶{$trackActive}", 'cyan') : '');
    }

    $humanTodo = array_values(array_filter($tasks, fn (Task $task): bool => $task->isHuman() && $task->status() === 'todo'));

    if ($humanTodo !== []) {
        $out[] = '';
        $out[] = paint('🧑 À faire par les humains', 'bold');

        foreach ($humanTodo as $task) {
            $unblocks = count($board->dependents($task->id()));
            $out[] = '  '.fit($task->id(), 7).' '.$task->get('priority').' '.fit($task->get('title'), 62).($unblocks > 0 ? paint("  débloque {$unblocks}", 'yellow') : '');
        }
    }

    $out[] = '';
    $out[] = paint('▶ En cours', 'bold');

    foreach ($inProgress as $task) {
        $minutes = $task->minutesSinceClaim();
        $age = $minutes === null ? '' : ($minutes >= STALE_MINUTES ? paint("⚠ {$minutes} min", 'red') : "{$minutes} min");
        $out[] = '  '.fit($task->id(), 7).' '.$task->get('priority').' '.fit($task->get('title'), 52).' '.paint(fit($task->get('owner'), 20), 'cyan').' '.$age;
    }

    if ($inProgress === []) {
        $out[] = paint('  (personne)', 'gray');
    }

    if ($blocked !== []) {
        $out[] = '';
        $out[] = paint('⛔ Bloquées', 'bold');

        foreach ($blocked as $task) {
            $out[] = '  '.fit($task->id(), 7).' '.fit($task->get('title'), 40).' '.paint(fit($task->lastJournalEntry(), 60), 'red');
        }
    }

    $out[] = '';
    $out[] = paint('✓ Prêtes à prendre (agents, par priorité)', 'bold');
    $agentReady = $board->candidates(null, false);

    foreach (array_slice($agentReady, 0, 15) as $task) {
        $unblocks = count($board->dependents($task->id()));
        $out[] = '  '.fit($task->id(), 7).' '.$task->get('priority').' '.fit($task->get('title'), 62).($unblocks > 0 ? paint("  débloque {$unblocks}", 'gray') : '');
    }

    if (count($agentReady) > 15) {
        $out[] = paint('  … et '.(count($agentReady) - 15).' autres', 'gray');
    }

    $conflicted = count(array_filter($ready, fn (Task $task): bool => ! $task->isHuman())) - count($agentReady);

    if ($conflicted > 0) {
        $out[] = paint("  ({$conflicted} prête(s) mais en conflit de fichiers avec une tâche en cours)", 'gray');
    }

    if ($agentReady === []) {
        $out[] = paint('  (rien — voir les tâches humaines et en cours)', 'gray');
    }

    $out[] = '';
    $out[] = paint('⏳ En attente de dépendances', 'bold');

    foreach (array_slice($waiting, 0, 12) as $task) {
        $out[] = '  '.fit($task->id(), 7).' '.$task->get('priority').' '.fit($task->get('title'), 52).paint(' ← '.implode(', ', $board->unmetDeps($task)), 'gray');
    }

    if (count($waiting) > 12) {
        $out[] = paint('  … et '.(count($waiting) - 12).' autres (php tasks/cli.php list --status=todo)', 'gray');
    }

    $recent = $board->withStatus('done');
    usort($recent, fn (Task $a, Task $b): int => strcmp($b->get('done_at'), $a->get('done_at')));

    if ($recent !== []) {
        $out[] = '';
        $out[] = paint('✔ Terminées récemment', 'bold');

        foreach (array_slice($recent, 0, 6) as $task) {
            $out[] = paint('  '.fit($task->id(), 7).' '.fit($task->get('title'), 52).' '.fit($task->get('owner'), 20).' '.substr($task->get('done_at'), 11), 'gray');
        }
    }

    return implode("\n", $out)."\n";
}

function explainNothingReady(Board $board, string $agent): void
{
    warn('Aucune tâche prête pour un agent en ce moment.');

    $blockers = [];

    foreach ($board->withStatus('todo') as $task) {
        foreach ($board->unmetDeps($task) as $dep) {
            $blockers[$dep] = ($blockers[$dep] ?? 0) + 1;
        }
    }

    arsort($blockers);

    foreach (array_slice($blockers, 0, 6, true) as $id => $count) {
        $blocker = $board->tasks[$id] ?? null;
        $state = $blocker === null ? 'inconnue' : ($blocker->isHuman() && $blocker->status() === 'todo' ? 'à faire par un humain' : $blocker->status().($blocker->get('owner') !== '' ? ' ('.$blocker->get('owner').')' : ''));
        info("  {$id} débloquera {$count} tâche(s) — {$state}");
    }

    info('');
    info('Que faire (tasks/README.md § « Rien de prêt ») :');
    info('  • une passe qualité sur une tâche terminée (tests manquants, accessibilité, bugs) et `add` ce que tu trouves ;');
    info('  • relancer `php tasks/cli.php next --claim` dans quelques minutes ;');
    info("  • sinon t'arrêter et faire ton rapport ({$agent}).");
}

function printWorkflowReminder(Task $task, Config $config): void
{
    info(paint('Rappel de la boucle (tasks/README.md) :', 'bold'));
    info("  1. git pull --rebase {$config->remote} {$config->main}");
    info('  2. Lis design.md (visuel) et SPEC.md (sections citées) et ne touche que les fichiers de la tâche.');
    info('  3. Vérifs : tests ciblés, pint (PHP), types:check + build (front).');
    info("  4. git pull --rebase {$config->remote} {$config->main} && git push {$config->remote} HEAD:{$config->main}");
    info("  5. php tasks/cli.php done {$task->id()} --note=\"…\"");
}

// ---------------------------------------------------------------------------
// Commandes
// ---------------------------------------------------------------------------

/**
 * @param  array<string, string|bool>  $options
 */
function cmdBoard(Config $config, array $options): int
{
    $interval = max(5, (int) ($options['interval'] ?? 20));

    do {
        $output = renderBoard(readBoard($config));

        if (isset($options['watch'])) {
            echo "\033[H\033[2J";
        }

        echo $output;

        if (isset($options['watch'])) {
            sleep($interval);
        }
    } while (isset($options['watch']));

    return 0;
}

/**
 * @param  array<string, string|bool>  $options
 */
function cmdList(Config $config, array $options): int
{
    $board = readBoard($config);

    foreach ($board->tasks as $task) {
        foreach (['status', 'track', 'owner', 'priority', 'assignee'] as $filter) {
            if (is_string($options[$filter] ?? null) && strcasecmp($task->get($filter), $options[$filter]) !== 0) {
                continue 2;
            }
        }

        if (isset($options['ready']) && ! $board->isReady($task)) {
            continue;
        }

        info(fit($task->id(), 7).' '.fit($task->get('priority'), 3).fit($task->get('title'), 60).' '.statusLabel($task, $board));
    }

    return 0;
}

/**
 * @param  list<string>  $args
 */
function cmdShow(Config $config, array $args): int
{
    $board = readBoard($config);
    printTask($board->get($args[0] ?? throw new TaskError('Usage : show <ID>')), $board);

    return 0;
}

/**
 * @param  array<string, string|bool>  $options
 */
function cmdNext(Config $config, array $options): int
{
    $track = is_string($options['track'] ?? null) ? strtoupper($options['track']) : null;
    $human = isset($options['human']);

    if (! isset($options['claim'])) {
        $board = readBoard($config);
        $candidates = $board->candidates($track, $human);

        if ($candidates === []) {
            explainNothingReady($board, $config->agent ?? 'agent');

            return EXIT_NOTHING_READY;
        }

        printTask($candidates[0], $board);
        info(paint("Pour la prendre : php tasks/cli.php claim {$candidates[0]->id()} --as=<nom>", 'bold'));

        if (count($candidates) > 1) {
            info(paint('Autres prêtes : '.implode(', ', array_map(fn (Task $task): string => $task->id(), array_slice($candidates, 1, 8))), 'gray'));
        }

        return 0;
    }

    $agent = $config->requireAgent();

    /** @var array{0: ?Task, 1: Board} $result */
    $result = transact($config, function (Board $board) use ($agent, $track, $human): array {
        $candidates = $board->candidates($track, $human);

        if ($candidates === []) {
            return ['changes' => [], 'message' => '', 'result' => [null, $board]];
        }

        $task = claimTask($candidates[0], $agent);

        return ['changes' => [$task->path => $task->render()], 'message' => "tasks: {$task->id()} pris par {$agent}", 'result' => [$task, $board]];
    });

    [$task, $board] = $result;

    if ($task === null) {
        explainNothingReady($board, $agent);

        return EXIT_NOTHING_READY;
    }

    foreach ($board->ownedBy($agent) as $other) {
        warn("Tu as aussi {$other->id()} en {$other->status()} — termine-la ou libère-la (release).");
    }

    success("{$task->id()} est à toi, {$agent}.");
    printTask($task, $board);
    printWorkflowReminder($task, $config);

    return 0;
}

function claimTask(Task $task, string $agent): Task
{
    return $task->with(['status' => 'in_progress', 'owner' => $agent, 'claimed_at' => now()])->withJournal("prise par {$agent}");
}

/**
 * @param  list<string>  $args
 * @param  array<string, string|bool>  $options
 */
function cmdClaim(Config $config, array $args, array $options): int
{
    $agent = $config->requireAgent();
    $id = strtoupper($args[0] ?? throw new TaskError('Usage : claim <ID> --as=<nom>'));
    $force = isset($options['force']);

    /** @var array{0: Task, 1: Board} $result */
    $result = transact($config, function (Board $board) use ($id, $agent, $force): array {
        $task = $board->get($id);

        if ($task->status() !== 'todo') {
            throw new TaskError("{$id} n'est pas libre : ".$task->status().($task->get('owner') !== '' ? " par {$task->get('owner')}" : '').'. Prends-en une autre : php tasks/cli.php next --claim', EXIT_LOST_RACE);
        }

        if (! $force && ($unmet = $board->unmetDeps($task)) !== []) {
            throw new TaskError("{$id} attend encore : ".implode(', ', $unmet).' (--force pour passer outre).');
        }

        if (! $force && ($conflict = $board->conflictFor($task)) !== null) {
            throw new TaskError("{$id} touche les mêmes fichiers que {$conflict->id()} (en cours par {$conflict->get('owner')}) — --force pour passer outre.");
        }

        $task = claimTask($task, $agent);

        return ['changes' => [$task->path => $task->render()], 'message' => "tasks: {$id} pris par {$agent}", 'result' => [$task, $board]];
    });

    success("{$id} est à toi, {$agent}.");
    printTask($result[0], $result[1]);
    printWorkflowReminder($result[0], $config);

    return 0;
}

/**
 * @param  list<string>  $args
 * @param  array<string, string|bool>  $options
 */
function cmdDone(Config $config, array $args, array $options): int
{
    $agent = $config->requireAgent();
    $id = strtoupper($args[0] ?? throw new TaskError('Usage : done <ID> --as=<nom> [--note="…"] [--no-code]'));
    $force = isset($options['force']);
    $note = is_string($options['note'] ?? null) ? $options['note'] : '';

    if (! $force && ! isset($options['no-code'])) {
        ensureIntegrated($config);
    }

    $head = substr(trim(git(['rev-parse', 'HEAD'], allowFail: true)[1]), 0, 7);

    /** @var Board $board */
    $board = transact($config, function (Board $board) use ($id, $agent, $force, $note, $head, $options): array {
        $task = $board->get($id);

        if ($task->status() === 'done') {
            throw new TaskError("{$id} est déjà terminée.");
        }

        if (! $force && strcasecmp($task->get('owner'), $agent) !== 0) {
            throw new TaskError("{$id} appartient à « {$task->get('owner')} » (statut {$task->status()}) — --force pour clore quand même.");
        }

        $entry = "terminée par {$agent}".(isset($options['no-code']) || $head === '' ? '' : " (HEAD {$head})").($note !== '' ? " — {$note}" : '');
        $task = $task->with(['status' => 'done', 'done_at' => now(), 'owner' => $task->get('owner') ?: $agent])->withJournal($entry);
        $board->tasks[$id] = $task;

        return ['changes' => [$task->path => $task->render()], 'message' => "tasks: {$id} terminée par {$agent}", 'result' => $board];
    });

    $unblocked = array_filter(
        $board->tasks,
        fn (Task $task): bool => in_array($id, $task->list('deps'), true) && $board->isReady($task),
    );

    success("{$id} terminée.".($unblocked !== [] ? ' Débloque : '.implode(', ', array_keys($unblocked)) : ''));
    info("Suivante : php tasks/cli.php next --claim --as={$agent}");

    return 0;
}

/**
 * @param  list<string>  $args
 * @param  array<string, string|bool>  $options
 */
function cmdTransition(Config $config, string $command, array $args, array $options): int
{
    $actor = $config->requireAgent();
    $id = strtoupper($args[0] ?? throw new TaskError("Usage : {$command} <ID> --as=<nom>"));
    $text = is_string($options['reason'] ?? null) ? $options['reason'] : (is_string($options['note'] ?? null) ? $options['note'] : implode(' ', array_slice($args, 1)));

    transact($config, function (Board $board) use ($id, $actor, $command, $text): array {
        $task = $board->get($id);

        $task = match ($command) {
            'release' => in_array($task->status(), ['in_progress', 'blocked'], true)
                ? $task->with(['status' => 'todo', 'owner' => '', 'claimed_at' => ''])->withJournal("libérée par {$actor}".($text !== '' ? " — {$text}" : ''))
                : throw new TaskError("{$id} n'est ni en cours ni bloquée."),
            'block' => $text !== ''
                ? $task->with(['status' => 'blocked', 'owner' => $task->get('owner') ?: $actor])->withJournal("BLOQUÉE par {$actor} — {$text}")
                : throw new TaskError('Donne la raison : block <ID> --reason="question précise"'),
            'unblock' => $task->status() === 'blocked'
                ? $task->with(['status' => $task->get('owner') !== '' ? 'in_progress' : 'todo'])->withJournal("débloquée par {$actor}".($text !== '' ? " — {$text}" : ''))
                : throw new TaskError("{$id} n'est pas bloquée."),
            'note' => $text !== ''
                ? $task->withJournal("{$actor} : {$text}")
                : throw new TaskError('Usage : note <ID> "texte"'),
        };

        return ['changes' => [$task->path => $task->render()], 'message' => "tasks: {$id} {$command} par {$actor}", 'result' => null];
    });

    success("{$id} : {$command} enregistré.");

    return 0;
}

function cmdMine(Config $config): int
{
    $agent = $config->requireAgent();
    $board = readBoard($config);
    $mine = $board->ownedBy($agent);

    if ($mine === []) {
        info("Aucune tâche en cours pour {$agent}. Prends-en une : php tasks/cli.php next --claim --as={$agent}");

        return 0;
    }

    foreach ($mine as $task) {
        printTask($task, $board);
    }

    return 0;
}

/**
 * @param  array<string, string|bool>  $options
 */
function cmdAdd(Config $config, array $options): int
{
    $actor = $config->requireAgent();
    $track = strtoupper(is_string($options['track'] ?? null) ? $options['track'] : throw new TaskError('--track=CODE obligatoire ('.implode(', ', array_keys(TRACKS)).')'));
    $title = is_string($options['title'] ?? null) ? trim($options['title']) : throw new TaskError('--title="…" obligatoire');
    $priority = strtoupper(is_string($options['priority'] ?? null) ? $options['priority'] : 'P1');
    $assignee = is_string($options['assignee'] ?? null) ? $options['assignee'] : 'agent';
    $deps = array_map('strtoupper', parseList(is_string($options['deps'] ?? null) ? $options['deps'] : ''));
    $files = parseList(is_string($options['files'] ?? null) ? $options['files'] : '');
    $context = is_string($options['body'] ?? null) ? str_replace('\n', "\n", $options['body']) : 'À préciser.';
    $done = is_string($options['done-when'] ?? null) ? str_replace('\n', "\n", $options['done-when']) : '- [ ] À préciser.';

    if (! in_array($priority, PRIORITIES, true) || ! in_array($assignee, ['agent', 'human'], true)) {
        throw new TaskError('--priority=P0|P1|P2 et --assignee=agent|human');
    }

    if (! isset(TRACKS[$track])) {
        warn("Piste inconnue {$track} (connues : ".implode(', ', array_keys(TRACKS)).').');
    }

    $id = transact($config, function (Board $board) use ($track, $title, $priority, $assignee, $deps, $files, $context, $done, $actor): array {
        foreach ($deps as $dep) {
            $board->get($dep);
        }

        $id = $board->nextId($track);
        $task = (new Task(
            ['id' => $id, 'title' => $title, 'status' => 'todo', 'priority' => $priority, 'track' => $track, 'assignee' => $assignee, 'deps' => $deps, 'files' => $files, 'owner' => '', 'claimed_at' => '', 'done_at' => ''],
            "## Contexte\n{$context}\n\n## Fini quand\n{$done}\n",
            "{$id}.md",
        ))->withJournal("créée par {$actor}");

        return ['changes' => [$task->path => $task->render()], 'message' => "tasks: ajout {$id} par {$actor}", 'result' => $id];
    });

    success("{$id} créée.");

    return 0;
}

function cmdHelp(): int
{
    info(<<<'TXT'
    Tableau de tâches multi-agents — Nuit de l'Info 2026 (protocole complet : tasks/README.md)

    Identité : --as=<nom-agent>  ou  export TASKS_AGENT=<nom-agent>

    Lire
      board [--watch] [--interval=20]   Avancement global (écran de suivi avec --watch)
      list [--status=] [--track=] [--owner=] [--priority=] [--assignee=] [--ready]
      show <ID>                         Détail d'une tâche
      next [--track=X] [--human]        Meilleure tâche prête (sans la prendre)
      mine                              Mes tâches en cours (reprise après interruption)

    Écrire (commit + push atomique sur la branche tasks)
      next --claim [--track=X]          Prend la meilleure tâche prête   (code 4 = rien de prêt)
      claim <ID> [--force]              Prend une tâche précise          (code 2 = déjà prise)
      done <ID> [--note="…"] [--no-code]  Clôt la tâche (exige que HEAD soit sur origin/master)
      block <ID> --reason="…"           Bloquée : question pour les humains
      unblock <ID> [--note="…"]         Débloque
      release <ID> [--note="…"]         Rend la tâche (remise à « todo »)
      note <ID> "texte"                 Ajoute une ligne au journal
      add --track=X --title="…" [--priority=P1] [--deps=A,B] [--files=a,b]
          [--assignee=agent|human] [--body="contexte\n…"] [--done-when="- [ ] …"]

    Environnement : TASKS_REMOTE (origin), TASKS_BRANCH (tasks), TASKS_MAIN (master), NO_COLOR
    TXT);

    return 0;
}

// ---------------------------------------------------------------------------
// Point d'entrée
// ---------------------------------------------------------------------------

$positional = [];
$options = [];

foreach (array_slice($argv, 1) as $argument) {
    if (str_starts_with($argument, '--')) {
        $separator = strpos($argument, '=');
        $separator === false
            ? $options[substr($argument, 2)] = true
            : $options[substr($argument, 2, $separator - 2)] = substr($argument, $separator + 1);
    } else {
        $positional[] = $argument;
    }
}

$command = array_shift($positional) ?? 'help';

try {
    $config = Config::fromEnvironment($options);

    exit(match ($command) {
        'board' => cmdBoard($config, $options),
        'list' => cmdList($config, $options),
        'show' => cmdShow($config, $positional),
        'next' => cmdNext($config, $options),
        'claim' => cmdClaim($config, $positional, $options),
        'done' => cmdDone($config, $positional, $options),
        'release', 'block', 'unblock', 'note' => cmdTransition($config, $command, $positional, $options),
        'mine' => cmdMine($config),
        'add' => cmdAdd($config, $options),
        'help', '-h', '--help' => cmdHelp(),
        default => throw new TaskError("Commande inconnue : {$command}. Voir : php tasks/cli.php help"),
    });
} catch (TaskError $error) {
    fwrite(STDERR, paint('✗ '.$error->getMessage(), 'red')."\n");
    exit($error->getCode() ?: 1);
} catch (GitError $error) {
    fwrite(STDERR, paint('✗ '.$error->getMessage(), 'red')."\n");
    exit(EXIT_GIT);
}
