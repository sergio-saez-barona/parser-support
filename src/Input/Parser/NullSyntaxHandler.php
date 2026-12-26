<?php
/**
 * This file is part of ssaezba/parser-support.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2022-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\ParserSupport;


class NullSyntaxHandler implements SyntaxHandlerInterface
{
    public function setInputFiles($inputFiles)
    {
    }

    public function beginParseFile(string $filename, bool $builtin = false)
    {
    }

    public function endParseFile()
    {
    }

    public function beginSection(string $section)
    {
    }

    public function endSection()
    {
    }

    public function tokenHandler(TokenBase $token)
    {
    }

}