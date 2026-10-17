<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Stops one paid account being shared by a whole batch: a student may stay
 * logged in on a limited number of devices (setting "max_devices"). When a new
 * login goes over the limit, the oldest sessions are signed out.
 * Works with SESSION_DRIVER=database (sessions.user_id + last_activity).
 */
class DeviceLimit
{
    public static function enforce(User $user, string $currentSessionId): int
    {
        $max = (int) setting('max_devices', 2);
        if ($max < 1 || $user->isStaff() || config('session.driver') !== 'database') {
            return 0;
        }
        $others = DB::table('sessions')->where('user_id', $user->id)->where('id', '!=', $currentSessionId)
            ->orderByDesc('last_activity')->pluck('id');
        $drop = $others->slice($max - 1);
        if ($drop->isNotEmpty()) {
            DB::table('sessions')->whereIn('id', $drop)->delete();
        }
        return $drop->count();
    }

    /** Sessions of this user, newest first, for the profile "active devices" list. */
    public static function sessions(User $user)
    {
        if (config('session.driver') !== 'database') {
            return collect();
        }
        return DB::table('sessions')->where('user_id', $user->id)->orderByDesc('last_activity')->get(['id', 'ip_address', 'user_agent', 'last_activity'])
            ->map(function ($s) {
                $ua = (string) $s->user_agent;
                $device = str_contains($ua, 'Android') ? 'Android' : (str_contains($ua, 'iPhone') || str_contains($ua, 'iPad') ? 'iPhone / iPad' : (str_contains($ua, 'Windows') ? 'Windows PC' : (str_contains($ua, 'Mac') ? 'Mac' : (str_contains($ua, 'Linux') ? 'Linux' : 'Device'))));
                $browser = str_contains($ua, 'Edg/') ? 'Edge' : (str_contains($ua, 'Chrome') ? 'Chrome' : (str_contains($ua, 'Firefox') ? 'Firefox' : (str_contains($ua, 'Safari') ? 'Safari' : 'Browser')));
                return (object) ['id' => $s->id, 'label' => "$browser on $device", 'ip' => $s->ip_address, 'at' => \Illuminate\Support\Carbon::createFromTimestamp($s->last_activity)];
            });
    }

    public static function logoutOthers(User $user, string $currentSessionId): int
    {
        if (config('session.driver') !== 'database') {
            return 0;
        }
        return DB::table('sessions')->where('user_id', $user->id)->where('id', '!=', $currentSessionId)->delete();
    }
}
