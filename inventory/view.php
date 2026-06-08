 <?php
/**
 * View Inventory Item
 * FarmTrack - View item details and transaction history
 */

session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$pageTitle = "Item Details";

require_once '../config/config.php';

$item_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$item_id) {
    $_SESSION['error'] = "Invalid item ID";
    header("Location: index.php");
    exit();
}

// Get item details
$stmt = $db->prepare("SELECT * FROM inventory WHERE item_id = ? AND user_id = ?");
$stmt->execute([$item_id, $_SESSION['user_id']]);
$item = $stmt->fetch();

if (!$item) {
    $_SESSION['error'] = "Item not found";
    header("Location: index.php");
    exit();
}

// Get transaction history
$stmt = $db->prepare("
    SELECT * FROM inventory_transactions 
    WHERE item_id = ? 
    ORDER BY transaction_date DESC, created_at DESC 
    LIMIT 20
");
$stmt->execute([$item_id]);
$transactions = $stmt->fetchAll();

// Calculate statistics
$stmt = $db->prepare("
    SELECT 
        SUM(CASE WHEN transaction_type = 'purchase' THEN quantity ELSE 0 END) as total_purchased,
        SUM(CASE WHEN transaction_type IN ('usage', 'sale', 'loss') THEN quantity ELSE 0 END) as total_used,
        COUNT(*) as total_transactions,
        SUM(total_price) as total_value
    FROM inventory_transactions 
    WHERE item_id = ?
");
$stmt->execute([$item_id]);
$stats = $stmt->fetch();

// Check stock status
$is_low = $item['quantity'] <= $item['reorder_level'] && $item['quantity'] > 0;
$is_out = $item['quantity'] <= 0;
$is_expiring = $item['expiry_date'] && strtotime($item['expiry_date']) <= strtotime('+30 days') && strtotime($item['expiry_date']) >= time();

include '../includes/header.php';
?>

<div class="dashboard-wrapper">
    <?php include '../includes/sidebar.php'; ?>
    
    <div class="dashboard-main">

        
        <div class="dashboard-content">
            <!-- Page Header -->
            <div class="page-header">
                <div class="header-left">
                    <h1><i class="fas fa-box"></i> <?php echo htmlspecialchars($item['item_name']); ?></h1>
                    <p><?php echo ucfirst($item['category']); ?></p>
                </div>
                <div class="header-right">
                    <a href="edit.php?id=<?php echo $item_id; ?>" class="btn btn-primary">
                        <i class="fas fa-edit"></i> Edit
                    </a>
                    <a href="add-transaction.php?item=<?php echo $item_id; ?>" class="btn btn-success">
                        <i class="fas fa-exchange-alt"></i> Add Transaction
                    </a>
                    <a href="index.php" class="btn btn-outline">
                        <i class="fas fa-arrow-left"></i> Back
                    </a>
                </div>
            </div>
            
            <!-- Status Banner -->
            <div class="status-banner <?php 
                echo $is_out ? 'status-out' : ($is_low ? 'status-low' : ($is_expiring ? 'status-expiring' : 'status-ok')); 
            ?>">
                <div class="status-icon">
                    <i class="fas fa-<?php 
                        echo $is_out ? 'times-circle' : ($is_low ? 'exclamation-triangle' : ($is_expiring ? 'clock' : 'check-circle')); 
                    ?>"></i>
                </div>
                <div class="status-info">
                    <h3>
                        <?php 
                        if ($is_out) echo "Out of Stock";
                        elseif ($is_low) echo "Low Stock Alert";
                        elseif ($is_expiring) echo "Expiring Soon";
                        else echo "In Stock";
                        ?>
                    </h3>
                    <p>Current quantity: <?php echo formatNumber($item['quantity']); ?> <?php echo $item['unit']; ?></p>
                </div>
            </div>
            
            <!-- Two Column Layout -->
            <div class="details-grid">
                <!-- Left Column - Item Details -->
                <div class="details-card">
                    <h3>Item Details</h3>
                    
                    <?php if ($item['image']): ?>
                    <div class="item-photo">
                        <img src="../assets/uploads/inventory/<?php echo $item['image']; ?>" alt="<?php echo $item['item_name']; ?>">
                    </div>
                    <?php endif; ?>
                    
                    <table class="details-table">
                        <tr>
                            <th>Category:</th>
                            <td><span class="category-badge category-<?php echo $item['category']; ?>"><?php echo ucfirst($item['category']); ?></span></td>
                        </tr>
                        <tr>
                            <th>Current Stock:</th>
                            <td><strong><?php echo formatNumber($item['quantity']); ?> <?php echo $item['unit']; ?></strong></td>
                        </tr>
                        <tr>
                            <th>Unit Price:</th>
                            <td><?php echo formatCurrency($item['unit_price'] ?? 0); ?> per <?php echo $item['unit']; ?></td>
                        </tr>
                        <tr>
                            <th>Total Value:</th>
                            <td><?php echo formatCurrency($item['quantity'] * ($item['unit_price'] ?? 0)); ?></td>
                        </tr>
                        <tr>
                            <th>Reorder Level:</th>
                            <td><?php echo $item['reorder_level'] ? formatNumber($item['reorder_level']) . ' ' . $item['unit'] : 'Not set'; ?></td>
                        </tr>
                        <?php if ($item['expiry_date']): ?>
                        <tr>
                            <th>Expiry Date:</th>
                            <td class="<?php echo $is_expiring ? 'text-warning' : ''; ?>">
                                <?php echo formatDate($item['expiry_date']); ?>
                                <?php if ($is_expiring): ?>
                                    <span class="badge">Expiring soon</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endif; ?>
                    </table>
                    
                    <?php if ($item['supplier']): ?>
                    <div class="supplier-info">
                        <h4>Supplier Information</h4>
                        <p><strong>Name:</strong> <?php echo htmlspecialchars($item['supplier']); ?></p>
                        <?php if ($item['supplier_contact']): ?>
                            <p><strong>Contact:</strong> <?php echo htmlspecialchars($item['supplier_contact']); ?></p>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($item['location']): ?>
                    <div class="location-info">
                        <h4>Storage Location</h4>
                        <p><?php echo htmlspecialchars($item['location']); ?></p>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($item['notes'])): ?>
                    <div class="notes-section">
                        <h4>Notes</h4>
                        <p><?php echo nl2br(htmlspecialchars($item['notes'])); ?></p>
                    </div>
                    <?php endif; ?>
                </div>
                
                <!-- Right Column - Statistics -->
                <div class="details-card">
                    <h3>Usage Statistics</h3>
                    
                    <div class="stats-mini">
                        <div class="stat-mini-item">
                            <span class="stat-mini-label">Total Purchased</span>
                            <span class="stat-mini-value"><?php echo formatNumber($stats['total_purchased'] ?? 0); ?> <?php echo $item['unit']; ?></span>
                        </div>
                        <div class="stat-mini-item">
                            <span class="stat-mini-label">Total Used/Sold</span>
                            <span class="stat-mini-value"><?php echo formatNumber($stats['total_used'] ?? 0); ?> <?php echo $item['unit']; ?></span>
                        </div>
                        <div class="stat-mini-item">
                            <span class="stat-mini-label">Remaining</span>
                            <span class="stat-mini-value"><?php echo formatNumber($item['quantity']); ?> <?php echo $item['unit']; ?></span>
                        </div>
                        <div class="stat-mini-item">
                            <span class="stat-mini-label">Total Transactions</span>
                            <span class="stat-mini-value"><?php echo $stats['total_transactions'] ?? 0; ?></span>
                        </div>
                        <div class="stat-mini-item">
                            <span class="stat-mini-label">Total Value (KSh)</span>
                            <span class="stat-mini-value"><?php echo formatCurrency($stats['total_value'] ?? 0); ?></span>
                        </div>
                    </div>
                    
                    <!-- Mini stock progress -->
                    <?php if ($item['reorder_level'] > 0): ?>
                    <div class="stock-progress">
                        <h4>Stock Level</h4>
                        <?php 
                        $percentage = ($item['quantity'] / $item['reorder_level']) * 100;
                        if ($percentage > 100) $percentage = 100;
                        ?>
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: <?php echo $percentage; ?>%; background-color: <?php 
                                echo $percentage <= 25 ? '#dc3545' : ($percentage <= 50 ? '#ffc107' : '#28a745'); 
                            ?>;"></div>
                        </div>
                        <div class="progress-labels">
                            <span>0</span>
                            <span>Reorder: <?php echo formatNumber($item['reorder_level']); ?></span>
                            <span><?php echo formatNumber($item['quantity']); ?> (Current)</span>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Transaction History -->
            <div class="transactions-card">
                <div class="card-header">
                    <h3>Transaction History</h3>
                    <a href="transactions.php?item=<?php echo $item_id; ?>" class="view-all">View All</a>
                </div>
                
                <?php if (empty($transactions)): ?>
                    <p class="text-muted">No transactions recorded for this item.</p>
                <?php else: ?>
                    <table class="transaction-table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Type</th>
                                <th>Quantity</th>
                                <th>Unit Price</th>
                                <th>Total</th>
                                <th>Reference</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($transactions as $trans): ?>
                            <tr>
                                <td><?php echo formatDate($trans['transaction_date']); ?></td>
                                <td>
                                    <span class="transaction-type type-<?php echo $trans['transaction_type']; ?>">
                                        <?php echo ucfirst($trans['transaction_type']); ?>
                                    </span>
                                </td>
                                <td><?php echo formatNumber($trans['quantity']); ?> <?php echo $item['unit']; ?></td>
                                <td><?php echo formatCurrency($trans['unit_price'] ?? 0); ?></td>
                                <td><?php echo formatCurrency($trans['total_price'] ?? 0); ?></td>
                                <td><?php echo htmlspecialchars($trans['reference'] ?? '-'); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<style>
.status-banner {
    background: #fff;
    border-radius: 12px;
    padding: 25px;
    margin-bottom: 25px;
    box-shadow: var(--card-shadow);
    display: flex;
    align-items: center;
    gap: 20px;
}

.status-banner.status-ok {
    border-left: 5px solid #28a745;
}

.status-banner.status-low {
    border-left: 5px solid #ffc107;
}

.status-banner.status-out {
    border-left: 5px solid #dc3545;
}

.status-banner.status-expiring {
    border-left: 5px solid #17a2b8;
}

.item-photo {
    text-align: center;
    margin-bottom: 20px;
}

.item-photo img {
    max-width: 200px;
    max-height: 200px;
    border-radius: 8px;
    box-shadow: var(--card-shadow);
}

.supplier-info,
.location-info {
    margin-top: 20px;
    padding-top: 20px;
    border-top: 1px solid #f0f0f0;
}

.supplier-info h4,
.location-info h4 {
    font-size: 1rem;
    margin-bottom: 10px;
    color: #666;
}

.stats-mini {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 15px;
    margin-bottom: 20px;
}

.stat-mini-item {
    background: #f8f9fa;
    padding: 12px;
    border-radius: 8px;
}

.stat-mini-label {
    display: block;
    font-size: 0.8rem;
    color: #666;
    margin-bottom: 5px;
}

.stat-mini-value {
    display: block;
    font-size: 1.2rem;
    font-weight: 600;
    color: #333;
}

.stock-progress {
    margin-top: 20px;
}

.stock-progress h4 {
    font-size: 1rem;
    margin-bottom: 10px;
}

.progress-bar {
    height: 10px;
    background: #e0e0e0;
    border-radius: 5px;
    overflow: hidden;
    margin-bottom: 10px;
}

.progress-fill {
    height: 100%;
    border-radius: 5px;
    transition: width 0.3s;
}

.progress-labels {
    display: flex;
    justify-content: space-between;
    font-size: 0.8rem;
    color: #666;
}

.transactions-card {
    background: #fff;
    border-radius: 12px;
    padding: 25px;
    margin-top: 25px;
    box-shadow: var(--card-shadow);
}

.transaction-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 15px;
}

.transaction-table th {
    text-align: left;
    padding: 12px;
    background: #f8f9fa;
    font-weight: 600;
    color: #666;
    font-size: 0.9rem;
}

.transaction-table td {
    padding: 12px;
    border-bottom: 1px solid #f0f0f0;
}

.transaction-type {
    padding: 3px 8px;
    border-radius: 4px;
    font-size: 0.8rem;
    font-weight: 500;
}

.type-purchase {
    background: #e8f5e9;
    color: #28a745;
}

.type-usage {
    background: #fff3e0;
    color: #ffc107;
}

.type-sale {
    background: #e3f2fd;
    color: #17a2b8;
}

.type-loss {
    background: #ffebee;
    color: #dc3545;
}

.badge {
    background: #ffc107;
    color: #333;
    padding: 2px 6px;
    border-radius: 4px;
    font-size: 0.7rem;
    margin-left: 5px;
}
</style>

<?php include '../includes/footer.php'; ?>
