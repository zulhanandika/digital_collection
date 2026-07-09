<?php

/**
 * Logika inti plugin Koleksi Digital OPAC: penyimpanan setting, pembangun
 * query, pengambilan data, dan render HTML. Kelas ini plain (bukan namespace
 * SLiMS) dan di-require langsung oleh plugin serta halaman admin.
 */
class DigitalCollection
{
    const ORDERS = ['newest', 'oldest', 'title_asc', 'title_desc', 'random', 'custom'];

    const DEFAULT_SUBTITLE = 'Koleksi yang bisa Anda nikmati secara online melalui website PPATK.';

    const DEFAULTS = [
        'enabled'       => 1,
        'mode'          => 'grid',       // grid | carousel
        'order'         => 'newest',     // lihat ORDERS
        'custom_ids'    => [],           // array<int> — urutan kurasi
        'excluded_ids'  => [],           // array<int> — disembunyikan
        'limit_enabled' => 1,
        'limit'         => 10,
        'title'         => 'Koleksi Digital',
        'subtitle'      => self::DEFAULT_SUBTITLE,
    ];

    public static function settingsFile(): string
    {
        return dirname(__DIR__) . DIRECTORY_SEPARATOR . 'settings.json';
    }

    /** Normalisasi nilai apa pun menjadi array integer unik > 0. */
    public static function intList($val): array
    {
        if (is_string($val)) {
            $val = $val === '' ? [] : explode(',', $val);
        }
        if (!is_array($val)) {
            return [];
        }
        $ids = [];
        foreach ($val as $v) {
            $n = (int) trim((string) $v);
            if ($n > 0 && !in_array($n, $ids, true)) {
                $ids[] = $n;
            }
        }
        return $ids;
    }

    public static function normalize(array $s): array
    {
        $out = self::DEFAULTS;
        $out['enabled']       = !empty($s['enabled']) ? 1 : 0;
        $out['mode']          = (($s['mode'] ?? '') === 'carousel') ? 'carousel' : 'grid';
        $order                = $s['order'] ?? 'newest';
        $out['order']         = in_array($order, self::ORDERS, true) ? $order : 'newest';
        $out['custom_ids']    = self::intList($s['custom_ids'] ?? []);
        $out['excluded_ids']  = self::intList($s['excluded_ids'] ?? []);
        $out['limit_enabled'] = !empty($s['limit_enabled']) ? 1 : 0;
        $lim                  = (int) ($s['limit'] ?? 10);
        $out['limit']         = $lim >= 1 ? $lim : 10;
        $title                = trim((string) ($s['title'] ?? self::DEFAULTS['title']));
        $out['title']         = $title !== '' ? $title : self::DEFAULTS['title'];
        $out['subtitle']      = trim((string) ($s['subtitle'] ?? self::DEFAULT_SUBTITLE));
        return $out;
    }

    public static function getSettings(): array
    {
        $s = self::DEFAULTS;
        $file = self::settingsFile();
        if (is_file($file)) {
            $data = json_decode((string) @file_get_contents($file), true);
            if (is_array($data)) {
                $s = array_merge($s, $data);
            }
        }
        return self::normalize($s);
    }

