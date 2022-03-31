<?php

namespace ItiCps\Input\Parser;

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

    /**
     * @param string $classname
     * @return object
     * @throws \Exception
     */
    public function createObject(string $classname): object
    {
        if (array_key_exists($classname, $this->_classes)) {
            return new $this->_classes[$classname]();
        }

        throw new \Exception("Class '{$classname}' not found!");
    }
}