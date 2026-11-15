# Brainstorming Fitur AI/ML & Saran Fitur Tambahan PRISMA

**Tanggal:** 15 November 2026
**Status:** catatan ide, belum disetujui mentor, belum masuk PRD.
**Terkait:** `docs/audit_report.md` (audit desain), `docs/code_audit_report.md` (audit kode).

---

## Ringkasan 1 menit

- Fitur AI lama (sentimen ulasan) terasa dipaksakan karena PRISMA tidak punya cukup teks. Jalan keluarnya: tambah sumber data dulu, baru modelnya.
- **Rekomendasi utama: logbook harian + klasifikasi aktivitas otomatis.** Satu fitur produk yang memang dibutuhkan, dan menghasilkan sekitar 2.000 entri teks per tahun untuk ML.
- Di atas data logbook yang sama, tiga fitur AI kecil bisa menumpang dengan biaya rendah: deteksi entri salin-tempel, tag keahlian, dan pencarian semantik.
- Fitur non-AI yang paling layak ditambah: sertifikat + transkrip nilai otomatis, surat balasan dari templat, pengingat di dashboard, ekspor Excel, dan cadangan basis data terjadwal.
- Sisa waktu sekitar 10 minggu. Daftar di bawah sudah diurutkan; yang di bagian "jangan ditambah" memang sebaiknya tidak dikerjakan.

**Yang harus dicek ke mentor sebelum apa pun dikerjakan:**
1. Apakah logbook digital diinginkan, dan apakah kampus mitra mewajibkan logbook?
2. Apakah arsip logbook atau laporan magang alumni boleh dipakai sebagai data latih?
3. Apakah server kantor punya internet dan layanan email?

---

## Bagian A — Ide fitur AI/ML

### Cara menilai

Sebuah ide dianggap layak jika lolos empat pertanyaan:

1. **Ada datanya?** Cukup banyak, dan boleh dipakai.
2. **Manusia memang tidak sanggup?** Kalau bisa dikerjakan tangan dalam sepuluh menit, tidak perlu model.
3. **Bisa diukur?** Ada label, jadi akurasi bisa dilaporkan.
4. **Muat di server kantor?** Berjalan di CPU, tanpa layanan berbayar.

### Peringkat ide

| # | Ide | Data | Manfaat nyata | Nilai portofolio ML | Risiko | Putusan |
| :-: | :--- | :--- | :--- | :--- | :--- | :--- |
| A1 | Klasifikasi aktivitas logbook | Banyak, tumbuh sendiri | Tinggi | Tinggi | Sedang | **Kerjakan (inti)** |
| A2 | Deteksi entri logbook salin-tempel | Sama dengan A1 | Sedang | Sedang | Rendah | **Kerjakan (menumpang A1)** |
| A3 | Tag keahlian dari logbook | Sama dengan A1 | Sedang | Sedang | Rendah | **Kerjakan (menumpang A1)** |
| A4 | Pencarian semantik arsip | Sama dengan A1 | Sedang | Sedang | Rendah | Bonus jika sempat |
| A5 | Ulasan yang bertentangan dengan rating | Sedikit | Sedang | Sedang | Rendah | Bonus jika sempat |
| A6 | Ringkasan mingguan logbook | Sama dengan A1 | Sedang | Sedang | Sedang | Nanti |
| A7 | Pengode KBLI/KBJI otomatis | Rahasia, belum tentu boleh | Sangat tinggi | Sangat tinggi | Tinggi | Proyek terpisah |
| A8 | Rekomendasi proyek untuk peserta baru | Sangat sedikit | Rendah | Rendah | Rendah | Tolak |
| A9 | Chatbot tanya-jawab SOP magang | Hampir tidak ada | Rendah | Terlihat keren saja | Tinggi | Tolak |
| A10 | Peramalan jumlah peserta | Beberapa titik data | Rendah | Rendah | Rendah | Tolak |
| A11 | Ekstraksi otomatis surat PDF (OCR) | ±30 surat/tahun | Rendah | Sedang | Tinggi | Tetap beku |
| A12 | Penyaringan CV / pencocokan mentor | Tanpa label | Rendah | Sedang | Tinggi (bias) | Tetap beku |

---

### A1. Klasifikasi aktivitas logbook — inti

**Apa:** Peserta menulis logbook harian (1–3 kalimat). Model memberi satu kategori pekerjaan pada tiap entri.

**Contoh:**

