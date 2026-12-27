<?php

declare(strict_types=1);

namespace Core\Language\Tokenizers;

use Core\Debug\DebugMetrics;
use Core\Language\Tokens\AbstractToken;
use Core\Language\Tokens\Components\BodyToken;
use Core\Logging\Enums\LogLevel;
use Core\Logging\Services\LoggingService;

abstract class AbstractTokenizer
{
    private string $context = '';
    private int $leftPosition = 0;
    private int $rightPosition = 0;
    private int $contextLength = 0;

    /** @var list<AbstractToken> */
    private array $result = [];

    public function __construct(
        protected readonly LoggingService $loggingService,
    ) {
        $this->setup();
    }

    abstract protected function setup(): void;

    abstract protected function handle(string $char): ?\Closure;

    /**
     * @return list<AbstractToken>
     */
    public function tokenize(string $context): array
    {
        $this->context = $context;
        $this->leftPosition = 0;
        $this->rightPosition = 0;
        $this->contextLength = strlen($this->context);
        $this->result = [];

        $run = function () {
            while (!$this->isEof()) {
                $nextChar = $this->peek(1)[0];
                if ($nextChar === null) {
                    throw new \LogicException('Null next char should have been caught by EOF check');
                }

                $handler = $this->handle($nextChar);
                if ($handler) {
                    $this->captureBlock(BodyToken::class);
                    $handler();

                    if ($this->isEof()) {
                        break;
                    }

                    continue;
                }

                $this->consume();
            }
        };

        $performanceReport = DebugMetrics::benchmark($run);
        $timeTakenSeconds = $performanceReport->timeTaken()['seconds'];
        $tokensGenerated = count($this->result);

        $this->loggingService->log(
            "Generated a total of {$tokensGenerated} tokens in {$timeTakenSeconds}s",
            LogLevel::Performance,
        );

        return $this->result;
    }

    protected function isEof(): bool
    {
        return $this->rightPosition >= $this->contextLength;
    }

    /**
     * @param positive-int $steps
     *
     * @return non-empty-list<?string>
     */
    protected function peek(int $steps): array
    {
        $chars = [];
        for ($index = 0; $index < $steps; $index++) {
            $chars[] = $this->context[$this->rightPosition + $index] ?? null;
        }

        return $chars;
    }

    protected function consume(): string
    {
        if ($this->isEof()) {
            throw new \Exception('Attempted to read beyond EOF');
        }

        return $this->context[$this->rightPosition++];
    }

    /**
     * @param class-string<AbstractToken> $block
     */
    protected function captureBlock(string $block): self
    {
        $slice = substr($this->context, $this->leftPosition, $this->rightPosition - $this->leftPosition);
        $this->result[] = new $block($this->leftPosition, $this->rightPosition, $slice);
        $this->leftPosition = $this->rightPosition;

        return $this;
    }
}
