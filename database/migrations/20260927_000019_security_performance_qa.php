<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Database\MigrationInterface;
use Warext\MinecraftWeb\Database\SchemaInspector;

return new class implements MigrationInterface {
    public function id(): string
    {
        return '20260927_000019_security_performance_qa';
    }

    public function up(PDO $pdo): void
    {
        SchemaInspector::ensureIndex($pdo, 'users', 'idx_s21_users_status_id', ['status', 'id']);
        SchemaInspector::ensureIndex($pdo, 'orders', 'idx_s21_orders_user_status_id', ['user_id', 'status', 'id']);
        SchemaInspector::ensureIndex($pdo, 'orders', 'idx_s21_orders_status_id', ['status', 'id']);
        SchemaInspector::ensureIndex($pdo, 'store_products', 'idx_s21_products_status_category_published', ['status', 'category_id', 'published_at', 'id']);
        SchemaInspector::ensureIndex($pdo, 'notifications', 'idx_s21_notifications_user_read_id', ['user_id', 'read_at', 'id']);
        SchemaInspector::ensureIndex($pdo, 'minecraft_delivery_jobs', 'idx_s21_delivery_status_available_id', ['status', 'available_at', 'id']);
        SchemaInspector::ensureIndex($pdo, 'payment_callbacks', 'idx_s21_callbacks_retention_id', ['retain_until', 'id']);
        SchemaInspector::ensureIndex($pdo, 'content_posts', 'idx_s21_content_status_published_id', ['status', 'published_at', 'id']);
        SchemaInspector::ensureIndex($pdo, 'api_tokens', 'idx_s21_api_user_revoked_expiry', ['user_id', 'revoked_at', 'expires_at', 'id']);
    }

};
