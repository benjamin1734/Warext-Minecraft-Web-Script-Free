# Warext Minecraft Web Script — Free

Ücretsiz, kendi sunucuna kurulan Minecraft topluluk sitesi ve mağaza altyapısı.

Arayüz Türkçe ve İngilizce dahili kataloglarla gelir. Yönetim panelindeki **Diller ve Çeviriler** bölümünden JSON şablonunu indirip harici dil paketleri yükleyebilirsin; bu işlem uygulama PHP dosyalarını çalıştırmaz.

## Özellikler

- Hesap kaydı, giriş, e-posta doğrulama, parola sıfırlama ve iki adımlı doğrulama
- Minecraft kullanıcı adı/profil bağlantısı ve skin başlığı
- Sunucu listesi, sunucu durumu ve topluluk ana sayfası
- Haber, duyuru ve temel sayfa yönetimi
- Ürün kataloğu, sepet, sipariş ve oyun içi teslimat bağlantıları
- Oyuncu cüzdanı ve kendi mağaza siparişlerinde kullanma
- iyzico kart ödemesi ve yönetici tarafından onaylanan havale/EFT
- Discord daveti/kimliği, sosyal giriş ve genel entegrasyon ayarları
- API, bildirim, yönetici rolleri ve modül aç/kapat ayarları

## Warext Pro

Forum ve öneriler, destek talepleri, ödül oyunları (sandık, piyango, günlük seri ve çekiliş), oy ödülleri, kuponlar, hediye kartları, oyuncular arası bakiye transferi, oyuncu etkinliği, komut şablonları, AuthMe ve LuckPerms eşitlemesi bu ücretsiz dağıtımda kapalıdır. Sayfalar ve yönetim bağlantıları `/pro` tanıtımına gider.

## Gereksinimler ve kurulum

- PHP `>=8.4.26 <8.5.0` veya `>=8.5.11`
- MySQL/MariaDB; PHP `pdo_mysql`, `mbstring`, `openssl`, `curl`, `fileinfo`, `filter`, `session`, `tokenizer`, `xml`, `dom`, `intl`, `sodium` ve `zip` eklentileri
- Alan adının web kökü `public/` dizinini göstermeli; uygulama kökü yazma izinleri kurulum sihirbazının istediği şekilde ayarlanmalı
- Dosyaları yükle, `/install` adresini aç ve sihirbazda site, veritabanı ve ilk yönetici hesabını tanımla. Kurulum tamamlandıktan sonra sihirbazın oluşturduğu kilit dosyasını koru.
- Üretimde `APP_DEBUG=false`, HTTPS ve düzenli veritabanı/yükleme yedekleri kullan.

Ödeme sağlayıcı kimlik bilgileri ve banka hesabı bu depoda bulunmaz. Kurulumdan sonra yönetim panelindeki **Ödemeler** alanından iyzico'yu yapılandır; havale/EFT için banka adı, hesap sahibi ve IBAN'ı yönetici olarak gir. Havale siparişi banka hareketi kontrol edilip yönetici tarafından onaylanana kadar beklemede kalır.

## Lisans ve atıf

Bu depodaki Warext kodu MIT lisansıyla dağıtılır. Site altbilgisindeki zorunlu “This site was designed and developed by benjamin17.” atfını ve benjamin17 yazısında linklenmiş "https://www.portfolio.warext.com" olan siteyi kaldırılamaz.

## Sürüm

Ücretsiz sürüm: `1.0.6` — başvuru sistemi çıkarıldı; profil skin avatarı ve footer marka görünümü düzeltildi.
