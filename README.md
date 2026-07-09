# Koleksi Digital OPAC

Plugin SLiMS yang menampilkan section "Koleksi Digital" (bibliografi dengan
lampiran publik) di homepage OPAC. Mendukung mode tampilan grid atau
carousel, beberapa pilihan urutan (termasuk kurasi manual/kustom), batas
jumlah item, pengecualian koleksi tertentu, serta judul/subjudul section
yang bisa diatur dari admin — tanpa mengubah file inti SLiMS.

Fitur ini sebelumnya diimplementasikan sebagai modifikasi langsung pada
`api/v1/controllers/BiblioController.php` dan template home OPAC (lihat
`DIGITAL_COLLECTIONS_FIX.md` dan `SOLUTION_FINAL.md` di root repo, kini
ditandai usang). Modifikasi tersebut sudah dikembalikan ke bawaan SLiMS;
seluruh perilaku kini hidup di plugin ini.

## Struktur

- `digital_collection.plugin.php` — bootstrap plugin: mendaftarkan menu
  admin dan hook injeksi homepage.
- `src/DigitalCollection.php` — logika inti (setting, query builder,
  pengambilan data, render HTML). Class plain PHP tanpa namespace, di-
  `require` langsung sehingga mudah diuji lewat CLI tanpa bootstrap SLiMS
  penuh.
- `pages/index.php` — halaman setting di admin (System → Koleksi Digital
  OPAC), dimuat sebagai fragmen AJAX oleh admin SLiMS.
- `assets/carousel.css`, `assets/carousel.js` — gaya dan interaksi mode
  carousel (panah, swipe/drag, navigasi keyboard).
- `assets/sortable.min.js` — SortableJS (drag-and-drop) untuk UI urutan
  kustom di admin.
- `tests/test_*.php` — test CLI (assert-based, tanpa framework) untuk
  setting, query builder, render, dan pengambilan item.
- `settings.json` — dibuat otomatis saat setting pertama kali disimpan.
  **Spesifik-instance, tidak di-commit** (lihat bagian Setting di bawah).

## Aktivasi

1. Masuk ke admin SLiMS → **System → Plugins**.
2. Cari **Koleksi Digital OPAC**, aktifkan.
3. Buka **System → Koleksi Digital OPAC** untuk mengatur perilaku section
   (lihat tabel Setting).

Selama plugin tidak aktif, section koleksi digital tidak muncul di homepage
OPAC sama sekali (hook tidak terdaftar).

## Setting

Disimpan sebagai JSON di `plugins/digital_collection/settings.json`
(dibuat/diperbarui oleh `DigitalCollection::saveSettings()`; dinormalisasi
lewat `DigitalCollection::normalize()` setiap kali dibaca/ditulis, sehingga
nilai yang tidak valid selalu jatuh kembali ke default).

| Key             | Label di admin              | Tipe                  | Default              | Keterangan |
|-----------------|------------------------------|------------------------|-----------------------|------------|
| `enabled`       | Tampilkan koleksi digital    | bool (0/1)             | `1`                  | `0` → section tidak dirender sama sekali. |
| `mode`          | Mode tampilan                | enum: `grid`, `carousel` | `grid`              | Nilai lain jatuh ke `grid`. |
| `order`         | Urutan                       | enum: `newest`, `oldest`, `title_asc`, `title_desc`, `random`, `custom` | `newest` | Nilai lain jatuh ke `newest`. |
| `custom_ids`    | (diisi via drag-and-drop)    | array&lt;int&gt; (CSV di form) | `[]`           | Urutan kurasi manual saat `order = custom`. Kosong → tidak ada item ditampilkan. |
| `excluded_ids`  | Sembunyikan koleksi tertentu | array&lt;int&gt; (checkbox) | `[]`             | Hanya berlaku pada mode otomatis (bukan `custom`). |
| `limit_enabled` | Batasi jumlah                | bool (0/1)             | `1`                  | Hanya berlaku pada mode otomatis. |
| `limit`         | Jumlah maksimal              | int ≥ 1                | `10`                 | Nilai < 1 jatuh ke `10`. Hanya berlaku pada mode otomatis. |
| `title`         | Judul section                | string                 | `Koleksi Digital`    | Kosong → jatuh ke default. |
| `subtitle`      | Subjudul section             | string                 | *(kalimat default lihat `DigitalCollection::DEFAULT_SUBTITLE`)* | Boleh dikosongkan (subjudul tidak dirender jika kosong). |

