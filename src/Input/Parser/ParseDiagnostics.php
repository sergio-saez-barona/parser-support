<?php
/**
 * This file is part of ssaezba/parser-support.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2022-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\ParserSupport;

/**
 * Errors reported while a file is being parsed. `ParserBase::parseFile()` clears them when it
 * starts the outermost file (imported files are parsed inside it) and throws a `ParseError`
 * with all of them when the parsing ends with errors, or as soon as one of them is fatal.
 */
final class ParseDiagnostics
{
    /** @var ParseDiagnostic[] */
    private static array $diagnostics = [];
    private static int $depth = 0;

    private function __construct()
    {
    }

    /**
     * Adds an error. A fatal one stops the parsing: it throws a ParseError with all the errors.
     */
    public static function report(ParseDiagnostic $diagnostic, bool $fatal): void
    {
        self::$diagnostics[] = $diagnostic;
        if ($fatal) {
            throw new ParseError(self::$diagnostics);
        }
    }

    public static function hasErrors(): bool
    {
        return count(self::$diagnostics) > 0;
    }

    /**
     * @return ParseDiagnostic[]
     */
    public static function all(): array
    {
        return self::$diagnostics;
    }

    /**
     * Marks the start of the parsing of a file
     */
    public static function begin(): void
    {
        if (self::$depth == 0) {
            self::$diagnostics = [];
        }
        self::$depth++;
    }

    /**
     * Marks the end of the parsing of a file. At the end of the outermost one the errors are cleared.
     */
    public static function end(): void
    {
        self::$depth--;
        if (self::$depth <= 0) {
            self::$depth = 0;
            self::$diagnostics = [];
        }
    }

    /**
     * Throws a ParseError if there are errors
     */
    public static function throwIfErrors(): void
    {
        if (self::hasErrors()) {
            throw new ParseError(self::$diagnostics);
        }
    }
}
