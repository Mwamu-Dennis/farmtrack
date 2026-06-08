 <?php
/**
 * Financial Dashboard
 * FarmTrack - Track income, expenses, and profits
 */

session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$pageTitle = "Financial Management";
$pageDescription = "Track your farm's income and expenses";

// Include configuration
require_once '../config/config.php';

// Get current user
$currentUser = getCurrentUser($db);

// Date range filter
$date_range = isset($_GET['range']) ? $_GET['range'] : 'month';
$end_date = date('Y-m-d');
$start_date = date('Y-m-d', strtotime("-1 $date_range"));

// Get summary statistics
$stats = [];

// Total income for period
$stmt = $db->prepare("
    SELECT COALESCE(SUM(amount), 0) as total 
    FROM financial_transactions 
    WHERE user_id = ? AND transaction_type = 'income' 
    AND transaction_date BETWEEN ? AND ?
");
$stmt->execute([$_SESSION['user_id'], $start_date, $end_date]);
$stats['income'] = $stmt->fetch()['total'];

// Total expenses for period
$stmt = $db->prepare("
    SELECT COALESCE(SUM(amount), 0) as total 
    FROM financial_transactions 
    WHERE user_id = ? AND transaction_type = 'expense' 
    AND transaction_date BETWEEN ? AND ?
");
$stmt->execute([$_SESSION['user_id'], $start_date, $end_date]);
$stats['expenses'] = $stmt->fetch()['total'];

// Net profit
$stats['profit'] = $stats['income'] - $stats['expenses'];

// Get previous period for comparison
$prev_end = date('Y-m-d', strtotime($start_date . ' -1 day'));
$prev_start = date('Y-m-d', strtotime($prev_end . " -1 $date_range"));

$stmt = $db->prepare("
    SELECT 
        COALESCE(SUM(CASE WHEN transaction_type = 'income' THEN amount ELSE 0 END), 0) as prev_income,
        COALESCE(SUM(CASE WHEN transaction_type = 'expense' THEN amount ELSE 0 END), 0) as prev_expenses
    FROM financial_transactions 
    WHERE user_id = ? AND transaction_date BETWEEN ? AND ?
");
$stmt->execute([$_SESSION['user_id'], $prev_start, $prev_end]);
$prev = $stmt->fetch();

$stats['income_change'] = $prev['prev_income'] > 0 ? (($stats['income'] - $prev['prev_income']) / $prev['prev_income']) * 100 : 0;
$stats['expense_change'] = $prev['prev_expenses'] > 0 ? (($stats['expenses'] - $prev['prev_expenses']) / $prev['prev_expenses']) * 100 : 0;

// Get recent transactions
$stmt = $db->prepare("
    SELECT * FROM financial_transactions 
    WHERE user_id = ? 
    ORDER BY transaction_date DESC, created_at DESC 
    LIMIT 10
");
$stmt->execute([$_SESSION['user_id']]);
$recent_transactions = $stmt->fetchAll();

// Get income by category
$stmt = $db->prepare("
    SELECT category, SUM(amount) as total 
    FROM financial_transactions 
    WHERE user_id = ? AND transaction_type = 'income' 
    AND transaction_date BETWEEN ? AND ?
    GROUP BY category 
    ORDER BY total DESC
");
$stmt->execute([$_SESSION['user_id'], $start_date, $end_date]);
$income_categories = $stmt->fetchAll();

// Get expenses by category
$stmt = $db->prepare("
    SELECT category, SUM(amount) as total 
    FROM financial_transactions 
    WHERE user_id = ? AND transaction_type = 'expense' 
    AND transaction_date BETWEEN ? AND ?
    GROUP BY category 
    ORDER BY total DESC
");
$stmt->execute([$_SESSION['user_id'], $start_date, $end_date]);
$expense_categories = $stmt->fetchAll();

// Get monthly data for chart
$monthly_data = [];
for ($i = 5; $i >= 0; $i--) {
    $month_start = date('Y-m-01', strtotime("-$i months"));
    $month_end = date('Y-m-t', strtotime("-$i months"));
    $month_label = date('M Y', strtotime("-$i months"));
    
    $stmt = $db->prepare("
        SELECT 
            COALESCE(SUM(CASE WHEN transaction_type = 'income' THEN amount ELSE 0 END), 0) as income,
            COALESCE(SUM(CASE WHEN transaction_type = 'expense' THEN amount ELSE 0 END), 0) as expenses
        FROM financial_transactions 
        WHERE user_id = ? AND transaction_date BETWEEN ? AND ?
    ");
    $stmt->execute([$_SESSION['user_id'], $month_start, $month_end]);
    $data = $stmt->fetch();
    
    $monthly_data[] = [
        'month' => $month_label,
        'income' => $data['income'],
        'expenses' => $data['expenses'],
        'profit' => $data['income'] - $data['expenses']
    ];
}

include '../includes/header.php';
?>

<div class="dashboard-wrapper">
    <?php include '../includes/sidebar.php'; ?>
    
    <div class="dashboard-main">

        
        <div class="dashboard-content">
            <!-- Page Header -->
            <div class="page-header">
                <div class="header-left">
                    <h1><i class="fas fa-chart-line"></i> Financial Management</h1>
                    <p>Track income, expenses, and profitability</p>
                </div>
                <div class="header-right">
                    <a href="add-transaction.php" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Add Transaction
                    </a>
                    <a href="reports.php" class="btn btn-info">
                        <i class="fas fa-file-alt"></i> Reports
                    </a>
                </div>
            </div>
            
            <!-- Date Range Filter -->
            <div class="filters-section">
                <form method="GET" action="" class="filters-form">
                    <div class="filter-group">
                        <select name="range" onchange="this.form.submit()">
                            <option value="week" <?php echo $date_range == 'week' ? 'selected' : ''; ?>>Last 7 Days</option>
                            <option value="month" <?php echo $date_range == 'month' ? 'selected' : ''; ?>>Last 30 Days</option>
                            <option value="3 months" <?php echo $date_range == '3 months' ? 'selected' : ''; ?>>Last 3 Months</option>
                            <option value="6 months" <?php echo $date_range == '6 months' ? 'selected' : ''; ?>>Last 6 Months</option>
                            <option value="year" <?php echo $date_range == 'year' ? 'selected' : ''; ?>>Last 12 Months</option>
                        </select>
                    </div>
                    <span class="date-range-display">
                        <?php echo formatDate($start_date); ?> - <?php echo formatDate($end_date); ?>
                    </span>
                </form>
            </div>
            
            <!-- Summary Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo formatCurrency($stats['income']); ?></h3>
                        <p>Total Income</p>
                        <small class="<?php echo $stats['income_change'] >= 0 ? 'text-success' : 'text-danger'; ?>">
                            <i class="fas fa-<?php echo $stats['income_change'] >= 0 ? 'arrow-up' : 'arrow-down'; ?>"></i>
                            <?php echo abs(round($stats['income_change'], 1)); ?>% vs previous
                        </small>
                    </div>
                    <div class="stat-icon success">
                        <i class="fas fa-arrow-down"></i>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo formatCurrency($stats['expenses']); ?></h3>
                        <p>Total Expenses</p>
                        <small class="<?php echo $stats['expense_change'] <= 0 ? 'text-success' : 'text-danger'; ?>">
                            <i class="fas fa-<?php echo $stats['expense_change'] <= 0 ? 'arrow-down' : 'arrow-up'; ?>"></i>
                            <?php echo abs(round($stats['expense_change'], 1)); ?>% vs previous
                        </small>
                    </div>
                    <div class="stat-icon danger">
                        <i class="fas fa-arrow-up"></i>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo formatCurrency($stats['profit']); ?></h3>
                        <p>Net Profit</p>
                        <?php if ($stats['income'] > 0): ?>
                        <small>Margin: <?php echo round(($stats['profit'] / $stats['income']) * 100, 1); ?>%</small>
                        <?php endif; ?>
                    </div>
                    <div class="stat-icon <?php echo $stats['profit'] >= 0 ? 'primary' : 'warning'; ?>">
                        <i class="fas fa-chart-line"></i>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo count($recent_transactions); ?></h3>
                        <p>Transactions</p>
                        <small>In selected period</small>
                    </div>
                    <div class="stat-icon info">
                        <i class="fas fa-exchange-alt"></i>
                    </div>
                </div>
            </div>
            
            <!-- Income vs Expenses Chart -->
            <div class="chart-card">
                <div class="chart-header">
                    <h3><i class="fas fa-chart-bar"></i> Income vs Expenses (Last 6 Months)</h3>
                </div>
                <div class="chart-container">
                    <canvas id="financeChart"></canvas>
                </div>
            </div>
            
            <!-- Two Column Layout for Categories -->
            <div class="details-grid">
                <!-- Income Categories -->
                <div class="details-card">
                    <h3><i class="fas fa-arrow-down text-success"></i> Income by Category</h3>
                    <?php if (empty($income_categories)): ?>
                        <p class="text-muted">No income recorded in this period.</p>
                    <?php else: ?>
                        <ul class="category-list">
                            <?php foreach ($income_categories as $cat): 
                                $percentage = ($cat['total'] / $stats['income']) * 100;
                            ?>
                            <li class="category-item">
                                <div class="category-info">
                                    <span class="category-name"><?php echo ucfirst(str_replace('_', ' ', $cat['category'])); ?></span>
                                    <span class="category-amount"><?php echo formatCurrency($cat['total']); ?></span>
                                </div>
                                <div class="progress-bar">
                                    <div class="progress-fill" style="width: <?php echo $percentage; ?>%; background-color: #28a745;"></div>
                                </div>
                                <span class="category-percentage"><?php echo round($percentage, 1); ?>%</span>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
                
                <!-- Expense Categories -->
                <div class="details-card">
                    <h3><i class="fas fa-arrow-up text-danger"></i> Expenses by Category</h3>
                    <?php if (empty($expense_categories)): ?>
                        <p class="text-muted">No expenses recorded in this period.</p>
                    <?php else: ?>
                        <ul class="category-list">
                            <?php foreach ($expense_categories as $cat): 
                                $percentage = ($cat['total'] / $stats['expenses']) * 100;
                            ?>
                            <li class="category-item">
                                <div class="category-info">
                                    <span class="category-name"><?php echo ucfirst(str_replace('_', ' ', $cat['category'])); ?></span>
                                    <span class="category-amount"><?php echo formatCurrency($cat['total']); ?></span>
                                </div>
                                <div class="progress-bar">
                                    <div class="progress-fill" style="width: <?php echo $percentage; ?>%; background-color: #dc3545;"></div>
                                </div>
                                <span class="category-percentage"><?php echo round($percentage, 1); ?>%</span>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Recent Transactions -->
            <div class="transactions-card">
                <div class="card-header">
                    <h3><i class="fas fa-history"></i> Recent Transactions</h3>
                    <a href="reports.php" class="view-all">View All</a>
                </div>
                
                <?php if (empty($recent_transactions)): ?>
                    <div class="empty-state">
                        <i class="fas fa-coins"></i>
                        <h3>No Transactions Yet</h3>
                        <p>Start tracking your farm's finances by adding your first transaction.</p>
                        <a href="add-transaction.php" class="btn btn-primary">Add Transaction</a>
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
                                <th>Payment Method</th>
                                
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_transactions as $trans): ?>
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
                                <td><?php echo ucfirst($trans['payment_method']); ?></td>
                                <td>
                                    <a href="#" onclick="viewTransaction(<?php echo $trans['transaction_id']; ?>)" class="btn-icon">
                                      
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Financial Chart
const ctx = document.getElementById('financeChart').getContext('2d');
new Chart(ctx, {
    type: 'bar',
    data: {
        labels: <?php echo json_encode(array_column($monthly_data, 'month')); ?>,
        datasets: [
            {
                label: 'Income',
                data: <?php echo json_encode(array_column($monthly_data, 'income')); ?>,
                backgroundColor: '#28a745',
                borderRadius: 6
            },
            {
                label: 'Expenses',
                data: <?php echo json_encode(array_column($monthly_data, 'expenses')); ?>,
                backgroundColor: '#dc3545',
                borderRadius: 6
            },
            {
                label: 'Profit',
                data: <?php echo json_encode(array_column($monthly_data, 'profit')); ?>,
                type: 'line',
                borderColor: '#007bff',
                backgroundColor: 'transparent',
                tension: 0.4,
                pointBackgroundColor: '#007bff',
                borderWidth: 3    
            }
        ]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'bottom'
            }
        },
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

function viewTransaction(id) {
    // You can implement a modal to view transaction details
    alert('Transaction details feature coming soon!');
}
</script>

<style>
.date-range-display {
    padding: 10px 15px;
    background: #f8f9fa;
    border-radius: 8px;
    color: #666;
    font-size: 0.9rem;
}

.category-list {
    list-style: none;
    padding: 0;
    margin: 0;
}

.category-item {
    margin-bottom: 15px;
}

.category-info {
    display: flex;
    justify-content: space-between;
    margin-bottom: 5px;
}

.category-name {
    font-weight: 500;
    color: #333;
}

.category-amount {
    font-weight: 600;
    color: #333;
}

.category-percentage {
    display: block;
    text-align: right;
    font-size: 0.8rem;
    color: #666;
    margin-top: 3px;
}

.transaction-table {
    width: 100%;
    border-collapse: collapse;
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
    padding: 4px 10px;
    border-radius: 4px;
    font-size: 0.8rem;
    font-weight: 500;
}

.type-income {
    background: #e8f5e9;
    color: #28a745;
}

.type-expense {
    background: #ffebee;
    color: #dc3545;
}

.text-success {
    color: #28a745;
}

.text-danger {
    color: #dc3545;
}

.progress-bar {
    height: 6px;
    background: #e0e0e0;
    border-radius: 3px;
    overflow: hidden;
    margin: 5px 0;
}

.progress-fill {
    height: 100%;
    border-radius: 3px;
    transition: width 0.3s;
}
</style>

<?php include '../includes/footer.php'; ?>
