<?php
/**
 * CrossCoin Shop - Esports Real-Time Order tracking Timeline
 */
$pageTitle = "Order Tracking Timeline";
require_once __DIR__ . '/components/navbar.php';
require_once __DIR__ . '/includes/auth.php';

requireLogin();
checkUserStatus($_SESSION['user_id']);

$error = '';
$order = null;

$reference = trim($_GET['reference'] ?? '');

if (empty($reference)) {
    $error = 'Tracking reference code is missing.';
} else {
    try {
        // Query order and verify client ownership
        $stmt = $pdo->prepare("
            SELECT o.*, p.name as package_name, p.description as package_desc
            FROM topup_orders o
            JOIN promotions p ON o.package_id = p.id
            WHERE o.reference_code = ?
        ");
        $stmt->execute([$reference]);
        $order = $stmt->fetch();

        if (!$order) {
            $error = 'The requested tracking reference was not found on server.';
        } elseif ($order['user_id'] != $_SESSION['user_id'] && !isAdminLoggedIn()) {
            // Guard: block snooping other users' orders
            $error = 'Unauthorized access to transaction ticket files.';
            $order = null;
        }
    } catch (PDOException $e) {
        $error = 'Tracking server offline.';
    }
}
?>

<div class="container">
    <div class="section-header" style="margin-top: 20px;">
        <h2>eCoins Delivery Dispatch Center</h2>
        <p>Live satellite tracking of eCoins replenishment protocols.</p>
    </div>

    <?php if (!empty($error)): ?>
        <div style="background: rgba(255, 23, 68, 0.1); border: 1px solid var(--danger); color: var(--danger); font-size: 0.85rem; padding: 14px; border-radius: 8px; margin-bottom: 24px; text-align: center;">
            <i class="fas fa-satellite-dish" style="font-size: 2rem; margin-bottom: 12px; display: block; color: var(--danger);"></i>
            <h4>Satellite Connection Failed</h4>
            <p style="margin-top: 6px;"><?php echo $error; ?></p>
            <a href="<?php echo BASE_URL; ?>/dashboard.php" class="btn-primary" style="margin-top: 15px;">RETURN TO CONSOLE</a>
        </div>
    <?php elseif ($order): ?>
        
        <?php
            // Evaluate progress bar percentage and active classes
            $pct = 0;
            $step1 = 'active';
            $step2 = '';
            $step3 = '';
            $step4 = '';
            
            $estTime = '10-15 Minutes';
            
            $status = $order['status'];
            if ($status === 'pending') {
                $pct = 5;
                $step1 = 'completed';
                $step2 = 'active';
            } elseif ($status === 'paid') {
                $pct = 33;
                $step1 = 'completed';
                $step2 = 'completed';
                $step3 = 'active';
                $estTime = '5-10 Minutes';
            } elseif ($status === 'processing') {
                $pct = 66;
                $step1 = 'completed';
                $step2 = 'completed';
                $step3 = 'completed';
                $step4 = 'active';
                $estTime = '1-3 Minutes';
            } elseif ($status === 'completed') {
                $pct = 100;
                $step1 = 'completed';
                $step2 = 'completed';
                $step3 = 'completed';
                $step4 = 'completed accent';
                $estTime = 'Delivered!';
            } elseif ($status === 'failed' || $status === 'refunded') {
                $pct = 0;
                $step1 = 'failed';
            }
        ?>

        <!-- 1. Master tracking timeline widget -->
        <div class="timeline-card">
            <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--surface-border); padding-bottom: 15px;">
                <div>
                    <span style="font-size: 0.65rem; color: var(--text-secondary); text-transform: uppercase;">Ticket Reference ID</span>
                    <h3 style="font-family: var(--font-heading); font-size: 1.2rem; color: var(--text-primary); margin-top: 4px;"><?php echo $order['reference_code']; ?></h3>
                </div>
                <div style="text-align: right;">
                    <span style="font-size: 0.65rem; color: var(--text-secondary); text-transform: uppercase;">Estimated Queue time</span>
                    <strong style="font-family: var(--font-heading); font-size: 1.1rem; color: var(--secondary); display: block; margin-top: 4px;"><?php echo $estTime; ?></strong>
                </div>
            </div>

            <!-- Visual Progress line -->
            <?php if ($status !== 'failed' && $status !== 'refunded'): ?>
                <div class="timeline-tracker">
                    <div class="timeline-progress-bar" style="width: calc(<?php echo $pct; ?>% - 80px);"></div>
                    
                    <div class="timeline-step <?php echo $step1; ?>">
                        <div class="timeline-node"><i class="fas fa-receipt" style="font-size: 0.7rem; color: #fff;"></i></div>
                        <span class="timeline-label">Order Logged</span>
                    </div>

                    <div class="timeline-step <?php echo $step2; ?>">
                        <div class="timeline-node"><i class="fas fa-shield-alt" style="font-size: 0.7rem; color: #fff;"></i></div>
                        <span class="timeline-label">Payment Verified</span>
                    </div>

                    <div class="timeline-step <?php echo $step3; ?>">
                        <div class="timeline-node"><i class="fas fa-sync" style="font-size: 0.7rem; color: #fff;"></i></div>
                        <span class="timeline-label">eCoins Dispatched</span>
                    </div>

                    <div class="timeline-step <?php echo $step4; ?>">
                        <div class="timeline-node"><i class="fas fa-check" style="font-size: 0.7rem; color: #fff;"></i></div>
                        <span class="timeline-label">Delivered</span>
                    </div>
                </div>
            <?php else: ?>
                <div style="background: rgba(255, 23, 68, 0.05); border: 1px solid var(--danger); border-radius: 8px; padding: 20px; text-align: center; margin: 30px 0;">
                    <i class="fas fa-ban" style="font-size: 2.2rem; color: var(--danger); margin-bottom: 10px;"></i>
                    <h4 style="color: var(--danger); text-transform: uppercase; font-family: var(--font-heading);">PROTOCOL TERMINATED / REJECTED</h4>
                    <p style="font-size: 0.85rem; color: var(--text-secondary); margin-top: 6px;">
                        This digital transaction could not be processed. This typically occurs due to receipt mismatch or game server coordinates rejection. Check registered wallet balance for refunds.
                    </p>
                </div>
            <?php endif; ?>
        </div>

        <!-- 2. Detailed Purchase metadata & Printable invoice -->
        <div class="checkout-container-grid" id="invoice-details-block">
            
            <!-- LHS: Ticket metrics -->
            <div class="checkout-flow-panel" style="padding: 24px;">
                <h3 style="font-family: var(--font-heading); font-size: 1rem; text-transform: uppercase; margin-bottom: 15px; border-bottom: 1px solid var(--surface-border); padding-bottom: 10px;"><i class="fas fa-file-invoice" style="color: var(--primary);"></i> Transaction Details</h3>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                    <div>
                        <span style="font-size: 0.7rem; color: var(--text-secondary); display: block; text-transform: uppercase;">Game Platform</span>
                        <strong style="font-size: 0.85rem; color: var(--text-primary); display: block; margin-top: 4px;">Crossfire eCoins Direct</strong>
                    </div>
                    <div>
                        <span style="font-size: 0.7rem; color: var(--text-secondary); display: block; text-transform: uppercase;">Recipient Game UID</span>
                        <strong style="font-size: 0.85rem; color: var(--text-primary); display: block; margin-top: 4px;"><?php echo htmlspecialchars($order['uid']); ?></strong>
                    </div>
                    <div style="margin-top: 15px;">
                        <span style="font-size: 0.7rem; color: var(--text-secondary); display: block; text-transform: uppercase;">Soldier Game Nickname</span>
                        <strong style="font-size: 0.85rem; color: var(--text-primary); display: block; margin-top: 4px;"><?php echo htmlspecialchars($order['game_nickname']); ?></strong>
                    </div>
                    <div style="margin-top: 15px;">
                        <span style="font-size: 0.7rem; color: var(--text-secondary); display: block; text-transform: uppercase;">Timestamp Coordinates</span>
                        <strong style="font-size: 0.85rem; color: var(--text-primary); display: block; margin-top: 4px;"><?php echo date('M d, Y H:i:s', strtotime($order['created_at'])); ?></strong>
                    </div>
                </div>

                <div style="margin-top: 25px; border-top: 1px solid var(--surface-border); padding-top: 20px;">
                    <span style="font-size: 0.7rem; color: var(--text-secondary); display: block; text-transform: uppercase; margin-bottom: 10px;">PROVABLE PAYMENT RECEIPT INVOICE</span>
                    <?php if (!empty($order['receipt_path'])): ?>
                        <div style="display: flex; align-items: center; gap: 15px; background: var(--bg-deep); padding: 12px; border: 1px solid var(--surface-border); border-radius: 6px;">
                            <i class="fas fa-image" style="font-size: 1.8rem; color: var(--secondary);"></i>
                            <div>
                                <span style="font-size: 0.75rem; color: var(--text-primary); display: block; font-weight: 600;">Manual Receipt screenshot</span>
                                <span style="font-size: 0.65rem; color: var(--text-secondary); display: block;">Uploaded file path: <?php echo htmlspecialchars($order['receipt_path']); ?></span>
                            </div>
                            <a href="<?php echo BASE_URL . '/' . htmlspecialchars($order['receipt_path']); ?>" target="_blank" class="btn-secondary" style="padding: 6px 12px; font-size: 0.65rem; margin-left: auto;">
                                VIEW IMAGE <i class="fas fa-external-link-alt" style="font-size: 0.6rem;"></i>
                            </a>
                        </div>
                    <?php else: ?>
                        <div style="display: flex; align-items: center; gap: 15px; background: rgba(0, 240, 255, 0.02); padding: 12px; border: 1px solid rgba(0, 240, 255, 0.1); border-radius: 6px;">
                            <i class="fas fa-wallet" style="font-size: 1.8rem; color: var(--secondary);"></i>
                            <div>
                                <span style="font-size: 0.75rem; color: var(--text-primary); display: block; font-weight: 600;">Wallet pay Verification</span>
                                <span style="font-size: 0.65rem; color: var(--text-secondary); display: block;">Debited instantly from user funds. Provable signature generated.</span>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- RHS: Receipt breakdown -->
            <div class="checkout-summary-panel">
                <h3 style="font-family: var(--font-heading); font-size: 1rem; text-transform: uppercase; margin-bottom: 15px; border-bottom: 1px solid var(--surface-border); padding-bottom: 10px; color: var(--text-primary);"><i class="fas fa-file-invoice-dollar" style="color: var(--primary);"></i> eCoins Invoice</h3>
                
                <table class="checkout-details-table">
                    <tr>
                        <td style="color: var(--text-secondary);"><?php echo htmlspecialchars($order['package_name']); ?></td>
                        <td style="color: var(--text-primary);"><?php echo number_format($order['amount_ecoins']); ?> eCoins</td>
                    </tr>
                    <tr>
                        <td style="color: var(--text-secondary);">Promotional Bonus</td>
                        <td style="color: var(--success);">+<?php echo number_format($order['bonus_ecoins']); ?> eCoins</td>
                    </tr>
                    <tr>
                        <td style="color: var(--text-secondary);">Verification Charge</td>
                        <td style="color: var(--text-primary);">FREE</td>
                    </tr>
                </table>

                <div class="checkout-grand-total">
                    <span class="grand-total-title">Total Charge</span>
                    <span class="grand-total-price"><?php echo formatCurrency((float)$order['price']); ?></span>
                </div>

                <div style="display: flex; flex-direction: column; gap: 10px; margin-top: 24px;">
                    <button onclick="window.print();" class="btn-secondary" style="width: 100%; justify-content: center; font-size: 0.8rem;">
                        PRINT TICKET INVOICE <i class="fas fa-print" style="margin-left: 6px;"></i>
                    </button>
                    <a href="<?php echo BASE_URL; ?>/dashboard.php" class="btn-primary" style="width: 100%; justify-content: center; font-size: 0.8rem; background: var(--bg-main); border: 1px solid var(--surface-border); box-shadow: none;">
                        TACTICAL HUB CONSOLE <i class="fas fa-arrow-right" style="margin-left: 6px;"></i>
                    </a>
                </div>
            </div>
        </div>

        <!-- Print-only invoice helper stylesheet -->
        <style>
            @media print {
                body {
                    background: white !important;
                    color: black !important;
                }
                .main-navbar, .esports-footer, button, .btn-primary, .btn-secondary, .timeline-card, .esports-grid-overlay {
                    display: none !important;
                }
                .container {
                    width: 100% !important;
                    max-width: 100% !important;
                    margin: 0 !important;
                    padding: 0 !important;
                }
                #invoice-details-block {
                    display: block !important;
                }
                .checkout-flow-panel, .checkout-summary-panel {
                    border: none !important;
                    background: transparent !important;
                    box-shadow: none !important;
                    width: 100% !important;
                    color: black !important;
                }
                .form-group, .checkout-grand-total, .checkout-details-table td {
                    color: black !important;
                }
            }
        </style>

    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/components/footer.php'; ?>