| Entri peserta | Kategori dari model |
| :--- | :--- |
| "Entri kuesioner Susenas blok IV sebanyak 40 dokumen" | Entri data |
| "Membersihkan data ganda pada tabel responden dengan Excel" | Pengolahan data |
| "Membuat grafik tren kemiskinan 2021–2026" | Analisis & visualisasi |
| "Memperbaiki bug form login dan menulis migrasi database" | Pemrograman |
| "Ikut pencacahan lapangan KSA di Kecamatan Martapura" | Survei lapangan |
| "Mengarsipkan surat masuk dan menggandakan dokumen" | Administrasi |

**Keluaran yang dipakai orang:**
- **Peserta:** transkrip kompetensi di akhir magang ("42% pengolahan data, 25% pemrograman, ...").
- **Pembimbing:** rekap otomatis saat menulis penilaian.
- **Kepala BPS:** apa yang sebenarnya dikerjakan anak magang di tiap fungsi.

**Rencana kerja ML:**
1. **Susun kategori** bersama mentor, 6–10 kategori. Untuk membantu, kelompokkan dulu entri tanpa label (clustering dari embedding kalimat) dan lihat kelompok apa yang muncul.
2. **Kumpulkan data:** logbook Anda berdua, peserta lain yang sedang magang, dan lampiran logbook di laporan alumni.
3. **Beri label** 500–1.000 entri oleh dua orang. Catat seberapa sering keduanya sepakat.
4. **Bandingkan tiga pendekatan:** TF-IDF + Logistic Regression (pembanding dasar), embedding kalimat + classifier, dan fine-tune IndoBERT.
5. **Ukur** F1 per kategori dan confusion matrix pada data uji yang dipisah sejak awal.
6. **Sajikan** lewat FastAPI, dipanggil dari perintah terjadwal Laravel, bukan saat peserta menekan simpan.
7. **Lingkaran koreksi:** pembimbing bisa mengganti kategori yang salah saat menyetujui logbook. Koreksi disimpan sebagai label baru untuk pelatihan ulang.

**Yang jujur harus ditulis di laporan:**
- Dengan beberapa ratus label, embedding + classifier kemungkinan menang atas fine-tune. Itu hasil yang sah untuk dilaporkan.
- Entri yang keyakinannya rendah ditandai "perlu dicek", tidak dipaksa masuk kategori.
- Satu entri bisa berisi dua pekerjaan. Mulai dengan satu label per entri; catat sebagai batasan.

**Tambahan pada basis data:** satu tabel `logbook_entries` (peserta, tanggal, teks, status persetujuan, kategori, sumber kategori: model atau manusia, keyakinan).

### A2. Deteksi entri salin-tempel — menumpang A1

**Apa:** Tandai entri yang hampir sama persis dengan entri hari-hari sebelumnya milik peserta yang sama.
**Cara:** bandingkan kemiripan embedding yang sudah dihitung untuk A1. Tidak perlu model baru.
**Manfaat:** pembimbing tahu logbook mana yang diisi asal-asalan.
**Batasan:** pekerjaan yang memang berulang (entri data seminggu) akan ikut tertandai. Jadi ini penanda untuk dilihat, bukan tuduhan.

### A3. Tag keahlian dari logbook — menumpang A1

**Apa:** Ambil nama alat dan metode dari teks: Python, Excel, SPSS, QGIS, Laravel, regresi, dan sejenisnya.
**Cara:** mulai dari daftar kata + pencocokan toleran salah ketik. Ini bukan ML, dan itu tidak masalah. Naikkan ke model pengenal entitas (NER) hanya jika daftar kata terbukti kurang.
**Manfaat:** baris "Keahlian yang dipakai" di transkrip kompetensi.

### A4. Pencarian semantik arsip — bonus

**Apa:** Cari berdasarkan makna, bukan kata persis. "Siapa yang pernah mengolah data pertanian?" menemukan entri tentang "rekap KSA padi".
**Cara:** embedding dari A1 + pencarian tetangga terdekat. Dengan beberapa ribu baris, cukup dihitung langsung; tidak perlu basis data vektor.
**Manfaat:** menjawab masalah pertama di PRD, yaitu riwayat sulit dilacak.

### A5. Ulasan yang bertentangan dengan rating — bonus

**Apa:** Tandai ulasan berbintang 4–5 yang teksnya berisi keluhan.
**Manfaat:** menjawab masalah "rasa sungkan" di PRD.
**Kenapa hanya bonus:** hanya puluhan ulasan per tahun, jadi sulit dievaluasi. Rinciannya ada di `audit_report.md`.

### A6. Ringkasan mingguan logbook — nanti

