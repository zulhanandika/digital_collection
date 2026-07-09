<?php
defined('INDEX_AUTH') or die('Direct access is not allowed!');

require SB . 'admin/default/session.inc.php';
require SB . 'admin/default/session_check.inc.php';
require_once dirname(__DIR__) . '/src/DigitalCollection.php';

$can_read  = utility::havePrivilege('system', 'r');
$can_write = utility::havePrivilege('system', 'w');
if (!$can_read) {
    die('<div class="errorBox">' . __('You don\'t have enough privileges to access this area') . '</div>');
}

if (!function_exists('dcPluginUrl')) {
    function dcPluginUrl(array $data = []): string
    {
        return \SLiMS\Url::getSelf(function ($self) use ($data) {
            return $self . '?' . http_build_query(array_merge($_GET, $data));
        });
    }
}

// ---- Simpan (FormData fetch) --------------------------------------------
if (($_GET['action'] ?? '') === 'save' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$can_write) { echo '__DC_ERR__' . __('You don\'t have enough privileges'); exit; }

    DigitalCollection::saveSettings([
        'enabled'       => isset($_POST['enabled']) ? (int) $_POST['enabled'] : 0,
        'mode'          => $_POST['mode'] ?? 'grid',
        'order'         => $_POST['order'] ?? 'newest',
        'limit_enabled' => isset($_POST['limit_enabled']) ? (int) $_POST['limit_enabled'] : 0,
        'limit'         => $_POST['limit'] ?? 10,
        'title'         => $_POST['title'] ?? '',
        'subtitle'      => $_POST['subtitle'] ?? '',
        'custom_ids'    => $_POST['custom_ids'] ?? '',     // CSV terurut dari hidden input
        'excluded_ids'  => $_POST['excluded_ids'] ?? [],   // array checkbox
    ]);
    echo '__DC_OK__';
    exit;
}

// ---- Tampilkan form ------------------------------------------------------
$s = DigitalCollection::getSettings();
$biblios = DigitalCollection::listDigitalBiblios($dbs);
$saveUrl = dcPluginUrl(['action' => 'save']);

$e = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); };
$sel = function ($a, $b) { return (string) $a === (string) $b ? ' selected' : ''; };

// Peta judul untuk render daftar kustom terurut
$titleById = [];
foreach ($biblios as $b) { $titleById[$b['biblio_id']] = $b['title']; }
?>
<div class="menuBox">
  <div class="menuBoxInner systemIcon">
    <div class="per_title"><h2><?= __('Koleksi Digital OPAC') ?></h2></div>
    <div class="sub_section"><div class="alertBox" id="dcMsg" style="display:none"></div></div>

    <form id="dcForm" class="notAJAX" style="max-width:760px">
      <table class="viewListTable" cellpadding="5" cellspacing="0" style="width:100%">
        <tr>
          <td width="220"><?= __('Tampilkan koleksi digital') ?></td>
          <td>
            <select name="enabled" class="form-control">
              <option value="1"<?= $sel(1, $s['enabled']) ?>><?= __('Ya') ?></option>
              <option value="0"<?= $sel(0, $s['enabled']) ?>><?= __('Tidak') ?></option>
            </select>
          </td>
        </tr>
        <tr>
          <td><?= __('Mode tampilan') ?></td>
          <td>
            <select name="mode" class="form-control">
              <option value="grid"<?= $sel('grid', $s['mode']) ?>><?= __('Grid') ?></option>
              <option value="carousel"<?= $sel('carousel', $s['mode']) ?>><?= __('Carousel (geser)') ?></option>
            </select>
          </td>
        </tr>
        <tr>
          <td><?= __('Urutan') ?></td>
          <td>
            <select name="order" id="dcOrder" class="form-control">
              <option value="newest"<?= $sel('newest', $s['order']) ?>><?= __('Terbaru') ?></option>
              <option value="oldest"<?= $sel('oldest', $s['order']) ?>><?= __('Terlama') ?></option>
              <option value="title_asc"<?= $sel('title_asc', $s['order']) ?>><?= __('Judul A–Z') ?></option>
              <option value="title_desc"<?= $sel('title_desc', $s['order']) ?>><?= __('Judul Z–A') ?></option>
              <option value="random"<?= $sel('random', $s['order']) ?>><?= __('Acak') ?></option>
              <option value="custom"<?= $sel('custom', $s['order']) ?>><?= __('Kustom (diatur admin)') ?></option>
            </select>
          </td>
        </tr>
        <tr class="dc-auto">
          <td><?= __('Batasi jumlah') ?></td>
          <td>
            <select name="limit_enabled" class="form-control">
              <option value="1"<?= $sel(1, $s['limit_enabled']) ?>><?= __('Ya') ?></option>
              <option value="0"<?= $sel(0, $s['limit_enabled']) ?>><?= __('Tidak') ?></option>
            </select>
          </td>
        </tr>
        <tr class="dc-auto">
          <td><?= __('Jumlah maksimal') ?></td>
          <td><input type="number" min="1" name="limit" value="<?= $e($s['limit']) ?>" class="form-control" style="width:120px"></td>
        </tr>
        <tr>
          <td><?= __('Judul section') ?></td>
          <td><input type="text" name="title" value="<?= $e($s['title']) ?>" class="form-control"></td>
        </tr>
        <tr>
          <td><?= __('Subjudul section') ?></td>
          <td><input type="text" name="subtitle" value="<?= $e($s['subtitle']) ?>" class="form-control"></td>
        </tr>
      </table>

      <!-- Picker: sembunyikan (mode otomatis) -->
      <fieldset class="dc-auto" style="margin-top:12px;border:1px solid #ddd;padding:10px">
        <legend style="font-weight:bold"><?= __('Sembunyikan koleksi tertentu') ?></legend>
        <div style="max-height:220px;overflow:auto">
          <?php if (!$biblios): ?>
            <em><?= __('Belum ada koleksi digital publik.') ?></em>
          <?php else: foreach ($biblios as $b):
            $checked = in_array($b['biblio_id'], $s['excluded_ids'], true) ? ' checked' : ''; ?>
            <label style="display:block">
              <input type="checkbox" name="excluded_ids[]" value="<?= (int) $b['biblio_id'] ?>"<?= $checked ?>>
              <?= $e($b['title']) ?> <small>#<?= (int) $b['biblio_id'] ?></small>
            </label>
          <?php endforeach; endif; ?>
        </div>
      </fieldset>

      <!-- Picker: kustom (mode custom) -->
      <fieldset class="dc-custom" style="margin-top:12px;border:1px solid #ddd;padding:10px">
        <legend style="font-weight:bold"><?= __('Susun koleksi (drag untuk urutkan)') ?></legend>
        <p><small><?= __('Centang untuk menampilkan, seret untuk mengubah urutan. Hanya yang dicentang yang tampil.') ?></small></p>
        <input type="hidden" name="custom_ids" id="dcCustomIds" value="<?= $e(implode(',', $s['custom_ids'])) ?>">
        <ul id="dcCustomList" style="list-style:none;padding:0;max-height:260px;overflow:auto;margin:0">
          <?php
          // Item terpilih dulu (sesuai urutan tersimpan), lalu sisanya.
          $ordered = [];
          foreach ($s['custom_ids'] as $cid) { if (isset($titleById[$cid])) { $ordered[$cid] = $titleById[$cid]; } }
          foreach ($biblios as $b) { if (!isset($ordered[$b['biblio_id']])) { $ordered[$b['biblio_id']] = $b['title']; } }
          foreach ($ordered as $id => $t):
            $checked = in_array($id, $s['custom_ids'], true) ? ' checked' : ''; ?>
            <li class="dc-row" data-id="<?= (int) $id ?>" style="padding:4px;border-bottom:1px solid #eee;cursor:move">
              <span class="dc-handle" style="color:#999;margin-right:6px">≡</span>
              <label style="cursor:pointer">
                <input type="checkbox" class="dc-pick"<?= $checked ?>>
                <?= $e($t) ?> <small>#<?= (int) $id ?></small>
              </label>
            </li>
          <?php endforeach; ?>
        </ul>
      </fieldset>

      <div style="margin-top:14px">
        <button type="submit" class="btn btn-default" id="dcSave"><?= __('Simpan') ?></button>
      </div>
    </form>
  </div>
