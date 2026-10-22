<?php
$base = '/learning_management/public/?url=teacher_class';
$classLink = function ($row, $hash) use ($base) {
    if (empty($row['subject_id']))
        return '/learning_management/public/?url=classes_teacher';
    return $base . '&id=' . (int) $row['subject_id']
        . '&grade_id=' . (int) $row['grade_level_id']
        . '&section_id=' . (int) $row['section_id'] . $hash;
};
// Recent Submissions "View All" -> class records page
$firstSub = $submittedAssignments[0] ?? [];
if (empty($firstSub['subject_id'])) {
    $subLink = '/learning_management/public/?url=classes_teacher';
} else {
    $subLink = '/learning_management/public/?url=class_records'
        . '&id=' . (int) $firstSub['subject_id']
        . '&grade_id=' . (int) $firstSub['grade_level_id']
        . '&section_id=' . (int) $firstSub['section_id'];
}
$matLink = $classLink($recentMaterials[0] ?? [], '#stream');
$annLink = $classLink($teacherAnnouncements[0] ?? [], '#stream');
$batchCodes = !empty($batchInfo['codes']) ? implode(' / ', $batchInfo['codes']) : '';

if (!empty($batchInfo['school_year'])) {
    $batchYear = 'S.Y. ' . $batchInfo['school_year'];
} else {
    // PH school year starts around June
    $y = (int) date('Y');
    $start = ((int) date('n') >= 6) ? $y : $y - 1;
    $batchYear = 'S.Y. ' . $start . '-' . ($start + 1);
}
$todayLabel = date('l, F j, Y');

// ── Class tabs (grouped by grade level) ──
$classTabs = [];
$gradeTabs = [];
foreach (($classes ?? []) as $c) {
    // grade label: use the DB name if present, else read it from the section (e.g. "CSS 12-1" -> 12)
    if (!empty($c['grade_level'])) {
        $gradeLabel = $c['grade_level'];
    } elseif (preg_match('/(\d{2})/', (string) $c['section'], $mm)) {
        $gradeLabel = 'Grade ' . $mm[1];
    } else {
        $gradeLabel = 'Grade ' . (int) ($c['grade_level_id'] ?? 0);
    }
    $gradeKey = (int) ($c['grade_level_id'] ?? 0) . '-' . preg_replace('/\W+/', '', $gradeLabel);
    $gradeTabs[$gradeKey] = $gradeLabel;

    $classTabs[] = [
        'key' => (int) $c['subject_id'] . '-' . (int) $c['section_id'],
        'section' => $c['section'],
        'subject' => $c['subject_name'],
        'grade' => $gradeKey,
    ];
}
arsort($gradeTabs, SORT_NATURAL);

$renderTabs = function () use ($classTabs, $gradeTabs) {
    if (!$classTabs)
        return;

    // Row 1: grade levels
    echo '<div class="grade-tabs">';
    foreach ($gradeTabs as $gk => $gl) {
        echo '<button type="button" class="grade-tab" data-grade="' . htmlspecialchars($gk) . '">'
            . '<span class="gt-name">' . htmlspecialchars($gl) . '</span>'
            . '<span class="gt-count">0</span>'
            . '</button>';
    }
    echo '</div>';

    // Row 2: classes (filtered by the selected grade via JS)
    echo '<div class="class-tabs">';
    foreach ($classTabs as $t) {
        echo '<button type="button" class="class-tab" data-class="' . $t['key'] . '"'
            . ' data-grade="' . htmlspecialchars($t['grade']) . '"'
            . ' title="' . htmlspecialchars($t['subject'] . ' · ' . $t['section']) . '">'
            . '<span class="ct-top"><span class="ct-name">' . htmlspecialchars($t['section']) . '</span>'
            . '<span class="ct-count">0</span></span>'
            . '<span class="ct-sub">' . htmlspecialchars($t['subject']) . '</span>'
            . '</button>';
    }
    echo '</div>';
};

$itemKey = fn($row) => (int) ($row['subject_id'] ?? 0) . '-' . (int) ($row['section_id'] ?? 0);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher</title>
    <link rel="stylesheet" href="../css_folder/teacher.css">
    <link rel="stylesheet" href="../css_folder/components.css">
    <!-- <link rel="stylesheet" href="../css_folder/components.css"> -->
    <link rel="stylesheet" href="../bootstrap_folder/css/bootstrap.min.css">
    <link rel="stylesheet" href="../font-awesome-icon/css/all.min.css">
