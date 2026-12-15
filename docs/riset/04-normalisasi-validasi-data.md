# Riset 04: Normalisasi & Validasi Data Indonesia

Prinsip yang dipakai: **normalisasi dulu, baru validasi**, dan selalu di server. Frontend memakai fungsi yang sama (port TypeScript di `resources/js/lib/phone.ts`) hanya untuk umpan balik instan.

## 1. Nomor HP / WhatsApp

### Aturan (`App\Support\PhoneNumber::normalize`)
1. Hapus semua karakter selain digit dan `+` di depan (spasi, `-`, `.`, `(`, `)`).
2. Awalan `+62` → `0`.
3. Awalan `62` → `0`.
4. Awalan `8` (tanpa 0) → `08`.
5. Validasi hasil: `^08[1-9][0-9]{7,10}$`, yaitu total **10–13 digit**, sesuai panjang nomor seluler Indonesia.

### Contoh

| Input pengguna | Hasil | Valid? |
|---|---|---|
| `081234567890` | `081234567890` | ✅ |
| `+62 812-3456-7890` | `081234567890` | ✅ |
| `6281234567890` | `081234567890` | ✅ |
| `81234567890` | `081234567890` | ✅ |
| `(0812) 3456 7890` | `081234567890` | ✅ |
| `+6208123456789` | `008123456789` | ❌ (format ganda) |
| `0274123456` (telepon rumah) | `0274123456` | ❌ (bukan seluler, karena tidak diawali `08`) |
| `0812345` | `0812345` | ❌ (terlalu pendek) |

### Pemakaian
- Disimpan: `08…`. Unique di `users.phone`.
- Login dan pencarian admin: input dinormalisasi dulu lalu dicocokkan.
- Link WhatsApp: `08…` diubah ke `https://wa.me/628…`.
- Overview meminta nomor "WhatsApp aktif". Keaktifan WA **tidak bisa diverifikasi** tanpa layanan WhatsApp Business API/OTP. Ini masuk backlog. Saat ini cukup ditegaskan lewat teks bantu.

## 2. Email
1. Trim spasi, lalu ubah ke **lowercase**.
2. Validasi `email:rfc` (tanpa `dns`, karena cek DNS bisa gagal di shared hosting dan memperlambat register).
3. Maksimal 191 karakter, unique.

Catatan: Gmail mengabaikan titik (`b.udi@gmail.com` = `budi@gmail.com`), tetapi aturan ini **tidak** dinormalisasi karena tidak berlaku untuk semua provider.

## 3. Nama
- Trim, ubah spasi beruntun menjadi satu spasi.
- Karakter yang diizinkan: huruf (termasuk huruf beraksen, `\pL`), spasi, `'`, `.`, `,`, `-`. Panjang 3–100.
- **Huruf besar/kecil tidak diubah otomatis.** Banyak nama Indonesia ditulis bebas, dan pemaksaan Title Case bisa merusak nama seperti "M. Rizky" atau "Ni Luh". Untuk keseragaman, export bisa menyediakan versi UPPERCASE bila diminta.

## 4. NIK (Nomor Induk Kependudukan)

### Struktur 16 digit
```
PP KK CC DDMMYY SSSS
│  │  │  │      └─ nomor urut
│  │  │  └──────── tanggal lahir (perempuan: DD + 40)
│  │  └─────────── kode kecamatan
│  └────────────── kode kabupaten/kota
└───────────────── kode provinsi (11–9x)
```

### Validasi
| Jenis | Aturan | Sifat |
|---|---|---|
| Format | Tepat 16 digit angka (spasi/titik yang ditempel dihapus dulu) | **Wajib** (memblokir) |
| Unique | Tidak boleh sama dengan pendaftaran lain | **Wajib** |
| Provinsi | Dua digit pertama ≥ 11 | Peringatan |
| Tanggal | Digit 7–8 adalah 01–31 atau 41–71, digit 9–10 adalah 01–12 | Peringatan |
| Cocok dengan tanggal lahir | DD (−40 jika perempuan), MM, dan YY sama dengan tanggal lahir yang diisi | Peringatan (K-18) |
| Cocok dengan jenis kelamin | DD > 40 ⇔ Perempuan | Peringatan |

Peringatan ditampilkan ke peserta di langkah "Periksa & Kirim" ("Sepertinya NIK tidak sesuai dengan tanggal lahir. Mohon cek kembali.") dan ke admin di halaman detail. Peringatan tidak memblokir pengiriman.

## 5. Angka fisik

| Field | Rentang | Alasan |
|---|---|---|
| Tinggi badan | 100–220 cm, bulat | Menangkap salah ketik (misalnya `1650` atau `16,5`) |
| Berat badan | 30–150 kg, 1 desimal | Sama |
| Mata minus/silinder/plus | 0–20, kelipatan 0,25 | Lensa diresepkan dalam kelipatan 0,25 dioptri |

Input desimal menerima koma **atau** titik (`1,5` dan `1.5`), lalu dinormalisasi ke titik sebelum dikirim.

## 6. Teks bebas (detail alamat, asal sekolah, keterangan)
- Trim + ubah spasi beruntun jadi satu. Sejak Revisi 1, detail alamat berupa satu baris (jalan, dusun, nomor rumah), karena desa sampai provinsi dipilih dari dropdown (K-29, [riset/06](06-data-wilayah.md)).
- Batas panjang: detail alamat 200, asal sekolah 150, keterangan 255.

## 7. Angka identitas lain (Revisi 1)
- **Nomor BPJS Kesehatan**: spasi, titik, dan strip dibuang, lalu wajib tepat **13 digit** (`0001 2345-67890` → `0001234567890`). Disimpan sebagai teks supaya angka 0 di depan tidak hilang.
- **RT/RW**: hanya angka, maks. 3 digit, lalu dibuat 3 digit (`3` → `003`, `0` → `000`), sesuai penulisan di KTP.
- Tidak ada HTML yang dirender. React meng-escape output, dan di Excel diberi perlindungan formula injection (lihat riset/02).
