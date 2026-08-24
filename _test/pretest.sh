#!/bin/sh
set -eu

COMPOSER=composer.json composer install \
    --no-dev \
    --no-interaction \
    --no-progress \
    --optimize-autoloader \
    --prefer-dist
