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

                    <!-- STUDENT PROGRESS OVERVIEW -->
                    <!-- <div class="dashboard-card">
                        <div class="dc-header">
                            <div class="dc-text">
                                <h3>Student Progress Overview</h3>
                                <p>Track your students' learning progress</p>
                            </div>
                            <select class="class-filter">
                                <option>All Classes</option>
                            </select>
                        </div>
                        <div class="progress-chart-body">
                            <?php
                            $trend = $progressTrend ?? [];
                            $count = count($trend);
                            ?>
                            <div class="progress-chart-svg-wrap">
                                <?php if ($count < 1): ?>
                                    <p class="dc-empty">No graded data yet.</p>
                                <?php else: ?>
                                    <?php
                                    $w = 400;
                                    $h = 160;
                                    $padX = 20;
                                    $padTop = 15;
                                    $padBottom = 15;
                                    $chartH = $h - $padTop - $padBottom;
                                    $step = $count > 1 ? ($w - $padX * 2) / ($count - 1) : 0;

                                    $points = [];
                                    foreach ($trend as $i => $pt) {
                                        $x = $count > 1 ? $padX + $i * $step : $w / 2;
                                        $val = max(0, min(100, (float) $pt['avg_percentage']));
                                        $y = $padTop + $chartH - ($val / 100 * $chartH);
                                        $points[] = ['x' => $x, 'y' => $y];
                                    }
                                    $linePoints = implode(' ', array_map(fn($p) => round($p['x'], 1) . ',' . round($p['y'], 1), $points));
                                    $areaPoints = $linePoints
                                        . ' ' . round($points[$count - 1]['x'], 1) . ',' . ($padTop + $chartH)
                                        . ' ' . round($points[0]['x'], 1) . ',' . ($padTop + $chartH);
                                    ?>
                                    <svg viewBox="0 0 <?= $w ?> <?= $h ?>" xmlns="http://www.w3.org/2000/svg">
                                        <defs>
                                            <linearGradient id="progressFill" x1="0" y1="0" x2="0" y2="1">
                                                <stop offset="0%" stop-color="#3b82f6" stop-opacity="0.25" />
                                                <stop offset="100%" stop-color="#3b82f6" stop-opacity="0" />
                                            </linearGradient>
                                        </defs>

                                        <?php foreach ([0, 25, 50, 75, 100] as $g):
                                            $gy = $padTop + $chartH - ($g / 100 * $chartH); ?>
                                            <line x1="<?= $padX ?>" y1="<?= $gy ?>" x2="<?= $w - $padX ?>" y2="<?= $gy ?>"
                                                stroke="#f1f3f5" stroke-width="1" />
                                        <?php endforeach; ?>

                                        <?php if ($count > 1): ?>
                                            <polygon points="<?= $areaPoints ?>" fill="url(#progressFill)" />
                                            <polyline points="<?= $linePoints ?>" fill="none" stroke="#3b82f6"
                                                stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />
                                        <?php else: ?>
                                            <line x1="<?= $padX ?>" y1="<?= $points[0]['y'] ?>" x2="<?= $w - $padX ?>"
                                                y2="<?= $points[0]['y'] ?>" stroke="#3b82f6" stroke-width="2.5"
                                                stroke-linecap="round" stroke-dasharray="6 6" />
                                        <?php endif; ?>

                                        <?php foreach ($points as $p): ?>
                                            <circle cx="<?= $p['x'] ?>" cy="<?= $p['y'] ?>" r="3.5" fill="#ffffff"
                                                stroke="#3b82f6" stroke-width="2" />
                                        <?php endforeach; ?>
                                    </svg>

                                    <div class="progress-chart-labels" <?= $count === 1 ? 'style="justify-content:center"' : '' ?>>
                                        <?php foreach ($trend as $pt): ?>
                                            <span><?= date('M d', strtotime($pt['week_start'])) ?></span>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="progress-stats">
                                <div class="progress-stat-item">
                                    <span class="stat-label">Average Progress</span>
                                    <span class="stat-value avg"><?= (int) ($progressStats['avg_pct'] ?? 0) ?>%</span>
                                </div>
                                <div class="progress-stat-item">
                                    <span class="stat-label">Highest Progress</span>
                                    <span class="stat-value high"><?= (int) ($progressStats['max_pct'] ?? 0) ?>%</span>
                                </div>
                                <div class="progress-stat-item">
                                    <span class="stat-label">Lowest Progress</span>
                                    <span class="stat-value low"><?= (int) ($progressStats['min_pct'] ?? 0) ?>%</span>
                                </div>
                            </div>
                        </div>
                    </div> -->

                    <!-- RECENT SUBMISSIONS -->
                    <div class="dashboard-card">
                        <div class="dc-header">
                            <div class="dc-text">
                                <h3>Recent Submissions</h3>
                                <p>Review the latest student submissions</p>
                            </div>
                            <!-- <a class="view-all" href="<?= $subLink ?>">View All</a> -->
                        </div>
                        <div class="dc-body">
                            <?php if (empty($submittedAssignments)): ?>
                                <p class="dc-empty">No recent submissions.</p>
                            <?php else: ?>
                                <?php
                                $typeIcon = ['seatwork' => ['fa-file-alt', 'blue'], 'activity' => ['fa-tasks', 'orange'], 'quiz' => ['fa-circle-question', 'purple'], 'project' => ['fa-diagram-project', 'pink']];
                                ?>
                                <?php foreach (array_slice($submittedAssignments, 0, 5) as $sub): ?>
                                    <?php [$icon, $color] = $typeIcon[strtolower($sub['type'] ?? '')] ?? ['fa-file-alt', 'blue']; ?>
                                    <div class="dc-list-item">
                                        <div class="dc-list-icon <?= $color ?>"><i class="fa <?= $icon ?>"></i></div>
                                        <div class="dc-list-body">
                                            <div class="dc-list-title">
                                                <p><?= htmlspecialchars($sub['assignment_title']) ?></p>
                                                <span class="status-badge submitted">Submitted</span>
                                            </div>
                                            <p class="dc-list-sub">
                                                <?= htmlspecialchars($sub['task']) ?>
                                            </p>
                                            <div class="dc-list-meta">
                                                <span><?= htmlspecialchars($sub['section_name']) ?> ·
                                                    <?= htmlspecialchars($sub['student_name']) ?></span>
                                                <span><?= date('M d, Y g:i A', strtotime($sub['submitted_at'])) ?></span>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- MISSING CLASSWORKS -->
                    <div class="dashboard-card">
                        <div class="dc-header">
                            <div class="dc-text">
                                <h3>Missing Classworks</h3>
                                <!-- <p>Overdue classworks that students haven't submitted
                                    <?= !empty($missingList) ? '(' . count($missingList) . ')' : '' ?>
                                </p> -->
                                <p>Classworks that students haven't submitted yet.</p>
                            </div>
                            <!-- <a class="view-all" href="<?= $subLink ?>">View All</a> -->
                        </div>
                        <div class="dc-body">
                            <?php if (empty($missingList)): ?>
                                <p class="dc-empty">No missing classworks. Everyone is up to date!</p>
                            <?php else: ?>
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
                                ?>
                                <?php foreach ($missingList as $m): ?>
                                    <?php
                                    [$icon, $color] = $missIcon[strtolower($m['type'] ?? '')] ?? ['fa-file-alt', 'blue'];
                                    $dueTs = $m['due_ts'] ?? strtotime($m['due_date'] . ' ' . ($m['due_time'] ?: '23:59:00'));
                                    $daysLate = max(0, (int) floor((time() - $dueTs) / 86400));
                                    $lateText = $daysLate === 0 ? 'Overdue today' : $daysLate . ' day' . ($daysLate > 1 ? 's' : '') . ' overdue';
                                    $typeLabel = strtolower($m['type'] ?? '') === 'performance' ? 'Performance Task' : ucfirst($m['type'] ?? 'Classwork');
                                    ?>
                                    <a class="dc-list-item dc-link"
                                        href="/learning_management/public/?url=class_records&id=<?= (int) $m['subject_id'] ?>&grade_id=<?= (int) $m['grade_level_id'] ?>&section_id=<?= (int) $m['section_id'] ?>">
                                        <div class="dc-list-icon <?= $color ?>"><i class="fa <?= $icon ?>"></i></div>
                                        <div class="dc-list-body">
                                            <div class="dc-list-title">
                                                <p><?= htmlspecialchars($m['title']) ?></p>
                                                <span class="status-badge missing">Missing</span>
                                            </div>
                                            <p class="dc-list-sub">
                                                <?= htmlspecialchars($typeLabel) ?> ·
                                                <?= htmlspecialchars($m['subject_name']) ?> ·
                                                <?= htmlspecialchars($lateText) ?>
                                            </p>
                                            <div class="dc-list-meta">
                                                <span><?= htmlspecialchars($m['section_name']) ?> ·
                                                    <?= htmlspecialchars($m['student_name']) ?></span>
                                                <span>Due <?= date('M d, Y g:i A', $dueTs) ?></span>
                                            </div>
                                        </div>
                                    </a>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                </div>

                <div class="dashboard-grid">
                    <!-- RECENT LEARNING MATERIALS -->
                    <div class="dashboard-card">
                        <div class="dc-header">
                            <div class="dc-text">
                                <h3>Recent Learning Materials</h3>
                                <p>View your recently added learning materials</p>
                            </div>
                            <!-- <a class="view-all" href="<?= $matLink ?>">View All</a> -->
                        </div>
                        <div class="dc-body">
                            <?php if (empty($recentMaterials)): ?>
                                <p class="dc-empty">No learning materials yet.</p>
                            <?php else: ?>
                                <?php
                                $materialIcon = [
                                    'pdf' => ['fa-file-pdf', 'blue'],
                                    'video' => ['fa-video', 'pink'],
                                    'image' => ['fa-image', 'orange'],
                                    'module' => ['fa-file-alt', 'green'],
                                ];
                                ?>
                                <?php foreach ($recentMaterials as $mat): ?>
                                    <?php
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
                                    <div class="dc-list-item">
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
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- ANNOUNCEMENTS -->
                    <div class="dashboard-card">
                        <div class="dc-header">
                            <div class="dc-text">
                                <h3>Announcements</h3>
                                <p>Share and manage important class updates</p>
                            </div>
                            <a class="view-all" href="<?= $annLink ?>">View All</a>
                        </div>
                        <div class="dc-body">
                            <?php if (empty($teacherAnnouncements)): ?>
                                <p class="dc-empty">No announcements yet.</p>
                            <?php else: ?>
                                <?php foreach (array_slice($teacherAnnouncements, 0, 5) as $i => $ann): ?>
                                    <a class="dc-list-item dc-link"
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
                            <?php endif; ?>
                        </div>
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

    <script defer src="../bootstrap_folder/js/bootstrap.bundle.min.js"></script>
</body>

</html>