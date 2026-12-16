# Modul 3: Formulir Pendaftaran (`/form`)

## Ringkasan

Formulir terdiri dari 4 langkah dengan stepper di atas:

1. **Data Pribadi**
2. **Fisik**
3. **Berkas** (detail upload di [04-berkas.md](04-berkas.md))
4. **Periksa & Kirim**

Setelah dikirim, `/form` menampilkan **Ruang Tunggu**.

Syarat utama dari Overview:
- Refresh halaman **tidak** membuat isian hilang atau kembali ke awal.
- Login di perangkat lain melanjutkan dari posisi terakhir.
- Setelah dikirim, data tidak bisa diedit (K-09).

## Langkah 1: Data Pribadi

| Field | Input | Validasi ketat (saat "Lanjut") | Catatan |
|---|---|---|---|
| Nama lengkap | teks, **read-only** | — | Dari `users.name` |
| Nomor WhatsApp | teks, **read-only** | — | Dari `users.phone` |
| Email | teks, **read-only** | — | Dari `users.email` |
| Kode referral | teks, **read-only** | — | Dari `users.referral_id`, tampil "KODE (Nama)" (K-36). Dikirim sebagai `options.referral` |
| NIK | teks numerik (`inputmode="numeric"`), selain angka langsung dibuang, penghitung `n/16` | wajib, tepat 16 digit, belum dipakai pendaftaran terkirim (K-23) | Peringatan lunak jika tidak cocok dengan tanggal lahir/jenis kelamin (K-18), dihitung langsung di browser (`lib/nik.ts`) |
| Tempat lahir | teks | wajib, maks. 100, hanya huruf dan `. , ' ( ) -` | Trim, spasi ganda jadi satu |
| Tanggal lahir | 3 pilihan: tanggal, bulan (nama bulan), tahun (K-24) | wajib, format `Y-m-d`, setelah 1940, sebelum hari ini | Usia ditampilkan di bawah field. Batas usia menunggu Q-01 |
| Jenis kelamin | tombol pilihan besar (radio group) Laki-laki / Perempuan | wajib | — |
| Pendidikan terakhir | select | wajib, salah satu enum `Education` | SMA/MA, SMK, D1, D2, D3, D4, S1, S2 (K-30, SD dan SMP dihapus di Revisi 1) |
| Asal sekolah/kampus | teks | wajib, 3–150 karakter | Teks bebas (K-32). Contoh di placeholder: "SMK Negeri 1 Magelang" |
| Alamat sesuai KTP | 4 dropdown wilayah + RT + RW + detail (lihat di bawah) | semua wajib | K-29 |
| Alamat domisili | checkbox "Sama dengan alamat KTP", lalu isian yang sama seperti alamat KTP jika tidak dicentang | wajib jika checkbox tidak dicentang | Jika dicentang, seluruh bagian alamat KTP disalin ke domisili saat kirim |

Di bawah field read-only ada info kecil: "Data akun dan kode referral diisi saat membuat akun dan tidak bisa diubah di sini. Jika ada yang salah, hubungi admin." Admin bisa mengubah referral dari detail pendaftar (K-37).

### Alamat (KTP dan domisili)

Setiap alamat terdiri dari 7 bagian dengan prefix `ktp_` atau `domicile_`. Data wilayah dari Laravolt Indonesia, lihat [riset/06](../../riset/06-data-wilayah.md).

| Bagian | Kolom | Input | Validasi ketat |
|---|---|---|---|
| Provinsi | `*_province_code` | combobox dengan kolom cari (K-33) | wajib, ada di `indonesia_provinces` |
| Kabupaten/Kota | `*_city_code` | combobox, aktif setelah provinsi dipilih | wajib, ada dan milik provinsi yang dipilih |
| Kecamatan | `*_district_code` | combobox | wajib, ada dan milik kab/kota yang dipilih |
| Desa/Kelurahan | `*_village_code` | combobox | wajib, ada dan milik kecamatan yang dipilih |
| RT | `*_rt` | angka, maks. 3 digit | wajib. Disimpan 3 digit (`3` → `003`, tulis `0` jika tidak ada) |
| RW | `*_rw` | angka, maks. 3 digit | sama dengan RT |
| Jalan, dusun, nomor rumah | `*_address` | teks satu baris | wajib, 5–200 karakter |

