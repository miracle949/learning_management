<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Super Admin Dashboard</title>
    <link rel="stylesheet" href="../css_folder/super_admin.css">
    <link rel="stylesheet" href="../css_folder/components.css">
    <link rel="stylesheet" href="../bootstrap_folder/css/bootstrap.min.css">
    <link rel="stylesheet" href="../font-awesome-icon/css/all.min.css">
</head>

<body>
    <div class="container-fluid p-0">

        <?php include("../super_admin_folder/sidebar.php") ?>

        <div class="rightbar">

            <?php
            function human_time_diff_dash($timestamp)
            {
                if (!$timestamp)
                    return 'just now';
                $now = new DateTime('now', new DateTimeZone('Asia/Manila'));
                $ago = new DateTime($timestamp, new DateTimeZone('Asia/Manila'));
                $diff = max(0, $now->getTimestamp() - $ago->getTimestamp());
                if ($diff < 60)
                    return 'just now';
                if ($diff < 3600) {
                    $m = floor($diff / 60);
                    return $m . ' min' . ($m == 1 ? '' : 's') . ' ago';
                }
                if ($diff < 86400) {
                    $h = floor($diff / 3600);
                    return $h . ' hour' . ($h == 1 ? '' : 's') . ' ago';
                }
                if ($diff < 604800) {
                    $d = floor($diff / 86400);
                    return $d . ' day' . ($d == 1 ? '' : 's') . ' ago';
                }
                return $ago->format('M j, Y');
            }

            // ── User Overview bars (relative to the biggest group) ──
            $userBars = [
                ['label' => 'Students', 'value' => (int) $totalStudents, 'icon' => 'fa-user-graduate', 'color' => '#0077cc'],
                ['label' => 'Teachers', 'value' => (int) $totalTeachers, 'icon' => 'fa-chalkboard-teacher', 'color' => '#0d9488'],
                ['label' => 'Admins', 'value' => (int) $totalAdmins, 'icon' => 'fa-user-shield', 'color' => '#5533cc'],
            ];
            $maxUsers = max(1, max(array_column($userBars, 'value')));

            // ── Learning Content rows ──
            $contentRows = [
                ['label' => 'Modules', 'value' => (int) ($learningContent['modules'] ?? 0), 'icon' => 'fa-layer-group'],
                ['label' => 'Lessons', 'value' => (int) ($learningContent['lessons'] ?? 0), 'icon' => 'fa-book-open'],
                ['label' => 'Quizzes', 'value' => (int) ($learningContent['quizzes'] ?? 0), 'icon' => 'fa-circle-question'],
                ['label' => 'Activities', 'value' => (int) ($learningContent['activities'] ?? 0), 'icon' => 'fa-pen'],
                ['label' => 'Games', 'value' => (int) ($learningContent['games'] ?? 0), 'icon' => 'fa-puzzle-piece'],
            ];

            // ── Last backup card ──
            $backupFailed = $lastBackup && strtolower($lastBackup['status'] ?? '') === 'failed';
            ?>

            <main class="dash-main">

                <div class="dash-header dash-header-flex">
                    <div>
                        <h2>System Overview</h2>
                        <p>Monitor every school, admin, and system process from a single console.</p>
                    </div>

                    <?php
                    $curLabel = $selectedYear['label'] ?? 'Select year';
                    $curIsCurrent = !empty($selectedYear['is_current']);
                    ?>
                    <div class="ay-filter ay-dd" id="ayDd">
                        <button type="button" class="ay-dd-btn" id="ayDdBtn">
                            <span class="ay-icon"><i class="fa fa-calendar-alt"></i></span>
                            <span class="ay-text">
                                <label>School Year</label>
                                <span class="ay-value">
                                    <?= htmlspecialchars($curLabel) ?>
                                    <?php if ($curIsCurrent): ?><em class="ay-badge">Current</em><?php endif; ?>
                                </span>
                            </span>
                            <i class="fa fa-chevron-down ay-caret"></i>
                        </button>

                        <ul class="ay-dd-menu" id="ayDdMenu">
                            <?php foreach ($academicYears as $ay):
                                $isSel = $selectedYear && (int) $selectedYear['id'] === (int) $ay['id'];
                                ?>
                                <li>
                                    <a href="/learning_management/public/?url=super_admin&ay=<?= (int) $ay['id'] ?>"
                                        class="<?= $isSel ? 'selected' : '' ?>">
                                        <span><?= htmlspecialchars($ay['label']) ?></span>
                                        <?php if (!empty($ay['is_current'])): ?><em
                                                class="ay-badge">Current</em><?php endif; ?>
                                        <?php if ($isSel): ?><i class="fa fa-check"></i><?php endif; ?>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>

                <!-- ══════════════ TOP STAT CARDS ══════════════ -->
                <div class="dash-stats-grid dash-stats-6">
                    <a class="dash-stat-card" href="/learning_management/public/?url=super_admin_admin_users">
                        <div class="dash-stat-top">
                            <div class="dash-stat-label">Admins</div>
                            <div class="dash-stat-icon"><i class="fa fa-user-shield"></i></div>
                        </div>
                        <div class="dash-stat-value">
                            <?= number_format((int) $totalAdmins) ?>
                        </div>
                        <div class="dash-stat-delta ok">Admin accounts</div>
                    </a>

                    <a class="dash-stat-card" href="/learning_management/public/?url=super_admin_student_users">
                        <div class="dash-stat-top">
                            <div class="dash-stat-label">Students</div>
                            <div class="dash-stat-icon"><i class="fa fa-user-graduate"></i></div>
                        </div>
                        <div class="dash-stat-value"><?= number_format((int) $totalStudents) ?></div>
                        <div class="dash-stat-delta ok">Enrolled students</div>
                    </a>

                    <a class="dash-stat-card" href="/learning_management/public/?url=super_admin_teacher_users">
                        <div class="dash-stat-top">
                            <div class="dash-stat-label">Teachers</div>
                            <div class="dash-stat-icon"><i class="fa fa-chalkboard-teacher"></i></div>
                        </div>
                        <div class="dash-stat-value"><?= number_format((int) $totalTeachers) ?></div>
                        <div class="dash-stat-delta ok">Registered accounts</div>
                    </a>

                    <a class="dash-stat-card" href="/learning_management/public/?url=activities">
                        <div class="dash-stat-top">
                            <div class="dash-stat-label">Subjects</div>
                            <div class="dash-stat-icon"><i class="fa fa-book"></i></div>
                        </div>
                        <div class="dash-stat-value"><?= number_format((int) $totalSubjects) ?></div>
                        <div class="dash-stat-delta ok">Offered this school year</div>
                    </a>

                    <a class="dash-stat-card" href="#" data-bs-toggle="modal" data-bs-target="#sectionsModal">
                        <div class="dash-stat-top">
                            <div class="dash-stat-label">Classes</div>
                            <div class="dash-stat-icon"><i class="fa fa-users"></i></div>
                        </div>
                        <div class="dash-stat-value"><?= number_format((int) $totalSections) ?></div>
                        <div class="dash-stat-delta ok">Click to view all classes</div>
                    </a>

                    <a class="dash-stat-card" href="/learning_management/public/?url=backup_restore">
                        <div class="dash-stat-top">
                            <div class="dash-stat-label">Last Backup</div>
                            <div class="dash-stat-icon <?= $backupFailed ? 'err' : '' ?>"><i class="fa fa-database"></i>
                            </div>
                        </div>
                        <div class="dash-stat-value">
                            <?= $lastBackup ? human_time_diff_dash($lastBackup['created_at']) : '—' ?>
                        </div>
                        <div class="dash-stat-delta <?= $backupFailed ? 'err' : ($lastBackup ? 'good' : 'warn') ?>">
                            <?= $lastBackup
                                ? ucfirst(htmlspecialchars($lastBackup['status'] ?? 'unknown'))
                                : 'No backups logged yet' ?>
                        </div>
                    </a>
                </div>

                <!-- ══════════════ ROW 1: User Overview | Learning Content ══════════════ -->
                <div class="charts-row charts-2 dash-row-first">

                    <div class="chart-card">
                        <div class="header">
                            <div class="header-left">
                                <p class="chart-card-title">User Overview</p>
                                <p class="chart-card-desc">Accounts by role</p>
                            </div>
                        </div>
                        <div class="dash-card-body">
                            <?php foreach ($userBars as $bar):
                                $pct = $bar['value'] > 0 ? max(3, round(($bar['value'] / $maxUsers) * 100)) : 0;
                                ?>
                                <div class="user-bar-row">
                                    <span class="user-bar-label">
                                        <i class="fa <?= $bar['icon'] ?>" style="color:<?= $bar['color'] ?>;"></i>
                                        <?= $bar['label'] ?>
                                    </span>
                                    <div class="section-bar-track">
                                        <div class="section-bar-fill"
                                            style="width:<?= $pct ?>%;background:<?= $bar['color'] ?>;"></div>
                                    </div>
                                    <span class="section-bar-val"><?= number_format($bar['value']) ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="chart-card">
                        <div class="header">
                            <div class="header-left">
                                <p class="chart-card-title">Learning Content</p>
                                <p class="chart-card-desc">Interactive content across all subjects</p>
                            </div>
                            <a href="/learning_management/public/?url=activities">Manage content</a>
                        </div>
                        <div class="dash-card-body">
                            <?php foreach ($contentRows as $row): ?>
                                <div class="content-count-row">
                                    <div class="content-count-icon"><i class="fa <?= $row['icon'] ?>"></i></div>
                                    <span class="content-count-label"><?= $row['label'] ?></span>
                                    <span class="content-count-val"><?= number_format($row['value']) ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- ══════════════ ROW 3: Academic Structure | System Status ══════════════ -->
                <div class="charts-row charts-2">

                    <div class="chart-card">
                        <div class="header">
                            <div class="header-left">
                                <p class="chart-card-title">Academic Structure</p>
                                <p class="chart-card-desc">Sections per grade level</p>
                            </div>
                        </div>
                        <div class="dash-card-body">
                            <?php if (empty($sectionsPerGrade)): ?>
                                <div class="empty-state">No grade levels set up yet.</div>
                            <?php else: ?>
                                <?php foreach ($sectionsPerGrade as $g): ?>
                                    <div class="content-count-row">
                                        <div class="content-count-icon"><i class="fa fa-layer-group"></i></div>
                                        <span class="content-count-label"><?= htmlspecialchars($g['grade_name']) ?></span>
                                        <span class="content-count-pill">
                                            <?= (int) $g['total'] ?> section<?= (int) $g['total'] === 1 ? '' : 's' ?>
                                        </span>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- ══════════════ ROW 2: Recent System Activity (full width) ══════════════ -->
                    <div class="chart-card dash-row">
                        <div class="header">
                            <div class="header-left">
                                <p class="chart-card-title">Recent System Activity</p>
                                <p class="chart-card-desc">Latest actions across the system</p>
                            </div>
                            <a href="/learning_management/public/?url=audit_logs">View audit trail</a>
                        </div>
                        <div class="dash-card-body">
                            <?php if (empty($activityLogs)): ?>
                                <div class="empty-state">No activity recorded yet.</div>
                            <?php else: ?>
                                <?php foreach (array_slice($activityLogs, 0, 6) as $log):
                                    $status = strtolower($log['status'] ?? 'success');
                                    ?>
                                    <div class="activity-feed-row">
                                        <span class="activity-feed-dot <?= htmlspecialchars($status) ?>"></span>
                                        <div class="activity-feed-text">
                                            <p><?= htmlspecialchars($log['description']) ?></p>
                                            <span><?= htmlspecialchars($log['user_name'] ?? 'system') ?></span>
                                        </div>
                                        <span class="activity-feed-time">
                                            <?= htmlspecialchars($log['time_ago'] ?? human_time_diff_dash($log['created_at'] ?? null)) ?>
                                        </span>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

            </main>
        </div>
    </div>

    <?php
    $sectionsByGrade = [];
    foreach ($sectionsList as $s) {
        $sectionsByGrade[$s['grade_name']][] = $s;
    }
    ?>
    <div class="modal fade" id="sectionsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content sections-modal">
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title">Sections</h5>
                        <p class="sections-modal-sub">
                            <?= count($sectionsList) ?> section
                            <?= count($sectionsList) === 1 ? '' : 's' ?>
                            <?= $selectedYear ? '· ' . htmlspecialchars($selectedYear['label']) : '' ?>
                        </p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <?php if (empty($sectionsList)): ?>
                        <div class="empty-state">No sections with enrolled students for this school year.</div>
                    <?php else: ?>
                        <input type="text" id="sectionsSearch" class="sections-search" placeholder="Search section...">
                        <?php foreach ($sectionsByGrade as $gradeName => $secs): ?>
                            <div class="sections-group">
                                <div class="sections-group-title">
                                    <?= htmlspecialchars($gradeName) ?>
                                    <span>
                                        <?= count($secs) ?>
                                    </span>
                                </div>
                                <?php foreach ($secs as $s): ?>
                                    <div class="sections-item" data-name="<?= htmlspecialchars(strtolower($s['section_name'])) ?>">
                                        <div class="content-count-icon"><i class="fa fa-users"></i></div>
                                        <span class="content-count-label">
                                            <?= htmlspecialchars($s['section_name']) ?>
                                        </span>
                                        <span class="content-count-pill">
                                            <?= (int) $s['students'] ?> student
                                            <?= (int) $s['students'] === 1 ? '' : 's' ?>
                                        </span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script defer src="../bootstrap_folder/js/bootstrap.bundle.min.js"></script>

    <script>
        (function () {
            const dd = document.getElementById('ayDd');
            document.getElementById('ayDdBtn').addEventListener('click', e => {
                e.stopPropagation();
                dd.classList.toggle('open');
            });
            document.addEventListener('click', () => dd.classList.remove('open'));
        })();

        const secSearch = document.getElementById('sectionsSearch');
        if (secSearch) {
            secSearch.addEventListener('input', () => {
                const q = secSearch.value.trim().toLowerCase();
                document.querySelectorAll('.sections-item').forEach(el => {
                    el.style.display = el.dataset.name.includes(q) ? '' : 'none';
                });
                document.querySelectorAll('.sections-group').forEach(g => {
                    const any = [...g.querySelectorAll('.sections-item')].some(el => el.style.display !== 'none');
                    g.style.display = any ? '' : 'none';
                });
            });
        }
    </script>

</body>

</html>