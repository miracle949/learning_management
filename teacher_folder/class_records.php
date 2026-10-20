<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Class Records</title>
    <link rel="stylesheet" href="../css_folder/records.css">
    <link rel="stylesheet" href="../css_folder/components.css">
    <link rel="stylesheet" href="../bootstrap_folder/css/bootstrap.min.css">
    <link rel="stylesheet" href="../font-awesome-icon/css/all.min.css">
    <style>
        /* .rightbar {
            width: 100%;
            margin-left: 0;
            padding: 1.8rem;
            background-image: radial-gradient(circle at 15% 0%, rgba(0, 119, 204, 0.06), transparent 45%), radial-gradient(circle at 100% 30%, rgba(85, 51, 204, 0.06), transparent 40%), repeating-linear-gradient(0deg, rgba(0, 100, 200, 0.035) 0px, rgba(0, 100, 200, 0.035) 1px, transparent 1px, transparent 42px), repeating-linear-gradient(90deg, rgba(0, 100, 200, 0.035) 0px, rgba(0, 100, 200, 0.035) 1px, transparent 1px, transparent 42px);
        } */

        .container-fluid .rightbar {
            width: calc(100% - 248px);
            height: 100vh;
            overflow-y: auto;
            /* margin-top: 68px; */
            /* overflow-y: auto; */
            margin-left: 248px;
            background-image: radial-gradient(circle at 15% 0%, rgba(0, 119, 204, 0.06), transparent 45%), radial-gradient(circle at 100% 30%, rgba(85, 51, 204, 0.06), transparent 40%), repeating-linear-gradient(0deg, rgba(0, 100, 200, 0.035) 0px, rgba(0, 100, 200, 0.035) 1px, transparent 1px, transparent 42px), repeating-linear-gradient(90deg, rgba(0, 100, 200, 0.035) 0px, rgba(0, 100, 200, 0.035) 1px, transparent 1px, transparent 42px);
            /* border-left: 1px solid rgba(0, 0, 0, 0.1); */
            /* background-color: #F7F9F8; */
            padding: 1.8rem;
        }

        /* .rec-back {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 13.5px;
            font-weight: 500;
            color: var(--text-dim);
            text-decoration: none;
            margin-bottom: 1.2rem;
        } */

        .rec-back {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 13.5px;
            font-weight: 500;
            /* color: var(--text-dim); */
            color: #ffffff;
            font-weight: 600;
            text-decoration: none;
            margin-bottom: 1.5rem;
            padding: 10px 20px;
            border-radius: 10px;
            background-color: var(--neon-cyan);
        }

        .rec-back .fa {
            font-size: 11px;
        }

        .rec-head {
            /* margin-bottom: 1rem; */
            /* margin: 1rem 0 1rem; */
            margin: 0 0 1rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .rec-head h3 {
            font-family: "Orbitron", sans-serif;
            font-size: 22px;
            font-weight: 800;
            margin: 0;
        }

        .rec-head p {
            color: var(--text-dim);
            font-size: 13.5px;
            margin: 4px 0 0;
        }

        .rec-wrap {
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 20px;
            overflow: auto;
            max-height: 75vh;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.06), 0 1px 2px rgba(0, 0, 0, 0.04);
        }

        table.rec-table {
            border-collapse: separate;
            border-spacing: 0;
            width: max-content;
            /* only as wide as its columns, never stretched */
            min-width: 0;
        }

        /* every classwork column has the same fixed width */
        .rec-table th:not(.col-name),
        .rec-table td:not(.col-name) {
            width: 190px;
            min-width: 190px;
            max-width: 190px;
        }

        .rec-table th,
        .rec-table td {
            padding: 12px 14px;
            font-size: 13px;
            text-align: center;
            border-bottom: 1px solid #eef0f3;
            border-right: 1px solid #f3f4f6;
            white-space: nowrap;
        }

        .rec-table thead th {
            position: sticky;
            top: 0;
            background: #f9fafb;
            z-index: 2;
            vertical-align: bottom;
        }

        /* Student names column (left) */
        .rec-table .col-name {
            position: sticky;
            left: 0;
            z-index: 1;
            background: #fff;
            text-align: left;
            width: 260px;
            min-width: 260px;
            font-weight: 600;
            color: #111827;
        }

        .rec-table thead .col-name {
            z-index: 3;
            background: #f9fafb;
        }

        .rec-type {
            font-size: 10.5px;
            font-weight: 800;
            text-transform: uppercase;
            color: #f54900;
        }

        .rec-title {
            font-size: 13px;
            font-weight: 700;
            color: #111827;
            max-width: 160px;
            margin: 0 auto;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .rec-pts {
            font-size: 11px;
            color: #9ca3af;
            font-weight: 500;
        }

        .rec-score {
            font-weight: 700;
            color: #111827;
        }

        .rec-pct {
            display: block;
            font-size: 11px;
            color: #16a34a;
            font-weight: 600;
        }

        .rec-pct.low {
            color: #dc2626;
        }

        .chip {
            font-size: 11px;
            font-weight: 700;
            padding: 2px 9px;
            border-radius: 20px;
        }

        .chip.pending {
            background: #fef3c7;
            color: #b45309;
        }

        .chip.missing {
            color: #d1d5db;
            font-weight: 500;
        }

        .rec-total {
            background: #f0f9ff;
            font-weight: 800;
        }

        .rec-avatar {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 28px;
            height: 28px;
            border-radius: 50%;
            background: #dbeafe;
            color: #1d4ed8;
            font-size: 11px;
            font-weight: 800;
            margin-right: 8px;
        }

        .navbar-bread {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }

        .navbar-bread .welcome-nav-acc {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .bread-crambs {
            /* margin: 0 0 21px; */
            color: var(--text-dim);
            font-size: 13.5px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .bread-crambs .fa {
            font-size: 9px;
        }

        .bread-crambs b {
            color: var(--text-bright);
            font-weight: 800;
            font-family: "Orbitron", sans-serif;
        }

        /* Selectable cells */
        .rec-table td.rec-cell {
            position: relative;
            cursor: pointer;
        }

        .rec-table td.rec-cell.selected {
            background: #eff6ff;
            outline: 2px solid #2563eb;
            outline-offset: -2px;
        }

        .cell-dots {
            display: none;
            position: absolute;
            right: 6px;
            top: 50%;
            transform: translateY(-50%);
            width: 24px;
            height: 24px;
            align-items: center;
            justify-content: center;
            border: none;
            border-radius: 50%;
            background: transparent;
            color: #374151;
            font-size: 13px;
            cursor: pointer;
        }

        .cell-dots:hover {
            background: #dbeafe;
        }

        .rec-cell.selected .cell-dots {
            display: flex;
        }

        /* Floating menu */
        .cell-menu {
            display: none;
            position: fixed;
            z-index: 2000;
            min-width: 190px;
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            padding: 6px 0;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.15);
        }

        .cell-menu.show {
            display: block;
        }

        .cell-menu a {
            display: block;
            padding: 9px 16px;
            font-size: 13.5px;
            color: #111827;
            text-decoration: none;
        }

        .cell-menu a:hover {
            background: #f3f4f6;
        }

        .chip.returned {
            background: #dbeafe;
            color: #1d4ed8;
        }

        /* ── Clickable student name (opens the classwork modal) ── */
        .rec-table .col-name.student-link {
            cursor: pointer;
            transition: background .12s, color .12s;
        }

        .rec-table .col-name.student-link:hover {
            background: #f0f7ff;
            color: var(--neon-cyan);
        }

        /* ── STUDENT CLASSWORK MODAL (same look as the People tab in records.php) ── */
        .cc-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, .5);
            z-index: 9999;
            align-items: center;
            justify-content: center;
        }

        .cc-overlay.open {
            display: flex;
        }

        .cc-modal {
            background: #fff;
            border-radius: 14px;
            width: 92%;
            max-width: 640px;
            max-height: 88vh;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            box-shadow: 0 8px 40px rgba(0, 0, 0, .18);
        }

        .cc-modal-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 18px 22px;
            border-bottom: 1px solid #e4e7eb;
            flex-shrink: 0;
        }

        .cc-modal-header h5 {
            font-size: 16px;
            font-weight: 800;
            color: #111827;
            margin: 0;
        }

        .cc-modal-header button {
            background: none;
            border: none;
            font-size: 18px;
            color: #9ca3af;
            cursor: pointer;
            padding: 4px 8px;
            border-radius: 8px;
        }

        .cc-modal-header button:hover {
            background: #f3f4f6;
        }

        .cc-panel {
            overflow-y: auto;
            flex: 1;
            min-height: 0;
        }

        .chip.overdue {
            background: #fee2e2;
            color: #dc2626;
        }

        @media only screen and (max-width: 1242px) {
            .container-fluid .rightbar {
                width: calc(100% - 220px);
                margin-left: 220px;
            }

        }

        @media only screen and (max-width: 1216px) {
            .container-fluid .rightbar {
                width: calc(100% - 80px);
                margin-left: 80px;
            }
        }

        @media only screen and (max-width: 1081px) {
            .container-fluid .rightbar {
                width: 100%;
                margin-left: 0px;
            }

            .bread-crambs.desktop {
                display: none;
            }

            .bread-crambs.mobile {
                display: flex;
                margin: 0 0 16px;
            }

        }

        @media only screen and (max-width: 890px) {
            /* .container-fluid .rightbar {
                padding: 1.2rem;
            } */

            /* Title and class info stack instead of squeezing side by side */
            .rec-head {
                flex-direction: column;
                align-items: flex-start;
                gap: 0.3rem;
            }

            .rec-head h3 {
                font-size: 19px;
            }

            .rec-wrap {
                border-radius: 14px;
                max-height: 70vh;
            }

            /* Narrower columns so more of the table fits on screen */
            .rec-table .col-name {
                width: 170px;
                min-width: 170px;
                max-width: 170px;
                white-space: normal;
            }

            .rec-table th:not(.col-name),
            .rec-table td:not(.col-name) {
                width: 150px;
                min-width: 150px;
                max-width: 150px;
            }

            .rec-title {
                max-width: 130px;
            }

            .rec-avatar {
                flex-shrink: 0;
                min-width: 28px;
            }
        }

        @media only screen and (max-width: 600px) {
            .container-fluid .rightbar {
                padding: 1.5rem;
            }
        }

        @media only screen and (max-width: 576px) {

            .rec-head h3 {
                font-size: 17px;
            }

            .rec-back {
                padding: 9px 16px;
                margin-bottom: 1rem;
            }

            /* Hide the avatar so the sticky name column stays small */
            .rec-avatar {
                display: none;
            }

            .rec-table .col-name {
                width: 120px;
                min-width: 120px;
                max-width: 120px;
                padding: 12px 10px;
            }

            .rec-table th:not(.col-name),
            .rec-table td:not(.col-name) {
                width: 130px;
                min-width: 130px;
                max-width: 130px;
            }

            .rec-title {
                max-width: 110px;
            }

            .cc-modal {
                width: 96%;
                max-height: 92vh;
            }
        }
    </style>
