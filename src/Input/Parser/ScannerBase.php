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
use Ssaezba\AppSupport\Support\Facades\Log;
use JetBrains\PhpStorm\NoReturn;

abstract class ScannerBase
{
    const FIRST_PRIORITY = 100;
    const LAST_PRIORITY = 899;

    /** @var int[] $tokeAlias */
    private array $tokenAlias = [];
    /** @var TokenInfo[] $tokenList */
    private array $tokenList = [];
    /** @var TokenInfo[] $tokenTable */
    private array $tokenTable = [];

    /* Maps TokenId with casting kind */
    private array $valueCasting = [];

    private string $filename = "<unknown>";

    // Indicates if these tokens have to be stored, ignoring the stored attribute
    //   to be passed to a token handler at parsing time
    /** @var bool[] $storedTokens */
    private array $storedTokens = [];

    // Indicates if all the tokens have to be stored, ignoring the stored attribute,
    //   to be passed to the global handler at parsing time
    private bool $storeEverything = false;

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

    public function scanFile(string $filename): Stream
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

    public function scanString(string $text): Stream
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

    /**
     * @param int $tokenType
     * @param bool $storeToken
     */
    public function setStoreToken(int $tokenType, bool $storeToken = true): void
    {
        $this->storedTokens[$tokenType] = $storeToken;
    }

    protected function setLineComment(string $begin): void
    {
        $regex = '/^' . preg_quote($begin, "/") . '([^\v]*)\v?' . '/';
        $this->tokenList[TokenBase::LINE_COMMENT]->setRegex($regex);
    }

    protected function setBlockComment(string $begin, string $end): void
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

    protected function setTokenAlias(int $tokenType, int $tokenAlias): void
    {
        $this->tokenAlias[$tokenType] = $tokenAlias;
    }

    abstract protected function addExternalTokens();

    abstract protected function init();

    protected function lexicalError($token, $message): never
    {
        ParseDiagnostics::report(
            new ParseDiagnostic("Lexical error", $message, $this->filename, $token->line, $token->column),
            true
        );
        // Unreachable: a fatal error always throws
        throw new ParseError(ParseDiagnostics::all());
    }

    protected function addToken(int $type, string $regex, int $priority = TokenInfo::DEFAULT_PRIORITY, bool $store = true): void
    {
        $this->tokenList[$type] = new TokenInfo($type, $regex, $priority, $store);
        $this->storedTokens[$type] = $store;
    }

    protected function setCasting(int $type, int $kind = TokenInfo::STRING_VALUE): void
    {
        $this->valueCasting[$type] = $kind;
    }

    private function addBasicTokens(): void
    {
        $this->addToken(TokenBase::IDENT, '/^[a-zA-Z_][a-zA-Z0-9_]*/', 10);
        $this->addToken(TokenBase::DECIMAL, '/^-?\d+\.\d+/', 9);
        $this->setCasting(TokenBase::DECIMAL, TokenInfo::FLOAT_VALUE);
        $this->addToken(TokenBase::INTEGER, '/^-?\d+/', 10);
        $this->setCasting(TokenBase::INTEGER, TokenInfo::INT_VALUE);
        $this->addToken(TokenBase::STRING, '/^"([^"\v]*)"/', 20);
        $this->addToken(TokenBase::LINE_COMMENT, '/^\/\/(.*?)\v/', 800, false);
        $this->addToken(TokenBase::BLOCK_COMMENT, '/^\/[\*]+(.*?)[\*]+\//s', 800, false);
        $this->addToken(TokenBase::SYMBOL, "", 900); // regex TBD.
        $this->addToken(TokenBase::WHITESPACE, '/^\s+/', 980, false);
        $this->addToken(TokenBase::EOL, '/^([ ]*\v)+/', 990, false);
        $this->addToken(TokenBase::EOF, '/^$/', 999);
    }

    /**
     * Sort the list of provided symbols from longer to shorter to properly create the symbol's regex
     */
    private function sortSymbols(array $symbolList): array
    {
        $symbols = array_combine($symbolList, array_map("strlen", $symbolList));

        arsort($symbols);

        return array_keys($symbols);
    }

    private function buildTokenTable(): void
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

    private function setSymbols(array $symbols): void
    {
        $options = [];
        foreach ($this->sortSymbols($symbols) as $symbol) {
            $options[] = preg_quote($symbol, "/");
        }
        $regex = '/^(' . implode("|", $options) . ')/';

        $this->tokenList[TokenBase::SYMBOL]->setRegex($regex);
    }

    private function scan(string $text): Stream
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
                        $token->setType($this->tokenAlias[$tokenInfo->getType()]);
                    }

                    if (isset($matches[1])) {
                        $token->value = $matches[1];
                    }

                    if (isset($this->valueCasting[$token->type])) {
                        $token->value = match ($this->valueCasting[$token->type]) {
                            TokenInfo::INT_VALUE => intval($token->value),
                            TokenInfo::FLOAT_VALUE => doubleval($token->value),
                            default => $token->value,
                        };
                    }

                    // $token->store is the initial value of storedTokens[$token->type]
                    if ($this->storeEverything or $this->storedTokens[$token->type]) {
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
