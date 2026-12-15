<?php

namespace RavenDB\Exceptions;

class IllegalArgumentException extends RavenException
{
    public function __construct($message = "", ?\Throwable $cause = null)
    {
        parent::__construct($message, $cause);
    }
}
