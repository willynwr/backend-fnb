<?php

namespace App\Access;

use App\Models\Permission;

/** Daftar izin V1 dan susunan izin bawaan tiap role. */
final class Permissions
{
    /** @var array<string, string> */
    public const CATALOG = [
        'pos.sell' => 'Membuat order dan menerima pembayaran',
        'pos.discount' => 'Memakai preset diskon',
        'pos.cancel_order' => 'Membatalkan order sebelum dibayar',
        'pos.void' => 'Void transaksi yang sudah dibayar',
        'pos.refund' => 'Refund transaksi',
        'shift.manage' => 'Buka dan tutup shift sendiri',
        'cash.movement' => 'Catat cash in/out',
        'catalog.manage' => 'Kelola kategori, item, dan modifier',
        'price.manage' => 'Ubah harga',
        'tax.manage' => 'Ubah pajak dan service charge',
        'recipe.manage' => 'Ubah resep dan HPP',
        'inventory.view' => 'Lihat stok',
        'inventory.manage' => 'Kelola stok, stock opname, dan waste',
        'purchase.manage' => 'Kelola pembelian dan supplier',
        'report.view' => 'Lihat laporan operasional',
        'report.financial' => 'Lihat laporan keuangan',
        'accounting.manage' => 'Kelola jurnal dan akun',
        'period.close' => 'Tutup periode',
        'period.reopen' => 'Buka kembali periode',
        'employee.manage' => 'Kelola profil karyawan',
        'role.manage' => 'Ubah izin role',
        'device.manage' => 'Daftarkan dan cabut perangkat',
        'audit.view' => 'Lihat audit log',
        'settings.manage' => 'Ubah pengaturan sistem',
        'integration.manage' => 'Kelola Google Sheets dan email',
    ];

    public const OWNER_ROLE = 'Owner';

    /**
     * Isi awal tiap role. Owner selalu dapat semua izin.
     *
     * @return array<string, list<string>>
     */
    public static function defaultRoles(): array
    {
        return [
            self::OWNER_ROLE => array_keys(self::CATALOG),
            'Manager' => [
                'pos.sell', 'pos.discount', 'pos.cancel_order', 'pos.void', 'pos.refund',
                'shift.manage', 'cash.movement', 'inventory.view', 'inventory.manage',
                'purchase.manage', 'report.view', 'audit.view',
            ],
            'Cashier' => [
                'pos.sell', 'pos.discount', 'pos.cancel_order', 'shift.manage', 'cash.movement',
            ],
            'Finance' => [
                'report.view', 'report.financial', 'accounting.manage', 'inventory.view',
            ],
        ];
    }

    /** Pastikan semua izin ada di tabel `permissions`. */
    public static function sync(): void
    {
        foreach (self::CATALOG as $key => $description) {
            Permission::query()->firstOrCreate(['permission_key' => $key], ['description' => $description]);
        }
    }
}
