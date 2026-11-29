# CRM & İş Takip

PHP + MySQL ile basit CRM ve proje/görev takip sistemi.

## Özellikler
- **Görevler:** her görev açıldığında otomatik ID alır (`TSK-0001`), ID ile aranabilir
- **Detaylı metin:** görev açıklaması uzun, çok satırlı yazılabilir
- **Yorum ve commit:** her göreve yorum ve commit (hash, mesaj, GitHub bağlantısı) eklenir, tek zaman çizelgesinde görünür
- **Atama ve puanlama:** görev birine atanır; yönetici ya da görevi açan kişi atanan kişiye 1–5 puan verir. *Puanlar* sayfasında kişi bazlı ortalama
- **CRM:** müşteriler → projeler → görevler
- Kullanıcı yönetimi (admin / kullanıcı), görev geçmişi

## Yerel kurulum (XAMPP)
1. XAMPP Control Panel'den **Apache** ve **MySQL**'i başlatın.
2. `http://localhost/phpmyadmin` → yeni veritabanı: `crm_is_takip` (utf8mb4_unicode_ci) → **İçe Aktar** → `database.sql`.
3. `config.sample.php` dosyasını `config.local.php` olarak kopyalayıp bilgileri girin.
4. Siteyi açın; ilk açılışta yönetici hesabı oluşturma ekranı gelir.

## Canlıya alma (GitHub Actions + FTP)
Repo'da **Settings → Secrets and variables → Actions** altına şunları ekleyin:

| Secret | Örnek |
|---|---|
| `FTP_SERVER` | `ftpupload.net` |
| `FTP_USERNAME` | hosting FTP kullanıcı adı |
| `FTP_PASSWORD` | hosting FTP şifresi |
| `FTP_DIR` | `/htdocs/` |
| `DB_HOST` | hostingin MySQL sunucusu |
| `DB_NAME` | veritabanı adı |
| `DB_USER` | veritabanı kullanıcısı |
| `DB_PASS` | veritabanı şifresi |

`main` dalına her push'ta site otomatik yüklenir. Veritabanı tablolarını hostingin phpMyAdmin'inden `database.sql` ile bir kez içe aktarın.
