<?php
/**
 * CrossCoin Shop - Active Esports Promotions Campaigns
 */
$pageTitle = "Seasonal Esports Campaigns";
require_once __DIR__ . '/components/navbar.php';

// Fetch active featured packages
try {
    $stmt = $pdo->prepare("SELECT * FROM promotions WHERE is_active = 1 AND is_featured = 1 ORDER BY price ASC");
    $stmt->execute();
    $featuredPacks = $stmt->fetchAll();
} catch (PDOException $e) {
    $featuredPacks = [];
}

// Fetch general active packages
try {
    $stmt = $pdo->prepare("SELECT * FROM promotions WHERE is_active = 1 ORDER BY price ASC");
    $stmt->execute();
    $allPacks = $stmt->fetchAll();
} catch (PDOException $e) {
    $allPacks = [];
}
?>

<div class="container">
    <div class="section-header" style="margin-top: 20px;">
        <h2>Active Combat Campaigns</h2>
        <p>Operational battle bonuses and exclusive eCoin packages for tournament players.</p>
    </div>

    <!-- Featured Campaign Banners -->
    <h3 style="font-family: var(--font-heading); font-size: 1.2rem; text-transform: uppercase; margin-bottom: 20px; border-left: 3px solid var(--secondary); padding-left: 10px;"><i class="fas fa-crown" style="color: var(--secondary);"></i> Featured Commander Bundles</h3>
    
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(360px, 1fr)); gap: 30px; margin-bottom: 50px;">
        <?php if (!empty($featuredPacks)): ?>
            <?php foreach ($featuredPacks as $pack): ?>
                <div class="promo-panel-card" style="padding: 30px; border-color: var(--secondary); background: linear-gradient(135deg, rgba(22, 25, 35, 0.95) 0%, rgba(13, 15, 23, 0.95) 100%);">
                    <span class="promo-tag" style="background: rgba(0, 240, 255, 0.1); border-color: var(--secondary); color: var(--secondary);"><i class="fas fa-star"></i> RECOMMENDED</span>
                    <h3 style="font-size: 1.5rem; margin-top: 10px;"><?php echo htmlspecialchars($pack['name']); ?></h3>
                    <p style="font-size: 0.9rem; margin-top: 8px;"><?php echo htmlspecialchars($pack['description']); ?></p>
                    
                    <div style="margin: 20px 0; padding: 15px; background: var(--bg-main); border: 1px solid var(--surface-border); border-radius: 8px; display: flex; justify-content: space-between; align-items: center;">
                        <div>
                            <span style="font-size: 0.65rem; color: var(--text-secondary); text-transform: uppercase; display: block;">BUNDLE STOCK</span>
                            <strong style="font-family: var(--font-heading); font-size: 1.4rem; color: var(--text-primary);"><?php echo number_format($pack['ecoins']); ?> <span style="font-size: 0.8rem; color: var(--secondary);">eCoins</span></strong>
                        </div>
                        <div style="text-align: right;">
                            <span style="font-size: 0.65rem; color: var(--text-secondary); text-transform: uppercase; display: block;">PROMO BONUS</span>
                            <strong style="font-family: var(--font-heading); font-size: 1.1rem; color: var(--success);">+<?php echo number_format($pack['bonus_ecoins']); ?></strong>
                        </div>
                    </div>

                    <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 20px;">
                        <span style="font-family: var(--font-heading); font-size: 1.4rem; font-weight: 900; color: var(--text-primary);"><?php echo formatCurrency($pack['price']); ?></span>
                        <a href="<?php echo BASE_URL; ?>/topup.php?package_id=<?php echo $pack['id']; ?>" class="btn-primary" style="box-shadow: 0 4px 14px rgba(0, 240, 255, 0.25); background: linear-gradient(135deg, var(--secondary) 0%, #00a4b0 100%); color: #000;">
                            SECURE BUNDLE <i class="fas fa-lock" style="margin-left: 4px;"></i>
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p style="grid-column: 1 / -1; font-size: 0.85rem; color: var(--text-secondary); text-align: center;">No featured campaigns loaded.</p>
        <?php endif; ?>
    </div>

    <!-- Full Catalogue Display -->
    <h3 style="font-family: var(--font-heading); font-size: 1.2rem; text-transform: uppercase; margin-bottom: 20px; border-left: 3px solid var(--primary); padding-left: 10px;"><i class="fas fa-shopping-bag" style="color: var(--primary);"></i> Complete eCoins Bundles Grid</h3>
    
    <div class="packages-grid">
        <?php foreach ($allPacks as $pack): ?>
            <?php 
                $isFeatured = (bool)$pack['is_featured'];
                $cardClass = $isFeatured ? 'package-card featured-card' : 'package-card';
            ?>
            <div class="<?php echo $cardClass; ?>">
                <div>
                    <div class="package-icon-container">
                        <i class="fas fa-gem"></i>
                    </div>

                    <div class="package-coins-amount"><?php echo number_format($pack['ecoins']); ?></div>
                    <div style="font-family: var(--font-heading); font-size: 0.85rem; color: var(--text-secondary); margin-bottom: 12px; text-transform: uppercase;">eCoins</div>
                    
                    <?php if ((int)$pack['bonus_ecoins'] > 0): ?>
                        <span class="package-bonus-label">+<?php echo number_format($pack['bonus_ecoins']); ?> Bonus Coins</span>
                    <?php else: ?>
                        <span class="package-bonus-label" style="background: rgba(255,255,255,0.02); border-color: var(--surface-border); color: var(--text-secondary);">Standard Pack</span>
                    <?php endif; ?>

                    <p class="package-description"><?php echo htmlspecialchars($pack['description']); ?></p>
                </div>

                <div>
                    <div class="package-price-row">
                        <span class="package-price-label">Price</span>
                        <span class="package-price-value"><?php echo formatCurrency($pack['price']); ?></span>
                    </div>
                    <a href="<?php echo BASE_URL; ?>/topup.php?package_id=<?php echo $pack['id']; ?>">
                        <button class="package-purchase-btn">TOP-UP NOW</button>
                    </a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<?php require_once __DIR__ . '/components/footer.php'; ?>
