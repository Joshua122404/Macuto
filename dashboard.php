<?php
/**
 * CrossCoin Shop - Client Account Console Dashboard
 */
$pageTitle = "Soldier Control Console";
require_once __DIR__ . '/components/navbar.php';
require_once __DIR__ . '/includes/auth.php';

requireLogin();
checkUserStatus($_SESSION['user_id']);

$error = '';
$success = '';

// Handle Add Game Account Profile
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_add_profile'])) {
    $uid = trim($_POST['game_uid'] ?? '');
    $nickname = trim($_POST['nickname'] ?? '');
    $label = trim($_POST['label'] ?? 'Main Profile');
    
    if (empty($uid) || empty($nickname)) {
        $error = 'Both Game UID and nickname are mandatory details.';
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO game_accounts (user_id, game_uid, nickname, label) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE nickname = ?, label = ?");
            $stmt->execute([$_SESSION['user_id'], $uid, $nickname, $label, $nickname, $label]);
            $success = "Combat profile successfully integrated.";
        } catch (PDOException $e) {
            $error = "Profile integration conflict. Double-check details.";
        }
    }
}

// Handle Dismiss / Clear notifications
if (isset($_GET['clear_notifications'])) {
    try {
        $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        header("Location: dashboard.php");
        exit;
    } catch (PDOException $e) {
        // Fail silently
    }
}

// 1. Fetch User Balance
$walletBalance = 0.00;
try {
    $stmt = $pdo->prepare("SELECT balance FROM wallets WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $wallet = $stmt->fetch();
    if ($wallet) {
        $walletBalance = (float)$wallet['balance'];
    }
} catch (PDOException $e) {
    // Fail silently
}

// 2. Fetch User Notifications Feed (Only unread alerts)
$notifications = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? AND is_read = 0 ORDER BY created_at DESC");
    $stmt->execute([$_SESSION['user_id']]);
    $notifications = $stmt->fetchAll();
} catch (PDOException $e) {
    // Fail silently
}

// 3. Fetch Saved Game Profiles
$savedProfiles = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM game_accounts WHERE user_id = ? ORDER BY created_at DESC");
    $stmt->execute([$_SESSION['user_id']]);
    $savedProfiles = $stmt->fetchAll();
} catch (PDOException $e) {
    // Fail silently
}

