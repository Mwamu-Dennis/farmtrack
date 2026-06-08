 <?php
/**
 * Financial Summary
 * FarmTrack - Quick financial overview with key metrics
 */

session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$pageTitle = "Financial Summary";

require_once '../config/config.php';

// Get current year and month
$current_year = date('Y');
$current_month = date('m');

// Get year-to-date totals
$ytd_start = "$current_year-01-01";
$ytd_end = date('Y-m-d');

$stmt = $db->prepare("
    SELECT 
        COALESCE(SUM(CASE WHEN transaction_type = 'income' THEN amount ELSE 0 END), 0) as ytd_income,
        COALESCE(SUM(CASE WHEN transaction_type = 'expense' THEN amount ELSE 0 END), 0) as ytd_expenses
    FROM financial_transactions 
    WHERE user_id = ? AND transaction_date BETWEEN ? AND ?
");
$stmt->execute([$_SESSION['user_id'], $ytd_start, $ytd_end]);
$ytd = $stmt->fetch();

// Get monthly totals for the last 12 months
$monthly_data = [];
for ($i = 11; $i >= 0; $i--) {
    $month = date('Y-m', strtotime("-$i months"));
    $month_start = date('Y-m-01', strtotime("-$i months"));
    $month_end = date('Y-m-t', strtotime("-$i months"));
    
    $stmt = $db->prepare("
        SELECT 
            COALESCE(SUM(CASE WHEN transaction_type = 'income' THEN amount ELSE 0 END), 0) as income,
            COALESCE(SUM(CASE WHEN transaction_type = 'expense' THEN amount ELSE 0 END), 0) as expenses
        FROM financial_transactions 
        WHERE user_id = ? AND transaction_date BETWEEN ? AND ?
    ");
    $stmt->execute([$_SESSION['user_id'], $month_start, $month_end]);
    $data = $stmt->fetch();
    
    $monthly_data[$month] = [
        'income' => $data['income'],
        'expenses' => $data['expenses'],
        'profit' => $data['income'] - $data['expenses']
    ];
}

// Get top 5 income sources
$stmt = $db->prepare("
    SELECT category, SUM(amount) as total
    FROM financial_transactions 
    WHERE user_id = ? AND transaction_type = 'income' AND transaction_date >= ?
    GROUP BY category
    ORDER BY total DESC
    LIMIT 5
");
$stmt->execute([$_SESSION['user_id'], date('Y-m-d', strtotime('-1 year'))]);
$top_income = $stmt->fetchAll();

// Get top 5 expenses
$stmt = $db->prepare("
    SELECT category, SUM(amount) as total
    FROM financial_transactions 
    WHERE user_id = ? AND transaction_type = 'expense' AND transaction_date >= ?
    GROUP BY category
    ORDER BY total DESC
    LIMIT 5
");
$stmt->execute([$_SESSION['user_id'], date('Y-m-d', strtotime('-1 year'))]);
$top_expenses = $stmt->fetchAll();

// Calculate best and worst months
$best_month = null;
$worst_month = null;
$best_profit = -INF;
$worst_profit = INF;

foreach ($monthly_data as $month => $data) {
    if ($data['profit'] > $best_profit) {
        $best_profit = $data['profit'];
        $best_month = $month;
    }
    if ($data['profit'] < $worst_profit) {
        $worst_profit = $data['profit'];
        $worst_month = $month;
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
                    <h1><i class="fas fa-chart-pie"></i> Financial Summary</h1>
                    <p>Key metrics and performance indicators</p>
                </div>
                <div class="header-right">
                    <a href="index.php" class="btn btn-outline">
                        <i class="fas fa-chart-line"></i> Full Dashboard
                    </a>
                </div>
            </div>
            
            <!-- Year to Date Summary -->
            <div class="summary-banner">
                <h3>Year to Date Performance (<?php echo $current_year; ?>)</h3>
                <div class="banner-stats">
                    <div class="banner-stat">
                        <span class="label">Total Income</span>
                        <span class="value success"><?php echo formatCurrency($ytd['ytd_income']); ?></span>
                    </div>
                    <div class="banner-stat">
                        <span class="label">Total Expenses</span>
                        <span class="value danger"><?php echo formatCurrency($ytd['ytd_expenses']); ?></span>
                    </div>
                    <div class="banner-stat">
                        <span class="label">Net Profit</span>
                        <span class="value <?php echo ($ytd['ytd_income'] - $ytd['ytd_expenses']) >= 0 ? 'success' : 'danger'; ?>">
                            <?php echo formatCurrency($ytd['ytd_income'] - $ytd['ytd_expenses']); ?>
                        </span>
                    </div>
                </div>
            </div>
            
            <!-- Monthly Performance Cards -->
            <div class="monthly-grid">
                <?php 
                $current_display = date('Y-m');
                $prev_month = date('Y-m', strtotime('-1 month'));
                $prev_prev = date('Y-m', strtotime('-2 months'));
                
                $months_to_show = [$prev_prev, $prev_month, $current_display];
                ?>
                
                <?php foreach ($months_to_show as $month): 
                    if (!isset($monthly_data[$month])) continue;
                    $data = $monthly_data[$month];
                    $month_name = date('F Y', strtotime($month . '-01'));
                ?>
                <div class="month-card">
                    <h4><?php echo $month_name; ?></h4>
                    <div class="month-stats">
                        <div class="month-stat">
                            <span class="stat-label">Income</span>
                            <span class="stat-value success"><?php echo formatCurrency($data['income']); ?></span>
                        </div>
                        <div class="month-stat">
                            <span class="stat-label">Expenses</span>
                            <span class="stat-value danger"><?php echo formatCurrency($data['expenses']); ?></span>
                        </div>
                        <div class="month-stat profit">
                            <span class="stat-label">Profit</span>
                            <span class="stat-value <?php echo $data['profit'] >= 0 ? 'success' : 'danger'; ?>">
                                <?php echo formatCurrency($data['profit']); ?>
                            </span>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Best and Worst Months -->
            <div class="insights-grid">
                <div class="insight-card success">
                    <i class="fas fa-trophy"></i>
                    <div class="insight-content">
                        <h4>Best Month</h4>
                        <p class="insight-value"><?php echo $best_month ? date('F Y', strtotime($best_month . '-01')) : 'N/A'; ?></p>
                        <p class="insight-detail">Profit: <?php echo formatCurrency($best_profit); ?></p>
                    </div>
                </div>
                
                <div class="insight-card warning">
                    <i class="fas fa-exclamation-triangle"></i>
                    <div class="insight-content">
                        <h4>Worst Month</h4>
                        <p class="insight-value"><?php echo $worst_month ? date('F Y', strtotime($worst_month . '-01')) : 'N/A'; ?></p>
                        <p class="insight-detail">Profit: <?php echo formatCurrency($worst_profit); ?></p>
                    </div>
                </div>
            </div>
            
            <!-- Top Categories -->
            <div class="details-grid">
                <div class="details-card">
                    <h3><i class="fas fa-arrow-down text-success"></i> Top Income Sources</h3>
                    <?php if (empty($top_income)): ?>
                        <p class="text-muted">No income data available</p>
                    <?php else: ?>
                        <ul class="rank-list">
                            <?php foreach ($top_income as $index => $item): ?>
                            <li class="rank-item">
                                <span class="rank">#<?php echo $index + 1; ?></span>
                                <span class="category"><?php echo ucfirst(str_replace('_', ' ', $item['category'])); ?></span>
                                <span class="amount success"><?php echo formatCurrency($item['total']); ?></span>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
                
                <div class="details-card">
                    <h3><i class="fas fa-arrow-up text-danger"></i> Top Expenses</h3>
                    <?php if (empty($top_expenses)): ?>
                        <p class="text-muted">No expense data available</p>
                    <?php else: ?>
                        <ul class="rank-list">
                            <?php foreach ($top_expenses as $index => $item): ?>
                            <li class="rank-item">
                                <span class="rank">#<?php echo $index + 1; ?></span>
                                <span class="category"><?php echo ucfirst(str_replace('_', ' ', $item['category'])); ?></span>
                                <span class="amount danger"><?php echo formatCurrency($item['total']); ?></span>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Quick Actions -->
            <div class="quick-actions">
                <h3>Quick Actions</h3>
                <div class="actions-grid">
                    <a href="add-transaction.php" class="action-btn">
                        <i class="fas fa-plus-circle"></i>
                        <span>Add Transaction</span>
                    </a>
                    <a href="reports.php?type=profit_loss&period=monthly" class="action-btn">
                        <i class="fas fa-file-invoice"></i>
                        <span>Profit & Loss</span>
                    </a>
                    <a href="reports.php?type=income&period=yearly" class="action-btn">
                        <i class="fas fa-chart-bar"></i>
                        <span>Annual Report</span>
                    </a>
                    <a href="#" onclick="exportSummary()" class="action-btn">
                        <i class="fas fa-download"></i>
                        <span>Export Data</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function exportSummary() {
    alert('Export feature coming soon!');
}
</script>

<style>
.summary-banner {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border-radius: 12px;
    padding: 25px;
    margin-bottom: 30px;
    color: #fff;
}

.summary-banner h3 {
    margin-bottom: 20px;
    font-size: 1.2rem;
    opacity: 0.9;
}

.banner-stats {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
}

.banner-stat {
    background: rgba(255,255,255,0.1);
    padding: 15px;
    border-radius: 8px;
}

.banner-stat .label {
    display: block;
    font-size: 0.9rem;
    opacity: 0.9;
    margin-bottom: 5px;
}

.banner-stat .value {
    display: block;
    font-size: 1.5rem;
    font-weight: 700;
}

.monthly-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 25px;
    margin-bottom: 30px;
}

.month-card {
    background: #fff;
    border-radius: 12px;
    padding: 20px;
    box-shadow: var(--card-shadow);
}

.month-card h4 {
    margin-bottom: 15px;
    color: #333;
    font-size: 1rem;
    text-align: center;
}

.month-stats {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.month-stat {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 8px 0;
    border-bottom: 1px solid #f0f0f0;
}

.month-stat:last-child {
    border-bottom: none;
}

.month-stat.profit {
    margin-top: 5px;
    padding-top: 10px;
    border-top: 2px solid #f0f0f0;
    font-weight: 600;
}

.insights-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 25px;
    margin-bottom: 30px;
}

.insight-card {
    background: #fff;
    border-radius: 12px;
    padding: 20px;
    box-shadow: var(--card-shadow);
    display: flex;
    align-items: center;
    gap: 20px;
}

.insight-card.success i {
    color: #28a745;
}

.insight-card.warning i {
    color: #ffc107;
}

.insight-card i {
    font-size: 2.5rem;
}

.insight-content h4 {
    margin-bottom: 5px;
    color: #666;
    font-size: 0.9rem;
}

.insight-value {
    font-size: 1.2rem;
    font-weight: 600;
    margin-bottom: 3px;
}

.insight-detail {
    font-size: 0.85rem;
    color: #666;
}

.rank-list {
    list-style: none;
    padding: 0;
    margin: 0;
}

.rank-item {
    display: flex;
    align-items: center;
    padding: 12px 0;
    border-bottom: 1px solid #f0f0f0;
}

.rank-item:last-child {
    border-bottom: none;
}

.rank {
    width: 40px;
    height: 40px;
    background: #f0f0f0;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 600;
    color: #666;
    margin-right: 15px;
}

.category {
    flex: 1;
    font-weight: 500;
}

.amount {
    font-weight: 600;
    font-size: 1.1rem;
}

@media (max-width: 768px) {
    .monthly-grid,
    .insights-grid {
        grid-template-columns: 1fr;
    }
    
    .banner-stats {
        grid-template-columns: 1fr;
        gap: 10px;
    }
}
</style>

<?php include '../includes/footer.php'; ?>
