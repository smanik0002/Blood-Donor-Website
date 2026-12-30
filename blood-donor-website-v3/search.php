<?php
require 'includes/functions.php';
$group = $_GET['group'] ?? '';
if (!in_array($group, GROUPS, true)) $group = '';
$location = is_string($_GET['location'] ?? null) ? trim($_GET['location']) : '';
$donors = load_donors();
page_start('Blood Search', 'search.php');
?>
<section class="wrap">
  <h1>Search for blood</h1>
  <p>Choose a blood group, type a location, or use both.</p>
  <form class="card search" method="get">
    <label>Blood group<select name="group"><option value="">All groups</option>
      <?php foreach (GROUPS as $g) echo '<option value="' . h($g) . '"' . ($g === $group ? ' selected' : '') . '>' . h(group_label($g)) . '</option>'; ?>
    </select></label>
    <label>Location<input name="location" list="areas" value="<?= h($location) ?>" placeholder="District or area"></label>
    <datalist id="areas"><?php foreach (array_unique(array_filter(array_column($donors, 'area'))) as $a) echo '<option value="' . h($a) . '">'; ?></datalist>
    <button class="btn">Search donors</button>
  </form>
  <?php if ($group !== '' || $location !== ''):
    $found = array_filter($donors, fn($d) => ($group === '' || $d['group'] === $group)
        && ($location === '' || contains(($d['area'] ?? '') . ' ' . $d['address'], $location))); ?>
    <h2><?= count($found) ?> <?= count($found) === 1 ? 'donor' : 'donors' ?> found</h2>
    <?php if ($found) donor_cards($found);
    else echo '<p class="empty">No matching donor is listed. Try another spelling or a wider location, and contact a nearby hospital or blood bank.</p>';
  endif; ?>
</section>
<?php page_end(); ?>
