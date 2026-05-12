<?php
require 'config.php';

if ($_SESSION['role'] !== 'Cashier') {
    die("Access Denied");
}

$cashier_id = $_SESSION['linked_id'];
$stmt = $pdo->prepare("SELECT full_name FROM cashiers WHERE cashier_id = ?");
$stmt->execute([$cashier_id]);
$cashier = $stmt->fetch();
$cashier_name = $cashier ? htmlspecialchars($cashier['full_name']) : 'Cashier Officer';

// --- Dashboard summary stats ---

// Today's collection
$stmtToday = $pdo->prepare("
    SELECT COALESCE(SUM(amount), 0) as total, COUNT(*) as count 
    FROM payments WHERE date = CURDATE()
");
$stmtToday->execute();
$today = $stmtToday->fetch();

// This month's collection
$stmtMonth = $pdo->prepare("
    SELECT COALESCE(SUM(amount), 0) as total, COUNT(*) as count 
    FROM payments WHERE MONTH(date) = MONTH(CURDATE()) AND YEAR(date) = YEAR(CURDATE())
");
$stmtMonth->execute();
$month = $stmtMonth->fetch();

// This year's collection
$stmtYear = $pdo->prepare("
    SELECT COALESCE(SUM(amount), 0) as total 
    FROM payments WHERE YEAR(date) = YEAR(CURDATE())
");
$stmtYear->execute();
$year = $stmtYear->fetch();

// Total students with balance this sem
$stmtUnpaid = $pdo->prepare("
    SELECT COUNT(*) as count 
    FROM student_balances 
    WHERE outstanding_balance > 0
      AND school_year = '2024-2025'
      AND semester    = '1st Sem'
");
$stmtUnpaid->execute();
$unpaid = $stmtUnpaid->fetch();

// Last 5 transactions
$stmtRecent = $pdo->prepare("
    SELECT p.receipt_number, p.amount, p.payment_method, p.date,
           p.school_year, p.semester, s.full_name
    FROM payments p
    JOIN students s ON p.student_id = s.student_id
    ORDER BY p.date DESC, p.payment_id DESC
    LIMIT 5
");
$stmtRecent->execute();
$recent = $stmtRecent->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cashier Dashboard - Penguin University</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            background: #f8f9fa;
        }

        .sidebar {
            background: #1a1a2e;
            color: white;
            min-height: 100vh;
        }

        .sidebar .nav-link {
            color: #b0b0cc;
            padding: 12px 20px;
            border-radius: 8px;
            margin-bottom: 2px;
        }

        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            background: #16213e;
            color: white;
        }

        .card {
            border: none;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
        }

        .stat-card {
            border-radius: 16px;
            border: none;
            color: white;
            padding: 24px;
            position: relative;
            overflow: hidden;
        }

        .stat-card .icon-bg {
            position: absolute;
            right: -10px;
            top: -10px;
            font-size: 80px;
            opacity: 0.15;
        }

        .stat-card .stat-value {
            font-size: 1.8rem;
            font-weight: 700;
            line-height: 1;
        }

        .stat-card .stat-label {
            font-size: 0.85rem;
            opacity: 0.85;
            margin-top: 4px;
        }

        .stat-card .stat-sub {
            font-size: 0.8rem;
            opacity: 0.7;
            margin-top: 8px;
        }

        .quick-action-btn {
            border-radius: 12px;
            padding: 16px;
            font-size: 0.9rem;
            font-weight: 500;
            border: 2px solid transparent;
            transition: all 0.2s;
        }

        .quick-action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.12);
        }
    </style>
</head>

<body>
    <div class="d-flex">

        <!-- SIDEBAR -->
        <div class="sidebar col-lg-2 col-md-3 p-3">
            <div class="d-flex align-items-center mb-4 px-3">
                <h4 class="fw-bold text-white">🐧 PENGUIN UNIVERSITY</h4>
            </div>
            <ul class="nav flex-column">
                <li class="nav-item">
                    <a href="#" onclick="showTab('home')" class="nav-link active" id="nav-home">
                        <i class="bi bi-grid-3x3-gap"></i> Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a href="#" onclick="showTab('search')" class="nav-link" id="nav-search">
                        <i class="bi bi-search"></i> Search Student
                    </a>
                </li>
                <li class="nav-item">
                    <a href="#" onclick="showTab('payments')" class="nav-link" id="nav-payments">
                        <i class="bi bi-receipt"></i> Recent Payments
                    </a>
                </li>
                <li class="nav-item">
                    <a href="#" onclick="showTab('reports')" class="nav-link" id="nav-reports">
                        <i class="bi bi-graph-up"></i> Collection Reports
                    </a>
                </li>
                <a href="change_credentials.php" class="btn btn-outline-secondary">
                    <i class="bi bi-gear-fill"></i> Account Settings
                </a>
            </ul>
        </div>

        <!-- MAIN CONTENT -->
        <div class="flex-grow-1">

            <!-- TOPBAR -->
            <div class="bg-white shadow-sm py-3 px-4 d-flex justify-content-between align-items-center">
                <div>
                    <h4 class="mb-0 fw-bold" id="pageTitle">Cashier Dashboard</h4>
                    <small class="text-muted" id="pageSubtitle">Overview &amp; Summary</small>
                </div>
                <div class="d-flex align-items-center gap-3">
                    <img src="cashier.jpg" class="rounded-circle" style="width:45px;height:45px;object-fit:cover;">
                    <div>
                        <strong><?= $cashier_name ?></strong><br>
                        <small class="text-muted">Cashier</small>
                    </div>
                    <a href="logout.php" class="btn btn-outline-danger btn-sm">Logout</a>
                </div>
            </div>

            <div class="p-4">

                <!-- ==================== HOME / DASHBOARD TAB ==================== -->
                <div id="home-tab" class="tab-content">

                    <!-- Greeting -->
                    <div class="mb-4">
                        <h5 class="fw-bold mb-0">Good
                            <?= (date('H') < 12) ? 'Morning' : ((date('H') < 18) ? 'Afternoon' : 'Evening') ?>,
                            <?= $cashier_name ?>! 👋
                        </h5>
                        <small class="text-muted"><?= date('l, F j, Y') ?></small>
                    </div>

                    <!-- Summary Cards -->
                    <div class="row g-3 mb-4">

                        <div class="col-md-3">
                            <div class="stat-card" style="background: linear-gradient(135deg,#4e54c8,#8f94fb);">
                                <i class="bi bi-cash-stack icon-bg"></i>
                                <div class="stat-label">Today's Collection</div>
                                <div class="stat-value">₱<?= number_format($today['total'], 2) ?></div>
                                <div class="stat-sub"><i class="bi bi-arrow-right-circle"></i> <?= $today['count'] ?>
                                    transaction(s)</div>
                            </div>
                        </div>

                        <div class="col-md-3">
                            <div class="stat-card" style="background: linear-gradient(135deg,#11998e,#38ef7d);">
                                <i class="bi bi-calendar-month icon-bg"></i>
                                <div class="stat-label">This Month</div>
                                <div class="stat-value">₱<?= number_format($month['total'], 2) ?></div>
                                <div class="stat-sub"><i class="bi bi-arrow-right-circle"></i> <?= $month['count'] ?>
                                    transaction(s)</div>
                            </div>
                        </div>

                        <div class="col-md-3">
                            <div class="stat-card" style="background: linear-gradient(135deg,#f7971e,#ffd200);">
                                <i class="bi bi-graph-up-arrow icon-bg"></i>
                                <div class="stat-label">This Year</div>
                                <div class="stat-value">₱<?= number_format($year['total'], 2) ?></div>
                                <div class="stat-sub"><i class="bi bi-calendar"></i> <?= date('Y') ?></div>
                            </div>
                        </div>

                        <div class="col-md-3">
                            <div class="stat-card" style="background: linear-gradient(135deg,#c0392b,#e74c3c);">
                                <i class="bi bi-exclamation-circle icon-bg"></i>
                                <div class="stat-label">Unpaid Students</div>
                                <div class="stat-value"><?= $unpaid['count'] ?></div>
                                <div class="stat-sub"><i class="bi bi-info-circle"></i> Current sem with balance</div>
                            </div>
                        </div>

                    </div>

                    <!-- Quick Actions -->
                    <div class="card mb-4">
                        <div class="card-body">
                            <h6 class="fw-bold mb-3"><i class="bi bi-lightning-charge"></i> Quick Actions</h6>
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <button class="btn btn-primary quick-action-btn w-100" onclick="showTab('search')">
                                        <i class="bi bi-search fs-4 d-block mb-1"></i>
                                        Search &amp; Accept Payment
                                    </button>
                                </div>
                                <div class="col-md-4">
                                    <button class="btn btn-success quick-action-btn w-100"
                                        onclick="showTab('payments')">
                                        <i class="bi bi-receipt fs-4 d-block mb-1"></i>
                                        View Recent Payments
                                    </button>
                                </div>
                                <div class="col-md-4">
                                    <button class="btn btn-warning quick-action-btn w-100" onclick="showTab('reports')">
                                        <i class="bi bi-graph-up fs-4 d-block mb-1"></i>
                                        Generate Report
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Transactions Preview -->
                    <div class="card">
                        <div class="card-header bg-white d-flex justify-content-between align-items-center">
                            <strong><i class="bi bi-clock-history"></i> Latest Transactions</strong>
                            <button class="btn btn-sm btn-outline-primary" onclick="showTab('payments')">View
                                All</button>
                        </div>
                        <div class="card-body p-0">
                            <table class="table table-hover table-sm mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-3">Date</th>
                                        <th>Receipt No.</th>
                                        <th>Student</th>
                                        <th>SY / Sem</th>
                                        <th class="text-end pe-3">Amount</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($recent)): ?>
                                        <tr>
                                            <td colspan="5" class="text-center text-muted py-4">
                                                <i class="bi bi-inbox fs-4 d-block mb-1"></i>
                                                No transactions yet today.
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($recent as $r): ?>
                                            <tr>
                                                <td class="ps-3"><?= htmlspecialchars($r['date']) ?></td>
                                                <td><strong><?= htmlspecialchars($r['receipt_number']) ?></strong></td>
                                                <td><?= htmlspecialchars($r['full_name']) ?></td>
                                                <td>
                                                    <span
                                                        class="badge bg-secondary"><?= htmlspecialchars($r['school_year']) ?></span>
                                                    <span
                                                        class="badge bg-info text-dark"><?= htmlspecialchars($r['semester']) ?></span>
                                                </td>
                                                <td class="text-end pe-3 text-success fw-bold">
                                                    ₱<?= number_format($r['amount'], 2) ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                </div>
                <!-- ==================== END HOME TAB ==================== -->

                <!-- SEARCH TAB -->
                <div id="search-tab" class="tab-content" style="display:none;">
                    <h5 class="mb-3">Search Student for Payment</h5>
                    <div class="row g-2 mb-3">
                        <div class="col-md-3">
                            <label class="form-label">School Year</label>
                            <select id="schoolYearSelect" class="form-select">
                                <option value="2023-2024">2023-2024</option>
                                <option value="2024-2025" selected>2024-2025</option>
                                <option value="2025-2026">2025-2026</option>
                                <option value="2026-2027">2026-2027</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Semester</label>
                            <select id="semesterSelect" class="form-select">
                                <option value="1st Sem" selected>1st Sem</option>
                                <option value="2nd Sem">2nd Sem</option>
                                <option value="Summer">Summer</option>
                            </select>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label">Student ID / Name / Reference</label>
                            <input type="text" id="searchInput" class="form-control"
                                placeholder="e.g. 2024-00123 or Juan dela Cruz">
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <button class="btn btn-primary w-100" onclick="searchStudent()">
                                <i class="bi bi-search"></i> Search
                            </button>
                        </div>
                    </div>
                    <div id="resultArea"></div>
                </div>

                <!-- PAYMENT HISTORY TAB -->
                <div id="payments-tab" class="tab-content" style="display:none;">
                    <div id="payments-content"></div>
                </div>

                <!-- COLLECTION REPORTS TAB -->
                <div id="reports-tab" class="tab-content" style="display:none;">
                    <h5 class="mb-3">Cash Collection Reports</h5>
                    <div class="row g-3 mb-4">
                        <div class="col-md-2">
                            <label class="form-label">School Year</label>
                            <select id="report_school_year" class="form-select">
                                <option value="">All</option>
                                <option value="2023-2024">2023-2024</option>
                                <option value="2024-2025" selected>2024-2025</option>
                                <option value="2025-2026">2025-2026</option>
                                <option value="2026-2027">2026-2027</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Semester</label>
                            <select id="report_semester" class="form-select">
                                <option value="">All</option>
                                <option value="1st Sem">1st Sem</option>
                                <option value="2nd Sem">2nd Sem</option>
                                <option value="Summer">Summer</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">From Date</label>
                            <input type="date" id="date_from" class="form-control"
                                value="<?= date('Y-m-d', strtotime('-30 days')) ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">To Date</label>
                            <input type="date" id="date_to" class="form-control" value="<?= date('Y-m-d') ?>">
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <button onclick="generateReport()" class="btn btn-success w-100">
                                <i class="bi bi-graph-up"></i> Generate
                            </button>
                        </div>
                    </div>
                    <div id="report-content"></div>
                </div>

            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const pageTitles = {
            home: { title: 'Cashier Dashboard', sub: 'Overview & Summary' },
            search: { title: 'Search Student', sub: 'Find student and record payment' },
            payments: { title: 'Recent Payments', sub: 'Last 50 transactions' },
            reports: { title: 'Collection Reports', sub: 'Generate and print reports' },
        };

        function showTab(tab) {
            // Hide all tabs
            document.querySelectorAll('.tab-content').forEach(el => el.style.display = 'none');
            document.getElementById(tab + '-tab').style.display = 'block';

            // Update topbar title
            document.getElementById('pageTitle').textContent = pageTitles[tab].title;
            document.getElementById('pageSubtitle').textContent = pageTitles[tab].sub;

            // Update active nav link
            document.querySelectorAll('.sidebar .nav-link').forEach(el => el.classList.remove('active'));
            const navEl = document.getElementById('nav-' + tab);
            if (navEl) navEl.classList.add('active');

            if (tab === 'payments') loadRecentPayments();
        }

        function searchStudent() {
            const query = document.getElementById('searchInput').value.trim();
            const schoolYear = document.getElementById('schoolYearSelect').value;
            const semester = document.getElementById('semesterSelect').value;

            if (!query) return alert("Please enter a Student ID, Name, or Reference.");

            fetch('ajax_cashier_search.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `query=${encodeURIComponent(query)}&school_year=${encodeURIComponent(schoolYear)}&semester=${encodeURIComponent(semester)}`
            })
                .then(r => r.text())
                .then(html => {
                    const el = document.getElementById('resultArea');
                    el.innerHTML = html;
                    el.querySelectorAll('script').forEach(old => {
                        const s = document.createElement('script');
                        s.textContent = old.textContent;
                        document.body.appendChild(s);
                        document.body.removeChild(s);
                    });
                });
        }

        function loadRecentPayments() {
            fetch('ajax_cashier_payments.php')
                .then(r => r.text())
                .then(html => {
                    const el = document.getElementById('payments-content');
                    el.innerHTML = html;
                    el.querySelectorAll('script').forEach(old => {
                        const s = document.createElement('script');
                        s.textContent = old.textContent;
                        document.body.appendChild(s);
                        document.body.removeChild(s);
                    });
                });
        }

        function generateReport() {
            const from = document.getElementById('date_from').value;
            const to = document.getElementById('date_to').value;
            const schoolYear = document.getElementById('report_school_year').value;
            const semester = document.getElementById('report_semester').value;

            const params = new URLSearchParams({ from, to });
            if (schoolYear) params.append('school_year', schoolYear);
            if (semester) params.append('semester', semester);

            fetch(`ajax_cashier_report.php?${params.toString()}`)
                .then(r => r.text())
                .then(html => document.getElementById('report-content').innerHTML = html);
        }

        // Load dashboard home by default
        window.onload = () => showTab('home');
    </script>
</body>

</html>