// 4. Fetch 5 Recent Top-Up Orders
$recentOrders = [];
try {
    $stmt = $pdo->prepare("
        SELECT o.*, p.name as package_name 
        FROM topup_orders o
        JOIN promotions p ON o.package_id = p.id
        WHERE o.user_id = ? 
        ORDER BY o.created_at DESC 
        LIMIT 5
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $recentOrders = $stmt->fetchAll();
} catch (PDOException $e) {
    // Fail silently
}
?>

<div class="container">
    <!-- Feedback alerts -->
    <?php if (!empty($error)): ?>
        <div style="background: rgba(255, 23, 68, 0.1); border: 1px solid var(--danger); color: var(--danger); font-size: 0.85rem; padding: 14px; border-radius: 8px; margin-bottom: 24px; margin-top: 20px;">
            <i class="fas fa-exclamation-circle" style="margin-right: 6px;"></i> <?php echo $error; ?>
        </div>
    <?php endif; ?>
    <?php if (!empty($success)): ?>
        <div style="background: rgba(0, 230, 118, 0.1); border: 1px solid var(--success); color: var(--success); font-size: 0.85rem; padding: 14px; border-radius: 8px; margin-bottom: 24px; margin-top: 20px;">
            <i class="fas fa-check-circle" style="margin-right: 6px;"></i> <?php echo $success; ?>
        </div>
    <?php endif; ?>

    <div class="dashboard-grid-layout">
        
        <!-- Sidebar: user coordinates and quick menus -->
        <div class="dashboard-sidebar-profile">
            <div class="profile-avatar-circle">
                <?php echo strtoupper(substr($_SESSION['username'], 0, 1)); ?>
            </div>
            
            <h4 style="font-family: var(--font-heading); font-size: 1.1rem; color: var(--text-primary); text-transform: uppercase;"><?php echo htmlspecialchars($_SESSION['username']); ?></h4>
            <span style="font-size: 0.75rem; color: var(--text-secondary); display: block; margin-top: 4px;">ENLISTED RECRUIT</span>

            <div style="margin-top: 24px; padding: 15px; background: var(--bg-deep); border: 1px solid var(--surface-border); border-radius: 8px; text-align: left;">
                <span style="font-size: 0.65rem; color: var(--text-secondary); text-transform: uppercase; display: block; font-weight: 700;">Wallet Reserve</span>
                <strong style="font-family: var(--font-heading); font-size: 1.3rem; color: var(--secondary); margin-top: 4px; display: block;"><?php echo formatCurrency($walletBalance); ?></strong>
            </div>

            <ul class="dashboard-sidebar-menu">
                <li class="active"><a href="<?php echo BASE_URL; ?>/dashboard.php"><i class="fas fa-desktop"></i> Tactics Hub</a></li>
                <li><a href="<?php echo BASE_URL; ?>/wallet.php"><i class="fas fa-wallet"></i> Wallet Funds</a></li>
                <li><a href="<?php echo BASE_URL; ?>/transactions.php"><i class="fas fa-exchange-alt"></i> Top-Up Archive</a></li>
                <li><a href="<?php echo BASE_URL; ?>/support.php"><i class="fas fa-headset"></i> Support Channel</a></li>
            </ul>
        </div>

        <!-- RHS Content blocks -->
        <div>
            
            <!-- LHS Alerts Inbox (Notifications) -->
            <?php if (!empty($notifications)): ?>
                <div style="background: rgba(0, 240, 255, 0.02); border: 1px solid var(--secondary); border-radius: 12px; padding: 24px; margin-bottom: 30px; position: relative;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; border-bottom: 1px solid rgba(0, 240, 255, 0.1); padding-bottom: 8px;">
                        <h4 style="font-family: var(--font-heading); font-size: 0.85rem; color: var(--secondary); text-transform: uppercase; letter-spacing: 0.5px;"><i class="fas fa-bullhorn" style="margin-right: 6px;"></i> ACTIVE OPERATIONS INBOX (<?php echo count($notifications); ?>)</h4>
                        <a href="dashboard.php?clear_notifications=1" style="font-size: 0.75rem; color: var(--text-secondary); font-weight: 600; text-decoration: underline;">Dismiss All Alerts</a>
                    </div>
                    <ul style="list-style: none; display: flex; flex-direction: column; gap: 12px;">
                        <?php foreach ($notifications as $notif): ?>
                            <li style="font-size: 0.8rem; line-height: 1.5; color: var(--text-primary);">
                                <strong style="color: var(--secondary); display: block; font-family: var(--font-heading); font-size: 0.75rem; text-transform: uppercase;"><?php echo htmlspecialchars($notif['title']); ?>:</strong>
                                <?php echo htmlspecialchars($notif['message']); ?>
                                <span style="font-size: 0.65rem; color: var(--text-muted); display: block; margin-top: 4px;"><?php echo date('M d, H:i', strtotime($notif['created_at'])); ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <!-- Saved Crossfire Game accounts -->
            <div style="background: var(--surface-card); border: 1px solid var(--surface-border); border-radius: 12px; padding: 24px; margin-bottom: 30px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 1px solid var(--surface-border); padding-bottom: 10px;">
                    <h3 style="font-family: var(--font-heading); font-size: 1rem; text-transform: uppercase;"><i class="fas fa-gamepad" style="color: var(--primary);"></i> Registered Combat Profiles</h3>
                    <button class="btn-primary" onclick="openModal('profile-modal');" style="padding: 6px 12px; font-size: 0.75rem;"><i class="fas fa-plus"></i> ADD PROFILE</button>
                </div>

                <div class="saved-accounts-list" style="margin-top: 0;">
                    <?php if (!empty($savedProfiles)): ?>
                        <?php foreach ($savedProfiles as $prof): ?>
                            <div class="saved-account-tag" style="background: var(--bg-main); border-color: var(--surface-border); padding: 14px; cursor: default;">
                                <div>
                                    <span style="font-size: 0.65rem; font-weight: 700; color: var(--primary); text-transform: uppercase;"><?php echo htmlspecialchars($prof['label']); ?></span>
                                    <strong style="display: block; font-size: 0.85rem; color: var(--text-primary); margin-top: 4px;"><?php echo htmlspecialchars($prof['nickname']); ?></strong>
                                    <span style="font-size: 0.75rem; color: var(--text-secondary);"><?php echo htmlspecialchars($prof['game_uid']); ?></span>
                                </div>
                                <a href="<?php echo BASE_URL; ?>/topup.php?package_id=0" title="Quick Top-Up"><i class="fas fa-shopping-cart" style="color: var(--secondary); cursor: pointer;"></i></a>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p style="grid-column: 1 / -1; font-size: 0.8rem; color: var(--text-secondary); text-align: center; padding: 20px;">
                            No target game accounts registered yet. Register game profiles for quick checkouts.
                        </p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Recent topups table -->
            <div style="background: var(--surface-card); border: 1px solid var(--surface-border); border-radius: 12px; padding: 24px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 1px solid var(--surface-border); padding-bottom: 10px;">
                    <h3 style="font-family: var(--font-heading); font-size: 1rem; text-transform: uppercase;"><i class="fas fa-list" style="color: var(--secondary);"></i> Dynamic Top-Up Statuses</h3>
                    <a href="<?php echo BASE_URL; ?>/transactions.php" style="font-size: 0.75rem; color: var(--primary); font-weight: 600;">VIEW HISTORY Archive <i class="fas fa-arrow-right"></i></a>
                </div>

                <div class="esports-table-wrapper" style="border: none;">
                    <table class="esports-table">
                        <thead>
                            <tr>
                                <th>Order Ref</th>
                                <th>Target UID</th>
                                <th>Digital Package</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($recentOrders)): ?>
                                <?php foreach ($recentOrders as $order): ?>
                                    <tr>
                                        <td style="font-family: monospace; font-size: 0.8rem;"><?php echo $order['reference_code']; ?></td>
                                        <td style="font-size: 0.8rem;"><?php echo htmlspecialchars($order['uid']); ?></td>
                                        <td style="font-size: 0.8rem;"><?php echo htmlspecialchars($order['package_name']); ?></td>
                                        <td style="font-family: var(--font-heading); font-size: 0.8rem; font-weight: 700;"><?php echo formatCurrency((float)$order['price']); ?></td>
                                        <td>
                                            <span class="status-pill <?php echo $order['status']; ?>">
                                                <?php echo $order['status']; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <a href="<?php echo BASE_URL; ?>/tracking.php?reference=<?php echo $order['reference_code']; ?>" class="btn-primary" style="padding: 4px 10px; font-size: 0.65rem; box-shadow: none;">
                                                TRACK <i class="fas fa-satellite" style="margin-left: 2px;"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" style="text-align: center; padding: 30px; color: var(--text-secondary);">
                                        <i class="fas fa-shopping-basket" style="font-size: 2rem; margin-bottom: 12px; display: block; color: var(--text-muted);"></i>
                                        No recent top-up orders found. Purchase some eCoins today.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Dialog to register Game Account profiles -->
<div id="profile-modal" class="esports-modal-overlay">
    <div class="esports-modal">
        <div class="esports-modal-header">
            <h3>REGISTER COMBAT PROFILE</h3>
            <button class="esports-modal-close">&times;</button>
        </div>

        <form method="POST" action="dashboard.php">
            <input type="hidden" name="action_add_profile" value="1">
            
            <div class="form-group">
                <label for="game_uid">Crossfire game UID</label>
                <input type="text" id="game_uid" name="game_uid" class="form-control-input" required placeholder="e.g. 5032890">
            </div>

            <div class="form-group">
                <label for="nickname">Character nickname</label>
                <input type="text" id="nickname" name="nickname" class="form-control-input" required placeholder="e.g. CF_Slayer">
            </div>

            <div class="form-group">
                <label for="label">Profile categorization label</label>
                <input type="text" id="label" name="label" class="form-control-input" required placeholder="e.g. Main Account, Alt Squad" value="Main Account">
            </div>

            <button type="submit" class="btn-primary" style="width: 100%; justify-content: center; margin-top: 15px;">
                INTEGRATE ACC PROFILE <i class="fas fa-plus" style="margin-left: 6px;"></i>
            </button>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/components/footer.php'; ?>
