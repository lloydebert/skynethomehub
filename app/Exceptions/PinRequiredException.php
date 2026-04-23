<?php

namespace App\Exceptions;

class PinRequiredException extends \RuntimeException
{
    public function __construct(public readonly string $actionKey, string $message = 'PIN required')
    {
        parent::__construct($message);
    }
}
