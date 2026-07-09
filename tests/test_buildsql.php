<?php
require __DIR__ . '/../src/DigitalCollection.php';

$base = DigitalCollection::DEFAULTS;

// newest + limit
$sql = DigitalCollection::buildSql(['order' => 'newest', 'limit_enabled' => 1, 'limit' => 5] + $base);
assert(strpos($sql, "ba.access_type = 'public'") !== false);
assert(strpos($sql, 'b.opac_hide < 1') !== false);
assert(strpos($sql, 'ORDER BY b.input_date DESC') !== false);
assert(strpos($sql, 'LIMIT 5') !== false);
assert(strpos($sql, 'GROUP BY b.biblio_id') !== false);

// tanpa batas
$sql = DigitalCollection::buildSql(['order' => 'newest', 'limit_enabled' => 0] + $base);
assert(strpos($sql, 'LIMIT') === false);

// title asc & random
assert(strpos(DigitalCollection::buildSql(['order' => 'title_asc'] + $base), 'ORDER BY b.title ASC') !== false);
assert(strpos(DigitalCollection::buildSql(['order' => 'random'] + $base), 'ORDER BY RAND()') !== false);
assert(strpos(DigitalCollection::buildSql(['order' => 'oldest'] + $base), 'ORDER BY b.input_date ASC') !== false);
assert(strpos(DigitalCollection::buildSql(['order' => 'title_desc'] + $base), 'ORDER BY b.title DESC') !== false);

// exclude (mode otomatis)
$sql = DigitalCollection::buildSql(['order' => 'newest', 'excluded_ids' => '3,7'] + $base);
assert(strpos($sql, 'b.biblio_id NOT IN (3,7)') !== false);

// custom: hanya id terpilih, urut FIELD, tanpa limit, tanpa exclude
$sql = DigitalCollection::buildSql(['order' => 'custom', 'custom_ids' => '9,4,6', 'excluded_ids' => '4', 'limit_enabled' => 1, 'limit' => 2] + $base);
assert(strpos($sql, 'b.biblio_id IN (9,4,6)') !== false);
assert(strpos($sql, 'FIELD(b.biblio_id, 9,4,6)') !== false);
assert(strpos($sql, 'LIMIT') === false);
assert(strpos($sql, 'NOT IN') === false);

// custom kosong -> ''
assert(DigitalCollection::buildSql(['order' => 'custom', 'custom_ids' => []] + $base) === '');

echo "OK test_buildsql\n";
