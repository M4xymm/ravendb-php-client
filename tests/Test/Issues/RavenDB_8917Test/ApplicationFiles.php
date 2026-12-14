<?php

namespace tests\RavenDB\Test\Issues\RavenDB_8917Test;

class ApplicationFiles
{
    public ?array $excluded = null;
    public ?array $ignored = null;

    public static function create(?array $excluded, ?array $ignored): self
    {
        $files = new self();
        $files->excluded = $excluded;
        $files->ignored = $ignored;
        return $files;
    }
}
