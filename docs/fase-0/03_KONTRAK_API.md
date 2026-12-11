# Kontrak API (draf): login, katalog, sinkron penjualan

Basis: `/api/v1`, JSON, HTTPS. Waktu ISO 8601 UTC. Uang integer rupiah.
Kuantitas dikirim sebagai string desimal (`"1.5"`).

## Token

| Token | Dipegang | Boleh |
|---|---|---|
| Perangkat | HP kasir | Katalog, profil, kirim event |
| Owner | HP Owner | Kelola perangkat dan laporan |
| Elevated | HP Owner/PIC, berlaku 10 menit | Ubah pengaturan sensitif |

`business_id` selalu diambil dari token, tidak pernah dari isi request.

## Login

### `POST /auth/google`

```json
{ "id_token": "..." }
```

Server memverifikasi tanda tangan, `aud`, `iss`, dan masa berlaku, lalu
mencocokkan `sub`. Balasan:

```json
{ "token": "...", "business": { "id": "uuid", "name": "...", "timezone": "Asia/Jakarta" } }
```

### `POST /auth/elevate` (token Owner)

```json
{ "id_token": "...", "settings_pin": "..." }
```

`id_token` harus baru. Balasan berisi token elevated dan `expires_at`.

### `POST /devices` (token elevated)

```json
{ "device_name": "Kasir depan", "device_fingerprint": "..." }
```

Balasan: `device_id`, `device_code` (misal `HP01`), `token`.

### `DELETE /devices/{id}` (token elevated)

Mencabut token. Request berikutnya dari HP itu dibalas `401`.

### `GET /employee-profiles` (token perangkat)

Daftar profil aktif beserta izin dan verifier PIN offline (token Owner juga
boleh, tanpa verifier). Verifier dibuat saat PIN diatur:

```json
{ "id": "uuid", "display_name": "Sari", "employee_code": "C1",
  "role": { "id": "uuid", "name": "Cashier" }, "permissions": ["pos.sell"],
  "has_pin": true,
  "pin_verifier": { "algorithm": "pbkdf2-sha256", "salt": "hex", "hash": "hex (64 byte)", "iterations": 120000 } }
```

HP memeriksa PIN offline dengan `PBKDF2-HMAC-SHA256(pin, salt, iterations, 64 byte)`
lalu membandingkan dengan `hash`. Respons juga memuat `config_version`; bila naik,
HP menarik ulang daftar ini. Pembatasan percobaan offline diatur di aplikasi.

### `POST /auth/pin` (token perangkat)

```json
{ "employee_profile_id": "uuid", "pin": "123456" }
```

Balasan: `token` karyawan (12 jam, satu sesi per HP), `employee`, `permissions`.
PIN salah dibalas `401 INVALID_PIN` (dengan `attempts_left`); setelah 5 kali salah
profil terkunci 15 menit: `429 PIN_LOCKED` (+ header `Retry-After`).

## Pengaturan dan izin (Fase 2)

| Endpoint | Token | Keterangan |
|---|---|---|
| `POST /settings-pin` | Owner (elevated bila sudah ada) | PIN Settings 6–8 digit |
| `GET /devices` | Owner | Daftar HP |
| `GET /roles` | Owner | Role beserta izin dan daftar izin yang tersedia |
| `PUT /roles/{id}/permissions` | Elevated | Role Owner terkunci |
| `POST /employee-profiles` | Elevated | PIN 4–8 digit opsional |
| `PATCH /employee-profiles/{id}` | Elevated | Profil Owner tidak bisa diubah role/statusnya |
| `PUT /employee-profiles/{id}/pin` | Elevated | Mengakhiri sesi profil itu |
| `GET /audit-logs` | Owner / karyawan berizin `audit.view` | Cursor pagination |
| `GET /auth/me`, `POST /auth/logout` | Semua | |
| `POST /auth/dev-owner` | - | Hanya `local`/tes dan `ACCESS_DEV_LOGIN=true`; selain itu `404` |

Kode error tambahan: `ELEVATION_REQUIRED` (403), `SETTINGS_PIN_NOT_SET` (409),
`INVALID_GOOGLE_TOKEN` (401), `GOOGLE_NOT_CONFIGURED` (503), `OWNER_PROFILE_LOCKED`
dan `OWNER_ROLE_LOCKED` (422). Setiap perubahan karyawan/role menaikkan
`config_version` dan tercatat di `audit_logs`.

## Katalog

### `GET /catalog?since_version=12` (token perangkat)

- Versi sama: `304`.
- Versi beda: snapshot penuh.

```json
{
  "config_version": 13,
  "categories": [], "items": [], "modifier_groups": [], "modifier_options": [],
  "item_modifier_groups": [], "tax_profiles": [], "service_charge": {},
  "discount_presets": []
}
```

Resep, bahan, dan HPP tidak dikirim ke perangkat kasir.

## Sinkron

### `POST /sync/events` (token perangkat)

Maksimal 50 event per request, diproses berurutan.

```json
{
  "events": [
    {
      "event_id": "uuid",
      "type": "sale.completed",
      "occurred_at": "2026-12-08T04:15:00Z",
      "employee_profile_id": "uuid",
      "payload": {
        "sale_id": "uuid",
        "shift_id": "uuid",
        "transaction_number": "HP01-20261208-0001",
        "config_version": 13,
        "table_label": "Meja 4",
        "lines": [
          { "line_id": "uuid", "item_id": "uuid", "quantity": "2",
            "unit_price": 18000, "discount": 0, "notes": null,
            "modifiers": [ { "modifier_option_id": "uuid", "price_delta": 3000 } ] }
        ],
        "totals": { "subtotal": 42000, "discount": 0, "service_charge": 0,
                    "tax": 0, "rounding": 0, "grand_total": 42000 },
        "payments": [ { "payment_id": "uuid", "method": "cash", "amount": 42000 } ],
        "change": 0
      }
    }
  ]
}
```

Tipe event: `shift.opened`, `sale.completed`, `cash.moved`, `shift.closed`.

Balasan:

```json
{
  "server_time": "...",
  "config_version": 13,
  "results": [
    { "event_id": "uuid", "status": "accepted", "flags": [], "error": null }
  ]
}
```

| `status` | Arti | Tindakan HP |
|---|---|---|
| `accepted` | Diproses | Tandai terkirim |
| `accepted_flagged` | Diproses, perlu ditinjau (harga lama, stok minus, periode tertutup) | Tandai terkirim |
| `duplicate` | `event_id` dan isi sama sudah diproses | Tandai terkirim |
| `rejected` | Data tidak valid atau `event_id` sama dengan isi beda | Simpan, tampilkan ke PIC |
| `retry` | Gangguan sementara, atau menunggu event sebelumnya | Kirim lagi dengan jeda |

Aturan:

1. Setiap event diproses dalam satu transaksi database bersama baris
   `sync_events`.
2. `payload_hash` membedakan kiriman ulang dari konflik.
3. Perbedaan harga terhadap konfigurasi versi tersebut menandai transaksi, bukan
   menolaknya.
4. HP tidak menghapus data lokal sebelum mendapat status terkirim.

## Format error

```json
{ "error": { "code": "DEVICE_REVOKED", "message": "..." } }
```

## Keterbatasan yang perlu diketahui

Saat offline, server hanya bisa percaya `employee_profile_id` yang dilaporkan HP.
HP yang dimodifikasi bisa memalsukan nama kasir, tetapi tidak bisa mengubah
pengaturan karena tokennya tidak punya hak itu.

## Belum dibahas

Endpoint pengaturan, void/refund, inventory, akuntansi, dan laporan dirancang di
fase masing-masing.
