<?php
require __DIR__ . '/../src/DigitalCollection.php';

// Backup current settings state
$settingsFile = DigitalCollection::settingsFile();
$originalExists = is_file($settingsFile);
$originalContent = $originalExists ? file_get_contents($settingsFile) : null;

try {
    // intList
    assert(DigitalCollection::intList('3, 5, 5, 0, -2, 8') === [3, 5, 8]);
    assert(DigitalCollection::intList([3, '5', 5, 'x']) === [3, 5]);
    assert(DigitalCollection::intList('') === []);

    // normalize: enum & tipe
    $n = DigitalCollection::normalize([
        'enabled' => '1', 'mode' => 'weird', 'order' => 'hack',
        'limit' => '0', 'title' => '  ', 'custom_ids' => '7,9',
    ]);
    assert($n['mode'] === 'grid');
    assert($n['order'] === 'newest');
    assert($n['limit'] === 10);              // 0 -> default 10
    assert($n['title'] === 'Koleksi Digital'); // blank -> default
    assert($n['custom_ids'] === [7, 9]);
    assert($n['enabled'] === 1);

    $n2 = DigitalCollection::normalize(['enabled' => 0, 'mode' => 'carousel', 'order' => 'random', 'limit' => 4]);
    assert($n2['enabled'] === 0);
    assert($n2['mode'] === 'carousel');
    assert($n2['order'] === 'random');
    assert($n2['limit'] === 4);

    // roundtrip save/get
    DigitalCollection::saveSettings(['order' => 'title_asc', 'limit' => 3, 'excluded_ids' => '2,4']);
    $g = DigitalCollection::getSettings();
    assert($g['order'] === 'title_asc');
    assert($g['limit'] === 3);
    assert($g['excluded_ids'] === [2, 4]);
} finally {
    // Restore original settings state
    if ($originalExists) {
        file_put_contents($settingsFile, $originalContent);
    } else {
        @unlink($settingsFile);
    }
}

echo "OK test_settings\n";
