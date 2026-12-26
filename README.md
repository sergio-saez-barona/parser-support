# parser-support

A support library to create PHP parsers using `cdt-grammar-gen`
(namespace `Ssaezba\ParserSupport`).

The root class of the models built by the parsers, `ParserNode`, is defined in
`cdml/parser-support.cdml` and extends `Ssaezba\DataModelCore\EClass`
(package `ssaezba/datamodel-core`), so the parsed models can be serialized.
`cdt-datamodel-tool` finds `parser-support.cdml` automatically when this package
is installed. `make` regenerates its PHP code in `auto/` as a template;
`ParserNodeOperations.php` is hand-written.

## License

MIT. See [LICENSE](LICENSE).
