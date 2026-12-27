<?php

declare(strict_types=1);

namespace Core\Language\Parsers\Components;

use Core\Language\Exceptions\Components\NestedAssetLoadException;
use Core\Language\Exceptions\Components\NestedComponentException;
use Core\Language\Exceptions\ParseException;
use Core\Language\Exceptions\UnclosedTokenException;
use Core\Language\Exceptions\UnexpectedTokenException;
use Core\Language\Nodes\AbstractNode;
use Core\Language\Nodes\BranchNodeInterface;
use Core\Language\Nodes\Components\AssetDumpNode;
use Core\Language\Nodes\Components\AssetLoadNode;
use Core\Language\Nodes\Components\ComponentNode;
use Core\Language\Nodes\Components\RootNode;
use Core\Language\Nodes\Components\VariableNode;
use Core\Language\Nodes\StringValueNode;
use Core\Language\Parsers\AbstractParser;
use Core\Language\Tokens\AbstractToken;
use Core\Language\Tokens\Components\AssetDumpToken;
use Core\Language\Tokens\Components\AssetLoadEndToken;
use Core\Language\Tokens\Components\AssetLoadStartToken;
use Core\Language\Tokens\Components\BodyToken;
use Core\Language\Tokens\Components\ComponentEndToken;
use Core\Language\Tokens\Components\ComponentStartToken;
use Core\Language\Tokens\Components\VariableToken;

// @mago-expect lint:sensitive-parameter,kan-defect
class ComponentParser extends AbstractParser
{
    // TODO(Sam): The generator is cool but a simple integer might be better

    #[\Override]
    protected function runParse(array $tokens): RootNode
    {
        $generator = $this->tokenGenerator($tokens);

        $rootNode = new RootNode();
        while ($generator->valid()) {
            $nextNode = $this->matchToken($generator, $rootNode, $generator->current());
            $rootNode->addChild($nextNode);
            $generator->next();
        }

        return $rootNode;
    }

    /**
     * @param \Generator<int, AbstractToken, void, void> $generator
     */
    private function matchToken(\Generator $generator, BranchNodeInterface $parent, AbstractToken $token): AbstractNode
    {
        return match ($token::class) {
            BodyToken::class => new StringValueNode($parent, $token->body),
            ComponentStartToken::class => $this->parseComponent($generator, $parent, $token),
            VariableToken::class => $this->parseVariable($generator, $parent, $token),
            AssetLoadStartToken::class => $this->parseAssetLoad($generator, $parent, $token),
            AssetDumpToken::class => $this->parseAssetDump($generator, $parent, $token),
            default => throw new ParseException($token::class),
        };
    }

    /**
     * @param \Generator<int, AbstractToken, void, void> $generator
     */
    private function parseComponent(
        \Generator $generator,
        BranchNodeInterface $parent,
        ComponentStartToken $token,
    ): ComponentNode {
        if (!$parent instanceof RootNode) {
            throw new NestedComponentException();
        }

        $node = new ComponentNode($parent, $token->getName());
        while (($token = $this->getNext($generator)) !== null) {
            if ($token instanceof ComponentEndToken) {
                return $node;
            }
            $node->addChild($this->matchToken($generator, $node, $token));
        }

        throw new UnclosedTokenException(ComponentStartToken::class);
    }

    private function parseVariable(
        \Generator $_generator,
        BranchNodeInterface $parent,
        VariableToken $token,
    ): VariableNode {
        return new VariableNode($parent, $token->getName());
    }

    private function parseAssetLoad(
        \Generator $generator,
        BranchNodeInterface $parent,
        AssetLoadStartToken $token,
    ): AssetLoadNode {
        if (!$parent instanceof ComponentNode) {
            throw new NestedAssetLoadException();
        }

        $node = new AssetLoadNode($parent, $token->getName());
        while (($token = $this->getNext($generator)) !== null) {
            if ($token instanceof AssetLoadEndToken) {
                return $node;
            }

            if (!$token instanceof BodyToken) {
                throw new UnexpectedTokenException(
                    $token::class,
                    'Only regular body can be used inside an asset load sequence',
                );
            }

            $node->addChild($this->matchToken($generator, $node, $token));
        }

        throw new UnclosedTokenException(AssetLoadEndToken::class);
    }

    private function parseAssetDump(
        \Generator $_generator,
        BranchNodeInterface $parent,
        AssetDumpToken $token,
    ): AssetDumpNode {
        return new AssetDumpNode($parent, $token->getName());
    }

    /**
     * @param list<AbstractToken> $tokens
     *
     * @return \Generator<int, AbstractToken, void, void>
     */
    private function tokenGenerator(array $tokens): \Generator
    {
        foreach ($tokens as $token) {
            yield $token;
        }
    }

    /**
     * @param \Generator<int, AbstractToken, void, void> $generator
     */
    private function getNext(\Generator $generator): ?AbstractToken
    {
        $generator->next();
        if (!$generator->valid()) {
            return null;
        }

        return $generator->current();
    }
}
