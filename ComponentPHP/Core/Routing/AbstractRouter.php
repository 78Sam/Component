<?php

declare(strict_types=1);

namespace Core\Routing;

use Core\DependencyInjection\Container;
use Core\DependencyInjection\Services\ReflectionService;
use Core\Logging\Enums\LogLevel;
use Core\Logging\Services\LoggingService;
use Core\Middleware\Attributes\MiddlewareAttributeInterface;
use Core\Routing\Attributes\Route;
use Core\Routing\Controllers\AbstractController;
use Core\Routing\Models\Metadata\SiteMap;
use Core\Routing\Models\Metadata\SiteMapEntry;
use Core\Routing\Models\Requests\AbstractRequest;
use Core\Routing\Models\Responses\Response;
use Core\Utility\Paths\Services\PathService;
use Core\Utility\Services\ClassFinderService;

// @mago-expect lint:cyclomatic-complexity,kan-defect
abstract class AbstractRouter implements RouterInterface
{
    protected readonly SiteMap $siteMap;

    public function __construct(
        protected readonly LoggingService $loggingService,
        private readonly ClassFinderService $classFinderService,
    ) {
        $this->siteMap = $this->getSiteMap();
    }

    /**
     * @return list<string>
     */
    abstract protected function getControllerFolders(): array;

    protected function findRoute(AbstractRequest $request): ?SiteMapEntry
    {
        $siteMapEntry = $this->siteMap->getSiteMapEntryByRoute($request->route);
        if ($siteMapEntry !== null) {
            $this->loggingService->log("Found static route for '{$request->route}'", LogLevel::Success);

            return $siteMapEntry;
        }

        // Its likely that the request is for a dynamic route e.g. /user/{id:[0-9]+}/edit

        $dynamicSiteMapEntries = $this->siteMap->getDynamicSiteMapEntries();
        foreach ($dynamicSiteMapEntries as $dynamicSiteMapEntry) {
            // #'s to avoid the pain of escaping all the /'s
            if (preg_match($dynamicSiteMapEntry->asPattern(), $request->route) === 1) {
                $this->loggingService->log("Found static route for '{$request->route}'", LogLevel::Success);

                return $dynamicSiteMapEntry;
            }
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    protected function buildDynamicRequestParameters(SiteMapEntry $siteMapEntry, AbstractRequest $request): array
    {
        if (!$siteMapEntry->isDynamic()) {
            return [];
        }

        $explodedRoute = PathService::splitRoute($request->route);
        if (count($explodedRoute) !== count($siteMapEntry->routeSegments)) {
            throw new \LogicException(
                "Routes should match after \$this->findRoute(), '{$request->route}' vs '{$siteMapEntry->route}'",
            );
        }

        $dynamicParameters = [];
        foreach ($siteMapEntry->routeSegments as $index => $segment) {
            if (!$segment->isDynamic) {
                continue;
            }

            $segmentVariable = $segment->variable;
            if ($segmentVariable === null) { // Really just for Mago
                throw new \LogicException('Segment variable cannot be null for a dynamic route');
            }

            $explodedRouteSegment = $explodedRoute[$index] ?? null;
            if ($explodedRouteSegment === null) { // Really just for Mago
                throw new \LogicException('Exploded route and site map entries should be same length');
            }

            $dynamicParameters[$segmentVariable] = $explodedRouteSegment;
        }

        return $dynamicParameters;
    }

    protected function runMiddleware(SiteMapEntry $siteMapEntry, AbstractRequest $request): ?Response
    {
        $applyMiddleware = static function (
            \ReflectionClass|\ReflectionMethod $middlewareTarget,
            AbstractRequest $request,
        ): ?Response {
            $middlewareAttributes = $middlewareTarget->getAttributes(
                MiddlewareAttributeInterface::class,
                \ReflectionAttribute::IS_INSTANCEOF,
            );

            foreach ($middlewareAttributes as $methodMiddlewareAttribute) {
                $methodMiddlewareAttributeInstance = Container::getInstance()->get($methodMiddlewareAttribute->name);
                $middlewareResult = $methodMiddlewareAttributeInstance->apply($request);
                if ($middlewareResult !== null) {
                    return $middlewareResult;
                }
            }

            return null;
        };

        $classMiddlewareResponse = $applyMiddleware($siteMapEntry->controller, $request);
        if ($classMiddlewareResponse !== null) {
            return $classMiddlewareResponse;
        }

        $methodMiddlewareResponse = $applyMiddleware($siteMapEntry->method, $request);
        if ($methodMiddlewareResponse !== null) {
            return $methodMiddlewareResponse;
        }

        return null;
    }

    private function getSiteMap(): SiteMap
    {
        $this->loggingService->log('Building site map');

        $siteMap = new SiteMap();

        $controllers = [];
        foreach ($this->getControllerFolders() as $controllerFolder) {
            $this->loggingService->log("Searching folder: '{$controllerFolder}'", LogLevel::Debug);
            $foundControllers = $this->classFinderService->byExtension($controllerFolder, AbstractController::class);
            foreach ($foundControllers as $foundController) {
                $this->loggingService->log("Found controller: '{$foundController->name}'", LogLevel::Debug);
                $controllers[] = $foundController;
            }
        }

        foreach ($controllers as $controller) {
            $methodAttributes = ReflectionService::getAttributesOnClassMethods(Route::class, $controller);

            foreach ($methodAttributes as $methodAttribute) {
                $routeInstance = $methodAttribute->attribute->newInstance();

                foreach ($routeInstance->routes as $route) {
                    $siteMap->add(
                        new SiteMapEntry(
                            $routeInstance->name,
                            $route,
                            $methodAttribute->attribute,
                            $controller,
                            $methodAttribute->method,
                        ),
                    );
                }
            }
        }

        return $siteMap;
    }
}
