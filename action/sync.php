<?php

use dokuwiki\plugin\bibliography\meta\data\SyncProgress;
use dokuwiki\Extension\ActionPlugin;
use dokuwiki\Extension\Event;
use dokuwiki\Extension\EventHandler;
use dokuwiki\plugin\bibliography\meta\data\DataLoader;

class action_plugin_bibliography_sync extends ActionPlugin
{
    private const AJAX_CALL = 'plugin_bibliography_sync';
    private const MODE_START = 'start';
    private const MODE_STEP = 'step';
    private const MODE_RESET = 'reset';

    public function register(EventHandler $controller): void
    {
        $controller->register_hook('AJAX_CALL_UNKNOWN', 'BEFORE', $this, 'handleAjax');
    }

    public function handleAjax(Event &$event, mixed $param): void
    {
        if ($event->data !== self::AJAX_CALL) {
            return;
        }

        $event->preventDefault();
        $event->stopPropagation();
        header('Content-Type: application/json; charset=utf-8');

        try {
            $this->checkAccess();
            $progress = $this->run();
            echo json_encode(['error' => ''] + $progress->data(), JSON_THROW_ON_ERROR);
        } catch (Throwable $error) {
            http_status(500);
            echo json_encode(['error' => $error->getMessage()], JSON_THROW_ON_ERROR);
        }
    }

    private function checkAccess(): void
    {
        global $INPUT;

        $admin = plugin_load('admin', 'bibliography_datasource');
        if (!$admin || !$admin->isAccessibleByCurrentUser()) {
            throw new RuntimeException('Administrator access is required.');
        }

        if (getSecurityToken() !== $INPUT->str('sectok')) {
            throw new RuntimeException('The security token is invalid.');
        }
    }

    private function run(): SyncProgress
    {
        global $INPUT;

        $sourceId = $INPUT->int('source');
        if ($sourceId <= 0) {
            throw new InvalidArgumentException('The source identifier is invalid.');
        }

        return match ($INPUT->str('mode')) {
            self::MODE_START => DataLoader::startSync($sourceId),
            self::MODE_STEP => DataLoader::stepSync($sourceId),
            self::MODE_RESET => DataLoader::resetSync($sourceId),
            default => throw new InvalidArgumentException('The synchronization mode is invalid.'),
        };
    }
}
