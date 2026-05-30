<?php
/**
 * CrossCoin Shop - Soldier Enlistment System (Registration)
 */
$pageTitle = "Soldier Enlistment Portal";
require_once __DIR__ . '/components/navbar.php';

// If already logged in, redirect
if (isLoggedIn()) {
    header("Location: dashboard.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // Sanitization & Validation
    if (empty($username) || empty($email) || empty($password) || empty($confirm_password)) {
        $error = 'All registration parameters are mandatory.';
    } elseif (strlen($username) < 4 || strlen($username) > 20) {
        $error = 'Username must be between 4 and 20 characters.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Provide a valid combat intelligence email.';
    } elseif (strlen($password) < 6) {
        $error = 'Security password must be at least 6 characters.';
    } elseif ($password !== $confirm_password) {
        $error = 'Security passwords do not match.';
    } else {
        try {
            // Check username / email conflict
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ? OR email = ?");
            $stmt->execute([$username, $email]);
            if ($stmt->fetchColumn() > 0) {
                $error = 'Username or email credentials already registered.';
            } else {
                // Initialize Database Transaction to ensure both user and wallet are created
                $pdo->beginTransaction();

                // Hash Password securely using bcrypt
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

                // Insert User record
                $stmt = $pdo->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
                $stmt->execute([$username, $email, $hashedPassword]);
                $userId = $pdo->lastInsertId();

                // Create User Wallet record (Default 0.00 Balance)
                $stmt = $pdo->prepare("INSERT INTO wallets (user_id, balance) VALUES (?, 0.00)");
                $stmt->execute([$userId]);

                // Create Welcome Notification
                $welcomeTitle = "Deployment Authorized";
                $welcomeMessage = "Welcome to CrossCoin Shop, soldier! Your direct-topup console is operational. Submit receipt recharges in the wallet tab to purchase eCoins.";
                $stmt = $pdo->prepare("INSERT INTO notifications (user_id, title, message) VALUES (?, ?, ?)");
                $stmt->execute([$userId, $welcomeTitle, $welcomeMessage]);

                // Audit Log action
                $ip = $_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN';
                $stmt = $pdo->prepare("INSERT INTO transaction_logs (user_id, action, ip_address) VALUES (?, 'Registered new account', ?)");
                $stmt->execute([$userId, $ip]);

                // Commit Transaction
                $pdo->commit();

                // Redirect to login
                header("Location: login.php?msg=registered");
                exit;
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = 'Enlistment systems offline. Code: DB_ERR';
        }
    }
}
?>

<div class="auth-page-wrapper">
    <div class="auth-gateway-container" style="max-width: 480px;">
        <div class="auth-header">
            <i class="fas fa-user-plus" style="font-size: 2.5rem; color: var(--primary);"></i>
            <h2>Soldier Enlistment</h2>
            <p style="font-size: 0.8rem; color: var(--text-secondary); margin-top: 6px; text-transform: uppercase; letter-spacing: 1px;">Initialize your secure gaming account</p>
        </div>

        <!-- Alert messages -->
        <?php if (!empty($error)): ?>
            <div style="background: rgba(255, 23, 68, 0.1); border: 1px solid var(--danger); color: var(--danger); font-size: 0.85rem; padding: 12px; border-radius: 6px; margin-bottom: 20px; text-align: left;">
                <i class="fas fa-exclamation-circle" style="margin-right: 6px;"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <!-- Form -->
        <form method="POST" action="register.php">
            <div class="form-group" style="text-align: left;">
                <label for="username">Select Username</label>
                <input type="text" id="username" name="username" class="form-control-input" required placeholder="GamerSoldier" value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
            </div>

            <div class="form-group" style="text-align: left;">
                <label for="email">Intelligence Email</label>
                <input type="email" id="email" name="email" class="form-control-input" required placeholder="soldier@crosscoin.com" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
            </div>

            <div class="form-group" style="text-align: left;">
                <label for="password">Create Security Password</label>
                <input type="password" id="password" name="password" class="form-control-input" required placeholder="Min 6 characters">
            </div>

            <div class="form-group" style="text-align: left;">
                <label for="confirm_password">Re-Type Password</label>
                <input type="password" id="confirm_password" name="confirm_password" class="form-control-input" required placeholder="Min 6 characters">
            </div>

            <button type="submit" class="btn-primary" style="width: 100%; justify-content: center; margin-top: 10px;">
                ENGAGE REGISTER <i class="fas fa-user-plus"></i>
            </button>
        </form>

        <div class="auth-redirect-hint">
            Already enlisted? <a href="<?php echo BASE_URL; ?>/login.php">Access Console</a>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/components/footer.php'; ?>
