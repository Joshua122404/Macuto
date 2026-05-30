<?php
/**
 * CrossCoin Shop - Tactical Top-Up Engine
 */
$pageTitle = "Initiate Top-Up Protocol";
require_once __DIR__ . '/components/navbar.php';
require_once __DIR__ . '/includes/auth.php';

// Enforce Client Authentication
requireLogin();
checkUserStatus($_SESSION['user_id']);

$error = '';
$success = '';

// 1. Fetch User Saved Game Profiles for Quick Selector
$savedAccounts = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM game_accounts WHERE user_id = ? ORDER BY created_at DESC");
    $stmt->execute([$_SESSION['user_id']]);
    $savedAccounts = $stmt->fetchAll();
} catch (PDOException $e) {
    // Fail silently
}

// 2. Fetch All Available Packages
try {
    $stmt = $pdo->prepare("SELECT * FROM promotions WHERE is_active = 1 ORDER BY price ASC");
    $stmt->execute();
    $packages = $stmt->fetchAll();
} catch (PDOException $e) {
    $packages = [];
}

// 3. Detect Selected Package from GET parameter
$selectedPackId = isset($_GET['package_id']) ? (int)$_GET['package_id'] : 0;
$selectedPackage = null;
if ($selectedPackId > 0) {
    foreach ($packages as $pack) {
        if ((int)$pack['id'] === $selectedPackId) {
            $selectedPackage = $pack;
            break;
        }
    }
}

// If no package detected, fallback to first available
if (!$selectedPackage && !empty($packages)) {
    $selectedPackage = $packages[0];
}

