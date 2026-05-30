<?php
/**
 * CrossCoin Shop - Elite Esports Landing Page
 */
$pageTitle = "Esports Top-Up Ecosystem";
require_once __DIR__ . '/components/navbar.php';

// Fetch active packages from Database
try {
    $stmt = $pdo->prepare("SELECT * FROM promotions WHERE is_active = 1 ORDER BY price ASC");
    $stmt->execute();
    $packages = $stmt->fetchAll();
} catch (PDOException $e) {
    $packages = []; // Fallback empty
}

// Fetch active announcements for showcase
try {
    $stmt = $pdo->prepare("SELECT * FROM announcements ORDER BY created_at DESC LIMIT 2");
    $stmt->execute();
    $announcements = $stmt->fetchAll();
} catch (PDOException $e) {
    $announcements = [];
}
?>

<!-- 1. HIGH-OCTANE HERO SEGMENT -->
<section class="hero-wrapper">
    <div class="container hero-grid">
        <div class="hero-text">
            <div class="promo-tag"><i class="fas fa-bolt"></i> Operational Protocol Active</div>
            <h1>Empower Your Arsenal With <span>CrossCoins</span></h1>
            <p>Direct-to-UID game currency top-up ecosystem designed for competitive Crossfire squads. Safe verification, live status timelines, and premium wallet bonuses.</p>
            <div class="hero-actions">
                <a href="#packages-section" class="btn-primary"><i class="fas fa-shopping-cart"></i> TOP UP NOW</a>
                <a href="<?php echo BASE_URL; ?>/wallet.php" class="btn-secondary"><i class="fas fa-wallet"></i> DEPOSIT FUNDS</a>
            </div>
        </div>
        
        <!-- Live Event Banner Panel & Soldier Visual -->
        <div class="hero-banner-showcase" style="position: relative; display: flex; flex-direction: column; justify-content: center; align-items: center; min-height: 450px;">
            <!-- Soldier Character Image -->
            <img src="<?php echo BASE_URL; ?>/assets/images/soldier.png" alt="Crossfire Elite Soldier" class="hero-soldier-character">

            <?php if (!empty($announcements)): ?>
                <?php $featuredEvent = $announcements[0]; ?>
                <div class="promo-panel-card floating-card">
                    <span class="promo-tag"><?php echo strtoupper($featuredEvent['type']); ?></span>
                    <h3><?php echo htmlspecialchars($featuredEvent['title']); ?></h3>
                    <p><?php echo htmlspecialchars(substr($featuredEvent['content'], 0, 140)) . '...'; ?></p>
                    <a href="<?php echo BASE_URL; ?>/news.php" class="btn-primary" style="padding: 8px 16px; font-size: 0.75rem; border-radius: 4px; box-shadow: 0 4px 10px rgba(255,90,0,0.2);">
                        VIEW INTEL <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
            <?php else: ?>
                <div class="promo-panel-card floating-card">
                    <span class="promo-tag">ESPORTS ALERT</span>
                    <h3>Server First Blood Top-Up Deal</h3>
                    <p>Enlist in the CrossCoin marketplace today and earn a permanent 10% bonus coins on your first wallet recharge using manual receipt deposits.</p>
                    <a href="<?php echo BASE_URL; ?>/register.php" class="btn-primary" style="padding: 8px 16px; font-size: 0.75rem; border-radius: 4px; box-shadow: 0 4px 10px rgba(255,90,0,0.2);">
                        ENLIST NOW <i class="fas fa-chevron-right"></i>
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- 2. CORE INSTRUCTIONAL FLOW -->
<section class="how-it-works" style="padding: 60px 0; background: var(--bg-deep);">
    <div class="container">
        <div class="section-header" style="margin-bottom: 30px;">
            <h2>Top-Up Protocol</h2>
            <p>Delivery finalized in 3 swift operations</p>
        </div>
        
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 30px; margin-top: 40px;">
            <div style="background: rgba(255,255,255,0.01); border: 1px solid var(--surface-border); border-radius: 8px; padding: 24px; position: relative;">
                <div style="font-family: var(--font-heading); font-size: 2.5rem; font-weight: 900; color: rgba(255,90,0,0.15); position: absolute; top: 10px; right: 20px;">01</div>
                <h4 style="font-family: var(--font-heading); font-size: 1rem; text-transform: uppercase; margin-bottom: 12px; color: var(--primary);">SELECT PACKAGE & UID</h4>
                <p style="font-size: 0.85rem; color: var(--text-secondary);">Input your Crossfire game UID, nickname, and choose your desired eCoin stockpile pack.</p>
            </div>
            
            <div style="background: rgba(255,255,255,0.01); border: 1px solid var(--surface-border); border-radius: 8px; padding: 24px; position: relative;">
                <div style="font-family: var(--font-heading); font-size: 2.5rem; font-weight: 900; color: rgba(0,240,255,0.12); position: absolute; top: 10px; right: 20px;">02</div>
                <h4 style="font-family: var(--font-heading); font-size: 1rem; text-transform: uppercase; margin-bottom: 12px; color: var(--secondary);">RECEIPT / WALLET PAY</h4>
                <p style="font-size: 0.85rem; color: var(--text-secondary);">Pay instantly using your active wallet balance or submit your cash deposit receipt for quick validation.</p>
            </div>
            
            <div style="background: rgba(255,255,255,0.01); border: 1px solid var(--surface-border); border-radius: 8px; padding: 24px; position: relative;">
                <div style="font-family: var(--font-heading); font-size: 2.5rem; font-weight: 900; color: rgba(0,230,118,0.12); position: absolute; top: 10px; right: 20px;">03</div>
                <h4 style="font-family: var(--font-heading); font-size: 1rem; text-transform: uppercase; margin-bottom: 12px; color: var(--success);">AUTOMATED TIMEOUT LOGS</h4>
                <p style="font-size: 0.85rem; color: var(--text-secondary);">Track your eCoins delivery live with our interactive order timeline. Completed inside 5 minutes!</p>
            </div>
        </div>
    </div>
