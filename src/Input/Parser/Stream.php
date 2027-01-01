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

class Stream
{
    private string $filename;
    private array $tokens;
    private int $index;
    private bool $debug = false;

    /** @var array<string, string> tokens that were expected (and not found) at the position $expectedIndex */
    private array $expected = [];
    private int $expectedIndex = -1;

    /** @var callable[] $tokenHandlers */
    private array $tokenHandlers = [];
    /** @var callable $globalHandler */
    private $globalHandler = null;
    private bool $ignoreNotStored;

    function __construct($filename, array $tokens, $ignoreNotStored = false)
    {
        $this->filename = $filename;
        $this->index = 0;
        $this->ignoreNotStored = $ignoreNotStored;

        $this->tokens = $tokens;
    }

    /**
     * @param bool $ignoreNotStored
     */
    public function setIgnoreNotStored(bool $ignoreNotStored = true): void
    {
        $this->ignoreNotStored = $ignoreNotStored;
    }

    /**
     * @param bool $debug
     */
    public function setDebug(bool $debug): void
    {
        $this->debug = $debug;
    }

    /**
     * @return string
     */
    public function getFilename(): string
    {
        return $this->filename;
    }

    public function expect($type, $value = null): TokenBase
    {
        $token = $this->current();

        // The failed test is recorded with the tests that failed before at this position
        if (!$this->test($type, $value)) {
            $this->unexpectedToken($token, implode(" | ", self::describe($type, $value)));
        }

        return $this->next();
    }

    public function test($type, $value = null, $offset = 0): bool
    {
        $token = $this->look($offset);

        if (is_array($type)) {
            if (!in_array($token->type, $type)) {
                return $this->failed($offset, $type, $value);
            }
        } elseif ($token->type != $type) {
            return $this->failed($offset, $type, $value);
        }

        if (isset($value)) {
            if (!is_array($value)) {
                if ($value != $token->value) {
                    return $this->failed($offset, $type, $value);
                }
            } else {
                if (!in_array($token->value, $value)) {
                    return $this->failed($offset, $type, $value);
                }
            }
        }

        return true;
    }

    /**
     * A test failed: what it was looking for is one of the tokens that were expected at the current position.
     * The loops and options before the token that is finally required are tests that fail
     * in the same position, so their tokens are expected too.
     */
    private function failed(int $offset, $type, $value): bool
    {
        if ($offset == 0) {
            if ($this->expectedIndex !== $this->index) {
                $this->expected = [];
                $this->expectedIndex = $this->index;
            }
            foreach (self::describe($type, $value) as $text) {
                $this->expected[self::normalize($text)] = $text;
            }
        }

        return false;
    }

    /**
     * The tokens a test looks for, as text: 'word', ';', 'NAME' or <EOF>
     *
     * @return string[]
     */
    private static function describe($type, $value): array
    {
        if (!is_null($value)) {
            return array_map(fn($item) => "'{$item}'", (array)$value);
        }

        return array_map(
            fn($item) => ($item == TokenBase::EOF)
                ? "<" . TokenBase::getName($item) . ">"
                : "'" . str_replace("-", "_", TokenBase::getName($item)) . "'",
            (array)$type
        );
    }

    private static function normalize(string $text): string
    {
        return strtoupper(trim($text, "'"));
    }

    public function look(int $offset = 1): TokenBase
    {
        return $this->retrieve($offset, false);
    }

    public function current(): TokenBase
    {
        return $this->look(0);
    }

    public function next(): TokenBase
    {
        $token = $this->retrieve(0, true);

        if ($this->debug) {
            if (in_array($token->type, [TokenBase::IDENT, TokenBase::STRING, TokenBase::SYMBOL])) {
                Log::debug(TokenBase::getName($token) . ": '{$token->value}'");
            } else {
                Log::debug(TokenBase::getName($token));
            }
        }

        return $token;
    }

    /**
     * Performs a test, consumes and returns the token on success.
     *
     * @param $type
     * @param $value
     * @return TokenBase|null
     */
    public function check($type, $value = null): ?TokenBase
    {
        if ($this->test($type, $value)) {
            return $this->next();
        }

        return null;
    }

