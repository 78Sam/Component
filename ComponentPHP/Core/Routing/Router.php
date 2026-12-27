<?php

declare(strict_types=1);

namespace Core\Routing;

use Core\DependencyInjection\Container;
use Core\DependencyInjection\Services\ReflectionService;
use Core\Logging\Enums\LogLevel;
use Core\Routing\Enums\ResponseCode;
use Core\Routing\Models\Requests\AbstractRequest;
use Core\Routing\Models\Requests\Request;
use Core\Routing\Models\Responses\Response;
use Core\Utility\Paths\Services\PathService;

class Router extends AbstractRouter
{
    #[\Override]
    protected function getControllerFolders(): array
    {
        return [
            PathService::fromProjectDirectory('App', 'Controllers'),
        ];
    }

    #[\Override]
    public function handleRequest(AbstractRequest $request): Response
    {
        $siteMapEntry = $this->findRoute($request);
        if ($siteMapEntry === null) {
            $this->loggingService->log("No route found for '{$request->route}'", LogLevel::Warning);

            return new Response('<h1>404</h1>', ResponseCode::NotFound);
        }

        $route = $siteMapEntry->routeAttribute->newInstance();
        if ($route->HTTPVerbs !== [] && !in_array($request->method, $route->HTTPVerbs, true)) {
            $this->loggingService->log("Wrong HTTP verb for '{$request->route}'", LogLevel::Warning);

            return new Response('<h1>405</h1>', ResponseCode::MethodNotAllowed);
        }

        $middlewareResponse = $this->runMiddleware($siteMapEntry, $request);
        if ($middlewareResponse !== null) {
            return $middlewareResponse;
        }

        $parameters = [];
        if ($siteMapEntry->isDynamic()) {
            $parameters = $this->buildDynamicRequestParameters($siteMapEntry, $request);
        }

        // Add the request if its needed

        foreach ($siteMapEntry->method->getParameters() as $parameter) {
            if (array_first(ReflectionService::getTypes($parameter)) === Request::class) {
                $parameters[$parameter->name] = $request;

                break;
            }
        }

        $container = Container::getInstance();

        $methodParameters = $container->buildMethodParameters($siteMapEntry->method, $parameters);

        $response = $siteMapEntry->method->invoke(
            $container->get($siteMapEntry->controller->name),
            ...$methodParameters,
        );
        if (!$response instanceof Response) {
            throw new \LogicException("Controller method '{$siteMapEntry->method->name}' must return a Response");
        }

        return $response;
    }

    // public function tunnelRequest(string $path): Response
    // {
    // }
}