**Mode kustom (`order = custom`) mengabaikan `limit_enabled`/`limit` dan
`excluded_ids`.** Yang tampil hanya item yang dicentang di UI "Susun
koleksi", dalam urutan drag-and-drop yang tersimpan di `custom_ids`.

## Cara kerja injeksi ke homepage

Plugin mendaftarkan callback pada hook `Plugins::CONTENT_BEFORE_LOAD` (pola
yang sama dipakai plugin `popup_announcement`), berjalan hanya di halaman
home OPAC — dilewati bila query string membawa `p`, `keywords`, `id`, atau
`search` (halaman non-home).

Alurnya:

1. Ambil setting via `DigitalCollection::getSettings()`; keluar bila
   `enabled` = 0.
2. Ambil item via `DigitalCollection::getItems($dbs, $settings)` (query
   mysqli langsung terhadap `$dbs` global, mengikuti konvensi SLiMS).
3. Render HTML section via `DigitalCollection::renderSection()`; keluar
   bila tidak ada item.
4. Suntikkan HTML ke halaman yang sudah dirender lewat **output
   buffering** (`ob_start()` dengan callback), independen dari
   `$opac->js`/tema aktif. Titik sisip dicari dengan urutan prioritas:
   1. **Anchor utama:** setelah `</section>` penutup section "Koleksi
      Terbaru" bawaan (dicari lewat penanda `api/biblio/latest` di markup,
      lalu `</section>` berikutnya).
   2. **Fallback 1:** sebelum `<footer class="py-4 bg-grey-darkest...">`
      tema aktif, jika anchor utama tidak ditemukan.
   3. **Fallback 2:** sebelum `</body>`, jika kedua penanda di atas tidak
      ditemukan.
   4. Jika halaman bukan dokumen HTML (tidak ada penanda di atas sama
      sekali), halaman dikembalikan apa adanya (tidak ada perubahan).

## SortableJS (vendored)

`assets/sortable.min.js` berisi **SortableJS 1.15.3** (lisensi MIT),
di-vendor langsung ke repo (tidak diambil dari CDN) supaya admin tetap
berfungsi tanpa akses internet, konsisten dengan cara SLiMS mem-vendor
library front-end lain di `lib/`.

Bila suatu saat perlu di-vendor ulang atau diperbarui versinya, unduh
manual build UMD-nya, misalnya:

```bash
curl -L -o plugins/digital_collection/assets/sortable.min.js \
  https://cdn.jsdelivr.net/npm/sortablejs@1.15.3/Sortable.min.js
```

Verifikasi baris pertama file hasil unduhan memuat komentar versi/lisensi
(`/*! Sortable 1.15.3 - MIT | ... */`) sebelum di-commit.

## Test CLI

Test murni PHP (assert-based, tanpa framework/DB nyata untuk
`test_settings`/`test_buildsql`/`test_render`; `test_getitems` memakai
mysqli stub) bisa dijalankan langsung dari command line:

```bash
for t in settings buildsql render getitems; do
  "/c/xampp/php/php.exe" -d zend.assertions=1 -d assert.exception=1 \
    "plugins/digital_collection/tests/test_$t.php"
done
```

`test_settings.php` membackup dan mengembalikan `settings.json` yang ada
sebelum/selama test berjalan, sehingga menjalankan test tidak meninggalkan
`settings.json` baru di direktori plugin.
