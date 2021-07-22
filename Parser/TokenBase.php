<?php

namespace ItiCps\Input\Parser;

use ItiCps\Console\Terminal;

class TokenBase
{
    const IDENT = 0;
    const INTEGER = 1;
    const LONG_STRING = 2;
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
        TokenBase::STRING => "STRING",
        TokenBase::LONG_STRING => "LONG-STRING",
        TokenBase::SYMBOL => "SYMBOL",
        TokenBase::LINE_COMMENT => "LINE-COMMENT",
        TokenBase::BLOCK_COMMENT => "BLOCK-COMMENT",
        TokenBase::WHITESPACE => "WHITESPACE",
        TokenBase::EOL => "EOL",
        TokenBase::EOF => "EOF",
    ];

    public $type;
    public $value;
    public $line;
    public $column;

    /**
     * TokenBase constructor.
     * @param $type
     * @param $value
     * @param $line
     * @param $column
     */
    public function __construct($type, $value, $line, $column)
    {
        $this->type = $type;
        $this->value = $value;
        $this->line = $line;
        $this->column = $column;
    }

    static public function getName($t)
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

    static public function addName(int $type, string $label) {
        self::$name[$type] = $label;
    }

    public function setType(string $typeName = "")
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
