# Mini Sepet Rezervasyon API

Temiz mimari, eşzamanlılık güvenli (concurrency-safe) stok rezervasyonu ve idempotent API tasarımı gösteren Laravel tabanlı bir e-ticaret backend projesi.

---

## Gereksinimler

- PHP 8.2+
- Composer
- MySQL 8.0+

---

## Kurulum

1. Depoyu klonlayın:
```bash
git clone https://github.com/samidonmezdev/forsid-api.git
cd forsid-api
```

2. Bağımlılıkları yükleyin ve ayarları yapın:
```bash
composer install
cp .env.example .env
php artisan key:generate
```

3. `.env` dosyasını düzenleyin:
`DB_DATABASE`, `DB_USERNAME` ve `DB_PASSWORD` alanlarını MySQL bilgilerinizle güncelleyin.

4. Veritabanını oluşturun ve verileri yükleyin:
```bash
php artisan migrate
php artisan db:seed
```

---

## Çalıştırma

```bash
php artisan serve
# API'ye şuradan erişilebilir: http://localhost:8000/api
```

---

## Kimlik Doğrulama (Auth)

API **Laravel Sanctum** ile korunmaktadır. **Tüm rotalar** (Ürün listeleme dahil) kimlik doğrulaması gerektirir.

**Test Kullanıcısı:**
- **Email:** `test@example.com`
- **Şifre:** `password`

### POST /api/login
Token almak için kullanılır. Başarılı girişte bir `token` döner.

Tüm isteklerde `Authorization: Bearer <token>` başlığını (header) göndermelisiniz.

---

## API Referansı

Tüm uç noktalar `Authorization` başlığı gerektirir.

### GET /api/products
Mevcut stoğu olan aktif ürünleri listeler.

### POST /api/cart/quote
Stok rezerve etmeden sepet toplamlarını hesaplar.

### POST /api/reservations
Stoğu 15 dakika boyunca **mevcut kullanıcı** adına rezerve eder. Idempotent'tir.

### POST /api/reservations/{id}/release
Aktif bir rezervasyonu serbest bırakır. Sadece rezervasyonu yapan kullanıcı iptal edebilir.

---

## Rezervasyon Temizliği (Cleanup)

Süresi dolmuş rezervasyonlar her dakika otomatik olarak `expired` durumuna çekilir.

```bash
php artisan reservations:cleanup
```

---

## Idempotency
bu case kapsamında karşılaştıgım bir konudur.Case için  internette araştırmalar yaptım.Her işlem için unique key (idempotency key) üreterek sorunun önüne geçmeyi hedefledim fakat sistem büyüdügünde Optimistic Locking kullanmak gerektigini ögrendim.event driven sistemlerde kafka/rabbitmq gibi kuyruk message sistemleri aynı id sahip işlemleri tekrar çalıstırmadıkları için burdanda idempotency  saglanabilir.
;
## Mimari Kararlar ve Tasarım Prensipleri

### 1. Servis Katmanı (Service Layer)
Servis katmanı kullanılarak controller dosyalarında iş mantıklarının olmasının önüne geçilmiştir. Ayrıca controller'lar sadece verilerin dogrulanması ve cevabın dönmesinden sorumludur.
### 2. Api Resources Kullanımı
Api Resources kullanılarak controller'dan donen verilerin formatlanması saglanmıştır ve response yapısı standartlastırılmıştır.
### 3. Request Validasyonu Kullanımı
Request sınıfları kullanılarak verilerin validasyonu saglanmıştır.Laravel best practiclerine uygun olarak request validation işlemleri request sınıfları icerisinde yapılmıştır.

### 4. Veri Tutarlılığı ve Eşzamanlılık
- **Pessimistic Locking**: Rezervasyon anında `SELECT ... FOR UPDATE` kullanılarak aynı ürün üzerinde çakışan işlemler engellenir.
- **Dinamik Stok**: Stok miktarı statik bir kolon yerine, anlık aktif rezervasyonları düşen bir alt sorgu ile hesaplanır.

### 5. Güvenlik ve Mülkiyet
- Tüm işlemler **Sanctum** token'ı ile kimlik doğrulamasına tabidir.
- Rezervasyon iptali sırasında mülkiyet (`user_id`) kontrolü yapılarak yetkisiz müdahaleler önlenir.

### 6. Idempotency
`sha256(user_id + items)` formülüyle üretilen anahtar sayesinde mükerrer istekler engellenir ve ağ hatalarında veri bütünlüğü korunur.

### 7. Query Filter Deseni
Sorgu parametreleri (`search`, `sort` vb.) için özel filtre sınıfları (`ProductFilter`) kullanılmıştır. Bu sayede model sorguları dinamik, temiz ve genişletilebilir hale getirilmiştir.

---

## Varsayımlar
- Rezervasyon süresi 15 dakika olarak varsayılmıştır (Production aşamasında A/B testleri ile optimize edilebilir).
- Stoklar tamsayı (integer) cinsinden yönetilmektedir. Gereksinim halinde `decimal` yapıya geçiş planlanmaktadır.

---

## Production Aşaması İçin Planlananlar (Roadmap)

- [ ] **Dockerization**: Uygulamanın Docker ve Docker-Compose ile konteynerize edilmesi.
- [ ] **API Documentation**: Swagger/OpenAPI entegrasyonu ile interaktif dokümantasyon sağlanması.
- [ ] **Caching**: Ürün listeleme ve sık çağrılan veriler için Redis tabanlı cache katmanı.
- [ ] **Audit Log**: Kritik işlemler (rezervasyon, iptal) için detaylı aktivite loglarının tutulması.
- [ ] **Global Exception Handler**: Tüm hata durumları için standartlaştırılmış JSON cevap yapısı.
- [ ] **Rate Limiting**: Güvenlik amacıyla kullanıcı ve IP bazlı istek sınırlamaları.
- [ ] **CI/CD Pipeline**: Testlerin ve dağıtımın otomatikleştirilmesi için GitHub Actions entegrasyonu.

---

## Notlar
- Unit testler, Mimari Tasarım ve Genel kodlamalarda AI araçlarından faydalanılmıştır. Refactor, testler ve review tarafımdan yapılmıştır.
