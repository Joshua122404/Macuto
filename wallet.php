<?php
/**
 * CrossCoin Shop - Combatant Wallet Control Center
 */
$pageTitle = "Gamer Wallet Protocol";
require_once __DIR__ . '/components/navbar.php';
require_once __DIR__ . '/includes/auth.php';

requireLogin();
checkUserStatus($_SESSION['user_id']);

$error = '';
$success = '';

// 1. Fetch User Wallet Balance
try {
    $stmt = $pdo->prepare("SELECT * FROM wallets WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $wallet = $stmt->fetch();
    
    if (!$wallet) {
        // Fallback: Create wallet on the fly if missing (structural safety)
        $insStmt = $pdo->prepare("INSERT INTO wallets (user_id, balance) VALUES (?, 0.00)");
        $insStmt->execute([$_SESSION['user_id']]);
        $wallet = ['id' => $pdo->lastInsertId(), 'balance' => 0.00];
    }
} catch (PDOException $e) {
    exit("Wallet validation offline.");
}

// 2. Handle Wallet Balance Recharge Submission (receipt deposit)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_recharge'])) {
    $amount = (float)($_POST['recharge_amount'] ?? 0.00);
    
    if ($amount <= 0.00) {
        $error = 'Specify a valid deposit replenishment amount.';
    } elseif (!isset($_FILES['receipt_upload']) || $_FILES['receipt_upload']['error'] === UPLOAD_ERR_NO_FILE) {
        $error = 'Physical cash transfer screenshot/receipt is required for recharges.';
    } else {
        try {
            // Process Receipt Upload
            $uploadResult = uploadReceipt($_FILES['receipt_upload']);
            if (!$uploadResult['success']) {
                $error = $uploadResult['error'];
            } else {
                $txRef = generateReferenceCode('CC-RECH');
                
                // Record pending transaction
                $txStmt = $pdo->prepare("INSERT INTO wallet_transactions (wallet_id, amount, type, reference_code, description, status, receipt_path) VALUES (?, ?, 'deposit', ?, ?, 'pending', ?)");
                
                $txStmt->execute([
                    $wallet['id'],
                    $amount,
                    $txRef,
                    "Replenish balance deposit (Cash Ref)",
                    $uploadResult['path']
                ]);

                addNotification($_SESSION['user_id'], "Recharge Receipt Pending", "Your deposit of " . formatCurrency($amount) . " is being validated by operations.");

                logAction($_SESSION['user_id'], null, "Submitted wallet deposit recharge request ($amount) Ref: $txRef");

                $success = "Deposit receipt uploaded successfully! Reference ID: $txRef. Funds will reflect immediately once operations verifies the receipt.";
                
                // Refresh balance values
                $stmt = $pdo->prepare("SELECT * FROM wallets WHERE user_id = ?");
                $stmt->execute([$_SESSION['user_id']]);
                $wallet = $stmt->fetch();
            }
        } catch (PDOException $e) {
            $error = 'Recharge gateway offline. Try again later.';
        }
    }
}

