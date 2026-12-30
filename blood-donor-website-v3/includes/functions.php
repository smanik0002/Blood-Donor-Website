<?php
require __DIR__ . '/../config.php';
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS'])]);
session_start();

const GROUPS = ['A+', 'B+', 'O+', 'AB+', 'A-', 'B-', 'O-', 'AB-'];
// The donor file starts with a PHP exit line, so visitors cannot download it.
const DATA_FILE = __DIR__ . '/../data/donors.php';
const DATA_GUARD = "<?php exit; ?>\n";

function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function group_label($g) { return str_replace('-', '−', $g); }

function load_donors() {
    if (!is_file(DATA_FILE)) return [];
    $raw = file_get_contents(DATA_FILE);
    $list = json_decode(substr($raw, strlen(DATA_GUARD)), true);
    if (!is_array($list)) { http_response_code(500); exit('The donor file is damaged. Restore it from your backup.'); }
    return $list;
}

// Read, change and save the list while holding a lock, so two saves cannot overwrite each other.
function change_donors(callable $change) {
    $lock = fopen(__DIR__ . '/../data/lock', 'c');
    if (!$lock || !flock($lock, LOCK_EX)) exit('Cannot save. Make the "data" folder writable.');
    $list = array_values($change(load_donors()));
    $ok = file_put_contents(DATA_FILE . '.tmp', DATA_GUARD . json_encode($list, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
    if ($ok === false || !rename(DATA_FILE . '.tmp', DATA_FILE)) exit('Cannot save. Make the "data" folder writable.');
    flock($lock, LOCK_UN);
}

function nice_date($d) { return $d ? date('j M Y', strtotime($d)) : 'Not donated yet'; }

// Case-insensitive "contains", which also works for Bangla text.
function contains($text, $part) {
    return function_exists('mb_stripos') ? mb_stripos($text, $part, 0, 'UTF-8') !== false : stripos($text, $part) !== false;
}

function donor_cards(array $donors) {
    usort($donors, fn($a, $b) => strcasecmp($a['name'], $b['name']));
    echo '<ul class="donors">';
    foreach ($donors as $d) {
        echo '<li class="donor">';
        if ($d['photo']) echo '<img class="avatar" src="uploads/' . h($d['photo']) . '" alt="Photo of ' . h($d['name']) . '">';
        else echo '<span class="avatar blank" aria-hidden="true">' . h(group_label($d['group'])) . '</span>';
        echo '<div class="info"><h3>' . h($d['name']) . '</h3><p>' . h($d['address']) . '</p>';
        if (!empty($d['area'])) echo '<p><strong>' . h($d['area']) . '</strong></p>';
        echo '<p class="small">Last donation: ' . h(nice_date($d['last_date'])) . '</p></div>';
        echo '<div class="side"><span class="badge">' . h(group_label($d['group'])) . '</span>';
        echo '<a class="btn" href="tel:' . h(preg_replace('/[^0-9+]/', '', $d['mobile'])) . '">Call ' . h($d['mobile']) . '</a></div></li>';
    }
    echo '</ul>';
}

function page_start($title, $active) {
    global $SITE_NAME;
    $nav = ['index.php' => 'Home', 'donors.php' => 'Donor List', 'search.php' => 'Blood Search', 'admin.php' => 'Admin'];
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>' . h("$title | $SITE_NAME") . '</title><link rel="stylesheet" href="assets/style.css"></head><body>';
    echo '<header><div class="wrap bar"><a class="logo" href="index.php"><img src="assets/drop.svg" alt="" width="28" height="28">' . h($SITE_NAME) . '</a><nav>';
    foreach ($nav as $url => $text) echo '<a href="' . $url . '"' . ($url === $active ? ' aria-current="page"' : '') . '>' . $text . '</a>';
    echo '</nav></div></header><main>';
}

function page_end() {
    global $SITE_NAME;
    echo '</main><footer><div class="wrap">' . h($SITE_NAME) . ' · Information on this site is general. For medical decisions, ask a doctor or blood bank.</div></footer></body></html>';
}
