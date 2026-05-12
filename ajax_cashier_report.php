<?php
require_once 'config.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Cashier') {
    echo "<div class='alert alert-danger'>Access Denied.</div>";
    exit;
}

$from = $_GET['from'] ?? date('Y-m-d', strtotime('-30 days'));
$to = $_GET['to'] ?? date('Y-m-d');
$school_year = $_GET['school_year'] ?? '';
$semester = $_GET['semester'] ?? '';

// Build query dynamically — sy/sem filters are optional
$sql = "
    SELECT p.payment_id, p.receipt_number, p.amount, p.payment_method, 
           p.date, p.school_year, p.semester,
           s.full_name, s.student_id
    FROM payments p
    JOIN students s ON p.student_id = s.student_id
    WHERE p.date BETWEEN ? AND ?
";
$params = [$from, $to];

if (!empty($school_year)) {
    $sql .= " AND p.school_year = ?";
    $params[] = $school_year;
}
if (!empty($semester)) {
    $sql .= " AND p.semester = ?";
    $params[] = $semester;
}

$sql .= " ORDER BY p.date DESC, p.receipt_number DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$payments = $stmt->fetchAll();

$total = array_sum(array_column($payments, 'amount'));

// Summary by semester (for breakdown table)
$breakdown = [];
foreach ($payments as $p) {
    $key = $p['school_year'] . ' — ' . $p['semester'];
    $breakdown[$key] = ($breakdown[$key] ?? 0) + $p['amount'];
}
?>

<style>
    @media print {
        body * {
            visibility: hidden;
        }

        #printableReport,
        #printableReport * {
            visibility: visible;
        }

        #printableReport {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            padding: 30px;
        }

        .d-print-none {
            display: none !important;
        }
    }
</style>

<div id="printableReport">

    <!-- Report Header -->
    <div class="card">
        <div class="card-header bg-success text-white d-flex justify-content-between align-items-center">
            <div>
                <h5 class="mb-0"><i class="bi bi-graph-up"></i> Cash Collection Report</h5>
                <small>
                    <?= htmlspecialchars($from) ?> to <?= htmlspecialchars($to) ?>
                    <?php if (!empty($school_year)): ?>
                        &bull; <?= htmlspecialchars($school_year) ?>
                    <?php endif; ?>
                    <?php if (!empty($semester)): ?>
                        &bull; <?= htmlspecialchars($semester) ?>
                    <?php endif; ?>
                </small>
            </div>
            <button onclick="window.print()" class="btn btn-light btn-sm d-print-none">
                <i class="bi bi-printer"></i> Print Report
            </button>
        </div>

        <div class="card-body">

            <!-- Summary -->
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <div class="card bg-success text-white text-center p-3">
                        <div class="fs-4 fw-bold">₱<?= number_format($total, 2) ?></div>
                        <small>Total Collected</small>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card bg-primary text-white text-center p-3">
                        <div class="fs-4 fw-bold"><?= count($payments) ?></div>
                        <small>Total Transactions</small>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card bg-info text-white text-center p-3">
                        <div class="fs-4 fw-bold">
                            ₱<?= count($payments) > 0 ? number_format($total / count($payments), 2) : '0.00' ?>
                        </div>
                        <small>Average per Transaction</small>
                    </div>
                </div>
            </div>

            <!-- Breakdown by SY/Sem (only shown when not filtered to one sem) -->
            <?php if (count($breakdown) > 1): ?>
                <h6 class="mb-2">Breakdown by Semester</h6>
                <table class="table table-sm table-bordered mb-4" style="max-width:400px">
                    <thead class="table-light">
                        <tr>
                            <th>School Year / Semester</th>
                            <th class="text-end">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($breakdown as $label => $subtotal): ?>
                            <tr>
                                <td><?= htmlspecialchars($label) ?></td>
                                <td class="text-end fw-bold">₱<?= number_format($subtotal, 2) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>

            <!-- Payments Table -->
            <table class="table table-hover table-sm">
                <thead class="table-light">
                    <tr>
                        <th>Date</th>
                        <th>Receipt No.</th>
                        <th>Student</th>
                        <th>SY / Sem</th>
                        <th class="text-end">Amount</th>
                        <th>Method</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($payments)): ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">
                                <i class="bi bi-inbox fs-4 d-block mb-1"></i>
                                No payments found for the selected period.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($payments as $p): ?>
                            <tr>
                                <td><?= htmlspecialchars($p['date']) ?></td>
                                <td><strong><?= htmlspecialchars($p['receipt_number']) ?></strong></td>
                                <td>
                                    <?= htmlspecialchars($p['full_name']) ?>
                                    <small class="text-muted d-block"><?= htmlspecialchars($p['student_id']) ?></small>
                                </td>
                                <td>
                                    <span class="badge bg-secondary"><?= htmlspecialchars($p['school_year']) ?></span>
                                    <span class="badge bg-info text-dark"><?= htmlspecialchars($p['semester']) ?></span>
                                </td>
                                <td class="text-end text-success fw-bold">
                                    ₱<?= number_format($p['amount'], 2) ?>
                                </td>
                                <td>
                                    <?php
                                    $methodIcons = [
                                        'Cash' => 'bi-cash-coin',
                                        'Bank Transfer' => 'bi-bank',
                                        'Online Payment' => 'bi-credit-card',
                                    ];
                                    $icon = $methodIcons[$p['payment_method']] ?? 'bi-wallet2';
                                    ?>
                                    <i class="bi <?= $icon ?>"></i>
                                    <?= htmlspecialchars($p['payment_method']) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <?php if (!empty($payments)): ?>
                    <tfoot class="table-light">
                        <tr>
                            <th colspan="4" class="text-end">Grand Total:</th>
                            <th class="text-end text-success">₱<?= number_format($total, 2) ?></th>
                            <th></th>
                        </tr>
                    </tfoot>
                <?php endif; ?>
            </table>

        </div>
    </div>

</div>