    /**
     * @return bool
     */
    public function isSetGlobalHandler(): bool
    {
        return !is_null($this->globalHandler);
    }

    /**
     * @param callable $globalHandler
     */
    public function setGlobalHandler(callable $globalHandler): void
    {
        $this->globalHandler = $globalHandler;
    }

    /**
     * @param TokenBase $token
     * @return false|mixed
     * @throws \Exception
     */
    private function callGlobalHandler(TokenBase $token): void
    {
        // If there is no global handler, then ignore it
        if (!$this->isSetGlobalHandler()) return;

        call_user_func($this->globalHandler, $token);
    }

    /**
     * @param int $tokenType
     * @return bool
     */
    public function isSetTokenHandler(int $tokenType): bool
    {
        return isset($this->tokenHandlers[$tokenType]);
    }

    /**
     * @param int $tokenType
     */
    public function unsetTokenHandler(int $tokenType): void
    {
        unset($this->tokenHandlers[$tokenType]);
    }

    /**
     * @param int $tokenType
     * @param callable $tokenHandler
     */
    public function setTokenHandler(int $tokenType, callable $tokenHandler): void
    {
        $this->tokenHandlers[$tokenType] = $tokenHandler;
    }

    /**
     * @param TokenBase $token
     * @throws \Exception
     */
    private function callTokenHandler(TokenBase $token): void
    {
        // If there is no handler for this token, then ignore it
        if (!$this->isSetTokenHandler($token->type)) return;

        call_user_func($this->tokenHandlers[$token->type], $token);
    }

    /**
     * Syntax error: the token is not one of the expected ones. $expected is a list 'a' | 'b' of what the
     * rule being parsed accepts. The tokens that other tests (loops, options) looked for in this same position
     * are added in front, so the message lists everything that could have been written there.
     */
    public function unexpectedToken(TokenBase $token, string $expected): void
    {
        $items = ($this->expectedIndex === $this->index) ? $this->expected : [];
        foreach (explode(" | ", $expected) as $item) {
            $items[self::normalize($item)] ??= $item;
        }
        $this->syntaxError($token, "Unexpected " .
            TokenBase::getName($token->type) . " (" . trim($token->value) . "). " .
            implode(" | ", $items) . " is expected");
    }

    protected function syntaxError(TokenBase $token, string $message): never
    {
        ParseDiagnostics::report(
            new ParseDiagnostic("Syntax error", $message, $this->filename, $token->line, $token->column),
            true
        );
        // Unreachable: a fatal error always throws
        throw new ParseError(ParseDiagnostics::all());
    }

    /**
     * @param int $offset
     * @param bool $consumeTokens
     * @return TokenBase
     * @throws \Exception
     */
    private function retrieve(int $offset, bool $consumeTokens): TokenBase
    {
        $index = $this->index;
        $count = 0;
        do {
            $token = $this->get($index);
            $index++;

            if ($consumeTokens) {
                // Informa al GlobalHandler de todos los tokens consumidos, incluidos los ignorados
                $this->callGlobalHandler($token);
                $this->callTokenHandler($token);
            }

            if ($token->type == TokenBase::EOF) {
                break;
            }

            // Look ignora todos los tokens que no se deben almacenar
            //   si se ha forzado su almacenamiento = ignoreNotStored
            if (!$this->ignoreNotStored || $token->stored) {
                // Incrementa el número de tokens válidos
                $count++;
            }
        } while ($count <= $offset);

        if ($consumeTokens) {
            $this->index = $index;
        }

        return $token;
    }

    private function get($index): TokenBase
    {
        if (!isset($this->tokens[$index])) {
            $token = new TokenBase(TokenBase::EOF, TokenBase::getName(TokenBase::EOF),
                $this->tokens[count($this->tokens) - 1]->line + 1, 0, true);
        } else {
            $token = $this->tokens[$index];
        }

        return $token;
    }

}
