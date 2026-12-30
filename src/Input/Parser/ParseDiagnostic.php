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
 * An error found while parsing a file: syntax, lexical or semantic.
 */
final class ParseDiagnostic implements \Stringable
{
    public function __construct(
        public readonly string $kind,
        public readonly string $description,
        public readonly string $filename,
        public readonly int $line,
        public readonly int $column
    ) {
    }

    public function getLocation(): string
    {
        return "{$this->filename}:{$this->line}:{$this->column}";
    }

    /**
     * 'file:line:column: Kind. Description.'
     */
    public function __toString(): string
    {
        return "{$this->getLocation()}: {$this->kind}. {$this->description}.";
    }
}
