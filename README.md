# sutciftligi
# 🐄 Süt Defteri
35 ineklik çiftlik için süt kayıt ve erken uyarı uygulaması. PHP, MySQL, HTML, CSS.

## Özellikler
- Tüm sürü için tek ekranda sabah / akşam litre girişi
- İnek bazında haftalık ortalama, son 3 gün ortalaması ve grafik
- Verim %20'den fazla düşerse uyarı
- Kayıt geçmişi, silme, CSV indirme

## WampServer ile kurulum (PHP 8.0+)
1. Proje klasörünü `C:\wamp64\www\ciftlik` konumuna koyun.
2. WampServer'ı başlatın, simge yeşil olsun.
3. Tarayıcıda `http://localhost/ciftlik/` adresini açın.

Veritabanı, tablolar ve örnek kayıtlar ilk açılışta otomatik oluşur. Bağlantı bilgileri `ayar.php` dosyasındadır (varsayılan: `root`, şifresiz, port 3306; MariaDB için genelde 3307).

## Veritabanı
- `inek(id, kupe, ad)`
- `sut(inek_id, tarih, sabah, aksam)`: inek ve gün başına tek kayıt

## Uyarı kuralı
`fonksiyonlar.php` → `verimAnalizi()`. Son kayıtla biten 7 günün tam günleri alınır, boş ve yarım günler atlanır. En az 4 gün varsa ve son 3 kayıtlı günün ortalaması haftalık ortalamanın %80'inin altındaysa uyarı verir.
Test: `http://localhost/ciftlik/test.php`
