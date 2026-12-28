<?php

declare(strict_types=1);

namespace Core\Routing\Services;

use Core\Routing\Enums\RequestMethods;
use Core\Routing\Models\Requests\AbstractRequest;
use Core\Routing\Models\Requests\HTMXRequest;
use Core\Routing\Models\Requests\Request;
use Core\Utility\Paths\Services\PathService;
use Core\Utility\Validators\Implementations\SimpleParser;

class RequestService
{
    public static function buildRequestFromGlobals(): AbstractRequest
    {
        $validator = new SimpleParser($_SERVER);

        $httpsScheme = $validator->validateWithDefault('HTTPS', $validator->validateString(...), 'off');
        $httpsScheme = in_array($httpsScheme, ['', 'off'], true) ? 'HTTP' : 'HTTPS';

        $host = $validator->validate('SERVER_NAME', $validator->validateString(...));
        $scheme = $validator->validateWithDefault('REQUEST_SCHEME', $validator->validateString(...), $httpsScheme);
        $route = $validator->validate('REQUEST_URI', $validator->validateString(...));
        $port = $validator->validate('SERVER_PORT', $validator->validateInt(...));
        $queryString = $validator->validateWithDefault('QUERY_STRING', $validator->validateString(...), '');
        $requestMethod = $validator->validate('REQUEST_METHOD', $validator->validateString(...));
        $requestTime = $validator->validate('REQUEST_TIME', $validator->validateInt(...));

        $request = new Request(
            host: $host,
            scheme: strtoupper($scheme),
            route: static::normaliseRoute($route),
            port: $port,
            queryString: $queryString,
            method: RequestMethods::from($requestMethod),
            requestTime: $requestTime,
            serverTime: time(),
            get: $_GET,
            post: $_POST,
            files: $_FILES,
            cookies: $_COOKIE,
            server: $_SERVER,
        );

        if (self::isHTMXRequest()) {
            return HTMXRequest::fromRequest($request);
        }

        return $request;
    }

    public static function normaliseRoute(string $route): string
    {
        return '/' . trim(PathService::normalisePath($route), '/');
    }

    private static function isHTMXRequest(): bool
    {
        if (array_key_exists('HTTP_HX_REQUEST', $_SERVER)) {
            return true;
        }

        if (array_key_exists('HTTP_HX_HISTORY_RESTORE_REQUEST', $_SERVER)) {
            return true;
        }

        return false;
    }
}