// 3. Fetch Personal Transaction Archives
$transactions = [];
try {
    $txQuery = $pdo->prepare("
        SELECT * FROM wallet_transactions 
        WHERE wallet_id = ? 
        ORDER BY created_at DESC 
        LIMIT 20
    ");
    $txQuery->execute([$wallet['id']]);
    $transactions = $txQuery->fetchAll();
} catch (PDOException $e) {
    // Silently continue
}
?>

<div class="container">
    <div class="section-header" style="margin-top: 20px;">
        <h2>Financial Command Console</h2>
        <p>Operational logs and balance replenishments for faster eCoins checkouts.</p>
    </div>

    <!-- Notifications alerts -->
    <?php if (!empty($error)): ?>
        <div style="background: rgba(255, 23, 68, 0.1); border: 1px solid var(--danger); color: var(--danger); font-size: 0.85rem; padding: 14px; border-radius: 8px; margin-bottom: 24px;">
            <i class="fas fa-exclamation-circle" style="margin-right: 6px;"></i> <?php echo $error; ?>
        </div>
    <?php endif; ?>
    <?php if (!empty($success)): ?>
        <div style="background: rgba(0, 230, 118, 0.1); border: 1px solid var(--success); color: var(--success); font-size: 0.85rem; padding: 14px; border-radius: 8px; margin-bottom: 24px;">
            <i class="fas fa-check-circle" style="margin-right: 6px;"></i> <?php echo $success; ?>
        </div>
    <?php endif; ?>

    <!-- Master Layout Grid -->
    <div class="checkout-container-grid">
        
        <!-- LHS: Quick Stats & Transaction Logs -->
        <div>
            <!-- Premium balance card -->
            <div class="wallet-premium-card">
                <span style="font-family: var(--font-heading); font-size: 0.75rem; text-transform: uppercase; color: var(--text-secondary); letter-spacing: 1px;">COMBAT READY FUNDS</span>
                <div class="wallet-balance-row" style="margin-top: 8px;">
                    <div class="wallet-balance-amount"><?php echo formatCurrency((float)$wallet['balance']); ?></div>
                    <button class="btn-primary" onclick="openModal('recharge-modal');" style="padding: 10px 20px; font-size: 0.8rem;"><i class="fas fa-plus-circle"></i> RECHARGE BALANCE</button>
                </div>
            </div>

            <!-- Transaction Logs -->
            <h3 style="font-family: var(--font-heading); font-size: 1.1rem; text-transform: uppercase; margin-bottom: 20px; border-left: 3px solid var(--secondary); padding-left: 10px;"><i class="fas fa-history" style="color: var(--secondary);"></i> Transaction Records</h3>
            
            <div class="esports-table-wrapper">
                <table class="esports-table">
                    <thead>
                        <tr>
                            <th>Protocol Time</th>
                            <th>Reference</th>
                            <th>Operational Type</th>
                            <th>Amount</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($transactions)): ?>
                            <?php foreach ($transactions as $tx): ?>
                                <?php 
                                    $amountFloat = (float)$tx['amount'];
                                    $typeLabel = '';
                                    $amountColor = '';
                                    if ($tx['type'] === 'deposit') {
                                        $typeLabel = '<i class="fas fa-arrow-down" style="color: var(--success); margin-right: 6px;"></i> DEPOSIT';
                                        $amountColor = 'color: var(--success); font-weight: 700;';
                                        $formattedAmount = '+' . formatCurrency($amountFloat);
                                    } elseif ($tx['type'] === 'purchase') {
                                        $typeLabel = '<i class="fas fa-arrow-up" style="color: var(--danger); margin-right: 6px;"></i> DEBIT';
                                        $amountColor = 'color: var(--text-primary);';
                                        $formattedAmount = formatCurrency($amountFloat);
                                    } elseif ($tx['type'] === 'refund') {
                                        $typeLabel = '<i class="fas fa-undo" style="color: var(--info); margin-right: 6px;"></i> REFUND';
                                        $amountColor = 'color: var(--info); font-weight: 700;';
                                        $formattedAmount = '+' . formatCurrency($amountFloat);
                                    } else {
                                        $typeLabel = '<i class="fas fa-cogs" style="margin-right: 6px;"></i> ADJUST';
                                        $amountColor = $amountFloat >= 0 ? 'color: var(--success);' : 'color: var(--danger);';
                                        $formattedAmount = ($amountFloat >= 0 ? '+' : '') . formatCurrency($amountFloat);
                                    }
                                ?>
                                <tr>
                                    <td style="color: var(--text-secondary);"><?php echo date('M d, Y H:i', strtotime($tx['created_at'])); ?></td>
                                    <td style="font-family: monospace; font-size: 0.8rem;"><?php echo $tx['reference_code']; ?></td>
                                    <td><?php echo $typeLabel; ?></td>
                                    <td style="<?php echo $amountColor; ?>"><?php echo $formattedAmount; ?></td>
                                    <td>
                                        <span class="status-pill <?php echo $tx['status']; ?>">
                                            <?php echo $tx['status']; ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" style="text-align: center; padding: 30px; color: var(--text-secondary);">
                                    <i class="fas fa-folder-open" style="font-size: 2rem; margin-bottom: 12px; display: block; color: var(--text-muted);"></i>
                                    No balance adjustments or cash recharges found.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- RHS: Quick Deposit Instructions panel -->
        <div class="checkout-summary-panel">
            <h3 style="font-family: var(--font-heading); font-size: 1rem; text-transform: uppercase; margin-bottom: 15px; border-bottom: 1px solid var(--surface-border); padding-bottom: 10px; color: var(--text-primary);"><i class="fas fa-info-circle" style="color: var(--primary);"></i> Recharge Instructions</h3>
            
            <p style="font-size: 0.8rem; color: var(--text-secondary); line-height: 1.6; margin-bottom: 15px;">
                Replenishing your active CrossCoin wallet balance ensures instant, manual-free, automated deliveries of eCoins packages at checkout.
            </p>

            <div style="background: var(--bg-main); border: 1px solid var(--surface-border); border-radius: 6px; padding: 12px; margin-bottom: 20px;">
                <span style="font-size: 0.7rem; font-weight: 700; color: var(--primary); display: block; text-transform: uppercase;">FAST GCASH WALLET</span>
                <strong style="font-size: 0.9rem; color: var(--text-primary); margin-top: 4px; display: block;">0917-888-8888</strong>
                <span style="font-size: 0.65rem; color: var(--text-muted);">A/C Name: CrossCoin Shop Admin</span>
            </div>

            <div style="background: var(--bg-main); border: 1px solid var(--surface-border); border-radius: 6px; padding: 12px; margin-bottom: 20px;">
                <span style="font-size: 0.7rem; font-weight: 700; color: var(--info); display: block; text-transform: uppercase;">BANK TRANSFER WIRE</span>
                <strong style="font-size: 0.9rem; color: var(--text-primary); margin-top: 4px; display: block;">1092-2830-4820</strong>
                <span style="font-size: 0.65rem; color: var(--text-muted);">A/C Name: CrossCoin Shop Inc. (BDO)</span>
            </div>

            <button class="btn-primary" onclick="openModal('recharge-modal');" style="width: 100%; justify-content: center; font-size: 0.85rem;">
                RECHARGE PROTOCOL <i class="fas fa-rocket" style="margin-left: 6px;"></i>
            </button>
        </div>
    </div>
