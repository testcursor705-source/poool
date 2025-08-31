<?php
namespace PoolSessionsJalali;

class Jalali {
    public static function gregorian_to_jalali($gy, $gm, $gd) {
        $g_d_m = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];
        $gy2 = ($gm > 2) ? ($gy + 1) : $gy;
        $days = 355666 + (365 * $gy) + ((int)(($gy2 + 3) / 4)) - ((int)(($gy2 + 99) / 100)) + ((int)(($gy2 + 399) / 400)) + $gd + $g_d_m[$gm - 1];
        $jy = -1595 + (33 * ((int)($days / 12053)));
        $days %= 12053;
        $jy += 4 * ((int)($days / 1461));
        $days %= 1461;
        $jy += (int)(($days - 1) / 365);
        if ($days > 365) $days = ($days - 1) % 365;
        $jm = ($days < 186) ? 1 + (int)($days / 31) : 7 + (int)(($days - 186) / 30);
        $jd = 1 + (($days < 186) ? ($days % 31) : (($days - 186) % 30));
        return [$jy, $jm, $jd];
    }
    
    public static function jalali_to_gregorian($jy, $jm, $jd) {
        $gy = ($jy <= 979) ? 621 : 1600;
        $jy -= ($jy <= 979) ? 0 : 979;
        $days = (365 * $jy) + ((int)($jy / 33) * 8) + ((int)((($jy % 33) + 3) / 4)) + 78 + $jd + (($jm < 7) ? ($jm - 1) * 31 : (($jm - 7) * 30) + 186);
        $gy += 400 * ((int)($days / 150581));
        $days %= 150581;
        $gy += 100 * ((int)($days / 36524));
        $days %= 36524;
        $gy += 4 * ((int)($days / 1461));
        $days %= 1461;
        $gy += (int)(($days - 1) / 365);
        if ($days > 365) $days = ($days - 1) % 365;
        $gm = ($days < 186) ? 1 + (int)($days / 31) : 7 + (int)(($days - 186) / 30);
        $gd = 1 + (($days < 186) ? ($days % 31) : (($days - 186) % 30));
        return [$gy, $gm, $gd];
    }
    
    public static function jalali_month_length($jy, $jm) {
        if ($jm <= 6) return 31;
        if ($jm <= 11) return 30;
        if ($jm == 12) {
            $leap = (($jy + 1) % 33 % 4 == 1) ? 1 : 0;
            return $leap ? 30 : 29;
        }
        return 0;
    }
}
