<?php
/**
 * This file is part of ssaezba/parser-support.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2022-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\ParserSupport;

trait ContextTrait
{
    private $context = [];

    public function save(string $key, $newValue = null)
    {
        if (!isset($this->context[$key])) {
            $this->context[$key] = [];
        }

        array_push($this->context[$key], $this->$key);

        if (!is_null($newValue)) {
            $this->$key = $newValue;
        }
    }

    public function restore(string $key)
    {
        $this->$key = array_pop($this->context[$key]);
    }

    public function saveSet(string ...$keys)
    {
        foreach ($keys as $key) {
            $this->save($key);
        }
    }

    public function restoreSet(string ...$keys)
    {
        foreach ($keys as $key) {
            $this->restore($key);
        }
    }

}