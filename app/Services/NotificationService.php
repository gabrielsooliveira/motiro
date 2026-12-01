<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\User;

class NotificationService
{
    /**
     * Send in-app notification to a user
     */
    public static function notify(
        User|string $user,
        string $type,
        string $title,
        string $message,
        ?string $actionUrl = null,
        ?array $data = null
    ): Notification {
        $userId = $user instanceof User ? $user->id : $user;

        return Notification::create([
            'user_id' => $userId,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'action_url' => $actionUrl,
            'data' => $data,
        ]);
    }

    /**
     * Alias compatible with (User, title, message, type, data) signature
     */
    public static function send(
        User|string $user,
        string $title,
        string $message,
        string $type = 'info',
        ?array $data = null,
        ?string $actionUrl = null
    ): Notification {
        return self::notify($user, $type, $title, $message, $actionUrl, $data);
    }

    /**
     * Notify an entire squad
     */
    public static function notifySquad(
        $squad,
        string $type,
        string $title,
        string $message,
        ?string $actionUrl = null
    ): void {
        foreach ($squad->members as $member) {
            self::notify($member->id, $type, $title, $message, $actionUrl);
        }
    }

    /**
     * Notify an entire guild
     */
    public static function notifyGuild(
        $guild,
        string $type,
        string $title,
        string $message,
        ?string $actionUrl = null
    ): void {
        foreach ($guild->members as $member) {
            self::notify($member->id, $type, $title, $message, $actionUrl);
        }
    }
}
