<?php
require_once 'config.php';
$query = $_GET['query'] ?? '';
$stmt = $pdo->prepare("
    SELECT s.student_id, s.full_name, s.birthdate, c.course_name
    FROM students s
    LEFT JOIN student_enrollments se ON s.student_id = se.student_id
    LEFT JOIN courses c ON se.course_id = c.course_id
    WHERE s.student_id = ? OR s.full_name LIKE ?
    LIMIT 1
");
$stmt->execute([$query, "%$query%"]);
$student = $stmt->fetch();
if (!$student) {
    echo "<div class='alert alert-danger'>Student not found.</div>";
    exit;
}
?>

<!-- Grade Edit Modal -->
<div class="modal fade" id="editGradeModal" tabindex="-1" aria-labelledby="editGradeModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow-lg border-0">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="editGradeModalLabel">
                    <i class="bi bi-pencil-square me-2"></i>Edit Grade
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                    aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <p class="text-muted mb-3">
                    Editing grades for: <strong id="modal-subject-name"></strong>
                </p>
                <input type="hidden" id="modal-load-id">
                <div class="row g-3">
                    <div class="col-12 col-md-4">
                        <label class="form-label fw-semibold">Prelim Grade</label>
                        <input type="number" class="form-control" id="modal-prelim" min="0" max="100" step="0.01"
                            placeholder="0.00">
                    </div>
                    <div class="col-12 col-md-4">
                        <label class="form-label fw-semibold">Midterm Grade</label>
                        <input type="number" class="form-control" id="modal-midterm" min="0" max="100" step="0.01"
                            placeholder="0.00">
                    </div>
                    <div class="col-12 col-md-4">
                        <label class="form-label fw-semibold">Final Grade</label>
                        <input type="number" class="form-control" id="modal-final" min="0" max="100" step="0.01"
                            placeholder="0.00">
                    </div>
                </div>
                <div class="mt-3 p-3 bg-light rounded">
                    <small class="text-muted">
                        <i class="bi bi-info-circle me-1"></i>
                        Computed Grade = (Prelim × 20%) + (Midterm × 30%) + (Final × 50%)
                    </small>
                    <div class="mt-2 fw-bold text-primary" id="computed-preview"></div>
                </div>
                <div id="modal-alert" class="mt-3"></div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary px-4" id="saveGradeBtn">
                    <i class="bi bi-floppy me-1"></i> Save Changes
                </button>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header bg-primary text-white d-flex align-items-center justify-content-between">
        <h5 class="mb-0">
            <i class="bi bi-journal-text me-2"></i>
            Transcript of Records &mdash; <?= htmlspecialchars($student['full_name']) ?>
        </h5>
    </div>
    <div class="card-body">
        <p><strong>Course:</strong> <?= htmlspecialchars($student['course_name'] ?? 'N/A') ?></p>
        <div class="table-responsive">
            <table class="table table-bordered align-middle" id="grades-table">
                <thead class="table-light">
                    <tr>
                        <th>Subject Code</th>
                        <th>Subject Name</th>
                        <th>Units</th>
                        <th>Prelim</th>
                        <th>Midterm</th>
                        <th>Final</th>
                        <th>Final Grade</th>
                        <th class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $grades = $pdo->prepare("
                        SELECT subj.subject_code, subj.`DESC` AS subject_name, cs.subject_units,
                               g.load_id, g.prelim_grade, g.midterm_grade, g.final_grade,
                               sload.load_id AS sload_id
                        FROM student_subject_loads sload
                        JOIN student_enrollments se ON sload.enrollment_id = se.enrollment_id
                        JOIN course_subjects cs ON sload.course_subject_id = cs.course_subject_id
                        JOIN subjects subj ON cs.subject_id = subj.subject_id
                        LEFT JOIN student_grades g ON g.load_id = sload.load_id
                        WHERE se.student_id = ?
                        ORDER BY subj.subject_code
                    ");
                    $grades->execute([$student['student_id']]);
                    $has_grades = false;
                    while ($row = $grades->fetch()) {
                        $has_grades = true;
                        $has_any_grade = ($row['prelim_grade'] !== null || $row['midterm_grade'] !== null || $row['final_grade'] !== null);

                        $computed = 'N/A';
                        if ($row['prelim_grade'] !== null && $row['midterm_grade'] !== null && $row['final_grade'] !== null) {
                            $computed = round(
                                ($row['prelim_grade'] + $row['midterm_grade'] + $row['final_grade']) / 3,
                                2
                            );
                        }

                        $load_id = htmlspecialchars($row['sload_id']);
                        $subj_code = htmlspecialchars($row['subject_code']);
                        $subj_name = htmlspecialchars($row['subject_name']);
                        $prelim = $row['prelim_grade'] ?? null;
                        $midterm = $row['midterm_grade'] ?? null;
                        $final_g = $row['final_grade'] ?? null;

                        echo "<tr id='row-{$load_id}'>";
                        echo "  <td>{$subj_code}</td>";
                        echo "  <td>{$subj_name}</td>";
                        echo "  <td>" . htmlspecialchars($row['subject_units']) . "</td>";
                        echo "  <td class='prelim-cell'>" . ($prelim !== null ? number_format($prelim, 2) : '–') . "</td>";
                        echo "  <td class='midterm-cell'>" . ($midterm !== null ? number_format($midterm, 2) : '–') . "</td>";
                        echo "  <td class='final-cell'>" . ($final_g !== null ? number_format($final_g, 2) : '–') . "</td>";
                        echo "  <td class='computed-cell'><strong>" . ($computed !== 'N/A' ? $computed : '<span class=\'text-muted\'>N/A</span>') . "</strong></td>";

                        if ($has_any_grade) {
                            echo "  <td class='text-center'>
                                    <button class='btn btn-sm btn-outline-primary edit-grade-btn'
                                        data-load-id='{$load_id}'
                                        data-subject='" . addslashes($row['subject_name']) . "'
                                        data-prelim='" . ($prelim ?? '') . "'
                                        data-midterm='" . ($midterm ?? '') . "'
                                        data-final='" . ($final_g ?? '') . "'
                                        title='Edit grade'>
                                        <i class='bi bi-pencil'></i> Edit
                                    </button>
                                  </td>";
                        } else {
                            echo "  <td class='text-center text-muted'><small>No grade yet</small></td>";
                        }

                        echo "</tr>";
                    }
                    if (!$has_grades) {
                        echo "<tr><td colspan='8' class='text-center text-muted'>No grades recorded yet.</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>

        <div class="mt-4 text-end">
            <a href="print_transcript.php?student_id=<?= $student['student_id'] ?>" class="btn btn-success"
                target="_blank">
                <i class="bi bi-printer"></i> Print TOR (PDF View)
            </a>
        </div>
    </div>
</div>

<script>
    (function () {
        // ── EDIT BUTTON: event delegation so it works after AJAX load ──────────
        // Prevent duplicate listeners if this partial is reloaded
        if (window._torGradeListenerAttached) {
            document.removeEventListener('click', window._torGradeHandler);
        }

        window._torGradeHandler = function (e) {
            const btn = e.target.closest('.edit-grade-btn');
            if (!btn) return;

            document.getElementById('modal-load-id').value = btn.dataset.loadId;
            document.getElementById('modal-subject-name').textContent = btn.dataset.subject;
            document.getElementById('modal-prelim').value = btn.dataset.prelim;
            document.getElementById('modal-midterm').value = btn.dataset.midterm;
            document.getElementById('modal-final').value = btn.dataset.final;
            document.getElementById('modal-alert').innerHTML = '';

            updatePreview();

            // Dispose existing instance to avoid Bootstrap conflicts
            const modalEl = document.getElementById('editGradeModal');
            const existing = bootstrap.Modal.getInstance(modalEl);
            if (existing) existing.dispose();
            new bootstrap.Modal(modalEl).show();
        };

        document.addEventListener('click', window._torGradeHandler);
        window._torGradeListenerAttached = true;

        // ── LIVE PREVIEW ────────────────────────────────────────────────────────
        function updatePreview() {
            const p = parseFloat(document.getElementById('modal-prelim').value);
            const m = parseFloat(document.getElementById('modal-midterm').value);
            const f = parseFloat(document.getElementById('modal-final').value);
            const computed = ((p + m + f) / 3).toFixed(2);
            document.getElementById('computed-preview').textContent = 'Computed Grade: ' + computed;
        }

        ['modal-prelim', 'modal-midterm', 'modal-final'].forEach(id => {
            document.getElementById(id).addEventListener('input', updatePreview);
        });

        // ── SAVE BUTTON: clone to remove stale listeners from previous loads ───
        const saveBtn = document.getElementById('saveGradeBtn');
        const freshBtn = saveBtn.cloneNode(true);
        saveBtn.parentNode.replaceChild(freshBtn, saveBtn);

        freshBtn.addEventListener('click', () => {
            const loadId = document.getElementById('modal-load-id').value;
            const prelim = document.getElementById('modal-prelim').value;
            const midterm = document.getElementById('modal-midterm').value;
            const final_g = document.getElementById('modal-final').value;
            const alertEl = document.getElementById('modal-alert');

            if (prelim === '' || midterm === '' || final_g === '') {
                alertEl.innerHTML = `<div class="alert alert-warning mb-0">Please fill in all three grade fields.</div>`;
                return;
            }
            if ([prelim, midterm, final_g].some(v => parseFloat(v) < 0 || parseFloat(v) > 100)) {
                alertEl.innerHTML = `<div class="alert alert-warning mb-0">Grades must be between 0 and 100.</div>`;
                return;
            }

            freshBtn.disabled = true;
            freshBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Saving…';

            fetch('update_grade.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({ load_id: loadId, prelim, midterm, final: final_g })
            })
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        // Update the row in-place — no page reload needed
                        const row = document.getElementById('row-' + loadId);
                        if (row) {
                            row.querySelector('.prelim-cell').textContent = parseFloat(prelim).toFixed(2);
                            row.querySelector('.midterm-cell').textContent = parseFloat(midterm).toFixed(2);
                            row.querySelector('.final-cell').textContent = parseFloat(final_g).toFixed(2);
                            const computed = ((parseFloat(prelim) + parseFloat(midterm) + parseFloat(final_g)) / 3).toFixed(2);
                            row.querySelector('.computed-cell').innerHTML = `<strong>${computed}</strong>`;
                            const editBtn = row.querySelector('.edit-grade-btn');
                            if (editBtn) {
                                editBtn.dataset.prelim = prelim;
                                editBtn.dataset.midterm = midterm;
                                editBtn.dataset.final = final_g;
                            }
                        }
                        alertEl.innerHTML = `<div class="alert alert-success mb-0"><i class="bi bi-check-circle me-1"></i>Grade updated successfully.</div>`;
                        setTimeout(() => {
                            const instance = bootstrap.Modal.getInstance(document.getElementById('editGradeModal'));
                            if (instance) instance.hide();
                        }, 1200);
                    } else {
                        alertEl.innerHTML = `<div class="alert alert-danger mb-0">${data.message ?? 'Failed to update grade.'}</div>`;
                    }
                })
                .catch(() => {
                    alertEl.innerHTML = `<div class="alert alert-danger mb-0">Network error. Please try again.</div>`;
                })
                .finally(() => {
                    freshBtn.disabled = false;
                    freshBtn.innerHTML = '<i class="bi bi-floppy me-1"></i> Save Changes';
                });
        });
    })();
</script>