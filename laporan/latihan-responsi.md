# Latihan responsi Hannasa

Alokasi latihan sekitar lima menit. Gunakan salinan database untuk demonstrasi. Buka satu jendela browser untuk admin dan satu jendela privat untuk pelanggan agar kedua akun bisa digunakan bergantian.

## Persiapan sebelum presentasi

1. Jalankan Apache dan MySQL di Laragon, lalu buka `http://localhost/nayla/`. Login dengan akun latihan masing-masing.
2. Dari akun pelanggan, buat pesanan berisi dua jenis kue yang stoknya tersedia. Pilih COD untuk latihan yang tidak memerlukan unggahan. Dari akun admin, lanjutkan pesanan sampai **Selesai**. Catat kode, tanggal selesai, harga, dan jumlah setiap kue. Siapkan satu pesanan kedua jika ingin menunjukkan perubahan peringkat.
3. Buka **Laporan Penjualan** dan atur periode yang mencakup tanggal selesai tersebut. Catat angka yang tampil untuk periode itu. Jika ada penjualan lain pada tanggal yang sama, total laporan juga memasukkannya.
4. Siapkan tab **Detail Pesanan** pelanggan, **Kontak** publik, dan **Pesan Masuk** admin. Pakai nama serta email contoh. Rekening **Bank Demo (simulasi)** digunakan untuk menunjukkan instruksi transfer.
5. Angka Rp110.000 dan kode QA-001 di BAB III berasal dari database latihan dokumentasi. Saat memakai database sendiri, gunakan angka dan kode hasil langkah 2–3.

## Urutan lima menit

| Waktu | Aksi di layar | Yang dijelaskan |
|---|---|---|
| 0:00–1:15 | Admin menerapkan filter tanggal pada laporan. Tunjukkan grafik harian dan peringkat. | Satu pesanan berisi dua jenis kue menambah jumlah transaksi sebanyak satu. Peringkat menghitung unit tiap kue. |
| 1:15–2:00 | Buka detail pesanan tadi, pilih **Cetak Nota** lalu **Cetak / Simpan PDF**. Kembali setelah pratinjau muncul. | Cocokkan kode, harga, subtotal, dan total dengan barang yang dibeli. Laporan periode juga dapat dicetak. |
| 2:00–3:15 | Pelanggan membuka pesanan selesai, memilih empat bintang, menulis komentar singkat, lalu mengirimnya. Buka detail kue. | Nama kue dan nilai muncul di halaman produk. Saat latihan diulang, gunakan **Ubah Ulasan**. |
| 3:15–4:30 | Kirim pertanyaan baru melalui Kontak. Admin membuka Pesan Masuk, membaca pertanyaan, dan kembali ke daftar. | Pengunjung mendapat konfirmasi sesudah penyimpanan berhasil. Perlihatkan perubahan status Baru menjadi Dibaca. |
| 4:30–5:00 | Perlihatkan tampilan HP atau satu gambar hasil audit pada BAB III. | Tunjukkan label angka pada bintang atau filter laporan. Jelaskan bahwa formulir yang menyimpan data diperiksa token sesinya. |

## Pertanyaan latihan

- **Mengapa pesanan lunas belum muncul di grafik?** Laporan memakai tanggal penyelesaian dan status Selesai. Cek periode aktif dan riwayat pesanan.
- **Mengapa pelanggan yang membeli dua kali hanya punya satu ulasan untuk kue yang sama?** Kombinasi pelanggan dan produk bersifat unik. Ulasan sebelumnya diperbarui.
- **Bagaimana jika formulir sudah kedaluwarsa?** Aplikasi meminta pengguna membuka kembali formulir. Pada Kontak, isi pesan dapat diperiksa dan dikirim lagi.
- **Apa yang bisa ditunjukkan jika waktu tinggal dua menit?** Tampilkan periode laporan, buka nota terkait, lalu gunakan tangkapan layar ulasan dan pesan admin dari BAB III.
