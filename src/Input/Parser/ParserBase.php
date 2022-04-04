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
    /** @var object $parseModel */
    protected $parseModel;
    /** @var ScannerBase $scanner */
    protected $scanner;
    /** @var bool $pendingError */
    protected $pendingError = false;

    /** @var SyntaxHandlerInterface $syntaxHandler */
    protected $syntaxHandler = null;

    /** @var bool $storeEverything */
    protected bool $storeEverything = false;

    public function parseFile(string $filename, bool $debug = false)
    {
        $this->parseModel = null;
        $this->filename = basename($filename);

        Log::debug("Scanning file '$filename' ...");

        $this->scanner = $this->getScanner();
        $this->scanner->setStoreEverything($this->storeEverything);

        $this->stream = $this->scanner->scanFile($filename);
        $this->stream->setDebug($debug);

        Log::debug("File '$filename' scanned!");

        $this->initSyntaxHandler();

        // Parser initialization method
        $this->init();

        // Parser main rule
        $this->parseMainRule();

        if ($this->getPendingError()) {
            die("\nParsing of '{$this->filename}' stopped due to previous errors.\n");
        }

        return $this->parseModel;
    }

    /**
     * @return string
     */
    public function getFilename(): string
    {
        return $this->filename;
    }

    /**
     * @return object
     */
    public function getParseModel(): object
    {
        return $this->parseModel;
    }

    /**
     * @return bool
     */
    public function getPendingError(): bool
    {
        return $this->pendingError;
    }

    /**
     * Change token management behaviour before parsing
     * @param bool $storeEverything
     */
    public function setStoreEverything(bool $storeEverything): void
    {
        $this->storeEverything = $storeEverything;
    }

    /**
     * @param SyntaxHandlerInterface $syntaxHandler
     */
    public function setSyntaxHandler(?SyntaxHandlerInterface $syntaxHandler): void
    {
        $this->syntaxHandler = $syntaxHandler;
    }

    abstract protected function init();

    abstract protected function getScanner(): ScannerBase;

    abstract protected function parseMainRule();

    protected function getStream(): Stream
    {
        return $this->stream;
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

    protected function uniquenessError(ParserNode $obj, string $containerName, string $itemName) {
        $this->semanticError($obj, "An entry '{$itemName}' already exists in the '{$containerName}' list");
    }

    protected function modelError(object $obj, string $typeName) {
        $message = "Object from class '" . get_class($obj) . "' does no extend '$typeName'";
        Log::critical("Model error. $message.");
    }

    protected function semanticError(ParserNode $obj, string $message, bool $stop = true)
    {
        $location = $this->getLocationString($obj, true, Terminal::Red);
        Log::error("{$location}: Semantic error. $message.");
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

    private function initSyntaxHandler(): void
    {
        if (is_null($this->syntaxHandler)) {
            $this->syntaxHandler = new NullSyntaxHandler();
        }

        $this->stream->setGlobalHandler([$this->syntaxHandler, "tokenHandler"]);
    }

}