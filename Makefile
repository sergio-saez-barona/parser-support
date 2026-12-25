#
# Generates, with cdt-datamodel-tool, the PHP code of the ParserNode model (cdml/parser-support.cdml)
# in auto/ (not versioned) to be used as a template of this package. The code is NOT copied
# automatically: ParserNodeOperations.php is hand-written and has to be kept.
#
CDMT = cdt-datamodel-tool
CDML_DIR = cdml
FILES = ${CDML_DIR}/parser-support.cdml
.PHONY : default php clean
default: php
php: clean
	@echo "\n### Generating PHP code ...\n"
	@${CDMT} php -o auto ${FILES}
	@${CDMT} php -s json -o auto ${FILES}
clean:
	@rm -rf auto
