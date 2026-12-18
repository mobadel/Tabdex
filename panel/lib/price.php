<?php
declare(strict_types=1);

function price_digits(float $value, int $digits = 0): string
{
    return strtr(number_format($value, $digits, '.', ','), array_combine(
        str_split('0123456789.,'), preg_split('//u', '۰۱۲۳۴۵۶۷۸۹٫٬', -1, PREG_SPLIT_NO_EMPTY)
    ));
}

function price_row(array $cache, string $id, int $now): ?array
{
    $key = $id === 'parsian50' ? 'parsian100' : $id;
    $row = $cache['assets'][$key] ?? null;
    if (!is_array($row) || !empty($cache['stale']) || in_array($key, (array)($cache['carried'] ?? []), true)) return null;
    $parsian = str_starts_with($key, 'parsian');
    $at = $parsian ? strtotime((string)($row['updated'] ?? '')) : (int)($cache['fetched_unix'] ?? 0);
    $value = (float)($row['toman'] ?? 0);
    if (!$at || $at > $now || $now - $at > ($parsian ? 7200 : 3600) || !is_finite($value) || $value <= 0) return null;
    return ['at' => $at, 'value' => $value / ($id === 'parsian50' ? 2 : 1), 'change' => $row['change'] ?? null];
}

function price_initial(string $html, array $cache, int $now): string
{
    $html = preg_replace_callback('/<!--rate:(gold[0-9]+|parsian[0-9]+|melted)-->/', static function ($match) use ($cache, $now) {
        $id = $match[1] === 'melted' ? 'goldmelted' : $match[1];
        $r = price_row($cache, $id, $now);
        if (!$r) return '';
        $time = (new DateTimeImmutable('@' . $r['at']))->setTimezone(new DateTimeZone('Asia/Tehran'));
        return price_digits($r['value']) . ' تومان · ' . $time->format('H:i');
    }, $html);
    if (!preg_match('/<!--price:(gold[0-9]+|parsian[0-9]+)-->/', $html, $m)) return $html;
    $quote = price_row($cache, $m[1], $now);
    if (!$quote) return $html;
    $date = (new DateTimeImmutable('@' . $quote['at']))->setTimezone(new DateTimeZone('Asia/Tehran'));
    $html = str_replace('<strong id="asset-price">در حال دریافت…</strong>',
        '<strong id="asset-price">' . price_digits($quote['value']) . '</strong>', $html);
    if (is_numeric($quote['change'])) {
        $html = str_replace('id="asset-change"><strong>—</strong>',
            'id="asset-change"><strong dir="ltr">' . price_digits((float)$quote['change'], 2) . '٪</strong>', $html);
    }
    return str_replace('در حال دریافت نرخ لحظه ای</div>',
        'دریافت نرخ به وقت تهران <time dir="ltr" datetime="' . $date->format('c') . '">' . $date->format('Y-m-d H:i') . '</time></div>', $html);
}
