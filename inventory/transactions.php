 <?php
/**
 * Inventory Transactions Page
 * FarmTrack - View all inventory transactions
 */

session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$pageTitle = "Inventory Transactions";

require_once '../config/config.php';

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = ITEMS_PER_PAGE;
$offset = ($page - 1) * $perPage;

// Filters
$item_filter = isset($_GET['item']) ? (int)$_GET['item'] : 0;
$type_filter = isset($_GET['type']) ? sanitize($_GET['type']) : '';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';

// Build query
$query = "
    SELECT t.*, i.item_name, i.unit 
    FROM inventory_transactions t
    JOIN inventory i ON t.item_id = i.item_id
    WHERE i.user_id = :user_id
";
$countQuery = "
    SELECT COUNT(*) as total 
    FROM inventory_transactions t
    JOIN inventory i ON t.item_id = i.item_id
    WHERE i.user_id = :user_id
";

$params = [':user_id' => $_SESSION['user_id']];

if ($item_filter > 0) {
    $query .= " AND t.item_id = :item_id";
    $countQuery .= " AND t.item_id = :item_id";
    $params[':item_id'] = $item_filter;
}

if (!empty($type_filter)) {
    $query .= " AND t.transaction_type = :type";
    $countQuery .= " AND t.transaction_type = :type";
    $params[':type'] = $type_filter;
}

if (!empty($date_from)) {
    $query .= " AND t.transaction_date >= :date_from";
    $countQuery .= " AND t.transaction_date >= :date_from";
    $params[':date_from'] = $date_from;
}

if (!empty($date_to)) {
    $query .= " AND t.transaction_date <= :date_to";
    $countQuery .= " AND t.transaction_date <= :date_to";
    $params[':date_to'] = $date_to;
}

// Get total count
$stmt = $db->prepare($countQuery);
$stmt->execute($params);
$total = $stmt->fetch()['total'];
$totalPages = ceil($total / $perPage);

// Get transactions
$query .= " ORDER BY t.transaction_date DESC, t.created_at DESC LIMIT :offset, :perPage";
$stmt = $db->prepare($query);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->bindValue(':perPage', $perPage, PDO::PARAM_INT);
$stmt->execute();
$transactions = $stmt->fetchAll();

// Get items for filter dropdown
$stmt = $db->prepare("SELECT item_id, item_name FROM inventory WHERE user_id = ? ORDER BY item_name");
$stmt->execute([$_SESSION['user_id']]);
$items = $stmt->fetchAll();

// Calculate totals
$total_purchases = 0;
$total_sales = 0;
$total_usage = 0;

foreach ($transactions as $t) {
    if ($t['transaction_type'] == 'purchase') {
        $total_purchases += $t['total_price'] ?? 0;
    } elseif ($t['transaction_type'] == 'sale') {
        $total_sales += $t['total_price'] ?? 0;
    } elseif ($t['transaction_type'] == 'usage') {
        $total_usage += $t['total_price'] ?? 0;
    }
}

include '../includes/header.php';
?>

