<?php

declare(strict_types=1);

namespace Pathfinder\Http;

use Psr\Http\Message\ResponseInterface as Response;

final class Json
{
    public static function respond(Response $response, mixed $data, int $status = 200): Response
    {
        $response->getBody()->write(json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES));

        return $response->withStatus($status)->withHeader('Content-Type', 'application/json');
    }
}