**Apa:** Lima entri harian diringkas menjadi satu paragraf mingguan untuk laporan kampus.
**Kenapa nanti:** ringkasan yang enak dibaca butuh model bahasa besar, yang berat untuk server kantor. Versi sederhana (memilih kalimat terpenting) hasilnya kaku.

### A7. Pengode KBLI/KBJI otomatis — proyek terpisah

**Apa:** Mengubah teks bebas jawaban survei ("jualan pentol keliling") menjadi kode klasifikasi baku lapangan usaha (KBLI) atau jabatan (KBJI).
**Kenapa menarik:** ini pekerjaan nyata di BPS, kelasnya ratusan, dan paling dekat dengan peran ML Engineer.
**Kenapa bukan untuk PRISMA:** butuh data survei berlabel yang bersifat rahasia, dan tidak ada hubungannya dengan sistem magang. Layak ditanyakan ke mentor sebagai pekerjaan sampingan atau topik lanjutan.

### Ide yang ditolak dan alasannya

- **A8 Rekomendasi proyek:** hanya ada puluhan proyek lama. Pembimbing lebih tahu.
- **A9 Chatbot SOP:** tidak ada kumpulan dokumen SOP yang besar, dan model bahasa yang muat di CPU belum bagus untuk bahasa Indonesia. Halaman FAQ sudah cukup.
- **A10 Peramalan jumlah peserta:** data beberapa tahun saja; hasilnya tidak lebih baik dari rata-rata.
- **A11 dan A12:** alasan pembekuan di PRD masih berlaku.

### Paket yang disarankan

| Lapis | Isi | Kapan |
| :--- | :--- | :--- |
| Inti | A1 klasifikasi aktivitas | Wajib |
| Menumpang | A2 salin-tempel, A3 tag keahlian | Setelah A1 jalan |
| Bonus | A4 pencarian semantik, A5 rating vs teks | Hanya jika ada sisa waktu |
| Di luar PRISMA | A7 KBLI/KBJI | Tanyakan ke mentor |

Analisis sentimen lama (label positif/netral/negatif) dihapus dan digantikan paket ini.

---

## Bagian B — Saran fitur non-AI

### B0. Yang sudah dijanjikan dokumen tetapi belum ada

Ini bukan fitur baru. Kerjakan sebelum menambah apa pun.

| Yang kurang | Sumber |
| :--- | :--- |
| Ubah dan hapus data peserta, surat, data induk | SRS FR-DATA-01 |
| Status "selesai" otomatis saat tanggal lewat | SRS FR-DATA-04 |
| Penegakan kuota per pembimbing | PRD F-01 |
| Pemisahan admin dan pembimbing | `audit_report.md` temuan 7 |
| Semua lubang keamanan | `code_audit_report.md` temuan 1–9 |

### B1. Layak ditambah, urut prioritas

**1. Logbook harian + persetujuan pembimbing**
- **Apa:** peserta mengisi kegiatan harian, pembimbing menyetujui per minggu, bisa dicetak untuk kampus.
- **Kenapa:** dibutuhkan kampus, dan menjadi sumber data seluruh paket AI.
- **Ukuran:** sedang. Satu tabel, satu form, satu halaman persetujuan.

**2. Sertifikat dan transkrip nilai PDF otomatis**
- **Apa:** tombol "Terbitkan sertifikat" yang mengisi templat dengan nama, periode, nilai rubrik, dan transkrip kompetensi dari A1.
- **Kenapa:** PRD menyebut peserta "mengunduh sertifikat", tetapi tidak ada yang membuatnya. Sekarang diketik manual di Word.
- **Kunci penting:** sertifikat baru bisa diterbitkan setelah kedua pihak mengisi evaluasi. Ini memenuhi target 90% di PRD dan menyelesaikan masalah blind review yang terkunci selamanya.
- **Ukuran:** kecil sampai sedang. Templat Blade dicetak ke PDF.

**3. Surat balasan dari templat**
- **Apa:** surat penerimaan atau penolakan terisi otomatis dari data pengajuan, dengan nomor surat.
- **Kenapa:** admin mengetik surat yang sama berulang kali. Surat balasan juga langsung tersimpan sebagai arsip.
- **Ukuran:** kecil, memakai mekanisme yang sama dengan sertifikat.

**4. Pengingat di dashboard**
- **Apa:** daftar "perlu perhatian": magang berakhir 7 hari lagi, evaluasi belum diisi, logbook kosong 3 hari, peserta belum punya pembimbing.
- **Kenapa:** mengganti pengingat lewat WhatsApp.
- **Ukuran:** kecil. Cukup beberapa query di halaman ringkasan. Tidak perlu email; server internal belum tentu punya layanan email.

