<?php
// If the page was opened without its data, load it through the controller.
if (!isset($classes)) {
    if (!class_exists('TeacherController')) {
        require_once "../app/controllers/TeacherController.php"; // adjust to your real path
    }
    (new TeacherController())->teacher_reports();
    exit;
}

// Text shown in the PDF header: which dates / class the report covers
$fmtDate = fn($d) => $d ? date('F j, Y', strtotime($d)) : '';
if ($period === 'monthly') {
    $coverage = 'Monthly Report · ' . ($dateFrom ? $fmtDate($dateFrom) : 'Start') . ' to ' . ($dateTo ? $fmtDate($dateTo) : 'Latest');
} else {
    $coverage = 'Daily Report · ' . ($date ? $fmtDate($date) : 'All dates');
}
$classLabel = 'All my classes';
foreach ($classOptions as $co) {
    if ((int) $co['subject_id'] . '-' . (int) $co['section_id'] === $classKey) {
        $classLabel = $co['grade_name'] . ' - ' . $co['section_name'] . ' · ' . $co['subject_name'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports</title>
    <link rel="stylesheet" href="../css_folder/reports.css">
    <link rel="stylesheet" href="../css_folder/components.css">
    <link rel="stylesheet" href="../bootstrap_folder/css/bootstrap.min.css">
    <link rel="stylesheet" href="../font-awesome-icon/css/all.min.css">
    <style>
        .filter-card {
            overflow: visible;
        }

        .status-btn {
            cursor: pointer;
        }

        .export-hint {
            font-size: 13px;
            color: #b45309;
            margin: -6px 0 14px;
            min-height: 18px;
        }
    </style>
</head>

<body>
    <div class="container-fluid p-0">
        <?php include("../teacher_folder/sidebar.php"); ?>
        <?php include("../teacher_folder/teacher_offcanvas.php"); ?>

        <div class="rightbar">

            <!-- ===== Page Header ===== -->
            <div class="reports-header">
                <div class="welcome-nav-text">
                    <div class="burger-notification">
                        <?php include("../components/burder-button.php"); ?>
                    </div>
                    <div class="welcome-nav-text-sub">
                        <h2>Reports</h2>
                        <p class="text-muted mb-0">Student progress, one table for each of your classes</p>
                    </div>
                </div>

                <div class="welcome-nav-acc">
                    <?php include("../components/navbar2.php"); ?>
                </div>

            </div>

            <!-- ===== Daily / Monthly Tabs ===== -->
            <ul class="nav report-tabs">
                <li class="nav-item">
                    <a class="nav-link <?= $period === 'daily' ? 'active' : '' ?>"
                        href="?url=teacher_reports&period=daily<?= $classKey ? '&class=' . urlencode($classKey) : '' ?>">
                        <i class="fa fa-calendar-day me-1"></i> Daily Report
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $period === 'monthly' ? 'active' : '' ?>"
                        href="?url=teacher_reports&period=monthly<?= $classKey ? '&class=' . urlencode($classKey) : '' ?>">
                        <i class="fa fa-calendar-alt me-1"></i> Monthly Report
                    </a>
                </li>
            </ul>

            <!-- ===== Filter Card ===== -->
            <form class="filter-card" method="GET" action="" id="reportsFilterForm">
                <input type="hidden" name="url" value="teacher_reports">
                <input type="hidden" name="period" value="<?= htmlspecialchars($period) ?>">

                <?php if ($period === 'monthly'): ?>
                    <div class="filter-field">
                        <label>From</label>
                        <input type="date" name="date_from" class="form-control" value="<?= htmlspecialchars($dateFrom) ?>">
                    </div>
                    <div class="filter-field">
                        <label>To</label>
                        <input type="date" name="date_to" class="form-control" value="<?= htmlspecialchars($dateTo) ?>">
                    </div>
                <?php else: ?>
                    <div class="filter-field">
                        <label>Date</label>
                        <input type="date" name="date" class="form-control" value="<?= htmlspecialchars($date) ?>">
                    </div>
                <?php endif; ?>

                <div class="filter-field">
                    <label><i class="fa fa-chalkboard me-1"></i> Class</label>
                    <select name="class" class="form-select" id="class-filter">
                        <option value="">All my classes</option>
                        <?php foreach ($classOptions as $c):
                            $val = (int) $c['subject_id'] . '-' . (int) $c['section_id']; ?>
                            <option value="<?= $val ?>" <?= $val === $classKey ? 'selected' : '' ?>>
                                <?= htmlspecialchars($c['grade_name'] . ' - ' . $c['section_name'] . ' · ' . $c['subject_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="filter-actions">
                    <div class="dropdown">
                        <button type="button" class="btn btn-primary apply-btn dropdown-toggle" id="btnReportMenu"
                            data-bs-toggle="dropdown" aria-expanded="false" style="font-size: 14px; font-weight: 600;"
                            disabled>
                            <i class="fa fa-file me-1"></i> Generate Report
                        </button>
                        <ul class="dropdown-menu">
                            <li>
                                <button type="button" class="dropdown-item" id="actGenerate">
                                    <i class="fa fa-rotate me-2"></i> Generate report
                                </button>
                            </li>
                            <li>
                                <hr class="dropdown-divider">
                            </li>
                            <li>
                                <button type="button" class="dropdown-item" id="actCsv" disabled>
                                    <i class="fa fa-file-csv me-2"></i> Export as CSV
                                </button>
                            </li>
                        </ul>
                    </div>

                    <button type="button" class="btn btn-outline-secondary apply-btn" id="btnExportPdf"
                        style="font-size: 14px; font-weight: 600;" disabled>
                        <i class="fa fa-file-pdf me-1"></i> Export PDF
                    </button>
                    <button type="button" class="btn btn-outline-danger apply-btn" id="btnResetFilter"
                        style="font-size: 14px; font-weight: 600;" disabled>
                        <i class="fa fa-rotate-left me-1"></i> Reset
                    </button>
                </div>
            </form>

            <p class="filter-note">
                <i class="fa fa-info-circle me-1"></i>
                Choose a date (or a From and To range for the monthly report) to enable Generate and Export.
                Exports always match the report shown below.
            </p>
            <p class="export-hint" id="exportHint"></p>

            <!-- ===== Quick nav: jump to a class ===== -->
            <?php if (count($classes) > 1): ?>
                <div class="quick-nav">
                    <?php foreach ($classes as $c): ?>
                        <a href="#class-<?= $c['key'] ?>" class="quick-nav-pill">
                            <?= htmlspecialchars($c['section_name'] . ' · ' . $c['subject_name']) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if (empty($classes)): ?>
                <div class="report-card">
                    <p class="text-center text-muted py-4 mb-0">You have no classes assigned yet.</p>
                </div>
            <?php endif; ?>

            <!-- ===================================================== -->
            <!-- ONE REPORT CARD + TABLE PER CLASS (subject + section) -->
            <!-- ===================================================== -->
            <?php foreach ($classes as $c):
                $tableId = 'progressTable_' . str_replace('-', '_', $c['key']);
                $count = count($c['students']);
                $fileName = 'progress_' . preg_replace('/[^a-z0-9]+/i', '_', $c['section_name'] . '_' . $c['subject_name']);
                ?>
                <div class="report-card" id="class-<?= $c['key'] ?>">
                    <div class="report-card-header">
                        <div class="report-card-left">
                            <div class="report-card-icon icon-blue"><i class="fa fa-chart-line"></i></div>
                            <div class="report-card-title">
                                <h5><?= htmlspecialchars($c['subject_name']) ?></h5>
                                <p><?= htmlspecialchars($c['grade_name'] . ' - ' . $c['section_name']) ?></p>
                            </div>
                        </div>
                        <span class="report-count"><?= $count ?> student<?= $count === 1 ? '' : 's' ?></span>
                        <!-- <button type="button" class="btn btn-sm btn-outline-secondary export-btn"
                            data-target="<?= $tableId ?>" data-name="<?= htmlspecialchars($fileName) ?>"
                            <?= $count ? '' : 'disabled' ?>>
                            <i class="fa fa-file-export me-1"></i> Export CSV
                        </button> -->
                    </div>

                    <div class="table-responsive">
                        <table class="table report-table" id="<?= $tableId ?>"
                            data-title="<?= htmlspecialchars($c['subject_name'] . ' - ' . $c['section_name']) ?>">
                            <thead>
                                <tr>
                                    <th>Student</th>
                                    <th>Lessons Completed</th>
                                    <th>Classworks Submitted</th>
                                    <th>Quizzes / Exams Taken</th>
                                    <th>Average Score</th>
                                    <th>Items Passed</th>
                                    <th>Last Activity</th>
                                    <th>Active</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!$count): ?>
                                    <tr>
                                        <td colspan="8" class="text-center text-muted py-3">
                                            No students to show for this class.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($c['students'] as $s):
                                        $avg = $s['avg_score'];
                                        if (empty($s['last_activity'])) {
                                            $statusLabel = 'No activity';
                                            $statusClass = 'pending';
                                        } elseif ($avg !== null && (float) $avg < 75) {
                                            $statusLabel = 'Needs attention';
                                            $statusClass = 'pending';
                                        } else {
                                            $statusLabel = 'On track';
                                            $statusClass = 'enrolled';
                                        }
                                        ?>
                                        <tr>
                                            <td><?= htmlspecialchars($s['student_name']) ?></td>
                                            <td><?= (int) $s['lessons_completed'] ?></td>
                                            <td><?= (int) $s['classworks_submitted'] ?> / <?= (int) $s['total_classworks'] ?></td>
                                            <td><?= (int) $s['quizzes_taken'] ?></td>
                                            <td><?= $avg !== null ? htmlspecialchars($avg) . '%' : '-' ?></td>
                                            <td><?= (int) $s['items_passed'] ?></td>
                                            <td><?= !empty($s['last_activity']) ? htmlspecialchars(date('M j, Y', strtotime($s['last_activity']))) : '-' ?>
                                            </td>
                                            <td>
                                                <button type="button" class="status-chip status-btn <?= $statusClass ?>"
                                                    title="View details" data-student="<?= (int) $s['student_id'] ?>"
                                                    data-subject="<?= (int) $s['subject_id'] ?>"
                                                    data-section="<?= (int) $s['section_id'] ?>"
                                                    data-name="<?= htmlspecialchars($s['student_name']) ?>"
                                                    data-class="<?= htmlspecialchars($c['subject_name'] . ' · ' . $c['grade_name'] . ' - ' . $c['section_name']) ?>"
                                                    data-status="<?= htmlspecialchars($statusLabel) ?>"
                                                    data-statusclass="<?= $statusClass ?>"
                                                    data-lessons="<?= (int) $s['lessons_completed'] ?>"
                                                    data-works="<?= (int) $s['classworks_submitted'] ?> / <?= (int) $s['total_classworks'] ?>"
                                                    data-quizzes="<?= (int) $s['quizzes_taken'] ?>"
                                                    data-avg="<?= $avg !== null ? htmlspecialchars($avg) . '%' : '-' ?>"
                                                    data-passed="<?= (int) $s['items_passed'] ?>"
                                                    data-last="<?= !empty($s['last_activity']) ? htmlspecialchars(date('M j, Y', strtotime($s['last_activity']))) : '-' ?>">
                                                    <i class="fa fa-eye me-1"></i> View Detail
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endforeach; ?>

        </div>
    </div>

    <!-- ===== Student detail modal ===== -->
    <div class="modal fade" id="studentDetailModal" tabindex="-1" aria-labelledby="studentDetailTitle"
        aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title mb-0" id="studentDetailTitle">Student</h5>
                        <small class="text-muted" id="studentDetailClass"></small>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="studentDetailBody"></div>
                </div>
            </div>
        </div>
    </div>



    <script defer src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script defer
        src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.8.2/jspdf.plugin.autotable.min.js"></script>

    <script defer src="../bootstrap_folder/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {

            var schoolName = 'SHS Strand';
            var generatedBy = <?= json_encode($_SESSION['name'] ?? 'Teacher') ?>;
            var coverage = <?= json_encode($coverage) ?>;
            var classLabel = <?= json_encode($classLabel) ?>;

            // ---------- STUDENT DETAIL MODAL ----------
            function esc(v) {
                var d = document.createElement('div');
                d.textContent = v == null ? '' : String(v);
                return d.innerHTML;
            }

            // "lesson #5" -> "Lesson 5"
            function prettyTitle(t) {
                var m = /^([a-z_]+) #(\d+)$/i.exec(t || '');
                if (!m) return t || '-';
                var word = m[1].replace(/_/g, ' ');
                return word.charAt(0).toUpperCase() + word.slice(1) + ' ' + m[2];
            }

            function fmtDateTime(v) {
                if (!v) return '—';
                var d = new Date(String(v).replace(' ', 'T'));
                return isNaN(d) ? v : d.toLocaleString('en-US', {
                    month: 'short', day: 'numeric', year: 'numeric',
                    hour: 'numeric', minute: '2-digit'
                });
            }

            var modalEl = document.getElementById('studentDetailModal');
            var modal = modalEl ? new bootstrap.Modal(modalEl) : null;

            function openDetail(btn) {
                var d = btn.dataset;
                document.getElementById('studentDetailTitle').textContent = d.name;
                document.getElementById('studentDetailClass').textContent = d['class'];

                var body = document.getElementById('studentDetailBody');
                body.innerHTML = '<p class="text-muted"><i class="fa fa-spinner fa-spin me-1"></i> Loading details...</p>';
                modal.show();

                var url = '?url=teacher_report_detail'
                    + '&student_id=' + encodeURIComponent(d.student)
                    + '&subject_id=' + encodeURIComponent(d.subject)
                    + '&section_id=' + encodeURIComponent(d.section);

                fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                    .then(function (r) { return r.json(); })
                    .then(function (data) {
                        if (!data.success) throw new Error(data.message || 'Could not load details.');
                        if (!data.rows.length) {
                            body.innerHTML = '<p class="text-center text-muted py-3 mb-0">No classwork or lesson activity for this student yet.</p>';
                            return;
                        }
                        var rows = data.rows.map(function (r) {
                            var has = function (v) { return v !== null && v !== ''; };
                            var score = has(r.score) ? esc(r.score) + ' / ' + esc(r.total_points) : '—';
                            var pct = has(r.percentage) ? esc(r.percentage) + '%' : '—';
                            var result = '—';
                            if (has(r.passed)) {
                                result = Number(r.passed) === 1
                                    ? '<span class="status-chip enrolled">Passed</span>'
                                    : '<span class="status-chip pending">75%</span>';
                            }
                            return '<tr><td>' + esc(r.content_type)
                                + '</td><td>' + esc(prettyTitle(r.title))
                                + '</td><td>' + esc(r.status)
                                + '</td><td>' + score
                                + '</td><td>' + pct
                                + '</td><td>' + result
                                + '</td><td>' + esc(fmtDateTime(r.last_accessed_at)) + '</td></tr>';
                        }).join('');
                        body.innerHTML = '<div class="table-responsive"><table class="table report-table">'
                            + '<thead><tr><th>Type</th><th>Title</th><th>Status</th><th>Score</th><th>%</th><th>Result</th><th>Date</th></tr></thead>'
                            + '<tbody>' + rows + '</tbody></table></div>';
                    })
                    .catch(function (err) {
                        body.innerHTML = '<p class="text-danger mb-0">' + esc(err.message) + '</p>';
                    });
            }

            document.addEventListener('click', function (e) {
                var btn = e.target.closest('.status-btn');
                if (btn && modal) openDetail(btn);
            });

            // ---------- PDF ----------
            // The status buttons are swapped for plain text so the PDF has no controls.
            function cleanTable(table) {
                var copy = table.cloneNode(true);
                copy.querySelectorAll('.status-btn').forEach(function (b) {
                    var span = document.createElement('span');
                    span.className = 'status-chip ' + (b.dataset.statusclass || 'pending');
                    span.textContent = b.dataset.status;
                    b.replaceWith(span);
                });
                return copy.outerHTML;
            }

            // Builds a clean report page and opens the browser's save dialog.
            // Choose "Save as PDF" as the destination to get the PDF file.
            function buildPdfHtml() {
                var generatedOn = new Date().toLocaleString('en-US', {
                    year: 'numeric', month: 'long', day: 'numeric', hour: 'numeric', minute: '2-digit'
                });

                var sections = '';
                document.querySelectorAll('.report-card[id^="class-"]').forEach(function (card) {
                    var table = card.querySelector('table.report-table');
                    if (!table) return;
                    var title = card.querySelector('.report-card-title h5').textContent.trim();
                    var sub = card.querySelector('.report-card-title p').textContent.trim();
                    var count = card.querySelector('.report-count').textContent.trim();
                    sections += '<section class="class-block">'
                        + '<div class="class-head"><div><h2>' + title + '</h2><p>' + sub + '</p></div>'
                        + '<span>' + count + '</span></div>'
                        + cleanTable(table) + '</section>';
                });

                return '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>' + schoolName + ' - Student Progress</title>'
                    + '<style>'
                    + '@page { size: A4 landscape; margin: 14mm; }'
                    + '* { box-sizing: border-box; }'
                    + 'body { font-family: "Segoe UI", Arial, sans-serif; color: #1a1a1a; margin: 0; }'
                    + '.head { text-align: center; border-bottom: 3px solid #1a1a1a; padding-bottom: 12px; margin-bottom: 16px; }'
                    + '.head h1 { margin: 0 0 4px; font-size: 22px; }'
                    + '.head p { margin: 2px 0; font-size: 12px; color: #444; }'
                    + '.meta { display: flex; justify-content: space-between; font-size: 12px; color: #444; margin-bottom: 18px; }'
                    + '.class-block { margin-bottom: 26px; }'
                    + '.class-head { display: flex; justify-content: space-between; align-items: baseline; border-bottom: 1px solid #ccc; padding-bottom: 5px; margin-bottom: 8px; }'
                    + '.class-head h2 { margin: 0; font-size: 15px; }'
                    + '.class-head p { margin: 2px 0 0; font-size: 12px; color: #666; }'
                    + '.class-head span { font-size: 12px; color: #666; }'
                    + 'table { width: 100%; border-collapse: collapse; font-size: 11.5px; }'
                    + 'thead { display: table-header-group; background: #f0f0f0; }'
                    + 'tr { page-break-inside: avoid; }'
                    + 'th, td { border: 1px solid #ddd; padding: 5px 7px; text-align: left; }'
                    + '.foot { margin-top: 10px; font-size: 10.5px; color: #888; text-align: center; border-top: 1px solid #ddd; padding-top: 6px; }'
                    + '</style></head><body>'
                    + '<div class="head"><h1>' + schoolName + '</h1><p>Student Progress Report</p></div>'
                    + '<div class="meta"><div><div><strong>Class:</strong> ' + classLabel + '</div>'
                    + '<div><strong>Coverage:</strong> ' + coverage + '</div></div>'
                    + '<div><div><strong>Generated on:</strong> ' + generatedOn + '</div>'
                    + '<div><strong>Generated by:</strong> ' + generatedBy + '</div></div></div>'
                    + sections
                    + '<div class="foot">This is a system-generated report from ' + schoolName + '.</div>'
                    + '</body></html>';
            }

            document.getElementById('btnExportPdf')?.addEventListener('click', function () {
                var iframe = document.getElementById('reportPrintFrame');
                if (!iframe) {
                    iframe = document.createElement('iframe');
                    iframe.id = 'reportPrintFrame';
                    iframe.style.cssText = 'position:fixed;right:0;bottom:0;width:0;height:0;border:0;';
                    document.body.appendChild(iframe);
                }
                var win = iframe.contentWindow;
                win.document.open();
                win.document.write(buildPdfHtml());
                win.document.close();
                setTimeout(function () { win.focus(); win.print(); }, 300);
            });

            // ---------- ONE SOURCE OF DATA FOR SCREEN / CSV / PDF ----------
            var period = <?= json_encode($period) ?>;
            var totalStudents = <?= (int) $totalStudents ?>;
            var applied = <?= json_encode([
                'date' => $date,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'class' => $classKey,
            ]) ?>;

        // Reads the class tables on screen, so exports can never differ from what you see
        function collectReport() {
            var out = [];
            document.querySelectorAll('.report-card[id^="class-"]').forEach(function (card) {
                var table = card.querySelector('table.report-table');
                if (!table) return;

                var headers = Array.from(table.querySelectorAll('thead th')).map(function (th) {
                    return th.textContent.replace(/\s+/g, ' ').trim();
                });
                headers.pop(); // drop the last column (the View Detail / status one)

                var rows = [];
                table.querySelectorAll('tbody tr').forEach(function (tr) {
                    var cells = tr.querySelectorAll('td');
                    if (cells.length <= headers.length) return; // "No students" row
                    rows.push(Array.from(cells).slice(0, headers.length).map(function (td) {
                        return td.textContent.replace(/\s+/g, ' ').trim();
                    }));
                });

                out.push({
                    title: card.querySelector('.report-card-title h5').textContent.trim(),
                    sub: card.querySelector('.report-card-title p').textContent.trim(),
                    count: card.querySelector('.report-count').textContent.trim(),
                    headers: headers,
                    rows: rows
                });
            });
            return out;
        }

        function generatedOnText() {
            return new Date().toLocaleString('en-US', {
                year: 'numeric', month: 'long', day: 'numeric', hour: 'numeric', minute: '2-digit'
            });
        }

        function exportFileName() {
            return 'student_progress_' + new Date().toISOString().slice(0, 10);
        }

        // ---------- CSV ----------
        function buildCSV() {
            var q = function (v) { return '"' + String(v == null ? '' : v).replace(/"/g, '""') + '"'; };
            var lines = [
                q(schoolName),
                q('Student Progress Report'),
                q('Class') + ',' + q(classLabel),
                q('Coverage') + ',' + q(coverage),
                q('Generated on') + ',' + q(generatedOnText()),
                q('Generated by') + ',' + q(generatedBy),
                ''
            ];
            collectReport().forEach(function (c) {
                lines.push(q(c.title + ' - ' + c.sub) + ',' + q(c.count));
                lines.push(c.headers.map(q).join(','));
                if (c.rows.length) {
                    c.rows.forEach(function (r) { lines.push(r.map(q).join(',')); });
                } else {
                    lines.push(q('No students to show for this class.'));
                }
                lines.push('');
            });
            return '\uFEFF' + lines.join('\r\n'); // BOM so Excel reads the special characters
        }

        function downloadFile(content, filename, mime) {
            var blob = new Blob([content], { type: mime });
            var url = URL.createObjectURL(blob);
            var link = document.createElement('a');
            link.href = url;
            link.download = filename;
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            URL.revokeObjectURL(url);
        }

        // ---------- REAL PDF (jsPDF) ----------
        function exportPdf() {
            var jsPDF = window.jspdf && window.jspdf.jsPDF;
            if (!jsPDF) {
                alert('The PDF library did not load. Check your internet connection or the script paths.');
                return;
            }

            var doc = new jsPDF({ orientation: 'landscape', unit: 'mm', format: 'a4' });
            var pageW = doc.internal.pageSize.getWidth();
            var pageH = doc.internal.pageSize.getHeight();

            // header
            doc.setFont('helvetica', 'bold');
            doc.setFontSize(18);
            doc.text(schoolName, pageW / 2, 16, { align: 'center' });
            doc.setFont('helvetica', 'normal');
            doc.setFontSize(11);
            doc.text('Student Progress Report', pageW / 2, 22, { align: 'center' });
            doc.setDrawColor(26);
            doc.setLineWidth(0.6);
            doc.line(14, 26, pageW - 14, 26);

            doc.setFontSize(9);
            doc.setTextColor(60);
            doc.text('Class: ' + classLabel, 14, 33);
            doc.text('Coverage: ' + coverage, 14, 38);
            doc.text('Generated on: ' + generatedOnText(), pageW - 14, 33, { align: 'right' });
            doc.text('Generated by: ' + generatedBy, pageW - 14, 38, { align: 'right' });

            // one table per class
            var y = 46;
            collectReport().forEach(function (c) {
                if (y > pageH - 40) { doc.addPage(); y = 16; }

                doc.setTextColor(20);
                doc.setFont('helvetica', 'bold');
                doc.setFontSize(12);
                doc.text(c.title, 14, y);
                doc.setFont('helvetica', 'normal');
                doc.setFontSize(9);
                doc.setTextColor(100);
                doc.text(c.sub, 14, y + 5);
                doc.text(c.count, pageW - 14, y, { align: 'right' });

                var last = c.headers.length - 1;
                doc.autoTable({
                    startY: y + 8,
                    head: [c.headers],
                    body: c.rows.length ? c.rows : [[{
                        content: 'No students to show for this class.',
                        colSpan: c.headers.length,
                        styles: { halign: 'center', textColor: 120 }
                    }]],
                    theme: 'grid',
                    styles: { fontSize: 9, cellPadding: 2, lineColor: [221, 221, 221], textColor: 30 },
                    headStyles: { fillColor: [240, 240, 240], textColor: 20, fontStyle: 'bold' },
                    margin: { left: 14, right: 14, bottom: 16 },
                    didParseCell: function (data) {
                        if (data.section === 'body' && data.column.index === last && data.cell.raw === 'On track') {
                            data.cell.styles.textColor = [26, 122, 60];
                        } else if (data.section === 'body' && data.column.index === last) {
                            data.cell.styles.textColor = [163, 92, 0];
                        }
                    }
                });
                y = doc.lastAutoTable.finalY + 12;
            });

            // footer on every page
            var pages = doc.getNumberOfPages();
            for (var i = 1; i <= pages; i++) {
                doc.setPage(i);
                doc.setFontSize(8);
                doc.setTextColor(130);
                doc.text('This is a system-generated report from ' + schoolName + '.', pageW / 2, pageH - 8, { align: 'center' });
                doc.text('Page ' + i + ' of ' + pages, pageW - 14, pageH - 8, { align: 'right' });
            }

            doc.setProperties({ title: exportFileName() });
            var pdfUrl = doc.output('bloburl');
            var win = window.open(pdfUrl, '_blank');
            if (!win) window.location.href = pdfUrl; // popup blocked: go to the PDF in this tab
        }

        // ---------- BUTTON RULES: need a date, and exports must match the shown report ----------
        var form = document.getElementById('reportsFilterForm');
        var btnMenu = document.getElementById('btnReportMenu');
        var actGenerate = document.getElementById('actGenerate');
        var actCsv = document.getElementById('actCsv');
        var btnPdf = document.getElementById('btnExportPdf');
        var hint = document.getElementById('exportHint');
        var btnReset = document.getElementById('btnResetFilter');

        function fieldVal(name) {
            var el = form.elements[name];
            return el ? el.value : '';
        }

        function hasDate() {
            if (period === 'monthly') {
                var f = fieldVal('date_from'), t = fieldVal('date_to');
                return !!f && !!t && f <= t;
            }
            return !!fieldVal('date');
        }

        // are the filters in the form the same ones the page was generated with?
        function isApplied() {
            return ['date', 'date_from', 'date_to', 'class'].every(function (n) {
                return !form.elements[n] || form.elements[n].value === (applied[n] || '');
            });
        }

        function refreshButtons() {
            var ready = hasDate();
            var applyNow = isApplied();
            var canExport = ready && applyNow && totalStudents > 0;

            btnMenu.disabled = !ready;
            actCsv.disabled = !canExport;
            btnPdf.disabled = !canExport;

            var anyValue = ['date', 'date_from', 'date_to', 'class'].some(function (n) {
                return form.elements[n] && form.elements[n].value !== '';
            });
            btnReset.disabled = !anyValue;

            if (!ready) {
                hint.textContent = period === 'monthly'
                    ? 'Choose a valid From and To date to enable Generate and Export.'
                    : 'Choose a date to enable Generate and Export.';
            } else if (!applyNow) {
                hint.textContent = 'Click Generate report to apply your changes before exporting.';
            } else if (totalStudents === 0) {
                hint.textContent = 'There are no students for this date, so there is nothing to export.';
            } else {
                hint.textContent = '';
            }
        }

        form.addEventListener('input', refreshButtons);
        form.addEventListener('change', refreshButtons);
        form.addEventListener('submit', function (e) {
            if (!hasDate()) e.preventDefault();
        });
        refreshButtons();

        actGenerate.addEventListener('click', function () {
            if (hasDate()) form.requestSubmit();
        });

        actCsv.addEventListener('click', function () {
            if (actCsv.disabled) return;
            downloadFile(buildCSV(), exportFileName() + '.csv', 'text/csv;charset=utf-8;');
        });

        btnPdf.addEventListener('click', function () {
            if (!btnPdf.disabled) exportPdf();
        });

        btnReset.addEventListener('click', function () {
            ['date', 'date_from', 'date_to', 'class'].forEach(function (n) {
                if (form.elements[n]) form.elements[n].value = '';
            });

            // if the tables on screen were filtered, show the full list again
            var wasFiltered = Object.keys(applied).some(function (k) { return applied[k]; });
            if (wasFiltered) {
                window.location.href = '?url=teacher_reports&period=' + period;
            } else {
                refreshButtons();
            }
        });
    });
    </script>
</body>

</html>