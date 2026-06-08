<?php
/**
 * Livestock Listing Page
 * FarmTrack - View and manage all livestock
 */

session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$pageTitle = "Livestock Management";
$pageDescription = "Manage your animals and health records";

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
$type = isset($_GET['type']) ? sanitize($_GET['type']) : '';
$health = isset($_GET['health']) ? sanitize($_GET['health']) : '';
$sort = isset($_GET['sort']) ? sanitize($_GET['sort']) : 'animal_id';
$order = isset($_GET['order']) ? sanitize($_GET['order']) : 'DESC';

// Build query
$query = "SELECT l.*, 
          (SELECT COUNT(*) FROM health_records WHERE animal_id = l.animal_id) as health_records_count,
          (SELECT MAX(record_date) FROM health_records WHERE animal_id = l.animal_id) as last_checkup
          FROM livestock l 
          WHERE l.user_id = :user_id";
$countQuery = "SELECT COUNT(*) as total FROM livestock WHERE user_id = :user_id";

$params = [':user_id' => $_SESSION['user_id']];

if (!empty($search)) {
    $query .= " AND (l.animal_type LIKE :search OR l.breed LIKE :search OR l.tag_number LIKE :search)";
    $countQuery .= " AND (animal_type LIKE :search OR breed LIKE :search OR tag_number LIKE :search)";
    $params[':search'] = "%$search%";
}

if (!empty($type)) {
    $query .= " AND l.animal_type = :type";
    $countQuery .= " AND animal_type = :type";
    $params[':type'] = $type;
}

if (!empty($health)) {
    $query .= " AND l.health_status = :health";
    $countQuery .= " AND health_status = :health";
    $params[':health'] = $health;
}

// Get total count for pagination
$stmt = $db->prepare($countQuery);
$stmt->execute($params);
$total = $stmt->fetch()['total'];
$totalPages = ceil($total / $perPage);

// Add sorting and pagination
$query .= " ORDER BY l.$sort $order LIMIT :offset, :perPage";
$stmt = $db->prepare($query);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->bindValue(':perPage', $perPage, PDO::PARAM_INT);
$stmt->execute();
$livestock = $stmt->fetchAll();

// Get statistics from database (overall stats)
$stats = [];

