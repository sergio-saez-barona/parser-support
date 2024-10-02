<?php

namespace ItiCps\Input\Parser;

use ItiCps\Console\Terminal;
use ItiCps\Support\Facades\Log;

abstract class ScannerBase
{
    const FIRST_PRIORITY = 100;
    const LAST_PRIORITY = 899;

    /** @var int[] $tokeAlias */
    private $tokenAlias = [];
    /** @var TokenInfo[] $tokenList */
    private $tokenList = [];
    /** @var TokenInfo[] $tokenTable */
    private $tokenTable = [];

    private $filename = "<unknown>";

    // Indicates if all the tokens have to be stored, ignoring the stored attribute
    private $storeEverything = false;

    /**
     * Analyzer constructor.
     */
    public function __construct(array $symbols)
    {
        $this->addBasicTokens();
        $this->setSymbols($symbols);
        $this->addExternalTokens();
        $this->init();
    }

    public function scanFile(string $filename)
    {
        $this->filename = $filename;

        $path = stream_resolve_include_path($filename);
        if ($path === false) {
            throw new \Exception("File '$filename' cannot be found.");
        }

        @ $contents = file_get_contents($path);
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

    /**
     * @param bool $storeEverything
     */
    public function setStoreEverything(bool $storeEverything): void
    {
        $this->storeEverything = $storeEverything;
    }

    protected function setLineComment(string $begin)
    {
        $regex = '/^' . preg_quote($begin, "/") . '[^\v]*\v?' . '/';
        $this->tokenList[TokenBase::LINE_COMMENT]->setRegex($regex);
    }

    protected function setBlockComment(string $begin, string $end)
    {
        $regex = '/^' . preg_quote($begin, "/") . '(.*?)' . preg_quote($end, "/") . '/s';
        $this->tokenList[TokenBase::BLOCK_COMMENT]->setRegex($regex);
    }

    protected function getToken(int $tokenType): ?TokenInfo
    {
        if (!isset($this->tokenList[$tokenType])) {
            Log::error("Token type '$tokenType' does not exist!");

            return null;
        }

        return $this->tokenList[$tokenType];
    }

    protected function setTokenAlias(int $tokenType, int $tokenAlias)
    {
        $this->tokenAlias[$tokenType] = $tokenAlias;
    }

    abstract protected function addExternalTokens();
    abstract protected function init();

    protected function lexicalError($token, $message)
    {
        $location = $token->getLocation($this->filename, Terminal::Red);
        Log::error("{$location}: Lexical error. $message.");
        die("\nParsing of '{$this->filename}' failed.\n");
    }

    protected function addToken(int $type, string $regex, int $priority = TokenInfo::DEFAULT_PRIORITY, bool $store = true)
    {
        $this->tokenList[$type] = new TokenInfo($type, $regex, $priority, $store);
    }

    private function addBasicTokens()
    {
        $this->addToken(TokenBase::IDENT, '/^[a-zA-Z_][a-zA-Z0-9_]*/', 10);
        $this->addToken(TokenBase::INTEGER, '/^-?\d+/', 10);
        $this->addToken(TokenBase::DECIMAL, '/^-?\d+\.\d+/', 9);
        $this->addToken(TokenBase::STRING, '/^"([^"\v]*)"/', 20);
        $this->addToken(TokenBase::LINE_COMMENT, '/^\/\/.*?\v/', 800, false);
        $this->addToken(TokenBase::BLOCK_COMMENT, '/^\/[\*]+(.*?)[\*]+\//s', 800, false);
        $this->addToken(TokenBase::SYMBOL, "", 900); // regex TBD.
        $this->addToken(TokenBase::WHITESPACE, '/^\s+/', 980, false);
        $this->addToken(TokenBase::EOL, '/^([ ]*\v)+/', 990, false);
        $this->addToken(TokenBase::EOF, '/^$/', 999);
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
            foreach ($this->tokenList as $tokenInfo) {
                $index = sprintf("%04d-%02d", $tokenInfo->getPriority(), $i_token);

                $this->tokenTable[$index] = $tokenInfo;
                $i_token++;
            }
            ksort($this->tokenTable);
        }
    }

    private function setSymbols(array $symbols)
    {
        $options = [];
        foreach ($this->sortSymbols($symbols) as $symbol) {
            $options[] = preg_quote($symbol, "/");
        }
        $regex = '/^(' . implode("|", $options) . ')/';

        $this->tokenList[TokenBase::SYMBOL]->setRegex($regex);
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
                if (preg_match($tokenInfo->getRegex(), $text, $matches)) {
                    $pointer = strlen($matches[0]);
                    $text = substr($text, $pointer);

                    $token = new TokenBase($tokenInfo->getType(), $matches[0], $line, $column, $tokenInfo->isStored());

                    if (isset($this->tokenAlias[$tokenInfo->getType()])) {
                        $token->type = $this->tokenAlias[$tokenInfo->getType()];
                    }

                    if (isset($matches[1])) {
                        $token->value = $matches[1];
                    }

                    if ($token->stored or $this->storeEverything) {
                        $tokens[] = $token;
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
                $token = new TokenBase(-1, $text[0], $line, $column, false);

                $this->lexicalError($token, "Illegal symbol '{$token->value}'");
            }

            if ($token->type == TokenBase::EOF) {
                break;
            }
        }

        return new Stream($this->filename, $tokens, $this->storeEverything);
    }

}
