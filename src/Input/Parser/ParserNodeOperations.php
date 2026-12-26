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
    public function semanticError(string $message, bool $stop = true): void
    {
        $location = $this->getLocationString(true, Terminal::Red);
        Log::error("{$location}: Semantic error. $message.");
        if ($stop) {
            die("\nParsing of '{$this->getTokenFilename()}' stopped.\n");
        }
    }
}
