<?php

declare(strict_types=1);

namespace Tutor\Bot;

use Tutor\Store\StateStore;
use Tutor\Tutor\AlgorithmCard;
use Tutor\Tutor\Chat;
use Tutor\Tutor\CityResolver;
use Tutor\Tutor\Explainer;
use Tutor\Tutor\Quiz;
use Tutor\Upstream\Pathfinder;
use Tutor\Upstream\PathfinderUnavailable;

/**
 * Text-in, text-out brain used by both the WhatsApp webhook and the website's chat simulator.
 * Commands are matched with plain patterns; anything else goes to the AI chat.
 */
final class Bot
{
    private const ALGO_ALIASES = [
        'bfs' => 'bfs', 'breadth first' => 'bfs', 'breadth-first' => 'bfs',
        'dfs' => 'dfs', 'depth first' => 'dfs', 'depth-first' => 'dfs',
        'dijkstra' => 'dijkstra', 'dijkstras' => 'dijkstra',
        'astar' => 'astar', 'a*' => 'astar', 'a star' => 'astar',
        'greedy' => 'greedy',
    ];

    private const LABEL = ['bfs' => 'BFS', 'dfs' => 'DFS', 'dijkstra' => 'Dijkstra', 'astar' => 'A-star', 'greedy' => 'Greedy'];

    public function __construct(
        private readonly Pathfinder $pathfinder,
        private readonly Explainer $explainer,
        private readonly Quiz $quiz,
        private readonly Chat $chat,
        private readonly StateStore $store,
    ) {
    }

    public function reply(string $user, string $text): string
    {
        // WhatsApp renders *text* as bold and has no escape, so a literal "A*" would swallow the formatting around it.
        return (string) preg_replace('/\bA\*/', 'A-star', $this->dispatch($user, $text));
    }

    private function dispatch(string $user, string $text): string
    {
        $text = trim($text);
        if ($text === '') {
            return $this->help();
        }

        try {
            if (preg_match('/^(help|hi|hello|hey|start|menu|\?)$/i', $text) === 1) {
                return $this->help();
            }
            if (preg_match('/^quiz$/i', $text) === 1) {
                return $this->startQuiz($user);
            }
            if (preg_match('/^([a-d])$/i', $text, $m) === 1 && $this->store->get("bot:$user:quiz") !== null) {
                return $this->answerQuiz($user, strtoupper($m[1]));
            }
            if (preg_match('/^(?:route|drive|go|compare)\s+(.+)$/i', $text, $m) === 1) {
                return $this->route($m[1]);
            }
            if (preg_match('/^explain\s+(.+)$/i', $text, $m) === 1 && ($card = $this->algorithmCard($m[1])) !== null) {
                return $card;
            }

            return $this->chat->reply('wa-' . substr(hash('sha256', $user), 0, 24), $text)['text'];
        } catch (PathfinderUnavailable) {
            return 'The pathfinding engine is not reachable right now. Please try again in a minute.';
        } catch (\InvalidArgumentException $e) {
            return $e->getMessage();
        }
    }

    private function help(): string
    {
        return implode("\n", [
            '*PathLab tutor* 🧭',
            '',
            '• *route Seattle to Miami* compares all algorithms',
            '• *route Denver to Boston using astar*',
            '• *route Dallas to New Orleans avoiding Houston*',
            '• *explain dijkstra* (bfs, dfs, dijkstra, astar, greedy)',
            '• *quiz* then reply A, B, C or D',
            '• or ask any algorithms question',
        ]);
    }

