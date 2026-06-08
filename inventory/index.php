<?php
/**
 * Inventory Listing Page
 * FarmTrack - View and manage all inventory items
 */

session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$pageTitle = "Inventory Management";
$pageDescription = "Track your farm supplies and equipment";

// Include configuration
require_once '../config/config.php';

// Get current user
$currentUser = getCurrentUser($db);

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = ITEMS_PER_PAGE;
$offset = ($page - 1) * $perPage;

// Search and filter
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$category = isset($_GET['category']) ? sanitize($_GET['category']) : '';
$stock_status = isset($_GET['stock_status']) ? sanitize($_GET['stock_status']) : '';
$sort = isset($_GET['sort']) ? sanitize($_GET['sort']) : 'item_name';
$order = isset($_GET['order']) ? sanitize($_GET['order']) : 'ASC';

// Build query
$query = "SELECT i.*, 
          (SELECT SUM(quantity) FROM inventory_transactions WHERE item_id = i.item_id AND transaction_type = 'purchase') as total_purchased,
          (SELECT SUM(quantity) FROM inventory_transactions WHERE item_id = i.item_id AND transaction_type IN ('usage', 'sale', 'loss')) as total_used
          FROM inventory i 
          WHERE i.user_id = :user_id";
$countQuery = "SELECT COUNT(*) as total FROM inventory WHERE user_id = :user_id";

$params = [':user_id' => $_SESSION['user_id']];

if (!empty($search)) {
    $query .= " AND (i.item_name LIKE :search OR i.supplier LIKE :search OR i.notes LIKE :search)";
    $countQuery .= " AND (item_name LIKE :search OR supplier LIKE :search OR notes LIKE :search)";
    $params[':search'] = "%$search%";
}

if (!empty($category)) {
    $query .= " AND i.category = :category";
    $countQuery .= " AND category = :category";
    $params[':category'] = $category;
}

if (!empty($stock_status)) {
    if ($stock_status == 'low') {
        $query .= " AND i.quantity <= i.reorder_level";
    } elseif ($stock_status == 'out') {
        $query .= " AND i.quantity <= 0";
    } elseif ($stock_status == 'expiring') {
        $query .= " AND i.expiry_date IS NOT NULL AND i.expiry_date <= DATE_ADD(NOW(), INTERVAL 30 DAY)";
    }
}

// Get total count for pagination
$stmt = $db->prepare($countQuery);
$stmt->execute($params);
$total = $stmt->fetch()['total'];
$totalPages = ceil($total / $perPage);

// Add sorting and pagination
$query .= " ORDER BY i.$sort $order LIMIT :offset, :perPage";
$stmt = $db->prepare($query);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->bindValue(':perPage', $perPage, PDO::PARAM_INT);
$stmt->execute();
$items = $stmt->fetchAll();

// Get overall statistics from database
$stats = [];

