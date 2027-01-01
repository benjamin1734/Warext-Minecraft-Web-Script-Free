# Kurulum rehberi

Bu rehber Warext Minecraft Web Script Free'i kendi PHP hosting hesabına kurmak içindir.

## 1. Hosting gereksinimlerini kontrol et

- PHP >=8.4.26 <8.5.0 veya >=8.5.11
- MySQL ya da MariaDB ve PDO MySQL
- pdo_mysql, mbstring, openssl, curl, fileinfo, filter, session, tokenizer, xml, dom, intl, sodium ve zip PHP eklentileri
- HTTPS destekli bir alan adı
- Uygulama depolama dizinlerine kurulum sihirbazının belirttiği yazma izinlerini verebilme

Hosting sağlayıcının PHP sürümünü ve eklentilerini cPanel MultiPHP Manager, Plesk PHP Settings veya sunucu yöneticisi aracılığıyla kontrol et. Kurulum ekranı eksik gereksinimleri bildirirse önce bunları etkinleştir.

## 2. Veritabanını oluştur

Hosting panelinden yeni bir MySQL veritabanı ve yalnızca bu veritabanı için yetkili kullanıcı oluştur. Veritabanı adı, kullanıcı adı, parola ve sunucu adresini kurulum sırasında kullanmak üzere sakla. Bu bilgileri GitHub'a, ekran görüntülerine veya herkese açık destek taleplerine ekleme.

## 3. FULL ZIP'i yükle

[En yeni Free release](https://github.com/benjamin1734/Warext-Minecraft-Web-Script-Free/releases/latest) içinden FULL ZIP dosyasını indir. ZIP'i alan adının belge köküne aç. Web sunucusunun belge kökü paketin public/ dizinini göstermelidir.

cPanel ve Plesk ortamlarında mümkünse ana alan adının document root ayarını doğrudan public/ klasörüne yönlendir. URL altında bir alt dizine kuruyorsan, yönlendirme ve rewrite kurallarının alt dizin kullanımını desteklediğini doğrula.

## 4. Kurulum sihirbazını çalıştır

Tarayıcıda https://alan-adin.example/install adresini aç. Sihirbazda istenenleri doldur:

1. Site adı ve tam HTTPS adresi
2. MySQL/MariaDB host, port, veritabanı adı, kullanıcı ve parola
3. İlk yönetici hesabı için kullanıcı adı, e-posta ve güçlü parola
4. Varsa e-posta gönderimi ve başlangıç yapılandırması

Sihirbaz tamamlanınca oluşturduğu kurulum kilit dosyasını koru. Bu dosya kurulum ekranının tekrar kullanılmasını engeller.

## 5. İlk yapılandırmayı tamamla

Yönetici hesabıyla giriş yap ve şu ayarları sırayla gözden geçir:

- Genel site adı, URL, dil ve saat dilimi
- Minecraft sunucu adı ve bağlantı bilgileri
- E-posta gönderimi ve doğrulama ayarları
- Ödeme sağlayıcıları. iyzico anahtarları ve banka bilgilerini yalnızca kendi yönetim panelinde tanımla
- Yönetici hesapları, roller ve güvenlik seçenekleri
- Haber, duyuru, statik sayfa ve mağaza içerikleri

Ödeme hesabı veya sağlayıcı anahtarları kaynak kodla birlikte verilmez. Bunları güvenli ortam değişkenlerinde veya yönetim panelinin korumalı ayarlarında tut.

## 6. Canlıya çıkmadan önce

- HTTPS sertifikasını etkinleştir ve HTTP isteklerini HTTPS'e yönlendir.
- Üretimde APP_DEBUG=false kullan.
- storage ve uploads dizinlerinin yazılabilir olduğunu, uygulama kodunun ise gereksiz yere yazılabilir olmadığını doğrula.
- Veritabanı ve yüklenmiş medya için düzenli yedek al.
- Yönetici parolalarını benzersiz ve güçlü seç, kullanılmayan test hesaplarını kaldır.
- Bir test hesabıyla kayıt, e-posta, mağaza ve sipariş akışlarını dene.

## Güncelleme

1. Veritabanını ve yüklemeleri yedekle.
2. Kurulu sürümü belirle.
3. Releases sayfasından mevcut sürümün için hazırlanmış UPDATE-from-... ZIP'ini indir.
4. Arşiv içeriğini uygulama dizinine yükleyip üzerine yaz.
5. Release notlarında belirtilen veritabanı ve yapılandırma adımlarını uygula.
6. Siteyi ve yönetim panelini kontrol et.

Kurulu sürümünle eşleşmeyen UPDATE paketini kullanma. Eşleşen güncelleme paketi yoksa FULL ZIP'i var olan kurulumun üzerine açmak yerine ürünün güncelleme yönergelerini izle ve yedekleri koru.

## Sorun giderme

- **500 hatası:** PHP error loglarını incele, PHP sürümü ve eklentilerini doğrula, APP_DEBUG değerinin canlı ortamda kapalı olduğundan emin ol.
- **Kurulum veritabanına bağlanamıyor:** Host, port, veritabanı adı, kullanıcı yetkileri ve parola bilgisini kontrol et.
- **CSS veya görseller görünmüyor:** Belge kökünün public/ olduğuna ve site URL'sinin HTTPS ile doğru yazıldığına bak.
- **Yükleme başarısız:** PHP upload_max_filesize ve post_max_size değerlerini kontrol et. Uygulama depolama izinlerini kurulumun bildirdiği şekilde ayarla.
- **E-posta gitmiyor:** SMTP bilgilerini, DNS kayıtlarını ve sağlayıcı loglarını kontrol et.

Destek isterken parola, API anahtarı, ödeme bilgisi, veritabanı dökümü veya kullanıcıların kişisel verilerini paylaşma. Genel hata mesajı, PHP sürümü ve ilgili log satırlarının gizli bilgiler çıkarılmış hali yeterlidir.

