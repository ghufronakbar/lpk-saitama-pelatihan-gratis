@Overview.md

# Aturan kerja

1. **Kerjakan di lokal dahulu.** Tidak ada staging: setelah beres di lokal, perubahan langsung naik ke production.
2. **Perlakukan data di production sebagai data asli.** Jangan menghapus, mengosongkan, atau mengisi data palsu di sana.
3. **Jika migrasi bentrok dengan data yang sudah ada, tanyakan dahulu, baru eksekusi.** Contohnya kolom yang diubah menjadi required, unik, berganti tipe, atau dihapus. Jika perlu backfill, laporkan berapa baris yang terdampak dan pilihan nilainya, lalu tunggu jawaban.

Cara deploy dan aturan migrasi lengkap: [docs/teknis/05-deploy.md](docs/teknis/05-deploy.md). Kondisi server: [docs/teknis/03-infra-cpanel.md](docs/teknis/03-infra-cpanel.md).
