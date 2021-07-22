<?php

namespace ItiCps\Input\Parser;

use ItiCps\Console\Terminal;
use ItiCps\Support\Facades\Log;

class ScannerBase
{
    const FIRST_PRIORITY = 100;
    const LAST_PRIORITY = 899;

    private $internalTokens = [
        [
            "type" => TokenBase::IDENT,
            "priority" => 0,
            "regex" => '/^[a-zA-Z_][a-zA-Z0-9_]*/',
            "store" => true
        ],
        [
            "type" => TokenBase::INTEGER,
            "priority" => 10,
            "regex" => '/^(\-)?\d+/',
            "store" => true
        ],
        [
            "type" => TokenBase::LONG_STRING,
            "priority" => 10,
            "regex" => '/^"""(.*?)"""/s',
            "store" => true
        ],
        [
            "type" => TokenBase::STRING,
            "priority" => 20,
            "regex" => '/^"[^"\v]*"/',
            "store" => true
        ],


        [
            "type" => TokenBase::LINE_COMMENT,
            "priority" => 800,
            "regex" => '/^\/\/.*?\v/',
            "store" => false
        ],
        [
            "type" => TokenBase::BLOCK_COMMENT,
            "priority" => 800,
            "regex" => '/^\/[\*]+(.*?)[\*]+\//s',
            "store" => false
        ],
        [
            "type" => TokenBase::SYMBOL,
            "priority" => 900, // Prácticamente al final para permitir cualquier tipo de expresión definida por el usuario
            "regex" => null,
            "store" => true
        ],
        [
            "type" => TokenBase::WHITESPACE,
            "priority" => 980,
            "regex" => '/^\s+/',
            "store" => false
        ],
        [
            "type" => TokenBase::EOL,
            "priority" => 990,
            "regex" => '/^([ ]*\v)+/',
            "store" => false
        ],
        [
            "type" => TokenBase::EOF,
            "priority" => 999,
            "regex" => '/^$/',
            "store" => true
        ],

    ];

    private $tokenTypes = array(
        TokenBase::IDENT => array(
            "regex" => '/^[a-zA-Z_][a-zA-Z0-9_]*/',
            "store" => true
        ),
        TokenBase::INTEGER => array(
            "regex" => '/^(\-)?[0-9]([0-9\.]*[0-9])?/',
            "store" => true
        ),
        TokenBase::LONG_STRING => array(
            "regex" => '/^"""(.*?)"""/s',
            "store" => true
        ),
        TokenBase::STRING => array(
            "regex" => '/^"[^"\v]*"/',
            "store" => true
        ),
        TokenBase::LINE_COMMENT => array(
            "regex" => '/^\/\/.*?\v/',
            "store" => false
        ),
        TokenBase::BLOCK_COMMENT => array(
            "regex" => '/^\/[\*]+(.*?)[\*]+\//s',
            "store" => false
        ),
        /*
                TokenBase::INTERNAL_CODE => array(
                    "regex" => '/^\{\{\{(.*?)\}\}\}/s',
                    "store" => true
                ),
        */
        TokenBase::SYMBOL => array(
            "regex" => null,
            "store" => true
        ),
        TokenBase::WHITESPACE => array(
            "regex" => '/^\s+/',
            "store" => false
        ),
        TokenBase::EOL => array(
            "regex" => '/^([ ]*\v)+/',
            "store" => false
        ),
        TokenBase::EOF => array(
            "regex" => '/^$/',
            "store" => true
        ),
    );

    private $tokenTable = [];

    private $filename = "<unknown>";

    /**
     * Analyzer constructor.
     */
    public function __construct(array $symbols)
    {
        $this->setSymbols($symbols);
    }

    private static function sortSymbols($symbolList)
    {
        $symbols = array_combine($symbolList, array_map("strlen", $symbolList));

        arsort($symbols);

        return array_keys($symbols);
    }

    public function scanFile(string $filename)
    {
        $this->filename = $filename;

        $path = stream_resolve_include_path($filename);
        if ($path === false) {
            throw new \Exception("File '$filename' cannot be found.");
        }

        @ $contents = file_get_contents($filename);
        if ($contents === false) {
            throw new \Exception("File '$filename' cannot be loaded.");
        }

        return $this->scan($contents);
    }

    public function scanString(string $text)
    {
        $this->filename = "<input>";

        return $this->scan($text);
    }

    public function setLineComment(string $begin)
    {
        $this->tokenTypes[TokenBase::LINE_COMMENT]["regex"] =
            '/^' . preg_quote($begin, "/") . '[^\v]*\v?' . '/';
    }

    public function setBlockComment(string $begin, string $end)
    {
        $this->tokenTypes[TokenBase::BLOCK_COMMENT]["regex"] =
            '/^' . preg_quote($begin, "/") . '(.*?)' . preg_quote($end, "/") . '/s';
    }

    public function checkIf(int $tokenType, $text)
    {
        return (preg_match($this->tokenTypes[$tokenType]['regex'], $text, $group) === 1 &&
            $group[0] == $text);
    }

    // Sort the list of provided symbols from longer to shorter to properly create the symbol's regex

    protected function lexicalError($token, $message)
    {
        $location = $token->getLocation($this->filename, Terminal::Red);
        Log::error("{$location}: Lexical error. $message.");
        die("\nParsing of '{$this->filename}' failed.\n");
    }

    private function buildTokenTable()
    {
        if (count($this->tokenTable) > 0) {
            foreach ($this->internalTokens as $i_token => $tokenInfo) {
                $index = sprintf("%04d-%02d", $tokenInfo["priority"], $i_token);
                $this->tokenTable[$index] = $tokenInfo;
            }
            asort($this->tokenTable);
        }
    }

    private function setSymbols(array $symbols)
    {
        $options = [];
        foreach (self::sortSymbols($symbols) as $symbol) {
            $options[] = preg_quote($symbol, "/");
        }
        $regex = '/^(' . implode("|", $options) . ')/';

        $this->tokenTypes[TokenBase::SYMBOL]["regex"] = $regex;
    }

    private function scan($text)
    {
        $line = 1;
        $column = 1;
        $tokens = array();

        $this->buildTokenTable();

        while (!empty($text)) {
            $token = null;
            foreach ($this->tokenTable as $tokenInfo) {
                $tokenType = $tokenInfo["type"];
                if (preg_match($tokenInfo['regex'], $text, $group)) {
                    $pointer = strlen($group[0]);
                    $text = substr($text, $pointer);

                    $token = new TokenBase($tokenType, $group[0], $line, $column);

                    if (in_array($token->type, [TokenBase::STRING, TokenBase::LONG_STRING])) {
                        $token->value = trim($token->value, '"');
                    }

                    $store = $tokenInfo['store'];

                    if ($store) {
                        $tokens[] = $token;
                        // Log::debug("Token {$token->line}:{$token->column}: ". TokenBase::getName($token) . " {$token->value}" );
                    }

                    if (preg_match_all('/\R/', $group[0], $linefeeds)) {
                        $line += count($linefeeds[0]);
                        $column = 1;
                    }

                    if (preg_match('/(.*\n)?([^\n]*)$/', $group[0], $columnfeeds)) {
                        $sizeof = count($columnfeeds) - 1;
                        $column += \strlen($columnfeeds[$sizeof]);
                    }

                    break;
                }
            }

            if (is_null($token)) {
                $token = new TokenBase(-1, $text[0], $line, $column);

                $this->lexicalError($token, "Illegal symbol '{$token->value}'");
            }

            if ($token->type == TokenBase::EOF) {
                break;
            }
        }

        return new Stream($this->filename, $tokens);
    }

}