    public static function saveSettings(array $data): array
    {
        $norm = self::normalize($data);
        @file_put_contents(
            self::settingsFile(),
            json_encode($norm, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
        );
        return $norm;
    }

    /**
     * Bangun SQL berdasarkan setting. Pure string builder (tanpa DB) agar
     * mudah diuji. Semua id sudah integer (via normalize/intList).
     * Mengembalikan '' bila mode custom tapi custom_ids kosong (himpunan pasti kosong).
     */
    public static function buildSql(array $s): string
    {
        $s = self::normalize($s);
        $where = ["ba.access_type = 'public'", 'b.opac_hide < 1'];
        $orderBy = 'b.input_date DESC';
        $limitSql = '';

        if ($s['order'] === 'custom') {
            if (empty($s['custom_ids'])) {
                return '';
            }
            $in = implode(',', $s['custom_ids']);
            $where[]  = "b.biblio_id IN ($in)";
            $orderBy  = "FIELD(b.biblio_id, $in)"; // urutan kurasi
            // batas jumlah diabaikan pada mode custom
        } else {
            if (!empty($s['excluded_ids'])) {
                $where[] = 'b.biblio_id NOT IN (' . implode(',', $s['excluded_ids']) . ')';
            }
            switch ($s['order']) {
                case 'oldest':     $orderBy = 'b.input_date ASC';  break;
                case 'title_asc':  $orderBy = 'b.title ASC';       break;
                case 'title_desc': $orderBy = 'b.title DESC';      break;
                case 'random':     $orderBy = 'RAND()';            break;
                case 'newest':
                default:           $orderBy = 'b.input_date DESC'; break;
            }
            if (!empty($s['limit_enabled'])) {
                $limitSql = ' LIMIT ' . (int) $s['limit'];
            }
        }

        return 'SELECT b.biblio_id, b.title, b.image, b.input_date'
             . ' FROM biblio AS b'
             . ' INNER JOIN biblio_attachment AS ba ON b.biblio_id = ba.biblio_id'
             . ' WHERE ' . implode(' AND ', $where)
             . ' GROUP BY b.biblio_id'
             . ' ORDER BY ' . $orderBy
             . $limitSql;
    }

    /** Jalankan query dan kembalikan baris. $db = mysqli ($dbs). */
    public static function getItems($db, array $s): array
    {
        $sql = self::buildSql($s);
        if ($sql === '') {
            return [];
        }
        $rows = [];
        $res = $db->query($sql);
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $rows[] = $row;
            }
        }
        return $rows;
    }

    /** Meniru getImagePath() bawaan (api/v1/helpers/Image.php). */
    public static function coverUrl($image): string
    {
        $image = urlencode($image ?? '');
        $images_loc = 'images/docs/' . $image;
        $info = pathinfo('images/docs/' . $image);
        if (isset($info['extension'])) {
            return './lib/minigalnano/createthumb.php?filename=' . urlencode($images_loc) . '&width=120';
        }
        return './lib/minigalnano/createthumb.php?filename=images/default/image.png&width=120';
    }

    private static function esc(string $v): string
    {
        return htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
    }

    /** Kartu meniru komponen slims-book tema default. $extraStyle = inline style opsional pada wrapper. */
    public static function renderCard(array $item, string $extraStyle = ''): string
    {
        $id    = (int) ($item['biblio_id'] ?? 0);
        $title = self::esc((string) ($item['title'] ?? ''));
        $cover = self::esc(self::coverUrl($item['image'] ?? ''));
        $style = $extraStyle !== '' ? ' style="' . self::esc($extraStyle) . '"' : '';
        return '<div class="w-48 pr-4 pb-4 dc-item"' . $style . '>'
             . '<a href="index.php?p=show_detail&id=' . $id . '" class="card border-0 hover:shadow cursor-pointer text-decoration-none h-full">'
             . '<div class="card-body">'
             . '<div class="card-image fit-height"><img src="' . $cover . '" class="img-fluid" loading="lazy"></div>'
             . '<div class="card-text mt-2 text-grey-darker" style="font-size:0.8rem;line-height:1.3;">' . $title . '</div>'
             . '</div></a></div>';
    }

    /** Section lengkap (judul + subjudul + grid/carousel + aset). '' bila kosong. */
    public static function renderSection(array $items, array $s): string
    {
        if (empty($items)) {
            return '';
        }
        $s = self::normalize($s);
        $title    = self::esc($s['title']);
        $subtitle = self::esc($s['subtitle']);

        $isCarousel = $s['mode'] === 'carousel';

        // Layout inti ditaruh inline agar carousel pasti mendatar walau
        // stylesheet (di-inject dalam body) tak sempat diterapkan browser.
        $itemStyle = $isCarousel ? 'flex:0 0 auto;width:12rem;' : '';
        $cards = '';
        foreach ($items as $it) {
            $cards .= self::renderCard($it, $itemStyle);
        }

        if ($isCarousel) {
            // Panah ganti-halaman MENGAPIT koleksi di kiri & kanan; track di
            // tengah menampung geser (scroll) horizontal. Layout inti inline
            // agar andal walau stylesheet tak sempat diterapkan.
            $navBtn = 'flex:0 0 auto;width:60px;height:60px;border:0;border-radius:50%;'
                    . 'background:#fff;box-shadow:0 2px 12px rgba(0,0,0,.25);font-size:38px;'
                    . 'line-height:1;cursor:pointer;color:#333;display:flex;align-items:center;'
                    . 'justify-content:center;';
            $trackStyle = 'flex:1 1 auto;min-width:0;display:flex;flex-wrap:nowrap;overflow-x:auto;'
                        . '-webkit-overflow-scrolling:touch;scroll-snap-type:x proximity;padding-bottom:8px;';
            $body = '<div class="dc-carousel" style="display:flex;align-items:center;gap:10px;">'
                  . '<button type="button" class="dc-nav dc-prev" aria-label="Sebelumnya" style="' . $navBtn . '">&lsaquo;</button>'
                  . '<div class="dc-track" tabindex="0" style="' . $trackStyle . '">' . $cards . '</div>'
                  . '<button type="button" class="dc-nav dc-next" aria-label="Berikutnya" style="' . $navBtn . '">&rsaquo;</button>'
                  . '</div>';
        } else {
            $body = '<div class="flex flex-wrap mt-4 collection dc-grid">' . $cards . '</div>';
        }

        $asset = self::esc((defined('SWB') ? SWB : './') . 'plugins/digital_collection/assets/');
        $subtitleHtml = $subtitle !== '' ? '<br><small class="subtitle-section">' . $subtitle . '</small>' : '';

        // Sematkan carousel.css sebagai <style> inline (bukan <link>) supaya
        // gaya tombol panah dsb. andal diterapkan; fallback ke <link> bila
        // berkas tak terbaca.
        $cssFile = __DIR__ . '/../assets/carousel.css';
        $css = @file_get_contents($cssFile);
        $out  = ($css !== false && $css !== '')
              ? '<style>' . $css . '</style>'
              : '<link rel="stylesheet" href="' . $asset . 'carousel.css">';
        $out .= '<section class="mt-5 container digital-collection-section">';
        $out .= '<h4 class="mb-4">' . $title . $subtitleHtml . '</h4>';
        $out .= $body;
        $out .= '</section>';
        if ($s['mode'] === 'carousel') {
            $out .= '<script src="' . $asset . 'carousel.js" defer></script>';
        }
        return "\n" . $out . "\n";
    }

    /** Daftar semua biblio digital publik untuk picker admin. */
    public static function listDigitalBiblios($db): array
    {
        $sql = 'SELECT b.biblio_id, b.title'
             . ' FROM biblio AS b'
             . ' INNER JOIN biblio_attachment AS ba ON b.biblio_id = ba.biblio_id'
             . " WHERE ba.access_type = 'public' AND b.opac_hide < 1"
             . ' GROUP BY b.biblio_id'
             . ' ORDER BY b.title ASC';
        $rows = [];
        $res = $db->query($sql);
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $rows[] = ['biblio_id' => (int) $row['biblio_id'], 'title' => (string) $row['title']];
            }
        }
        return $rows;
    }
}
