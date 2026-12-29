<?php
session_start();
date_default_timezone_set('Europe/Istanbul');
require __DIR__ . '/fonksiyonlar.php';
require __DIR__ . '/vt.php';
function q(string $sql, array $p = []) { global $db; $s = $db->prepare($sql); $s->execute($p); return $s; }
if ($yeni) { // örnek kayıtlar
    q("INSERT INTO inek VALUES(1,'TR-16-001','Sarıkız'),(2,'TR-16-002','Benekli')");
    foreach ([[20,19],[20,19],[20,19],[20,19],[11,10],[10,10],[18,16]] as $i => $v) {
        $t = date('Y-m-d', strtotime("2026-10-28 +$i days"));
        q('INSERT INTO sut VALUES(2,?,?,?)', [$t, ...$v]);
        q('INSERT INTO sut VALUES(1,?,14,12)', [$t]);
    }
}
$e = fn($x) => htmlspecialchars((string)$x, ENT_QUOTES);
$n = fn($x) => $x === null ? '–' : number_format($x, 1, ',', '.');
$_SESSION['jeton'] ??= bin2hex(random_bytes(16));
$gizli = fn($is) => "<input type='hidden' name='jeton' value='{$_SESSION['jeton']}'><input type='hidden' name='is' value='$is'>";
$tarih = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['tarih'] ?? '') ? $_GET['tarih'] : date('Y-m-d');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['jeton'], $_POST['jeton'] ?? '')) exit('Oturum süresi doldu, sayfayı yenileyin.');
    $is = $_POST['is'] ?? ''; $git = '?';
    if ($is === 'sagim') {
        $say = 0; $hatali = 0;
        foreach ((array)($_POST['l'] ?? []) as $id => $v) {
            $d = [];
            foreach (['s', 'a'] as $k) {
                $h = str_replace(',', '.', trim($v[$k] ?? ''));
                if ($h !== '' && (!is_numeric($h) || $h < 0 || $h > 80)) { $hatali++; $h = ''; }
                $d[] = $h === '' ? null : (float)$h;
            }
            if ($d === [null, null]) continue;
            // Boş bırakılan sağım, daha önce girilen değeri silmez.
            q('INSERT INTO sut VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE sabah=COALESCE(VALUES(sabah),sabah), aksam=COALESCE(VALUES(aksam),aksam)', [(int)$id, $tarih, ...$d]);
            $say++;
        }
        $_SESSION['not'] = "$say ineğin sağımı kaydedildi." . ($hatali ? " $hatali geçersiz değer alınmadı (0–80 L)." : '');
        $git = "?s=sagim&tarih=$tarih";
    } elseif ($is === 'ekle') {
        $kupe = trim($_POST['kupe'] ?? ''); $ad = trim($_POST['ad'] ?? '');
        if ($kupe !== '' && $ad !== '') {
            $ok = q('INSERT IGNORE INTO inek(kupe,ad) VALUES(?,?)', [$kupe, $ad])->rowCount();
            $_SESSION['not'] = $ok ? "$ad sürüye eklendi." : "$kupe küpe numarası zaten kayıtlı.";
        }
    } elseif ($is === 'kayitsil') {
        q('DELETE FROM sut WHERE inek_id=? AND tarih=?', [(int)($_POST['id'] ?? 0), $_POST['gun'] ?? '']);
        $_SESSION['not'] = 'Kayıt silindi.'; $git = '?s=gecmis';
    } elseif ($is === 'sil') {
        q('DELETE FROM inek WHERE id=?', [(int)($_POST['id'] ?? 0)]);
        $_SESSION['not'] = 'İnek ve kayıtları silindi.';
    }
    header("Location: $git"); exit;
}
if (isset($_GET['csv'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="sut-kayitlari.csv"');
    $f = fopen('php://output', 'w'); fwrite($f, "\xEF\xBB\xBF");
    fputcsv($f, ['Küpe', 'Ad', 'Tarih', 'Sabah', 'Akşam'], ';', '"', '');
    foreach (q('SELECT kupe,ad,tarih,sabah,aksam FROM inek JOIN sut ON id=inek_id ORDER BY tarih,kupe') as $r) {
        foreach (['kupe', 'ad'] as $k) if (preg_match('/^[=+\-@]/', $r[$k])) $r[$k] = "'" . $r[$k];
        fputcsv($f, $r, ';', '"', '');
    }
    exit;
}
$inekler = q('SELECT * FROM inek ORDER BY kupe')->fetchAll();
$kayit = [];
foreach (q('SELECT * FROM sut ORDER BY tarih') as $r) $kayit[$r['inek_id']][$r['tarih']] = [$r['sabah'], $r['aksam']];
foreach ($inekler as &$i) $i += verimAnalizi($kayit[$i['id']] ?? []) + ['g' => $kayit[$i['id']] ?? []];
unset($i);
$uyari = array_filter($inekler, fn($i) => $i['durum'] === 'uyari');
$sira = ['uyari' => 0, 'normal' => 1, 'yetersiz' => 2];
$sayfa = $_GET['s'] ?? 'suru';
$not = $_SESSION['not'] ?? ''; unset($_SESSION['not']);
function grafik(array $g): string { // son 14 tam gün
    $t = [];
    foreach ($g as $gun => [$s, $a]) if ($s !== null && $a !== null) $t[$gun] = $s + $a;
    $t = array_slice($t, -14); if (!$t) return '';
    $max = max($t) ?: 1; $x = 0; $o = '<svg viewBox="0 0 280 60" role="img" aria-label="Günlük süt verimi">';
    foreach ($t as $gun => $v) {
        $h = $v / $max * 58;
        $o .= "<rect x='$x' y='" . (60 - $h) . "' width='16' height='$h' rx='3'><title>$gun: $v L</title></rect>"; $x += 20;
    }
    return $o . '</svg>';
}
?><!doctype html>
<html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Süt Defteri · Mustafakemalpaşa Çiftliği</title>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,700&family=Nunito:wght@400;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="stil.css">
</head><body>
<header><h1>Süt Defteri</h1><p>Mustafakemalpaşa Çiftliği</p>
<nav><a href="?" class="<?= $sayfa === 'suru' ? 'acik' : '' ?>">Sürü durumu</a><a href="?s=sagim" class="<?= $sayfa === 'sagim' ? 'acik' : '' ?>">Sağım gir</a><a href="?s=gecmis" class="<?= $sayfa === 'gecmis' ? 'acik' : '' ?>">Kayıt geçmişi</a></nav></header>
<main>
<?php if ($not): ?><p class="bant" role="status"><?= $e($not) ?></p><?php endif ?>
<?php if ($sayfa === 'sagim'): ?>
<h2>Sağım gir</h2>
<form class="form"><input type="hidden" name="s" value="sagim"><input type="date" name="tarih" value="<?= $tarih ?>" aria-label="Tarih"><button>Günü aç</button></form>
<p class="form">Sabah yalnızca sabah sütünü girip kaydedin, akşam aynı günü tamamlayın.</p>
<form method="post" action="?tarih=<?= $tarih ?>"><?= $gizli('sagim') ?>
<?php foreach ($inekler as $i): [$s, $a] = $i['g'][$tarih] ?? [null, null]; ?>
<div class="satir"><div><span class="tag"><?= $e($i['kupe']) ?></span> <b><?= $e($i['ad']) ?></b></div>
<?php foreach (['s' => ['Sabah', $s], 'a' => ['Akşam', $a]] as $k => [$ad, $v]): ?>
<input name="l[<?= $i['id'] ?>][<?= $k ?>]" value="<?= $e($v) ?>" inputmode="decimal" placeholder="<?= $ad ?>" aria-label="<?= $e($i['ad']) ?> <?= $ad ?> litre">
<?php endforeach ?></div>
<?php endforeach ?>
<button class="kaydet">Sağımı kaydet</button></form>
<?php elseif ($sayfa === 'gecmis'): ?>
<h2>Kayıt geçmişi</h2><p class="form">Son 300 kayıt. Tamamı için sürü sayfasından CSV indirin.</p>
<div class="tablo"><table><tr><th>Tarih</th><th>Küpe</th><th>İnek</th><th>Sabah</th><th>Akşam</th><th></th></tr>
<?php foreach (q('SELECT id,kupe,ad,tarih,sabah,aksam FROM inek JOIN sut ON id=inek_id ORDER BY tarih DESC,kupe LIMIT 300') as $r): ?>
<tr><td><?= date('d.m.Y', strtotime($r['tarih'])) ?></td><td><?= $e($r['kupe']) ?></td><td><?= $e($r['ad']) ?></td><td><?= $n($r['sabah']) ?></td><td><?= $n($r['aksam']) ?></td>
<td><form method="post" onsubmit="return confirm('Bu kayıt silinsin mi?')"><?= $gizli('kayitsil') ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><input type="hidden" name="gun" value="<?= $r['tarih'] ?>"><button class="sil">Sil</button></form></td></tr>
<?php endforeach ?></table></div>
<?php else: ?>
<div class="ozet"><div><b><?= count($inekler) ?></b>inek</div><div><b><?= count($uyari) ?></b>verim uyarısı</div>
<div><?php $son = q('SELECT tarih, SUM(COALESCE(sabah,0)+COALESCE(aksam,0)) t FROM sut GROUP BY tarih ORDER BY tarih DESC LIMIT 1')->fetch(); ?><b><?= $n($son ? (float)$son['t'] : null) ?></b>litre, <?= $son ? date('d.m.Y', strtotime($son['tarih'])) : 'kayıt yok' ?></div></div>
<p class="bant <?= $uyari ? 'kotu' : '' ?>"><?= $uyari ? '<b>Kontrol edilmesi gereken: ' . $e(implode(', ', array_column($uyari, 'ad'))) . '</b>' : 'Verim düşüşü uyarısı yok.' ?></p>
<?php usort($inekler, fn($x, $y) => $sira[$x['durum']] <=> $sira[$y['durum']]) ?>
<div class="izgara">
<?php foreach ($inekler as $i): ?>
<article class="inek <?= $i['durum'] ?>">
<span class="tag"><?= $e($i['kupe']) ?></span>
<h3><?= $e($i['ad']) ?></h3>
<div class="sayilar"><div><b><?= $n($i['hafta']) ?></b>haftalık ort. (L)</div><div><b><?= $n($i['son3']) ?></b>son 3 gün (L)</div></div>
<p><?= ['uyari' => '⚠ Uyarı: %' . $n(abs($i['degisim'] ?? 0)) . ' düşüş', 'normal' => '✓ Normal', 'yetersiz' => 'Karşılaştırma için en az 4 tam gün gerekli'][$i['durum']] ?></p>
<?= grafik($i['g']) ?>
<p>Son kayıt: <?= $i['g'] ? date('d.m.Y', strtotime(array_key_last($i['g']))) : 'yok' ?></p>
<form method="post" onsubmit="return confirm('Bu inek ve tüm süt kayıtları silinsin mi?')"><?= $gizli('sil') ?><input type="hidden" name="id" value="<?= $i['id'] ?>"><button class="sil">İneği sil</button></form>
</article>
<?php endforeach ?>
</div>
<h2>İnek ekle</h2>
<form method="post" class="form"><?= $gizli('ekle') ?><input name="kupe" placeholder="Küpe no" required><input name="ad" placeholder="İnek adı" required><button>İneği ekle</button></form>
<p><a href="?csv=1">Tüm kayıtları Excel için indir (CSV)</a></p>
<?php endif ?>
</main></body></html>
