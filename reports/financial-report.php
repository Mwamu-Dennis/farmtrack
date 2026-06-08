 <?php
/**
 * Financial Report Page
 * FarmTrack - Detailed financial analytics and reports
 */

session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$pageTitle = "Financial Report";
$pageDescription = "Analyze your farm's financial performance";

// Include configuration
require_once '../config/config.php';

// Get current user
$currentUser = getCurrentUser($db);

// Date range filter
$year = isset($_GET['year']) ? (int)$_GET['year'] : date('Y');
$month = isset($_GET['month']) ? (int)$_GET['month'] : 0;
$report_type = isset($_GET['type']) ? $_GET['type'] : 'yearly';

// Set date ranges based on report type
if ($report_type == 'yearly') {
    $start_date = "$year-01-01";
    $end_date = "$year-12-31";
    $period_label = "Year $year";
} elseif ($report_type == 'monthly' && $month > 0) {
    $start_date = "$year-$month-01";
    $end_date = date('Y-m-t', strtotime("$year-$month-01"));
    $period_label = date('F Y', strtotime("$year-$month-01"));
} else {
    $start_date = date('Y-01-01');
    $end_date = date('Y-m-d');
    $period_label = "Year to Date";
}

// =====================================================
// SUMMARY STATISTICS
// =====================================================