- Mengganti provinsi mengosongkan kab/kota, kecamatan, dan desa di bawahnya (begitu juga untuk tingkat lain).
- Daftar wilayah diambil dari `GET /form/wilayah/{kode?}` saat dropdown dibutuhkan, lalu disimpan di cache browser. Nama yang sudah terpilih dikirim server lewat `options.regionNames`, sehingga isian langsung tampil setelah refresh.
- Di layar ≥ 640 px, RT dan RW berdampingan dengan kolom detail. Di HP, RT dan RW berdampingan dan detail di baris bawahnya.
- Ringkasan (langkah 4, ruang tunggu, dan detail admin) menampilkan alamat dalam 3 baris: `Jl. Melati No. 12, RT 003/RW 012`, `Deyangan, Kec. Mertoyudan`, `Kabupaten Magelang, Jawa Tengah`.

## Langkah 2: Fisik

| Field | Input | Validasi ketat |
|---|---|---|
| Tinggi badan (cm) | angka | wajib, bilangan bulat 100–220 |
| Berat badan (kg) | angka | wajib, 30–150, maks. 1 desimal |
| Bekas luka, tato, atau tindik? | Ya/Tidak + keterangan jika Ya | wajib. **Keterangan wajib** jika Ya (maks. 255) |
| Keloid? | Ya/Tidak (+ keterangan opsional) | wajib |
| Skoliosis, kaki X, atau kaki O? | Ya/Tidak + keterangan jika Ya | wajib. **Keterangan wajib** jika Ya |
| Riwayat patah tulang? | Ya/Tidak (+ keterangan opsional) | wajib |
| Kondisi mata | Toggle "Memakai kacamata/lensa atau punya kelainan mata?". Jika Ya, muncul 3 angka: **Minus**, **Silinder**, **Plus** | Masing-masing 0–20, kelipatan 0,25. Jika toggle Ya, minimal satu nilai > 0 |
| Penyakit berat/menular? | Ya/Tidak (+ keterangan opsional) | wajib |
| Riwayat asma/TBC? | Ya/Tidak (+ keterangan opsional) | wajib |

Ya/Tidak memakai **segmented button** besar (bukan checkbox), supaya jawaban "Tidak" tercatat eksplisit dan tidak tertukar dengan "belum diisi". Ini sesuai maksud Overview "buat 1 check saja": satu pertanyaan per kelompok kondisi.

## Langkah 3: Berkas

Lima slot upload (KTP, KK, Akta Kelahiran, BPJS, Ijazah). Di kartu BPJS ada isian **Nomor kartu BPJS Kesehatan** (`bpjs_number`, K-31): hanya angka, penghitung `n/13`, wajib tepat 13 digit. Spasi, titik, dan strip dibuang otomatis.

"Lanjut" (`POST /form/langkah/3`) mengecek nomor BPJS dan kelima berkas sekaligus, sehingga kedua error bisa muncul bersamaan. Detail upload di [04-berkas.md](04-berkas.md).

## Langkah 4: Periksa & Kirim

- Menampilkan **seluruh** isian langkah 1–3 dalam bentuk ringkasan read-only, dikelompokkan per langkah, dengan thumbnail berkas (PDF ditampilkan sebagai ikon + nama file). Kelompok Berkas diawali nomor BPJS Kesehatan.
- Tiap kelompok punya tombol **"Ubah"** yang kembali ke langkah terkait.
- Peringatan lunak (misalnya NIK tidak cocok dengan tanggal lahir) ditampilkan di sini dengan warna kuning.
- Dua checkbox wajib:
  1. "Saya menyatakan data dan berkas yang saya isi **benar** dan dapat dipertanggungjawabkan."
  2. "Saya **menyetujui** data pribadi saya diproses oleh LPK Saitama untuk keperluan seleksi program ini sesuai [Kebijakan Privasi]." (persetujuan UU PDP)
