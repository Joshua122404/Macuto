<?php
/**
 * CrossCoin Shop - Premium Unified Auth Gateway
 */
$pageTitle = "Secure Access Portal";
require_once __DIR__ . '/components/navbar.php';

// If already logged in, redirect accordingly
if (isLoggedIn()) {
    header("Location: dashboard.php");
    exit;
}
if (isAdminLoggedIn()) {
    header("Location: admin/dashboard.php");
    exit;
}

$error = '';
$success = '';

// Check URL messages
if (isset($_GET['msg'])) {
    $msg = sanitize($_GET['msg']);
    if ($msg === 'auth_required') {
        $error = 'Authentication protocol required to access page.';
    } elseif ($msg === 'admin_required') {
        $error = 'Operator level credentials required.';
    } elseif ($msg === 'session_expired') {
        $error = 'Access key expired. Please authenticate again.';
    } elseif ($msg === 'suspended') {
        $error = 'Enlistment terminated. Your account has been suspended.';
    } elseif ($msg === 'registered') {
        $success = 'Enlistment successful! Enter credentials to engage.';
    }
}

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $loginInput = trim($_POST['identity'] ?? '');
    $passwordInput = $_POST['password'] ?? '';
    
    if (empty($loginInput) || empty($passwordInput)) {
        $error = 'Operational identity and password are required.';
    } else {
        try {
            // 1. First check if it is an operator (Admin)
            $stmt = $pdo->prepare("SELECT * FROM admins WHERE email = ? OR username = ?");
            $stmt->execute([$loginInput, $loginInput]);
            $admin = $stmt->fetch();
            
            if ($admin && password_verify($passwordInput, $admin['password'])) {
                // Engage Admin Session
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_username'] = $admin['username'];
                $_SESSION['admin_logged_in'] = true;
                
                logAction(null, $admin['id'], 'Operator session authenticated successfully.');
                
                header("Location: " . BASE_URL . "/admin/dashboard.php");
                exit;
            }
            
            // 2. Otherwise check standard Users
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? OR username = ?");
            $stmt->execute([$loginInput, $loginInput]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($passwordInput, $user['password'])) {
                if ($user['status'] === 'suspended') {
                    $error = 'Engagement terminated. This account has been suspended.';
                    logAction($user['id'], null, 'Failed login attempt: Account suspended.');
                } else {
                    // Engage Client Session
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['user_logged_in'] = true;
                    
                    logAction($user['id'], null, 'Client session authenticated successfully.');
                    
                    // Determine redirect path
                    $redirect = BASE_URL . '/dashboard.php';
                    if (isset($_SESSION['redirect_url'])) {
                        $redirect = $_SESSION['redirect_url'];
                        unset($_SESSION['redirect_url']);
                    }
                    
                    header("Location: " . $redirect);
                    exit;
                }
            } else {
                $error = 'Authentication mismatch. Verify credentials.';
            }
        } catch (PDOException $e) {
            $error = 'Database offline. Authorization systems suspended.';
        }
    }
}
?>

<div class="auth-page-wrapper">
    <div class="auth-gateway-container">
        <div class="auth-header">
            <i class="fas fa-user-shield" style="font-size: 2.5rem; color: var(--primary);"></i>
            <h2>Engage Console</h2>
            <p style="font-size: 0.8rem; color: var(--text-secondary); margin-top: 6px; text-transform: uppercase; letter-spacing: 1px;">Access credentials matching database</p>
        </div>

        <!-- Alert messages -->
        <?php if (!empty($error)): ?>
            <div style="background: rgba(255, 23, 68, 0.1); border: 1px solid var(--danger); color: var(--danger); font-size: 0.85rem; padding: 12px; border-radius: 6px; margin-bottom: 20px; text-align: left;">
                <i class="fas fa-exclamation-circle" style="margin-right: 6px;"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>
        <?php if (!empty($success)): ?>
            <div style="background: rgba(0, 230, 118, 0.1); border: 1px solid var(--success); color: var(--success); font-size: 0.85rem; padding: 12px; border-radius: 6px; margin-bottom: 20px; text-align: left;">
                <i class="fas fa-check-circle" style="margin-right: 6px;"></i> <?php echo $success; ?>
            </div>
        <?php endif; ?>

        <!-- Form -->
        <form method="POST" action="login.php">
            <div class="form-group" style="text-align: left;">
                <label for="identity">Username or Email</label>
                <input type="text" id="identity" name="identity" class="form-control-input" required placeholder="soldier@crosscoin.com" value="<?php echo isset($_POST['identity']) ? htmlspecialchars($_POST['identity']) : ''; ?>">
            </div>

            <div class="form-group" style="text-align: left;">
                <label for="password">Security Password</label>
                <input type="password" id="password" name="password" class="form-control-input" required placeholder="••••••••">
            </div>

            <button type="submit" class="btn-primary" style="width: 100%; justify-content: center; margin-top: 10px;">
                ENGAGE SESSION <i class="fas fa-sign-in-alt"></i>
            </button>
        </form>

        <div class="auth-redirect-hint">
            Not yet enlisted? <a href="<?php echo BASE_URL; ?>/register.php">Create Account</a>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/components/footer.php'; ?>
