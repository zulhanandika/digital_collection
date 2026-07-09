<?php
require __DIR__ . '/../src/DigitalCollection.php';

// Buang blok <style> (CSS di-inline) agar asersi pada markup tidak terganggu
// oleh nama-nama kelas yang muncul di dalam CSS.
function dc_markup($html) { return preg_replace('#<style>.*?</style>#s', '', $html); }

// kosong -> ''
assert(DigitalCollection::renderSection([], DigitalCollection::DEFAULTS) === '');

$items = [
    ['biblio_id' => 12, 'title' => 'Buku <A> & "B"', 'image' => 'cover.jpg'],
    ['biblio_id' => 34, 'title' => 'Judul Dua', 'image' => ''],
];

// grid
$gridFull = DigitalCollection::renderSection($items, ['mode' => 'grid', 'title' => 'Koleksi Digital', 'subtitle' => 'Sub'] + DigitalCollection::DEFAULTS);
assert(strpos($gridFull, '<style>') !== false);                  // css disematkan inline
assert(strpos($gridFull, '.dc-track') !== false);                // isi carousel.css ikut inline
assert(strpos($gridFull, 'font-size: 0.8rem') !== false);        // judul kartu dikecilkan
$grid = dc_markup($gridFull);
assert(strpos($grid, 'dc-grid') !== false);
assert(strpos($grid, 'dc-carousel') === false);
assert(substr_count($grid, 'dc-item') === 2);                    // dua kartu
assert(substr_count($grid, 'font-size:0.8rem') === 2);           // judul dikecilkan inline per kartu
assert(strpos($grid, 'index.php?p=show_detail&id=12') !== false);
assert(strpos($grid, 'Buku &lt;A&gt; &amp; &quot;B&quot;') !== false); // judul di-escape
assert(strpos($grid, 'images/default/image.png') !== false);     // fallback cover item ke-2
assert(strpos($grid, 'carousel.js') === false);                  // js hanya untuk carousel

// carousel
$carFull = DigitalCollection::renderSection($items, ['mode' => 'carousel'] + DigitalCollection::DEFAULTS);
assert(strpos($carFull, 'carousel.js') !== false);               // script hanya di carousel
$car = dc_markup($carFull);
assert(strpos($car, 'dc-carousel') !== false);
assert(strpos($car, 'dc-track') !== false);
assert(strpos($car, 'dc-prev') !== false && strpos($car, 'dc-next') !== false);
// regresi: layout mendatar dijamin lewat inline style pada track + item
assert(strpos($car, 'display:flex;flex-wrap:nowrap') !== false);
assert(substr_count($car, 'flex:0 0 auto;width:12rem') === 2);   // satu per kartu (12rem)
// panah mengapit: prev (kiri) -> track -> next (kanan)
assert(strpos($car, 'dc-prev') < strpos($car, 'dc-track'));
assert(strpos($car, 'dc-track') < strpos($car, 'dc-next'));
// dc-carousel memakai layout baris (panah di sisi)
assert(strpos($car, 'dc-carousel" style="display:flex;align-items:center') !== false);

echo "OK test_render\n";