</head>

<body>

    <div class="container-fluid p-0">

        <?php include("../teacher_folder/sidebar.php") ?>
        <?php include("../teacher_folder/teacher_offcanvas.php"); ?>

        <div class="rightbar">
            <!-- <nav>
                <div class="nav-logo">
                    <h2>Teacher <b>Dashboard</b></h2>
                </div>
                <form action="?url=logout" method="post">
                    <button><i class="fa fa-sign-out"></i> Logout</button>
                </form>
            </nav> -->


            <!-- <div class="classes-section-grade">
                                    <?php foreach ($sections as $section): ?>
                                        <div class="count section">
                                            <span><?= htmlspecialchars(trim($section)) ?></span>
                                        </div>
                                    <?php endforeach; ?>
                                </div> -->

            <!-- <div class="view-classes">
                                        <p>Created 1/5/2026</p>
                                        <a
                                            href="?url=teacher_class&id=<?= (int) $class['subject_id'] ?>&grade_id=<?= (int) $class['grade_level_id'] ?>">
                                            View class <i class="fa fa-arrow-right"></i>
                                        </a>
                                    </div> -->

            <main>

                <div class="welcome-nav">
                    <div class="welcome-nav-text">
                        <?php include("../components/burder-button.php"); ?>
                        <div class="welcome-text-teacher">
                            <h2>Teacher Dashboard</h2>
                            <p><?= htmlspecialchars($todayLabel) ?><?= $batchCodes !== '' ? ' · ' . htmlspecialchars($batchCodes) : '' ?>
                                · <?= htmlspecialchars($batchYear) ?></p>
                        </div>
                    </div>
                    <div class="welcome-nav-acc">
                        <?php include("../components/teacher_notifications.php"); ?>
                        <?php include("../components/navbar2.php"); ?>
                    </div>
                </div>

                <div class="welcome-banner">
                    <div class="welcome-banner-text">
                        <h2>Hello, Welcome Teacher
                            <?= htmlspecialchars($teacherInfo['name']) ?> - Good Day!👋
                        </h2>
                        <p>Your guidance today can make a difference in every student's learning journey.</p>
                    </div>
                </div>

                <!-- desktop -->

                <div class="parent-card desktop">

                    <!-- TOTAL CLASSES -->
                    <div class="card-box">
                        <a href="/learning_management/public/?url=classes_teacher">
                            <div class="card-text">
                                <span>Total Classes</span>
                                <p><?= (int) ($stats['total_classes'] ?? 0) ?></p>
                                <div class="stat-data">Classes you handle</div>
                            </div>
                            <div class="card-icon">
                                <i class="fa fa-graduation-cap"></i>
                            </div>
                        </a>
                    </div>

                    <!-- PENDING SUBMISSION (modal) -->
                    <div class="card-box">
                        <a href="#" data-bs-toggle="modal" data-bs-target="#pendingModal">
                            <div class="card-text">
                                <span>Pending Submission</span>
                                <p><?= (int) ($pendingCount ?? 0) ?></p>
                                <div class="stat-data">Awaiting your review</div>
                            </div>
                            <div class="card-icon">
                                <i class="fa fa-users"></i>
                            </div>
                        </a>
                    </div>

                    <!-- UPCOMING DUES (modal) -->
                    <div class="card-box">
                        <a href="#" data-bs-toggle="modal" data-bs-target="#dueModal">
                            <div class="card-text">
                                <span>Upcoming Dues</span>
                                <p><?= (int) ($upcomingCount ?? 0) ?></p>
                                <div class="stat-data">Due next 7 days</div>
                            </div>
                            <div class="card-icon">
                                <i class="fa fa-book-open"></i>
                            </div>
                        </a>
                    </div>

                </div>

                <!-- Mobile -->

                <div class="parent-card mobile">

                    <!-- TOTAL CLASSES -->
                    <div class="card-box">
                        <a href="/learning_management/public/?url=classes_teacher">
                            <div class="card-text">
                                <span>Total Classes</span>
                                <p><?= (int) ($stats['total_classes'] ?? 0) ?></p>
                                <div class="stat-data">Classes you handle</div>
                            </div>
                            <div class="card-icon">
                                <i class="fa fa-graduation-cap"></i>
                            </div>
                        </a>
                    </div>

                    <!-- PENDING SUBMISSION (modal) -->
                    <div class="parent-pending">
                        <div class="card-box">
                            <a href="#" data-bs-toggle="modal" data-bs-target="#pendingModal">
                                <div class="card-text">
                                    <span>Pending Submission</span>
                                    <p>
                                        <?= (int) ($pendingCount ?? 0) ?>
                                    </p>
                                    <div class="stat-data">Awaiting your review</div>
                                </div>
                                <div class="card-icon">
                                    <i class="fa fa-users"></i>
                                </div>
                            </a>
                        </div>

                        <!-- UPCOMING DUES (modal) -->
                        <div class="card-box">
                            <a href="#" data-bs-toggle="modal" data-bs-target="#dueModal">
                                <div class="card-text">
                                    <span>Upcoming Dues</span>
                                    <p>
                                        <?= (int) ($upcomingCount ?? 0) ?>
                                    </p>
                                    <div class="stat-data">Due next 7 days</div>
                                </div>
                                <div class="card-icon">
                                    <i class="fa fa-book-open"></i>
                                </div>
                            </a>
                        </div>
                    </div>

                </div>


                <div class="dashboard-grid">

                    <!-- RECENT SUBMISSIONS -->
                    <div class="dashboard-card has-tabs">
                        <div class="dc-header">
                            <div class="dc-text">
                                <h3>Recent Submissions</h3>
                                <p>Review the latest student submissions</p>
                            </div>
                        </div>
                        <?php $renderTabs(); ?>
                        <div class="dc-body">
                            <?php
                            $typeIcon = ['seatwork' => ['fa-file-alt', 'blue'], 'activity' => ['fa-tasks', 'orange'], 'quiz' => ['fa-circle-question', 'purple'], 'project' => ['fa-diagram-project', 'pink']];
                            $cnt = [];
                            foreach (($submittedAssignments ?? []) as $sub):
                                $k = $itemKey($sub);
                                $cnt[$k] = ($cnt[$k] ?? 0) + 1;
                                if ($cnt[$k] > 5)
                                    continue; // max 10 per class
                                [$icon, $color] = $typeIcon[strtolower($sub['type'] ?? '')] ?? ['fa-file-alt', 'blue'];
                                ?>
                                <div class="dc-list-item" data-class="<?= $k ?>">
                                    <div class="dc-list-icon <?= $color ?>"><i class="fa <?= $icon ?>"></i></div>
                                    <div class="dc-list-body">
                                        <div class="dc-list-title">
                                            <p><?= htmlspecialchars($sub['assignment_title']) ?></p>
                                            <span class="status-badge submitted">Submitted</span>
                                        </div>
                                        <p class="dc-list-sub"><?= htmlspecialchars($sub['task']) ?></p>
                                        <div class="dc-list-meta">
                                            <span><?= htmlspecialchars($sub['section_name']) ?> ·
                                                <?= htmlspecialchars($sub['student_name']) ?></span>
                                            <span><?= date('M d, Y g:i A', strtotime($sub['submitted_at'])) ?></span>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                            <p class="dc-empty tab-empty" style="display:none">No recent submissions for this class.</p>
                        </div>
                    </div>

                    <!-- MISSING CLASSWORKS -->
                    <div class="dashboard-card has-tabs">
                        <div class="dc-header">
                            <div class="dc-text">
                                <h3>Missing Classworks</h3>
                                <p>Classworks that students haven't submitted yet.</p>
                            </div>
                            <!-- <a class="view-all" href="<?= $subLink ?>">View All</a> -->
                        </div>
                        <?php $renderTabs(); ?>
                        <div class="dc-body">
                            <?php
                            $missIcon = [
                                'seatwork' => ['fa-file-alt', 'blue'],
                                'activity' => ['fa-tasks', 'orange'],
                                'homework' => ['fa-house-laptop', 'green'],
                                'performance' => ['fa-star', 'pink'],
                                'quiz' => ['fa-circle-question', 'purple'],
                                'exam' => ['fa-circle-question', 'purple'],
                                'project' => ['fa-diagram-project', 'pink'],
                            ];
                            $cnt = [];
                            foreach (($missingList ?? []) as $m):
                                $k = $itemKey($m);
                                $cnt[$k] = ($cnt[$k] ?? 0) + 1;
                                if ($cnt[$k] > 5)
                                    continue; // max 20 per class
                                [$icon, $color] = $missIcon[strtolower($m['type'] ?? '')] ?? ['fa-file-alt', 'blue'];
                                $dueTs = $m['due_ts'] ?? strtotime($m['due_date'] . ' ' . ($m['due_time'] ?: '23:59:00'));
                                $daysLate = max(0, (int) floor((time() - $dueTs) / 86400));
                                $lateText = $daysLate === 0 ? 'Overdue today' : $daysLate . ' day' . ($daysLate > 1 ? 's' : '') . ' overdue';
                                $typeLabel = strtolower($m['type'] ?? '') === 'performance' ? 'Performance Task' : ucfirst($m['type'] ?? 'Classwork');
                                ?>
                                <a class="dc-list-item dc-link" data-class="<?= $k ?>"
                                    href="/learning_management/public/?url=class_records&id=<?= (int) $m['subject_id'] ?>&grade_id=<?= (int) $m['grade_level_id'] ?>&section_id=<?= (int) $m['section_id'] ?>">
                                    <div class="dc-list-icon <?= $color ?>"><i class="fa <?= $icon ?>"></i></div>
                                    <div class="dc-list-body">
                                        <div class="dc-list-title">
                                            <p><?= htmlspecialchars($m['title']) ?></p>
                                            <span class="status-badge missing">Missing</span>
                                        </div>
                                        <p class="dc-list-sub">
                                            <?= htmlspecialchars($typeLabel) ?> ·
                                            <?= htmlspecialchars($m['subject_name']) ?> · <?= htmlspecialchars($lateText) ?>
                                        </p>
                                        <div class="dc-list-meta">
                                            <span><?= htmlspecialchars($m['section_name']) ?> ·
                                                <?= htmlspecialchars($m['student_name']) ?></span>
                                            <span>Due <?= date('M d, Y g:i A', $dueTs) ?></span>
                                        </div>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                            <p class="dc-empty tab-empty" style="display:none">No missing classworks. Everyone in this
                                class is up to date!</p>
                        </div>
                    </div>

                </div>

                <div class="dashboard-grid">

                    <!-- RECENT LEARNING MATERIALS -->
                    <div class="dashboard-card has-tabs">
                        <div class="dc-header">
                            <div class="dc-text">
                                <h3>Recent Learning Materials</h3>
                                <p>View your recently added learning materials</p>
                            </div>
                            <!-- <a class="view-all" href="<?= $matLink ?>">View All</a> -->
                        </div>
                        <?php $renderTabs('stream'); ?>
                        <div class="dc-body">
                            <?php
                            $materialIcon = [
                                'pdf' => ['fa-file-pdf', 'blue'],
                                'video' => ['fa-video', 'pink'],
                                'image' => ['fa-image', 'orange'],
                                'module' => ['fa-file-alt', 'green'],
                            ];
                            $cnt = [];
                            foreach (($recentMaterials ?? []) as $mat):
                                $k = $itemKey($mat);
                                $cnt[$k] = ($cnt[$k] ?? 0) + 1;
                                if ($cnt[$k] > 5)
                                    continue; // max 10 per class
                                $ft = strtolower($mat['file_type'] ?? '');
                                if (str_contains($ft, 'pdf')) {
                                    $matType = 'PDF Material';
                                    [$icon, $color] = $materialIcon['pdf'];
                                } elseif (str_contains($ft, 'video') || in_array($ft, ['mp4', 'mov', 'avi'])) {
                                    $matType = 'Video';
                                    [$icon, $color] = $materialIcon['video'];
                                } elseif (in_array($ft, ['jpg', 'jpeg', 'png', 'gif'])) {
                                    $matType = 'Image';
                                    [$icon, $color] = $materialIcon['image'];
                                } else {
                                    $matType = 'Module';
                                    [$icon, $color] = $materialIcon['module'];
                                }
                                ?>
                                <div class="dc-list-item" data-class="<?= $k ?>">
                                    <div class="dc-list-icon <?= $color ?>"><i class="fa <?= $icon ?>"></i></div>
                                    <div class="dc-list-body">
                                        <div class="dc-list-title">
                                            <p><?= htmlspecialchars($mat['title']) ?></p>
                                        </div>
                                        <p class="dc-list-sub">
                                            <?= htmlspecialchars($matType) ?> ·
                                            <?= htmlspecialchars(($mat['grade_level'] ?? '') . ' - ' . ($mat['section_name'] ?? '')) ?>
                                        </p>
                                        <div class="dc-list-meta">
                                            <span></span>
                                            <span>Uploaded on <?= date('M d, Y', strtotime($mat['posted_at'])) ?></span>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                            <p class="dc-empty tab-empty" style="display:none">No learning materials for this class yet.
                            </p>
                        </div>
                    </div>

                    <!-- INTERACTIVE RESULTS (quiz + games scores) -->
                    <div class="dashboard-card has-tabs">
                        <div class="dc-header">
                            <div class="dc-text">
                                <h3>Interactive Results</h3>
                                <p>Student scores in lesson quizzes and games</p>
                            </div>
                        </div>
                        <?php $renderTabs(); ?>
                        <div class="dc-body">
                            <?php
                            $resKind = [
                                'quiz' => ['fa-circle-question', 'purple', 'Quiz'],
                                'dragdrop' => ['fa-hand-pointer', 'orange', 'Drag & Drop'],
                                'arrange' => ['fa-list-ol', 'blue', 'Arrange the Steps'],
                                'connect' => ['fa-link', 'pink', 'Connect the Dots'],
                            ];
                            $cnt = [];
                            foreach (($interactiveResults ?? []) as $res):
                                $k = $itemKey($res);
                                $cnt[$k] = ($cnt[$k] ?? 0) + 1;
                                if ($cnt[$k] > 10)
                                    continue; // max 10 per class
                                [$icon, $color, $kindLabel] = $resKind[$res['kind']] ?? ['fa-star', 'blue', 'Activity'];
                                $pass = (int) $res['percentage'] >= 75;
                                ?>
                                <div class="dc-list-item" data-class="<?= $k ?>">
                                    <div class="dc-list-icon <?= $color ?>"><i class="fa <?= $icon ?>"></i></div>
                                    <div class="dc-list-body">
                                        <div class="dc-list-title">
                                            <p><?= htmlspecialchars($res['student_name']) ?></p>
                                            <span class="status-badge <?= $pass ? 'pass' : 'fail' ?>">
                                                <?= (int) $res['score'] ?>/<?= (int) $res['total'] ?> ·
                                                <?= (int) $res['percentage'] ?>%
                                            </span>
                                        </div>
                                        <p class="dc-list-sub">
                                            <?= htmlspecialchars($kindLabel) ?> ·
                                            <?= htmlspecialchars($res['item_title']) ?>
                                        </p>
                                        <div class="dc-list-meta">
                                            <span><?= htmlspecialchars($res['section_name']) ?> ·
                                                <?= htmlspecialchars(preg_replace('/^Lesson\s*\d+\s*:\s*/i', '', $res['lesson_title'])) ?></span>
                                            <span><?= date('M d, Y g:i A', strtotime($res['done_at'])) ?></span>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                            <p class="dc-empty tab-empty" style="display:none">No students have answered quizzes or
                                games in this class yet.</p>
                        </div>
                    </div>

                </div>

                <!-- ANNOUNCEMENTS -->
                <div class="dashboard-card has-tabs announcements">
                    <div class="dc-header">
                        <div class="dc-text">
                            <h3>Announcements</h3>
                            <p>Share and manage important class updates</p>
                        </div>
                    </div>
                    <?php $renderTabs('stream'); ?>
                    <div class="dc-body">
                        <?php
                        $cnt = [];
                        foreach (($teacherAnnouncements ?? []) as $i => $ann):
                            $k = $itemKey($ann);
                            $cnt[$k] = ($cnt[$k] ?? 0) + 1;
                            if ($cnt[$k] > 5)
                                continue; // max 5 per class
                            ?>
                            <a class="dc-list-item dc-link" data-class="<?= $k ?>"
                                href="/learning_management/public/?url=teacher_class&id=<?= (int) $ann['subject_id'] ?>&grade_id=<?= (int) $ann['grade_level_id'] ?>&section_id=<?= (int) $ann['section_id'] ?>#stream">
                                <div class="dc-list-icon <?= $i % 2 === 0 ? 'blue' : 'orange' ?>"><i
                                        class="fa fa-bullhorn"></i></div>
                                <div class="dc-list-body">
                                    <p class="dc-list-title">
                                        <?= htmlspecialchars($ann['title']) ?>
                                    </p>
                                    <p class="dc-list-message">
                                        <?= nl2br(htmlspecialchars($ann['message'])) ?>
                                    </p>
                                    <div class="dc-list-meta">
                                        <span>
                                            <?= htmlspecialchars($ann['subject_name'] . ' · ' . $ann['section_name']) ?>
                                        </span>
                                        <span>
                                            <?= date('M d, Y', strtotime($ann['created_at'])) ?>
                                        </span>
                                    </div>
                                </div>
                            </a>
                        <?php endforeach; ?>
                        <p class="dc-empty tab-empty" style="display:none">No announcements for this class yet.</p>
                    </div>
                </div>

        </div>

        </main>
    </div>
    </div>

    <!-- Pending Submissions Modal -->
    <div class="modal fade tm-modal" id="pendingModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="tm-header">
                    <div class="tm-header-icon blue"><i class="fa fa-inbox"></i></div>
                    <div class="tm-header-text">
                        <h5>Pending Submissions</h5>
                        <p>Waiting for your review and grading</p>
                    </div>
                    <span class="tm-count"><?= (int) ($pendingCount ?? 0) ?></span>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body tm-body">
                    <?php if (empty($pendingList)): ?>
                        <div class="tm-empty">
                            <div class="tm-empty-icon"><i class="fa fa-circle-check"></i></div>
                            <h6>You're all caught up!</h6>
                            <p>There are no submissions waiting for your review.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($pendingList as $p): ?>
                            <a class="tm-item"
                                href="/learning_management/public/?url=student_works&assignment_id=<?= (int) $p['assignment_id'] ?>&subject_id=<?= (int) $p['subject_id'] ?>">
                                <div class="tm-avatar"><?= strtoupper(substr($p['student_name'] ?? 'S', 0, 1)) ?></div>
                                <div class="tm-item-body">
                                    <div class="tm-item-top">
                                        <p class="tm-item-title"><?= htmlspecialchars($p['assignment_title']) ?></p>
                                        <span class="tm-badge type"><?= htmlspecialchars(ucfirst($p['type'])) ?></span>
                                    </div>
                                    <p class="tm-item-sub">
                                        <?= htmlspecialchars($p['student_name']) ?> ·
                                        <?= htmlspecialchars($p['subject_name']) ?>
                                    </p>
                                    <div class="tm-chips">
                                        <span class="tm-chip"><i class="fa fa-users"></i>
                                            <?= htmlspecialchars($p['grade_level'] . ' - ' . $p['section_name']) ?></span>
                                        <span class="tm-chip"><i class="fa fa-clock"></i>
                                            <?= date('M d, g:i A', strtotime($p['submitted_at'])) ?></span>
                                    </div>
                                </div>
                                <i class="fa fa-chevron-right tm-arrow"></i>
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Upcoming Dues Modal -->
    <div class="modal fade tm-modal" id="dueModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="tm-header">
                    <div class="tm-header-icon orange"><i class="fa fa-calendar-days"></i></div>
                    <div class="tm-header-text">
                        <h5>Upcoming Dues</h5>
                        <p>Classwork due in the next 7 days</p>
                    </div>
                    <span class="tm-count orange"><?= (int) ($upcomingCount ?? 0) ?></span>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body tm-body">
                    <?php if (empty($upcomingList)): ?>
                        <div class="tm-empty">
                            <div class="tm-empty-icon"><i class="fa fa-calendar-check"></i></div>
                            <h6>Nothing due soon</h6>
                            <p>No classwork is due in the next 7 days.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($upcomingList as $d):
                            $dueTs = strtotime($d['due_date'] . ' ' . ($d['due_time'] ?? '23:59:00'));
                            $daysLeft = (int) ((strtotime($d['due_date']) - strtotime(date('Y-m-d'))) / 86400);
                            if ($daysLeft <= 0) {
                                $urg = ['urgent', 'Due today'];
                            } elseif ($daysLeft === 1) {
                                $urg = ['soon', 'Tomorrow'];
                            } else {
                                $urg = ['ok', 'In ' . $daysLeft . ' days'];
                            }
                            ?>
                            <a class="tm-item"
                                href="/learning_management/public/?url=student_works&assignment_id=<?= (int) $d['id'] ?>&subject_id=<?= (int) $d['subject_id'] ?>">
                                <div class="tm-date">
                                    <span><?= date('M', $dueTs) ?></span>
                                    <b><?= date('d', $dueTs) ?></b>
                                </div>
                                <div class="tm-item-body">
                                    <div class="tm-item-top">
                                        <p class="tm-item-title"><?= htmlspecialchars($d['title']) ?></p>
                                        <span class="tm-badge <?= $urg[0] ?>"><?= $urg[1] ?></span>
                                    </div>
                                    <p class="tm-item-sub">
                                        <?= htmlspecialchars($d['subject_name']) ?> ·
                                        <?= htmlspecialchars($d['grade_level'] . ' - ' . $d['section_name']) ?>
                                    </p>
                                    <div class="tm-chips">
                                        <span class="tm-chip"><i class="fa fa-tag"></i>
                                            <?= htmlspecialchars(ucfirst($d['type'])) ?></span>
                                        <span class="tm-chip"><i class="fa fa-star"></i> <?= (int) $d['points'] ?> pts</span>
                                        <span class="tm-chip"><i class="fa fa-clock"></i> <?= date('g:i A', $dueTs) ?></span>
                                    </div>
                                </div>
                                <i class="fa fa-chevron-right tm-arrow"></i>
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('.dashboard-card.has-tabs').forEach(function (card) {
                var gradeBtns = card.querySelectorAll('.grade-tab');
                var tabs = card.querySelectorAll('.class-tab');
                var body = card.querySelector('.dc-body');
                var items = body.querySelectorAll('[data-class]');
                var empty = body.querySelector('.tab-empty');

                // count items per class
                var counts = {};
                items.forEach(function (it) {
                    counts[it.dataset.class] = (counts[it.dataset.class] || 0) + 1;
                });

                // count per class tab + total per grade
                var gradeCounts = {};
                tabs.forEach(function (t) {
                    var n = counts[t.dataset.class] || 0;
                    t.querySelector('.ct-count').textContent = n;
                    t.classList.toggle('is-empty', n === 0);
                    gradeCounts[t.dataset.grade] = (gradeCounts[t.dataset.grade] || 0) + n;
                });
                gradeBtns.forEach(function (g) {
                    var n = gradeCounts[g.dataset.grade] || 0;
                    g.querySelector('.gt-count').textContent = n;
                    g.classList.toggle('is-empty', n === 0);
                });

                function activateClass(tab) {
                    var key = tab.dataset.class, shown = 0;
                    tabs.forEach(function (t) { t.classList.toggle('active', t === tab); });
                    items.forEach(function (it) {
                        var show = it.dataset.class === key;
                        it.style.display = show ? '' : 'none';
                        if (show) shown++;
                    });
                    if (empty) empty.style.display = shown ? 'none' : 'block';
                }

                function activateGrade(grade, preferredTab) {
                    gradeBtns.forEach(function (g) {
                        g.classList.toggle('active', g.dataset.grade === grade);
                    });
                    var visible = [];
                    tabs.forEach(function (t) {
                        var inGrade = t.dataset.grade === grade;
                        t.style.display = inGrade ? '' : 'none';
                        if (inGrade) visible.push(t);
                    });
                    var target = preferredTab && preferredTab.dataset.grade === grade
                        ? preferredTab
                        : (visible.find(function (t) { return (counts[t.dataset.class] || 0) > 0; }) || visible[0]);
                    if (target) activateClass(target);
                }

                gradeBtns.forEach(function (g) {
                    g.addEventListener('click', function () { activateGrade(g.dataset.grade); });
                });
                tabs.forEach(function (t) {
                    t.addEventListener('click', function () { activateClass(t); });
                });

                // open on the first class that has items (fallback: first tab)
                var first = Array.prototype.find.call(tabs, function (t) {
                    return (counts[t.dataset.class] || 0) > 0;
                }) || tabs[0];
                if (first) activateGrade(first.dataset.grade, first);
            });
        });
    </script>

    <script defer src="../bootstrap_folder/js/bootstrap.bundle.min.js"></script>
</body>

</html>