// Total animals
$stmt = $db->prepare("SELECT COUNT(*) as total FROM livestock WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$stats['total'] = $stmt->fetch()['total'];

// Healthy animals
$stmt = $db->prepare("SELECT COUNT(*) as total FROM livestock WHERE user_id = ? AND health_status = 'healthy'");
$stmt->execute([$_SESSION['user_id']]);
$stats['healthy'] = $stmt->fetch()['total'];

// Sick animals
$stmt = $db->prepare("SELECT COUNT(*) as total FROM livestock WHERE user_id = ? AND health_status IN ('sick', 'treatment')");
$stmt->execute([$_SESSION['user_id']]);
$stats['sick'] = $stmt->fetch()['total'];

// Total value (estimated)
$stmt = $db->prepare("SELECT SUM(purchase_price) as total_value FROM livestock WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$stats['total_value'] = $stmt->fetch()['total_value'] ?? 0;

// Get animal types for filter
$stmt = $db->prepare("SELECT DISTINCT animal_type FROM livestock WHERE user_id = ? ORDER BY animal_type");
$stmt->execute([$_SESSION['user_id']]);
$animalTypes = $stmt->fetchAll();

include '../includes/header.php';
?>

<div class="dashboard-wrapper">
    <?php include '../includes/sidebar.php'; ?>
    
    <div class="dashboard-main">

        
        <div class="dashboard-content">
            <!-- Page Header -->
            <div class="page-header">
                <div class="header-left">
                    <h1><i class="fas fa-cow"></i> Livestock Management</h1>
                    <p>Track your animals, health records, and breeding</p>
                </div>
                <div class="header-right">
                    <a href="add.php" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Add New Animal
                    </a>
                </div>
            </div>
            
            <!-- Stats Cards (Overall farm stats) -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo $stats['total']; ?></h3>
                        <p>Total Animals</p>
                        <small class="stat-detail">Farm-wide total</small>
                    </div>
                    <div class="stat-icon primary">
                        <i class="fas fa-paw"></i>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo $stats['healthy']; ?></h3>
                        <p>Healthy</p>
                        <small class="stat-detail"><?php echo $stats['total'] > 0 ? round(($stats['healthy'] / $stats['total']) * 100, 1) : 0; ?>% of total</small>
                    </div>
                    <div class="stat-icon success">
                        <i class="fas fa-heart"></i>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo $stats['sick']; ?></h3>
                        <p>Need Attention</p>
                        <small class="stat-detail">Sick or in treatment</small>
                    </div>
                    <div class="stat-icon warning">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo formatCurrency($stats['total_value']); ?></h3>
                        <p>Estimated Value</p>
                        <small class="stat-detail">Based on purchase price</small>
                    </div>
                    <div class="stat-icon info">
                        <i class="fas fa-coins"></i>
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
                               placeholder="Search by tag, type, breed..." 
                               value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    
                    <div class="filter-group">
                        <select name="type">
                            <option value="">All Types</option>
                            <?php foreach ($animalTypes as $animal): ?>
                                <option value="<?php echo $animal['animal_type']; ?>" 
                                    <?php echo $type == $animal['animal_type'] ? 'selected' : ''; ?>>
                                    <?php echo ucfirst($animal['animal_type']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <select name="health">
                            <option value="">All Health Status</option>
                            <option value="healthy" <?php echo $health == 'healthy' ? 'selected' : ''; ?>>Healthy</option>
                            <option value="sick" <?php echo $health == 'sick' ? 'selected' : ''; ?>>Sick</option>
                            <option value="treatment" <?php echo $health == 'treatment' ? 'selected' : ''; ?>>Under Treatment</option>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <select name="sort">
                            <option value="animal_id" <?php echo $sort == 'animal_id' ? 'selected' : ''; ?>>Date Added</option>
                            <option value="tag_number" <?php echo $sort == 'tag_number' ? 'selected' : ''; ?>>Tag Number</option>
                            <option value="animal_type" <?php echo $sort == 'animal_type' ? 'selected' : ''; ?>>Animal Type</option>
                            <option value="birth_date" <?php echo $sort == 'birth_date' ? 'selected' : ''; ?>>Birth Date</option>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Apply Filters</button>
                    <a href="index.php" class="btn btn-outline">Clear</a>
                </form>
            </div>

            <!-- ===================================================== -->
            <!-- HEAD COUNT DISPLAY (Using current page data, no DB queries) -->
            <!-- ===================================================== -->
            
            <?php if (!empty($livestock)): 
                // Calculate head counts from the current filtered results
                $headCounts = [];
                $healthCounts = ['healthy' => 0, 'sick' => 0, 'treatment' => 0, 'dead' => 0];
                $genderCounts = ['male' => 0, 'female' => 0];
                $total_on_page = count($livestock);
                
                foreach ($livestock as $animal) {
                    // Count by type
                    $type = $animal['animal_type'];
                    if (!isset($headCounts[$type])) {
                        $headCounts[$type] = 0;
                    }
                    $headCounts[$type]++;
                    
                    // Count by health
                    $health = $animal['health_status'];
                    if (isset($healthCounts[$health])) {
                        $healthCounts[$health]++;
                    }
                    
                    // Count by gender
                    $gender = $animal['gender'];
                    if (isset($genderCounts[$gender])) {
                        $genderCounts[$gender]++;
                    }
                }
                
                // Define icons for different animal types
                $typeIcons = [
                    'cattle' => 'fa-cow',
                    'cow' => 'fa-cow',
                    'goat' => 'fa-goat',
                    'sheep' => 'fa-sheep',
                    'pig' => 'fa-piggy-bank',
                    'chicken' => 'fa-egg',
                    'duck' => 'fa-duck',
                    'rabbit' => 'fa-rabbit',
                    'horse' => 'fa-horse',
                    'donkey' => 'fa-donkey'
                ];
            ?>
            
            <!-- Quick Head Count Bar -->
            <div class="head-count-bar">
                <span class="head-count-total">
                    <i class="fas fa-paw"></i> 
                    <strong><?php echo $total_on_page; ?></strong> animal<?php echo $total_on_page > 1 ? 's' : ''; ?> on this page
                </span>
                <span class="head-count-divider">|</span>
                <span class="head-count-breakdown">
                    <?php
                    $breakdown = [];
                    foreach ($headCounts as $type => $count) {
                        $icon = $typeIcons[strtolower($type)] ?? 'fa-paw';
                        $breakdown[] = "<span class='head-count-type'><i class='fas $icon'></i> " . ucfirst($type) . ": $count</span>";
                    }
                    echo implode(' • ', $breakdown);
                    ?>
                </span>
            </div>
            
            <!-- Head Count Overview Cards -->
            <div class="head-count-overview">
                <h3><i class="fas fa-chart-pie"></i> Current Page Summary</h3>
                
                <div class="head-count-stats">
                    <!-- Total count -->
                    <div class="head-count-stat primary">
                        <div class="stat-icon">
                            <i class="fas fa-paw"></i>
                        </div>
                        <div class="stat-content">
                            <span class="stat-value"><?php echo $total_on_page; ?></span>
                            <span class="stat-label">Total on this page</span>
                        </div>
                    </div>
                    
                    <!-- Health summary -->
                    <div class="head-count-stat success">
                        <div class="stat-icon">
                            <i class="fas fa-heart"></i>
                        </div>
                        <div class="stat-content">
                            <span class="stat-value"><?php echo $healthCounts['healthy']; ?></span>
                            <span class="stat-label">Healthy</span>
                        </div>
                    </div>
                    
                    <div class="head-count-stat warning">
                        <div class="stat-icon">
                            <i class="fas fa-exclamation-triangle"></i>
                        </div>
                        <div class="stat-content">
                            <span class="stat-value"><?php echo $healthCounts['sick'] + $healthCounts['treatment']; ?></span>
                            <span class="stat-label">Need Care</span>
                        </div>
                    </div>
                    
                    <!-- Gender summary -->
                    <div class="head-count-stat male">
                        <div class="stat-icon">
                            <i class="fas fa-mars"></i>
                        </div>
                        <div class="stat-content">
                            <span class="stat-value"><?php echo $genderCounts['male']; ?></span>
                            <span class="stat-label">Male</span>
                        </div>
                    </div>
                    
                    <div class="head-count-stat female">
                        <div class="stat-icon">
                            <i class="fas fa-venus"></i>
                        </div>
                        <div class="stat-content">
                            <span class="stat-value"><?php echo $genderCounts['female']; ?></span>
                            <span class="stat-label">Female</span>
                        </div>
                    </div>
                </div>
                
                <!-- Type breakdown chips -->
                <div class="type-chips">
                    <span class="chips-label"><i class="fas fa-tags"></i> By Type:</span>
                    <?php foreach ($headCounts as $type => $count): 
                        $icon = $typeIcons[strtolower($type)] ?? 'fa-paw';
                        $percentage = $total_on_page > 0 ? round(($count / $total_on_page) * 100, 1) : 0;
                    ?>
                    <span class="type-chip">
                        <i class="fas <?php echo $icon; ?>"></i>
                        <?php echo ucfirst($type); ?>: <strong><?php echo $count; ?></strong>
                        <small>(<?php echo $percentage; ?>%)</small>
                    </span>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <!-- Head Count Cards (Visual grid) -->
            <div class="head-count-grid">
                <?php foreach ($headCounts as $type => $count):
                    $icon = $typeIcons[strtolower($type)] ?? 'fa-paw';
                    $percentage = $total_on_page > 0 ? round(($count / $total_on_page) * 100, 1) : 0;
                ?>
                <div class="head-count-card">
                    <div class="head-count-icon">
                        <i class="fas <?php echo $icon; ?>"></i>
                    </div>
                    <div class="head-count-info">
                        <span class="head-count-value"><?php echo $count; ?></span>
                        <span class="head-count-label"><?php echo ucfirst($type); ?></span>
                        <div class="head-count-progress">
                            <div class="progress-bar">
                                <div class="progress-fill" style="width: <?php echo $percentage; ?>%;"></div>
                            </div>
                            <span class="progress-percentage"><?php echo $percentage; ?>%</span>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
            
            <!-- Livestock Table -->
            <div class="table-container">
                <?php if (empty($livestock)): ?>
                    <div class="empty-state">
                        <i class="fas fa-cow"></i>
                        <h3>No Animals Found</h3>
                        <p>Start by adding your first animal to track.</p>
                        <a href="add.php" class="btn btn-primary">Add Your First Animal</a>
                    </div>
                <?php else: ?>
                    <form id="bulkForm" method="POST" action="bulk-actions.php">
<div class="bulk-actions" style="display: none; margin-bottom: 15px; align-items: center; gap: 10px;">
                            <select id="bulkAction">
                                <option value="">Select action...</option>
                                <option value="delete">Delete selected</option>
                            </select>
                            <button type="submit" class="btn btn-danger btn-sm" onclick="return confirmBulk()">Apply</button>
                            <button type="button" class="btn btn-outline btn-sm" onclick="clearSelection()">Clear</button>
                            <span id="selectedCount" class="selected-info"></span>
                            <button type="button" class="btn btn-success btn-sm" onclick="exportCSV()">CSV</button>
                            <a href="../reports/livestock-report.php?export=pdf<?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($type) ? '&type=' . $type : ''; ?><?php echo !empty($health) ? '&health=' . $health : ''; ?>" class="btn btn-info btn-sm" target="_blank">PDF</a>
                        </div>
                        <table class="data-table">
                        <thead>
                            <tr>
<th style="width: 50px; padding: 12px 8px; vertical-align: middle;">
                                    <input type="checkbox" id="selectAll" onclick="toggleSelectAll()">
                                </th>
                                <th style="width: 100px; padding: 12px 10px; vertical-align: middle;">Tag/ID</th>
                                <th style="width: 140px; padding: 12px 10px; vertical-align: middle;">Animal</th>
                                <th style="width: 120px; padding: 12px 10px; vertical-align: middle;">Breed</th>
                                <th style="width: 80px; padding: 12px 10px; vertical-align: middle;">Age</th>
                                <th style="width: 120px; padding: 12px 10px; vertical-align: middle;">Health Status</th>
                                <th style="width: 130px; padding: 12px 10px; vertical-align: middle;">Last Checkup</th>
                                <th style="width: 110px; padding: 12px 10px; vertical-align: middle;">Location</th>
                                <th style="width: 140px; padding: 12px 10px; vertical-align: middle;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($livestock as $animal): 
                                $age = $animal['birth_date'] ? getAge($animal['birth_date']) : 'N/A';
                            ?>
                            <tr>
                                <td style="width: 40px;">
                                    <input type="checkbox" class="animal-select" name="animal_ids[]" value="<?php echo $animal['animal_id']; ?>">
                                </td>
                                <td>
                                    <span class="tag-badge"><?php echo htmlspecialchars($animal['tag_number']); ?></span>
                                </td>
                                <td>
                                    <div class="animal-info">
                                        <strong><?php echo ucfirst($animal['animal_type']); ?></strong>
                                        <small><?php echo $animal['gender']; ?></small>
                                    </div>
                                </td>
                                <td><?php echo htmlspecialchars($animal['breed'] ?? '-'); ?></td>
                                <td><?php echo $age; ?></td>
                                <td>
                                    <span class="status-badge health-<?php echo $animal['health_status']; ?>">
                                        <?php echo ucfirst($animal['health_status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($animal['last_checkup']): ?>
                                        <?php echo formatDate($animal['last_checkup']); ?>
                                    <?php else: ?>
                                        <span class="text-muted">Never</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($animal['location'] ?? '-'); ?></td>
                            <td class="actions">
                                    <div style="display: flex; gap: 4px;">
                                        <a href="view.php?id=<?php echo $animal['animal_id']; ?>" class="btn-icon" title="View Details">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="edit.php?id=<?php echo $animal['animal_id']; ?>" class="btn-icon" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="health-records.php?animal=<?php echo $animal['animal_id']; ?>" class="btn-icon" title="Health Records">
                                            <i class="fas fa-notes-medical"></i>
                                        </a>
                                        <button onclick="deleteAnimal(<?php echo $animal['animal_id']; ?>)" class="btn-icon text-danger" title="Delete">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                        </form>
                    
                    <!-- Pagination -->
                    <?php if ($totalPages > 1): ?>
                    <div class="pagination">
                        <?php if ($page > 1): ?>
                            <a href="?page=<?php echo $page-1; ?>&search=<?php echo urlencode($search); ?>&type=<?php echo $type; ?>&health=<?php echo $health; ?>&sort=<?php echo $sort; ?>&order=<?php echo $order; ?>" class="page-link">
                                <i class="fas fa-chevron-left"></i>
                            </a>
                        <?php endif; ?>
                        
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&type=<?php echo $type; ?>&health=<?php echo $health; ?>&sort=<?php echo $sort; ?>&order=<?php echo $order; ?>" 
                               class="page-link <?php echo $i == $page ? 'active' : ''; ?>">
                                <?php echo $i; ?>
                            </a>
                        <?php endfor; ?>
                        
                        <?php if ($page < $totalPages): ?>
                            <a href="?page=<?php echo $page+1; ?>&search=<?php echo urlencode($search); ?>&type=<?php echo $type; ?>&health=<?php echo $health; ?>&sort=<?php echo $sort; ?>&order=<?php echo $order; ?>" class="page-link">
                                <i class="fas fa-chevron-right"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>

            <!-- ===================================================== -->
            <!-- LIVESTOCK SUMMARY TABLE (Bottom section) -->
            <!-- ===================================================== -->
            
            <?php if (!empty($livestock)): ?>
            <!-- Livestock Summary Table -->
            <div class="summary-section">
                <h3><i class="fas fa-chart-bar"></i> Detailed Livestock Summary</h3>
                
                <?php
                // Recalculate for summary table (using same data)
                $summary = [];
                $grand_total = 0;
                $grand_healthy = 0;
                $grand_sick = 0;
                $grand_treatment = 0;
                
                foreach ($livestock as $animal) {
                    $type = $animal['animal_type'];
                    if (!isset($summary[$type])) {
                        $summary[$type] = [
                            'total' => 0,
                            'healthy' => 0,
                            'sick' => 0,
                            'treatment' => 0,
                            'male' => 0,
                            'female' => 0
                        ];
                    }
                    
                    $summary[$type]['total']++;
                    $grand_total++;
                    
                    if ($animal['health_status'] == 'healthy') {
                        $summary[$type]['healthy']++;
                        $grand_healthy++;
                    } elseif ($animal['health_status'] == 'sick') {
                        $summary[$type]['sick']++;
                        $grand_sick++;
                    } elseif ($animal['health_status'] == 'treatment') {
                        $summary[$type]['treatment']++;
                        $grand_treatment++;
                    }
                    
                    if ($animal['gender'] == 'male') {
                        $summary[$type]['male']++;
                    } else {
                        $summary[$type]['female']++;
                    }
                }
                ?>
                
                <!-- Summary Stats Cards -->
                <div class="summary-stats">
                    <div class="stat-mini-card">
                        <div class="stat-mini-icon total">
                            <i class="fas fa-paw"></i>
                        </div>
                        <div class="stat-mini-info">
                            <span class="stat-mini-value"><?php echo $grand_total; ?></span>
                            <span class="stat-mini-label">Total Animals</span>
                        </div>
                    </div>
                    
                    <div class="stat-mini-card">
                        <div class="stat-mini-icon healthy">
                            <i class="fas fa-heart"></i>
                        </div>
                        <div class="stat-mini-info">
                            <span class="stat-mini-value"><?php echo $grand_healthy; ?></span>
                            <span class="stat-mini-label">Healthy</span>
                        </div>
                    </div>
                    
                    <div class="stat-mini-card">
                        <div class="stat-mini-icon sick">
                            <i class="fas fa-exclamation-triangle"></i>
                        </div>
                        <div class="stat-mini-info">
                            <span class="stat-mini-value"><?php echo $grand_sick + $grand_treatment; ?></span>
                            <span class="stat-mini-label">Need Attention</span>
                        </div>
                    </div>
                    
                    <div class="stat-mini-card">
                        <div class="stat-mini-icon male">
                            <i class="fas fa-mars"></i>
                        </div>
                        <div class="stat-mini-info">
                            <span class="stat-mini-value"><?php echo array_sum(array_column($summary, 'male')); ?></span>
                            <span class="stat-mini-label">Male</span>
                        </div>
                    </div>
                    
                    <div class="stat-mini-card">
                        <div class="stat-mini-icon female">
                            <i class="fas fa-venus"></i>
                        </div>
                        <div class="stat-mini-info">
                            <span class="stat-mini-value"><?php echo array_sum(array_column($summary, 'female')); ?></span>
                            <span class="stat-mini-label">Female</span>
                        </div>
                    </div>
                </div>
                
                <!-- Summary Table -->
                <table class="summary-table">
                    <thead>
                        <tr>
                            <th>Animal Type</th>
                            <th>Total</th>
                            <th>Healthy</th>
                            <th>Sick</th>
                            <th>Treatment</th>
                            <th>Male</th>
                            <th>Female</th>
                            <th>Health Rate</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($summary as $type => $data): 
                            $health_rate = $data['total'] > 0 ? round(($data['healthy'] / $data['total']) * 100, 1) : 0;
                        ?>
                        <tr>
                            <td><strong><?php echo ucfirst($type); ?></strong></td>
                            <td><?php echo $data['total']; ?></td>
                            <td class="text-healthy"><?php echo $data['healthy']; ?></td>
                            <td class="text-sick"><?php echo $data['sick']; ?></td>
                            <td class="text-treatment"><?php echo $data['treatment']; ?></td>
                            <td><?php echo $data['male']; ?></td>
                            <td><?php echo $data['female']; ?></td>
                            <td>
                                <div class="health-progress">
                                    <span class="progress-value"><?php echo $health_rate; ?>%</span>
                                    <div class="progress-bar">
                                        <div class="progress-fill" style="width: <?php echo $health_rate; ?>%; 
                                            background-color: <?php echo $health_rate >= 80 ? '#28a745' : ($health_rate >= 50 ? '#ffc107' : '#dc3545'); ?>;">
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <th>Total</th>
                            <th><?php echo $grand_total; ?></th>
                            <th class="text-healthy"><?php echo $grand_healthy; ?></th>
                            <th class="text-sick"><?php echo $grand_sick; ?></th>
                            <th class="text-treatment"><?php echo $grand_treatment; ?></th>
                            <th><?php echo array_sum(array_column($summary, 'male')); ?></th>
                            <th><?php echo array_sum(array_column($summary, 'female')); ?></th>
                            <th>
                                <?php 
                                $overall_health = $grand_total > 0 ? round(($grand_healthy / $grand_total) * 100, 1) : 0;
                                ?>
                                <div class="health-progress">
                                    <span class="progress-value"><?php echo $overall_health; ?>%</span>
                                    <div class="progress-bar">
                                        <div class="progress-fill" style="width: <?php echo $overall_health; ?>%; 
                                            background-color: <?php echo $overall_health >= 80 ? '#28a745' : ($overall_health >= 50 ? '#ffc107' : '#dc3545'); ?>;">
                                        </div>
                                    </div>
                                </div>
                            </th>
                        </tr>
                    </tfoot>
                </table>
                
                <!-- Legend -->
                <div class="summary-legend">
                    <span><i class="fas fa-circle" style="color: #28a745;"></i> Healthy</span>
                    <span><i class="fas fa-circle" style="color: #ffc107;"></i> Sick</span>
                    <span><i class="fas fa-circle" style="color: #fd7e14;"></i> Treatment</span>
                    <span><i class="fas fa-mars" style="color: #007bff;"></i> Male</span>
                    <span><i class="fas fa-venus" style="color: #e83e8c;"></i> Female</span>
                </div>
            </div>
            <?php endif; ?>
            
        </div> <!-- Close dashboard-content -->
    </div> <!-- Close dashboard-main -->
</div> <!-- Close dashboard-wrapper -->

<!-- Delete Confirmation Modal -->
<div class="modal" id="deleteModal">
    <div class="modal-content" style="max-width: 400px;">
        <div class="modal-header">
            <h3>Confirm Delete</h3>
            <button class="close-modal">&times;</button>
        </div>
        <div class="modal-body">
            <p>Are you sure you want to delete this animal? This will also delete all health records and cannot be undone.</p>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="closeDeleteModal()">Cancel</button>
            <button class="btn btn-danger" id="confirmDelete">Delete</button>
        </div>
    </div>
</div>

<script>
let animalToDelete = null;

function deleteAnimal(animalId) {
    animalToDelete = animalId;
    document.getElementById('deleteModal').style.display = 'flex';
}

function closeDeleteModal() {
    document.getElementById('deleteModal').style.display = 'none';
    animalToDelete = null;
}

document.getElementById('confirmDelete').addEventListener('click', function() {
    if (animalToDelete) {
        window.location.href = 'delete.php?id=' + animalToDelete;
    }
});

// Close modal when clicking outside
window.addEventListener('click', function(e) {
    const modal = document.getElementById('deleteModal');
    if (e.target === modal) {
        closeDeleteModal();
    }
});

// Bulk actions JS
function toggleSelectAll() {
    const checkboxes = document.querySelectorAll('.animal-select');
    const selectAll = document.getElementById('selectAll');
    checkboxes.forEach(cb => cb.checked = selectAll.checked);
    updateBulkActions();
}

document.querySelectorAll('.animal-select').forEach(cb => {
    cb.addEventListener('change', updateBulkActions);
});

function updateBulkActions() {
    const selected = document.querySelectorAll('.animal-select:checked');
    const count = selected.length;
    const bulkControls = document.querySelector('.bulk-actions');
    const selectedInfo = document.getElementById('selectedCount');
    
    if (count > 0) {
        bulkControls.style.display = 'flex';
        selectedInfo.textContent = `${count} selected`;
    } else {
        bulkControls.style.display = 'none';
    }
}

function clearSelection() {
    document.querySelectorAll('.animal-select').forEach(cb => cb.checked = false);
    document.getElementById('selectAll').checked = false;
    updateBulkActions();
}

function confirmBulk() {
    const action = document.getElementById('bulkAction').value;
    if (action === 'delete') {
        if (confirm('Are you sure you want to delete the selected animals? This cannot be undone.')) {
            // Add hidden input for action
            const form = document.getElementById('bulkForm');
            let hidden = form.querySelector('input[name="action"]');
            if (!hidden) {
                hidden = document.createElement('input');
                hidden.type = 'hidden';
                hidden.name = 'action';
                form.appendChild(hidden);
            }
            hidden.value = 'delete';
            form.submit();
            return false;
        }
        return false;
    }
    return false;
}

// CSV Export
function exportCSV() {
    let csvContent = "data:text/csv;charset=utf-8,";
    csvContent += "Tag,Type,Breed,Gender,Age,Health,Location,Purchase Price\n";
    
    document.querySelectorAll('.animal-select:checked').forEach(cb => {
        const row = cb.closest('tr');
        const cells = row.querySelectorAll('td');
        const tag = cells[1].textContent.trim();
        const type = cells[2].querySelector('strong').textContent.trim();
        const gender = cells[2].querySelector('small').textContent.trim();
        const breed = cells[3].textContent.trim();
        const age = cells[4].textContent.trim();
        const health = cells[5].textContent.trim();
        const location = cells[6].textContent.trim();
        csvContent += `"${tag}","${type}","${breed}","${gender}","${age}","${health}","${location}",\n`;
    });
    
    const encodedUri = encodeURI(csvContent);
    const link = document.createElement("a");
    link.setAttribute("href", encodedUri);
    link.setAttribute("download", "livestock.csv");
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}
</script>

<style>
/* ========================================
   Livestock Page Specific Styles
======================================== */

/* Data Table Enhanced Styles */
.data-table {
    width: 100%;
    border-collapse: collapse;
    table-layout: fixed;
    margin-bottom: 20px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    border-radius: 12px;
    overflow: hidden;
}

.data-table thead th {
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    font-weight: 600;
    color: #333;
    border-bottom: 2px solid #dee2e6;
    position: sticky;
    top: 0;
    z-index: 10;
    text-align: left;
    padding: 14px 12px;
    font-size: 0.9rem;
    white-space: nowrap;
    letter-spacing: 0.5px;
}

.data-table tbody td {
    padding: 14px 12px;
    border-bottom: 1px solid #f0f0f0;
    vertical-align: middle;
    transition: background-color 0.2s ease;
}

.data-table tbody tr:nth-child(even) {
    background-color: #fafbfc;
}

.data-table tbody tr:hover {
    background-color: #e3f2fd;
}

.data-table .tag-badge {
    background: #e3f2fd;
    color: #1976d2;
    padding: 6px 10px;
    border-radius: 20px;
    font-family: monospace;
    font-weight: 600;
    font-size: 0.85rem;
    display: inline-block;
    min-width: 70px;
    text-align: center;
}

.animal-info {
    display: flex;
    flex-direction: column;
}

.animal-info small {
    color: #666;
    font-size: 0.8rem;
}

.health-healthy {
    background: #e8f5e9;
    color: #2e7d32;
}

.health-sick {
    background: #ffebee;
    color: #c62828;
}

.health-treatment {
    background: #fff3e0;
    color: #f57c00;
}

.health-dead {
    background: #f5f5f5;
    color: #616161;
}

.stat-detail {
    display: block;
    font-size: 0.75rem;
    color: #999;
    margin-top: 3px;
}

/* Head Count Bar */
.head-count-bar {
    background: #f8f9fa;
    border-radius: 8px;
    padding: 12px 20px;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
    border: 1px solid #e0e0e0;
}

.head-count-total {
    font-size: 1rem;
    color: #333;
}

.head-count-total i {
    color: var(--primary);
    margin-right: 5px;
}

.head-count-divider {
    color: #ccc;
    font-weight: 300;
}

.head-count-breakdown {
    display: flex;
    flex-wrap: wrap;
    gap: 15px;
}

.head-count-type {
    font-size: 0.9rem;
    color: #666;
}

.head-count-type i {
    color: var(--primary);
    margin-right: 3px;
    font-size: 0.8rem;
}

/* Head Count Overview */
.head-count-overview {
    background: #fff;
    border-radius: 12px;
    padding: 20px;
    margin-bottom: 25px;
    box-shadow: var(--card-shadow);
}

.head-count-overview h3 {
    margin-bottom: 15px;
    font-size: 1.1rem;
    display: flex;
    align-items: center;
    gap: 8px;
    color: #333;
}

.head-count-overview h3 i {
    color: var(--primary);
}

.head-count-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: 15px;
    margin-bottom: 20px;
}

.head-count-stat {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px;
    border-radius: 10px;
    background: #f8f9fa;
    transition: transform 0.2s;
}

.head-count-stat:hover {
    transform: translateY(-2px);
    box-shadow: var(--shadow-sm);
}

.head-count-stat .stat-icon {
    width: 45px;
    height: 45px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.3rem;
}

.head-count-stat.primary .stat-icon {
    background: #e3f2fd;
    color: #1976d2;
}

.head-count-stat.success .stat-icon {
    background: #e8f5e9;
    color: #2e7d32;
}

.head-count-stat.warning .stat-icon {
    background: #fff3e0;
    color: #f57c00;
}

.head-count-stat.male .stat-icon {
    background: #e3f2fd;
    color: #1976d2;
}

.head-count-stat.female .stat-icon {
    background: #fce4ec;
    color: #c2185b;
}

.head-count-stat .stat-content {
    flex: 1;
}

.head-count-stat .stat-value {
    display: block;
    font-size: 1.4rem;
    font-weight: 700;
    color: #333;
    line-height: 1.2;
}

.head-count-stat .stat-label {
    display: block;
    font-size: 0.8rem;
    color: #666;
}

.type-chips {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
    padding-top: 10px;
    border-top: 1px solid #f0f0f0;
}

.chips-label {
    font-size: 0.9rem;
    color: #666;
    margin-right: 5px;
}

.chips-label i {
    color: var(--primary);
}

.type-chip {
    background: #f0f0f0;
    padding: 5px 12px;
    border-radius: 20px;
    font-size: 0.85rem;
    color: #333;
    display: inline-flex;
    align-items: center;
    gap: 5px;
}

.type-chip i {
    color: var(--primary);
    font-size: 0.8rem;
}

.type-chip strong {
    color: var(--primary);
}

.type-chip small {
    color: #999;
    font-size: 0.7rem;
}

/* Head Count Cards */
.head-count-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 15px;
    margin-bottom: 30px;
}

.head-count-card {
    background: #fff;
    border-radius: 12px;
    padding: 20px;
    box-shadow: var(--card-shadow);
    display: flex;
    align-items: center;
    gap: 15px;
    transition: transform 0.3s;
    border: 1px solid #f0f0f0;
}

.head-count-card:hover {
    transform: translateY(-3px);
    box-shadow: var(--shadow-lg);
    border-color: var(--primary-light);
}

.head-count-icon {
    width: 60px;
    height: 60px;
    border-radius: 12px;
    background: var(--primary-soft);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 2rem;
    color: var(--primary);
}

.head-count-info {
    flex: 1;
}

.head-count-value {
    display: block;
    font-size: 1.8rem;
    font-weight: 700;
    color: #333;
    line-height: 1.2;
}

.head-count-label {
    display: block;
    font-size: 0.9rem;
    color: #666;
    margin-bottom: 8px;
    text-transform: capitalize;
}

.head-count-progress {
    display: flex;
    align-items: center;
    gap: 10px;
}

.head-count-progress .progress-bar {
    flex: 1;
    height: 6px;
    background: #e0e0e0;
    border-radius: 3px;
    overflow: hidden;
}

.head-count-progress .progress-fill {
    height: 100%;
    background: var(--gradient-primary);
    border-radius: 3px;
}

.progress-percentage {
    font-size: 0.8rem;
    color: #666;
    min-width: 45px;
    text-align: right;
}

/* Summary Section Styles */
.summary-section {
    background: #fff;
    border-radius: 12px;
    padding: 25px;
    margin-top: 30px;
    box-shadow: var(--card-shadow);
}

.summary-section h3 {
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 10px;
    color: #333;
}

.summary-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 15px;
    margin-bottom: 25px;
}

.stat-mini-card {
    background: #f8f9fa;
    border-radius: 10px;
    padding: 15px;
    display: flex;
    align-items: center;
    gap: 15px;
    transition: transform 0.3s;
}

.stat-mini-card:hover {
    transform: translateY(-3px);
    box-shadow: var(--shadow-md);
}

.stat-mini-icon {
    width: 50px;
    height: 50px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
}

.stat-mini-icon.total {
    background: #e3f2fd;
    color: #1976d2;
}

.stat-mini-icon.healthy {
    background: #e8f5e9;
    color: #2e7d32;
}

.stat-mini-icon.sick {
    background: #ffebee;
    color: #c62828;
}

.stat-mini-icon.male {
    background: #e3f2fd;
    color: #1976d2;
}

.stat-mini-icon.female {
    background: #fce4ec;
    color: #c2185b;
}

.stat-mini-info {
    flex: 1;
}

.stat-mini-value {
    display: block;
    font-size: 1.5rem;
    font-weight: 700;
    color: #333;
    line-height: 1.2;
}

.stat-mini-label {
    display: block;
    font-size: 0.8rem;
    color: #666;
}

.summary-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 15px;
}

.summary-table th {
    text-align: left;
    padding: 12px;
    background: #f8f9fa;
    font-weight: 600;
    color: #333;
    font-size: 0.9rem;
}

.summary-table td {
    padding: 12px;
    border-bottom: 1px solid #f0f0f0;
}

.summary-table tfoot th {
    background: #e9ecef;
    border-top: 2px solid #dee2e6;
}

.text-healthy {
    color: #28a745;
    font-weight: 600;
}

.text-sick {
    color: #dc3545;
    font-weight: 600;
}

.text-treatment {
    color: #fd7e14;
    font-weight: 600;
}

.health-progress {
    display: flex;
    align-items: center;
    gap: 10px;
    min-width: 120px;
}

.progress-value {
    font-weight: 600;
    min-width: 45px;
}

.progress-bar {
    flex: 1;
    height: 8px;
    background: #e0e0e0;
    border-radius: 4px;
    overflow: hidden;
}

.progress-fill {
    height: 100%;
    border-radius: 4px;
    transition: width 0.3s;
}

.summary-legend {
    display: flex;
    gap: 20px;
    margin-top: 20px;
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

/* Responsive */
@media (max-width: 768px) {
    .head-count-bar {
        flex-direction: column;
        align-items: flex-start;
    }
    
    .head-count-divider {
        display: none;
    }
    
    .head-count-stats {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .head-count-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .summary-table {
        display: block;
        overflow-x: auto;
        white-space: nowrap;
    }
    
    .summary-stats {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .health-progress {
        min-width: 100px;
    }
}

@media (max-width: 480px) {
    .head-count-grid {
        grid-template-columns: 1fr;
    }
    
    .head-count-stats {
        grid-template-columns: 1fr;
    }
    
    .summary-stats {
        grid-template-columns: 1fr;
    }
}
</style>

<?php
// Helper function to calculate age
function getAge($birthDate) {
    $birth = new DateTime($birthDate);
    $now = new DateTime();
    $diff = $birth->diff($now);
    
    if ($diff->y > 0) {
        return $diff->y . ' yr' . ($diff->y > 1 ? 's' : '');
    } elseif ($diff->m > 0) {
        return $diff->m . ' mo' . ($diff->m > 1 ? 's' : '');
    } else {
        return $diff->d . ' day' . ($diff->d > 1 ? 's' : '');
    }
}

include '../includes/footer.php';
?>