**5. Ekspor rekap ke Excel/CSV**
- **Apa:** unduh daftar peserta sesuai filter yang sedang aktif.
- **Kenapa:** BPS bekerja dengan tabel. Kepala dan staf akan memintanya untuk laporan tahunan.
- **Ukuran:** kecil. CSV bisa ditulis dengan fungsi bawaan PHP, tanpa paket tambahan.

**6. Cadangan basis data terjadwal + panduan pemulihan**
- **Apa:** salinan basis data dan folder PDF tiap malam, dan satu halaman panduan cara memulihkannya.
- **Kenapa:** sistem ini menyimpan arsip resmi. Setelah Anda selesai magang, tidak ada yang bisa memperbaiki jika data hilang.
- **Ukuran:** kecil. Satu skrip dan satu jadwal.

**7. Catatan siapa mengubah apa**
- **Apa:** kolom "dibuat oleh" dan "diubah oleh" pada peserta, surat, dan evaluasi.
- **Kenapa:** nilai dan arsip resmi harus bisa ditelusuri.
- **Ukuran:** kecil. Dua kolom per tabel, tanpa paket log.

**8. Garis waktu kapasitas**
- **Apa:** tampilan batang per peserta sepanjang bulan, sehingga terlihat kapan kantor penuh dan kapan kosong.
- **Kenapa:** membantu memutuskan terima atau tolak pengajuan baru.
- **Ukuran:** sedang. Kerjakan hanya jika yang lain selesai.

**9. Impor CSV peserta Maganghub**
- **Apa:** unggah daftar peserta satu angkatan sekaligus.
- **Kenapa:** berguna jika satu angkatan berisi lebih dari sepuluh orang. Tanyakan dulu ke mentor.
- **Ukuran:** sedang.

### B2. Jangan ditambah

| Ide | Alasan |
| :--- | :--- |
| Presensi atau absensi | Sudah dinyatakan di luar lingkup PRD; kantor punya mesin sendiri. Logbook bukan presensi. |
| Obrolan di dalam aplikasi | WhatsApp sudah dipakai dan tidak akan ditinggalkan. |
| Notifikasi WhatsApp/email otomatis | Butuh layanan luar dan internet; pengingat di dashboard cukup. |
| Aplikasi ponsel | Tampilan web yang menyesuaikan layar sudah cukup. |
| Pendaftaran publik | Bertentangan dengan ADR-002. |
| Dukungan banyak kantor BPS | Tidak ada yang meminta; menambah kerumitan di setiap tabel. |
| Poin, lencana, papan peringkat | Tidak menyelesaikan masalah yang ada di PRD. |
| Halaman depan dengan animasi berat | Sistem internal; satu halaman statis cukup. |

---

## Bagian C — Urutan pengerjaan yang disarankan

Sisa waktu sekitar 10 minggu sampai 29 Januari.

| Minggu | Pekerjaan |
| :-: | :--- |
| 1 | Tutup lubang keamanan. Selaraskan dokumen. Tanya mentor tiga hal di ringkasan. **Mulai kumpulkan logbook lama.** |
| 2–3 | B0 (ubah/hapus, status otomatis, kuota, admin). Modul logbook (B1.1). |
| 3–4 | Susun kategori dan beri label data. Ini pekerjaan paling lama; kerjakan paralel sejak minggu 1. |
| 5–6 | Latih dan bandingkan tiga model (A1). Pasang di FastAPI. |
| 6–7 | Sertifikat + transkrip (B1.2), surat balasan (B1.3). A2 dan A3. |
| 8 | Pengingat, ekspor, catatan perubahan (B1.4, B1.5, B1.7). |
| 9 | Coba pasang di server kantor. Cadangan terjadwal (B1.6). Uji bersama mentor. |
| 10 | Perbaikan dari uji coba, dokumentasi, serah terima. |

Bonus (A4, A5, B1.8, B1.9) hanya dikerjakan jika ada minggu yang selesai lebih cepat.

**Yang dikorbankan agar muat:** analisis sentimen lama, panel Filament, dan polesan halaman depan.

---

## Yang belum diketahui

- Apakah kampus mitra BPS Banjar mewajibkan logbook, dan dalam format apa.
- Berapa banyak logbook lama yang tersedia dan boleh dipakai.
- Apakah mentor setuju menambah logbook ke lingkup proyek.
- Spesifikasi server kantor (RAM, internet, email).
- Akurasi model belum bisa diperkirakan sebelum ada data berlabel.
