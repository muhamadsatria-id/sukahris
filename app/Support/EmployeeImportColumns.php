<?php

namespace App\Support;

class EmployeeImportColumns
{
    /** @return array<int, array{0:string,1:string,2:bool,3:string}> [judul kolom, slug, wajib, keterangan] */
    public static function all(): array
    {
        return [
        ['Nama Lengkap*', 'nama_lengkap', true, 'Nama lengkap karyawan'],
        ['Email*', 'email', true, 'Email unik, dipakai untuk login'],
        ['Password*', 'password', true, 'Minimal 8 karakter'],
        ['NIP', 'nip', false, 'Nomor induk karyawan, unik (boleh kosong)'],
        ['Role', 'role', false, 'Super Admin / Admin/HR / Atasan/Approver / Karyawan (default: Karyawan)'],
        ['Jenis Kelamin', 'jenis_kelamin', false, 'Laki-laki / Perempuan'],
        ['Tanggal Lahir', 'tanggal_lahir', false, 'Format YYYY-MM-DD, contoh 1995-08-17'],
        ['Status Pernikahan', 'status_pernikahan', false, 'Belum Menikah / Menikah / Cerai'],
        ['Agama', 'agama', false, 'Islam, Kristen, Katolik, Hindu, Buddha, Konghucu, Lainnya'],
        ['Nomor HP', 'nomor_hp', false, 'Nomor telepon / HP'],
        ['Nomor WhatsApp', 'nomor_whatsapp', false, 'Kosongkan jika sama dengan Nomor HP'],
        ['Alamat', 'alamat', false, 'Alamat lengkap'],
        ['Divisi', 'divisi', false, 'Nama divisi. Jika belum ada akan dibuat otomatis'],
        ['Jabatan', 'jabatan', false, 'Nama jabatan. Jika belum ada akan dibuat otomatis'],
        ['Status Karyawan', 'status_karyawan', false, 'Misal: Tetap, Kontrak. Jika belum ada akan dibuat otomatis'],
        ['Jadwal Kerja', 'jadwal_kerja', false, 'Nama shift yang sudah ada di Master Data'],
        ['Mode Lokasi Absen', 'mode_lokasi_absen', false, 'WFO / Fleksibel (default: WFO)'],
        ['Lokasi Kerja Utama', 'lokasi_kerja_utama', false, 'Nama lokasi yang sudah ada di Master Data'],
        ['Tanggal Masuk', 'tanggal_masuk', false, 'Format YYYY-MM-DD'],
        ['Tanggal Berakhir Kontrak', 'tanggal_berakhir_kontrak', false, 'Format YYYY-MM-DD'],
        ['Kuota Cuti Tahunan', 'kuota_cuti_tahunan', false, 'Angka, default 12'],
        ['Tipe Gaji', 'tipe_gaji', false, 'Per Jam / Harian / Bulanan'],
        ['Nominal Gaji', 'nominal_gaji', false, 'Angka tanpa titik/koma'],
        ['Nama Bank', 'nama_bank', false, 'Misal: BCA. Jika belum ada akan dibuat otomatis'],
        ['Nomor Rekening', 'nomor_rekening', false, ''],
        ['Nama Pemilik Rekening', 'nama_pemilik_rekening', false, ''],
        ];
    }
}
