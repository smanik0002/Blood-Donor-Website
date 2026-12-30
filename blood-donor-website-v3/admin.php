<?php
require 'includes/functions.php';
$_SESSION['token'] ??= bin2hex(random_bytes(16));
$error = '';
$message = $_SESSION['message'] ?? '';
unset($_SESSION['message']);
$action = $_POST['action'] ?? '';

function done($msg) { $_SESSION['message'] = $msg; header('Location: admin.php'); exit; }

// After 5 wrong passwords from one address, block that address for 15 minutes.
const TRIES_FILE = __DIR__ . '/data/tries.php';
function load_tries() {
    if (!is_file(TRIES_FILE)) return [];
    $list = json_decode(substr(file_get_contents(TRIES_FILE), strlen(DATA_GUARD)), true);
    return array_filter(is_array($list) ? $list : [], fn($t) => $t['time'] > time() - 900);
}
function login_locked() {
    return (load_tries()[hash('sha256', $_SERVER['REMOTE_ADDR'] ?? '')]['count'] ?? 0) >= 5;
}
function record_login($ok) {
    $lock = fopen(__DIR__ . '/data/lock', 'c');
    if (!$lock || !flock($lock, LOCK_EX)) exit('Cannot log in. Make the "data" folder writable.');
    $list = load_tries();
    $ip = hash('sha256', $_SERVER['REMOTE_ADDR'] ?? '');
    if ($ok) unset($list[$ip]);
    else $list[$ip] = ['count' => ($list[$ip]['count'] ?? 0) + 1, 'time' => time()];
    if (file_put_contents(TRIES_FILE, DATA_GUARD . json_encode($list)) === false) exit('Cannot log in. Make the "data" folder writable.');
    flock($lock, LOCK_UN);
}

// A password changed on the website is saved (hashed) here and replaces the one in config.php.
const PASSWORD_FILE = __DIR__ . '/data/password.php';
function saved_hash() {
    return is_file(PASSWORD_FILE) ? trim(substr(file_get_contents(PASSWORD_FILE), strlen(DATA_GUARD))) : '';
}
function password_ok($password) {
    global $ADMIN_PASSWORD;
    if (saved_hash() !== '') return password_verify($password, saved_hash());
    return strlen($ADMIN_PASSWORD) >= 6 && hash_equals($ADMIN_PASSWORD, $password);
}
// Changes whenever the password changes, which logs out every other device.
function password_stamp() {
    global $ADMIN_PASSWORD;
    return hash('sha256', saved_hash() ?: $ADMIN_PASSWORD);
}

function save_photo() {
    $f = $_FILES['photo'] ?? null;
    if (!$f || $f['error'] === UPLOAD_ERR_NO_FILE) return '';
    if ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > 2 * 1024 * 1024) throw new Exception('Choose a photo smaller than 2 MB.');
    $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    $info = @getimagesize($f['tmp_name']);
    if (!$info || !isset($types[$info[2]])) throw new Exception('The photo must be a JPG, PNG or WEBP image.');
    $name = bin2hex(random_bytes(12)) . '.' . $types[$info[2]];
    if (!move_uploaded_file($f['tmp_name'], __DIR__ . '/uploads/' . $name)) throw new Exception('Cannot save the photo. Make the "uploads" folder writable.');
    return $name;
}
function remove_photo($name) { if ($name) @unlink(__DIR__ . '/uploads/' . basename($name)); }

