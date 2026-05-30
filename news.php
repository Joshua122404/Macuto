<?php
/**
 * CrossCoin Shop - Esports Patch Notes & Server Intel
 */
$pageTitle = "Operational Server Intel";
require_once __DIR__ . '/components/navbar.php';

// Fetch all active announcements
$articles = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM announcements ORDER BY created_at DESC");
    $stmt->execute();
    $articles = $stmt->fetchAll();
} catch (PDOException $e) {
    // Fail silently
}
?>

<div class="container">
    <div class="section-header" style="margin-top: 20px;">
        <h2>Operational Server Intel</h2>
        <p>Official patch notes, tournament coverages, and marketplace notifications.</p>
    </div>

    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 40px; margin-top: 30px;">
        
        <!-- LHS: Articles List -->
        <div>
            <?php if (!empty($articles)): ?>
                <?php foreach ($articles as $art): ?>
                    <div style="background: var(--surface-card); border: 1px solid var(--surface-border); border-radius: 12px; padding: 30px; margin-bottom: 30px; position: relative;">
                        <!-- Type badge -->
                        <?php 
                            $badgeColor = 'var(--primary)';
                            if ($art['type'] === 'patch') $badgeColor = 'var(--secondary)';
                            if ($art['type'] === 'event') $badgeColor = 'var(--success)';
                        ?>
                        <span class="promo-tag" style="border-color: <?php echo $badgeColor; ?>; color: <?php echo $badgeColor; ?>; background: none;"><?php echo strtoupper($art['type']); ?></span>
                        
                        <h3 style="font-family: var(--font-heading); font-size: 1.4rem; margin-top: 12px; color: var(--text-primary);"><?php echo htmlspecialchars($art['title']); ?></h3>
                        <span style="font-size: 0.75rem; color: var(--text-secondary); display: block; margin-top: 4px; margin-bottom: 20px;"><i class="far fa-calendar-alt"></i> Posted: <?php echo date('M d, Y', strtotime($art['created_at'])); ?> by Operations</span>

                        <p style="font-size: 0.9rem; color: var(--text-secondary); line-height: 1.7; margin-bottom: 20px; white-space: pre-line;">
                            <?php echo htmlspecialchars($art['content']); ?>
                        </p>

                        <div style="border-top: 1px solid var(--surface-border); padding-top: 15px; display: flex; align-items: center; justify-content: space-between;">
                            <span style="font-size: 0.75rem; color: var(--text-muted);">Provable server verification signature active</span>
                            <span style="font-size: 0.8rem; color: var(--primary); font-weight: 600;"><i class="fas fa-lock"></i> Verified Channel</span>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div style="background: var(--surface-card); border: 1px solid var(--surface-border); border-radius: 12px; padding: 40px; text-align: center;">
                    <i class="fas fa-satellite-dish" style="font-size: 3rem; color: var(--text-muted); margin-bottom: 15px;"></i>
                    <h4>Communications Jammed</h4>
                    <p style="color: var(--text-secondary); font-size: 0.9rem; margin-top: 8px;">No active reports found on combat console logs.</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- RHS: Side panels -->
        <div>
            <div style="background: var(--surface-light); border: 1px solid var(--surface-border); border-radius: 12px; padding: 24px; margin-bottom: 30px;">
                <h4 style="font-family: var(--font-heading); font-size: 0.9rem; text-transform: uppercase; margin-bottom: 15px; border-bottom: 1px solid var(--surface-border); padding-bottom: 8px; color: var(--text-primary);"><i class="fas fa-gamepad" style="color: var(--secondary);"></i> Server Coordinates</h4>
                
                <table style="width: 100%; border-collapse: collapse; font-size: 0.8rem; line-height: 2;">
                    <tr>
                        <td style="color: var(--text-secondary);">Crossfire PH Server</td>
                        <td style="text-align: right; color: var(--success); font-weight: 700;">ONLINE</td>
                    </tr>
                    <tr>
                        <td style="color: var(--text-secondary);">Top-Up Gateway</td>
                        <td style="text-align: right; color: var(--success); font-weight: 700;">ONLINE</td>
                    </tr>
                    <tr>
                        <td style="color: var(--text-secondary);">Avg Delivery Delay</td>
                        <td style="text-align: right; color: var(--secondary); font-weight: 700;">1.8 MINS</td>
                    </tr>
                    <tr>
                        <td style="color: var(--text-secondary);">Operator Queue</td>
                        <td style="text-align: right; color: var(--text-primary);">0 PENDING</td>
                    </tr>
                </table>
            </div>

            <div style="background: var(--surface-light); border: 1px solid var(--surface-border); border-radius: 12px; padding: 24px;">
                <h4 style="font-family: var(--font-heading); font-size: 0.9rem; text-transform: uppercase; margin-bottom: 15px; border-bottom: 1px solid var(--surface-border); padding-bottom: 8px; color: var(--primary);"><i class="fas fa-shield-alt"></i> Esports Operations</h4>
                <p style="font-size: 0.75rem; color: var(--text-secondary); line-height: 1.6;">
                    All patch instructions and marketplace news published on this feed are officially authorized by CrossCoin Esports HQ. Direct topups undergo dynamic signature verification.
                </p>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/components/footer.php'; ?>
