<?php
require_once 'config.php';

$students = $pdo->query("
    SELECT s.student_id, s.full_name, s.email, c.course_code, c.course_name, se.status
    FROM students s
    LEFT JOIN student_enrollments se ON s.student_id = se.student_id
    LEFT JOIN courses c ON se.course_id = c.course_id
    ORDER BY s.full_name
")->fetchAll();

$avatar_colors = [
    ['bg' => '#eeedfe', 'color' => '#3c3489'],
    ['bg' => '#e1f5ee', 'color' => '#0f6e56'],
    ['bg' => '#faeeda', 'color' => '#633806'],
    ['bg' => '#e6f1fb', 'color' => '#185fa5'],
    ['bg' => '#fbeaf0', 'color' => '#72243e'],
];
?>

<style>
.st-wrap { font-family: 'DM Sans', sans-serif; }

.st-toolbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 16px;
    gap: 12px;
    flex-wrap: wrap;
}

.st-search {
    position: relative;
    flex: 1;
    max-width: 320px;
}

.st-search svg {
    position: absolute;
    left: 11px;
    top: 50%;
    transform: translateY(-50%);
    pointer-events: none;
    color: #aab0c5;
}

.st-search input {
    width: 100%;
    height: 38px;
    border: 1.5px solid #e2e7f3;
    border-radius: 9px;
    padding: 0 12px 0 36px;
    font-size: 13px;
    font-family: 'DM Sans', sans-serif;
    color: #0d1b3e;
    background: #fff;
    outline: none;
    transition: border-color .15s, box-shadow .15s;
}

.st-search input:focus {
    border-color: #4f8ef7;
    box-shadow: 0 0 0 3px rgba(79,142,247,.1);
}

