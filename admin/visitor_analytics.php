<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once 'admin_helpers.php';
check_admin_login();

date_default_timezone_set('Asia/Ho_Chi_Minh');
$today = new DateTimeImmutable('today', new DateTimeZone('Asia/Ho_Chi_Minh'));
$todayValue = $today->format('Y-m-d');
$firstDay = $today->modify('-29 days')->format('Y-m-d');

$todayStatement = $conn->prepare(
    'SELECT COUNT(*) AS visitors, COALESCE(SUM(page_views), 0) AS page_views
     FROM site_visitor_daily WHERE visit_date = ?'
);
if (!$todayStatement) {
    throw new RuntimeException('Không thể tải thống kê hôm nay: ' . $conn->error);
}
$todayStatement->bind_param('s', $todayValue);
if (!$todayStatement->execute()) {
    throw new RuntimeException('Không thể tải thống kê hôm nay: ' . $todayStatement->error);
}
$todayStats = $todayStatement->get_result()->fetch_assoc();
$todayStatement->close();

$allTimeResult = $conn->query(
    'SELECT COUNT(DISTINCT visitor_hash) AS visitors, COALESCE(SUM(page_views), 0) AS page_views
     FROM site_visitor_daily'
);
if (!$allTimeResult) {
    throw new RuntimeException('Không thể tải tổng thống kê truy cập: ' . $conn->error);
}
$allTimeStats = $allTimeResult->fetch_assoc();

$dailyStatement = $conn->prepare(
    'SELECT visit_date, COUNT(*) AS visitors, COALESCE(SUM(page_views), 0) AS page_views
     FROM site_visitor_daily
     WHERE visit_date >= ? AND visit_date <= ?
     GROUP BY visit_date
     ORDER BY visit_date DESC'
);
if (!$dailyStatement) {
    throw new RuntimeException('Không thể tải thống kê theo ngày: ' . $conn->error);
}
$dailyStatement->bind_param('ss', $firstDay, $todayValue);
if (!$dailyStatement->execute()) {
    throw new RuntimeException('Không thể tải thống kê theo ngày: ' . $dailyStatement->error);
}
$dailyStats = $dailyStatement->get_result();

admin_page_start('Quản lý lượt truy cập');
?>
<main class="container-fluid admin-main py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Thông tin truy cập</h1>
            <p class="text-muted mb-0">Khoảng 30 ngày gần nhất</p>
        </div>
        <a class="btn btn-outline-secondary" href="index.php"><i class="fas fa-arrow-left me-1"></i>Quay lại quản trị</a>
    </div>

    <div class="alert alert-info">
        <i class="fas fa-shield-halved me-1"></i>
        Số liệu ước tính dựa trên cookie ẩn danh của trình duyệt; website không lưu tên, email hoặc địa chỉ IP.
    </div>

    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="card h-100 border-0 shadow-sm"><div class="card-body">
                <div class="small text-muted">Lượt khách ước tính hôm nay</div>
                <div class="fs-2 fw-bold"><?= (int) ($todayStats['visitors'] ?? 0) ?></div>
            </div></div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card h-100 border-0 shadow-sm"><div class="card-body">
                <div class="small text-muted">Lượt xem trang hôm nay</div>
                <div class="fs-2 fw-bold"><?= (int) ($todayStats['page_views'] ?? 0) ?></div>
            </div></div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card h-100 border-0 shadow-sm"><div class="card-body">
                <div class="small text-muted">Tổng khách ước tính</div>
                <div class="fs-2 fw-bold"><?= (int) ($allTimeStats['visitors'] ?? 0) ?></div>
            </div></div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card h-100 border-0 shadow-sm"><div class="card-body">
                <div class="small text-muted">Tổng lượt xem trang</div>
                <div class="fs-2 fw-bold"><?= (int) ($allTimeStats['page_views'] ?? 0) ?></div>
            </div></div>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white fw-bold">Thống kê theo ngày</div>
        <div class="table-responsive">
            <table class="table table-striped table-hover align-middle mb-0">
                <thead><tr><th>Ngày</th><th class="text-center">Lượt khách ước tính</th><th class="text-center">Lượt xem trang</th></tr></thead>
                <tbody>
                    <?php if ($dailyStats->num_rows > 0): ?>
                        <?php while ($day = $dailyStats->fetch_assoc()): ?>
                            <tr>
                                <td><?= htmlspecialchars(date('d/m/Y', strtotime($day['visit_date'])), ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="text-center"><?= (int) $day['visitors'] ?></td>
                                <td class="text-center"><?= (int) $day['page_views'] ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="3" class="text-center text-muted py-4">Không có dữ liệu truy cập.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>
<?php
$dailyStatement->close();
admin_page_end();
