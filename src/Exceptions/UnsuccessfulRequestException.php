<?php

namespace RavenDB\Exceptions;

use Throwable;

class UnsuccessfulRequestException extends RavenException
{
    public function __construct(string $message, ?Throwable $previous = null)
    {
        $message .= " Request to a server has failed.";
        if ($previous != null) {
            $message .= " Reason: " . $previous->getMessage();
        }

        parent::__construct($message, $previous);
    }
}
