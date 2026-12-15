<x-layouts.app title="Panduan" subtitle="Cara memakai GLaravel" sumber="Panduan pengguna">
    <div class="mx-auto grid max-w-3xl gap-4">
    <x-card title="Panduan Pengguna" subtitle="Bisa dipakai siapa saja, tanpa masuk.">
            <details class="group border-b border-line last:border-b-0">
                <summary class="flex min-h-11 cursor-pointer list-none items-center gap-3 py-2 [&::-webkit-details-marker]:hidden">
                    <x-tabler-layout-dashboard class="size-5 shrink-0 text-muted" aria-hidden="true" />
                    <h3 class="min-w-0 flex-1 text-[15px] font-semibold">1. Dashboard</h3>
                    <x-tabler-chevron-right class="size-4 shrink-0 text-muted transition-transform group-open:rotate-90" aria-hidden="true" />
                </summary>
                <div class="space-y-3 pb-4 pl-8 text-sm leading-relaxed">
                    <p>Dashboard adalah halaman pertama saat aplikasi dibuka. Isinya ringkasan jumlah komputer, printer, riwayat maintenance, kondisi perangkat, dan jadwal maintenance berikutnya.</p>
                    <p>Nama dan serial perangkat disamarkan untuk pengunjung. Admin yang sudah masuk melihat data lengkap di halaman Komputer, Printer, dan Maintenance.</p>
                </div>
            </details>
            <details class="group border-b border-line last:border-b-0">
                <summary class="flex min-h-11 cursor-pointer list-none items-center gap-3 py-2 [&::-webkit-details-marker]:hidden">
                    <x-tabler-device-desktop class="size-5 shrink-0 text-muted" aria-hidden="true" />
                    <h3 class="min-w-0 flex-1 text-[15px] font-semibold">2. Komputer</h3>
                    <x-tabler-chevron-right class="size-4 shrink-0 text-muted transition-transform group-open:rotate-90" aria-hidden="true" />
                </summary>
                <div class="space-y-3 pb-4 pl-8 text-sm leading-relaxed">
                    <p>Halaman Komputer menampilkan daftar komputer aktif: Computer Name, Manufacturer, Model, Serial, Pengguna, dan Tahun.</p>
                    <p class="font-semibold">Cara memakai:</p>
                    <ol class="list-decimal space-y-1 pl-5">
                        <li>Buka menu <strong>Komputer</strong>.</li>
                        <li>Ketik di kolom pencarian, lalu ketuk tombol cari.</li>
                        <li>Ketuk judul kolom untuk mengurutkan. Ketuk lagi untuk membalik urutan.</li>
                        <li>Ketuk panah di ujung baris untuk melihat CPU, Core, Thread, RAM, Storage, GPU, OS, scan terakhir, dan status.</li>
                        <li>Atur jumlah baris (10, 20, 50, semua) dan pindah halaman di bawah tabel.</li>
                    </ol>
                    <p>Untuk pengunjung, nama komputer, serial, dan pengguna ditampilkan sebagian dengan tanda bintang. Pencarian juga tidak bisa mencocokkan nilai aslinya.</p>
                </div>
            </details>
            <details class="group border-b border-line last:border-b-0">
                <summary class="flex min-h-11 cursor-pointer list-none items-center gap-3 py-2 [&::-webkit-details-marker]:hidden">
                    <x-tabler-printer class="size-5 shrink-0 text-muted" aria-hidden="true" />
                    <h3 class="min-w-0 flex-1 text-[15px] font-semibold">3. Printer</h3>
                    <x-tabler-chevron-right class="size-4 shrink-0 text-muted transition-transform group-open:rotate-90" aria-hidden="true" />
                </summary>
                <div class="space-y-3 pb-4 pl-8 text-sm leading-relaxed">
                    <p>Halaman Printer menampilkan Serial, Unit, Merek, Model, Jenis Tinta, Tanggal FTP, dan Masa Pakai.</p>
                    <p>Masa Pakai dihitung otomatis dari Tanggal FTP sampai hari ini, dalam tahun, bulan, dan hari.</p>
                    <p class="font-semibold">Cara memakai:</p>
                    <ol class="list-decimal space-y-1 pl-5">
                        <li>Buka menu <strong>Printer</strong>.</li>
                        <li>Cari lewat kolom pencarian.</li>
                        <li>Ketuk judul kolom untuk mengurutkan. Mengurutkan Masa Pakai menaruh printer yang paling baru di atas lebih dulu.</li>
                        <li>Atur jumlah baris dan pindah halaman di bawah tabel.</li>
                    </ol>
                    <p>Untuk pengunjung, serial ditampilkan sebagian dengan tanda bintang.</p>
                </div>
            </details>
            <details class="group border-b border-line last:border-b-0">
                <summary class="flex min-h-11 cursor-pointer list-none items-center gap-3 py-2 [&::-webkit-details-marker]:hidden">
                    <x-tabler-tool class="size-5 shrink-0 text-muted" aria-hidden="true" />
                    <h3 class="min-w-0 flex-1 text-[15px] font-semibold">4. Maintenance</h3>
                    <x-tabler-chevron-right class="size-4 shrink-0 text-muted transition-transform group-open:rotate-90" aria-hidden="true" />
                </summary>
                <div class="space-y-3 pb-4 pl-8 text-sm leading-relaxed">
                    <p>Halaman Maintenance menampilkan riwayat kegiatan pada komputer dan printer.</p>
                    <ol class="list-decimal space-y-1 pl-5">
                        <li><strong>Perawatan:</strong> pemeliharaan rutin perangkat. Jadwal berikutnya dihitung otomatis.</li>
                        <li><strong>Perbaikan:</strong> penanganan kerusakan, dibedakan menjadi Hardware atau Software.</li>
                    </ol>
                    <p>Riwayat bisa dicari dan diurutkan seperti halaman lain. Catatan yang sudah tersimpan tidak bisa diubah atau dihapus.</p>
                </div>
            </details>
    </x-card>
    <x-card title="Panduan Admin" subtitle="Perlu masuk sebagai Admin.">
            <details class="group border-b border-line last:border-b-0">
                <summary class="flex min-h-11 cursor-pointer list-none items-center gap-3 py-2 [&::-webkit-details-marker]:hidden">
                    <x-tabler-user-cog class="size-5 shrink-0 text-muted" aria-hidden="true" />
                    <h3 class="min-w-0 flex-1 text-[15px] font-semibold">5. Masuk dan Keluar</h3>
                    <x-tabler-chevron-right class="size-4 shrink-0 text-muted transition-transform group-open:rotate-90" aria-hidden="true" />
                </summary>
                <div class="space-y-3 pb-4 pl-8 text-sm leading-relaxed">
                    <p>Mengelola data perlu masuk sebagai Admin. Melihat data tidak perlu masuk.</p>
                    <p class="font-semibold">Masuk:</p>
                    <ol class="list-decimal space-y-1 pl-5">
                        <li>Ketuk <strong>Masuk</strong> di kanan atas.</li>
                        <li>Isi email dan password Admin.</li>
                        <li>Ketuk <strong>Masuk</strong>. Pilih <strong>Ingat saya</strong> kalau ingin tetap masuk selama 7 hari.</li>
                    </ol>
                    <p class="font-semibold">Keluar:</p>
                    <ol class="list-decimal space-y-1 pl-5">
                        <li>Ketuk lingkaran berisi inisial Anda di kanan atas.</li>
                        <li>Pilih <strong>Keluar</strong>.</li>
                    </ol>
                    <p class="font-semibold">Lupa password, atau belum pernah membuat password:</p>
                    <ol class="list-decimal space-y-1 pl-5">
                        <li>Di halaman masuk, ketuk <strong>Lupa password / atur password pertama</strong>.</li>
                        <li>Isi email Admin, lalu ketuk <strong>Kirim tautan</strong>.</li>
                        <li>Buka email, ketuk tautannya, lalu buat password baru (minimal 8 karakter).</li>
                    </ol>
                    <p>Jangan membagikan password kepada pihak yang tidak berwenang.</p>
                </div>
            </details>
            <details class="group border-b border-line last:border-b-0">
                <summary class="flex min-h-11 cursor-pointer list-none items-center gap-3 py-2 [&::-webkit-details-marker]:hidden">
                    <x-tabler-package class="size-5 shrink-0 text-muted" aria-hidden="true" />
                    <h3 class="min-w-0 flex-1 text-[15px] font-semibold">6. Menambah dan Mengubah Perangkat</h3>
                    <x-tabler-chevron-right class="size-4 shrink-0 text-muted transition-transform group-open:rotate-90" aria-hidden="true" />
                </summary>
                <div class="space-y-3 pb-4 pl-8 text-sm leading-relaxed">
                    <p>Hanya Admin yang melihat tombol Tambah dan Ubah.</p>
                    <p class="font-semibold">Menambah:</p>
                    <ol class="list-decimal space-y-1 pl-5">
                        <li>Buka menu <strong>Komputer</strong> atau <strong>Printer</strong>.</li>
                        <li>Ketuk <strong>Tambah</strong>.</li>
                        <li>Isi data. Komputer wajib punya Computer Name dan Serial. Printer wajib punya Serial.</li>
                        <li>Ketuk <strong>Simpan</strong>.</li>
                    </ol>
                    <p class="font-semibold">Mengubah:</p>
                    <ol class="list-decimal space-y-1 pl-5">
                        <li>Cari perangkatnya.</li>
                        <li>Ketuk ikon pensil di barisnya.</li>
                        <li>Perbarui data, lalu ketuk <strong>Simpan</strong>.</li>
                    </ol>
                    <p>Serial harus unik dan tidak bisa diubah setelah perangkat dibuat. Perangkat yang sudah diarsipkan harus diaktifkan lagi dulu sebelum diubah.</p>
                </div>
            </details>
            <details class="group border-b border-line last:border-b-0">
                <summary class="flex min-h-11 cursor-pointer list-none items-center gap-3 py-2 [&::-webkit-details-marker]:hidden">
                    <x-tabler-archive class="size-5 shrink-0 text-muted" aria-hidden="true" />
                    <h3 class="min-w-0 flex-1 text-[15px] font-semibold">7. Mengarsipkan dan Mengaktifkan Lagi</h3>
                    <x-tabler-chevron-right class="size-4 shrink-0 text-muted transition-transform group-open:rotate-90" aria-hidden="true" />
                </summary>
                <div class="space-y-3 pb-4 pl-8 text-sm leading-relaxed">
                    <p>Perangkat tidak pernah dihapus. Perangkat yang tidak dipakai lagi diarsipkan, dan riwayatnya tetap tersimpan.</p>
                    <p class="font-semibold">Mengarsipkan:</p>
                    <ol class="list-decimal space-y-1 pl-5">
                        <li>Cari perangkat di daftar Komputer atau Printer.</li>
                        <li>Ketuk ikon arsip di barisnya.</li>
                        <li>Pilih OK pada konfirmasi.</li>
                    </ol>
                    <p class="font-semibold">Mengaktifkan lagi:</p>
                    <ol class="list-decimal space-y-1 pl-5">
                        <li>Ketuk <strong>Tampilkan arsip</strong> di atas tabel.</li>
                        <li>Cari perangkat berlabel Arsip.</li>
                        <li>Ketuk ikon aktifkan lagi, lalu pilih OK pada konfirmasi.</li>
                    </ol>
                </div>
            </details>
            <details class="group border-b border-line last:border-b-0">
                <summary class="flex min-h-11 cursor-pointer list-none items-center gap-3 py-2 [&::-webkit-details-marker]:hidden">
                    <x-tabler-tool class="size-5 shrink-0 text-muted" aria-hidden="true" />
                    <h3 class="min-w-0 flex-1 text-[15px] font-semibold">8. Mencatat Maintenance</h3>
                    <x-tabler-chevron-right class="size-4 shrink-0 text-muted transition-transform group-open:rotate-90" aria-hidden="true" />
                </summary>
                <div class="space-y-3 pb-4 pl-8 text-sm leading-relaxed">
                    <p>Admin mencatat kegiatan maintenance lewat tombol <strong>Catat</strong> di halaman Maintenance.</p>
                    <ol class="list-decimal space-y-1 pl-5">
                        <li>Ketuk <strong>Catat</strong>.</li>
                        <li>Pilih perangkat. Ketik nama atau serial untuk menyaring daftar.</li>
                        <li>Isi tanggal (otomatis hari ini) dan pilih kegiatan: Perawatan atau Perbaikan.</li>
                        <li>Untuk Perbaikan, pilih jenis kerusakan Hardware atau Software.</li>
                        <li>Isi keterangan, pilih kondisi perangkat, refill, dan penanganan (Teknisi atau Vendor).</li>
                        <li>Ketuk <strong>Simpan</strong>, lalu pilih OK pada konfirmasi.</li>
                    </ol>
                    <p>Jadwal Perawatan berikutnya terisi otomatis: komputer 6 bulan, printer 3 bulan. Perbaikan tidak punya jadwal berikutnya.</p>
                    <p>Catatan yang sudah disimpan tidak bisa diubah atau dihapus, jadi periksa dulu sebelum menyimpan.</p>
                </div>
            </details>
            <details class="group border-b border-line last:border-b-0">
                <summary class="flex min-h-11 cursor-pointer list-none items-center gap-3 py-2 [&::-webkit-details-marker]:hidden">
                    <x-tabler-key-round class="size-5 shrink-0 text-muted" aria-hidden="true" />
                    <h3 class="min-w-0 flex-1 text-[15px] font-semibold">9. Mengganti Password</h3>
                    <x-tabler-chevron-right class="size-4 shrink-0 text-muted transition-transform group-open:rotate-90" aria-hidden="true" />
                </summary>
                <div class="space-y-3 pb-4 pl-8 text-sm leading-relaxed">
                    <ol class="list-decimal space-y-1 pl-5">
                        <li>Pastikan sudah masuk.</li>
                        <li>Ketuk lingkaran berisi inisial Anda, lalu pilih <strong>Ganti password</strong>.</li>
                        <li>Isi password lama, lalu password baru (minimal 8 karakter) dua kali.</li>
                        <li>Ketuk <strong>Simpan password</strong>.</li>
                    </ol>
                </div>
            </details>
    </x-card>
    </div>
</x-layouts.app>
