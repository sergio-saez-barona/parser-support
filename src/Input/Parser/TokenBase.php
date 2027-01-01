<?php
/**
 * This file is part of ssaezba/parser-support.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2022-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\ParserSupport;

use Ssaezba\AppSupport\Console\Terminal;

class TokenBase
{
    const IDENT = 0;
    const INTEGER = 1;
    const DECIMAL = 2;
    const STRING = 3;
    const SYMBOL = 4;
    const LINE_COMMENT = 5;
    const BLOCK_COMMENT = 6;
    const WHITESPACE = 7;
    const EOL = 8;
    const EOF = 9;

    const USERDEF = 10;

    static protected $name = [
        TokenBase::IDENT => "IDENT",
        TokenBase::INTEGER => "INTEGER",
        TokenBase::DECIMAL => "DECIMAL",
        TokenBase::STRING => "STRING",
        TokenBase::SYMBOL => "SYMBOL",
        TokenBase::LINE_COMMENT => "LINE-COMMENT",
        TokenBase::BLOCK_COMMENT => "BLOCK-COMMENT",
        TokenBase::WHITESPACE => "WHITESPACE",
        TokenBase::EOL => "EOL",
        TokenBase::EOF => "EOF",
    ];

    public int $type;
    public string $value;
    public int $line;
    public int $column;
    public bool $stored;

    /**
     * TokenBase constructor.
     * @param int $type
     * @param string $value
     * @param int $line
     * @param int $column
     * @param bool $stored
     */
    public function __construct(int $type, string $value, int $line, int $column, bool $stored)
    {
        $this->type = $type;
        $this->value = $value;
        $this->line = $line;
        $this->column = $column;
        $this->stored = $stored;
    }

    static public function getName($t): string
    {
        if (is_object($t) && $t instanceof TokenBase) {
            return self::$name[$t->type];
        } else if (is_integer($t) && isset(self::$name[$t])) {
            return self::$name[$t];
        } else {
            debug_print_backtrace();
            return "<UNDEF>";
        }
    }

    static public function addName(int $type, string $label): void
    {
        self::$name[$type] = $label;
    }

    public function setType(string $typeName = ""): void
    {
        $typeName = strtoupper($typeName);
        if (($type = array_search($typeName, self::$name)) !== false) {
            $this->type = $type;
        }
    }

    public function getLocation(string $filename, $color = Terminal::Default): string
    {
        $color = Terminal::getColor($color);
        return "{$color}{$filename}:{$this->line}:{$this->column}" . Terminal::getDefault();
    }

}
