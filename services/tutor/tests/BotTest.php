<?php

declare(strict_types=1);

namespace Tutor\Tests;

use PHPUnit\Framework\TestCase;
use Random\Engine\Mt19937;
use Random\Randomizer;
use Tutor\Bot\Bot;
use Tutor\Store\MemoryStore;
use Tutor\Tutor\Chat;
use Tutor\Tutor\CityResolver;
use Tutor\Tutor\Explainer;
use Tutor\Tutor\Quiz;

final class BotTest extends TestCase
{
    private function bot(?FakeLlm $llm = null, ?MemoryStore $store = null): Bot
    {
        $llm ??= new FakeLlm();
        $store ??= new MemoryStore();
        $pf = new FakePathfinder();

        return new Bot($pf, new Explainer($llm), new Quiz($pf, $store, new Randomizer(new Mt19937(7))), new Chat($llm, $store, $pf), $store);
    }

    public function testHelp(): void
    {
        $this->assertStringContainsString('route Seattle to Miami', $this->bot()->reply('u', 'help'));
    }

    public function testRouteComparesAllAlgorithms(): void
    {
        $reply = $this->bot()->reply('u', 'route Seattle to Sacramento');
        $this->assertStringContainsString('Seattle → Sacramento', $reply);
        $this->assertStringContainsString('*BFS*', $reply);
        $this->assertStringContainsString('*A-star*', $reply);
        $this->assertDoesNotMatchRegularExpression('/A\\*/', $reply, 'a literal asterisk would break WhatsApp bold');
        $this->assertStringContainsString('💡', $reply);
    }

    public function testRouteWithSingleAlgorithmListsPath(): void
    {
        $reply = $this->bot()->reply('u', 'route seattle to sacramento using astar');
        $this->assertStringContainsString('Seattle → Portland → Sacramento', $reply);
        $this->assertStringNotContainsString('*BFS*', $reply);
    }

    public function testRouteAvoiding(): void
    {
        $reply = $this->bot()->reply('u', 'route Seattle to Sacramento avoiding Portland');
        $this->assertStringContainsString('(avoiding Portland)', $reply);
    }

    public function testRouteErrorsAreFriendly(): void
    {
        $bot = $this->bot();
        $this->assertStringContainsString("don't know 'Atlantis'", $bot->reply('u', 'route Seattle to Atlantis'));
        $this->assertStringContainsString('Say it like', $bot->reply('u', 'route nowhere'));
        $this->assertStringContainsString('different cities', $bot->reply('u', 'route Seattle to Seattle'));
        $this->assertStringContainsString('cannot avoid', $bot->reply('u', 'route Seattle to Sacramento avoiding Seattle'));
        $this->assertStringContainsString('Unknown algorithm', $bot->reply('u', 'route Seattle to Sacramento using teleport'));
    }

    public function testExplainCardNeedsNoLlm(): void
    {
        $llm = new FakeLlm();
        $reply = $this->bot($llm)->reply('u', 'explain a*');
        $this->assertStringContainsString('SplPriorityQueue', $reply);
        $this->assertSame([], $llm->calls);
    }

    public function testQuizFlowAcceptsAnswerOnceThenReturnsToChat(): void
    {
        $store = new MemoryStore();
        $bot = $this->bot(new FakeLlm('chat answer'), $store);
        $question = $bot->reply('u', 'quiz');
        $this->assertMatchesRegularExpression('/A\) .*\nB\) .*\nC\) .*\nD\) /s', $question);

        $result = $bot->reply('u', 'a');
        $this->assertMatchesRegularExpression('/Correct|Not quite/', $result);

        // The quiz is consumed, so a bare "b" is now just chat.
        $this->assertSame('chat answer', $bot->reply('u', 'b'));
    }

    public function testFreeTextGoesToChatWithOfflineFallback(): void
    {
        $this->assertSame('hello from llm', $this->bot(new FakeLlm('hello from llm'))->reply('u', 'what is a heap?'));
        $this->assertStringContainsString('Offline answer', $this->bot()->reply('u', 'tell me about a* please'));
    }

    public function testCityResolver(): void
    {
        $r = new CityResolver((new FakePathfinder())->cities());
        $this->assertSame('nyc', $r->resolve('New York'));
        $this->assertSame('nyc', $r->resolve('NYC'));
        $this->assertSame('nyc', $r->resolve('ny'));
        $this->assertSame('sea', $r->resolve('seat'));
        $this->assertNull($r->resolve('r'), 'ambiguous prefix (Richmond, Raleigh) must not guess');
        $this->assertNull($r->resolve('???'));
    }
}
