.PHONY : default check php html install clean distclean

#
# DEFINES
#

# IDML

DEBUG = info
SETTINGS = -p Model
PHP_FLAGS = -F use-package-ns -F no-php-generate-providers -F php-one-line-param-list
INCLUDES =
ITI-DATAMODEL-GEN = iti-datamodel-gen -v ${DEBUG} ${SETTINGS}

IDML_FILES = $(patsubst %.idml,-i %.idml, $(sort $(wildcard *.idml)))

#
# RULES
#

default: php

php:
	${ITI-DATAMODEL-GEN} ${PHP_FLAGS} ${INCLUDES} ${IDML_FILES} -o php -l php

clean:
	@rm -rf php || true

distclean: clean

install:
	@cp -vb $$(find php/ -name "*.php") ../


