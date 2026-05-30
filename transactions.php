<?php
/**
 * CrossCoin Shop - Portable Top-Up Order History Archives
 */
$pageTitle = "Top-Up Order Archives";
require_once __DIR__ . '/components/navbar.php';
require_once __DIR__ . '/includes/auth.php';

requireLogin();
checkUserStatus($_SESSION['user_id']);

// Default filters parameters
$search = trim($_GET['search'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');

$orders = [];

try {
    // Build parameterized dynamic query securely
    $sql = "
        SELECT o.*, p.name as package_name 
        FROM topup_orders o
        JOIN promotions p ON o.package_id = p.id
        WHERE o.user_id = ?
    ";
    $params = [$_SESSION['user_id']];

    if (!empty($statusFilter)) {
        $sql .= " AND o.status = ?";
        $params[] = $statusFilter;
    }

    if (!empty($search)) {
        $sql .= " AND (o.reference_code LIKE ? OR o.uid LIKE ? OR o.game_nickname LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }

    $sql .= " ORDER BY o.created_at DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $orders = $stmt->fetchAll();
} catch (PDOException $e) {
    // Fail silently
}
?>

<div class="container">
    <div class="section-header" style="margin-top: 20px;">
        <h2>eCoins Stockpile Logs</h2>
        <p>Complete historical logs of digital topups, order coordinates, and transaction statuses.</p>
    </div>

    <!-- Interactive Filters & Search panel -->
    <div style="background: var(--surface-card); border: 1px solid var(--surface-border); border-radius: 8px; padding: 20px; margin-bottom: 30px;">
        <form method="GET" action="transactions.php" style="display: grid; grid-template-columns: 2fr 1fr 0.5fr; gap: 20px; align-items: end;">
            
            <div class="form-group" style="margin: 0;">
                <label for="search">Identity search (Ref / Game UID / Nickname)</label>
                <input type="text" id="search" name="search" class="form-control-input" placeholder="e.g. CC-TOPUP-2026..." value="<?php echo htmlspecialchars($search); ?>">
            </div>

            <div class="form-group" style="margin: 0;">
                <label for="status">Operational Status</label>
                <select id="status" name="status" class="form-control-input" style="cursor: pointer;">
                    <option value="">All Statuses</option>
                    <option value="pending" <?php echo $statusFilter === 'pending' ? 'selected' : ''; ?>>Pending Approval</option>
                    <option value="paid" <?php echo $statusFilter === 'paid' ? 'selected' : ''; ?>>Paid / Under Review</option>
                    <option value="processing" <?php echo $statusFilter === 'processing' ? 'selected' : ''; ?>>Processing Delivery</option>
                    <option value="completed" <?php echo $statusFilter === 'completed' ? 'selected' : ''; ?>>Completed / Delivered</option>
                    <option value="failed" <?php echo $statusFilter === 'failed' ? 'selected' : ''; ?>>Failed / Rejected</option>
                    <option value="refunded" <?php echo $statusFilter === 'refunded' ? 'selected' : ''; ?>>Refunded Funds</option>
                </select>
            </div>

            <button type="submit" class="btn-primary" style="padding: 12px 0; justify-content: center; width: 100%;">
                APPLY FILTER <i class="fas fa-filter" style="margin-left: 6px;"></i>
            </button>
        </form>
    </div>

    <!-- History Table -->
    <div class="esports-table-wrapper">
        <table class="esports-table">
            <thead>
                <tr>
                    <th>Protocol Time</th>
                    <th>Reference</th>
                    <th>Target Game Coordinates</th>
                    <th>Digital package</th>
                    <th>coins Delivered</th>
                    <th>Total price</th>
                    <th>Operational Status</th>
                    <th>Timeline tracking</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($orders)): ?>
                    <?php foreach ($orders as $order): ?>
                        <tr>
                            <td style="color: var(--text-secondary);"><?php echo date('M d, Y H:i', strtotime($order['created_at'])); ?></td>
                            <td style="font-family: monospace; font-size: 0.8rem;"><?php echo $order['reference_code']; ?></td>
                            <td>
                                <strong style="display: block; font-size: 0.8rem;"><?php echo htmlspecialchars($order['game_nickname']); ?></strong>
                                <span style="font-size: 0.7rem; color: var(--text-secondary);"><?php echo htmlspecialchars($order['uid']); ?></span>
                            </td>
                            <td style="font-size: 0.8rem;"><?php echo htmlspecialchars($order['package_name']); ?></td>
                            <td style="font-family: var(--font-heading); font-size: 0.8rem; font-weight: 700; color: var(--secondary);">
                                <?php echo number_format($order['amount_ecoins'] + $order['bonus_ecoins']); ?>
                            </td>
                            <td style="font-family: var(--font-heading); font-size: 0.8rem; font-weight: 700;">
                                <?php echo formatCurrency((float)$order['price']); ?>
                            </td>
                            <td>
                                <span class="status-pill <?php echo $order['status']; ?>">
                                    <?php echo $order['status']; ?>
                                </span>
                            </td>
                            <td>
                                <a href="<?php echo BASE_URL; ?>/tracking.php?reference=<?php echo $order['reference_code']; ?>" class="btn-primary" style="padding: 6px 12px; font-size: 0.7rem; box-shadow: none;">
                                    TRACK ORDER <i class="fas fa-satellite" style="margin-left: 4px;"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8" style="text-align: center; padding: 40px; color: var(--text-secondary);">
                            <i class="fas fa-folder-open" style="font-size: 2.5rem; margin-bottom: 12px; display: block; color: var(--text-muted);"></i>
                            No top-up records matching search parameters.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/components/footer.php'; ?>
