<?php

namespace ItiCps\Input\Parser;

use ItiCps\Console\Terminal;
use ItiCps\Support\Facades\Log;

abstract class ParserBase
{
    /** @var string $filename */
    protected $filename;
    /** @var Stream $stream */
    protected $stream;
    /** @var object $model */
    protected $model;
    /** @var ScannerBase $scanner */
    protected $scanner;

    protected $pendingError = false;

    abstract protected function init();
    abstract protected function getScanner() : ScannerBase;
    abstract protected function parseMainRule();
    abstract protected function beginRule(string $rule, ?object $object, bool $isNew);
    abstract protected function endRule(string $rule, ?object $object, bool $isNew);

    public function parseFile(string $filename, bool $debug = false)
    {
        $this->model = null;
        $this->filename = basename($filename);

        Log::debug("Scanning file '$filename' ...");

        $this->stream = $this->getScanner()->scanFile($filename);
        $this->stream->setDebug($debug);

        Log::debug("File '$filename' scanned!");

        $this->init();

        $this->parseMainRule();

        if ($this->getPendingError()) {
            die("\nParsing of '{$this->filename}' stopped due to previous errors.\n");
        }

        return $this->model;
    }

    protected function getStream(): Stream
    {
        return $this->stream;
    }

    /**
     * @return string
     */
    public function getFilename(): string
    {
        return $this->filename;
    }

    /**
     * @return bool
     */
    public function getPendingError(): bool
    {
        return $this->pendingError;
    }

    /**** Helper methods ****/

    protected function setLocation(ParserNode $obj)
    {
        $stream = $this->getStream();

        $current = $stream->current();

        $obj->setTokenFilename($stream->getFilename());
        $obj->setTokenLine($current->line);
        $obj->setTokenColumn($current->column);
    }

    protected function semanticError(ParserNode $obj, string $message, bool $stop = true)
    {
        $location = $this->getLocationString($obj, true, Terminal::Red);
        Log::error( "{$location}: Semantic error. $message.");
        if ($stop) {
            die("\nParsing of '{$this->filename}' stopped.\n");
        }
    }

    protected function getLocationString(ParserNode $obj, bool $showColumn = true, $color = Terminal::Default): string
    {
        $columnText = ($showColumn) ? ":{$obj->getTokenColumn()}" : "";

        $color = Terminal::getColor($color);
        return "{$color}{$obj->getTokenFilename()}:{$obj->getTokenLine()}{$columnText}" . Terminal::getDefault();
    }

}