    private function route(string $args): string
    {
        $avoid = [];
        if (preg_match('/^(.*?)\s+avoid(?:ing)?\s+(.+)$/i', $args, $m) === 1) {
            $args = $m[1];
            $avoid = preg_split('/\s*(?:,|\band\b)\s*/i', $m[2]) ?: [];
        }
        $only = null;
        if (preg_match('/^(.*?)\s+(?:using|with|by)\s+(.+)$/i', $args, $m) === 1) {
            $only = self::ALGO_ALIASES[strtolower(trim($m[2]))] ?? throw new \InvalidArgumentException('Unknown algorithm. Try bfs, dfs, dijkstra, astar or greedy.');
            $args = $m[1];
        }
        $parts = preg_split('/\s+to\s+/i', $args, 2);
        if ($parts === false || count($parts) !== 2) {
            throw new \InvalidArgumentException('Say it like: route Seattle to Miami');
        }

        $cities = $this->pathfinder->cities();
        $resolver = new CityResolver($cities);
        $names = array_column($cities, 'name', 'id');
        $from = $resolver->resolve($parts[0]);
        $to = $resolver->resolve($parts[1]);
        if ($from === null || $to === null) {
            throw new \InvalidArgumentException("I don't know " . ($from === null ? "'" . trim($parts[0]) . "'" : "'" . trim($parts[1]) . "'") . '. I cover 52 major US cities, e.g. Chicago, Denver, New York.');
        }
        $blocked = [];
        foreach ($avoid as $a) {
            $id = $resolver->resolve($a);
            if ($id === null) {
                throw new \InvalidArgumentException("I don't know the city '" . trim($a) . "' to avoid.");
            }
            $blocked[] = $id;
        }
        if ($from === $to) {
            throw new \InvalidArgumentException('Pick two different cities.');
        }
        if (in_array($from, $blocked, true) || in_array($to, $blocked, true)) {
            throw new \InvalidArgumentException('You cannot avoid your start or destination.');
        }

        $results = $this->pathfinder->route($from, $to, $only !== null ? [$only] : array_keys(self::LABEL), $blocked);
        $title = "🚗 *{$names[$from]} → {$names[$to]}*" . ($blocked !== [] ? ' (avoiding ' . implode(', ', array_map(static fn (string $id) => (string) $names[$id], $blocked)) . ')' : '');
        $lines = [$title];

        foreach ($results as $r) {
            $label = self::LABEL[(string) $r['algorithm']];
            if (!$r['found']) {
                $lines[] = "• *$label*: no route found";
                continue;
            }
            $lines[] = sprintf('• *%s*: %s mi, ~%s h, %d cities visited', $label, number_format((float) $r['miles']), $r['driveHours'], $r['visited']);
        }

        if ($only !== null && ($results[0]['found'] ?? false)) {
            $path = array_map(static fn (string $id) => (string) $names[$id], $results[0]['pathIds']);
            $lines[] = '';
            $lines[] = implode(' → ', $path);

            return implode("\n", $lines);
        }

        $explained = $this->explainer->explainRun($results);
        $lines[] = '';
        $lines[] = '💡 ' . $explained['text'];

        return mb_strimwidth(implode("\n", $lines), 0, 1500, '…');
    }

    private function algorithmCard(string $name): ?string
    {
        $id = self::ALGO_ALIASES[strtolower(trim($name))] ?? null;
        if ($id === null) {
            return null;
        }
        foreach ($this->pathfinder->algorithms() as $a) {
            if ($a['id'] === $id) {
                return AlgorithmCard::render($a);
            }
        }

        return null;
    }

    private function startQuiz(string $user): string
    {
        $q = $this->quiz->next();
        $this->store->set("bot:$user:quiz", $q['id'], 3600);
        $lines = ['🧠 *' . $q['prompt'] . '*', ''];
        foreach ($q['options'] as $i => $option) {
            $lines[] = chr(65 + $i) . ') ' . $option;
        }
        $lines[] = '';
        $lines[] = 'Reply A, B, C or D.';

        return implode("\n", $lines);
    }

    private function answerQuiz(string $user, string $letter): string
    {
        $id = (string) $this->store->get("bot:$user:quiz");
        $result = $this->quiz->answer($id, ord($letter) - 65);
        $this->store->delete("bot:$user:quiz");
        $head = $result['correct'] ? '✅ Correct!' : '❌ Not quite. The answer was ' . chr(65 + $result['correctIndex']) . '.';

        return $head . "\n" . $result['explanation'] . "\n\nSend *quiz* for another.";
    }
}
