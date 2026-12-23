.PHONY : default check php html install clean distclean

#
# DEFINES
#

# CDML

DEBUG = info
SETTINGS = -p Model
PHP_FLAGS = -F use-package-ns -F no-php-generate-providers -F php-one-line-param-list
INCLUDES =
ITI-DATAMODEL-GEN = iti-datamodel-gen -v ${DEBUG} ${SETTINGS}

CDML_FILES = $(patsubst %.cdml,-i %.cdml, $(sort $(wildcard *.cdml)))

#
# RULES
#

default: php

php:
	${ITI-DATAMODEL-GEN} ${PHP_FLAGS} ${INCLUDES} ${CDML_FILES} -o php -l php

clean:
	@rm -rf php || true

distclean: clean

install:
	@cp -vb $$(find php/ -name "*.php") ../


