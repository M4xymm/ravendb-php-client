<?php

namespace RavenDB\Documents\Session;

use RavenDB\Type\ObjectMap;

class JavaScriptMap
{
    private ?int $suffix = null;
    private int $argCounter = 0;

    private ?string $pathToMap = null;

    private array $scriptLines = [];
    private ?ObjectMap $parameters = null;
    private array $operations = [];

    public function __construct(int $suffix, ?string $pathToMap)
    {
        $this->parameters = new ObjectMap();

        $this->suffix = $suffix;
        $this->pathToMap = $pathToMap;
    }

    public function put($key, $value): JavaScriptMap
    {
        $this->operations[] = ['put', $key, $value];

        $argumentName = $this->getNextArgumentName();

        $this->scriptLines[] = "this." . $this->pathToMap . "." . $key . " = args." . $argumentName . ";";
        $this->parameters[$argumentName] = $value;
        return $this;
    }

    public function remove($index): JavaScriptMap
    {
        $this->operations[] = ['remove', $index];

        $this->scriptLines[] = "delete this." . $this->pathToMap . "." . $index;
        return $this;
    }

    private function getNextArgumentName(): string
    {
        return "val_" . $this->argCounter++ . "_" . $this->suffix;
    }

    public function getScript(): string
    {
        return implode("\r", $this->scriptLines);
    }

    public function getOperations(): array
    {
        return $this->operations;
    }

    public function getParameters(): ObjectMap
    {
        return $this->parameters;
    }
}