</head>

<body>
    <div class="container-fluid p-0">

        <?php include("sidebar.php"); ?>
        <?php include("../teacher_folder/teacher_offcanvas.php"); ?>

        <div class="rightbar">
            <div class="navbar-bread">
                <div class="burger-notification">
                    <?php include("../components/burder-button.php"); ?>
                </div>
                <div class="bread-crambs desktop">
                    Dashboard
                    <i class="fa fa-chevron-right"></i>
                    Manage
                    <i class="fa fa-chevron-right"></i>
                    Classworks
                    <i class="fa fa-chevron-right"></i>
                    <b>Manage</b>
                </div>

                <div class="welcome-nav-acc">
                    <?php include("../components/navbar2.php"); ?>
                </div>
            </div>

            <div class="bread-crambs mobile">
                Dashboard
                <i class="fa fa-chevron-right"></i>
                Manage
                <i class="fa fa-chevron-right"></i>
                Classworks
                <i class="fa fa-chevron-right"></i>
                <b>Manage</b>
            </div>

            <a class="rec-back"
                href="/learning_management/public/?url=teacher_class&id=<?= $subject_id ?>&grade_id=<?= $grade_level_id ?>&section_id=<?= $section_id ?>#classwork">
                <i class="fa fa-chevron-left"></i>
                Back to Classwork
            </a>

            <div class="rec-head">
                <h3>
                    <?= htmlspecialchars($classInfo['subject_name'] ?? 'Class') ?> — Records
                </h3>
                <p>
                    <?= htmlspecialchars($classInfo['grade'] ?? '') ?>
                    <?= !empty($classInfo['section']) ? ' · ' . htmlspecialchars($classInfo['section']) : '' ?>
                    ·
                    <?= count($students) ?> students ·
                    <?= count($assignments) ?> classworks
                </p>
            </div>

            <?php if (empty($students) || empty($assignments)): ?>
                <div class="empty-state" style="text-align:center;padding:3rem 1rem;color:#9ca3af;">
                    <i class="fa fa-table-list" style="font-size:36px;opacity:.2;display:block;margin-bottom:1rem;"></i>
                    <p>No
                        <?= empty($assignments) ? 'classworks created' : 'students enrolled' ?> yet.
                    </p>
                </div>
            <?php else: ?>
                <div class="rec-wrap">
                    <table class="rec-table">
                        <thead>
                            <tr>
                                <th class="col-name">Student</th>
                                <?php foreach ($assignments as $a):
                                    $t = ($a['type'] ?? '') === 'Performance' ? 'Performance Task' : ($a['type'] ?? 'Classwork');
                                    ?>
                                    <th>
                                        <div class="rec-type">
                                            <?= htmlspecialchars($t) ?>
                                        </div>
                                        <div class="rec-title" title="<?= htmlspecialchars($a['title']) ?>">
                                            <?= htmlspecialchars($a['title']) ?>
                                        </div>
                                        <div class="rec-pts">
                                            <?= (int) $a['points'] ?> pts
                                        </div>
                                    </th>
                                <?php endforeach; ?>
                                <!-- <th class="rec-total">Total</th> -->
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($students as $stu):
                                $sid = (int) $stu['student_id'];
                                $earnedSum = 0;
                                $possibleSum = 0;
                                $parts = preg_split('/\s+/', trim($stu['name']));
                                $ini = strtoupper(substr($parts[0], 0, 1) . (count($parts) > 1 ? substr(end($parts), 0, 1) : ''));
                                ?>
                                <tr>
                                    <td class="col-name student-link" title="View all works" data-student-id="<?= $sid ?>"
                                        data-display-name="<?= htmlspecialchars($stu['name'], ENT_QUOTES) ?>"
                                        data-section-label="<?= htmlspecialchars($classInfo['section'] ?? '', ENT_QUOTES) ?>">
                                        <span class="rec-avatar">
                                            <?= $ini ?>
                                        </span>
                                        <?= htmlspecialchars($stu['name']) ?>
                                    </td>

                                    <?php foreach ($assignments as $a):
                                        $aid = (int) $a['id'];
                                        $max = (int) $a['points'];
                                        $sub = $scores[$sid][$aid] ?? null;

                                        $dueTs = !empty($a['due_date'])
                                            ? strtotime($a['due_date'] . ' ' . ($a['due_time'] ?: '23:59:00'))
                                            : null;
                                        $isOverdue = $dueTs !== null && $dueTs < time();

                                        ?>
                                        <td class="<?= $sub !== null ? 'rec-cell' : '' ?>" data-assignment="<?= $aid ?>"
                                            data-student="<?= $sid ?>"
                                            data-type="<?= htmlspecialchars(strtolower($a['type'] ?? '')) ?>">
                                            <?php if ($sub !== null): ?>
                                                <button type="button" class="cell-dots" title="Options">
                                                    <i class="fa fa-ellipsis-vertical"></i>
                                                </button>
                                            <?php endif; ?>
                                            <?php if ($sub === null): ?>
                                                <?php if ($isOverdue): ?>
                                                    <span class="chip overdue">Missing</span>
                                                <?php else: ?>
                                                    <span class="chip missing">—</span>
                                                <?php endif; ?>
                                            <?php elseif ($sub['points_earned'] === null): ?>
                                                <?php if (!empty($sub['returned_at'])): ?>
                                                    <span class="chip returned"><i class="fa fa-rotate-left"></i> Returned</span>
                                                <?php else: ?>
                                                    <span class="chip pending">Pending</span>
                                                <?php endif; ?>
                                            <?php else:
                                                $earned = (float) $sub['points_earned'];
                                                $pct = $max > 0 ? round($earned / $max * 100) : 0;
                                                $earnedSum += $earned;
                                                $possibleSum += $max;
                                                ?>
                                                <span class="rec-score">
                                                    <?= rtrim(rtrim(number_format($earned, 2), '0'), '.') ?> / <?= $max ?>
                                                </span>
                                                <span class="rec-pct <?= $pct < 75 ? 'low' : '' ?>">
                                                    <?= $pct ?>%
                                                </span>
                                                <?php if (!empty($sub['returned_at'])): ?>
                                                    <span class="chip returned">Returned</span>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        </td>
                                    <?php endforeach; ?>

                                    <!-- <td class="rec-total">
                                        <?php if ($possibleSum > 0):
                                            $totalPct = round($earnedSum / $possibleSum * 100); ?>
                                            <span class="rec-score">
                                                <?= rtrim(rtrim(number_format($earnedSum, 2), '0'), '.') ?> /
                                                <?= $possibleSum ?>
                                            </span>
                                            <span class="rec-pct <?= $totalPct < 75 ? 'low' : '' ?>">
                                                <?= $totalPct ?>%
                                            </span>
                                        <?php else: ?>
                                            <span class="chip missing">—</span>
                                        <?php endif; ?>
                                    </td> -->
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
<div class="cell-menu" id="cellMenu">
    <a href="#" id="openWorkLink">Open student work</a>
