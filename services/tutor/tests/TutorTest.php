<?php

declare(strict_types=1);

namespace Tutor\Tests;

use PHPUnit\Framework\TestCase;
use Random\Engine\Mt19937;
use Random\Randomizer;
use Tutor\Store\MemoryStore;
use Tutor\Tutor\Chat;
use Tutor\Tutor\Explainer;
use Tutor\Tutor\Quiz;

final class TutorTest extends TestCase
{
    /** @return list<array<string,mixed>> */
    private function sampleRun(): array
    {
        return [
            ['algorithm' => 'bfs', 'found' => true, 'cost' => 140.0, 'visited' => 90, 'pathLength' => 20],
            ['algorithm' => 'dfs', 'found' => true, 'cost' => 400.0, 'visited' => 60, 'pathLength' => 80],
            ['algorithm' => 'dijkstra', 'found' => true, 'cost' => 100.0, 'visited' => 100, 'pathLength' => 30],
            ['algorithm' => 'astar', 'found' => true, 'cost' => 100.0, 'visited' => 40, 'pathLength' => 30],
            ['algorithm' => 'greedy', 'found' => true, 'cost' => 130.0, 'visited' => 20, 'pathLength' => 25],
        ];
    }

    public function testOfflineExplanationIsComputedFromTheNumbers(): void
    {
        $out = (new Explainer(new FakeLlm()))->explainRun($this->sampleRun());
        $this->assertSame('offline', $out['source']);
        $this->assertStringContainsString('costs 100', $out['text']);
        $this->assertStringContainsString('A*, Dijkstra', str_replace('Dijkstra, A*', 'A*, Dijkstra', $out['text']));
        $this->assertStringContainsString('A* visited 40 nodes against Dijkstra\'s 100 (60% fewer)', $out['text']);
        $this->assertStringContainsString('Greedy', $out['text']);
        $this->assertStringContainsString('DFS', $out['text']);
        $this->assertStringContainsString('BFS minimises the number of steps', $out['text']);
    }

    public function testLlmReceivesVerifiedFactsAndIgnoresUnknownAlgorithms(): void
    {
        $llm = new FakeLlm('because heaps');
        $run = $this->sampleRun();
        $run[] = ['algorithm' => '<script>', 'found' => true, 'cost' => 1, 'visited' => 1, 'pathLength' => 1];
        $out = (new Explainer($llm))->explainRun($run, 'why is A* faster?');
        $this->assertSame(['text' => 'because heaps', 'source' => 'llm'], $out);
        $prompt = $llm->calls[0]['messages'][0]['content'];
        $this->assertStringContainsString('A*: found a path, path cost 100, 30 steps, 40 nodes visited', $prompt);
        $this->assertStringContainsString('why is A* faster?', $prompt);
        $this->assertStringNotContainsString('<script>', $prompt);
    }

    public function testNoPathExplanation(): void
    {
        $out = (new Explainer(new FakeLlm()))->explainRun([['algorithm' => 'bfs', 'found' => false, 'cost' => 0, 'visited' => 5, 'pathLength' => 0]]);
        $this->assertStringContainsString('None of the algorithms found a path', $out['text']);
    }

    public function testQuizAnswerKeyIsConsistentForManySeeds(): void
    {
        $pf = new FakePathfinder();
        for ($seed = 1; $seed <= 60; $seed++) {
            $store = new MemoryStore();
            $quiz = new Quiz($pf, $store, new Randomizer(new Mt19937($seed)));
            $q = $quiz->next();
            $this->assertCount(4, $q['options']);
            $this->assertSame(4, count(array_unique($q['options'])), 'options must be distinct');
            $right = $quiz->answer($q['id'], 0);
            $correctIndex = $right['correctIndex'];
            $this->assertTrue($quiz->answer($q['id'], $correctIndex)['correct']);
            $this->assertFalse($quiz->answer($q['id'], ($correctIndex + 1) % 4)['correct']);
        }
    }

    public function testSplQuestionKeyMatchesCatalog(): void
    {
        $pf = new FakePathfinder();
        $seen = 0;
        for ($seed = 1; $seed <= 200 && $seen < 5; $seed++) {
            $quiz = new Quiz($pf, new MemoryStore(), new Randomizer(new Mt19937($seed)));
            $q = $quiz->next();
            if (!str_starts_with($q['prompt'], 'Which PHP SPL class')) {
                continue;
            }
            $seen++;
            $isQueue = str_contains($q['prompt'], 'Breadth-First');
            $expected = $isQueue ? 'SplQueue' : 'SplPriorityQueue';
            $answer = $quiz->answer($q['id'], 0);
            $this->assertSame($expected, $q['options'][$answer['correctIndex']]);
        }
        $this->assertGreaterThan(0, $seen);
    }

    public function testRunQuestionKeyIsTheAlgorithmWithFewestVisits(): void
    {
        // FakePathfinder gives later algorithms more visits, so BFS (listed first) is the unique winner.
        $seen = 0;
        for ($seed = 1; $seed <= 300 && $seen < 5; $seed++) {
            $quiz = new Quiz(new FakePathfinder(), new MemoryStore(), new Randomizer(new Mt19937($seed)));
            $q = $quiz->next();
            if (!str_contains($q['prompt'], 'visits the fewest cities')) {
                continue;
            }
            $seen++;
            $answer = $quiz->answer($q['id'], 0);
            $this->assertSame('BFS', $q['options'][$answer['correctIndex']]);
            $this->assertStringContainsString('BFS 10', $answer['explanation']);
        }
        $this->assertGreaterThan(0, $seen);
    }

    public function testExpiredQuizThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new Quiz(new FakePathfinder(), new MemoryStore()))->answer('deadbeef', 0);
    }

    public function testChatKeepsHistoryAndValidatesInput(): void
    {
        $llm = new FakeLlm('ok');
        $chat = new Chat($llm, new MemoryStore(), new FakePathfinder());
        $chat->reply('sess-1', 'first');
        $chat->reply('sess-1', 'second');
        $messages = $llm->calls[1]['messages'];
        $this->assertSame(['first', 'ok', 'second'], array_column($messages, 'content'));
        $this->assertStringContainsString('Breadth-First Search', $llm->calls[0]['system']);

        foreach ([['sess-1', ''], ['sess-1', str_repeat('x', 501)], ['bad id!', 'hi']] as [$s, $m]) {
            try {
                $chat->reply($s, $m);
                $this->fail('expected validation error');
            } catch (\InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }
}
