<?php
declare(strict_types=1);

// Only existing build outputs are served. Never fetch a remote rate on a page view.
$uri = $_SERVER['REQUEST_URI'] ?? '';
if (!preg_match('~^/convert/([a-z0-9]+-to-[a-z0-9]+)/?\?amount=([0-9]+(?:\.[0-9]+)?)$~D', $uri, $m)
    || strlen($uri) > 160
    || ($html = @file_get_contents(dirname(__DIR__) . "/convert/$m[1]/amount-$m[2].html")) === false) {
    http_response_code(404);
    exit;
}
header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: public, max-age=60');

function quoteNumber(float $n): string {
    $digits = max(0, min(12, max(2, 5 - (int)floor(log10($n)))));
    $formatted = number_format($n, $digits, '.', ',');
    if ($digits) $formatted = rtrim(rtrim($formatted, '0'), '.');
    return strtr($formatted, array_combine(str_split('0123456789.,'), preg_split('//u', '۰۱۲۳۴۵۶۷۸۹٫٬', -1, PREG_SPLIT_NO_EMPTY)));
}

function initialQuote(array $rates, string $from, string $to, float $amount): string {
    $at = (int)($rates['fetched_unix'] ?? 0);
    $age = time() - $at;
    if ($age < 0 || $age > 3600 || !empty($rates['stale'])) return '';
    foreach ([$from, $to] as $id) {
        if (in_array($id, (array)($rates['carried'] ?? []), true)) return '';
        $price = $id === 'irt' ? 1 : ($rates['assets'][$id]['toman'] ?? null);
        if (!is_numeric($price) || $price <= 0 || !is_finite((float)$price)) return '';
        $values[$id] = (float)$price;
    }
    $value = $amount * $values[$from] / $values[$to];
    if (!is_finite($value) || $value < 1e-12) return '';
    $date = (new DateTimeImmutable('@' . $at))->setTimezone(new DateTimeZone('Asia/Tehran'));
    // Both the rate feed and the calculator count the yen in lots of 100.
    $display = static function (float $number, string $id): string {
        $units = [
            'irt' => 'تومان', 'jpy' => 'ین ژاپن', 'gold18' => 'گرم طلای ۱۸ عیار',
            'gold24' => 'گرم طلای ۲۴ عیار', 'goldmelted' => 'مثقال طلای آب‌شده',
            'goldounce' => 'اونس طلا',
        ];
        return quoteNumber($id === 'jpy' ? $number * 100 : $number)
            . ' ' . ($units[$id] ?? strtoupper($id));
    };
    return '<p id="initial-quote">' . $display($amount, $from)
        . ' ≈ <strong>' . $display($value, $to)
        . '</strong> · زمان دریافت نرخ به وقت تهران <time dir="ltr" datetime="'
        . $date->format('c') . '">' . $date->format('Y-m-d H:i') . '</time></p>';
}

if (preg_match('/<!--quote:([a-z0-9]+):([a-z0-9]+)-->/', $html, $ids)) {
    $rates = json_decode((string)@file_get_contents(__DIR__ . '/cache/rates.json'), true);
    if (is_array($rates)) {
        $html = str_replace($ids[0], initialQuote($rates, $ids[1], $ids[2], (float)$m[2]), $html);
    }
}
echo $html;
