<?php
/**
 * CrossCoin Shop - Safe Session Destroyer
 */

require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/helpers.php';

// Safe audit logging before destroying session
if (isLoggedIn()) {
    logAction($_SESSION['user_id'], null, 'Client session terminated safely.');
} elseif (isAdminLoggedIn()) {
    logAction(null, $_SESSION['admin_id'], 'Operator session terminated safely.');
}

// Clear and Destroy Session
session_unset();
session_destroy();

// Redirect back home
header("Location: index.php");
exit;
?>
