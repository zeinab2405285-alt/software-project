<?php
declare(strict_types=1);

namespace SIS\Models;

final class NotificationRepository extends Repository
{
    public function add(int $userId, string $message): void
    {
        $this->run('INSERT INTO notifications(user_id,message) VALUES(?,?)', [$userId, mb_substr($message, 0, 255)]);
    }

    public function forUser(int $userId): array
    {
        return $this->rows('SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC,id DESC', [$userId]);
    }

    public function unread(int $userId): int
    {
        return (int)$this->value('SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0', [$userId]);
    }

    public function markAllRead(int $userId): void
    {
        $this->run('UPDATE notifications SET is_read=1 WHERE user_id=?', [$userId]);
    }
}
