<?php

declare(strict_types=1);

namespace Core;

use Core\Config\AbstractConfig;
use Core\DependencyInjection\Container;
use Core\Logging\Enums\LogLevel;
use Core\Logging\Services\LoggingService;
use Core\Routing\Router;
use Core\Routing\RouterInterface;
use Core\Routing\Services\RequestService;
use Core\Sessions\Services\SessionService;
use Core\Utility\Paths\Services\PathService;
use Core\Utility\Services\ClassFinderService;

// TODO(Sam): Something about the Kernel feels messy
class Kernel
{
    public readonly Container $container;

    private readonly LoggingService $loggingService;
    private readonly RouterInterface $routingService;

    /** @var list<AbstractConfig> */
    private array $configClasses = [];

    public function __construct(
        public readonly string $workerId,
    ) {
        $this->container = Container::getInstance();
        $this->loggingService = $this->container->get(LoggingService::class);
        $this->loggingService::setWorkerId($this->workerId);

        $configFileReflectionClasses = $this->container->get(ClassFinderService::class)->byExtension(
            PathService::fromProjectDirectory('App', 'Config'),
            AbstractConfig::class,
        );

        foreach ($configFileReflectionClasses as $configFileReflectionClass) {
            $this->configClasses[] = $this->container->get($configFileReflectionClass->name);
        }
    }

    public function boot(): void
    {
        // Pre-boot configs

        foreach ($this->configClasses as $configFile) {
            $configFile->onKernelBoot($this);
        }

        // Boot

        $this->loggingService->log('Booting kernel');
        $this->routingService = $this->container->get(Router::class);
    }

    public function handleRequest(): void
    {
        $this->container->clearCache();

        $exception = null;
        try {
            SessionService::startSession();

            $this->loggingService->log('Request sent', LogLevel::Info);
            $request = RequestService::buildRequestFromGlobals();
            foreach ($this->configClasses as $configFile) {
                $configFile->preRequest($this, $request);
            }
            $response = $this->routingService->handleRequest($request);
            $this->loggingService->log('Response received', LogLevel::Info);

            header("Content-Type: {$response->contentType}");
            foreach ($response->headers as $name => $value) {
                header("{$name}: {$value}");
            }
            http_response_code($response->responseCode->value);
            echo $response->content;
        } catch (\Throwable $th) {
            $exception = $th;
        }

        SessionService::closeSession();

        if ($exception !== null) {
            $this->loggingService->log('Fatal error', LogLevel::Error);

            throw $exception;
        }
    }

    public function shutdown(): void
    {
        foreach ($this->configClasses as $configFile) {
            $configFile->preKernelShutdown($this);
        }
        $this->loggingService->log('Shutting down');
        $this->loggingService->writeLogs(PathService::fromProjectDirectory('Logs', 'log.log'));
    }
}
