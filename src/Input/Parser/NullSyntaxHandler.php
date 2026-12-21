<?php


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