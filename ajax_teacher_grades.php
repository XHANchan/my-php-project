<?php
require_once 'config.php';

$teacher_id = $_SESSION['linked_id'] ?? 0;
if (!$teacher_id) {
    echo "<div class='alert alert-danger'>Session expired.</div>";
    exit;
}

$sy = trim($_GET['sy'] ?? '');
$sem = trim($_GET['sem'] ?? '');
$assignment_id = (int) ($_GET['assignment_id'] ?? 0);

$where = "WHERE ta.teacher_id = ?";
$params = [$teacher_id];
if ($sy) {
    $where .= " AND ta.school_year = ?";
    $params[] = $sy;
}
if ($sem) {
    $where .= " AND ta.semester = ?";
    $params[] = $sem;
}
if ($assignment_id) {
    $where .= " AND ta.assignment_id = ?";
    $params[] = $assignment_id;
}

$stmt = $pdo->prepare("
    SELECT sload.load_id, s.student_id, s.full_name, c.course_code,
           sub.subject_code, sub.DESC AS subject_name,
           g.prelim_grade,
           g.midterm_grade,
           g.final_grade,
           g.average_grade,
           g.remarks
    FROM teacher_assignments ta
    JOIN subjects sub ON ta.subject_id = sub.subject_id
    JOIN course_subjects cs ON cs.subject_id = ta.subject_id
    JOIN student_subject_loads sload
        ON  sload.course_subject_id = cs.course_subject_id
        AND sload.school_year = ta.school_year
        AND sload.semester    = ta.semester
    JOIN student_enrollments se ON sload.enrollment_id = se.enrollment_id
    JOIN students s ON se.student_id = s.student_id
    JOIN courses c  ON se.course_id  = c.course_id
    LEFT JOIN student_grades g ON g.load_id = sload.load_id
    $where
    ORDER BY sub.subject_code, s.full_name
");
$stmt->execute($params);
$records = $stmt->fetchAll();

// Deduplicate: one row per unique student per subject
$grouped = [];
foreach ($records as $row) {
    $subjectKey = $row['subject_code'] . '|' . $row['subject_name'];
    $studentKey = $row['student_id']; // unique per student — kills all dupes
    if (!isset($grouped[$subjectKey][$studentKey])) {
        $grouped[$subjectKey][$studentKey] = $row;
    }
}

function gradeVal($val)
{
    if ($val === null)
        return '';
    if ((float) $val == 0)
        return '';
    return $val;
}
?>

<div class="alert alert-info">
    <strong>Note:</strong> Fill in Prelim, Midterm, and Final grades. Click <strong>Compute</strong> to preview Average
    and Remarks, then <strong>Save</strong> to store everything.
</div>

<?php foreach ($grouped as $key => $studentsMap):
    [$subj_code, $subj_name] = explode('|', $key);
    $students = array_values($studentsMap);
    ?>

    <h5 class="mt-4"><?= htmlspecialchars($subj_code) ?> — <?= htmlspecialchars($subj_name) ?></h5>

    <table class="table table-bordered table-hover">
        <thead class="table-light">
            <tr>
                <th>#</th>
                <th>Student Name</th>
                <th>Student ID</th>
                <th class="text-center">Prelim</th>
                <th class="text-center">Midterm</th>
                <th class="text-center">Final</th>
                <th class="text-center">Average</th>
                <th class="text-center">Remarks</th>
                <th class="text-center">Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($students as $i => $row):
                $prelim = gradeVal($row['prelim_grade']);
                $midterm = gradeVal($row['midterm_grade']);
                $final = gradeVal($row['final_grade']);
                $hasAvg = ($row['average_grade'] !== null && (float) $row['average_grade'] > 0);
                $remark = ($hasAvg && !empty($row['remarks'])) ? strtoupper($row['remarks']) : '';
                $lid = (int) $row['load_id'];
                ?>
                <tr id="row-<?= $lid ?>">
                    <td><?= $i + 1 ?></td>
                    <td><?= htmlspecialchars($row['full_name']) ?></td>
                    <td><?= htmlspecialchars($row['student_id']) ?></td>
                    <td class="text-center">
                        <input type="number" step="0.01" min="0" max="100" id="prelim-<?= $lid ?>"
                            value="<?= htmlspecialchars($prelim) ?>">
                    </td>
                    <td class="text-center">
                        <input type="number" step="0.01" min="0" max="100" id="midterm-<?= $lid ?>"
                            value="<?= htmlspecialchars($midterm) ?>">
                    </td>
                    <td class="text-center">
                        <input type="number" step="0.01" min="0" max="100" id="final-<?= $lid ?>"
                            value="<?= htmlspecialchars($final) ?>">
                    </td>
                    <td class="text-center fw-bold" id="avg-<?= $lid ?>">
                        <?= $hasAvg ? number_format((float) $row['average_grade'], 2) : '—' ?>
                    </td>
                    <td class="text-center fw-bold" id="rmk-<?= $lid ?>"
                        style="color:<?= $remark === 'PASSED' ? 'green' : ($remark === 'FAILED' ? 'red' : 'inherit') ?>">
                        <?= $remark !== '' ? $remark : '—' ?>
                    </td>
                    <td class="text-center">

                        <!-- COMPUTE BUTTON -->
                        <button class="btn btn-sm btn-primary" onclick="
                            (function(){
                                var lid = <?= $lid ?>;
                                var p = document.getElementById('prelim-'  + lid).value.trim();
                                var m = document.getElementById('midterm-' + lid).value.trim();
                                var f = document.getElementById('final-'   + lid).value.trim();
                                if(p===''||m===''||f===''){
                                    alert('Please fill in all three grades first.');
                                    return;
                                }
                                var avg    = (parseFloat(p) + parseFloat(m) + parseFloat(f)) / 3;
                                var passed = avg >= 75;
                                document.getElementById('avg-' + lid).textContent = avg.toFixed(2);
                                var r = document.getElementById('rmk-' + lid);
                                r.textContent = passed ? 'PASSED' : 'FAILED';
                                r.style.color = passed ? 'green' : 'red';
                            })();
                        ">Compute</button>

                        <!-- SAVE BUTTON -->
                        <button class="btn btn-sm btn-success" id="savebtn-<?= $lid ?>" onclick="
                            (function(){
                                var lid  = <?= $lid ?>;
                                var p    = document.getElementById('prelim-'  + lid).value.trim();
                                var m    = document.getElementById('midterm-' + lid).value.trim();
                                var f    = document.getElementById('final-'   + lid).value.trim();
                                var btn  = document.getElementById('savebtn-' + lid);

                                if(p===''||m===''||f===''){
                                    alert('Please fill in all three grades before saving.');
                                    return;
                                }

                                btn.disabled = true;
                                btn.textContent = 'Saving...';

                                fetch('ajax_save_grade.php', {
                                    method: 'POST',
                                    headers: {'Content-Type': 'application/json'},
                                    body: JSON.stringify({
                                        load_id: lid,
                                        prelim:  p,
                                        midterm: m,
                                        final:   f
                                    })
                                })
                                .then(function(res){ return res.json(); })
                                .then(function(res){
                                    if(res.status === 'success'){
                                        if(res.average){
                                            document.getElementById('avg-' + lid).textContent = res.average;
                                            var r = document.getElementById('rmk-' + lid);
                                            r.textContent = res.remarks;
                                            r.style.color = res.remarks === 'PASSED' ? 'green' : 'red';
                                        }
                                        btn.textContent = 'Saved!';
                                        btn.classList.replace('btn-success','btn-secondary');
                                        setTimeout(function(){
                                            btn.textContent = 'Save';
                                            btn.classList.replace('btn-secondary','btn-success');
                                            btn.disabled = false;
                                        }, 2000);
                                    } else {
                                        alert('Error: ' + res.message);
                                        btn.textContent = 'Save';
                                        btn.disabled = false;
                                    }
                                })
                                .catch(function(){
                                    alert('Network error. Please try again.');
                                    btn.textContent = 'Save';
                                    btn.disabled = false;
                                });
                            })();
                        ">Save</button>

                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endforeach; ?>