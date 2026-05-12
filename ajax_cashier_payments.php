<?php
require_once 'config.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Cashier') {
    echo "<div class='alert alert-danger'>Access Denied.</div>";
    exit;
}

$stmt = $pdo->prepare("
    SELECT p.payment_id, p.receipt_number, p.amount, p.payment_method, p.date,
           p.school_year, p.semester,
           s.full_name, s.student_id
    FROM payments p
    JOIN students s ON p.student_id = s.student_id
    ORDER BY p.date DESC, p.payment_id DESC
    LIMIT 50
");
$stmt->execute();
$payments = $stmt->fetchAll();

$total = array_sum(array_column($payments, 'amount'));
?>

<!-- Receipt Modal -->
<div class="modal fade" id="receiptModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-receipt"></i> Official Receipt</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="receiptBody"></div>
            <div class="modal-footer d-print-none">
                <button class="btn btn-success" onclick="window.print()">
                    <i class="bi bi-printer"></i> Print Receipt
                </button>
                <button class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<style>
    @media print {
        body * {
            visibility: hidden;
        }

        #receiptBody,
        #receiptBody * {
            visibility: visible;
        }

        #receiptBody {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            padding: 30px;
        }
    }
</style>

<div class="card">
    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
        <strong><i class="bi bi-clock-history"></i> Recent Payments</strong>
        <span class="badge bg-white text-primary"><?= count($payments) ?> record(s)</span>
    </div>
    <div class="card-body">

        <?php if (!empty($payments)): ?>
            <div class="alert alert-success py-2 mb-3">
                <strong>Total Shown:</strong> ₱<?= number_format($total, 2) ?>
                <small class="text-muted ms-2">(last 50 transactions)</small>
            </div>
        <?php endif; ?>

        <table class="table table-hover table-sm">
            <thead class="table-light">
                <tr>
                    <th>Date</th>
                    <th>Receipt No.</th>
                    <th>Student</th>
                    <th>SY / Sem</th> <!-- NEW -->
                    <th class="text-end">Amount</th>
                    <th>Method</th>
                    <th class="text-center d-print-none">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($payments)): ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">
                            <i class="bi bi-inbox fs-4 d-block mb-1"></i>
                            No payment records found.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($payments as $p): ?>
                        <tr>
                            <td><?= htmlspecialchars($p['date']) ?></td>
                            <td><strong><?= htmlspecialchars($p['receipt_number']) ?></strong></td>
                            <td><?= htmlspecialchars($p['full_name']) ?></td>
                            <td>
                                <!-- NEW: sy/sem badge -->
                                <span class="badge bg-secondary">
                                    <?= htmlspecialchars($p['school_year']) ?>
                                </span>
                                <span class="badge bg-info text-dark">
                                    <?= htmlspecialchars($p['semester']) ?>
                                </span>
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
                            <td class="text-center d-print-none">
                                <button class="btn btn-outline-primary btn-sm" onclick="openReceiptModal({
                                        receipt_number: '<?= htmlspecialchars($p['receipt_number']) ?>',
                                        full_name:      '<?= htmlspecialchars($p['full_name']) ?>',
                                        student_id:     '<?= htmlspecialchars($p['student_id']) ?>',
                                        amount:         '<?= number_format($p['amount'], 2) ?>',
                                        method:         '<?= htmlspecialchars($p['payment_method']) ?>',
                                        date:           '<?= htmlspecialchars($p['date']) ?>',
                                        school_year:    '<?= htmlspecialchars($p['school_year']) ?>',
                                        semester:       '<?= htmlspecialchars($p['semester']) ?>'
                                    })">
                                    <i class="bi bi-printer"></i> Print
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
    function openReceiptModal(res) {
        const date = res.date ?? new Date().toLocaleDateString('en-PH', {
            year: 'numeric', month: 'long', day: 'numeric'
        });

        document.getElementById('receiptBody').innerHTML = `
            <div class="text-center mb-3">
                <h5 class="fw-bold">🐧 PENGUIN UNIVERSITY</h5>
                <p class="text-muted mb-0 small">Official Payment Receipt</p>
                <hr class="my-2">
            </div>
            <table class="table table-borderless table-sm mb-0">
                <tr><th style="width:45%">Receipt No.</th>
                    <td><strong>${res.receipt_number}</strong></td></tr>
                <tr><th>Date</th><td>${date}</td></tr>
                <tr><th>Student Name</th><td>${res.full_name}</td></tr>
                <tr><th>Student ID</th><td>${res.student_id}</td></tr>
                <tr><th>School Year</th><td>${res.school_year ?? 'N/A'}</td></tr>
                <tr><th>Semester</th><td>${res.semester ?? 'N/A'}</td></tr>
                <tr><th>Amount Paid</th>
                    <td class="text-success fw-bold">₱${res.amount}</td></tr>
                <tr><th>Payment Method</th><td>${res.method}</td></tr>
            </table>
            <hr class="my-2">
            <p class="text-center text-muted small mb-0">
                This is your official receipt. Please keep for your records.
            </p>
        `;

        new bootstrap.Modal(document.getElementById('receiptModal')).show();
    }
</script>