// Total income for period
$stmt = $db->prepare("
    SELECT COALESCE(SUM(amount), 0) as total 
    FROM financial_transactions 
    WHERE user_id = ? AND transaction_type = 'income' 
    AND transaction_date BETWEEN ? AND ?
");
$stmt->execute([$_SESSION['user_id'], $start_date, $end_date]);
$total_income = $stmt->fetch()['total'];

// Total expenses for period
$stmt = $db->prepare("
    SELECT COALESCE(SUM(amount), 0) as total 
    FROM financial_transactions 
    WHERE user_id = ? AND transaction_type = 'expense' 
    AND transaction_date BETWEEN ? AND ?
");
$stmt->execute([$_SESSION['user_id'], $start_date, $end_date]);
$total_expenses = $stmt->fetch()['total'];

// Net profit
$net_profit = $total_income - $total_expenses;
$profit_margin = $total_income > 0 ? round(($net_profit / $total_income) * 100, 1) : 0;

// Transaction count
$stmt = $db->prepare("
    SELECT COUNT(*) as count 
    FROM financial_transactions 
    WHERE user_id = ? AND transaction_date BETWEEN ? AND ?
");
$stmt->execute([$_SESSION['user_id'], $start_date, $end_date]);
$transaction_count = $stmt->fetch()['count'];

// =====================================================
// INCOME BY CATEGORY
// =====================================================

$stmt = $db->prepare("
    SELECT 
        category,
        COUNT(*) as transaction_count,
        SUM(amount) as total,
        AVG(amount) as average
    FROM financial_transactions 
    WHERE user_id = ? AND transaction_type = 'income' AND transaction_date BETWEEN ? AND ?
    GROUP BY category
    ORDER BY total DESC
");
$stmt->execute([$_SESSION['user_id'], $start_date, $end_date]);
$income_categories = $stmt->fetchAll();

// =====================================================
// EXPENSES BY CATEGORY
// =====================================================

$stmt = $db->prepare("
    SELECT 
        category,
        COUNT(*) as transaction_count,
        SUM(amount) as total,
        AVG(amount) as average
    FROM financial_transactions 
    WHERE user_id = ? AND transaction_type = 'expense' AND transaction_date BETWEEN ? AND ?
    GROUP BY category
    ORDER BY total DESC
");
$stmt->execute([$_SESSION['user_id'], $start_date, $end_date]);
$expense_categories = $stmt->fetchAll();

// =====================================================
// MONTHLY BREAKDOWN
// =====================================================

$monthly_breakdown = [];
for ($m = 1; $m <= 12; $m++) {
    $month_start = "$year-" . str_pad($m, 2, '0', STR_PAD_LEFT) . "-01";
    $month_end = date('Y-m-t', strtotime($month_start));
    
    $stmt = $db->prepare("
        SELECT 
            COALESCE(SUM(CASE WHEN transaction_type = 'income' THEN amount ELSE 0 END), 0) as income,
            COALESCE(SUM(CASE WHEN transaction_type = 'expense' THEN amount ELSE 0 END), 0) as expenses
        FROM financial_transactions 
        WHERE user_id = ? AND transaction_date BETWEEN ? AND ?
    ");
    $stmt->execute([$_SESSION['user_id'], $month_start, $month_end]);
    $data = $stmt->fetch();
    
    $monthly_breakdown[] = [
        'month' => date('M', mktime(0, 0, 0, $m, 1)),
        'income' => $data['income'],
        'expenses' => $data['expenses'],
        'profit' => $data['income'] - $data['expenses']
    ];
}

// =====================================================
// TOP TRANSACTIONS
// =====================================================

// Top 5 income transactions
$stmt = $db->prepare("
    SELECT * FROM financial_transactions 
    WHERE user_id = ? AND transaction_type = 'income' AND transaction_date BETWEEN ? AND ?
    ORDER BY amount DESC
    LIMIT 5
");
$stmt->execute([$_SESSION['user_id'], $start_date, $end_date]);
$top_income = $stmt->fetchAll();

// Top 5 expense transactions
$stmt = $db->prepare("
    SELECT * FROM financial_transactions 
    WHERE user_id = ? AND transaction_type = 'expense' AND transaction_date BETWEEN ? AND ?
    ORDER BY amount DESC
    LIMIT 5
");
$stmt->execute([$_SESSION['user_id'], $start_date, $end_date]);
$top_expenses = $stmt->fetchAll();

// =====================================================
// COMPARISON WITH PREVIOUS PERIOD
// =====================================================

// Calculate previous period dates
if ($report_type == 'yearly') {
    $prev_start = ($year - 1) . "-01-01";
    $prev_end = ($year - 1) . "-12-31";
} elseif ($report_type == 'monthly' && $month > 0) {
    $prev_month = $month - 1;
    $prev_year = $year;
    if ($prev_month == 0) {
        $prev_month = 12;
        $prev_year = $year - 1;
    }
    $prev_start = "$prev_year-" . str_pad($prev_month, 2, '0', STR_PAD_LEFT) . "-01";
    $prev_end = date('Y-m-t', strtotime($prev_start));
} else {
    $prev_start = date('Y-01-01', strtotime('-1 year'));
    $prev_end = date('Y-m-d', strtotime('-1 year'));
}

$stmt = $db->prepare("
    SELECT 
        COALESCE(SUM(CASE WHEN transaction_type = 'income' THEN amount ELSE 0 END), 0) as prev_income,
        COALESCE(SUM(CASE WHEN transaction_type = 'expense' THEN amount ELSE 0 END), 0) as prev_expenses
    FROM financial_transactions 
    WHERE user_id = ? AND transaction_date BETWEEN ? AND ?
");
$stmt->execute([$_SESSION['user_id'], $prev_start, $prev_end]);
$prev_data = $stmt->fetch();

$income_change = $prev_data['prev_income'] > 0 ? round((($total_income - $prev_data['prev_income']) / $prev_data['prev_income']) * 100, 1) : 0;
$expense_change = $prev_data['prev_expenses'] > 0 ? round((($total_expenses - $prev_data['prev_expenses']) / $prev_data['prev_expenses']) * 100, 1) : 0;

include '../includes/header.php';
?>

<div class="dashboard-wrapper">
    <?php include '../includes/sidebar.php'; ?>
    
    <div class="dashboard-main">

        
        <div class="dashboard-content">
            <!-- Page Header -->
            <div class="page-header">
                <div class="header-left">
                    <h1><i class="fas fa-file-invoice-dollar"></i> Financial Report</h1>
                    <p><?php echo $period_label; ?> - Profit & Loss Statement</p>
                </div>
                <div class="header-right">
                    <button onclick="exportReport()" class="btn btn-success">
                        <i class="fas fa-download"></i> Export PDF
                    </button>
                    <button onclick="window.print()" class="btn btn-info">
                        <i class="fas fa-print"></i> Print
                    </button>
                </div>
            </div>

            <!-- Report Filters -->
            <div class="filters-section">
                <form method="GET" action="" class="filters-form">
                    <div class="filter-group">
                        <label for="type">Report Type:</label>
                        <select name="type" id="type" onchange="this.form.submit()">
                            <option value="yearly" <?php echo $report_type == 'yearly' ? 'selected' : ''; ?>>Yearly</option>
                            <option value="monthly" <?php echo $report_type == 'monthly' ? 'selected' : ''; ?>>Monthly</option>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label for="year">Year:</label>
                        <select name="year" id="year" onchange="this.form.submit()">
                            <?php for ($y = date('Y'); $y >= date('Y') - 5; $y--): ?>
                                <option value="<?php echo $y; ?>" <?php echo $year == $y ? 'selected' : ''; ?>>
                                    <?php echo $y; ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    
                    <?php if ($report_type == 'monthly'): ?>
                    <div class="filter-group">
                        <label for="month">Month:</label>
                        <select name="month" id="month" onchange="this.form.submit()">
                            <?php for ($m = 1; $m <= 12; $m++): ?>
                                <option value="<?php echo $m; ?>" <?php echo $month == $m ? 'selected' : ''; ?>>
                                    <?php echo date('F', mktime(0, 0, 0, $m, 1)); ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <?php endif; ?>
                </form>
            </div>

            <!-- Summary Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo formatCurrency($total_income); ?></h3>
                        <p>Total Income</p>
                        <small class="<?php echo $income_change >= 0 ? 'text-success' : 'text-danger'; ?>">
                            <i class="fas fa-<?php echo $income_change >= 0 ? 'arrow-up' : 'arrow-down'; ?>"></i>
                            <?php echo abs($income_change); ?>% vs previous
                        </small>
                    </div>
                    <div class="stat-icon success">
                        <i class="fas fa-arrow-down"></i>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo formatCurrency($total_expenses); ?></h3>
                        <p>Total Expenses</p>
                        <small class="<?php echo $expense_change <= 0 ? 'text-success' : 'text-danger'; ?>">
                            <i class="fas fa-<?php echo $expense_change <= 0 ? 'arrow-down' : 'arrow-up'; ?>"></i>
                            <?php echo abs($expense_change); ?>% vs previous
                        </small>
                    </div>
                    <div class="stat-icon danger">
                        <i class="fas fa-arrow-up"></i>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo formatCurrency($net_profit); ?></h3>
                        <p>Net Profit</p>
                        <small>Margin: <?php echo $profit_margin; ?>%</small>
                    </div>
                    <div class="stat-icon <?php echo $net_profit >= 0 ? 'primary' : 'warning'; ?>">
                        <i class="fas fa-chart-line"></i>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo $transaction_count; ?></h3>
                        <p>Transactions</p>
                    </div>
                    <div class="stat-icon info">
                        <i class="fas fa-exchange-alt"></i>
                    </div>
                </div>
            </div>

            <!-- Profit & Loss Statement -->
            <div class="report-section">
                <h2><i class="fas fa-chart-pie"></i> Profit & Loss Statement</h2>
                
                <table class="pnl-table">
                    <tr class="pnl-header">
                        <th>Description</th>
                        <th class="text-right">Amount (KSh)</th>
                        <th class="text-right">% of Income</th>
                    </tr>
                    
                    <tr class="pnl-section">
                        <td colspan="3"><strong>INCOME</strong></td>
                    </tr>
                    
                    <?php foreach ($income_categories as $cat): 
                        $percentage = $total_income > 0 ? round(($cat['total'] / $total_income) * 100, 1) : 0;
                    ?>
                    <tr>
                        <td class="pnl-item"><?php echo ucfirst(str_replace('_', ' ', $cat['category'])); ?></td>
                        <td class="text-right"><?php echo formatCurrency($cat['total']); ?></td>
                        <td class="text-right"><?php echo $percentage; ?>%</td>
                    </tr>
                    <?php endforeach; ?>
                    
                    <tr class="pnl-total">
                        <td><strong>Total Income</strong></td>
                        <td class="text-right"><strong><?php echo formatCurrency($total_income); ?></strong></td>
                        <td class="text-right"><strong>100%</strong></td>
                    </tr>
                    
                    <tr class="pnl-section">
                        <td colspan="3"><strong>EXPENSES</strong></td>
                    </tr>
                    
                    <?php foreach ($expense_categories as $cat): 
                        $percentage = $total_income > 0 ? round(($cat['total'] / $total_income) * 100, 1) : 0;
                    ?>
                    <tr>
                        <td class="pnl-item"><?php echo ucfirst(str_replace('_', ' ', $cat['category'])); ?></td>
                        <td class="text-right"><?php echo formatCurrency($cat['total']); ?></td>
                        <td class="text-right"><?php echo $percentage; ?>%</td>
                    </tr>
                    <?php endforeach; ?>
                    
                    <tr class="pnl-total">
                        <td><strong>Total Expenses</strong></td>
                        <td class="text-right"><strong><?php echo formatCurrency($total_expenses); ?></strong></td>
                        <td class="text-right"><strong><?php echo $total_income > 0 ? round(($total_expenses / $total_income) * 100, 1) : 0; ?>%</strong></td>
                    </tr>
                    
                    <tr class="pnl-net-profit <?php echo $net_profit >= 0 ? 'positive' : 'negative'; ?>">
                        <td><strong>NET PROFIT</strong></td>
                        <td class="text-right"><strong><?php echo formatCurrency($net_profit); ?></strong></td>
                        <td class="text-right"><strong><?php echo $profit_margin; ?>%</strong></td>
                    </tr>
                </table>
            </div>

            <!-- Charts Row -->
            <div class="charts-row">
                <!-- Income vs Expenses Chart -->
                <div class="chart-card">
                    <h3><i class="fas fa-chart-bar"></i> Monthly Income vs Expenses</h3>
                    <div class="chart-container">
                        <canvas id="monthlyFinanceChart"></canvas>
                    </div>
                </div>

                <!-- Category Breakdown -->
                <div class="chart-card">
                    <h3><i class="fas fa-chart-pie"></i> Expense Breakdown</h3>
                    <div class="chart-container">
                        <canvas id="expensePieChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Top Transactions -->
            <div class="transactions-grid">
                <!-- Top Income -->
                <div class="transactions-card">
                    <h3><i class="fas fa-arrow-down text-success"></i> Top Income Transactions</h3>
                    
                    <?php if (empty($top_income)): ?>
                        <p class="text-muted">No income transactions recorded.</p>
                    <?php else: ?>
                        <table class="mini-table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Category</th>
                                    <th class="text-right">Amount</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($top_income as $trans): ?>
                                <tr>
                                    <td><?php echo formatDate($trans['transaction_date']); ?></td>
                                    <td><?php echo ucfirst(str_replace('_', ' ', $trans['category'])); ?></td>
                                    <td class="text-right text-success"><?php echo formatCurrency($trans['amount']); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>

                <!-- Top Expenses -->
                <div class="transactions-card">
                    <h3><i class="fas fa-arrow-up text-danger"></i> Top Expense Transactions</h3>
                    
                    <?php if (empty($top_expenses)): ?>
                        <p class="text-muted">No expense transactions recorded.</p>
                    <?php else: ?>
                        <table class="mini-table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Category</th>
                                    <th class="text-right">Amount</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($top_expenses as $trans): ?>
                                <tr>
                                    <td><?php echo formatDate($trans['transaction_date']); ?></td>
                                    <td><?php echo ucfirst(str_replace('_', ' ', $trans['category'])); ?></td>
                                    <td class="text-right text-danger"><?php echo formatCurrency($trans['amount']); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Key Insights -->
            <div class="insights-section">
                <h3><i class="fas fa-lightbulb"></i> Financial Insights</h3>
                
                <div class="insights-grid">
                    <?php
                    $insights = [];
                    
                    // Profitability insight
                    if ($net_profit > 0) {
                        $insights[] = [
                            'type' => 'positive',
                            'title' => 'Profitable Operation',
                            'message' => "Your farm is profitable with a net profit of " . formatCurrency($net_profit) . " and {$profit_margin}% margin."
                        ];
                    } else {
                        $insights[] = [
                            'type' => 'warning',
                            'title' => 'Operating at a Loss',
                            'message' => "Your farm is operating at a loss. Review expenses and consider increasing prices or reducing costs."
                        ];
                    }
                    
                    // Largest expense category
                    if (!empty($expense_categories)) {
                        $top_expense_cat = $expense_categories[0];
                        $insights[] = [
                            'type' => 'info',
                            'title' => 'Largest Expense',
                            'message' => ucfirst(str_replace('_', ' ', $top_expense_cat['category'])) . " is your largest expense at " . formatCurrency($top_expense_cat['total']) . "."
                        ];
                    }
                    
                    // Income concentration
                    if (!empty($income_categories) && count($income_categories) == 1) {
                        $insights[] = [
                            'type' => 'warning',
                            'title' => 'Income Concentration',
                            'message' => "All your income comes from one source. Consider diversifying to reduce risk."
                        ];
                    }
                    
                    // Expense ratio
                    $expense_ratio = $total_income > 0 ? ($total_expenses / $total_income) * 100 : 0;
                    if ($expense_ratio > 80) {
                        $insights[] = [
                            'type' => 'warning',
                            'title' => 'High Expense Ratio',
                            'message' => "Your expenses are {$expense_ratio}% of income. Try to keep this below 70% for better profitability."
                        ];
                    }
                    
                    foreach ($insights as $insight):
                    ?>
                    <div class="insight-card <?php echo $insight['type']; ?>">
                        <div class="insight-icon">
                            <i class="fas fa-<?php 
                                echo $insight['type'] == 'positive' ? 'check-circle' : 
                                    ($insight['type'] == 'warning' ? 'exclamation-triangle' : 'info-circle'); 
                            ?>"></i>
                        </div>
                        <div class="insight-content">
                            <h4><?php echo $insight['title']; ?></h4>
                            <p><?php echo $insight['message']; ?></p>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
<script>
// Monthly Finance Chart
const monthlyCtx = document.getElementById('monthlyFinanceChart').getContext('2d');
new Chart(monthlyCtx, {
    type: 'bar',
    data: {
        labels: <?php echo json_encode(array_column($monthly_breakdown, 'month')); ?>,
        datasets: [
            {
                label: 'Income',
                data: <?php echo json_encode(array_column($monthly_breakdown, 'income')); ?>,
                backgroundColor: '#28a745',
                borderRadius: 6
            },
            {
                label: 'Expenses',
                data: <?php echo json_encode(array_column($monthly_breakdown, 'expenses')); ?>,
                backgroundColor: '#dc3545',
                borderRadius: 6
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

// Expense Pie Chart
<?php if (!empty($expense_categories)): ?>
const expenseCtx = document.getElementById('expensePieChart').getContext('2d');
new Chart(expenseCtx, {
    type: 'pie',
    data: {
        labels: <?php echo json_encode(array_map(function($cat) {
            return ucfirst(str_replace('_', ' ', $cat['category']));
        }, $expense_categories)); ?>,
        datasets: [{
            data: <?php echo json_encode(array_column($expense_categories, 'total')); ?>,
            backgroundColor: [
                '#dc3545',
                '#fd7e14',
                '#ffc107',
                '#28a745',
                '#17a2b8',
                '#6610f2'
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
<?php endif; ?>

function exportReport() {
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
        filename: 'financial-report.pdf',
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
.pnl-table {
    width: 100%;
    border-collapse: collapse;
}

.pnl-table th,
.pnl-table td {
    padding: 12px;
}

.pnl-header th {
    background: #f8f9fa;
    font-weight: 600;
    color: #333;
}

.pnl-section td {
    background: #e9ecef;
    font-weight: 600;
    padding: 8px 12px;
}

.pnl-item {
    padding-left: 25px !important;
}

.pnl-total td {
    background: #f8f9fa;
    font-weight: 600;
    border-top: 2px solid #dee2e6;
}

.pnl-net-profit td {
    background: #e8f5e9;
    font-weight: 700;
    font-size: 1.1rem;
    border-top: 2px solid #28a745;
}

.pnl-net-profit.negative td {
    background: #ffebee;
    border-top-color: #dc3545;
}

.text-right {
    text-align: right;
}

.transactions-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 25px;
    margin-bottom: 30px;
}

.transactions-card {
    background: #fff;
    border-radius: 12px;
    padding: 20px;
    box-shadow: var(--card-shadow);
}

.transactions-card h3 {
    margin-bottom: 15px;
    font-size: 1.1rem;
}

.mini-table {
    width: 100%;
    border-collapse: collapse;
}

.mini-table th {
    text-align: left;
    padding: 10px;
    background: #f8f9fa;
    font-size: 0.85rem;
    color: #666;
}

.mini-table td {
    padding: 8px 10px;
    border-bottom: 1px solid #f0f0f0;
}

.insights-section {
    margin-top: 30px;
}

.insights-section h3 {
    margin-bottom: 20px;
}

.insights-grid {
    display: grid;
    gap: 15px;
}

.insight-card {
    display: flex;
    align-items: flex-start;
    gap: 15px;
    padding: 20px;
    border-radius: 8px;
}

.insight-card.positive {
    background: #e8f5e9;
    border-left: 4px solid #28a745;
}

.insight-card.warning {
    background: #fff3e0;
    border-left: 4px solid #ffc107;
}

.insight-card.info {
    background: #e3f2fd;
    border-left: 4px solid #17a2b8;
}

.insight-icon i {
    font-size: 1.5rem;
}

.positive .insight-icon i {
    color: #28a745;
}

.warning .insight-icon i {
    color: #ffc107;
}

.info .insight-icon i {
    color: #17a2b8;
}

.insight-content h4 {
    margin-bottom: 5px;
}

.insight-content p {
    margin: 0;
    color: #666;
}

@media (max-width: 768px) {
    .transactions-grid {
        grid-template-columns: 1fr;
    }
    
    .pnl-table {
        font-size: 0.9rem;
    }
}
</style>

<?php include '../includes/footer.php'; ?>
