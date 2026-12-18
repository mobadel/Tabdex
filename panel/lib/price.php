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
    $value = (float)($row[$id === 'goldounce' ? 'usd' : 'toman'] ?? 0);
    if (!$at || $at > $now || $now - $at > ($parsian ? 7200 : 3600) || !is_finite($value) || $value <= 0) return null;
    return ['at' => $at, 'value' => $value / ($id === 'parsian50' ? 2 : 1), 'change' => $row['change'] ?? null];
}

function price_initial(string $html, array $cache, int $now): string
{
    $html = preg_replace_callback('/<!--rate:(gold[0-9]+|parsian[0-9]+|melted|ounce)-->/', static function ($match) use ($cache, $now) {
        $id = in_array($match[1], ['melted', 'ounce'], true) ? 'gold' . $match[1] : $match[1];
        $r = price_row($cache, $id, $now);
        if (!$r) return '';
        $time = (new DateTimeImmutable('@' . $r['at']))->setTimezone(new DateTimeZone('Asia/Tehran'));
        return ($id === 'goldounce' ? price_digits($r['value'], 2) . ' دلار' : price_digits($r['value']) . ' تومان') . ' · ' . $time->format('H:i');
    }, $html);
    if (!preg_match('/<!--price:(gold[0-9]+|parsian[0-9]+|goldounce|goldmelted)-->/', $html, $m)) return $html;
    $quote = price_row($cache, $m[1], $now);
    $html = str_replace($m[0], price_context($m[1], $quote, $cache, $now), $html);
    if (!$quote) return $html;
    $ounce = $m[1] === 'goldounce';
    if ($ounce) $html = str_replace('id="asset-unit">تومان', 'id="asset-unit">دلار', $html);
    $date = (new DateTimeImmutable('@' . $quote['at']))->setTimezone(new DateTimeZone('Asia/Tehran'));
    $html = str_replace('<strong id="asset-price">در حال دریافت…</strong>',
        '<strong id="asset-price">' . price_digits($quote['value'], $ounce ? 2 : 0) . '</strong>', $html);
    if (is_numeric($quote['change'])) {
        $html = str_replace('id="asset-change"><strong>—</strong>',
            'id="asset-change"><strong dir="ltr">' . price_digits((float)$quote['change'], 2) . '٪</strong>', $html);
    }
    return str_replace('در حال دریافت نرخ لحظه ای</div>',
        'دریافت نرخ به وقت تهران <time dir="ltr" datetime="' . $date->format('c') . '">' . $date->format('Y-m-d H:i') . '</time></div>', $html);
}

function price_context(string $id, ?array $quote, array $cache, int $now): string
{
    if ($id === 'goldounce' || $id === 'goldmelted') {
        $unit = $id === 'goldounce' ? 'دلار برای هر اونس تروا' : 'تومان برای هر مثقال طلای آب‌شده';
        return '<p>واحد نرخ در TGJU برای این دارایی ' . $unit . ' است. <a href="/methodology/">روش دریافت نرخ</a></p>';
    }
    $parsian = str_starts_with($id, 'parsian');
    $n = (int)preg_replace('/[^0-9]/', '', $id);
    $title = $parsian ? 'وزن و ارزش طلای سکه پارسیان ' . price_digits($n) . ' سوت'
                      : 'ارزش هر گرم طلای ' . price_digits($n) . ' عیار';
    if ($parsian) {
        $text = 'وزن این قطعه ' . price_digits($n / 1000, 3) . ' گرم است. با عیار ۷۵۰، مقدار طلای خالص آن '
              . price_digits($n * .75, 2) . ' میلی‌گرم است. ';
        $text .= $n === 50 ? 'قیمت و نمودار این وزن از نصف نرخ ۱۰۰ سوت در طلا دات آی‌آر به دست می‌آیند؛ قیمت فروشنده ممکن است متفاوت باشد.'
                          : 'مبنای قیمت، جدول پارسیان عیار ۷۵۰ در طلا دات آی‌آر است.';
        $gold = price_row($cache, 'gold18', $now);
        if ($gold && $quote) {
            $text .= ' ارزش تقریبی همین وزن طلای ۱۸ عیار بدون هزینه بسته‌بندی و اجرت '
                  . price_digits($gold['value'] * $n / 1000) . ' تومان است. زمان دریافت دو نرخ می‌تواند متفاوت باشد.';
        }
        $href = '/price/gold/gold18/';
        $label = 'قیمت هر گرم طلای ۱۸ عیار';
    } else {
        $text = 'سهم طلای خالص از هر گرم حدود ' . price_digits(100 * $n / 24, 2) . '٪ است. ';
        $text .= in_array($n, [18,24], true) ? 'نرخ هر گرم از شبکه اطلاع‌رسانی طلا و ارز (TGJU) دریافت می‌شود.'
           : 'برای محاسبه نرخ نظری هر گرم، قیمت طلای ۲۴ عیار در TGJU را در ' . price_digits($n) . ' ضرب و بر ۲۴ تقسیم می‌کنیم.';
        $text .= ' این عدد شامل اجرت ساخت و سود فروشنده نیست.';
        $href = '/convert/' . $id . '-to-irt/';
        $label = 'محاسبه ارزش وزن دلخواه طلای ' . price_digits($n) . ' عیار';
    }
    $html = '<section class="card market-prices"><h2>' . $title . '</h2><p>' . $text . '</p>';
    if ($quote) {
        $html .= '<ul>';
        foreach ($parsian ? [1,2,5,10] : [1,2,5,10,20] as $qty) {
            $html .= '<li>' . price_digits($qty) . ($parsian ? ' قطعه' : ' گرم') . ' · '
                   . price_digits($quote['value'] * $qty) . ' تومان</li>';
        }
        $html .= '</ul>';
    }
    $history = json_decode((string)@file_get_contents(dirname(__DIR__,2) . '/api/cache/price-closes.json'), true);
    $points = $history[$id === 'parsian50' ? 'parsian100' : $id] ?? [];
    $zone = new DateTimeZone('Asia/Tehran');
    $today = (new DateTimeImmutable('@' . $now))->setTimezone($zone)->format('Y-m-d');
    $rows = [];
    foreach (array_reverse($points) as [$at,$value]) {
        $date = (new DateTimeImmutable('@' . (int)$at))->setTimezone($zone)->format('Y-m-d');
        if ($date >= $today || $value <= 0 || $now - $at > 14 * 86400) continue;
        $rows[] = '<tr><th scope="row" dir="ltr">' . $date . '</th><td>' .
                  price_digits($id === 'parsian50' ? $value / 2 : $value) . '</td></tr>';
    }
    if ($rows) $html .= '<details><summary>آخرین نرخ ثبت‌شده در روزهای گذشته</summary><table><thead><tr><th>تاریخ میلادی</th><th>تومان</th></tr></thead><tbody>'
                     . implode('',array_slice($rows,0,7)) . '</tbody></table></details>';
    return $html . '<a href="' . $href . '">' . $label . '</a><a href="/methodology/">منابع و روش محاسبه</a></section>';
}
