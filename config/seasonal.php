<?php
function isChristmasSeason(): bool {
    $m = (int)date('n');
    $d = (int)date('j');
    return ($m === 12 && $d >= 1) || ($m === 1 && $d <= 7);
}

function isRamadanSeason(): bool {
    $year  = (int)date('Y');
    $today = date('Y-m-d');
    $ranges = [
        2024 => ['2024-03-11', '2024-04-09'],
        2025 => ['2025-03-01', '2025-03-29'],
        2026 => ['2026-02-18', '2026-03-18'],
        2027 => ['2027-02-07', '2027-03-08'],
        2028 => ['2028-01-27', '2028-02-25'],
        2029 => ['2029-01-16', '2029-02-14'],
        2030 => ['2030-01-05', '2030-02-03'],
    ];
    if (isset($ranges[$year])) {
        return $today >= $ranges[$year][0] && $today <= $ranges[$year][1];
    }
    return false;
}

function isWheelSeason(): bool {
    return isChristmasSeason() || isRamadanSeason();
}

function getWheelSeason(): string {
    if (isChristmasSeason()) return 'christmas';
    if (isRamadanSeason())   return 'ramadan';
    return 'none';
}

/**
 * DB-aware wheel availability check.
 * Reads admin schedule from wheel_schedule table; falls back to seasonal logic.
 */
function isWheelActiveDB(PDO $db): bool {
    try {
        $row = $db->query("SELECT mode, active_days, date_from, date_to FROM wheel_schedule WHERE id=1")->fetch(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        return isWheelSeason();
    }
    if (!$row) return isWheelSeason();

    switch ($row['mode']) {
        case 'always':
            return true;
        case 'never':
            return false;
        case 'days_of_week':
            $days = array_filter(array_map('intval', explode(',', $row['active_days'] ?? '')));
            return in_array((int)date('N'), $days); // 1=Mon … 7=Sun
        case 'date_range':
            $today = date('Y-m-d');
            return $row['date_from'] && $row['date_to']
                && $today >= $row['date_from']
                && $today <= $row['date_to'];
        default:
            return isWheelSeason();
    }
}
