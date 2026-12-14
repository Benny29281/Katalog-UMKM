# Checklist Kebutuhan Teknis & Keamanan Sistem (SaaS & Otomatisasi)

Dokumen ini merupakan lanjutan dari *Blueprint Sistem & Bisnis IT*, berisi rincian infrastruktur, layanan pendukung (*third-party*), dan standar keamanan yang wajib disiapkan agar sistem siap produksi (*production-ready*), stabil, dan aman digunakan klien.

---

## 1. Kebutuhan Infrastruktur & Hosting

Agar aplikasi berjalan 24/7 dengan biaya awal yang efisien namun mudah di-*scale*, berikut komponen infrastruktur yang diperlukan:

* **Server / Komputasi:**
  * **VPS (Virtual Private Server):** DigitalOcean, Vultr, Linode, atau penyedia lokal (Biznet Gio / IDCloudHost). Cocok untuk menjalankan *backend* API, *background worker* (*scraping* & bot), dan database dalam satu server pada tahap awal.
  * **Platform-as-a-Service (PaaS) Alternatif:** Railway, Render, atau Fly.io untuk *deployment* otomatis langsung dari GitHub tanpa perlu mengelola server Linux secara manual.
* **Domain & DNS Management:**
  * Nama domain utama (`.com`, `.id`, atau `.io`) yang dikelola melalui **Cloudflare** untuk mendapatkan DNS super cepat, perlindungan DDoS dasar, dan SSL gratis.
* **Object Storage (Penyimpanan File):**
  * **Cloudflare R2** atau **AWS S3 / MinIO** untuk menyimpan gambar produk katalog B2B, dokumen PDF *invoice*, atau bukti transaksi (hindari menyimpan file media langsung di dalam folder server aplikasi).
* **Containerization & Reverse Proxy:**
  * **Docker & Docker Compose** untuk membungkus aplikasi, database, dan Redis agar lingkungan *development* dan *production* identik.
  * **Nginx** atau **Caddy** sebagai *reverse proxy* dan pengelola sertifikat SSL/HTTPS otomatis.

---

## 2. Integrasi Layanan Pihak Ketiga (*Third-Party APIs*)

Bergantung pada jenis sistem yang dipilih, beberapa layanan eksternal berikut akan mempercepat pengembangan fitur:

1. **Payment Gateway (Untuk Langganan SaaS & Pembayaran Order):**
   * **Midtrans**, **Xendit**, atau **Duitku** untuk otomatisasi pembayaran QRIS, Virtual Account (VA), dan E-Wallet lengkap dengan *webhook* verifikasi lunas otomatis.
2. **WhatsApp Gateway / API:**
   * **WhatsApp Cloud API (Resmi Meta):** Paling aman dari risiko pemblokiran nomor, cocok untuk skala bisnis serius.
   * **Gateway Lokal (Fonnte, Wablas, Whapi) atau Self-Hosted (Baileys / WAHA):** Cocok untuk tahap awal/MVP karena biaya lebih terjangkau.
3. **LLM / AI API (Jika Menggunakan Fitur AI Agent / OCR):**
   * **Google Gemini API** atau **OpenAI API** untuk pemrosesan bahasa alami, ekstraksi data *invoice* dari gambar, dan klasifikasi chat pelanggan.
4. **Transactional Email Service:**
   * **Resend**, **Brevo**, atau **Amazon SES** untuk mengirim email verifikasi akun, reset kata sandi, dan salinan *invoice* bulanan agar tidak masuk folder *spam*.
5. **Proxy & Anti-Bot (Khusus Sistem *Scraping* Marketplace):**
   * *Rotating Residential Proxy* atau layanan *scraping API* jika sistem melakukan pemantauan harga ribuan produk secara berkala agar IP server tidak diblokir.

---

## 3. Kebutuhan Manajemen & Legalitas Dasar Bisnis

* **Version Control & CI/CD:** GitHub atau GitLab untuk manajemen kode sumber dan *auto-deploy* saat ada pembaruan fitur.
* **Monitoring & Error Tracking:** **Sentry** (melacak *bug/error* secara *real-time* saat aplikasi dipakai klien) dan **UptimeRobot** (notifikasi jika server *down*).
* **Dokumen Legal Wajib (Di Website):** Halaman *Terms of Service* (Syarat & Ketentuan) serta *Privacy Policy* (Kebijakan Privasi), terutama karena sistem menyimpan data pelanggan dan transaksi bisnis klien.

