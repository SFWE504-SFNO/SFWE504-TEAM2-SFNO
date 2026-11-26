<?php

class ApiKeyException extends RuntimeException
{
    public function __construct(
        string $message = 'Invalid API Key'
    ) {
        parent::__construct(
            $message,
            401
        );
    }
}
