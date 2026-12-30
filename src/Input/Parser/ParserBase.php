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

abstract class ParserBase
{
    protected string $filename;
    protected ?Stream $stream = null;
    protected ?ScannerBase $scanner = null;
    protected bool $storeEverything = false;

    protected SyntaxHandlerInterface|null $syntaxHandler = null;

    public function parseFile(string $filename, bool $debug = false): void
    {
        $this->filename = basename($filename);

        ParseDiagnostics::begin();
        try {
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

            // Non-fatal errors reported while parsing
            ParseDiagnostics::throwIfErrors();
        } finally {
            ParseDiagnostics::end();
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
     * True if errors were reported (non-fatal semantic errors) during the parsing in progress
     * @return bool
     */
    public function getPendingError(): bool
    {
        return ParseDiagnostics::hasErrors();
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
        // ParserNode is abstract: an anonymous node just stores the current location
        $node = new class extends ParserNode {
            public function __construct()
            {
                parent::__construct(ParserNode::eType);
            }
        };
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
        $obj->semanticError($message, $stop);
    }

    private function initSyntaxHandler(): void
    {
        if (is_null($this->syntaxHandler)) {
            $this->syntaxHandler = new NullSyntaxHandler();
        }

        $this->stream->setGlobalHandler([$this->syntaxHandler, "tokenHandler"]);
    }

}