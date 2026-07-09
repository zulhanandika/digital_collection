<?php
require __DIR__ . '/../src/DigitalCollection.php';

$db = new mysqli('localhost', 'root', '', 'slims', 3306);
if ($db->connect_error) { fwrite(STDERR, 'conn: ' . $db->connect_error . "\n"); exit(1); }

$base = DigitalCollection::DEFAULTS;

// batas 2 -> maksimal 2 baris
$rows = DigitalCollection::getItems($db, ['order' => 'newest', 'limit_enabled' => 1, 'limit' => 2] + $base);
assert(count($rows) <= 2);
if ($rows) { assert(isset($rows[0]['biblio_id'], $rows[0]['title'])); }

// tanpa batas >= dengan batas
$all = DigitalCollection::getItems($db, ['order' => 'newest', 'limit_enabled' => 0] + $base);
assert(count($all) >= count($rows));

// custom mengikuti urutan FIELD bila ada minimal 2 biblio digital
if (count($all) >= 2) {
    $a = (int) $all[0]['biblio_id'];
    $b = (int) $all[1]['biblio_id'];
    $c = DigitalCollection::getItems($db, ['order' => 'custom', 'custom_ids' => [$b, $a]] + $base);
    assert(count($c) === 2);
    assert((int) $c[0]['biblio_id'] === $b);
    assert((int) $c[1]['biblio_id'] === $a);
}

echo "OK test_getitems (total public digital = " . count($all) . ")\n";
