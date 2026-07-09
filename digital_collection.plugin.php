<?php
/**
 * Plugin Name: Koleksi Digital OPAC
 * Plugin URI: -
 * Description: Menampilkan koleksi digital (lampiran publik) di homepage OPAC. Mode grid/carousel, urutan (termasuk kurasi kustom), batas jumlah, pengecualian, serta judul/subjudul diatur dari admin.
 * Version: 1.0.0
 * Author: Zulhan Andika
 * Author URI: -
 */

use SLiMS\Plugins;

require_once __DIR__ . '/src/DigitalCollection.php';

$plugin = Plugins::getInstance();

// Halaman setting di bawah modul System.
$plugin->registerMenu('system', __('Koleksi Digital OPAC'), __DIR__ . '/pages/index.php');

// Injeksi section ke homepage OPAC. Memakai output buffering (pola
// popup_announcement) agar independen dari $opac->js dan tema aktif.
$plugin->register(Plugins::CONTENT_BEFORE_LOAD, function ($opac) {
    // Hanya halaman home: tanpa `p`, tanpa pencarian, tanpa detail id.
    if (!empty($_GET['p']) || !empty($_GET['keywords']) || !empty($_GET['id']) || !empty($_GET['search'])) {
        return;
    }

    $settings = DigitalCollection::getSettings();
    if (empty($settings['enabled'])) {
        return;
    }

    global $dbs;
    $items = DigitalCollection::getItems($dbs, $settings);
    $html = DigitalCollection::renderSection($items, $settings);
    if ($html === '') {
        return;
    }

    ob_start(function ($page) use ($html) {
        if (!is_string($page) || $page === '') {
            return $page;
        }
        // 1) Setelah section "Koleksi Terbaru" (anchor endpoint bawaan).
        $anchor = 'api/biblio/latest';
        $pos = stripos($page, $anchor);
        if ($pos !== false) {
            $secEnd = stripos($page, '</section>', $pos);
            if ($secEnd !== false) {
                $at = $secEnd + strlen('</section>');
                return substr($page, 0, $at) . $html . substr($page, $at);
            }
        }
        // 2) Fallback: sebelum footer tema.
        $footPos = stripos($page, '<footer class="py-4 bg-grey-darkest');
        if ($footPos !== false) {
            return substr($page, 0, $footPos) . $html . substr($page, $footPos);
        }
        // 3) Fallback: sebelum </body>.
        $bodyPos = stripos($page, '</body>');
        if ($bodyPos !== false) {
            return substr($page, 0, $bodyPos) . $html . substr($page, $bodyPos);
        }
        return $page; // bukan dokumen HTML — biarkan
    });
});