</div>

<!-- STUDENT CLASSWORK MODAL (same as the People tab in records.php) -->
<div id="studentWorkOverlay" class="cc-overlay" onclick="if(event.target===this) closeStudentWork()">
    <div class="cc-modal" style="max-width:640px;" onclick="event.stopPropagation()">
        <div class="cc-modal-header">
            <div>
                <h5 id="scName">Student</h5>
                <p id="scSection" style="font-size:12px;color:#6b7280;margin:2px 0 0;"></p>
            </div>
            <button type="button" onclick="closeStudentWork()">✕</button>
        </div>
        <div class="cc-panel active" style="padding-top:1rem;">
            <div class="sc-sum" id="scSummary"></div>
            <div class="sc-body" id="scList"></div>
        </div>
    </div>
</div>

<script>
    (function () {
        const SC_SUBJECT_ID = <?= (int) $subject_id ?>;
        const SC_SECTION_ID = <?= (int) $section_id ?>;

        const scEsc = s => String(s ?? '').replace(/[&<>"']/g, c =>
            ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

        const SC_LABEL = { graded: 'Graded', submitted: 'Submitted', pending: 'Pending', missing: 'Missing', returned: 'Returned' };

        window.closeStudentWork = function () {
            document.getElementById('studentWorkOverlay').classList.remove('open');
            document.body.style.overflow = '';
        };

        document.addEventListener('keydown', e => { if (e.key === 'Escape') closeStudentWork(); });

        // Click a student's name in the records table
        document.addEventListener('click', function (e) {
            const cell = e.target.closest('td.student-link');
            if (!cell) return;
            openStudentWork(cell.dataset.studentId, cell.dataset.displayName, cell.dataset.sectionLabel);
        });

        function openStudentWork(studentId, name, sectionLabel) {
            const list = document.getElementById('scList');
            const sum = document.getElementById('scSummary');
            document.getElementById('scName').textContent = name;
            document.getElementById('scSection').textContent = sectionLabel || '';
            sum.innerHTML = '';
            list.innerHTML = '<div class="sc-state"><i class="fa fa-spinner fa-spin"></i> Loading…</div>';

            document.getElementById('studentWorkOverlay').classList.add('open');
            document.body.style.overflow = 'hidden';

            const url = '/learning_management/public/?url=student_classwork_summary'
                + '&student_id=' + encodeURIComponent(studentId || 0)
                + '&name=' + encodeURIComponent(name)
                + '&subject_id=' + SC_SUBJECT_ID
                + '&section_id=' + SC_SECTION_ID;

            fetch(url, { cache: 'no-store' })
                .then(r => r.json())
                .then(d => {
                    if (!d.success) {
                        list.innerHTML = '<div class="sc-state">' + scEsc(d.message || 'Could not load.') + '</div>';
                        return;
                    }

                    sum.innerHTML =
                        '<div class="sc-sum-box"><b>' + d.done + ' / ' + d.total + '</b><span>Completed</span></div>' +
                        '<div class="sc-sum-box"><b>' + (d.average === null ? '—' : d.average + '%') + '</b><span>Average score</span></div>';

                    if (!d.items.length) {
                        list.innerHTML = '<div class="sc-state">No classwork in this class yet.</div>';
                        return;
                    }

                    list.innerHTML = d.items.map(it => {
                        const score = it.score === null ? '—' : it.score + ' / ' + it.max;
                        const meta = [
                            it.due ? 'Due ' + it.due : null,
                            it.submitted ? 'Turned in: ' + it.submitted : null
                        ].filter(Boolean).map(scEsc).join(' · ');
                        return '<div class="sc-row">' +
                            '<div class="sc-info">' +
                            '<div class="sc-type">' + scEsc(it.type) + '</div>' +
                            '<div class="sc-title">' + scEsc(it.title) + '</div>' +
                            '<div class="sc-meta">' + meta + '</div>' +
                            '</div>' +
                            '<div class="sc-score">' + score + '</div>' +
                            '<span class="sc-chip ' + scEsc(it.status) + '">' + scEsc(SC_LABEL[it.status] || it.status) + '</span>' +
                            '</div>';
                    }).join('');
                })
                .catch(() => {
                    list.innerHTML = '<div class="sc-state">Network problem. Please try again.</div>';
                });
        }
    })();
</script>

<script>
    (function () {
        const subjectId = <?= (int) $subject_id ?>;
        const gradeId = <?= (int) $grade_level_id ?>;
        const sectionId = <?= (int) $section_id ?>;
        const menu = document.getElementById('cellMenu');
        const openLink = document.getElementById('openWorkLink');
        let selected = null;

        function closeMenu() { menu.classList.remove('show'); }

        function clearSelection() {
            if (selected) selected.classList.remove('selected');
            selected = null;
        }

        document.addEventListener('click', function (e) {
            const dots = e.target.closest('.cell-dots');
            const cell = e.target.closest('td.rec-cell');

            // Clicked the 3 dots -> open menu
            if (dots && cell) {
                e.stopPropagation();
                const type = (cell.dataset.type || '').toLowerCase();
                const isQuiz = (type === 'quiz' || type === 'exam');

                // Quiz/Exam -> student_works (results page), everything else -> works (grading page)
                openLink.href = '/learning_management/public/?url=' + (isQuiz ? 'student_works' : 'works')
                    + '&assignment_id=' + cell.dataset.assignment
                    + '&subject_id=' + subjectId
                    + '&grade_id=' + gradeId
                    + '&section_id=' + sectionId
                    + '&student_id=' + cell.dataset.student
                    + '&from=records';

                const r = dots.getBoundingClientRect();
                menu.style.top = (r.bottom + 4) + 'px';
                menu.style.left = Math.max(8, r.right - 190) + 'px';
                menu.classList.add('show');
                return;
            }

            // Clicked a cell -> select it
            if (cell) {
                closeMenu();
                if (selected && selected !== cell) selected.classList.remove('selected');
                cell.classList.add('selected');
                selected = cell;
                return;
            }

            // Clicked the menu itself -> let the link work
            if (e.target.closest('#cellMenu')) return;

            // Clicked elsewhere -> deselect
            closeMenu();
            clearSelection();
        });

        document.querySelector('.rec-wrap')?.addEventListener('scroll', closeMenu);
        document.querySelector('.rightbar')?.addEventListener('scroll', closeMenu);
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') { closeMenu(); clearSelection(); }
        });
    })();
</script>

</html>