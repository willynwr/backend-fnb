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

Daftar profil aktif beserta izin dan data verifikasi PIN offline. Format data
verifikasi ditentukan di Fase 2.

### `POST /auth/pin` (token perangkat)

```json
{ "employee_profile_id": "uuid", "pin": "123456" }
```

Balasan: izin profil. Salah berulang dibalas `429`.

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
