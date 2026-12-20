# API Mobile HRIS v1

Base URL: `https://<domain>/api/v1` · Format: JSON · Autentikasi: Laravel Sanctum (Bearer token)

## Header

| Header | Kapan | Keterangan |
|---|---|---|
| `Accept: application/json` | selalu | otomatis dipaksa server |
| `Authorization: Bearer <token>` | setelah login | token dari `/auth/login` |
| `X-Device-Id: <id>` | setelah login | harus sama dengan device yang terdaftar (jika "1 akun 1 perangkat" aktif) |
| `X-App-Version`, `X-Platform` (`android`/`ios`) | disarankan | untuk pengecekan versi minimal (426) |

## Format respons

Sukses: `{ "success": true, "message": "OK", "data": ... }`
Galat aturan bisnis: `{ "success": false, "message": "...", "code": "KODE", "errors": {...} }`
Galat validasi input (422): `{ "message": "...", "errors": { "field": ["..."] } }` (format standar Laravel)

### Kode galat (`code`)
`INVALID_CREDENTIALS` 401 · `ACCOUNT_INACTIVE` 403 · `DEVICE_MISMATCH` 403 · `UPGRADE_REQUIRED` 426 · `MAINTENANCE` 503 ·
`FEATURE_DISABLED` 403 · `MOCK_LOCATION` 422 · `LOW_ACCURACY` 422 · `OUT_OF_RADIUS` 422 · `NO_WORK_LOCATION` 422 ·
`FACE_NOT_REGISTERED` 422 · `FACE_MISMATCH` 422 · `FACE_ALREADY_REGISTERED` 403 · `NOT_WORKING_DAY` 422 · `ON_LEAVE` 422 ·
`TOO_EARLY` 422 · `LATE_LIMIT` 422 · `ALREADY_CHECKED_IN` 409 · `ALREADY_CHECKED_OUT` 409 · `NOT_CHECKED_IN` 422 ·
`AUTO_NOT_ALLOWED` 403 · `RULE_VIOLATION` 422 (lihat `errors[]`) · `NOT_PENDING` 422 · `NOT_ALLOWED` 403 ·
`OVERTIME_START_FAILED` / `OVERTIME_FINISH_FAILED` 422 · `WRONG_PASSWORD` 422

Aplikasi sebaiknya menampilkan `message` apa adanya (sudah berbahasa Indonesia) dan memakai `code` untuk logika.

## Alur dasar aplikasi

1. Splash: `GET /config` → cek `maintenance_mode`, versi minimal.
2. Login: `POST /auth/login` → simpan `token`, `features`. Daftarkan `fcm_token` (boleh saat login atau `PUT /me/fcm-token`).
3. Pertama kali: bila `employee.face_registered = false` → daftarkan wajah (`POST /me/face`).
4. Beranda: `GET /me` + `GET /attendance/today`. Tampilkan menu sesuai `features` (true/false).
5. Absen: ambil `GET /me/face` (embedding + threshold) → cocokkan wajah **di HP** → kirim `face_score` (0-1) bersama foto & GPS.

## Endpoint

### Publik
- `GET /config` → `{app_name, maintenance_mode, min_android_version, min_ios_version, server_time, timezone, company_logo}`

### Akun
- `POST /auth/login` body: `email, password, device_id, device_name?, fcm_token?` → `{token, employee, features}`
- `POST /auth/logout`
- `GET /me` → `{employee, features, pending_approvals}`
- `PUT /me/fcm-token` body: `fcm_token`
- `PUT /me/password` body: `current_password, password, password_confirmation`
- `GET /me/face` → `{face_registered, embedding[], threshold, max_attempts}`
- `POST /me/face` (multipart) `photo`, `embedding[]` (float, 16-4096 nilai). Hanya jika belum terdaftar; reset oleh admin di web.

`features` berisi: `show_attendance, show_auto_attendance, show_late_submission, show_leave_permission, show_overtime, show_overtime_attendance, show_payslip, show_activity_log` (aturan karyawan > divisi > global).

