<?php
// shared/Events/EventBus.php

namespace CampRent\Shared\Events;

class EventBus
{
    /**
     * Publish an event to Database Log (synchronous storage, replacing RabbitMQ)
     */
    public static function publish(string $routingKey, array $data): void
    {
        try {
            $pdo = \CampRent\Shared\Database\Connection::getInstance();
            // Store directly in failed_events or an events_log table. We'll use failed_events for now.
            $stmt = $pdo->prepare("
                INSERT INTO failed_events (routing_key, payload, created_at)
                VALUES (?, ?, NOW())
            ");
            $stmt->execute([$routingKey, json_encode([
                'event'     => $routingKey,
                'timestamp' => date('c'),
                'source'    => $_ENV['SERVICE_NAME'] ?? 'monolith',
                'data'      => $data,
            ])]);
        } catch (\Throwable $e) {
            error_log("EventBus publish failed [{$routingKey}]: " . $e->getMessage());
        }
    }

    /**
     * Subscribe to events (for worker processes)
     */
    public static function subscribe(string $routingKey, callable $callback): void
    {
        // No-op in monolith without worker daemon, or we can implement a basic loop.
    }
}
