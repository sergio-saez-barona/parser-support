<?php
/**
 * This file is part of ssaezba/parser-support.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2022-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\ParserSupport;


class TokenInfo
{
    const DEFAULT_PRIORITY = 500;

    const STRING_VALUE = 0;
    const INT_VALUE = 1;
    const FLOAT_VALUE = 2;

    private int $type;
    private string $regex;
    private int $priority;
    private bool $stored;

    /**
     * TokenInfo constructor.
     * @param int $type
     * @param string $regex
     * @param int $priority
     * @param bool $store
     */
    public function __construct(int $type, string $regex, int $priority = self::DEFAULT_PRIORITY, bool $store = true)
    {
        $this->type = $type;
        $this->regex = $regex;
        $this->priority = $priority;
        $this->stored = $store;
    }

    /**
     * @return int
     */
    public function getType(): int
    {
        return $this->type;
    }

    /**
     * @return string
     */
    public function getRegex(): string
    {
        return $this->regex;
    }

    /**
     * @param string $regex
     */
    public function setRegex(string $regex): void
    {
        $this->regex = $regex;
    }

    /**
     * @return int
     */
    public function getPriority(): int
    {
        return $this->priority;
    }

    /**
     * @param int $priority
     */
    public function setPriority(int $priority): void
    {
        $this->priority = $priority;
    }

    /**
     * @return bool
     */
    public function isStored(): bool
    {
        return $this->stored;
    }

    /**
     * @param bool $stored
     */
    public function setStored(bool $stored): void
    {
        $this->stored = $stored;
    }

}