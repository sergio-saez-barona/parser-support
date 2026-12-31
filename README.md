# parser-support

A support library to create PHP parsers using `cdt-grammar-gen`
(namespace `Ssaezba\ParserSupport`).

The root class of the models built by the parsers, `ParserNode`, is defined in
`cdml/parser-support.cdml` and extends `Ssaezba\DataModelCore\EClass`
(package `ssaezba/datamodel-core`), so the parsed models can be serialized.
`cdt-datamodel-tool` finds `parser-support.cdml` automatically when this package
is installed. `make` regenerates its PHP code in `auto/` as a template;
`ParserNodeOperations.php` is hand-written.

## Errors

`ParserBase::parseFile()` throws a `Ssaezba\ParserSupport\ParseError` (a `RuntimeException`) when the file has
errors; nothing is printed and the process is not ended. The message has one line
`file:line:column: <Syntax|Lexical|Semantic> error. Description.` per error, and `getDiagnostics()` returns the
errors as `ParseDiagnostic` objects (`kind`, `description`, `filename`, `line`, `column`).

* Syntax and lexical errors stop the parsing.
* `ParserNode::semanticError($message)` stops it too. `semanticError($message, false)` keeps the error and the
  parsing goes on, so a file can report several semantic errors: `parseFile()` throws one `ParseError` with all of
  them when it ends. Imported files parsed inside `parseFile()` add their errors to the same list.

The syntax error message lists everything that could have been written at that point, not only the token that
the last rule required. `Stream::test()` remembers the tokens that failed at the current position, so after a loop
the message has the tokens that would continue it too:

```
a.txt:4:3: Syntax error. Unexpected IDENT (badName). 'NAME' | 'end' is expected.
```

```php
try {
    $parser->parseFile($filename);
} catch (\Ssaezba\ParserSupport\ParseError $error) {
    fwrite(STDERR, $error->getMessage() . "\n");
    exit(1);
}
```

## License

MIT. See [LICENSE](LICENSE).
