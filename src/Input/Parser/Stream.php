<?php

namespace ItiCps\Input\Parser;

use ItiCps\Console\Terminal;
use ItiCps\Support\Facades\Log;

class Stream
{
    private $filename;
    private $tokens = [];
    private $index = 0;
    private $debug = false;

    private $globalHandler = null;
    private $ignoreNotStored = false;

    function __construct($filename, array $tokens, $ignoreNotStored = false)
    {
        $this->filename = $filename;
        $this->index = 0;
        $this->ignoreNotStored = $ignoreNotStored;

        // TODO: Añadir los tokens teniendo en cuenta $ignoreNotStored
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
    public function setDebug(bool $debug)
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

    public function expect($type, $value = null)
    {
        $token = $this->current();

        if (!$this->test($type, $value)) {
            $valueStr = "(" . (is_array($value) ? implode(" | ", $value) : (!is_null($value) ? $value : "")) . ")";
            if (is_array($type)) {
                $expected = implode(" | ", array_map("ItiCps\Input\Parser\TokenBase::getName", $type));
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

    public function test($type, $value = null, $offset = 0)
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

    public function look(int $offset = 1)
    {
        return $this->retrieve($offset, false);
    }

    public function current()
    {
        return $this->look(0);
    }

    public function next()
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
    public function callGlobalHandler(TokenBase $token)
    {
        if (!$this->isSetGlobalHandler()) {
            throw new \Exception("Global handler not set");
        }

        call_user_func($this->globalHandler, $token);
    }

    public function unexpectedToken(TokenBase $token, string $expected)
    {
        $this->syntaxError($token, "Unexpected " . TokenBase::getName($token->type) . " (" . trim($token->value) . "). $expected is expected");
    }

    protected function syntaxError(TokenBase $token, string $message)
    {
        // debug_print_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS);
        $location = $token->getLocation($this->filename, Terminal::Red);
        Log::error("{$location}: Syntax error. $message.");
        die("\nParsing of '{$this->filename}' failed.\n");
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

            if ($consumeTokens && $this->isSetGlobalHandler()) {
                // Informa al GlobalHandler de todos los tokens consumidos, incluidos los ignorados
                $this->callGlobalHandler($token);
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

    private function get($index)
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