// 4. Handle Top-Up Checkout Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $uid = trim($_POST['crossfire_uid'] ?? '');
    $nickname = trim($_POST['game_nickname'] ?? '');
    $packageId = isset($_POST['package_id']) ? (int)$_POST['package_id'] : 0;
    $paymentMethod = $_POST['payment_method'] ?? 'receipt'; // 'wallet' or 'receipt'
    $saveAccount = isset($_POST['save_account']) ? 1 : 0;

    // Resolve specific package selected in form
    $targetPackage = null;
    foreach ($packages as $pack) {
        if ((int)$pack['id'] === $packageId) {
            $targetPackage = $pack;
            break;
        }
    }

    if (empty($uid)) {
        $error = 'Crossfire Game UID parameter is required.';
    } elseif (!$targetPackage) {
        $error = 'Selected digital package is invalid or inactive.';
    } else {
        $price = (float)$targetPackage['price'];
        $ecoins = (int)$targetPackage['ecoins'];
        $bonus = (int)$targetPackage['bonus_ecoins'];
        
        try {
            // Check if user has opted to save this Game Profile
            if ($saveAccount && !empty($nickname)) {
                try {
                    $saveStmt = $pdo->prepare("INSERT INTO game_accounts (user_id, game_uid, nickname, label) VALUES (?, ?, ?, 'Saved UID') ON DUPLICATE KEY UPDATE nickname = ?");
                    $saveStmt->execute([$_SESSION['user_id'], $uid, $nickname, $nickname]);
                } catch (PDOException $ex) {
                    // Ignore duplicate errors
                }
            }

            // Engage Checkout Flows
            if ($paymentMethod === 'wallet') {
                // Check user's current wallet balance
                $walletStmt = $pdo->prepare("SELECT balance, id FROM wallets WHERE user_id = ? FOR UPDATE");
                
                $pdo->beginTransaction();
                $walletStmt->execute([$_SESSION['user_id']]);
                $wallet = $walletStmt->fetch();
                $currentBalance = $wallet ? (float)$wallet['balance'] : 0.00;

                if ($currentBalance < $price) {
                    $error = "Insufficient wallet funds. Current balance: " . formatCurrency($currentBalance) . ". Please top up wallet first.";
                    $pdo->rollBack();
                } else {
                    // Deduct from wallet balance
                    $newBalance = $currentBalance - $price;
                    $updateStmt = $pdo->prepare("UPDATE wallets SET balance = ? WHERE user_id = ?");
                    $updateStmt->execute([$newBalance, $_SESSION['user_id']]);

                    // Generate dynamic Order Reference Code
                    $orderRef = generateReferenceCode('CC-TOPUP');

                    // Insert Top-Up Order in 'completed' state (Instant automated delivery)
                    $orderStmt = $pdo->prepare("INSERT INTO topup_orders (user_id, package_id, amount_ecoins, bonus_ecoins, price, status, uid, game_nickname, reference_code) VALUES (?, ?, ?, ?, ?, 'completed', ?, ?, ?)");
                    $orderStmt->execute([$_SESSION['user_id'], $targetPackage['id'], $ecoins, $bonus, $price, $uid, $nickname, $orderRef]);

                    // Record a wallet transaction details
                    $txRef = generateReferenceCode('CC-PAY');
                    $txStmt = $pdo->prepare("INSERT INTO wallet_transactions (wallet_id, amount, type, reference_code, description, status) VALUES (?, ?, 'purchase', ?, ?, 'completed')");
                    $txStmt->execute([$wallet['id'], -$price, $txRef, "Top-up eCoins bundle (Ref: $orderRef)", 'completed']);

                    // User notification
                    addNotification($_SESSION['user_id'], "eCoins Stockpile Delivered", "Your purchase of $ecoins + $bonus eCoins for Crossfire UID $uid has been finalized instantly via wallet balance pay.");

                    logAction($_SESSION['user_id'], null, "Purchased eCoin Package {$targetPackage['name']} instantly via wallet balance. Ref: $orderRef");

                    $pdo->commit();
                    header("Location: tracking.php?reference=" . $orderRef . "&msg=instant_success");
                    exit;
                }
            } else {
                // Receipt Upload flow
                if (!isset($_FILES['receipt_upload']) || $_FILES['receipt_upload']['error'] === UPLOAD_ERR_NO_FILE) {
                    $error = 'Physical cash payment receipt upload image is mandatory for manual orders.';
                } else {
                    // Process Secure Receipt Upload
                    $uploadResult = uploadReceipt($_FILES['receipt_upload']);
                    if (!$uploadResult['success']) {
                        $error = $uploadResult['error'];
                    } else {
                        // Create pending order
                        $orderRef = generateReferenceCode('CC-TOPUP');
                        $orderStmt = $pdo->prepare("INSERT INTO topup_orders (user_id, package_id, amount_ecoins, bonus_ecoins, price, status, uid, game_nickname, reference_code, receipt_path) VALUES (?, ?, ?, ?, ?, 'pending', ?, ?, ?, ?)");
                        
                        $orderStmt->execute([
                            $_SESSION['user_id'],
                            $targetPackage['id'],
                            $ecoins,
                            $bonus,
                            $price,
                            $uid,
                            $nickname,
                            $orderRef,
                            $uploadResult['path']
                        ]);

                        addNotification($_SESSION['user_id'], "Top-up Request Logged", "Receipt for purchase of $ecoins + $bonus eCoins has been received. Esports Operations is validating the transaction.");

                        logAction($_SESSION['user_id'], null, "Submitted eCoins purchase request (Cash Receipt) Ref: $orderRef");

                        header("Location: tracking.php?reference=" . $orderRef . "&msg=pending_logged");
                        exit;
                    }
                }
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = 'Checkout verification systems offline. Code: TX_ERR';
        }
    }
}
?>

