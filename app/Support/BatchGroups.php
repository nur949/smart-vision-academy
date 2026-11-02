<?php

namespace App\Support;

use App\Models\Enrollment;

/** Community group links for one enrollment. A link set on the batch wins over the course link. */
class BatchGroups
{
    public const CHANNELS = [
        'whatsapp_group_url' => ['WhatsApp', 'whatsapp'],
        'telegram_group_url' => ['Telegram', 'send'],
        'facebook_group_url' => ['Facebook group', 'facebook'],
        'discord_url' => ['Discord', 'message'],
    ];

    /** @return array<int, array{label: string, icon: string, url: string, key: string}> */
    public static function for(?Enrollment $enrollment): array
    {
        if (! $enrollment || ! $enrollment->grantsAccess()) {
            return [];
        }
        $links = [];
        foreach (self::CHANNELS as $column => [$label, $icon]) {
            $url = $enrollment->batch?->{$column} ?: $enrollment->course?->{$column};
            if ($url && preg_match('#^https?://#i', $url)) {
                $links[] = ['label' => $label, 'icon' => $icon, 'url' => $url, 'key' => $column];
            }
        }
        return $links;
    }
}
