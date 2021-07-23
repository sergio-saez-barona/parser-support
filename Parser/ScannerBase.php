<?php

namespace ItiCps\Input\Parser;

use ItiCps\Console\Terminal;
use ItiCps\Support\Facades\Log;

class ScannerBase
{
    const FIRST_PRIORITY = 100;
    const LAST_PRIORITY = 899;

    private $internalTokens = [
        TokenBase::IDENT => [
            "regex" => '/^[a-zA-Z_][a-zA-Z0-9_]*/',
            "priority" => 10,
            "store" => true
        ],
        TokenBase::INTEGER => [
            "regex" => '/^(\-)?[0-9]([0-9\.]*[0-9])?/',
            "priority" => 10,
            "store" => true
        ],
        TokenBase::LONG_STRING => [
            "regex" => '/^"""(.*?)"""/s',
            "priority" => 10,
            "store" => true
        ],
        TokenBase::STRING => [
            "regex" => '/^"([^"\v]*)"/',
            "priority" => 20,
            "store" => true
        ],
        TokenBase::LINE_COMMENT => [
            "regex" => '/^\/\/.*?\v/',
            "priority" => 800,
            "store" => false
        ],
        TokenBase::BLOCK_COMMENT => [
            "regex" => '/^\/[\*]+(.*?)[\*]+\//s',
            "priority" => 800,
            "store" => false
        ],
        TokenBase::SYMBOL => [
            "regex" => null,
            "priority" => 900,
            "store" => true
        ],
        TokenBase::WHITESPACE => [
            "regex" => '/^\s+/',
            "priority" => 980,
            "store" => false
        ],
        TokenBase::EOL => [
            "regex" => '/^([ ]*\v)+/',
            "priority" => 990,
            "store" => false
        ],
        TokenBase::EOF => [
            "regex" => '/^$/',
            "priority" => 999,
            "store" => true
        ],
    ];

    protected $externalTokens = [];

    private $tokenTable = [];

    private $filename = "<unknown>";

    /**
     * Analyzer constructor.
     */
    public function __construct(array $symbols)
    {
        $this->setSymbols($symbols);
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
        $this->internalTokens[TokenBase::LINE_COMMENT]["regex"] =
            '/^' . preg_quote($begin, "/") . '[^\v]*\v?' . '/';
    }

    public function setBlockComment(string $begin, string $end)
    {
        $this->internalTokens[TokenBase::BLOCK_COMMENT]["regex"] =
            '/^' . preg_quote($begin, "/") . '(.*?)' . preg_quote($end, "/") . '/s';
    }

    protected function lexicalError($token, $message)
    {
        $location = $token->getLocation($this->filename, Terminal::Red);
        Log::error("{$location}: Lexical error. $message.");
        die("\nParsing of '{$this->filename}' failed.\n");
    }

    /**
     * Sort the list of provided symbols from longer to shorter to properly create the symbol's regex
     */
    private function sortSymbols($symbolList)
    {
        $symbols = array_combine($symbolList, array_map("strlen", $symbolList));

        arsort($symbols);

        return array_keys($symbols);
    }

    private function buildTokenTable()
    {
        if (empty($this->tokenTable)) {
            $i_token = 0;
            foreach ([$this->internalTokens, $this->externalTokens] as $tokens_l) {
                foreach ($tokens_l as $type => $tokenInfo) {
                    $index = sprintf("%04d-%02d", $tokenInfo["priority"], $i_token);
                    $tokenInfo["type"] = $type;
                    $this->tokenTable[$index] = $tokenInfo;
                    $i_token++;
                }
            }
            asort($this->tokenTable);
        }
    }

    private function setSymbols(array $symbols)
    {
        $options = [];
        foreach ($this->sortSymbols($symbols) as $symbol) {
            $options[] = preg_quote($symbol, "/");
        }
        $regex = '/^(' . implode("|", $options) . ')/';

        $this->internalTokens[TokenBase::SYMBOL]["regex"] = $regex;
    }

    private function scan($text)
    {
        $line = 1;
        $column = 1;
        $tokens = [];

        $this->buildTokenTable();

        while (!empty($text)) {
            $token = null;
            foreach ($this->tokenTable as $tokenInfo) {
                $tokenType = $tokenInfo["type"];
                if (preg_match($tokenInfo['regex'], $text, $matches)) {
                    $pointer = strlen($matches[0]);
                    $text = substr($text, $pointer);

                    $token = new TokenBase($tokenType, $matches[0], $line, $column);

                    if (isset($matches[1])) {
                        $token->value = $matches[1];
                    }

                    if ($tokenInfo['store']) {
                        $tokens[] = $token;
                        // Log::debug("Token {$token->line}:{$token->column}: ". TokenBase::getName($token) . " {$token->value}" );
                    }

                    if (preg_match_all('/\R/', $matches[0], $linefeeds)) {
                        $line += count($linefeeds[0]);
                        $column = 1;
                    }

                    if (preg_match('/(.*\n)?([^\n]*)$/', $matches[0], $columnfeeds)) {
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
