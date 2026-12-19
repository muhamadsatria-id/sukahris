<div style="font-size:.85rem;line-height:1.55">
    <p style="margin:0 0 .5rem">Unggah file <b>Excel (.xlsx)</b> atau <b>CSV</b> sesuai template.</p>
    <p style="margin:0 0 .5rem">
        <b>Unduh template:</b>
        <a href="{{ route('hris.template.karyawan', 'xlsx') }}" style="color:#2563eb;text-decoration:underline" target="_blank">Template Excel (.xlsx)</a>
        &nbsp;|&nbsp;
        <a href="{{ route('hris.template.karyawan', 'csv') }}" style="color:#2563eb;text-decoration:underline" target="_blank">Template CSV (.csv)</a>
    </p>
    <ul style="margin:0 0 .5rem 1.1rem;list-style:disc">
        <li>Judul kolom ber-<b>tanda bintang (*)</b> wajib diisi: <b>Nama Lengkap*, Email*, Password*</b>.</li>
        <li>Kolom tanpa bintang boleh dikosongkan. Sheet &ldquo;Petunjuk&rdquo; di template menjelaskan isi tiap kolom.</li>
        <li>Data yang <b>sudah ada</b> (Email atau NIP sama) <b>tidak akan diganti</b>; hanya data baru yang ditambahkan.</li>
        <li>Divisi, Jabatan, Status Karyawan, dan Bank yang belum ada akan dibuat otomatis. Jadwal Kerja &amp; Lokasi Kerja harus sudah ada.</li>
        <li>Setelah selesai, ringkasan hasil (berhasil / dilewati / gagal) akan ditampilkan.</li>
    </ul>
</div>