</div>

<!-- Dynamic Overlay Recharge Modal Dialog -->
<div id="recharge-modal" class="esports-modal-overlay">
    <div class="esports-modal">
        <div class="esports-modal-header">
            <h3>RECHARGE PROTOCOL</h3>
            <button class="esports-modal-close">&times;</button>
        </div>

        <form method="POST" action="wallet.php" enctype="multipart/form-data">
            <input type="hidden" name="action_recharge" value="1">
            
            <div class="form-group">
                <label for="recharge_amount">Deposit Amount (₱)</label>
                <select id="recharge_amount" name="recharge_amount" class="form-control-input" required style="cursor: pointer;">
                    <option value="10.00">₱10.00 PHP - Starter Replenish</option>
                    <option value="50.00">₱50.00 PHP - Soldier Stock</option>
                    <option value="100.00" selected>₱100.00 PHP - Commander Tier (Recommended)</option>
                    <option value="250.00">₱250.00 PHP - Squad Bundle</option>
                    <option value="500.00">₱500.00 PHP - Legendary Vanguard</option>
                </select>
            </div>

            <div class="form-group">
                <label>Deposit Receipt screenshot</label>
                <div class="receipt-upload-dragbox" onclick="document.getElementById('modal_receipt_upload').click();" style="padding: 24px 10px;">
                    <i class="fas fa-file-image" style="font-size: 1.8rem; color: var(--text-secondary); margin-bottom: 8px;"></i>
                    <p style="font-size: 0.75rem; color: var(--text-secondary);">Select GCash / Transfer Receipt image</p>
                    <input type="file" id="modal_receipt_upload" name="receipt_upload" style="display: none;" accept="image/*" required>
                </div>
            </div>

            <button type="submit" class="btn-primary" style="width: 100%; justify-content: center; margin-top: 15px;">
                SUBMIT DEPOSIT RECEIPT <i class="fas fa-upload" style="margin-left: 6px;"></i>
            </button>
        </form>
    </div>
</div>

<script>
// Specific triggers inside wallet
document.addEventListener('DOMContentLoaded', function() {
    const modalReceiptInput = document.getElementById('modal_receipt_upload');
    const modalDragboxText = document.querySelector('#recharge-modal .receipt-upload-dragbox p');

    if (modalReceiptInput && modalDragboxText) {
        modalReceiptInput.addEventListener('change', function() {
            if (this.files[0]) {
                modalDragboxText.textContent = `Selected: ${this.files[0].name}`;
                modalDragboxText.style.color = 'var(--secondary)';
            }
        });
    }
});
</script>

<?php require_once __DIR__ . '/components/footer.php'; ?>
