 <?php
/**
 * Inventory Report Page
 * FarmTrack - Inventory status and value report
 */

session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$pageTitle = "Inventory Report";

require_once '../config/config.php';

// Get current user
$currentUser = getCurrentUser($db);

// =====================================================
// SUMMARY STATISTICS
// =====================================================

// Total items
$stmt = $db->prepare("SELECT COUNT(*) as total FROM inventory WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$total_items = $stmt->fetch()['total'];

// Total value
$stmt = $db->prepare("SELECT SUM(quantity * unit_price) as total_value FROM inventory WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$total_value = $stmt->fetch()['total_value'] ?? 0;

// Low stock items
$stmt = $db->prepare("
    SELECT COUNT(*) as count 
    FROM inventory 
    WHERE user_id = ? AND quantity <= reorder_level AND quantity > 0
");
$stmt->execute([$_SESSION['user_id']]);
$low_stock = $stmt->fetch()['count'];

// Out of stock
$stmt = $db->prepare("
    SELECT COUNT(*) as count 
    FROM inventory 
    WHERE user_id = ? AND quantity <= 0
");
$stmt->execute([$_SESSION['user_id']]);
$out_of_stock = $stmt->fetch()['count'];

// Expiring soon
$stmt = $db->prepare("
    SELECT COUNT(*) as count 
    FROM inventory 
    WHERE user_id = ? AND expiry_date IS NOT NULL 
    AND expiry_date <= DATE_ADD(NOW(), INTERVAL 30 DAY)
    AND expiry_date >= CURDATE()
");
$stmt->execute([$_SESSION['user_id']]);
$expiring_soon = $stmt->fetch()['count'];

// =====================================================
// INVENTORY BY CATEGORY
// =====================================================

$stmt = $db->prepare("
    SELECT 
        category,
        COUNT(*) as item_count,
        SUM(quantity) as total_quantity,
        SUM(quantity * unit_price) as category_value,
        AVG(unit_price) as avg_price
    FROM inventory 
    WHERE user_id = ?
    GROUP BY category
    ORDER BY category_value DESC
");
$stmt->execute([$_SESSION['user_id']]);
$category_breakdown = $stmt->fetchAll();

// =====================================================
// EXPIRING ITEMS
// =====================================================

$stmt = $db->prepare("
    SELECT * FROM inventory 
    WHERE user_id = ? AND expiry_date IS NOT NULL 
    AND expiry_date <= DATE_ADD(NOW(), INTERVAL 60 DAY)
    ORDER BY expiry_date ASC
    LIMIT 10
");
$stmt->execute([$_SESSION['user_id']]);
$expiring_items = $stmt->fetchAll();

// =====================================================
// TOP VALUE ITEMS
// =====================================================

$stmt = $db->prepare("
    SELECT * FROM inventory 
    WHERE user_id = ?
    ORDER BY (quantity * unit_price) DESC
    LIMIT 10
");
$stmt->execute([$_SESSION['user_id']]);
$top_value_items = $stmt->fetchAll();

// =====================================================
// RECENT TRANSACTIONS
// =====================================================

$stmt = $db->prepare("
    SELECT t.*, i.item_name 
    FROM inventory_transactions t
    JOIN inventory i ON t.item_id = i.item_id
    WHERE i.user_id = ?
    ORDER BY t.transaction_date DESC
    LIMIT 10
");
$stmt->execute([$_SESSION['user_id']]);
$recent_transactions = $stmt->fetchAll();

include '../includes/header.php';
?>

<div class="dashboard-wrapper">
    <?php include '../includes/sidebar.php'; ?>
    
    <div class="dashboard-main">

        
        <div class="dashboard-content">
            <!-- Page Header -->
            <div class="page-header">
                <div class="header-left">
                    <h1><i class="fas fa-boxes"></i> Inventory Report</h1>
                    <p>Stock levels, values, and expiry tracking</p>
                </div>
                <div class="header-right">
                    <button onclick="exportToPDF()" class="btn btn-success">
                        <i class="fas fa-download"></i> Export PDF
                    </button>
                    <button onclick="window.print()" class="btn btn-info">
                        <i class="fas fa-print"></i> Print
                    </button>
                </div>
            </div>

            <!-- Alert Summary -->
            <?php if ($low_stock > 0 || $out_of_stock > 0 || $expiring_soon > 0): ?>
            <div class="alert-summary">
                <?php if ($out_of_stock > 0): ?>
                <div class="alert-item alert-danger">
                    <i class="fas fa-times-circle"></i>
                    <span><?php echo $out_of_stock; ?> items out of stock</span>
                </div>
                <?php endif; ?>
                
                <?php if ($low_stock > 0): ?>
                <div class="alert-item alert-warning">
                    <i class="fas fa-exclamation-triangle"></i>
                    <span><?php echo $low_stock; ?> items low on stock</span>
                </div>
                <?php endif; ?>
                
                <?php if ($expiring_soon > 0): ?>
                <div class="alert-item alert-info">
                    <i class="fas fa-clock"></i>
                    <span><?php echo $expiring_soon; ?> items expiring soon</span>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <!-- Summary Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo $total_items; ?></h3>
                        <p>Total Items</p>
                    </div>
                    <div class="stat-icon primary">
                        <i class="fas fa-box"></i>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo formatCurrency($total_value); ?></h3>
                        <p>Total Value</p>
                    </div>
                    <div class="stat-icon success">
                        <i class="fas fa-coins"></i>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo $low_stock; ?></h3>
                        <p>Low Stock Items</p>
                    </div>
                    <div class="stat-icon warning">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo $expiring_soon; ?></h3>
                        <p>Expiring Soon</p>
                    </div>
                    <div class="stat-icon info">
                        <i class="fas fa-calendar-exclamation"></i>
                    </div>
                </div>
            </div>

            <!-- Category Breakdown -->
            <div class="report-section">
                <h2><i class="fas fa-chart-pie"></i> Inventory by Category</h2>
                
                <table class="report-table">
                    <thead>
                        <tr>
                            <th>Category</th>
                            <th>Items</th>
                            <th>Total Quantity</th>
                            <th>Average Price</th>
                            <th>Category Value</th>
                            <th>% of Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($category_breakdown as $cat): 
                            $percentage = $total_value > 0 ? round(($cat['category_value'] / $total_value) * 100, 1) : 0;
                        ?>
                        <tr>
                            <td><strong><?php echo ucfirst($cat['category']); ?></strong></td>
                            <td><?php echo $cat['item_count']; ?></td>
                            <td><?php echo formatNumber($cat['total_quantity']); ?></td>
                            <td><?php echo formatCurrency($cat['avg_price']); ?></td>
                            <td><?php echo formatCurrency($cat['category_value']); ?></td>
                            <td>
                                <div class="progress-cell">
                                    <span class="progress-value"><?php echo $percentage; ?>%</span>
                                    <div class="progress-bar">
                                        <div class="progress-fill" style="width: <?php echo $percentage; ?>%"></div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Charts Row -->
            <div class="charts-row">
                <!-- Category Value Chart -->
                <div class="chart-card">
                    <h3><i class="fas fa-chart-pie"></i> Value by Category</h3>
                    <div class="chart-container">
                        <canvas id="categoryChart"></canvas>
                    </div>
                </div>

                <!-- Stock Status Chart -->
                <div class="chart-card">
                    <h3><i class="fas fa-chart-bar"></i> Stock Status</h3>
                    <div class="chart-container">
                        <canvas id="stockChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Expiring Items -->
            <?php if (!empty($expiring_items)): ?>
            <div class="report-section">
                <h2><i class="fas fa-clock"></i> Items Expiring Soon</h2>
                
                <table class="report-table">
                    <thead>
                        <tr>
                            <th>Item</th>
                            <th>Category</th>
                            <th>Quantity</th>
                            <th>Expiry Date</th>
                            <th>Days Left</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($expiring_items as $item): 
                            $days_left = (strtotime($item['expiry_date']) - time()) / (60 * 60 * 24);
                            $days_left = round($days_left);
                        ?>
                        <tr class="<?php echo $days_left <= 7 ? 'critical' : ($days_left <= 30 ? 'warning' : ''); ?>">
                            <td><?php echo htmlspecialchars($item['item_name']); ?></td>
                            <td><?php echo ucfirst($item['category']); ?></td>
                            <td><?php echo formatNumber($item['quantity']); ?> <?php echo $item['unit']; ?></td>
                            <td><?php echo formatDate($item['expiry_date']); ?></td>
                            <td>
                                <span class="days-badge days-<?php 
                                    echo $days_left <= 7 ? 'critical' : ($days_left <= 30 ? 'warning' : 'ok'); 
                                ?>">
                                    <?php echo $days_left; ?> days
                                </span>
                            </td>
                            <td>
                                <a href="../inventory/edit.php?id=<?php echo $item['item_id']; ?>" class="btn-icon">
                                    <i class="fas fa-edit"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>

            <!-- Top Value Items -->
            <?php if (!empty($top_value_items)): ?>
            <div class="report-section">
                <h2><i class="fas fa-crown"></i> Highest Value Items</h2>
                
                <table class="report-table">
                    <thead>
                        <tr>
                            <th>Item</th>
                            <th>Category</th>
                            <th>Quantity</th>
                            <th>Unit Price</th>
                            <th>Total Value</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($top_value_items as $item): 
                            $total = $item['quantity'] * ($item['unit_price'] ?? 0);
                        ?>
                        <tr>
                            <td><?php echo htmlspecialchars($item['item_name']); ?></td>
                            <td><?php echo ucfirst($item['category']); ?></td>
                            <td><?php echo formatNumber($item['quantity']); ?> <?php echo $item['unit']; ?></td>
                            <td><?php echo formatCurrency($item['unit_price'] ?? 0); ?></td>
                            <td><strong><?php echo formatCurrency($total); ?></strong></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>

            <!-- Recent Transactions -->
            <?php if (!empty($recent_transactions)): ?>
            <div class="report-section">
                <h2><i class="fas fa-history"></i> Recent Inventory Transactions</h2>
                
                <table class="report-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Item</th>
                            <th>Type</th>
                            <th>Quantity</th>
                            <th>Reference</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_transactions as $trans): ?>
                        <tr>
                            <td><?php echo formatDate($trans['transaction_date']); ?></td>
                            <td><?php echo htmlspecialchars($trans['item_name']); ?></td>
                            <td>
                                <span class="badge badge-<?php 
                                    echo $trans['transaction_type'] == 'purchase' ? 'success' : 
                                        ($trans['transaction_type'] == 'usage' ? 'warning' : 
                                        ($trans['transaction_type'] == 'sale' ? 'info' : 'danger')); 
                                ?>">
                                    <?php echo ucfirst($trans['transaction_type']); ?>
                                </span>
                            </td>
                            <td><?php echo formatNumber($trans['quantity']); ?></td>
                            <td><?php echo htmlspecialchars($trans['reference'] ?? '-'); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
<script>
// Category Chart
const categoryCtx = document.getElementById('categoryChart').getContext('2d');
new Chart(categoryCtx, {
    type: 'pie',
    data: {
        labels: <?php echo json_encode(array_map(function($cat) {
            return ucfirst($cat['category']);
        }, $category_breakdown)); ?>,
        datasets: [{
            data: <?php echo json_encode(array_column($category_breakdown, 'category_value')); ?>,
            backgroundColor: [
                '#28a745',
                '#ffc107',
                '#17a2b8',
                '#dc3545',
                '#6610f2',
                '#fd7e14'
            ]
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'bottom'
            }
        }
    }
});

// Stock Status Chart
const stockCtx = document.getElementById('stockChart').getContext('2d');
new Chart(stockCtx, {
    type: 'bar',
    data: {
        labels: ['In Stock', 'Low Stock', 'Out of Stock', 'Expiring Soon'],
        datasets: [{
            data: [
                <?php echo $total_items - $low_stock - $out_of_stock; ?>,
                <?php echo $low_stock; ?>,
                <?php echo $out_of_stock; ?>,
                <?php echo $expiring_soon; ?>
            ],
            backgroundColor: ['#28a745', '#ffc107', '#dc3545', '#17a2b8'],
            borderRadius: 6
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    stepSize: 1
                }
            }
        },
        plugins: {
            legend: {
                display: false
            }
        }
    }
});
</script>

<script>
function exportToPDF() {
    const btn = event.target;
    const originalText = btn.innerHTML;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Generating...';
    btn.disabled = true;
    
    const element = document.querySelector('.dashboard-content');
    const clone = element.cloneNode(true);
    const buttons = clone.querySelectorAll('.btn');
    buttons.forEach(b => b.remove());
    
    const container = document.createElement('div');
    container.appendChild(clone);
    container.style.width = '1200px';
    container.style.padding = '20px';
    container.style.background = '#fff';
    document.body.appendChild(container);
    
    const opt = {
        margin: 10,
        filename: 'inventory-report.pdf',
        image: { type: 'jpeg', quality: 0.98 },
        html2canvas: { scale: 2, useCORS: true },
        jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' }
    };
    
    html2pdf().set(opt).from(container).save().then(() => {
        document.body.removeChild(container);
        btn.innerHTML = originalText;
        btn.disabled = false;
    }).catch(err => {
        console.error('PDF generation failed:', err);
        alert('Failed to generate PDF. Please try again.');
        document.body.removeChild(container);
        btn.innerHTML = originalText;
        btn.disabled = false;
    });
}
</script>

<style>
.alert-summary {
    display: flex;
    gap: 15px;
    margin-bottom: 25px;
    flex-wrap: wrap;
}

.alert-item {
    padding: 12px 20px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    gap: 10px;
    flex: 1;
    min-width: 200px;
}

.alert-item.alert-danger {
    background: #ffebee;
    color: #c62828;
    border-left: 4px solid #c62828;
}

.alert-item.alert-warning {
    background: #fff3e0;
    color: #f57c00;
    border-left: 4px solid #f57c00;
}

.alert-item.alert-info {
    background: #e3f2fd;
    color: #1976d2;
    border-left: 4px solid #1976d2;
}

/* Report Section */
.report-section {
    background: #fff;
    border-radius: 12px;
    padding: 25px;
    margin-bottom: 30px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.08);
}

.report-section h2 {
    font-size: 1.3rem;
    margin-bottom: 20px;
    color: #333;
    display: flex;
    align-items: center;
    gap: 10px;
}

.report-section h2 i {
    color: #2E7D32;
}

/* Report Table Styling */
.report-table-container {
    overflow-x: auto;
    border-radius: 8px;
}

.report-table {
    width: 100%;
    border-collapse: collapse;
    min-width: 600px;
}

.report-table thead {
    background: linear-gradient(135deg, #2E7D32 0%, #1B5E20 100%);
    color: white;
    position: sticky;
    top: 0;
}

.report-table th {
    padding: 14px 12px;
    text-align: left;
    font-weight: 600;
    font-size: 0.85rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    white-space: nowrap;
    border-bottom: 2px solid #1B5E20;
}

.report-table th:first-child {
    border-radius: 8px 0 0 0;
    padding-left: 16px;
}

.report-table th:last-child {
    border-radius: 0 8px 0 0;
    text-align: center;
}

.report-table td {
    padding: 14px 12px;
    border-bottom: 1px solid #e8e8e8;
    vertical-align: middle;
    font-size: 0.9rem;
}

.report-table tbody tr {
    transition: background-color 0.2s;
}

.report-table tbody tr:hover {
    background-color: #f8fbf8;
}

.report-table td:last-child {
    text-align: center;
}

/* Progress Cell */
.progress-cell {
    display: flex;
    align-items: center;
    gap: 10px;
    min-width: 120px;
}

.progress-value {
    font-size: 0.85rem;
    font-weight: 600;
    min-width: 45px;
}

.progress-cell .progress-bar {
    flex: 1;
    height: 8px;
    background: #e0e0e0;
    border-radius: 4px;
    overflow: hidden;
}

.progress-cell .progress-fill {
    height: 100%;
    background: #2E7D32;
    border-radius: 4px;
}

/* Charts Row */
.charts-row {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
    gap: 25px;
    margin-bottom: 30px;
}

.chart-card {
    background: #fff;
    border-radius: 12px;
    padding: 25px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.08);
}

.chart-card h3 {
    font-size: 1.1rem;
    margin-bottom: 20px;
    color: #333;
    display: flex;
    align-items: center;
    gap: 10px;
}

.chart-card h3 i {
    color: #2E7D32;
}

.chart-container {
    height: 250px;
    position: relative;
}

/* Days Badge */
.days-badge {
    padding: 4px 10px;
    border-radius: 4px;
    font-size: 0.85rem;
    font-weight: 500;
}

.days-critical {
    background: #ffebee;
    color: #c62828;
}

.days-warning {
    background: #fff3e0;
    color: #f57c00;
}

.days-ok {
    background: #e8f5e9;
    color: #2e7d32;
}

tr.critical {
    background: #fff5f5;
}

tr.warning {
    background: #fffaf0;
}

/* Badge Styling */
.badge {
    padding: 4px 10px;
    border-radius: 4px;
    font-size: 0.8rem;
    font-weight: 500;
}

.badge-success {
    background: #e8f5e9;
    color: #2e7d32;
}

.badge-warning {
    background: #fff3e0;
    color: #f57c00;
}

.badge-info {
    background: #e3f2fd;
    color: #1976d2;
}

.badge-danger {
    background: #ffebee;
    color: #c62828;
}

/* Responsive */
@media (max-width: 768px) {
    .charts-row {
        grid-template-columns: 1fr;
    }
    
    .report-section {
        padding: 15px;
    }
    
    .report-table th,
    .report-table td {
        padding: 10px 8px;
        font-size: 0.85rem;
    }
    
    .alert-summary {
        flex-direction: column;
    }
    
    .alert-item {
        min-width: auto;
    }
}
</style>

<?php include '../includes/footer.php'; ?>
