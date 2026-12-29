<?php
/** Uyarı kuralı. $gunler: ['Y-m-d' => [sabah|null, aksam|null]] */
function verimAnalizi(array $gunler): array {
    // Boş ve yarım günler (tek sağım girilmiş) ortalamaya katılmaz.
    $tam = [];
    foreach ($gunler as $t => [$s, $a]) if ($s !== null && $a !== null) $tam[$t] = $s + $a;
    ksort($tam);
    $r = ['gun' => 0, 'hafta' => null, 'son3' => null, 'degisim' => null, 'durum' => 'yetersiz'];
    if (!$tam) return $r;
    // Son kayıt günüyle biten 7 takvim günü
    $bas = date('Y-m-d', strtotime(array_key_last($tam) . ' -6 days'));
    $hafta = array_filter($tam, fn($t) => $t >= $bas, ARRAY_FILTER_USE_KEY);
    $son3 = array_slice($hafta, -3);
    $r['gun'] = count($hafta);
    $r['hafta'] = array_sum($hafta) / count($hafta);
    $r['son3'] = array_sum($son3) / count($son3);
    // 3 veya daha az günde iki ortalama aynı çıkar, karşılaştırma yapılmaz.
    if ($r['gun'] < 4 || $r['hafta'] <= 0) return $r;
    $r['degisim'] = ($r['son3'] / $r['hafta'] - 1) * 100;
    $r['durum'] = $r['son3'] < $r['hafta'] * 0.8 ? 'uyari' : 'normal';
    return $r;
}