</section>

<!-- 3. TOP-UP PACKAGES SELECTION GRID -->
<section id="packages-section" class="packages-list" style="padding: 80px 0;">
    <div class="container">
        <div class="section-header">
            <div>
                <h2>Crossfire eCoins Stockpile</h2>
                <p>Authorized direct digital bundles loaded with premium squad bonuses.</p>
            </div>
            <div>
                <a href="<?php echo BASE_URL; ?>/promotions.php" style="color: var(--primary); font-size: 0.9rem; font-weight: 600; display: inline-flex; align-items: center; gap: 6px;">
                    VIEW CAMPAIGNS <i class="fas fa-chevron-right" style="font-size: 0.8rem;"></i>
                </a>
            </div>
        </div>

        <div class="packages-grid">
            <?php if (!empty($packages)): ?>
                <?php foreach ($packages as $pack): ?>
                    <?php 
                        $isFeatured = (bool)$pack['is_featured'];
                        $cardClass = $isFeatured ? 'package-card featured-card' : 'package-card';
                        $badgeText = '';
                        if ($pack['ecoins'] >= 5000) {
                            $badgeText = 'best';
                        } elseif ($isFeatured) {
                            $badgeText = 'hot';
                        }
                    ?>
                    <div class="<?php echo $cardClass; ?>">
                        <div>
                            <!-- Badge Tag if featured -->
                            <?php if ($badgeText === 'hot'): ?>
                                <span class="package-badge-tag hot"><i class="fas fa-fire"></i> POPULAR</span>
                            <?php elseif ($badgeText === 'best'): ?>
                                <span class="package-badge-tag best"><i class="fas fa-crown"></i> COMMANDER</span>
                            <?php endif; ?>

                            <!-- Icon -->
                            <div class="package-icon-container">
                                <i class="fas fa-crosshairs"></i>
                            </div>

                            <!-- Title details -->
                            <div class="package-coins-amount"><?php echo number_format($pack['ecoins']); ?></div>
                            <div style="font-family: var(--font-heading); font-size: 0.85rem; color: var(--text-secondary); margin-bottom: 12px; letter-spacing: 0.5px; text-transform: uppercase;">eCoins</div>
                            
                            <?php if ((int)$pack['bonus_ecoins'] > 0): ?>
                                <span class="package-bonus-label">+<?php echo number_format($pack['bonus_ecoins']); ?> Bonus eCoins</span>
                            <?php else: ?>
                                <span class="package-bonus-label" style="background: rgba(255,255,255,0.02); border-color: var(--surface-border); color: var(--text-secondary);">Standard Pack</span>
                            <?php endif; ?>

                            <p class="package-description"><?php echo htmlspecialchars($pack['description']); ?></p>
                        </div>

                        <!-- Price & Purchase Trigger -->
                        <div>
                            <div class="package-price-row">
                                <span class="package-price-label">Price</span>
                                <span class="package-price-value"><?php echo formatCurrency($pack['price']); ?></span>
                            </div>
                            <a href="<?php echo BASE_URL; ?>/topup.php?package_id=<?php echo $pack['id']; ?>">
                                <button class="package-purchase-btn">INITIATE TOP-UP</button>
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div style="grid-column: 1 / -1; text-align: center; padding: 40px; background: var(--surface-card); border: 1px solid var(--surface-border); border-radius: 8px;">
                    <i class="fas fa-exclamation-triangle" style="font-size: 2.5rem; color: var(--warning); margin-bottom: 15px;"></i>
                    <h4>Tactical Restock In Progress</h4>
                    <p style="color: var(--text-secondary); font-size: 0.9rem; margin-top: 8px;">Packages are currently offline. Check back shortly.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/components/footer.php'; ?>