---

## 4. Standar Keamanan Sistem (*Security Checklist*)

Keamanan adalah faktor penentu kepercayaan klien B2B maupun pengguna SaaS. Pastikan poin-poin berikut diterapkan sejak awal:

### A. Keamanan Autentikasi & Akses Pengguna
* **Hashing Kata Sandi:** Wajib menggunakan algoritma kuat seperti **Argon2** atau **bcrypt** (jangan pernah menyimpan *password* dalam bentuk *plain text* atau MD5).
* **Manajemen Sesi & Token:** Gunakan **JWT (JSON Web Token)** dengan masa berlaku pendek (*short-lived access token*) + *Refresh Token* yang disimpan di `HttpOnly, Secure, SameSite Cookie` untuk mencegah pencurian sesi lewat XSS.
* **Multi-Tenant Isolation (Sangat Krusial untuk SaaS):** Pastikan setiap *query* database selalu memfilter berdasarkan `tenant_id` atau `organization_id` milik pengguna yang sedang login agar satu klien tidak bisa mengintip data klien lain (*IDOR Prevention*).
* **Role-Based Access Control (RBAC):** Pisahkan hak akses secara tegas antara *Super Admin*, *Owner Toko*, dan *Staff/Admin Operasional*.

### B. Keamanan API, Webhook, & Input Data
* **Validasi Input Ketat:** Gunakan skema validasi (seperti Pydantic di Python atau Zod di TypeScript) di setiap *endpoint* API untuk mencegah **SQL Injection** dan **XSS (Cross-Site Scripting)**.
* **Verifikasi Signature Webhook:** Saat menerima *callback* dari Payment Gateway (Midtrans/Xendit) atau WhatsApp API, wajib verifikasi *cryptographic signature/secret key* di header agar tidak ada pihak luar yang memalsukan status pembayaran lunas.
* **Rate Limiting:** Batasi jumlah *request* per menit (misalnya via Redis + Nginx/Cloudflare) pada *endpoint* login, OTP, dan AI chatbot untuk mencegah serangan *brute-force* serta pembengkakan tagihan API AI.

### C. Keamanan Server, Database, & Rahasia (*Secrets*)
* **Environment Variables (`.env`):** Simpan seluruh API Key, kredensial database, dan *secret key* di dalam file `.env` yang dikecualikan di `.gitignore` (tidak boleh terunggah ke repositori Git).
* **Enkripsi Data Sensitif:** Jika sistem menyimpan token API toko marketplace atau kredensial pihak ketiga milik klien, enkripsi data tersebut di dalam database menggunakan algoritma simetris seperti **AES-256**.
* **Firewall & Akses Server (SSH):**
  * Nonaktifkan login SSH menggunakan *password*; wajib menggunakan **SSH Key**.
  * Tutup semua *port* publik melalui firewall (UFW) kecuali port HTTP (`80`), HTTPS (`443`), dan port SSH kustom. Jangan ekspos *port* database (`5432`/`3306`) maupun Redis (`6379`) ke jaringan publik.
* **Automated Backup:** Jadwalkan *backup* database otomatis setiap hari (*daily snapshot*) ke lokasi penyimpanan terpisah (seperti Cloudflare R2 / S3) dengan aturan retensi minimal 7–30 hari.

---

## 5. Urutan Prioritas Eksekusi Keamanan (Untuk Tahap MVP)

Agar tidak menghambat kecepatan rilis versi pertama namun tetap aman:
1. **Tahap 1 (Hari 1–7):** Setup `.env`, HTTPS (Cloudflare SSL), *password hashing*, dan isolasi data `tenant_id`.
2. **Tahap 2 (Sebelum Rilis Publik):** Pasang *rate limiting* di halaman login/API publik, verifikasi *signature webhook*, dan tutup *port* database dari akses publik.
3. **Tahap 3 (Setelah Ada Pengguna Aktif):** Aktifkan *daily automated backup* database, enkripsi kredensial klien (AES-256), dan pasang Sentry untuk pemantauan *error*.