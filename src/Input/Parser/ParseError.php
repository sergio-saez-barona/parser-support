<?php
/**
 * This file is part of ssaezba/parser-support.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2022-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\ParserSupport;

/**
 * Thrown by the parsers when a file has errors (syntax, lexical or semantic).
 *
 * It carries every error found until then: the non-fatal semantic errors reported with
 * `semanticError($message, false)` and the error that stopped the parsing, if any. The message
 * has one line 'file:line:column: Kind. Description.' per error.
 */
class ParseError extends \RuntimeException
{
    /** @var ParseDiagnostic[] */
    private array $diagnostics;

    /**
     * @param ParseDiagnostic[] $diagnostics
     */
    public function __construct(array $diagnostics)
    {
        $this->diagnostics = array_values($diagnostics);
        parent::__construct(implode("\n", array_map('strval', $this->diagnostics)));
    }

    /**
     * @return ParseDiagnostic[]
     */
    public function getDiagnostics(): array
    {
        return $this->diagnostics;
    }
}
