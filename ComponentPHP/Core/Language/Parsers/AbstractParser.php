<?php

declare(strict_types=1);

namespace Core\Language\Parsers;

use Core\Debug\DebugMetrics;
use Core\Language\Nodes\Components\RootNode;
use Core\Language\Tokens\AbstractToken;
use Core\Logging\Enums\LogLevel;
use Core\Logging\Services\LoggingService;

abstract class AbstractParser implements ParserInterface
{
    public function __construct(
        protected readonly LoggingService $loggingService,
    ) {}

    /**
     * @param list<AbstractToken> $tokens
     */
    #[\Override]
    public function parse(array $tokens): RootNode
    {
        $performanceReport = DebugMetrics::benchmark(fn() => $this->runParse($tokens));
        $timeTakenSeconds = $performanceReport->timeTaken()['seconds'];
        $this->loggingService->log("Parsed in {$timeTakenSeconds}s", LogLevel::Performance);

        return $performanceReport->returnValue;
    }

    /**
     * @param list<AbstractToken> $tokens
     */
    abstract protected function runParse(array $tokens): RootNode;
}
