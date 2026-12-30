<?php
require 'includes/functions.php';
$donors = load_donors();
page_start('Donor List', 'donors.php');
echo '<section class="wrap"><h1>Blood donor list</h1>';
if ($donors) { echo '<p>' . count($donors) . (count($donors) === 1 ? ' donor' : ' donors') . '</p>'; donor_cards($donors); }
else echo '<p class="empty">No donors have been added yet. The site owner can add them from the Admin page.</p>';
echo '</section>';
page_end();
