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

trait ParserNodeOperations
{
    // getLocationString (showColumn : EBoolean = true, color : EInt = 39) : EString
    public function getLocationString(bool $showColumn = true, int $color = Terminal::Default): string
    {
        $columnText = ($showColumn) ? ":{$this->getTokenColumn()}" : "";
        $colorCode = Terminal::getColor($color);

        return "{$colorCode}" . basename($this->getTokenFilename()) . ":{$this->getTokenLine()}{$columnText}" . Terminal::getDefault();
    }

    // semanticError (message : EString, stop : EBoolean = true)
    /**
     * Reports a semantic error at the location of the node. If $stop is true, it throws a ParseError.
     * Otherwise the error is stored and the parsing goes on: parseFile() throws a ParseError with
     * all the errors when it ends.
     */
    public function semanticError(string $message, bool $stop = true): void
    {
        ParseDiagnostics::report(
            new ParseDiagnostic("Semantic error", $message, $this->getTokenFilename(), $this->getTokenLine(), $this->getTokenColumn()),
            $stop
        );
    }
}
