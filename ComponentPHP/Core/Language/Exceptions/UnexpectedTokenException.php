<?php

declare(strict_types=1);

namespace Core\Language\Exceptions;

class UnexpectedTokenException extends \Exception
{
    // @mago-expect lint:sensitive-parameter
    public function __construct(string $token, ?string $details = null)
    {
        $message = "'{$token}' was unexpected.";
        if ($details !== null) {
            $message .= " {$details}";
        }

        parent::__construct($message);
    }
}
