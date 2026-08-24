#!/bin/sh
set -eu

COMPOSER=composer.json COMPOSER_VENDOR_DIR=vendor composer install \
    --no-dev \
    --no-interaction \
    --no-progress \
    --optimize-autoloader \
    --prefer-dist
