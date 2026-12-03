# Panduan Hardening Keamanan Server Nginx SIPADI (Produksi)

Dokumen ini merupakan panduan operasional bagi Tim Infrastruktur / Sysadmin untuk menerapkan pengerasan keamanan (*security hardening*) tingkat server web Nginx pada aplikasi SIPADI di lingkungan produksi.

---

## 1. Latar Belakang & Risiko Keamanan
Aplikasi Laravel SIPADI mengelola berbagai dokumen resmi (Surat Masuk, Surat Keluar, Memorandum, Surat Tugas, Disposisi, dan Lampirannya). File lampiran publik tersimpan di bawah folder `storage/app/public` yang terhubung via symlink ke `public/storage`.

Tiga risiko utama di level web server:
1. **Remote Code Execution (RCE)**: Potensi eksekusi skrip backdoor (`.php`, `.phtml`, `.phar`, `.sh`, `.cgi`) apabila file tersebut berhasil tersimpan di folder upload/storage dan dieksekusi oleh FastCGI.
2. **Dotfile Exposure**: Potensi kebocoran file konfigurasi tersembunyi seperti `.env`, `.git`, atau `.htaccess` jika ada file cadangan yang tertinggal.
3. **MIME Sniffing & Clickjacking**: Serangan manipulasi frame atau konten MIME type yang tidak divalidasi oleh browser pengguna.

---

## 2. Template Konfigurasi Nginx Produksi Lengkap

Gunakan atau sesuaikan template server block berikut pada file konfigurasi Nginx server produksi (misalnya di `/etc/nginx/sites-available/sipadi.conf` atau `/etc/nginx/conf.d/sipadi.conf`):

```nginx
server {
    listen 80;
    server_name sipadi.sanghyangseri.co.id;
    return 301 https://$host$request_uri;
}

server {
    listen 443 ssl http2;
    server_name sipadi.sanghyangseri.co.id;
    root /var/www/sipadi/public;

    index index.php index.html;
    autoindex off;

    # =========================================================================
    # 1. SSL & TLS Hardening
    # =========================================================================
    ssl_certificate /etc/letsencrypt/live/sipadi.sanghyangseri.co.id/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/sipadi.sanghyangseri.co.id/privkey.pem;
    ssl_protocols TLSv1.2 TLSv1.3;
    ssl_ciphers ECDHE-ECDSA-AES128-GCM-SHA256:ECDHE-RSA-AES128-GCM-SHA256:ECDHE-ECDSA-AES256-GCM-SHA384:ECDHE-RSA-AES256-GCM-SHA384;
    ssl_prefer_server_ciphers off;
    ssl_session_cache shared:SSL:10m;
    ssl_session_timeout 1d;

    # =========================================================================
    # 2. HTTP Security Headers
    # =========================================================================
    add_header Strict-Transport-Security "max-age=31536000; includeSubDomains" always;
    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header X-XSS-Protection "1; mode=block" always;
    add_header Referrer-Policy "strict-origin-when-cross-origin" always;

    # Batas ukuran upload file lampiran (maksimal 110MB sesuai standar SIPADI)
    client_max_body_size 110M;

    # =========================================================================
    # 3. Routing Aplikasi Laravel
    # =========================================================================
    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    # =========================================================================
    # 4. [HARDENING] Blokir Eksekusi Skrip di Folder Storage Publik
    # PENTING: Wajib diletakkan SEBELUM blok PHP FastCGI
    # =========================================================================
    location ~* ^/storage/.*\.(?:php\d?|phtml|phar|sh|py|pl|cgi|asp|aspx)$ {
        deny all;
        return 404;
    }

    # =========================================================================
    # 5. PHP-FPM FastCGI
    # =========================================================================
    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.2-fpm.sock; # Sesuaikan dengan socket PHP-FPM server
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        fastcgi_read_timeout 300;
        fastcgi_send_timeout 300;
        include fastcgi_params;
    }

    # =========================================================================
    # 6. [HARDENING] Blokir Akses Seluruh File Tersembunyi (Dotfiles)
    # Melindungi .env, .git, .htaccess, dll (kecuali .well-known untuk sertifikat SSL)
    # =========================================================================
    location ~ /\.(?!well-known).* {
        deny all;
        return 404;
    }
}
```

---

## 3. Langkah-Langkah Penerapan di Server Produksi

1. **Backup file konfigurasi saat ini:**
   ```bash
   sudo cp /etc/nginx/sites-available/sipadi.conf /etc/nginx/sites-available/sipadi.conf.backup
   ```

2. **Edit konfigurasi Nginx:**
   ```bash
   sudo nano /etc/nginx/sites-available/sipadi.conf
   ```
   Tambahkan blok keamanan `Security Headers`, `location ~* ^/storage/`, dan `location ~ /\.(?!well-known).*`.

3. **Uji Validitas Sintaks Nginx:**
   ```bash
   sudo nginx -t
   ```
   *Pastikan muncul pesan: `syntax is ok` dan `test is successful`.*

4. **Reload Service Nginx:**
   ```bash
   sudo systemctl reload nginx
   ```

---

## 4. Pengujian & Verifikasi Keamanan Pasca-Penerapan

Jalankan perintah pengujian berikut dari terminal server atau komputer klien untuk memverifikasi proteksi:

1. **Uji Penolakan Eksekusi Skrip di Storage:**
   ```bash
   curl -I https://sipadi.sanghyangseri.co.id/storage/test.php
   ```
   *Hasil yang diharapkan*: `HTTP/1.1 404 Not Found` atau `403 Forbidden` (tidak dieksekusi).

2. **Uji Penolakan File Tersembunyi (.env):**
   ```bash
   curl -I https://sipadi.sanghyangseri.co.id/.env
   ```
   *Hasil yang diharapkan*: `HTTP/1.1 404 Not Found` atau `403 Forbidden`.

3. **Uji Kehadiran Security Headers:**
   ```bash
   curl -I https://sipadi.sanghyangseri.co.id/login
   ```
   *Periksa header respons harus memuat*:
   - `X-Frame-Options: SAMEORIGIN`
   - `X-Content-Type-Options: nosniff`
   - `X-XSS-Protection: 1; mode=block`
   - `Referrer-Policy: strict-origin-when-cross-origin`
