<?php

if (! function_exists('rupiah')) {
    function rupiah($amount): string
    {
        $val = (int) round((float) ($amount ?? 0));
        return 'Rp ' . number_format($val, 0, ',', '.');
    }
}

if (! function_exists('terbilang_angka')) {
    function terbilang_angka(int $n): string
    {
        $words = ['', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima', 'Enam', 'Tujuh', 'Delapan', 'Sembilan', 'Sepuluh', 'Sebelas'];
        if ($n < 12) {
            return $words[$n] ?? '';
        }
        if ($n < 20) {
            return terbilang_angka($n - 10) . ' Belas';
        }
        if ($n < 100) {
            return trim(terbilang_angka(intdiv($n, 10)) . ' Puluh ' . terbilang_angka($n % 10));
        }
        if ($n < 200) {
            return trim('Seratus ' . terbilang_angka($n - 100));
        }
        if ($n < 1000) {
            return trim(terbilang_angka(intdiv($n, 100)) . ' Ratus ' . terbilang_angka($n % 100));
        }
        if ($n < 2000) {
            return trim('Seribu ' . terbilang_angka($n - 1000));
        }
        if ($n < 1000000) {
            return trim(terbilang_angka(intdiv($n, 1000)) . ' Ribu ' . terbilang_angka($n % 1000));
        }
        if ($n < 1000000000) {
            return trim(terbilang_angka(intdiv($n, 1000000)) . ' Juta ' . terbilang_angka($n % 1000000));
        }
        return trim(terbilang_angka(intdiv($n, 1000000000)) . ' Miliar ' . terbilang_angka($n % 1000000000));
    }
}

if (! function_exists('terbilang_rupiah')) {
    function terbilang_rupiah($amount): string
    {
        $val = max(0, (int) round((float) ($amount ?? 0)));
        if ($val === 0) {
            return 'Nol Rupiah';
        }
        return trim(preg_replace('/\s+/', ' ', terbilang_angka($val))) . ' Rupiah';
    }
}

if (! function_exists('tgl_id')) {
    function tgl_id(?string $date): string
    {
        if (empty($date)) {
            return '-';
        }
        $ts = strtotime($date);
        if (! $ts) {
            return (string) $date;
        }
        $months = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];
        $d = date('d', $ts);
        $m = $months[(int) date('n', $ts)] ?? date('M', $ts);
        $y = date('Y', $ts);
        return "{$d} {$m} {$y}";
    }
}

if (! function_exists('tgl_waktu_id')) {
    function tgl_waktu_id(?string $datetime): string
    {
        if (empty($datetime)) {
            return '-';
        }
        $ts = strtotime($datetime);
        if (! $ts) {
            return (string) $datetime;
        }
        return tgl_id(date('Y-m-d', $ts)) . ', ' . date('H:i', $ts) . ' WIB';
    }
}

if (! function_exists('month_label')) {
    function month_label(string $ym): string
    {
        if (! preg_match('/^(\d{4})-(\d{2})$/', $ym, $m)) {
            return $ym;
        }
        $months = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];
        return ($months[(int) $m[2]] ?? $m[2]) . ' ' . $m[1];
    }
}

if (! function_exists('initials')) {
    function initials(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name)) ?: [];
        $out   = '';
        foreach ($parts as $part) {
            if ($part !== '') {
                $out .= mb_strtoupper(mb_substr($part, 0, 1));
            }
            if (mb_strlen($out) >= 2) {
                break;
            }
        }
        return $out ?: 'BK';
    }
}

if (! function_exists('wa_url')) {
    function wa_url(?string $phone, string $message = ''): string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);
        if ($digits === '') {
            return '#';
        }
        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        } elseif (! str_starts_with($digits, '62')) {
            $digits = '62' . $digits;
        }
        $url = 'https://wa.me/' . $digits;
        if ($message !== '') {
            $url .= '?text=' . rawurlencode($message);
        }
        return $url;
    }
}

if (! function_exists('diff_months_rem')) {
    function diff_months_rem(?string $endDate): array
    {
        if (empty($endDate)) {
            return [
                'days'      => 0,
                'months'    => 0,
                'label'     => 'Belum ada kontrak',
                'isUrgent'  => false,
                'isExpired' => false,
            ];
        }
        $todayTs = strtotime(date('Y-m-d'));
        $endTs   = strtotime(substr($endDate, 0, 10));
        if (! $endTs) {
            return [
                'days'      => 0,
                'months'    => 0,
                'label'     => '-',
                'isUrgent'  => false,
                'isExpired' => false,
            ];
        }
        $days = (int) floor(($endTs - $todayTs) / 86400);
        if ($days < 0) {
            return [
                'days'      => $days,
                'months'    => 0,
                'label'     => 'Lewat ' . abs($days) . ' hari',
                'isUrgent'  => true,
                'isExpired' => true,
            ];
        }
        $months  = intdiv($days, 30);
        $remDays = $days % 30;
        if ($months > 0 && $remDays > 0) {
            $label = "{$months} Bln {$remDays} Hr";
        } elseif ($months > 0) {
            $label = "{$months} Bulan";
        } else {
            $label = "{$days} Hari Lagi";
        }
        return [
            'days'      => $days,
            'months'    => $months,
            'label'     => $label,
            'isUrgent'  => $days <= 14,
            'isExpired' => false,
        ];
    }
}

if (! function_exists('decode_json_list')) {
    function decode_json_list(?string $json): array
    {
        if (empty($json)) {
            return [];
        }
        $decoded = json_decode($json, true);
        return is_array($decoded) ? $decoded : [];
    }
}

if (! function_exists('room_cover')) {
    function room_cover(?string $photosJson): ?string
    {
        $photos = decode_json_list($photosJson);
        return ! empty($photos) ? (string) $photos[0] : null;
    }
}
