<?php

/**
 * This file must be unique named and placed in the root of the web server.
 *
 * This file contains main logic check incoming data from GitHub.
 */

use CleantalkHubGitKeeper\HubGitKeeper;
use CleantalkHubGitKeeper\Utils\Logger;
use CleantalkHubGitKeeper\Utils\Utils;

global $app_dir;
$app_dir = dirname(__DIR__);

if ( ! file_exists($app_dir . '/vendor/autoload.php') ) {
    http_response_code(501);
    exit('Service unavailable.');
}

require $app_dir . '/vendor/autoload.php';

try {
    $dotenv = Dotenv\Dotenv::createImmutable($app_dir, '.config');
    $dotenv->load();

    $secret = Utils::getEnv('GITHUB_WEBHOOK_SECRET');
    if ( $secret === '' ) {
        http_response_code(501);
        exit('Service unavailable.');
    }

    $event = $_SERVER['HTTP_X_GITHUB_EVENT'] ?? null;
    $signature = $_SERVER['HTTP_X_HUB_SIGNATURE_256'] ?? '';
    $raw_content = file_get_contents('php://input');
    if ( ! $raw_content || ! $event ) {
        http_response_code(403);
        exit('Request rejected.');
    }

    if ( ! Utils::validateGitHubSignature($raw_content, $signature, $secret) ) {
        http_response_code(403);
        exit('Request rejected.');
    }

    try {
        $content = json_decode($raw_content, true, 512, JSON_THROW_ON_ERROR);
    } catch (Exception $e) {
        http_response_code(403);
        Logger::log($e->getMessage());
        exit('Request rejected.');
    }

    $app = new HubGitKeeper($event, $content);
    $response = $app->run();
    $response->send();
} catch (Exception $e) {
    Logger::log($e->getMessage());
    Logger::log($e->getTraceAsString());
    http_response_code($e->getCode());
    exit('Request failed.');
}