.st-search input::placeholder { color: #b0b8d0; }

.st-count {
    font-size: 12px;
    color: #6b7a9b;
    white-space: nowrap;
}

.st-count strong { color: #0d1b3e; }

.st-table-wrap {
    overflow-x: auto;
    border-radius: 10px;
    border: 1px solid #e2e7f3;
}

.st-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 13px;
}

.st-table thead tr {
    background: #f8f9fd;
    border-bottom: 1.5px solid #e2e7f3;
}

.st-table thead th {
    padding: 11px 16px;
    font-size: 10px;
    font-weight: 500;
    letter-spacing: .1em;
    text-transform: uppercase;
    color: #6b7a9b;
    white-space: nowrap;
    text-align: left;
}

.st-table tbody tr {
    border-bottom: 1px solid #f0f2fa;
    transition: background .12s;
}

.st-table tbody tr:last-child { border-bottom: none; }
.st-table tbody tr:hover { background: #f8f9fd; }

.st-table tbody tr.hidden-row { display: none; }

.st-table td {
    padding: 11px 16px;
    color: #0d1b3e;
    vertical-align: middle;
}

.st-cell-student {
    display: flex;
    align-items: center;
    gap: 11px;
}

.st-avatar {
    width: 34px;
    height: 34px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 12px;
    font-weight: 500;
    flex-shrink: 0;
}

.st-full-name {
    font-weight: 500;
    font-size: 13px;
    color: #0d1b3e;
}

.st-email {
    font-size: 11px;
    color: #6b7a9b;
    margin-top: 1px;
}

.st-id-badge {
    display: inline-block;
    padding: 3px 9px;
    background: #f0f2fa;
    color: #6b7a9b;
    border-radius: 20px;
    font-size: 11px;
    font-family: monospace;
    letter-spacing: .03em;
}

.st-course-pill {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 4px 10px;
    background: #e6f1fb;
    color: #185fa5;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 500;
    white-space: nowrap;
}

.st-course-null {
    background: #f0f2fa;
    color: #aab0c5;
}

.st-status-pill {
    display: inline-block;
    padding: 3px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 500;
}

.st-status-enrolled  { background: #e1f5ee; color: #0f6e56; }
.st-status-pending   { background: #faeeda; color: #633806; }
.st-status-dropped   { background: #fbeaf0; color: #72243e; }
.st-status-default   { background: #f0f2fa; color: #6b7a9b; }

.st-empty {
    text-align: center;
    padding: 40px 0;
    color: #6b7a9b;
    font-size: 13px;
    display: none;
}

.st-empty svg { display: block; margin: 0 auto 10px; }
</style>

<div class="st-wrap">

    <div class="st-toolbar">
        <div class="st-search">
            <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <circle cx="11" cy="11" r="8"/><path stroke-linecap="round" d="M21 21l-4.35-4.35"/>
            </svg>
            <input type="text" id="st-filter" placeholder="Filter by name, ID, or course…" oninput="filterStudents()">
        </div>
        <span class="st-count">Showing <strong id="st-visible-count"><?= count($students) ?></strong> of <?= count($students) ?> students</span>
    </div>

    <div class="st-table-wrap">
        <table class="st-table" id="st-table">
            <thead>
                <tr>
                    <th>Student</th>
                    <th>Student ID</th>
                    <th>Course</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody id="st-tbody">
                <?php foreach ($students as $i => $s):
                    $ac       = $avatar_colors[$s['student_id'] % count($avatar_colors)];
                    $words    = array_filter(explode(' ', trim($s['full_name'])));
                    $initials = strtoupper(implode('', array_map(fn($w) => $w[0], array_slice($words, 0, 2))));

                    $raw_status  = strtolower(trim($s['status'] ?? ''));
                    $status_map  = [
                        'enrolled' => ['label' => 'Enrolled',  'class' => 'st-status-enrolled'],
                        'pending'  => ['label' => 'Pending',   'class' => 'st-status-pending'],
                        'dropped'  => ['label' => 'Dropped',   'class' => 'st-status-dropped'],
                    ];
                    $status_info = $status_map[$raw_status] ?? ['label' => ucfirst($s['status'] ?? 'N/A'), 'class' => 'st-status-default'];
                ?>
                <tr data-search="<?= strtolower(htmlspecialchars($s['full_name'] . ' ' . $s['student_id'] . ' ' . ($s['course_code'] ?? ''))) ?>">
                    <td>
                        <div class="st-cell-student">
                            <div class="st-avatar" style="background:<?= $ac['bg'] ?>;color:<?= $ac['color'] ?>;">
                                <?= $initials ?>
                            </div>
                            <div>
                                <div class="st-full-name"><?= htmlspecialchars($s['full_name']) ?></div>
                                <?php if (!empty($s['email'])): ?>
                                <div class="st-email"><?= htmlspecialchars($s['email']) ?></div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </td>
                    <td>
                        <span class="st-id-badge"><?= htmlspecialchars($s['student_id']) ?></span>
                    </td>
                    <td>
                        <?php if (!empty($s['course_code'])): ?>
                            <span class="st-course-pill" title="<?= htmlspecialchars($s['course_name'] ?? '') ?>">
                                <?= htmlspecialchars($s['course_code']) ?>
                            </span>
                        <?php else: ?>
                            <span class="st-course-pill st-course-null">N/A</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="st-status-pill <?= $status_info['class'] ?>">
                            <?= htmlspecialchars($status_info['label']) ?>
                        </span>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="st-empty" id="st-empty">
            <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="#aab0c5" stroke-width="1.8">
                <circle cx="11" cy="11" r="8"/><path stroke-linecap="round" d="M21 21l-4.35-4.35"/>
            </svg>
            No students match your search.
        </div>
    </div>
</div>

<script>
function filterStudents() {
    const q     = document.getElementById('st-filter').value.toLowerCase().trim();
    const rows  = document.querySelectorAll('#st-tbody tr');
    let visible = 0;

    rows.forEach(row => {
        const match = !q || row.dataset.search.includes(q);
        row.classList.toggle('hidden-row', !match);
        if (match) visible++;
    });

    document.getElementById('st-visible-count').textContent = visible;
    document.getElementById('st-empty').style.display       = visible === 0 ? 'block' : 'none';
}
</script>