<div class="container">
    <div class="section-header" style="margin-top: 20px;">
        <h2>Engage Top-Up Protocol</h2>
        <p>Operational gate verifying game UID assets and transaction balances.</p>
    </div>

    <!-- Feedback alerts -->
    <?php if (!empty($error)): ?>
        <div style="background: rgba(255, 23, 68, 0.1); border: 1px solid var(--danger); color: var(--danger); font-size: 0.85rem; padding: 14px; border-radius: 8px; margin-bottom: 24px;">
            <i class="fas fa-exclamation-circle" style="margin-right: 6px;"></i> <?php echo $error; ?>
        </div>
    <?php endif; ?>

    <!-- Master checkout grids -->
    <form method="POST" action="topup.php" enctype="multipart/form-data">
        <div class="checkout-container-grid">
            
            <!-- LHS: Interactive form steps -->
            <div class="checkout-flow-panel">
                
                <!-- Step 1: User UID assets -->
                <div class="flow-step-header">
                    <div class="flow-step-number">01</div>
                    <div class="flow-step-title">Identify Game Account</div>
                </div>

                <!-- Saved accounts quick panel -->
                <?php if (!empty($savedAccounts)): ?>
                    <div style="margin-bottom: 20px;">
                        <label class="form-group" style="display: block; font-size: 0.75rem; color: var(--text-secondary); margin-bottom: 6px;">SAVED TARGET COMBATANTS</label>
                        <div class="saved-accounts-list">
                            <?php foreach ($savedAccounts as $acc): ?>
                                <div class="saved-account-tag" data-uid="<?php echo htmlspecialchars($acc['game_uid']); ?>" data-nickname="<?php echo htmlspecialchars($acc['nickname']); ?>">
                                    <div>
                                        <strong style="display: block; font-size: 0.8rem; color: var(--text-primary);"><?php echo htmlspecialchars($acc['nickname']); ?></strong>
                                        <span style="font-size: 0.7rem; color: var(--text-secondary);"><?php echo htmlspecialchars($acc['game_uid']); ?></span>
                                    </div>
                                    <i class="fas fa-crosshairs" style="color: var(--secondary); font-size: 0.7rem;"></i>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                    <div class="form-group">
                        <label for="crossfire_uid">Crossfire UID</label>
                        <input type="text" id="crossfire_uid" name="crossfire_uid" class="form-control-input" placeholder="e.g. 5032890" required value="<?php echo isset($_POST['crossfire_uid']) ? htmlspecialchars($_POST['crossfire_uid']) : ''; ?>">
                    </div>

                    <div class="form-group">
                        <label for="game_nickname">Game Nickname</label>
                        <input type="text" id="game_nickname" name="game_nickname" class="form-control-input" placeholder="e.g. CF_Slayer" required value="<?php echo isset($_POST['game_nickname']) ? htmlspecialchars($_POST['game_nickname']) : ''; ?>">
                    </div>
                </div>

                <div class="form-group" style="display: flex; align-items: center; gap: 8px;">
                    <input type="checkbox" id="save_account" name="save_account" value="1" checked style="accent-color: var(--primary);">
                    <label for="save_account" style="display: inline; margin: 0; font-size: 0.8rem; color: var(--text-secondary); text-transform: none; font-weight: normal; cursor: pointer;">Save profile to dashboard quick selector</label>
                </div>

                <!-- Step 2: Choose Stockpile Package -->
                <div class="flow-step-header" style="margin-top: 40px;">
                    <div class="flow-step-number">02</div>
                    <div class="flow-step-title">Select eCoins Package</div>
                </div>

                <div class="form-group">
                    <label for="package_id">STOCKPILE ARSENAL</label>
                    <select id="package_id" name="package_id" class="form-control-input" style="background-image: none; cursor: pointer;">
                        <?php foreach ($packages as $pack): ?>
                            <?php 
                                $selectedStr = ($pack['id'] == $selectedPackage['id']) ? 'selected' : ''; 
                                $bonusStr = $pack['bonus_ecoins'] > 0 ? " (+{$pack['bonus_ecoins']} Bonus)" : '';
                            ?>
                            <option value="<?php echo $pack['id']; ?>" <?php echo $selectedStr; ?> data-price="<?php echo $pack['price']; ?>" data-ecoins="<?php echo $pack['ecoins']; ?>" data-bonus="<?php echo $pack['bonus_ecoins']; ?>">
                                <?php echo number_format($pack['ecoins']) . " eCoins" . $bonusStr . " - " . formatCurrency($pack['price']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Step 3: Payment Routing System -->
                <div class="flow-step-header" style="margin-top: 40px;">
                    <div class="flow-step-number">03</div>
                    <div class="flow-step-title">Routing & Payment Protocol</div>
                </div>

                <div class="form-group">
                    <label>PAYMENT ROUTING ENGINE</label>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-top: 8px;">
                        
                        <!-- Wallet Option -->
                        <div id="option-wallet" class="payment-method-card" style="border: 1px solid var(--surface-border); border-radius: 8px; padding: 20px; cursor: pointer; transition: var(--transition-smooth); background: var(--bg-deep);">
                            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px;">
                                <span style="font-family: var(--font-heading); font-size: 0.85rem; font-weight: 700;"><i class="fas fa-wallet" style="color: var(--secondary); margin-right: 6px;"></i> WALLET PAY</span>
                                <input type="radio" name="payment_method" value="wallet" style="accent-color: var(--secondary);">
                            </div>
                            <p style="font-size: 0.75rem; color: var(--text-secondary);">Deduct instantly from your active CrossCoin balance. Completed automatically, 0 minutes delivery delay.</p>
                        </div>

                        <!-- Manual receipt Option -->
                        <div id="option-receipt" class="payment-method-card" style="border: 1px solid var(--primary); border-radius: 8px; padding: 20px; cursor: pointer; transition: var(--transition-smooth); background: rgba(255, 90, 0, 0.02);">
                            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px;">
                                <span style="font-family: var(--font-heading); font-size: 0.85rem; font-weight: 700; color: var(--primary);"><i class="fas fa-file-invoice" style="margin-right: 6px;"></i> DIRECT DEPOSIT</span>
                                <input type="radio" name="payment_method" value="receipt" checked style="accent-color: var(--primary);">
                            </div>
                            <p style="font-size: 0.75rem; color: var(--text-secondary);">Transfer funds manually via Bank/Gcash and upload payment receipt image for verification.</p>
                        </div>
                    </div>
                </div>

                <!-- Upload Section (Hidden conditionally via JS or standard visibility, let's keep standard and toggle using basic interactive CSS or minimal JS in main.js) -->
                <div id="receipt-upload-section" class="form-group" style="margin-top: 30px;">
                    <label>UPLOAD DEPOSIT RECEIPT IMAGE</label>
                    <div style="background: rgba(255,255,255,0.01); border: 1px solid var(--surface-border); border-radius: 8px; padding: 20px; margin-bottom: 15px;">
                        <h5 style="font-family: var(--font-heading); font-size: 0.8rem; margin-bottom: 6px; color: var(--primary);"><i class="fas fa-university"></i> PAYMENT DEPOSIT PROTOCOLS</h5>
                        <p style="font-size: 0.75rem; color: var(--text-secondary); line-height: 1.6;">
                            <strong>Gcash Topup HQ:</strong> 0917-888-8888 (CrossCoin Ops)<br>
                            <strong>Direct Bank Wire:</strong> BDO Account # 1092-2830-4820 (CrossCoin Shop)<br>
                            <em>Make your transfer first, take a screenshot of your payment verification, and upload it below.</em>
                        </p>
                    </div>

                    <div class="receipt-upload-dragbox" onclick="document.getElementById('receipt_upload').click();">
                        <i class="fas fa-cloud-upload-alt" style="font-size: 2.2rem; color: var(--text-secondary); margin-bottom: 10px;"></i>
                        <p style="font-size: 0.8rem; color: var(--text-secondary);">Click or drag payment receipt image here</p>
                        <span style="font-size: 0.7rem; color: var(--text-muted);">Allowed formats: JPG, JPEG, PNG (Max size: 5MB)</span>
                        <input type="file" id="receipt_upload" name="receipt_upload" style="display: none;" accept="image/*">
                    </div>

                    <div class="receipt-preview-container">
                        <p style="font-size: 0.75rem; color: var(--text-secondary); margin-bottom: 8px;"><i class="fas fa-eye"></i> Deposit Receipt Visual Preview:</p>
                        <img src="" alt="Receipt preview" class="receipt-preview-img">
                    </div>
                </div>
            </div>

            <!-- RHS: Live checkout values -->
            <div class="checkout-summary-panel">
                <h3 style="font-family: var(--font-heading); font-size: 1rem; text-transform: uppercase; margin-bottom: 15px; border-bottom: 1px solid var(--surface-border); padding-bottom: 10px; color: var(--text-primary);"><i class="fas fa-shield-alt" style="color: var(--primary);"></i> Order Summary</h3>
                
                <table class="checkout-details-table">
                    <tr>
                        <td style="color: var(--text-secondary);">Target Account UID</td>
                        <td id="summary-uid" style="color: var(--text-primary);">TBD</td>
                    </tr>
                    <tr>
                        <td style="color: var(--text-secondary);">Combatant Nickname</td>
                        <td id="summary-nickname" style="color: var(--text-primary);">TBD</td>
                    </tr>
                    <tr>
                        <td style="color: var(--text-secondary);">eCoins Stockpile</td>
                        <td id="summary-coins" style="color: var(--secondary);">0</td>
                    </tr>
                    <tr>
                        <td style="color: var(--text-secondary);">Bonus Allotment</td>
                        <td id="summary-bonus" style="color: var(--success);">0</td>
                    </tr>
                    <tr>
                        <td style="color: var(--text-secondary);">Routing Engine</td>
                        <td id="summary-routing" style="color: var(--primary);">DIRECT DEPOSIT</td>
                    </tr>
                </table>

                <div class="checkout-grand-total">
                    <span class="grand-total-title">Total Charge</span>
                    <span id="summary-total" class="grand-total-price">₱0.00</span>
                </div>

                <button type="submit" class="btn-primary" style="width: 100%; justify-content: center; margin-top: 24px; font-size: 0.9rem;">
                    AUTHORIZE DISPATCH <i class="fas fa-lock" style="margin-left: 6px;"></i>
                </button>

                <p style="font-size: 0.7rem; color: var(--text-muted); text-align: center; margin-top: 15px; line-height: 1.5;">
                    By clicking Authorize Dispatch, you verify this transaction matches server standards. IP address logged.
                </p>
            </div>
        </div>
    </form>
</div>

<!-- Interactive JS calculations specific to topup checkout -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const packageSelect = document.getElementById('package_id');
    const uidInput = document.getElementById('crossfire_uid');
    const nicknameInput = document.getElementById('game_nickname');
    
    // Radios & blocks
    const paymentRadios = document.querySelectorAll('input[name="payment_method"]');
    const paymentCards = document.querySelectorAll('.payment-method-card');
    const uploadSection = document.getElementById('receipt-upload-section');
    
    // Summary elements
    const sumUid = document.getElementById('summary-uid');
    const sumNickname = document.getElementById('summary-nickname');
    const sumCoins = document.getElementById('summary-coins');
    const sumBonus = document.getElementById('summary-bonus');
    const sumRouting = document.getElementById('summary-routing');
    const sumTotal = document.getElementById('summary-total');

    function updateSummary() {
        // UID
        sumUid.textContent = uidInput.value ? uidInput.value : 'TBD';
        
        // Nickname
        sumNickname.textContent = nicknameInput.value ? nicknameInput.value : 'TBD';
        
        // Selected package details
        const selectedOption = packageSelect.options[packageSelect.selectedIndex];
        if (selectedOption) {
            const ecoins = parseInt(selectedOption.getAttribute('data-ecoins'));
            const bonus = parseInt(selectedOption.getAttribute('data-bonus'));
            const price = parseFloat(selectedOption.getAttribute('data-price'));
            
            sumCoins.textContent = ecoins.toLocaleString() + ' eCoins';
            sumBonus.textContent = bonus > 0 ? '+' + bonus.toLocaleString() : 'None';
            sumTotal.textContent = '₱' + price.toFixed(2);
        }

        // Routing payment method display
        const activeRadio = document.querySelector('input[name="payment_method"]:checked');
        if (activeRadio) {
            if (activeRadio.value === 'wallet') {
                sumRouting.textContent = 'INSTANT WALLET PAY';
                sumRouting.style.color = 'var(--secondary)';
                if (uploadSection) uploadSection.style.display = 'none';
            } else {
                sumRouting.textContent = 'DIRECT DEPOSIT';
                sumRouting.style.color = 'var(--primary)';
                if (uploadSection) uploadSection.style.display = 'block';
            }
        }
    }

    // Bind event listeners
    if (packageSelect) packageSelect.addEventListener('change', updateSummary);
    if (uidInput) uidInput.addEventListener('input', updateSummary);
    if (nicknameInput) nicknameInput.addEventListener('input', updateSummary);

    // Radios click trigger card visual updates
    paymentCards.forEach(card => {
        card.addEventListener('click', function() {
            const radio = this.querySelector('input[type="radio"]');
            if (radio) {
                radio.checked = true;
                
                // Clear style
                paymentCards.forEach(c => {
                    c.style.borderColor = 'var(--surface-border)';
                    c.style.background = 'var(--bg-deep)';
                    const title = c.querySelector('span');
                    if (title) title.style.color = 'var(--text-primary)';
                });

                // Apply active style
                if (radio.value === 'wallet') {
                    this.style.borderColor = 'var(--secondary)';
                    this.style.background = 'rgba(0, 240, 255, 0.01)';
                    const title = this.querySelector('span');
                    if (title) title.style.color = 'var(--secondary)';
                } else {
                    this.style.borderColor = 'var(--primary)';
                    this.style.background = 'rgba(255, 90, 0, 0.02)';
                    const title = this.querySelector('span');
                    if (title) title.style.color = 'var(--primary)';
                }

                updateSummary();
            }
        });
    });

    // Run initial update on page load
    updateSummary();

    // Check pre-selected UID triggers
    const savedTags = document.querySelectorAll('.saved-account-tag');
    savedTags.forEach(tag => {
        tag.addEventListener('click', function() {
            // Wait slightly for tag event to populate fields
            setTimeout(updateSummary, 50);
        });
    });
});
</script>

<?php require_once __DIR__ . '/components/footer.php'; ?>
