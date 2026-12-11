<?php
/**
 * Javad AI — محدودیت نرخ
 * ---------------------------------------------------------------------
 * جلوگیری از سوءاستفاده و کنترل هزینه API.
 */

declare(strict_types=1);

/**
 * @return array{allowed:bool, reason:string, retry_after:int}
 */
function javad_rate_check(string $actorId): array
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return ['allowed' => true, 'reason' => 'no_session', 'retry_after' => 0];
    }

    // ── محدودیت در دقیقه
    $now = time();
    $win = $_SESSION['javad_rl'] ?? ['start' => $now, 'count' => 0];
    if ($now - (int)$win['start'] >= 60) {
        $win = ['start' => $now, 'count' => 0];
    }
    if ((int)$win['count'] >= JAVAD_RATE_LIMIT) {
        return [
            'allowed' => false,
            'reason' => 'rate_limit_minute',
            'retry_after' => 60 - ($now - (int)$win['start']),
        ];
    }
    $win['count'] = (int)$win['count'] + 1;
    $_SESSION['javad_rl'] = $win;

    // ── محدودیت روزانه
    $daily = javad_daily_count($actorId);
    if ($daily >= JAVAD_DAILY_LIMIT) {
        return ['allowed' => false, 'reason' => 'rate_limit_daily', 'retry_after' => 3600];
    }

    return ['allowed' => true, 'reason' => 'ok', 'retry_after' => 0];
}
