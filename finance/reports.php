 <?php
/**
 * Financial Reports
 * FarmTrack - Generate financial reports and analytics
 */

session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$pageTitle = "Financial Reports";

require_once '../config/config.php';

// Get report parameters
$report_type = isset($_GET['type']) ? $_GET['type'] : 'profit_loss';
$period = isset($_GET['period']) ? $_GET['period'] : 'monthly';
$year = isset($_GET['year']) ? (int)$_GET['year'] : date('Y');
$month = isset($_GET['month']) ? (int)$_GET['month'] : date('m');

// Set date ranges based on period
switch ($period) {
    case 'yearly':
        $start_date = "$year-01-01";
        $end_date = "$year-12-31";
        $date_label = "Year $year";
        break;
    case 'quarterly':
        $quarter = ceil($month / 3);
        $start_month = ($quarter - 1) * 3 + 1;
        $end_month = $quarter * 3;
        $start_date = "$year-" . str_pad($start_month, 2, '0', STR_PAD_LEFT) . "-01";
        $end_date = "$year-" . str_pad($end_month, 2, '0', STR_PAD_LEFT) . "-" . date('t', strtotime("$year-$end_month-01"));
        $date_label = "Q$quarter $year";
        break;
    case 'monthly':
    default:
        $start_date = "$year-$month-01";
        $end_date = "$year-$month-" . date('t', strtotime("$year-$month-01"));
        $date_label = date('F Y', strtotime("$year-$month-01"));
        break;
}

