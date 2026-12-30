<?php
/**
 * This file is part of ssaezba/parser-support.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2022-2026 Sergio Sáez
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

        if (!$this->test($type, $value)) {
            $valueStr = "(" . (is_array($value) ? implode(" | ", $value) : (!is_null($value) ? $value : "")) . ")";
            if (is_array($type)) {
                $expected = implode(" | ", array_map("Ssaezba\ParserSupport\TokenBase::getName", $type));
            } else {
                if ($type != TokenBase::EOF) {
                    $expected = TokenBase::getName($type) . " $valueStr";
                } else {
                    $expected = "<" . TokenBase::getName($type) . ">";
                }
            }
            $this->unexpectedToken($token, $expected);
        }

        return $this->next();
    }

    public function test($type, $value = null, $offset = 0): bool
    {
        $token = $this->look($offset);

        if (is_array($type)) {
            if (!in_array($token->type, $type)) {
                return false;
            }
        } elseif ($token->type != $type) {
            return false;
        }

        if (isset($value)) {
            if (!is_array($value)) {
                if ($value != $token->value) {
                    return false;
                }
            } else {
                if (!in_array($token->value, $value)) {
                    return false;
                }
            }
        }

        return true;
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

    public function unexpectedToken(TokenBase $token, string $expected): void
    {
        $this->syntaxError($token, "Unexpected " .
            TokenBase::getName($token->type) . " (" . trim($token->value) . "). $expected is expected");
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
