<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $query       = trim($_POST['query']       ?? '');
    $school_year = trim($_POST['school_year'] ?? '2024-2025');
    $semester    = trim($_POST['semester']    ?? '1st Sem');

    // Search student filtered by sy/sem
    $stmt = $pdo->prepare("
        SELECT s.student_id, s.full_name, s.email, 
               se.enrollment_id, se.enrollment_reference, se.status,
               se.school_year, se.semester,
               c.course_code, c.course_name
        FROM students s 
        JOIN student_enrollments se ON s.student_id = se.student_id 
        JOIN courses c ON se.course_id = c.course_id 
        WHERE (
            s.student_id          = ? 
            OR se.enrollment_reference = ? 
            OR s.full_name         LIKE ?
        )
        AND se.school_year = ?
        AND se.semester    = ?
        LIMIT 1
    ");
    $stmt->execute([$query, $query, "%$query%", $school_year, $semester]);
    $student = $stmt->fetch();

    if (!$student) {
        echo "<div class='alert alert-warning'>
                <i class='bi bi-exclamation-triangle'></i>
                No enrollment found for <strong>" . htmlspecialchars($query) . "</strong>
                in <strong>" . htmlspecialchars($school_year) . " &mdash; " . htmlspecialchars($semester) . "</strong>.
              </div>";
        exit;
    }

    // Calculate total units for this specific enrollment
    $unitsStmt = $pdo->prepare("
        SELECT COALESCE(SUM(cs.subject_units), 0) AS total_units 
        FROM student_subject_loads sload
        JOIN course_subjects cs ON sload.course_subject_id = cs.course_subject_id 
        WHERE sload.enrollment_id = ?
    ");
    $unitsStmt->execute([$student['enrollment_id']]);
    $total_units = $unitsStmt->fetchColumn() ?: 0;

    $total_fees = $total_units * TUITION_PER_UNIT;

    // Get balance for this specific sy/sem
    $balStmt = $pdo->prepare("
        SELECT outstanding_balance, total_fees, total_paid 
        FROM student_balances 
        WHERE student_id  = ?
          AND school_year = ?
          AND semester    = ?
    ");
    $balStmt->execute([$student['student_id'], $school_year, $semester]);
    $balance = $balStmt->fetch();

    $outstanding = $balance['outstanding_balance'] ?? $total_fees;
    $total_paid  = $balance['total_paid']          ?? 0;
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
            body * { visibility: hidden; }
            #receiptBody, #receiptBody * { visibility: visible; }
            #receiptBody {
                position: fixed;
                top: 0; left: 0;
                width: 100%;
                padding: 40px;
            }
        }
    </style>

    <!-- Student Info Card -->
    <div class="card shadow-sm mb-3">
        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
            <strong><i class="bi bi-person-badge"></i> Student Information</strong>
            <span class="badge bg-white text-primary">
                <?= htmlspecialchars($school_year) ?> &bull; <?= htmlspecialchars($semester) ?>
            </span>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <p class="mb-1"><strong>Name:</strong> <?= htmlspecialchars($student['full_name']) ?></p>
                    <p class="mb-1"><strong>Student ID:</strong> <?= htmlspecialchars($student['student_id']) ?></p>
                    <p class="mb-1"><strong>Course:</strong> <?= htmlspecialchars($student['course_code'] . ' - ' . $student['course_name']) ?></p>
                    <p class="mb-1"><strong>Reference:</strong> <?= htmlspecialchars($student['enrollment_reference']) ?></p>
                </div>
                <div class="col-md-6">
                    <p class="mb-1"><strong>Units Enrolled:</strong> <?= $total_units ?> units</p>
                    <p class="mb-1"><strong>Total Fees:</strong> ₱<?= number_format($total_fees, 2) ?></p>
                    <p class="mb-1"><strong>Total Paid:</strong>
                        <span class="text-success fw-bold">₱<?= number_format($total_paid, 2) ?></span>
                    </p>
                    <p class="mb-0"><strong>Outstanding Balance:</strong>
                        <span class="fw-bold fs-5 text-<?= $outstanding > 0 ? 'danger' : 'success' ?>">
                            ₱<?= number_format($outstanding, 2) ?>
                        </span>
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- Payment Form -->
    <div class="card shadow-sm">
        <div class="card-header bg-success text-white">
            <strong><i class="bi bi-cash-coin"></i> Record New Payment</strong>
        </div>
        <div class="card-body">
            <form id="paymentForm"
                  data-student-name="<?= htmlspecialchars($student['full_name']) ?>"
                  data-student-id="<?= htmlspecialchars($student['student_id']) ?>"
                  data-school-year="<?= htmlspecialchars($school_year) ?>"
                  data-semester="<?= htmlspecialchars($semester) ?>">

                <input type="hidden" name="student_id"  value="<?= $student['student_id'] ?>">
                <input type="hidden" name="school_year" value="<?= htmlspecialchars($school_year) ?>">
                <input type="hidden" name="semester"    value="<?= htmlspecialchars($semester) ?>">

                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Amount (₱)</label>
                        <input type="number" name="amount" class="form-control"
                               step="0.01" min="1"
                               max="<?= $outstanding ?>"
                               placeholder="Max: ₱<?= number_format($outstanding, 2) ?>"
                               required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Payment Method</label>
                        <select name="method" class="form-select" required>
                            <option value="Cash">Cash</option>
                            <option value="Bank Transfer">Bank Transfer</option>
                            <option value="Online Payment">Online Payment</option>
                        </select>
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <button type="button" onclick="recordPayment()"
                                class="btn btn-success w-100"
                                <?= $outstanding <= 0 ? 'disabled' : '' ?>>
                            <?php if ($outstanding <= 0): ?>
                                <i class="bi bi-check-circle"></i> Fully Paid
                            <?php else: ?>
                                <i class="bi bi-save"></i> Record Payment
                            <?php endif; ?>
                        </button>
                    </div>
                </div>
            </form>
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
                    <tr><th>School Year</th><td>${res.school_year}</td></tr>
                    <tr><th>Semester</th><td>${res.semester}</td></tr>
                    <tr><th>Amount Paid</th>
                        <td class="text-success fw-bold">₱${res.amount}</td></tr>
                    <tr><th>Payment Method</th><td>${res.method}</td></tr>
                </table>
                <hr class="my-2">
                <p class="text-center text-muted small mb-0">
                    This is your official receipt. Please keep for your records.
                </p>
            `;

            const modal = new bootstrap.Modal(document.getElementById('receiptModal'));

            // Reload page after modal closes to refresh the balance
            document.getElementById('receiptModal')
                .addEventListener('hidden.bs.modal', () => location.reload(), { once: true });

            modal.show();
        }

        function recordPayment() {
            const form = document.getElementById('paymentForm');
            const data = new FormData(form);

            fetch('ajax_cashier_record_payment.php', {
                method: 'POST',
                body: data
            })
            .then(r => r.json())
            .then(res => {
                if (res.status === 'success') {
                    res.full_name   = form.dataset.studentName;
                    res.student_id  = form.dataset.studentId;
                    res.school_year = form.dataset.schoolYear;
                    res.semester    = form.dataset.semester;
                    openReceiptModal(res);
                } else {
                    alert('Error: ' + (res.message || 'Unknown error'));
                }
            })
            .catch(() => alert('Request failed. Please try again.'));
        }
    </script>

    <?php
} else {
    echo "<div class='alert alert-warning'>Invalid Request</div>";
}
?>