// Get summary data
$stmt = $db->prepare("
    SELECT 
        COALESCE(SUM(CASE WHEN transaction_type = 'income' THEN amount ELSE 0 END), 0) as total_income,
        COALESCE(SUM(CASE WHEN transaction_type = 'expense' THEN amount ELSE 0 END), 0) as total_expenses,
        COUNT(*) as total_transactions
    FROM financial_transactions 
    WHERE user_id = ? AND transaction_date BETWEEN ? AND ?
");
$stmt->execute([$_SESSION['user_id'], $start_date, $end_date]);
$summary = $stmt->fetch();

$profit = $summary['total_income'] - $summary['total_expenses'];
$profit_margin = $summary['total_income'] > 0 ? ($profit / $summary['total_income']) * 100 : 0;

// Get income by category
$stmt = $db->prepare("
    SELECT category, SUM(amount) as total 
    FROM financial_transactions 
    WHERE user_id = ? AND transaction_type = 'income' AND transaction_date BETWEEN ? AND ?
    GROUP BY category 
    ORDER BY total DESC
");
$stmt->execute([$_SESSION['user_id'], $start_date, $end_date]);
$income_by_category = $stmt->fetchAll();

// Get expenses by category
$stmt = $db->prepare("
    SELECT category, SUM(amount) as total 
    FROM financial_transactions 
    WHERE user_id = ? AND transaction_type = 'expense' AND transaction_date BETWEEN ? AND ?
    GROUP BY category 
    ORDER BY total DESC
");
$stmt->execute([$_SESSION['user_id'], $start_date, $end_date]);
$expenses_by_category = $stmt->fetchAll();

// Get daily breakdown
$stmt = $db->prepare("
    SELECT 
        transaction_date,
        COALESCE(SUM(CASE WHEN transaction_type = 'income' THEN amount ELSE 0 END), 0) as daily_income,
        COALESCE(SUM(CASE WHEN transaction_type = 'expense' THEN amount ELSE 0 END), 0) as daily_expenses
    FROM financial_transactions 
    WHERE user_id = ? AND transaction_date BETWEEN ? AND ?
    GROUP BY transaction_date
    ORDER BY transaction_date
");
$stmt->execute([$_SESSION['user_id'], $start_date, $end_date]);
$daily_data = $stmt->fetchAll();

// Get all transactions for this period
$stmt = $db->prepare("
    SELECT t.*, 
           c.crop_name, l.tag_number as animal_tag, i.item_name
    FROM financial_transactions t
    LEFT JOIN crops c ON t.linked_crop_id = c.crop_id
    LEFT JOIN livestock l ON t.linked_livestock_id = l.animal_id
    LEFT JOIN inventory i ON t.linked_inventory_id = i.item_id
    WHERE t.user_id = ? AND t.transaction_date BETWEEN ? AND ?
    ORDER BY t.transaction_date DESC
");
$stmt->execute([$_SESSION['user_id'], $start_date, $end_date]);
$transactions = $stmt->fetchAll();

include '../includes/header.php';
?>

<div class="dashboard-wrapper">
    <?php include '../includes/sidebar.php'; ?>
    
    <div class="dashboard-main">

        
        <div class="dashboard-content">
            <!-- Page Header -->
            <div class="page-header">
                <div class="header-left">
                    <h1><i class="fas fa-file-alt"></i> Financial Reports</h1>
                    <p>Analyze your farm's financial performance</p>
                </div>
                <div class="header-right">
                    <button onclick="exportReport()" class="btn btn-success">
                        <i class="fas fa-download"></i> Export PDF
                    </button>
                    <button onclick="printReport()" class="btn btn-info">
                        <i class="fas fa-print"></i> Print
                    </button>
                </div>
            </div>
            
            <!-- Report Controls -->
            <div class="filters-section">
                <form method="GET" action="" class="filters-form">
                    <div class="filter-group">
                        <select name="type">
                            <option value="profit_loss" <?php echo $report_type == 'profit_loss' ? 'selected' : ''; ?>>Profit & Loss</option>
                            <option value="income" <?php echo $report_type == 'income' ? 'selected' : ''; ?>>Income Report</option>
                            <option value="expense" <?php echo $report_type == 'expense' ? 'selected' : ''; ?>>Expense Report</option>
                            <option value="category" <?php echo $report_type == 'category' ? 'selected' : ''; ?>>Category Analysis</option>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <select name="period">
                            <option value="monthly" <?php echo $period == 'monthly' ? 'selected' : ''; ?>>Monthly</option>
                            <option value="quarterly" <?php echo $period == 'quarterly' ? 'selected' : ''; ?>>Quarterly</option>
                            <option value="yearly" <?php echo $period == 'yearly' ? 'selected' : ''; ?>>Yearly</option>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <select name="month" <?php echo $period != 'monthly' ? 'disabled' : ''; ?>>
                            <?php for ($m = 1; $m <= 12; $m++): ?>
                                <option value="<?php echo $m; ?>" <?php echo $month == $m ? 'selected' : ''; ?>>
                                    <?php echo date('F', mktime(0, 0, 0, $m, 1)); ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <select name="year">
                            <?php for ($y = date('Y'); $y >= date('Y') - 5; $y--): ?>
                                <option value="<?php echo $y; ?>" <?php echo $year == $y ? 'selected' : ''; ?>>
                                    <?php echo $y; ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Generate Report</button>
                </form>
            </div>
            
            <!-- Report Header -->
            <div class="report-header">
                <h2><?php echo ucwords(str_replace('_', ' ', $report_type)); ?> Report</h2>
                <p>Period: <?php echo $date_label; ?> (<?php echo formatDate($start_date); ?> - <?php echo formatDate($end_date); ?>)</p>
            </div>
            
            <!-- Summary Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo formatCurrency($summary['total_income']); ?></h3>
                        <p>Total Income</p>
                    </div>
                    <div class="stat-icon success">
                        <i class="fas fa-arrow-down"></i>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo formatCurrency($summary['total_expenses']); ?></h3>
                        <p>Total Expenses</p>
                    </div>
                    <div class="stat-icon danger">
                        <i class="fas fa-arrow-up"></i>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo formatCurrency($profit); ?></h3>
                        <p>Net Profit</p>
                    </div>
                    <div class="stat-icon <?php echo $profit >= 0 ? 'primary' : 'warning'; ?>">
                        <i class="fas fa-chart-line"></i>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo round($profit_margin, 1); ?>%</h3>
                        <p>Profit Margin</p>
                    </div>
                    <div class="stat-icon info">
                        <i class="fas fa-percent"></i>
                    </div>
                </div>
            </div>
            
            <!-- Charts Row -->
            <div class="charts-row">
                <div class="chart-card">
                    <h3>Income by Category</h3>
                    <div class="chart-container">
                        <canvas id="incomeChart"></canvas>
                    </div>
                </div>
                
                <div class="chart-card">
                    <h3>Expenses by Category</h3>
                    <div class="chart-container">
                        <canvas id="expenseChart"></canvas>
                    </div>
                </div>
            </div>
            
            <!-- Daily Breakdown Chart -->
            <div class="chart-card">
                <h3>Daily Income vs Expenses</h3>
                <div class="chart-container" style="height: 300px;">
                    <canvas id="dailyChart"></canvas>
                </div>
            </div>
            
            <!-- Detailed Transactions Table -->
            <div class="transactions-card">
                <h3>Transaction Details</h3>
                
                <?php if (empty($transactions)): ?>
                    <div class="empty-state">
                        <i class="fas fa-coins"></i>
                        <h3>No Transactions Found</h3>
                        <p>No transactions recorded for this period.</p>
                    </div>
                <?php else: ?>
                    <table class="transaction-table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Type</th>
                                <th>Category</th>
                                <th>Description</th>
                                <th>Amount</th>
                                <th>Linked To</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($transactions as $trans): 
                                $linked = '';
                                if ($trans['crop_name']) $linked = 'Crop: ' . $trans['crop_name'];
                                elseif ($trans['animal_tag']) $linked = 'Animal: ' . $trans['animal_tag'];
                                elseif ($trans['item_name']) $linked = 'Inventory: ' . $trans['item_name'];
                            ?>
                            <tr>
                                <td><?php echo formatDate($trans['transaction_date']); ?></td>
                                <td>
                                    <span class="transaction-type type-<?php echo $trans['transaction_type']; ?>">
                                        <?php echo ucfirst($trans['transaction_type']); ?>
                                    </span>
                                </td>
                                <td><?php echo ucfirst(str_replace('_', ' ', $trans['category'])); ?></td>
                                <td><?php echo htmlspecialchars($trans['description'] ?? '-'); ?></td>
                                <td class="<?php echo $trans['transaction_type'] == 'income' ? 'text-success' : 'text-danger'; ?>">
                                    <strong><?php echo formatCurrency($trans['amount']); ?></strong>
                                </td>
                                <td><?php echo $linked ?: '-'; ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <th colspan="4" style="text-align: right;">Totals:</th>
                                <th><?php echo formatCurrency($summary['total_income']); ?></th>
                                <th><?php echo formatCurrency($summary['total_expenses']); ?></th>
                            </tr>
                        </tfoot>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Income Chart
const incomeCtx = document.getElementById('incomeChart').getContext('2d');
new Chart(incomeCtx, {
    type: 'pie',
    data: {
        labels: <?php echo json_encode(array_map(function($item) {
            return ucfirst(str_replace('_', ' ', $item['category']));
        }, $income_by_category)); ?>,
        datasets: [{
            data: <?php echo json_encode(array_column($income_by_category, 'total')); ?>,
            backgroundColor: [
                '#28a745', '#20c997', '#17a2b8', '#007bff', '#6610f2',
                '#6f42c1', '#e83e8c', '#dc3545', '#fd7e14', '#ffc107'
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

// Expense Chart
const expenseCtx = document.getElementById('expenseChart').getContext('2d');
new Chart(expenseCtx, {
    type: 'pie',
    data: {
        labels: <?php echo json_encode(array_map(function($item) {
            return ucfirst(str_replace('_', ' ', $item['category']));
        }, $expenses_by_category)); ?>,
        datasets: [{
            data: <?php echo json_encode(array_column($expenses_by_category, 'total')); ?>,
            backgroundColor: [
                '#dc3545', '#fd7e14', '#ffc107', '#28a745', '#20c997',
                '#17a2b8', '#007bff', '#6610f2', '#6f42c1', '#e83e8c'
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

// Daily Chart
const dailyCtx = document.getElementById('dailyChart').getContext('2d');
new Chart(dailyCtx, {
    type: 'line',
    data: {
        labels: <?php echo json_encode(array_column($daily_data, 'transaction_date')); ?>,
        datasets: [
            {
                label: 'Income',
                data: <?php echo json_encode(array_column($daily_data, 'daily_income')); ?>,
                borderColor: '#28a745',
                backgroundColor: 'rgba(40, 167, 69, 0.1)',
                tension: 0.4,
                fill: true
            },
            {
                label: 'Expenses',
                data: <?php echo json_encode(array_column($daily_data, 'daily_expenses')); ?>,
                borderColor: '#dc3545',
                backgroundColor: 'rgba(220, 53, 69, 0.1)',
                tension: 0.4,
                fill: true
            }
        ]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    callback: function(value) {
                        return 'KSh ' + value.toLocaleString();
                    }
                }
            }
        }
    }
});

function exportReport() {
    alert('PDF export feature coming soon!');
}

function printReport() {
    window.print();
}
</script>

<style>
.report-header {
    text-align: center;
    margin-bottom: 30px;
    padding: 20px;
    background: #fff;
    border-radius: 12px;
    box-shadow: var(--card-shadow);
}

.report-header h2 {
    margin-bottom: 5px;
    color: #333;
}

.report-header p {
    color: #666;
    margin: 0;
}

.transaction-table tfoot {
    background: #f8f9fa;
    font-weight: 600;
}

.transaction-table tfoot th {
    padding: 15px 12px;
}
</style>

<?php include '../includes/footer.php'; ?>
