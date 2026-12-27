<?php

declare(strict_types=1);

namespace Core\Language\Tokenizers\Components;

use Core\Language\Tokenizers\AbstractTokenizer;
use Core\Language\Tokens\AbstractToken;
use Core\Language\Tokens\Components\AbstractControlSequenceToken;
use Core\Language\Tokens\Components\AssetDumpToken;
use Core\Language\Tokens\Components\AssetLoadEndToken;
use Core\Language\Tokens\Components\AssetLoadStartToken;
use Core\Language\Tokens\Components\ComponentEndToken;
use Core\Language\Tokens\Components\ComponentStartToken;
use Core\Language\Tokens\Components\VariableToken;
use Core\Logging\Enums\LogLevel;

class ComponentTokenizer extends AbstractTokenizer
{
    /** @var array<string, \Closure(): void> */
    private array $controlKeys;
    private int $longestKey;

    #[\Override]
    protected function setup(): void
    {
        $this->controlKeys = [
            ComponentStartToken::getIdentifier() => function (): void {
                $this->captureControlSequence(ComponentStartToken::class);
            },
            ComponentEndToken::getIdentifier() => function (): void {
                $this->captureControlSequence(ComponentEndToken::class);
            },
            VariableToken::getIdentifier() => function (): void {
                $this->captureControlSequence(VariableToken::class);
            },
            AssetLoadStartToken::getIdentifier() => function (): void {
                $this->captureControlSequence(AssetLoadStartToken::class);
            },
            AssetLoadEndToken::getIdentifier() => function (): void {
                $this->captureControlSequence(AssetLoadEndToken::class);
            },
            AssetDumpToken::getIdentifier() => function (): void {
                $this->captureControlSequence(AssetDumpToken::class);
            },
        ];
        $this->longestKey = max(array_map(static fn(string $key): int => strlen($key), array_keys($this->controlKeys)));
    }

    /**
     * @return \Closure(): void|null
     */
    #[\Override]
    protected function handle(string $char): ?\Closure
    {
        if ($char !== '!') {
            return null;
        }

        $buffer = $this->quickPeek(3);
        if ($buffer !== AbstractControlSequenceToken::CONTROL_START) {
            return null;
        }

        for ($i = $this->longestKey; $i > 0; $i--) {
            $controlKey = $this->controlKeys[$this->quickPeek($i)] ?? null;
            if ($controlKey === null) {
                continue;
            }

            return $controlKey;
        }

        // @mago-expect analysis:possibly-invalid-argument (Longest key will be > 0)
        $this->loggingService->log(
            "Something looked like a control sequence: '{$this->quickPeek($this->longestKey)}'",
            LogLevel::Warning,
        );

        return null;
    }

    /**
     * @param class-string<AbstractToken> $sequence
     */
    private function captureControlSequence(string $sequence): void
    {
        while ($this->consume() !== AbstractControlSequenceToken::CONTROL_END) {
            if ($this->isEof()) {
                throw new \Exception("Reached end of file while parsing {$sequence}");
            }
        }

        if ($sequence !== VariableToken::class && $this->quickPeek(1) === "\n") {
            $this->consume();
        }

        $this->captureBlock($sequence);
    }

    /**
     * @param positive-int $steps
     */
    private function quickPeek(int $steps): string
    {
        return implode('', $this->peek($steps));
    }
}
