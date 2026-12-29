<?php
header('Content-Type: text/plain; charset=utf-8');
require __DIR__ . '/fonksiyonlar.php';
function gunler(array $toplamlar): array {
    $g = [];
    foreach ($toplamlar as $i => $t) $g[sprintf('2026-11-%02d', $i + 1)] = $t === null ? [null, null] : [$t / 2, $t / 2];
    return $g;
}
$testler = [
    'Benekli uyarı verir'       => [gunler([39,39,39,39,21,20,34]), 'uyari'],
    'Sabit verim normal'        => [gunler([26,26,26,26,26]), 'normal'],
    'Boş gün atlanır'           => [gunler([26,null,26,26,26]), 'normal'],
    'Üç gün yetersiz'           => [gunler([30,10,10]), 'yetersiz'],
    'Yarım gün uyarı üretmez'   => [gunler([26,26,26,26]) + ['2026-11-05' => [13, null]], 'normal'],
    'Kayıt yok'                 => [[], 'yetersiz'],
];
$hata = 0;
foreach ($testler as $ad => [$veri, $beklenen]) {
    $sonuc = verimAnalizi($veri)['durum'];
    $ok = $sonuc === $beklenen; $hata += !$ok;
    echo ($ok ? 'GEÇTİ  ' : 'KALDI  ') . "$ad ($sonuc)\n";
}
exit($hata ? 1 : 0);
