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

    function __construct($filename, array $tokens)
    {
        $this->filename = $filename;
        $this->index = 0;
        $this->tokens = $tokens;

        if (count($this->tokens) == 0 ||
            ($last = end($this->tokens))->type != TokenBase::EOF) {
            $token = new TokenBase(TokenBase::EOF, TokenBase::getName(TokenBase::EOF), 0, 0);
            $this->tokens[] = $token;
        }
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
                $expected = implode(" | ", array_map("\a2k\Asdl\Input\Token::getName", $type));
            } else {
                if ($type != Token::EOF) {
                    $expected = Token::getName($type) . " $valueStr";
                } else {
                    $expected = "<" . Token::getName($type) . ">";
                }
            }
            $this->unexpectedToken($token, $expected);
        }

        return $this->next();
    }

    public function current()
    {
        return $this->get($this->index);
    }

    public function get($index)
    {
        if (!isset($this->tokens[$index])) {
            $token = new TokenBase(TokenBase::EOF, TokenBase::getName(TokenBase::EOF),
                $this->tokens[count($this->tokens) - 1]->line + 1, 0);
        } else {
            $token = $this->tokens[$index];
        }

        return $token;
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

    public function look($offset = 1)
    {
        $index = $this->index + $offset;

        return $this->get($index);
    }

    public function next()
    {
        $token = $this->current();

        if ($this->debug && in_array($token->type, [TokenBase::IDENT, TokenBase::STRING, TokenBase::SYMBOL])) {
            Log::debug(TokenBase::getName($token) . ": '{$token->value}'");
        }

        if ($token->type != TokenBase::EOF) {
            $this->index++;
        }
        return $token;
    }

    /**
     * Performs a test and consumes the token on success.
     *
     * @param $type
     * @param null $value
     * @return bool
     */
    public function check($type, $value = null)
    {
        return $this->ignore($type, $value);
    }

    /**
     * Performs a test and consumes the token on success.
     *
     * @param $type
     * @param null $value
     * @return bool
     */
    public function ignore($type, $value = null)
    {
        if ($this->test($type, $value)) {
            return $this->next();
        }

        return null;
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

}