// Total items
$stmt = $db->prepare("SELECT COUNT(*) as total, SUM(quantity * unit_price) as total_value FROM inventory WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$result = $stmt->fetch();
$stats['total_items'] = $result['total'] ?? 0;
$stats['total_value'] = $result['total_value'] ?? 0;

// Low stock items
$stmt = $db->prepare("SELECT COUNT(*) as total FROM inventory WHERE user_id = ? AND quantity <= reorder_level AND quantity > 0");
$stmt->execute([$_SESSION['user_id']]);
$stats['low_stock'] = $stmt->fetch()['total'];

// Out of stock
$stmt = $db->prepare("SELECT COUNT(*) as total FROM inventory WHERE user_id = ? AND quantity <= 0");
$stmt->execute([$_SESSION['user_id']]);
$stats['out_of_stock'] = $stmt->fetch()['total'];

// Expiring soon
$stmt = $db->prepare("
    SELECT COUNT(*) as total FROM inventory 
    WHERE user_id = ? AND expiry_date IS NOT NULL 
    AND expiry_date <= DATE_ADD(NOW(), INTERVAL 30 DAY)
    AND expiry_date >= CURDATE()
");
$stmt->execute([$_SESSION['user_id']]);
$stats['expiring_soon'] = $stmt->fetch()['total'];

// Categories for filter
$stmt = $db->prepare("SELECT DISTINCT category FROM inventory WHERE user_id = ? ORDER BY category");
$stmt->execute([$_SESSION['user_id']]);
$categories = $stmt->fetchAll();

include '../includes/header.php';
?>

<div class="dashboard-wrapper">
    <?php include '../includes/sidebar.php'; ?>
    
    <div class="dashboard-main">

        
        <div class="dashboard-content">
            <!-- Page Header -->
            <div class="page-header">
                <div class="header-left">
                    <h1><i class="fas fa-boxes"></i> Inventory Management</h1>
                    <p>Track your supplies, equipment, and stock levels</p>
                </div>
                <div class="header-right">
                    <a href="add.php" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Add New Item
                    </a>
                    <a href="transactions.php" class="btn btn-info">
                        <i class="fas fa-history"></i> Transactions
                    </a>
                </div>
            </div>
            
            <!-- Alert Summary -->
            <?php if ($stats['low_stock'] > 0 || $stats['out_of_stock'] > 0 || $stats['expiring_soon'] > 0): ?>
            <div class="alert-summary">
                <?php if ($stats['out_of_stock'] > 0): ?>
                <div class="alert-item alert-danger">
                    <i class="fas fa-times-circle"></i>
                    <span><?php echo $stats['out_of_stock']; ?> items out of stock</span>
                </div>
                <?php endif; ?>
                
                <?php if ($stats['low_stock'] > 0): ?>
                <div class="alert-item alert-warning">
                    <i class="fas fa-exclamation-triangle"></i>
                    <span><?php echo $stats['low_stock']; ?> items low on stock</span>
                </div>
                <?php endif; ?>
                
                <?php if ($stats['expiring_soon'] > 0): ?>
                <div class="alert-item alert-info">
                    <i class="fas fa-clock"></i>
                    <span><?php echo $stats['expiring_soon']; ?> items expiring soon</span>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            
            <!-- Stats Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo $stats['total_items']; ?></h3>
                        <p>Total Items</p>
                        <small class="stat-detail">Farm-wide inventory</small>
                    </div>
                    <div class="stat-icon primary">
                        <i class="fas fa-box"></i>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo formatCurrency($stats['total_value']); ?></h3>
                        <p>Inventory Value</p>
                        <small class="stat-detail">Based on unit price</small>
                    </div>
                    <div class="stat-icon success">
                        <i class="fas fa-coins"></i>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo $stats['low_stock']; ?></h3>
                        <p>Low Stock Items</p>
                        <small class="stat-detail">Need reordering</small>
                    </div>
                    <div class="stat-icon warning">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo $stats['expiring_soon']; ?></h3>
                        <p>Expiring Soon</p>
                        <small class="stat-detail">Within 30 days</small>
                    </div>
                    <div class="stat-icon info">
                        <i class="fas fa-calendar-exclamation"></i>
                    </div>
                </div>
            </div>
            
            <!-- Filters and Search -->
            <div class="filters-section">
                <form method="GET" action="" class="filters-form">
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" 
                               name="search" 
                               placeholder="Search items, suppliers..." 
                               value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    
                    <div class="filter-group">
                        <select name="category">
                            <option value="">All Categories</option>
                            <option value="seeds" <?php echo $category == 'seeds' ? 'selected' : ''; ?>>Seeds</option>
                            <option value="fertilizer" <?php echo $category == 'fertilizer' ? 'selected' : ''; ?>>Fertilizer</option>
                            <option value="pesticide" <?php echo $category == 'pesticide' ? 'selected' : ''; ?>>Pesticide</option>
                            <option value="feed" <?php echo $category == 'feed' ? 'selected' : ''; ?>>Animal Feed</option>
                            <option value="medicine" <?php echo $category == 'medicine' ? 'selected' : ''; ?>>Medicine</option>
                            <option value="equipment" <?php echo $category == 'equipment' ? 'selected' : ''; ?>>Equipment</option>
                            <option value="tools" <?php echo $category == 'tools' ? 'selected' : ''; ?>>Tools</option>
                            <option value="other" <?php echo $category == 'other' ? 'selected' : ''; ?>>Other</option>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <select name="stock_status">
                            <option value="">All Stock</option>
                            <option value="low" <?php echo $stock_status == 'low' ? 'selected' : ''; ?>>Low Stock</option>
                            <option value="out" <?php echo $stock_status == 'out' ? 'selected' : ''; ?>>Out of Stock</option>
                            <option value="expiring" <?php echo $stock_status == 'expiring' ? 'selected' : ''; ?>>Expiring Soon</option>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Apply Filters</button>
                    <a href="index.php" class="btn btn-outline">Clear</a>
                </form>
            </div>

            <!-- ===================================================== -->
            <!-- CURRENT PAGE SUMMARY (Using displayed data) -->
            <!-- ===================================================== -->
            
            <?php if (!empty($items)): 
                // Calculate summaries from current page items
                $page_total_items = count($items);
                $page_total_value = 0;
                $page_low_stock = 0;
                $page_out_stock = 0;
                $page_expiring = 0;
                $category_summary = [];
                
                foreach ($items as $item) {
                    // Calculate total value
                    $page_total_value += $item['quantity'] * ($item['unit_price'] ?? 0);
                    
                    // Count stock status
                    if ($item['quantity'] <= 0) {
                        $page_out_stock++;
                    } elseif ($item['quantity'] <= $item['reorder_level']) {
                        $page_low_stock++;
                    }
                    
                    // Count expiring items
                    if ($item['expiry_date'] && strtotime($item['expiry_date']) <= strtotime('+30 days') && strtotime($item['expiry_date']) >= time()) {
                        $page_expiring++;
                    }
                    
                    // Category summary
                    $cat = $item['category'];
                    if (!isset($category_summary[$cat])) {
                        $category_summary[$cat] = [
                            'count' => 0,
                            'value' => 0,
                            'items' => []
                        ];
                    }
                    $category_summary[$cat]['count']++;
                    $category_summary[$cat]['value'] += $item['quantity'] * ($item['unit_price'] ?? 0);
                    $category_summary[$cat]['items'][] = $item['item_name'];
                }
            ?>
            
            <!-- Quick Stats Bar -->
            <div class="page-stats-bar">
                <div class="stat-chip">
                    <i class="fas fa-box"></i>
                    <span><strong><?php echo $page_total_items; ?></strong> items on this page</span>
                </div>
                <div class="stat-chip">
                    <i class="fas fa-coins"></i>
                    <span>Value: <strong><?php echo formatCurrency($page_total_value); ?></strong></span>
                </div>
                <?php if ($page_low_stock > 0): ?>
                <div class="stat-chip warning">
                    <i class="fas fa-exclamation-triangle"></i>
                    <span><strong><?php echo $page_low_stock; ?></strong> low stock</span>
                </div>
                <?php endif; ?>
                <?php if ($page_out_stock > 0): ?>
                <div class="stat-chip danger">
                    <i class="fas fa-times-circle"></i>
                    <span><strong><?php echo $page_out_stock; ?></strong> out of stock</span>
                </div>
                <?php endif; ?>
                <?php if ($page_expiring > 0): ?>
                <div class="stat-chip info">
                    <i class="fas fa-clock"></i>
                    <span><strong><?php echo $page_expiring; ?></strong> expiring soon</span>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            
            <!-- Inventory Table -->
            <div class="table-container">
                <?php if (empty($items)): ?>
                    <div class="empty-state">
                        <i class="fas fa-box-open"></i>
                        <h3>No Inventory Items Found</h3>
                        <p>Start by adding your first inventory item.</p>
                        <a href="add.php" class="btn btn-primary">Add Your First Item</a>
                    </div>
                <?php else: ?>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th>Category</th>
                                <th>Stock Level</th>
                                <th>Unit</th>
                                <th>Price</th>
                                <th>Supplier</th>
                                <th>Expiry</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $item): 
                                $stock_percentage = ($item['reorder_level'] > 0) ? min(($item['quantity'] / $item['reorder_level']) * 100, 100) : 100;
                                $is_low = $item['quantity'] <= $item['reorder_level'] && $item['quantity'] > 0;
                                $is_out = $item['quantity'] <= 0;
                                $is_expiring = $item['expiry_date'] && strtotime($item['expiry_date']) <= strtotime('+30 days') && strtotime($item['expiry_date']) >= time();
                            ?>
                            <tr class="<?php echo $is_out ? 'row-out' : ($is_low ? 'row-low' : ($is_expiring ? 'row-expiring' : '')); ?>">
                                <td>
                                    <div class="item-info">
                                        <?php if ($item['image']): ?>
                                            <img src="../assets/uploads/inventory/<?php echo $item['image']; ?>" alt="<?php echo $item['item_name']; ?>" class="item-thumb">
                                        <?php else: ?>
                                            <div class="item-icon">
                                                <i class="fas fa-<?php 
                                                    echo $item['category'] == 'seeds' ? 'seedling' : 
                                                        ($item['category'] == 'fertilizer' ? 'flask' : 
                                                        ($item['category'] == 'feed' ? 'wheat-alt' : 
                                                        ($item['category'] == 'equipment' ? 'tractor' : 'box'))); 
                                                ?>"></i>
                                            </div>
                                        <?php endif; ?>
                                        <div>
                                            <strong><?php echo htmlspecialchars($item['item_name']); ?></strong>
                                            <?php if (!empty($item['notes'])): ?>
                                                <small><?php echo htmlspecialchars(substr($item['notes'], 0, 30)) . (strlen($item['notes']) > 30 ? '...' : ''); ?></small>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td><span class="category-badge category-<?php echo $item['category']; ?>"><?php echo ucfirst($item['category']); ?></span></td>
                                <td>
                                    <div class="stock-info">
                                        <span class="stock-quantity"><?php echo formatNumber($item['quantity']); ?> <?php echo $item['unit']; ?></span>
                                        <div class="stock-bar">
                                            <div class="stock-fill" style="width: <?php echo $stock_percentage; ?>%; background-color: <?php 
                                                echo $is_out ? '#dc3545' : ($is_low ? '#ffc107' : '#28a745'); 
                                            ?>;"></div>
                                        </div>
                                    </div>
                                </td>
                                <td><?php echo $item['unit']; ?></td>
                                <td><?php echo $item['unit_price'] ? formatCurrency($item['unit_price']) : '-'; ?></td>
                                <td><?php echo htmlspecialchars($item['supplier'] ?? '-'); ?></td>
                                <td>
                                    <?php if ($item['expiry_date']): ?>
                                        <span class="<?php echo $is_expiring ? 'text-warning' : ''; ?>">
                                            <?php echo formatDate($item['expiry_date']); ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted">No expiry</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($is_out): ?>
                                        <span class="status-badge status-out">Out of Stock</span>
                                    <?php elseif ($is_low): ?>
                                        <span class="status-badge status-low">Low Stock</span>
                                    <?php elseif ($is_expiring): ?>
                                        <span class="status-badge status-expiring">Expiring</span>
                                    <?php else: ?>
                                        <span class="status-badge status-ok">In Stock</span>
                                    <?php endif; ?>
                                </td>
                                <td class="actions">
                                    <a href="view.php?id=<?php echo $item['item_id']; ?>" class="btn-icon" title="View Details">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="edit.php?id=<?php echo $item['item_id']; ?>" class="btn-icon" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="add-transaction.php?item=<?php echo $item['item_id']; ?>" class="btn-icon" title="Add Transaction">
                                        <i class="fas fa-exchange-alt"></i>
                                    </a>
                                    <button onclick="deleteItem(<?php echo $item['item_id']; ?>)" class="btn-icon text-danger" title="Delete">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    
                    <!-- Pagination -->
                    <?php if ($totalPages > 1): ?>
                    <div class="pagination">
                        <?php if ($page > 1): ?>
                            <a href="?page=<?php echo $page-1; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo $category; ?>&stock_status=<?php echo $stock_status; ?>" class="page-link">
                                <i class="fas fa-chevron-left"></i>
                            </a>
                        <?php endif; ?>
                        
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo $category; ?>&stock_status=<?php echo $stock_status; ?>" 
                               class="page-link <?php echo $i == $page ? 'active' : ''; ?>">
                                <?php echo $i; ?>
                            </a>
                        <?php endfor; ?>
                        
                        <?php if ($page < $totalPages): ?>
                            <a href="?page=<?php echo $page+1; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo $category; ?>&stock_status=<?php echo $stock_status; ?>" class="page-link">
                                <i class="fas fa-chevron-right"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>

            <!-- ===================================================== -->
            <!-- WELL-STRUCTURED INVENTORY SUMMARY TABLE -->
            <!-- ===================================================== -->
            
            <?php if (!empty($items)): ?>
            <div class="summary-section">
                <h2><i class="fas fa-chart-pie"></i> Inventory Summary</h2>
                
                <!-- Category Summary Cards -->
                <div class="category-summary-grid">
                    <?php 
                    $category_colors = [
                        'seeds' => '#28a745',
                        'fertilizer' => '#fd7e14',
                        'pesticide' => '#dc3545',
                        'feed' => '#ffc107',
                        'medicine' => '#17a2b8',
                        'equipment' => '#6f42c1',
                        'tools' => '#007bff',
                        'other' => '#6c757d'
                    ];
                    
                    foreach ($category_summary as $cat => $data): 
                        $color = $category_colors[$cat] ?? '#6c757d';
                        $percentage = $page_total_value > 0 ? round(($data['value'] / $page_total_value) * 100, 1) : 0;
                    ?>
                    <div class="category-card" style="border-top-color: <?php echo $color; ?>;">
                        <div class="category-header">
                            <span class="category-title">
                                <i class="fas fa-<?php 
                                    echo $cat == 'seeds' ? 'seedling' : 
                                        ($cat == 'fertilizer' ? 'flask' : 
                                        ($cat == 'feed' ? 'wheat-alt' : 
                                        ($cat == 'medicine' ? 'capsules' : 
                                        ($cat == 'equipment' ? 'tractor' : 
                                        ($cat == 'tools' ? 'wrench' : 'box'))))); 
                                ?>"></i>
                                <?php echo ucfirst($cat); ?>
                            </span>
                            <span class="category-count"><?php echo $data['count']; ?> items</span>
                        </div>
                        <div class="category-details">
                            <div class="detail-row">
                                <span class="detail-label">Total Value:</span>
                                <span class="detail-value"><?php echo formatCurrency($data['value']); ?></span>
                            </div>
                            <div class="detail-row">
                                <span class="detail-label">% of Total:</span>
                                <span class="detail-value"><?php echo $percentage; ?>%</span>
                            </div>
                            <div class="progress-bar">
                                <div class="progress-fill" style="width: <?php echo $percentage; ?>%; background-color: <?php echo $color; ?>;"></div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Main Summary Table -->
                <div class="summary-table-container">
                    <h3><i class="fas fa-list"></i> Detailed Category Breakdown</h3>
                    
                    <table class="summary-table">
                        <thead>
                            <tr>
                                <th>Category</th>
                                <th>Items</th>
                                <th>Products</th>
                                <th>Total Quantity</th>
                                <th>Total Value</th>
                                <th>Stock Status</th>
                                <th>Value %</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $grand_total_qty = 0;
                            $grand_total_value = 0;
                            
                            foreach ($category_summary as $cat => $data):
                                // Calculate total quantity for this category
                                $total_qty = 0;
                                $products = [];
                                foreach ($items as $item) {
                                    if ($item['category'] == $cat) {
                                        $total_qty += $item['quantity'];
                                        $products[] = $item['item_name'] . ' (' . formatNumber($item['quantity']) . ' ' . $item['unit'] . ')';
                                    }
                                }
                                $grand_total_qty += $total_qty;
                                $grand_total_value += $data['value'];
                                $value_percentage = $page_total_value > 0 ? round(($data['value'] / $page_total_value) * 100, 1) : 0;
                            ?>
                            <tr>
                                <td>
                                    <span class="category-badge category-<?php echo $cat; ?>">
                                        <i class="fas fa-<?php 
                                            echo $cat == 'seeds' ? 'seedling' : 
                                                ($cat == 'fertilizer' ? 'flask' : 
                                                ($cat == 'feed' ? 'wheat-alt' : 
                                                ($cat == 'medicine' ? 'capsules' : 
                                                ($cat == 'equipment' ? 'tractor' : 
                                                ($cat == 'tools' ? 'wrench' : 'box'))))); 
                                        ?>"></i>
                                        <?php echo ucfirst($cat); ?>
                                    </span>
                                </td>
                                <td class="text-center"><?php echo $data['count']; ?></td>
                                <td>
                                    <div class="product-list">
                                        <?php 
                                        $display_products = array_slice($products, 0, 3);
                                        echo implode('<br>', array_map('htmlspecialchars', $display_products));
                                        if (count($products) > 3) {
                                            echo '<br><span class="more-products">+' . (count($products) - 3) . ' more</span>';
                                        }
                                        ?>
                                    </div>
                                </td>
                                <td class="text-right"><?php echo formatNumber($total_qty); ?></td>
                                <td class="text-right"><?php echo formatCurrency($data['value']); ?></td>
                                <td>
                                    <?php
                                    $cat_low = 0;
                                    $cat_out = 0;
                                    foreach ($items as $item) {
                                        if ($item['category'] == $cat) {
                                            if ($item['quantity'] <= 0) $cat_out++;
                                            elseif ($item['quantity'] <= $item['reorder_level']) $cat_low++;
                                        }
                                    }
                                    ?>
                                    <div class="stock-status-indicator">
                                        <?php if ($cat_out > 0): ?>
                                            <span class="status-dot out"></span> Out: <?php echo $cat_out; ?>
                                        <?php endif; ?>
                                        <?php if ($cat_low > 0): ?>
                                            <span class="status-dot low"></span> Low: <?php echo $cat_low; ?>
                                        <?php endif; ?>
                                        <?php if ($cat_out == 0 && $cat_low == 0): ?>
                                            <span class="status-dot good"></span> Good
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="value-progress">
                                        <span class="value-percent"><?php echo $value_percentage; ?>%</span>
                                        <div class="progress-bar">
                                            <div class="progress-fill" style="width: <?php echo $value_percentage; ?>%; background-color: <?php echo $category_colors[$cat] ?? '#6c757d'; ?>;"></div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <th colspan="2">Total</th>
                                <th><?php echo $page_total_items; ?> items</th>
                                <th class="text-right"><?php echo formatNumber($grand_total_qty); ?></th>
                                <th class="text-right"><?php echo formatCurrency($grand_total_value); ?></th>
                                <th></th>
                                <th></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                
                <!-- Stock Status Summary -->
                <div class="stock-summary">
                    <h3><i class="fas fa-exclamation-triangle"></i> Stock Status Overview</h3>
                    
                    <div class="stock-status-grid">
                        <!-- Good Stock -->
                        <div class="status-card good">
                            <div class="status-icon">
                                <i class="fas fa-check-circle"></i>
                            </div>
                            <div class="status-details">
                                <span class="status-label">In Stock</span>
                                <span class="status-count"><?php echo $page_total_items - $page_low_stock - $page_out_stock; ?></span>
                                <span class="status-percent"><?php echo $page_total_items > 0 ? round((($page_total_items - $page_low_stock - $page_out_stock) / $page_total_items) * 100, 1) : 0; ?>%</span>
                            </div>
                        </div>
                        
                        <!-- Low Stock -->
                        <div class="status-card warning">
                            <div class="status-icon">
                                <i class="fas fa-exclamation-triangle"></i>
                            </div>
                            <div class="status-details">
                                <span class="status-label">Low Stock</span>
                                <span class="status-count"><?php echo $page_low_stock; ?></span>
                                <span class="status-percent"><?php echo $page_total_items > 0 ? round(($page_low_stock / $page_total_items) * 100, 1) : 0; ?>%</span>
                            </div>
                        </div>
                        
                        <!-- Out of Stock -->
                        <div class="status-card danger">
                            <div class="status-icon">
                                <i class="fas fa-times-circle"></i>
                            </div>
                            <div class="status-details">
                                <span class="status-label">Out of Stock</span>
                                <span class="status-count"><?php echo $page_out_stock; ?></span>
                                <span class="status-percent"><?php echo $page_total_items > 0 ? round(($page_out_stock / $page_total_items) * 100, 1) : 0; ?>%</span>
                            </div>
                        </div>
                        
                        <!-- Expiring Soon -->
                        <div class="status-card info">
                            <div class="status-icon">
                                <i class="fas fa-clock"></i>
                            </div>
                            <div class="status-details">
                                <span class="status-label">Expiring Soon</span>
                                <span class="status-count"><?php echo $page_expiring; ?></span>
                                <span class="status-percent"><?php echo $page_total_items > 0 ? round(($page_expiring / $page_total_items) * 100, 1) : 0; ?>%</span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Value Distribution Chart (Text-based) -->
                <div class="value-distribution">
                    <h3><i class="fas fa-chart-pie"></i> Value Distribution by Category</h3>
                    
                    <div class="distribution-bars">
                        <?php foreach ($category_summary as $cat => $data): 
                            $percentage = $page_total_value > 0 ? round(($data['value'] / $page_total_value) * 100, 1) : 0;
                            $color = $category_colors[$cat] ?? '#6c757d';
                        ?>
                        <div class="distribution-item">
                            <div class="distribution-label">
                                <span><i class="fas fa-<?php 
                                    echo $cat == 'seeds' ? 'seedling' : 
                                        ($cat == 'fertilizer' ? 'flask' : 
                                        ($cat == 'feed' ? 'wheat-alt' : 
                                        ($cat == 'medicine' ? 'capsules' : 
                                        ($cat == 'equipment' ? 'tractor' : 
                                        ($cat == 'tools' ? 'wrench' : 'box'))))); 
                                ?>"></i> <?php echo ucfirst($cat); ?></span>
                                <span><?php echo formatCurrency($data['value']); ?> (<?php echo $percentage; ?>%)</span>
                            </div>
                            <div class="progress-bar">
                                <div class="progress-fill" style="width: <?php echo $percentage; ?>%; background-color: <?php echo $color; ?>;"></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                
                <!-- Legend -->
                <div class="summary-legend">
                    <span><i class="fas fa-circle" style="color: #28a745;"></i> Good Stock</span>
                    <span><i class="fas fa-circle" style="color: #ffc107;"></i> Low Stock</span>
                    <span><i class="fas fa-circle" style="color: #dc3545;"></i> Out of Stock</span>
                    <span><i class="fas fa-circle" style="color: #17a2b8;"></i> Expiring Soon</span>
                    <span><i class="fas fa-tag"></i> Category Colors</span>
                </div>
            </div>
            <?php endif; ?>
            
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal" id="deleteModal">
    <div class="modal-content" style="max-width: 400px;">
        <div class="modal-header">
            <h3>Confirm Delete</h3>
            <button class="close-modal">&times;</button>
        </div>
        <div class="modal-body">
            <p>Are you sure you want to delete this item? This will also delete all transaction history and cannot be undone.</p>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="closeDeleteModal()">Cancel</button>
            <button class="btn btn-danger" id="confirmDelete">Delete</button>
        </div>
    </div>
</div>

<script>
let itemToDelete = null;

function deleteItem(itemId) {
    itemToDelete = itemId;
    document.getElementById('deleteModal').style.display = 'flex';
}

function closeDeleteModal() {
    document.getElementById('deleteModal').style.display = 'none';
    itemToDelete = null;
}

document.getElementById('confirmDelete').addEventListener('click', function() {
    if (itemToDelete) {
        window.location.href = 'delete.php?id=' + itemToDelete;
    }
});

window.addEventListener('click', function(e) {
    const modal = document.getElementById('deleteModal');
    if (e.target === modal) {
        closeDeleteModal();
    }
});
</script>

<style>
/* ========================================
   Inventory Page Specific Styles
======================================== */

.stat-detail {
    display: block;
    font-size: 0.75rem;
    color: #999;
    margin-top: 3px;
}

/* Table Container with Horizontal Scroll */
.table-container {
    overflow-x: auto;
    margin-bottom: 20px;
    border-radius: 8px;
    box-shadow: var(--card-shadow);
    background: #fff;
}

/* Enhanced Data Table */
.data-table {
    width: 100%;
    border-collapse: collapse;
    min-width: 900px; /* Ensures minimum width for all columns */
}

.data-table thead {
    background: linear-gradient(135deg, #2E7D32 0%, #1B5E20 100%);
    color: white;
    position: sticky;
    top: 0;
    z-index: 10;
}

.data-table th {
    padding: 14px 12px;
    text-align: left;
    font-weight: 600;
    font-size: 0.85rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    white-space: nowrap;
    border-bottom: 2px solid #1B5E20;
}

.data-table th:first-child {
    border-radius: 8px 0 0 0;
    padding-left: 16px;
}

.data-table th:last-child {
    border-radius: 0 8px 0 0;
    text-align: center;
    width: 120px;
}

.data-table td {
    padding: 12px;
    border-bottom: 1px solid #e8e8e8;
    vertical-align: middle;
    font-size: 0.9rem;
}

.data-table tbody tr {
    transition: background-color 0.2s;
}

.data-table tbody tr:hover {
    background-color: #f8fbf8;
}

.data-table td.actions {
    text-align: center;
    white-space: nowrap;
}

/* Compact Stock Level Column */
.data-table td:nth-child(3),
.data-table th:nth-child(3) {
    min-width: 140px;
}

/* Compact Unit Column */
.data-table td:nth-child(4),
.data-table th:nth-child(4) {
    width: 70px;
    text-align: center;
}

/* Compact Price Column */
.data-table td:nth-child(5),
.data-table th:nth-child(5) {
    min-width: 90px;
    text-align: right;
}

/* Compact Supplier Column */
.data-table td:nth-child(6),
.data-table th:nth-child(6) {
    max-width: 150px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

/* Compact Expiry Column */
.data-table td:nth-child(7),
.data-table th:nth-child(7) {
    min-width: 100px;
}

/* Compact Status Column */
.data-table td:nth-child(8),
.data-table th:nth-child(8) {
    min-width: 100px;
    text-align: center;
}

/* Page Stats Bar */
.page-stats-bar {
    background: #f8f9fa;
    border-radius: 8px;
    padding: 12px 20px;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 20px;
    flex-wrap: wrap;
    border: 1px solid #e0e0e0;
}

.stat-chip {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 4px 12px;
    background: #fff;
    border-radius: 20px;
    box-shadow: var(--shadow-sm);
    font-size: 0.9rem;
}

.stat-chip i {
    color: var(--primary);
}

.stat-chip.warning i {
    color: #ffc107;
}

.stat-chip.danger i {
    color: #dc3545;
}

.stat-chip.info i {
    color: #17a2b8;
}

/* Summary Section */
.summary-section {
    background: #fff;
    border-radius: 12px;
    padding: 25px;
    margin-top: 30px;
    box-shadow: var(--card-shadow);
}

.summary-section h2 {
    margin-bottom: 25px;
    display: flex;
    align-items: center;
    gap: 10px;
    color: #333;
    font-size: 1.3rem;
}

.summary-section h3 {
    margin: 20px 0 15px;
    display: flex;
    align-items: center;
    gap: 10px;
    color: #555;
    font-size: 1.1rem;
}

/* Category Summary Cards */
.category-summary-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.category-card {
    background: #f8f9fa;
    border-radius: 10px;
    padding: 15px;
    border-top: 4px solid;
    box-shadow: var(--shadow-sm);
}

.category-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 12px;
}

.category-title {
    font-weight: 600;
    font-size: 1rem;
    display: flex;
    align-items: center;
    gap: 6px;
}

.category-title i {
    font-size: 1rem;
}

.category-count {
    background: rgba(0,0,0,0.05);
    padding: 2px 8px;
    border-radius: 12px;
    font-size: 0.8rem;
}

.category-details {
    margin-top: 10px;
}

.detail-row {
    display: flex;
    justify-content: space-between;
    margin-bottom: 8px;
    font-size: 0.9rem;
}

.detail-label {
    color: #666;
}

.detail-value {
    font-weight: 600;
    color: #333;
}

/* Summary Table Container */
.summary-table-container {
    margin-bottom: 30px;
    overflow-x: auto;
}

.summary-table {
    width: 100%;
    border-collapse: collapse;
    background: #f8f9fa;
    border-radius: 8px;
    overflow: hidden;
}

.summary-table th {
    background: #e9ecef;
    padding: 15px;
    text-align: left;
    font-weight: 600;
    color: #333;
    font-size: 0.9rem;
}

.summary-table td {
    padding: 15px;
    border-bottom: 1px solid #dee2e6;
    vertical-align: top;
}

.summary-table tbody tr:hover {
    background: #f1f3f5;
}

.summary-table tfoot th {
    background: #e9ecef;
    padding: 15px;
    border-top: 2px solid #ced4da;
}

.text-center {
    text-align: center;
}

.text-right {
    text-align: right;
}

.product-list {
    font-size: 0.85rem;
    line-height: 1.5;
    color: #666;
}

.more-products {
    color: var(--primary);
    font-size: 0.8rem;
    font-style: italic;
}

/* Stock Status Indicator */
.stock-status-indicator {
    display: flex;
    flex-direction: column;
    gap: 3px;
    font-size: 0.85rem;
}

.status-dot {
    display: inline-block;
    width: 8px;
    height: 8px;
    border-radius: 50%;
    margin-right: 5px;
}

.status-dot.good {
    background-color: #28a745;
}

.status-dot.low {
    background-color: #ffc107;
}

.status-dot.out {
    background-color: #dc3545;
}

/* Value Progress */
.value-progress {
    display: flex;
    align-items: center;
    gap: 10px;
    min-width: 100px;
}

.value-percent {
    font-size: 0.85rem;
    font-weight: 600;
    min-width: 45px;
}

.value-progress .progress-bar {
    flex: 1;
    height: 6px;
    background: #e0e0e0;
    border-radius: 3px;
    overflow: hidden;
}

.value-progress .progress-fill {
    height: 100%;
    border-radius: 3px;
}

/* Stock Status Grid */
.stock-status-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.status-card {
    background: #f8f9fa;
    border-radius: 10px;
    padding: 20px;
    display: flex;
    align-items: center;
    gap: 15px;
    border-left: 4px solid;
}

.status-card.good {
    border-left-color: #28a745;
}

.status-card.warning {
    border-left-color: #ffc107;
}

.status-card.danger {
    border-left-color: #dc3545;
}

.status-card.info {
    border-left-color: #17a2b8;
}

.status-icon {
    width: 50px;
    height: 50px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
}

.status-card.good .status-icon {
    background: #e8f5e9;
    color: #28a745;
}

.status-card.warning .status-icon {
    background: #fff3e0;
    color: #ffc107;
}

.status-card.danger .status-icon {
    background: #ffebee;
    color: #dc3545;
}

.status-card.info .status-icon {
    background: #e3f2fd;
    color: #17a2b8;
}

.status-details {
    flex: 1;
}

.status-label {
    display: block;
    font-size: 0.85rem;
    color: #666;
    margin-bottom: 3px;
}

.status-count {
    display: block;
    font-size: 1.8rem;
    font-weight: 700;
    color: #333;
    line-height: 1.2;
}

.status-percent {
    display: block;
    font-size: 0.8rem;
    color: #999;
}

/* Value Distribution */
.value-distribution {
    margin-top: 20px;
}

.distribution-bars {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.distribution-item {
    width: 100%;
}

.distribution-label {
    display: flex;
    justify-content: space-between;
    margin-bottom: 5px;
    font-size: 0.9rem;
}

.distribution-label span:first-child {
    display: flex;
    align-items: center;
    gap: 5px;
    color: #333;
}

.distribution-label span:last-child {
    color: #666;
}

.distribution-item .progress-bar {
    height: 8px;
    background: #e0e0e0;
    border-radius: 4px;
    overflow: hidden;
}

.distribution-item .progress-fill {
    height: 100%;
    border-radius: 4px;
}

/* Summary Legend */
.summary-legend {
    display: flex;
    gap: 20px;
    margin-top: 25px;
    padding-top: 15px;
    border-top: 1px solid #e0e0e0;
    flex-wrap: wrap;
}

.summary-legend span {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 0.9rem;
    color: #666;
}

.summary-legend i {
    font-size: 0.8rem;
}

/* Item Info */
.item-info {
    display: flex;
    align-items: center;
    gap: 12px;
}

.item-thumb {
    width: 40px;
    height: 40px;
    border-radius: 8px;
    object-fit: cover;
}

.item-icon {
    width: 40px;
    height: 40px;
    border-radius: 8px;
    background: #f0f0f0;
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--primary);
}

.item-info small {
    display: block;
    color: #666;
    font-size: 0.7rem;
    margin-top: 2px;
}

/* Category Badges */
.category-badge {
    padding: 4px 10px;
    border-radius: 4px;
    font-size: 0.8rem;
    font-weight: 500;
    display: inline-flex;
    align-items: center;
    gap: 4px;
}

.category-seeds {
    background: #e8f5e9;
    color: #2e7d32;
}

.category-fertilizer {
    background: #fff3e0;
    color: #f57c00;
}

.category-pesticide {
    background: #ffebee;
    color: #c62828;
}

.category-feed {
    background: #e0f2f1;
    color: #00695c;
}

.category-medicine {
    background: #e1f5fe;
    color: #0288d1;
}

.category-equipment {
    background: #f3e5f5;
    color: #7b1fa2;
}

.category-tools {
    background: #e8eaf6;
    color: #283593;
}

.category-other {
    background: #f5f5f5;
    color: #616161;
}

/* Stock Info */
.stock-info {
    width: 150px;
}

.stock-quantity {
    font-weight: 600;
    margin-bottom: 5px;
    display: block;
}

.stock-bar {
    height: 6px;
    background: #e0e0e0;
    border-radius: 3px;
    overflow: hidden;
}

.stock-fill {
    height: 100%;
    border-radius: 3px;
    transition: width 0.3s;
}

/* Status Badges */
.status-badge {
    padding: 4px 10px;
    border-radius: 4px;
    font-size: 0.8rem;
    font-weight: 500;
    display: inline-block;
}

.status-ok {
    background: #e8f5e9;
    color: #2e7d32;
}

.status-low {
    background: #fff3e0;
    color: #f57c00;
}

.status-out {
    background: #ffebee;
    color: #c62828;
}

.status-expiring {
    background: #e3f2fd;
    color: #1976d2;
}

/* Row Colors */
.row-out {
    background: #fff5f5;
}

.row-low {
    background: #fffaf0;
}

.row-expiring {
    background: #f0f7ff;
}

.text-warning {
    color: #f57c00;
    font-weight: 600;
}

/* Responsive */
@media (max-width: 768px) {
    .page-stats-bar {
        flex-direction: column;
        align-items: flex-start;
    }
    
    .category-summary-grid {
        grid-template-columns: 1fr;
    }
    
    .stock-status-grid {
        grid-template-columns: 1fr;
    }
    
    .summary-table {
        font-size: 0.9rem;
    }
    
    .summary-table td {
        padding: 10px;
    }
    
    .value-progress {
        min-width: 80px;
    }
}

@media (max-width: 480px) {
    .item-info {
        flex-direction: column;
        align-items: flex-start;
    }
    
    .stock-info {
        width: 100%;
    }
}
</style>

<?php include '../includes/footer.php'; ?>