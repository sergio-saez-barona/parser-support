<?php

namespace ItiCps\Input\Parser;

use ItiCps\Support\Facades\Log;

abstract class ModelFactoryBase
{
    private array $_classes;

    /**
     * @param array $classes
     */
    public function __construct(array $classes)
    {
        $this->_classes = $classes;
    }

    public function setFactoryModel(array $classes): void
    {
        $this->_classes = array_merge($this->_classes, $classes);
    }

    /**
     * @param string $key
     * @return object
     */
    public function createObject(string $key): object
    {
        if (array_key_exists($key, $this->_classes)) {
            Log::critical("Class '{$key}' not found!");
        }

        $classname = $this->_classes[$key];

        if (method_exists($classname, "create")) {
            return $classname::create();
        } else {
            return new $classname();
        }
    }
}