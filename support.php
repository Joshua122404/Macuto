<?php
/**
 * CrossCoin Shop - Player Support Channel
 */
$pageTitle = "Soldier Help Center";
require_once __DIR__ . '/components/navbar.php';

$successMsg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize($_POST['support_name'] ?? '');
    $email = sanitize($_POST['support_email'] ?? '');
    $ref = sanitize($_POST['support_ref'] ?? 'None');
    $query = sanitize($_POST['support_query'] ?? '');
    
    // Simulate query ticket logging
    if (!empty($name) && !empty($email) && !empty($query)) {
        $successMsg = "Tactical support ticket filed successfully! Reference code generated. Operations will reach out to $email shortly.";
    }
}
?>

<div class="container">
    <div class="section-header" style="margin-top: 20px;">
        <h2>Soldier Support HQ</h2>
        <p>Operational troubleshooting, ticket logging, and billing resolutions.</p>
    </div>

    <!-- Feedback banner -->
    <?php if (!empty($successMsg)): ?>
        <div style="background: rgba(0, 230, 118, 0.1); border: 1px solid var(--success); color: var(--success); font-size: 0.85rem; padding: 14px; border-radius: 8px; margin-bottom: 24px;">
            <i class="fas fa-check-circle" style="margin-right: 6px;"></i> <?php echo $successMsg; ?>
        </div>
    <?php endif; ?>

    <div class="checkout-container-grid">
        
        <!-- LHS: Support Ticket Form -->
        <div class="checkout-flow-panel" style="padding: 30px;">
            <div class="flow-step-header" style="margin-bottom: 20px;">
                <div class="flow-step-number"><i class="fas fa-envelope-open" style="font-size: 0.85rem;"></i></div>
                <div class="flow-step-title">File Support Request</div>
            </div>

            <form method="POST" action="support.php">
                <div class="form-group">
                    <label for="support_name">Soldier Name</label>
                    <input type="text" id="support_name" name="support_name" class="form-control-input" placeholder="e.g. Sgt. Miller" required>
                </div>

                <div class="form-group">
                    <label for="support_email">Combat Coordinates Email</label>
                    <input type="email" id="support_email" name="support_email" class="form-control-input" placeholder="e.g. miller@crossfire.com" required>
                </div>

                <div class="form-group">
                    <label for="support_ref">Transaction reference ID (Optional)</label>
                    <input type="text" id="support_ref" name="support_ref" class="form-control-input" placeholder="e.g. CC-TOPUP-2026...">
                </div>

                <div class="form-group">
                    <label for="support_query">Support query details</label>
                    <textarea id="support_query" name="support_query" class="form-control-input" rows="5" placeholder="Specify your transaction problem or wallet replenish issue..." required style="resize: vertical;"></textarea>
                </div>

                <button type="submit" class="btn-primary" style="width: 100%; justify-content: center; margin-top: 10px;">
                    FILE TACTICAL TICKET <i class="fas fa-paper-plane" style="margin-left: 6px;"></i>
                </button>
            </form>
        </div>

        <!-- RHS: FAQ Grid -->
        <div>
            <h3 style="font-family: var(--font-heading); font-size: 1.1rem; text-transform: uppercase; margin-bottom: 20px; border-left: 3px solid var(--secondary); padding-left: 10px;"><i class="fas fa-question-circle" style="color: var(--secondary);"></i> Tactical FAQ</h3>
            
            <div style="display: flex; flex-direction: column; gap: 15px;">
                <div style="background: var(--surface-card); border: 1px solid var(--surface-border); border-radius: 8px; padding: 16px;">
                    <h4 style="font-family: var(--font-heading); font-size: 0.85rem; color: var(--text-primary); text-transform: uppercase; margin-bottom: 8px;">How long does direct eCoins delivery take?</h4>
                    <p style="font-size: 0.75rem; color: var(--text-secondary); line-height: 1.5;">
                        Top-ups paid using your active wallet balance are delivered automatically and instantly. Manual receipt transfers are reviewed and processed by operators inside 5 to 15 minutes.
                    </p>
                </div>

                <div style="background: var(--surface-card); border: 1px solid var(--surface-border); border-radius: 8px; padding: 16px;">
                    <h4 style="font-family: var(--font-heading); font-size: 0.85rem; color: var(--text-primary); text-transform: uppercase; margin-bottom: 8px;">What if I input the wrong Crossfire game UID?</h4>
                    <p style="font-size: 0.75rem; color: var(--text-secondary); line-height: 1.5;">
                        To maintain absolute delivery speed, orders directed to existing UIDs cannot be recalled. Double-check your character coordinates in the game client before dispatching funds.
                    </p>
                </div>

                <div style="background: var(--surface-card); border: 1px solid var(--surface-border); border-radius: 8px; padding: 16px;">
                    <h4 style="font-family: var(--font-heading); font-size: 0.85rem; color: var(--text-primary); text-transform: uppercase; margin-bottom: 8px;">How do I recharge my active wallet balance?</h4>
                    <p style="font-size: 0.75rem; color: var(--text-secondary); line-height: 1.5;">
                        Navigate to the Wallet tab, click "Recharge Balance", choose your replenishment tier, perform the cash deposit via GCash/BDO, upload the receipt image, and submit it for speedy approval.
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/components/footer.php'; ?>
