<?php

namespace ItiCps\Input\Parser;

use ItiCps\Console\Terminal;
use ItiCps\Support\Facades\Log;

abstract class ParserBase
{
    protected string $filename;
    protected ?Stream $stream = null;
    protected ?ScannerBase $scanner = null;
    protected bool $pendingError = false;
    protected bool $storeEverything = false;

    protected SyntaxHandlerInterface|null $syntaxHandler = null;

    public function parseFile(string $filename, bool $debug = false): void
    {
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

    /**
     * Change token management behaviour before parsing
     * @param bool $storeEverything
     */
    public function setStoreEverything(bool $storeEverything): void
    {
        $this->storeEverything = $storeEverything;
    }

    /**
     * @param SyntaxHandlerInterface|null $syntaxHandler
     */
    public function setSyntaxHandler(?SyntaxHandlerInterface $syntaxHandler): void
    {
        $this->syntaxHandler = $syntaxHandler;
    }

    abstract protected function init(): void;

    abstract protected function getScanner(): ScannerBase;

    abstract protected function parseMainRule(): void;

    protected function getStream(): Stream
    {
        return $this->stream;
    }

    public function setScanner(ScannerBase $scanner): void
    {
        $this->scanner = $scanner;
    }

    /**** Helper methods ****/

    protected function setLocation(ParserNode $obj): void
    {
        $stream = $this->getStream();

        $current = $stream->current();

        $obj->setTokenFilename($stream->getFilename());
        $obj->setTokenLine($current->line);
        $obj->setTokenColumn($current->column);
    }

    protected function currentNode(): ParserNode
    {
        $node = new ParserNode();
        $this->setLocation($node);
        return $node;
    }

    protected function uniquenessError(ParserNode $obj, string $containerName, string $itemName): void
    {
        $this->semanticError($obj, "An entry '{$itemName}' already exists in the '{$containerName}' list");
    }

    protected function modelError(object $obj, string $typeName): void
    {
        $message = "Object from class '" . get_class($obj) . "' does no extend '$typeName'";
        Log::critical("Model error. $message.");
    }

    protected function semanticError(ParserNode $obj, string $message, bool $stop = true): void
    {
        $location = $obj->getLocationString(true, Terminal::Red);
        Log::error("{$location}: Semantic error. $message.");
        if ($stop) {
            die("\nParsing of '{$this->filename}' stopped.\n");
        }
    }

    private function initSyntaxHandler(): void
    {
        if (is_null($this->syntaxHandler)) {
            $this->syntaxHandler = new NullSyntaxHandler();
        }

        $this->stream->setGlobalHandler([$this->syntaxHandler, "tokenHandler"]);
    }

}