</div>

<script src="<?= $e(SWB . 'plugins/digital_collection/assets/sortable.min.js') ?>"></script>
<script>
(function () {
  var form = document.getElementById('dcForm');
  var orderSel = document.getElementById('dcOrder');
  var list = document.getElementById('dcCustomList');
  var hidden = document.getElementById('dcCustomIds');
  var msg = document.getElementById('dcMsg');

  function toggleSections() {
    var custom = orderSel.value === 'custom';
    document.querySelectorAll('.dc-auto').forEach(function (el) { el.style.display = custom ? 'none' : ''; });
    document.querySelectorAll('.dc-custom').forEach(function (el) { el.style.display = custom ? '' : 'none'; });
  }
  orderSel.addEventListener('change', toggleSections);
  toggleSections();

  if (window.Sortable && list) {
    Sortable.create(list, { handle: '.dc-handle', animation: 150, onSort: syncHidden });
  }
  function syncHidden() {
    var ids = [];
    list.querySelectorAll('.dc-row').forEach(function (row) {
      if (row.querySelector('.dc-pick').checked) { ids.push(row.getAttribute('data-id')); }
    });
    hidden.value = ids.join(',');
  }
  if (list) { list.addEventListener('change', function (e) { if (e.target.classList.contains('dc-pick')) { syncHidden(); } }); }

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    e.stopPropagation();
    syncHidden();
    var fd = new FormData(form);
    fetch(<?= json_encode($saveUrl) ?>, { method: 'POST', body: fd, credentials: 'same-origin' })
      .then(function (r) { return r.text(); })
      .then(function (t) {
        var ok = t.indexOf('__DC_OK__') !== -1;
        msg.style.display = 'block';
        msg.className = ok ? 'alertBox success' : 'alertBox alert';
        msg.textContent = ok ? <?= json_encode(__('Pengaturan tersimpan.')) ?> : t.replace('__DC_ERR__', '');
        if (window.jQuery && typeof toastr !== 'undefined') { ok ? toastr.success(msg.textContent) : toastr.error(msg.textContent); }
      })
      .catch(function () { msg.style.display = 'block'; msg.className = 'alertBox alert'; msg.textContent = 'Error'; });
  });
})();
</script>
