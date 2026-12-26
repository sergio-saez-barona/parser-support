<?php
/**
 * This file is part of ssaezba/parser-support.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2022-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\ParserSupport;

use Ssaezba\AppSupport\Support\Facades\Log;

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

    public function updateFactory(array $classes): void
    {
        $this->_classes = array_merge($this->_classes, $classes);
    }

    /**
     * @param string $key
     * @return object
     */
    public function createObject(string $key): object
    {
        if (!array_key_exists($key, $this->_classes)) {
            Log::critical("Class '{$key}' not found!");
        }

        $classname = $this->_classes[$key];

        if (in_array('__construct', get_class_methods($classname))) {
            return new $classname();
        } else {
            return $classname::create();
        }
    }
}