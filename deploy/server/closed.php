<?php

/*
 * wc-deploy: stands in for the front controller while the hosting is emptied and filled
 * again, put there by deploy/deploy.py. Every address answers that an update is running:
 * the installed Android app takes a 503 for "no answer now", and anything else for a
 * server that is not its own. Old syntax on purpose: it runs before the host's PHP
 * has been asked for its version.
 */

// The deploy's own throwaway names keep the plain "nothing here": its proof that nothing
// of the application can be fetched, and its script that has removed itself, go by it.
if (preg_match('~wc-(canary|run)-~', isset($_SERVER['REQUEST_URI']) ? (string) $_SERVER['REQUEST_URI'] : '')) {
    http_response_code(404);
    exit;
}

http_response_code(503);
header('Retry-After: 60');
header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store');
exit('Updating.');