- Tombol **"Kirim Pendaftaran"** membuka dialog konfirmasi: "Setelah dikirim, data tidak bisa diubah lagi. Lanjutkan?"
- Server (`POST /form/kirim`):
  1. Kunci baris (`lockForUpdate`) untuk mencegah klik ganda.
  2. Validasi ketat langkah 1 + 2 + nomor BPJS, pastikan 5 berkas ada.
  3. Jika gagal, kembalikan error dan arahkan ke langkah pertama yang bermasalah.
  4. Jika lolos: jika domisili sama dengan KTP, salin ketujuh bagian alamat KTP ke kolom domisili. Lalu `status = submitted`, isi `submitted_at`, `consent_at`, `status_changed_at`, dan tulis `application_status_logs`.

## Ruang Tunggu (setelah kirim)

`/form` merender komponen `WaitingRoom`, bukan stepper:

- Ilustrasi + judul sesuai status:
  - `submitted`: "Pendaftaran kamu sudah kami terima. Tim kami sedang memeriksa data dan berkasmu."
  - `in_review`: "Pendaftaran kamu sedang diproses."
  - `selection`: "Kamu masuk ke tahap seleksi". Di bawahnya ada kotak tempat, tanggal, waktu, dan keterangan seleksi (K-46, [modul 7](07-seleksi.md#halaman-peserta))
  - `accepted`: "Selamat! Kamu dinyatakan diterima. Tim kami akan menghubungimu lewat WhatsApp."
  - `rejected`: "Mohon maaf, pendaftaran kamu belum dapat kami terima." (bahasa halus, tanpa alasan, karena alasan tidak disimpan di K-08)
- Tanggal kirim dan nomor pendaftaran (`PG-` + 8 karakter terakhir ULID, misalnya `PG-7QX2M4KD`).
- Tombol "Lihat data yang dikirim": ringkasan read-only yang sama dengan langkah 4.
- Tombol WhatsApp admin (Q-05), dengan pesan pembuka berisi nama dan nomor pendaftaran.
- Semua endpoint ubah data mengembalikan 403 jika status bukan `draft` (policy `ApplicationPolicy::update`).

## Autosave & melanjutkan

### Mekanisme

```mermaid
sequenceDiagram
    participant U as Input field
    participant H as useAutosave (React)
    participant LS as localStorage
    participant S as Server

    U->>H: perubahan nilai
    H->>LS: simpan "pending" {field: nilai, ts}
    H->>H: debounce 1000 ms
    H->>S: PATCH /form/draft {field yang berubah}
    alt sukses
        S-->>H: 200 {saved_at}
        H->>LS: hapus pending
        H-->>U: indikator "Tersimpan · 10:32"
    else gagal/offline
        H-->>U: indikator "Belum tersimpan, mencoba lagi…"
        H->>H: retry (backoff 2s, 5s, 10s, lalu saat event 'online')
    end
```

- **Server adalah sumber kebenaran.** Saat `/form` dibuka, controller mengirim props `application` (semua field draft), `documents`, dan `current_step`.
- **`localStorage` hanya penampung sementara** untuk perubahan yang belum terkirim, dengan kunci per user `pg:draft:{user_id}`. Saat halaman dibuka, jika ada data pending yang lebih baru dari `updated_at` server, data itu dikirim ulang lalu dihapus dari localStorage.
- `PATCH /form/draft` memakai **validasi longgar** (`ApplicationRules::draft`): setiap field `nullable` + tipe/panjang (misalnya NIK hanya digit dan maks. 16, tinggi bilangan bulat). Validasi dijalankan **per field**: nilai yang salah tipe ditolak, field lain tetap tersimpan. Respons: `{ saved_at, rejected: { field: pesan } }`. Field di luar formulir (`status`, `current_step`, `user_id`) diabaikan.
- Sebelum divalidasi, input dirapikan oleh `ApplicationInput::normalize`: NIK dan nomor BPJS dibuang spasi/titik/strip, RT/RW dibuat 3 digit, teks satu baris (termasuk detail alamat dan asal sekolah) di-*squish*, desimal boleh pakai koma (`55,5` → `55.5`).
- Kode wilayah di autosave hanya dicek formatnya (2/4/6/10 digit). Kecocokan dengan tabel wilayah dan induknya dicek saat "Lanjut" dan "Kirim".
- Autosave juga terjadi sebelum "Lanjut"/"Kirim" (ditunggu), saat pindah langkah, dan saat tab disembunyikan/ditutup (`visibilitychange`/`pagehide` → `fetch` dengan `keepalive: true`). `navigator.sendBeacon` tidak dipakai karena tidak bisa mengirim header CSRF.
- Respons 401/419 (sesi habis): indikator "Sesi berakhir, masuk lagi", isian tetap aman di localStorage. Respons 403 (sudah dikirim dari perangkat lain): halaman dimuat ulang dan menampilkan ruang tunggu.
- Rate limit: `PATCH /form/draft` 120 request/menit, `POST /form/kirim` 10 request/menit.
- `current_step` diperbarui ketika validasi ketat sebuah langkah lolos. Saat membuka `/form`, peserta langsung masuk ke `current_step`. Peserta boleh klik langkah sebelumnya di stepper, tetapi tidak bisa melompat melewati langkah yang belum lolos.

### Dua perangkat bersamaan

Strategi: **last write wins per field**. Karena autosave hanya mengirim field yang berubah, konflik nyata jarang terjadi. Saat tab kembali aktif (`visibilitychange` → visible), draft dimuat ulang dari server (`router.reload({ only: ['application','documents'] })`) supaya tampilan sinkron.

## Komponen

### Backend

| Kelas | Tugas |
|---|---|
| `Participant\FormController@show` | `GET /form`. Membuat draft jika belum ada, lalu render props dari `ApplicationPresenter` |
| `Participant\DraftController` | `PATCH /form/draft`, autosave per field |
| `Participant\StepController` | `POST /form/langkah/{1,2,3}`, validasi ketat satu langkah lalu menaikkan `current_step` |
| `Participant\SubmitController` | `POST /form/kirim`, kunci baris, validasi total, ubah status, tulis log |
| `Participant\RegionController` | `GET /form/wilayah/{kode?}`, daftar wilayah untuk dropdown (JSON, cache 24 jam) |
| `Support\Region` | Mengambil daftar anak wilayah dari tabel Laravolt (dengan cache) dan memformat nama |
| `Support\AddressFormatter` | Menyusun "detail, RT 001/RW 002" untuk export |
| `ApplicationPolicy` | `update`: hanya pemilik dan hanya saat `draft` (403 dengan pesan jika sudah dikirim) |
| `Support\ApplicationRules` | Aturan validasi longgar (`draft`) dan ketat (`personal`, `physical`, `documents`) + pesan bahasa Indonesia |
| `Support\ApplicationInput` | Merapikan input sebelum validasi |
| `Support\NikInspector` | Peringatan lunak NIK (dipakai juga di dashboard admin, Fase 5) |
| `Presenters\ApplicationPresenter` | Application → props: nilai isian (teks kosong `''`, Ya/Tidak `bool\|null`, desimal dengan koma), status berkas, opsi dropdown, dan `regionNames` (kode → nama wilayah yang sudah dipilih) |

### Frontend

| Komponen | Tugas |
|---|---|
| `pages/form/index.tsx` | Memilih `FormWizard` (draft) atau `WaitingRoom` (sudah dikirim). `FormWizard` memegang state isian, langkah aktif, error, dan autosave |
| `Stepper` | Indikator 4 langkah, aman di layar 360 px. Langkah yang sudah terbuka bisa diklik |
| `StepPersonal`, `StepPhysical`, `StepDocuments`, `StepReview` | Isi tiap langkah |
| `ApplicationSummary` | Ringkasan read-only (langkah 4 dengan tombol "Ubah", ruang tunggu tanpa tombol). Termasuk baris "Kode referral". Label dan nilai berdampingan jika kotaknya ≥ 32rem (container query `@lg`), selain itu label di atas nilai, supaya email panjang tidak melebarkan kolom di dashboard 1024 px |
| `YesNoField` | Segmented Ya/Tidak + kolom keterangan jika "Ya" |
| `EyeField` | Toggle + 3 input angka (minus, silinder, plus) |
| `BirthDateField` | 3 select native: tanggal, bulan, tahun |
| `AddressFields` | 4 dropdown wilayah + RT + RW + detail, dipakai untuk alamat KTP dan domisili |
| `RegionCombobox` | Dropdown dengan kolom cari (Popover + `cmdk`). Menampilkan status memuat, gagal + "Coba lagi", dan "tidak ditemukan". Di HP keyboard tidak langsung muncul saat dibuka |
| `lib/regions.ts` | `useRegions(kodeInduk)`: mengambil daftar wilayah sekali per kode, dengan cache di memori |
| `AutosaveIndicator` | "Menyimpan…", "Tersimpan otomatis · jam", "Belum tersimpan, mencoba lagi…", "Tidak ada internet", "Sesi berakhir" |
| `hooks/use-autosave.ts` | Debounce, antrean pending + localStorage, retry, keepalive saat keluar |
| `lib/nik.ts`, `lib/application-form.ts` | Cermin `NikInspector`; daftar field per langkah dan teks pertanyaan fisik |

"Lanjut" dan "Kirim" memakai `router.post` Inertia (error validasi kembali sebagai props `errors`). Autosave memakai `fetch` biasa dengan header `X-XSRF-TOKEN`, supaya tidak memicu navigasi Inertia.

## Aksesibilitas & UX

- Setiap field punya `<label>` dan pesan error di bawah field (bahasa Indonesia, spesifik, misalnya "NIK harus 16 digit angka").
- Saat "Lanjut" gagal, fokus pindah ke field error pertama dan halaman scroll ke sana.
- Input angka memakai `inputmode` yang sesuai, supaya keyboard numerik muncul di HP.
- Tombol utama berukuran minimal tinggi 44 px dan menempel di bawah layar pada mobile.

## Tes

Semua tes di bawah sudah ada dan hijau (`tests/Feature/Form/*`, `tests/Unit/NikInspectorTest.php`, `tests/Unit/ApplicationStatusTest.php`):

- Membuka `/form` membuat satu draft (tidak ganda jika dibuka berulang).
- Autosave menyimpan sebagian field. Refresh halaman mengembalikan nilai dan langkah yang sama.
- Login dari "perangkat lain" (session baru) melihat draft yang sama.
- Autosave menolak nilai salah tipe per field, menerima desimal dengan koma, mengabaikan field di luar formulir.
- NIK draft yang belum lengkap tidak bentrok; NIK milik pendaftaran terkirim ditolak.
- "Lanjut" di langkah 1 dengan NIK 15 digit ditolak. Dengan 16 digit diterima dan `current_step` menjadi 2.
- Domisili wajib lengkap jika tidak sama dengan KTP, dan dikosongkan jika dicentang "sama". Tanggal lahir masa depan dan tempat lahir berangka ditolak.
- Kode wilayah yang tidak nyambung (misalnya kecamatan dari kab/kota lain) ditolak. RT/RW lebih dari 3 digit ditolak, `0` disimpan sebagai `000`.
- Asal sekolah wajib. Pendidikan SD/SMP ditolak.
- Autosave merapikan alamat, asal sekolah, dan nomor BPJS, serta menolak kode wilayah dan nomor BPJS yang formatnya salah.
- `GET /form/wilayah` mengembalikan provinsi terurut dengan nama yang sudah diformat, anak dari kode 2/4/6 digit, 404 untuk panjang kode lain, 401 untuk tamu, dan 403 untuk admin (`tests/Feature/Form/RegionTest.php`, `tests/Unit/RegionNameTest.php`).
- Keterangan luka/tato/tindik dan skoliosis/kaki X-O wajib jika "Ya". Pertanyaan Ya/Tidak yang belum dijawab ditolak.
- Kondisi mata "Ya" wajib minimal satu nilai, kelipatan 0,25.
- Langkah 3 butuh 5 berkas dan nomor BPJS 13 digit. Kembali ke langkah sebelumnya tidak menurunkan `current_step`.
- Kirim tanpa 5 berkas, tanpa nomor BPJS, atau tanpa centang persetujuan ditolak. Kirim lengkap mengubah status menjadi `submitted`, menyalin alamat KTP ke domisili jika "sama", dan menulis log. Domisili yang berbeda tetap tersimpan apa adanya.
- Setelah kirim, `PATCH /form/draft` dan `POST /form/langkah/*` mengembalikan 403. Kirim dua kali hanya menghasilkan satu log.
- NIK yang sudah dikirim pendaftar lain tidak bisa dikirim lagi.
- Upload dan hapus berkas setelah kirim mengembalikan 403 (`tests/Feature/Form/DocumentTest.php`).