if (!empty($_SESSION['admin']) && ($_SESSION['stamp'] ?? '') !== password_stamp()) unset($_SESSION['admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // An oversized upload arrives with an empty form.
    if (!$_POST) $error = 'That file is too large. Choose a photo smaller than 2 MB.';
    elseif (!hash_equals($_SESSION['token'], (string)($_POST['token'] ?? ''))) $error = 'The page expired. Please try again.';
    elseif ($action === 'login') {
        if (!login_locked() && password_ok((string)($_POST['password'] ?? ''))) {
            record_login(true);
            session_regenerate_id(true);
            $_SESSION['admin'] = true;
            $_SESSION['stamp'] = password_stamp();
            done('You are logged in.');
        }
        sleep(2); // slows down password guessing
        record_login(false);
        $error = login_locked() ? 'Too many wrong tries. Wait 15 minutes and try again.' : 'Wrong password.';
    } elseif (empty($_SESSION['admin'])) $error = 'Please log in.';
    elseif ($action === 'logout') { $_SESSION = []; session_destroy(); header('Location: admin.php'); exit; }
    elseif ($action === 'password') {
        $new = (string)($_POST['new_password'] ?? '');
        if (login_locked()) $error = 'Too many wrong tries. Wait 15 minutes and try again.';
        elseif (!password_ok((string)($_POST['current_password'] ?? ''))) { record_login(false); sleep(2); $error = 'The current password is wrong.'; }
        elseif (strlen($new) < 6 || strlen($new) > 72) $error = 'The new password must be 6 to 72 characters.';
        elseif ($new !== (string)($_POST['repeat_password'] ?? '')) $error = 'The two new passwords do not match.';
        else {
            if (file_put_contents(PASSWORD_FILE, DATA_GUARD . password_hash($new, PASSWORD_DEFAULT), LOCK_EX) === false) $error = 'Cannot save. Make the "data" folder writable.';
            else {
                record_login(true);
                session_regenerate_id(true);
                $_SESSION['stamp'] = password_stamp();
                done('Password changed.');
            }
        }
    }
    elseif ($action === 'delete') {
        $id = (string)($_POST['id'] ?? '');
        change_donors(function ($list) use ($id) {
            foreach ($list as $d) if ($d['id'] === $id) remove_photo($d['photo']);
            return array_filter($list, fn($d) => $d['id'] !== $id);
        });
        done('Donor deleted.');
    } elseif ($action === 'save') {
        $id = (string)($_POST['id'] ?? '');
        $donor = [];
        foreach (['name', 'group', 'area', 'address', 'last_date', 'mobile'] as $k) $donor[$k] = trim((string)($_POST[$k] ?? ''));
        $date = DateTime::createFromFormat('!Y-m-d', $donor['last_date']);
        if ($donor['name'] === '' || $donor['area'] === '' || $donor['address'] === '') $error = 'Enter the name, location and home address.';
        elseif (!in_array($donor['group'], GROUPS, true)) $error = 'Choose a blood group.';
        elseif (!preg_match('/^\+?[0-9 \-]{7,20}$/', $donor['mobile'])) $error = 'Enter the mobile number using English digits.';
        elseif ($donor['last_date'] !== '' && (!$date || $date->format('Y-m-d') !== $donor['last_date'] || $date > new DateTime('tomorrow'))) $error = 'Enter a valid donation date that is not in the future.';
        else {
            try {
                $photo = save_photo();
                change_donors(function ($list) use ($id, $donor, $photo) {
                    foreach ($list as &$d) if ($d['id'] === $id) {
                        if ($photo || !empty($_POST['remove_photo'])) { remove_photo($d['photo']); $d['photo'] = $photo; }
                        $d = array_merge($d, $donor);
                        return $list;
                    }
                    unset($d);
                    $list[] = ['id' => bin2hex(random_bytes(8)), 'photo' => $photo] + $donor;
                    return $list;
                });
                done('Donor saved.');
            } catch (Exception $e) { $error = $e->getMessage(); }
        }
    }
}

page_start('Admin', 'admin.php');
$token = '<input type="hidden" name="token" value="' . h($_SESSION['token']) . '">';
echo '<section class="wrap narrow">';
if ($error) echo '<p class="notice bad" role="alert">' . h($error) . '</p>';
if ($message) echo '<p class="notice" role="status">' . h($message) . '</p>';

if (empty($_SESSION['admin'])) {
    echo '<h1>Admin login</h1>';
    if (saved_hash() === '' && strlen($ADMIN_PASSWORD) < 6) echo '<p class="notice bad">Open config.php and set a password of at least 6 characters first.</p>';
    echo '<form class="card" method="post">' . $token . '<label>Password<input type="password" name="password" required></label><button class="btn" name="action" value="login">Log in</button></form>';
} else {
    $donors = load_donors();
    $editId = (string)($_GET['edit'] ?? ($_POST['id'] ?? ''));
    $edit = null;
    foreach ($donors as $d) if ($d['id'] === $editId) $edit = $d;
    $v = fn($k) => h($action === 'save' ? ($_POST[$k] ?? '') : ($edit[$k] ?? ''));
    $sel = $action === 'save' ? ($_POST['group'] ?? '') : ($edit['group'] ?? '');
?>
  <h1><?= $edit ? 'Edit donor' : 'Add a donor' ?></h1>
  <form class="card" method="post" action="admin.php" enctype="multipart/form-data">
    <?= $token ?><input type="hidden" name="id" value="<?= h($edit['id'] ?? '') ?>">
    <label>Name<input name="name" maxlength="80" required value="<?= $v('name') ?>"></label>
    <label>Blood group<select name="group" required><option value="">Choose</option>
      <?php foreach (GROUPS as $g) echo '<option value="' . h($g) . '"' . ($g === $sel ? ' selected' : '') . '>' . h(group_label($g)) . '</option>'; ?>
    </select></label>
    <label>Location (district or area)<input name="area" list="areas" maxlength="80" required value="<?= $v('area') ?>"></label>
    <datalist id="areas"><?php foreach (array_unique(array_filter(array_column($donors, 'area'))) as $a) echo '<option value="' . h($a) . '">'; ?></datalist>
    <label>Home address<input name="address" maxlength="200" required value="<?= $v('address') ?>"></label>
    <label>Last donation date (leave empty if never)<input type="date" name="last_date" max="<?= date('Y-m-d', strtotime('+1 day')) ?>" value="<?= $v('last_date') ?>"></label>
    <label>Mobile number<input type="tel" name="mobile" required value="<?= $v('mobile') ?>"></label>
    <label>Photo (optional, up to 2 MB)<input type="file" name="photo" accept="image/jpeg,image/png,image/webp"></label>
    <?php if (!empty($edit['photo'])): ?><label class="check"><input type="checkbox" name="remove_photo" value="1"> Remove current photo</label><?php endif; ?>
    <label class="check"><input type="checkbox" required> The donor agreed to have these details shown publicly</label>
    <button class="btn" name="action" value="save">Save donor</button>
    <?php if ($edit) echo '<a href="admin.php">Cancel</a>'; ?>
  </form>
  <h2>Saved donors (<?= count($donors) ?>)</h2>
  <?php foreach ($donors as $d): ?>
    <div class="row">
      <span><strong><?= h($d['name']) ?></strong> · <?= h(group_label($d['group'])) ?> · <?= h($d['mobile']) ?></span>
      <span class="actions"><a href="admin.php?edit=<?= h($d['id']) ?>">Edit</a>
        <form method="post" onsubmit="return confirm('Delete this donor?')"><?= $token ?><input type="hidden" name="id" value="<?= h($d['id']) ?>"><button class="link" name="action" value="delete">Delete</button></form></span>
    </div>
  <?php endforeach; ?>
  <h2>Change password</h2>
  <form class="card" method="post" action="admin.php">
    <?= $token ?>
    <label>Current password<input type="password" name="current_password" autocomplete="current-password" required></label>
    <label>New password (at least 6 characters)<input type="password" name="new_password" autocomplete="new-password" minlength="6" maxlength="72" required></label>
    <label>New password again<input type="password" name="repeat_password" autocomplete="new-password" minlength="6" maxlength="72" required></label>
    <button class="btn" name="action" value="password">Change password</button>
  </form>
  <form method="post"><?= $token ?><p><button class="link" name="action" value="logout">Log out</button></p></form>
<?php
}
echo '</section>';
page_end();
