<?php

namespace RavenDB\Documents\Commands\Batches;

use RavenDB\Exceptions\IllegalStateException;

class PutAttachmentCommandHelper
{
    static public function throwStreamWasAlreadyUsed(): void
    {
        throw new IllegalStateException("It is forbidden to re-use the same InputStream for more than one attachment. Use a unique InputStream per put attachment command.");
    }

    public static function validateStream(mixed $stream): void
    {
        if (gettype($stream) === 'resource (closed)') {
            throw new IllegalStateException("Cannot put an attachment with a not readable stream. Make sure that the specified stream is readable and was not disposed.");
        }

        if (is_resource($stream) && ($position = ftell($stream)) !== 0) {
            throw new IllegalStateException("Cannot put an attachment with a stream that have position which isn't zero (The position is: " . $position . ") since this is most of the time not intended and it is a common mistake.");
        }
    }
}
