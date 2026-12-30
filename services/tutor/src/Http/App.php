<?php

declare(strict_types=1);

namespace Tutor\Http;

use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\App as SlimApp;
use Slim\Exception\HttpException;
use Slim\Factory\AppFactory;
use Tutor\Bot\Bot;
use Tutor\Deps;
use Tutor\Tutor\Chat;
use Tutor\Tutor\Explainer;
use Tutor\Tutor\Quiz;
use Tutor\Upstream\PathfinderUnavailable;
use Tutor\WhatsApp\Webhook;

final class App
{
    /** @return SlimApp<ContainerInterface|null> */
    public static function create(Deps $d): SlimApp
    {
        $explainer = new Explainer($d->llm);
        $quiz = new Quiz($d->pathfinder, $d->store);
        $chat = new Chat($d->llm, $d->store, $d->pathfinder);
        $bot = new Bot($d->pathfinder, $explainer, $quiz, $chat, $d->store);
        $webhook = new Webhook($d->config->whatsappVerifyToken, $d->config->whatsappAppSecret, $bot, $d->messenger, $d->store);

        $app = AppFactory::create();
        $app->addBodyParsingMiddleware();
        $app->addRoutingMiddleware();
        self::errors($app);

        $app->get('/health', static fn (Request $q, Response $r) => Json::respond($r, ['status' => 'ok', 'service' => 'tutor']));

        $app->get('/v1/status', static fn (Request $q, Response $r) => Json::respond($r, [
            'llmConfigured' => $d->config->llmApiKey !== '',
            'llmModel' => $d->config->llmModel,
            'whatsappConfigured' => $d->config->whatsappToken !== '' && $d->config->whatsappPhoneId !== '' && $d->config->whatsappAppSecret !== '',
        ]));

        $app->post('/v1/explain', static function (Request $q, Response $r) use ($explainer) {
            $body = self::body($q);
            $results = $body['results'] ?? null;
            if (!is_array($results) || !array_is_list($results) || count($results) > 10) {
                throw new \InvalidArgumentException("'results' must be a list of at most 10 run summaries");
            }
            $question = (string) ($body['question'] ?? '');
            if (mb_strlen($question) > Chat::MAX_MESSAGE) {
                throw new \InvalidArgumentException('question is too long');
            }

            return Json::respond($r, $explainer->explainRun($results, $question));
        });

        $app->get('/v1/quiz', static fn (Request $q, Response $r) => Json::respond($r, $quiz->next()));

        $app->post('/v1/quiz/answer', static function (Request $q, Response $r) use ($quiz) {
            $body = self::body($q);
            $id = $body['id'] ?? null;
            $choice = $body['choice'] ?? null;
            if (!is_string($id) || preg_match('/^[a-f0-9]{8}$/', $id) !== 1 || !is_int($choice) || $choice < 0 || $choice > 3) {
                throw new \InvalidArgumentException("'id' and 'choice' (0-3) are required");
            }

            return Json::respond($r, $quiz->answer($id, $choice));
        });

        $app->post('/v1/chat', static function (Request $q, Response $r) use ($chat) {
            $body = self::body($q);

            return Json::respond($r, $chat->reply((string) ($body['sessionId'] ?? ''), (string) ($body['message'] ?? '')));
        });

        // Same brain as WhatsApp, so the website can demo the bot without a phone.
        $app->post('/v1/bot', static function (Request $q, Response $r) use ($bot) {
            $body = self::body($q);
            $user = (string) ($body['user'] ?? '');
            if (preg_match('/^[A-Za-z0-9_+\-]{1,64}$/', $user) !== 1) {
                throw new \InvalidArgumentException('user must be 1-64 letters, digits, - or _');
            }
            $text = (string) ($body['text'] ?? '');
            if (mb_strlen($text) > Chat::MAX_MESSAGE) {
                throw new \InvalidArgumentException('text is too long');
            }

            return Json::respond($r, ['reply' => $bot->reply('sim-' . $user, $text)]);
        });

        $app->get('/webhook/whatsapp', static function (Request $q, Response $r) use ($webhook) {
            $p = $q->getQueryParams();
            $challenge = $webhook->verify($p['hub_mode'] ?? $p['hub.mode'] ?? null, $p['hub_verify_token'] ?? $p['hub.verify_token'] ?? null, $p['hub_challenge'] ?? $p['hub.challenge'] ?? null);
            if ($challenge === null) {
                return Json::respond($r, ['error' => 'verification failed'], 403);
            }
            $r->getBody()->write($challenge);

            return $r->withHeader('Content-Type', 'text/plain');
        });

        $app->post('/webhook/whatsapp', static function (Request $q, Response $r) use ($webhook) {
            $raw = (string) $q->getBody();
            if (!$webhook->signatureValid($raw, $q->getHeaderLine('X-Hub-Signature-256') ?: null)) {
                return Json::respond($r, ['error' => 'invalid signature'], 401);
            }

            return Json::respond($r, ['handled' => $webhook->handle($raw)]);
        });

        return $app;
    }

    /** @return array<string,mixed> */
    private static function body(Request $req): array
    {
        $body = $req->getParsedBody();
        if (!is_array($body)) {
            throw new \InvalidArgumentException('Request body must be a JSON object');
        }

        return $body;
    }

    /** @param SlimApp<ContainerInterface|null> $app */
    private static function errors(SlimApp $app): void
    {
        $handler = static function (Request $req, \Throwable $e) use ($app): Response {
            $res = $app->getResponseFactory()->createResponse();
            [$status, $message] = match (true) {
                $e instanceof \InvalidArgumentException => [422, $e->getMessage()],
                $e instanceof PathfinderUnavailable => [502, 'The pathfinding engine is unavailable'],
                $e instanceof HttpException => [$e->getCode(), $e->getTitle()],
                default => [500, 'Internal server error'],
            };
            if ($status >= 500) {
                error_log(sprintf('[tutor] %s: %s in %s:%d', $e::class, $e->getMessage(), $e->getFile(), $e->getLine()));
            }

            return Json::respond($res, ['error' => $message], $status);
        };

        $app->addErrorMiddleware(false, true, true)->setDefaultErrorHandler($handler);
    }
}