### Absensi
- `GET /attendance/today` → jadwal shift, status hari ini, `can_check_in`, `can_check_out`, `require_selfie`, `require_face`, libur/cuti.
- `POST /attendance/check-in` (multipart): `latitude, longitude, accuracy?, is_mock_location?, face_score?, method? (manual|auto_radius), photo`
- `POST /attendance/check-out` (multipart): field sama.
  Server memeriksa: hari kerja/libur/cuti, waktu masuk (lebih awal & batas telat), Fake GPS, akurasi GPS, radius lokasi (mode WFO), kecocokan wajah, fitur aktif.
  `method=auto_radius` hanya jika fitur *Absen Otomatis* aktif untuk karyawan **dan** jadwal hari itu mengaktifkan Auto Check-in.
- `GET /attendance/history?month=YYYY-MM` → `{summary, days[{date, kind, note, attendance}]}`; `kind`: present/late/leave/absent/holiday/off/null
- `GET /attendance/corrections` · `POST /attendance/corrections` (multipart): `attendance_date, type (missed_check_in|missed_check_out|both), check_in_time? (HH:MM), check_out_time?, reason, evidence_photo?`

### Izin & Cuti
- `GET /leave-types` (sudah disaring sesuai gender) · `GET /leaves/balance`
- `POST /leaves/preview` body seperti pengajuan → `{total_days, valid, errors[]}` (hari kerja efektif tanpa akhir pekan/libur)
- `POST /leaves` (multipart): `leave_type_id, start_date, end_date, reason?, half_day?, attachment?`
- `GET /leaves?status=` · `GET /leaves/{id}` (alur approval + riwayat) · `POST /leaves/{id}/cancel` (hanya yang masih menunggu)

### Lembur
- `GET /overtimes/current` → lembur berlangsung + aturan (pra-persetujuan, durasi minimal, batas persetujuan)
- `POST /overtimes/start` (multipart): `latitude, longitude, accuracy?, is_mock_location?, photo?` — langsung mulai tanpa menunggu persetujuan
- `POST /overtimes/{id}/finish` (multipart): field sama → status Menunggu (atau Dibatalkan bila kurang dari durasi minimal)
- `POST /overtimes/requests` body: `date, description` — hanya untuk mode pra-persetujuan
- `GET /overtimes?status=` · `GET /overtimes/{id}`

### Approval (atasan / approver)
- `GET /approvals/count` · `GET /approvals?type=&status=pending|done`
- `GET /approvals/{type}/{id}` — `type`: `leave` | `overtime` | `attendance_correction`
- `POST /approvals/{type}/{id}/approve` body: `notes?` · `POST .../reject` body: `notes` (wajib)
  Respons: `{final, status}`; `final=false` berarti menunggu level approver berikutnya.

### Lainnya
- `GET /holidays?year=` · `GET /payslips` · `GET /payslips/{id}` (hanya slip yang sudah dipublikasikan) · `GET /activities`

## Contoh cURL

```bash
curl -X POST https://example.com/api/v1/auth/login \
  -H "Content-Type: application/json" \
  -d '{"email":"budi@example.com","password":"rahasia123","device_id":"abc-123","device_name":"Pixel 8"}'

curl -X POST https://example.com/api/v1/attendance/check-in \
  -H "Authorization: Bearer <token>" -H "X-Device-Id: abc-123" \
  -F latitude=-6.2088 -F longitude=106.8456 -F accuracy=12 -F face_score=0.82 -F photo=@selfie.jpg
```

## Catatan keamanan
- Pencocokan wajah dilakukan di HP; server memverifikasi bahwa wajah terdaftar dan skor memenuhi ambang, tetapi skor berasal dari aplikasi. Lindungi aplikasi (obfuscation, integritas perangkat) bila risiko manipulasi tinggi.
- Deteksi Fake GPS berasal dari aplikasi (`is_mock_location`); server menolak bila pengaturan "Blokir Fake GPS" aktif.
- Satu akun = satu perangkat (`X-Device-Id`); reset oleh admin lewat menu Karyawan > Reset Device ID.
