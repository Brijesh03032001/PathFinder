<?php

declare(strict_types=1);

namespace Pathfinder\Http;

use Pathfinder\Map\UsaMap;
use Pathfinder\Maze\MazeFactory;
use Pathfinder\Search\AlgorithmRegistry;
use Pathfinder\Search\Catalog;
use Pathfinder\Search\GridSpace;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\App as SlimApp;
use Slim\Exception\HttpException;
use Slim\Factory\AppFactory;

final class App
{
    private const MAX_GRID_SIDE = 81;

    /** @return SlimApp<ContainerInterface|null> */
    public static function create(string $dataDir): SlimApp
    {
        $algorithms = new AlgorithmRegistry();
        $mazes = new MazeFactory();
        $map = new UsaMap($dataDir . '/usa.json');

        $app = AppFactory::create();
        $app->addBodyParsingMiddleware();
        $app->addRoutingMiddleware();
        self::errors($app);

        $app->get('/health', static fn (Request $req, Response $res) => Json::respond($res, ['status' => 'ok', 'service' => 'pathfinder']));

        $app->get('/v1/algorithms', static fn (Request $req, Response $res) => Json::respond($res, [
            'algorithms' => Catalog::all(),
            'mazeGenerators' => $mazes->ids(),
        ]));

        $app->get('/v1/map', static fn (Request $req, Response $res) => Json::respond($res, $map->toArray()));

        $app->post('/v1/maze/generate', static function (Request $req, Response $res) use ($mazes) {
            $body = self::body($req);
            $maze = $mazes->get(Input::string($body, 'generator', 'backtracker'))->generate(
                Input::int($body, 'rows', 21),
                Input::int($body, 'cols', 21),
                Input::int($body, 'seed', random_int(1, 999999), 0, 4294967295),
                Input::float($body, 'loops', 0.0, 0.0, 1.0),
                Input::float($body, 'mud', 0.0, 0.0, 1.0),
            );

            return Json::respond($res, $maze->toArray());
        });

        $app->post('/v1/grid/solve', static function (Request $req, Response $res) use ($algorithms) {
            $body = self::body($req);
            $grid = self::grid($body);
            $start = Input::int($body, 'start', null, 0, $grid->size() - 1);
            $goal = Input::int($body, 'goal', null, 0, $grid->size() - 1);
            if ($grid->isBlocked($start) || $grid->isBlocked($goal)) {
                throw new \InvalidArgumentException('start and goal must not be walls');
            }
            $includeTrace = ($body['trace'] ?? true) !== false;

            $results = [];
            foreach (Input::algorithms($body, $algorithms) as $id) {
                $result = $algorithms->get($id)->search($grid, $start, $goal);
                $results[] = $includeTrace ? $result->toArray() : $result->summary();
            }

            return Json::respond($res, ['results' => $results]);
        });

        $app->post('/v1/map/route', static function (Request $req, Response $res) use ($algorithms, $map) {
            $body = self::body($req);
            $from = Input::string($body, 'from');
            $to = Input::string($body, 'to');
            $blocked = $body['blocked'] ?? [];
            if (!is_array($blocked) || !array_is_list($blocked) || count($blocked) > 20) {
                throw new \InvalidArgumentException("'blocked' must be a list of at most 20 city ids");
            }
            foreach ($blocked as $id) {
                if (!is_string($id)) {
                    throw new \InvalidArgumentException("'blocked' must contain city id strings");
                }
            }
            if (in_array($from, $blocked, true) || in_array($to, $blocked, true)) {
                throw new \InvalidArgumentException('from and to cannot be closed');
            }
            $space = $map->space($blocked);
            $start = $map->nodeOf($from);
            $goal = $map->nodeOf($to);
            $includeTrace = ($body['trace'] ?? true) !== false;

            $results = [];
            foreach (Input::algorithms($body, $algorithms) as $id) {
                $result = $algorithms->get($id)->search($space, $start, $goal);
                $row = $includeTrace ? $result->toArray() : $result->summary();
                $row['pathIds'] = array_map(static fn (int $n) => $map->city($n)->id, $result->path);
                $row['miles'] = round($result->cost, 1);
                $row['driveHours'] = round($result->cost / 62, 1);
                $results[] = $row;
            }

            return Json::respond($res, ['from' => $from, 'to' => $to, 'blocked' => $blocked, 'results' => $results]);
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

    /** @param array<string,mixed> $body */
    private static function grid(array $body): GridSpace
    {
        $rows = Input::int($body, 'rows', null, 2, self::MAX_GRID_SIDE);
        $cols = Input::int($body, 'cols', null, 2, self::MAX_GRID_SIDE);
        $cells = $body['cells'] ?? null;
        if (!is_array($cells) || !array_is_list($cells) || count($cells) !== $rows * $cols) {
            throw new \InvalidArgumentException("'cells' must be a list of rows*cols integers");
        }
        foreach ($cells as $cell) {
            if (!is_int($cell) || $cell < 0 || $cell > 2) {
                throw new \InvalidArgumentException('cell values must be 0 (open), 1 (wall) or 2 (mud)');
            }
        }

        return new GridSpace($cells, $rows, $cols);
    }

    /** @param SlimApp<ContainerInterface|null> $app */
    private static function errors(SlimApp $app): void
    {
        $handler = static function (Request $req, \Throwable $e) use ($app): Response {
            $res = $app->getResponseFactory()->createResponse();
            [$status, $message] = match (true) {
                $e instanceof \InvalidArgumentException => [422, $e->getMessage()],
                $e instanceof HttpException => [$e->getCode(), $e->getTitle()],
                default => [500, 'Internal server error'],
            };
            if ($status === 500) {
                error_log(sprintf('[pathfinder] %s: %s in %s:%d', $e::class, $e->getMessage(), $e->getFile(), $e->getLine()));
            }

            return Json::respond($res, ['error' => $message], $status);
        };

        $middleware = $app->addErrorMiddleware(false, true, true);
        $middleware->setDefaultErrorHandler($handler);
    }
}