<div class="dashboard-wrapper">
    <?php include '../includes/sidebar.php'; ?>
    
    <div class="dashboard-main">

        
        <div class="dashboard-content">
            <div class="page-header">
                <div class="header-left">
                    <h1><i class="fas fa-history"></i> Inventory Transactions</h1>
                    <p>Track all stock movements</p>
                </div>
                <div class="header-right">
                    <a href="index.php" class="btn btn-outline">
                        <i class="fas fa-arrow-left"></i> Back to Inventory
                    </a>
                </div>
            </div>
            
            <!-- Summary Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo formatCurrency($total_purchases); ?></h3>
                        <p>Total Purchases</p>
                    </div>
                    <div class="stat-icon success">
                        <i class="fas fa-shopping-cart"></i>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo formatCurrency($total_sales); ?></h3>
                        <p>Total Sales</p>
                    </div>
                    <div class="stat-icon info">
                        <i class="fas fa-tag"></i>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo formatCurrency($total_usage); ?></h3>
                        <p>Farm Usage</p>
                    </div>
                    <div class="stat-icon warning">
                        <i class="fas fa-tractor"></i>
                    </div>
                </div>
            </div>
            
            <!-- Filters -->
            <div class="filters-section">
                <form method="GET" action="" class="filters-form">
                    <div class="filter-group">
                        <select name="item">
                            <option value="">All Items</option>
                            <?php foreach ($items as $item): ?>
                                <option value="<?php echo $item['item_id']; ?>" 
                                    <?php echo $item_filter == $item['item_id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($item['item_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <select name="type">
                            <option value="">All Types</option>
                            <option value="purchase" <?php echo $type_filter == 'purchase' ? 'selected' : ''; ?>>Purchase</option>
                            <option value="usage" <?php echo $type_filter == 'usage' ? 'selected' : ''; ?>>Usage</option>
                            <option value="sale" <?php echo $type_filter == 'sale' ? 'selected' : ''; ?>>Sale</option>
                            <option value="loss" <?php echo $type_filter == 'loss' ? 'selected' : ''; ?>>Loss</option>
                            <option value="return" <?php echo $type_filter == 'return' ? 'selected' : ''; ?>>Return</option>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <input type="date" name="date_from" placeholder="From" value="<?php echo $date_from; ?>">
                    </div>
                    
                    <div class="filter-group">
                        <input type="date" name="date_to" placeholder="To" value="<?php echo $date_to; ?>">
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Filter</button>
                    <a href="transactions.php" class="btn btn-outline">Clear</a>
                </form>
            </div>
            
            <!-- Transactions Table -->
            <div class="table-container">
                <?php if (empty($transactions)): ?>
                    <div class="empty-state">
                        <i class="fas fa-exchange-alt"></i>
                        <h3>No Transactions Found</h3>
                        <p>Record stock movements to see them here.</p>
                        <?php if ($item_filter > 0): ?>
                            <a href="add-transaction.php?item=<?php echo $item_filter; ?>" class="btn btn-primary">
                                Add Transaction
                            </a>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                        <table class="data-table">
                        <thead>
                            <tr>
                                <th style="width: 120px; padding: 12px;">Date</th>
                                <th style="width: 200px; padding: 12px;">Item</th>
                                <th style="width: 100px; padding: 12px;">Type</th>
                                <th style="width: 120px; padding: 12px;">Quantity</th>
                                <th style="width: 120px; padding: 12px;">Unit Price</th>
                                <th style="width: 120px; padding: 12px;">Total</th>
                                <th style="width: 150px; padding: 12px;">Reference</th>
                                <th style="width: 100px; padding: 12px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($transactions as $trans): ?>
                            <tr>
                                <td><?php echo formatDate($trans['transaction_date']); ?></td>
                                <td>
                                    <a href="view.php?id=<?php echo $trans['item_id']; ?>" class="item-link">
                                        <?php echo htmlspecialchars($trans['item_name']); ?>
                                    </a>
                                </td>
                                <td>
                                    <span class="transaction-type type-<?php echo $trans['transaction_type']; ?>">
                                        <?php echo ucfirst($trans['transaction_type']); ?>
                                    </span>
                                </td>
                                <td><?php echo formatNumber($trans['quantity']); ?> <?php echo $trans['unit']; ?></td>
                                <td><?php echo $trans['unit_price'] ? formatCurrency($trans['unit_price']) : '-'; ?></td>
                                <td><?php echo $trans['total_price'] ? formatCurrency($trans['total_price']) : '-'; ?></td>
                                <td><?php echo htmlspecialchars($trans['reference'] ?? '-'); ?></td>
                                <td>
                                    <a href="#" onclick="viewTransaction(<?php echo $trans['transaction_id']; ?>)" class="btn-icon" title="View Details">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    
                    <!-- Pagination -->
                    <?php if ($totalPages > 1): ?>
                    <div class="pagination">
                        <?php if ($page > 1): ?>
                            <a href="?page=<?php echo $page-1; ?>&item=<?php echo $item_filter; ?>&type=<?php echo $type_filter; ?>&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>" class="page-link">
                                <i class="fas fa-chevron-left"></i>
                            </a>
                        <?php endif; ?>
                        
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <a href="?page=<?php echo $i; ?>&item=<?php echo $item_filter; ?>&type=<?php echo $type_filter; ?>&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>" 
                               class="page-link <?php echo $i == $page ? 'active' : ''; ?>">
                                <?php echo $i; ?>
                            </a>
                        <?php endfor; ?>
                        
                        <?php if ($page < $totalPages): ?>
                            <a href="?page=<?php echo $page+1; ?>&item=<?php echo $item_filter; ?>&type=<?php echo $type_filter; ?>&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>" class="page-link">
                                <i class="fas fa-chevron-right"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
function viewTransaction(id) {
    // You can implement a modal to view transaction details
    alert('Transaction details feature coming soon!');
}
</script>

<style>
/* Enhanced Inventory Transactions Table */
.data-table {
    width: 100%;
    border-collapse: collapse;
    table-layout: fixed;
    margin-bottom: 20px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.08);
    border-radius: 12px;
    overflow: hidden;
    background: white;
}

.data-table thead th {
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    font-weight: 600;
    color: #333;
    border-bottom: 2px solid #dee2e6;
    position: sticky;
    top: 0;
    z-index: 10;
    padding: 14px 12px;
    font-size: 0.9rem;
    white-space: nowrap;
    letter-spacing: 0.3px;
    vertical-align: middle;
}

.data-table tbody td {
    padding: 14px 12px;
    border-bottom: 1px solid #f0f0f0;
    vertical-align: middle;
}

.data-table tbody tr:nth-child(even) {
    background-color: #fafbfc;
}

.data-table tbody tr:hover {
    background-color: #e3f2fd;
}

.transaction-type {
    padding: 4px 8px;
    border-radius: 12px;
    font-size: 0.8rem;
    font-weight: 500;
}

.type-purchase { background: #e8f5e9; color: #2e7d32; }
.type-usage { background: #fff3e0; color: #f57c00; }
.type-sale { background: #e3f2fd; color: #1976d2; }
.type-loss { background: #ffebee; color: #c62828; }
.type-return { background: #f0f8ff; color: #0066cc; }

.item-link {
    color: var(--primary);
    text-decoration: none;
    font-weight: 500;
    display: block;
}

.item-link:hover {
    text-decoration: underline;
    color: var(--primary-dark);
}

/* Responsive */
@media (max-width: 768px) {
    .table-container {
        overflow-x: auto;
    }
    
    .data-table {
        min-width: 800px;
    }
}
</style>

<?php include '../includes/footer.php'; ?>
