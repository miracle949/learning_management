<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Subject</title>
    <link rel="stylesheet" href="../css_folder/subjects.css">
    <link rel="stylesheet" href="../css_folder/components.css">
    <link rel="stylesheet" href="../bootstrap_folder/css/bootstrap.min.css">
    <link rel="stylesheet" href="../font-awesome-icon/css/all.min.css">
</head>

<body>

    <div class="container-fluid p-0">

        <?php include("../components/offcanvas.php"); ?>
        <?php include("../components/sidebar.php"); ?>

        <div class="rightbar">

            <?php
            require_once "../app/models/Students.php";
            $studentModel = new Students();

            date_default_timezone_set('Asia/Manila');

            $subject = $_GET['subject'] ?? null;
            $activeTab = (($_GET['tab'] ?? '') === 'classwork') ? 'classwork' : 'stream';

            if ($subject):
                // Pull subject info dynamically from DB — no hardcoded map needed
                $subjectInfo = $studentModel->getSubjectBySlug($subject);


                $subjectEnabled = $subjectInfo && $studentModel->isSubjectEnabledForStudent(
                    (int) $subjectInfo['id'],
                    (int) ($_SESSION['student_id'] ?? 0)
                );
                if ($subjectInfo && !$subjectEnabled) {
                    echo '<div style="padding:2rem;"><h3>This subject is not available.</h3>
          <p>It has not been enabled for your section yet.</p>
          <a href="/learning_management/public/?url=all_subjects">← Back to My Classes</a></div>';
                    $subjectInfo = null;
                }
                if ($subjectInfo):
                    $feedItems = $studentModel->getSubjectFeed($subject, $_SESSION['student_id'] ?? 0);
                    $teacher = $studentModel->getTeacherBySubjectAndSection(
                        (int) $subjectInfo['id'],
                        $studentModel->getStudentSectionId((int) ($_SESSION['student_id'] ?? 0))
                    );
                    $teacherName = $teacher['name'] ?? 'Unknown Instructor';

                    $nameParts = explode(' ', $teacherName);
                    $initials = '';
                    foreach ($nameParts as $part) {
                        if (!empty($part))
                            $initials .= strtoupper($part[0]);
                    }
                    $initials = substr($initials, 0, 2);
                    ?>

                    <style>

                    </style>

                    <!-- ── HERO BANNER — fully dynamic from DB ── -->

                    <div class="navbar-bread">
                        <div class="burger-notification">
                            <?php include("../components/burder-button.php"); ?>
                        </div>
                        <div class="bread-crambs">
                            Dashboard

                            <i class="fa fa-chevron-right"></i>

                            My Classes

                            <i class="fa fa-chevron-right"></i>

                            <b><?= htmlspecialchars($subjectInfo['subject_name']) ?></b>
                        </div>

                        <div class="notification">
                            <?php include("../components/navbar.php"); ?>
                        </div>
                    </div>

                    <a href="/learning_management/public/?url=all_subjects" class="mv-back-link">
                        <i class="fa fa-chevron-left"></i>
                        Back to My Classes
                    </a>
                    <div class="header">
                        <div class="module-title">
                            <div class="module-body">
                                <div class="module-body-child">
                                    <div class="module-links">
                                        <div class="module-description">
                                            <div class="module-nav"></div>
                                            <h1><?= htmlspecialchars($subjectInfo['subject_name']) ?></h1>
                                            <p><?= htmlspecialchars($subjectInfo['subject_description']) ?></p>

                                            <div class="icon-parent">
                                                <div class="icon">
                                                    <?= htmlspecialchars($initials) ?>
                                                </div>
                                                <div class="text">
                                                    <p>
                                                        <?= htmlspecialchars($teacherName) ?>
                                                    </p>
                                                    <span>CSS Teacher</span>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="module-buttons">
                                            <div class="speech-bubble">
                                                <strong>BonBon</strong>
                                                <p id="bonbonMessage"></p>
                                            </div>
                                            <img src="../images/robot-ai7.png" alt="">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <?php
                    // Pending classwork = not turned in AND deadline not passed yet
                    $cwPending = 0;
                    foreach ($feedItems as $fi) {
                        if ($fi['type'] !== 'assignment')
                            continue;
                        if (!empty($fi['submission_id']) || !empty($fi['attempt_id']))
                            continue;
                        if (!empty($fi['due_date'])) {
                            $fiDue = strtotime($fi['due_date'] . ' ' . ($fi['due_time'] ?: '23:59:59'));
                            if ($fiDue < time())
                                continue;
                        }
                        $cwPending++;
                    }
                    ?>

                    <!-- ── TABS NAV ── -->
                    <div class="subject-tabs">
                        <button class="subject-tab-btn <?= $activeTab === 'stream' ? 'active' : '' ?>"
                            data-tab="stream">Stream</button>
                        <button class="subject-tab-btn <?= $activeTab === 'classwork' ? 'active' : '' ?>" data-tab="classwork">
                            Classwork
                            <?php if ($cwPending > 0): ?>
                                <span class="tab-badge"
                                    title="<?= $cwPending ?> pending classwork"><?= $cwPending > 9 ? '9+' : $cwPending ?></span>
                            <?php endif; ?>
                        </button>
                    </div>

                    <!-- ── FEED ── -->
                    <div class="parent">
                        <div class="module-parent-progress">

                            <?php
                            $urlMap = [
                                'module' => 'module_view',
                                'assignment' => 'assignment_view',
                                'announcement' => 'announcement_view',
                            ];
                            $labelMap = [
                                'module' => 'Material',
                                'assignment' => 'Classwork',
                                'announcement' => 'Announcement',
                            ];

                            // Split feed into stream (modules + announcements) and classwork (assignments)
                            $streamItems = [];
                            $classworkItems = [];
                            foreach ($feedItems as $item) {
                                if ($item['type'] === 'assignment') {
                                    $classworkItems[] = $item;
                                } else {
                                    $streamItems[] = $item;
                                }
                            }
                            ?>

                            <!-- STREAM TAB -->
                            <div class="subject-tab-pane <?= $activeTab === 'stream' ? 'active' : '' ?>"
                                id="subject-tab-stream">

                                <?php
                                $totalMaterials = count(array_filter($streamItems, fn($i) => $i['type'] === 'module'));
                                $totalAnnouncements = count(array_filter($streamItems, fn($i) => $i['type'] === 'announcement'));
                                ?>

                                <!-- Filter chips -->
                                <div class="chip-scroll">
                                    <button type="button" class="chip-arrow left" aria-label="Scroll left">
                                        <i class="fa fa-chevron-left"></i>
                                    </button>

                                    <div class="stream-filter-bar">
                                        <button class="stream-chip active" data-filter="all"
                                            onclick="filterStream('all', this)">
                                            <i class="fa fa-bars" style="font-size:11px;"></i>
                                            All
                                            <!-- <span class="chip-count"><?= $totalMaterials ?></span> -->
                                        </button>
                                        <button class="stream-chip" data-filter="module" onclick="filterStream('module', this)">
                                            <i class="fa fa-book" style="font-size:11px;"></i>
                                            Materials
                                            <span class="chip-count"><?= $totalMaterials ?></span>
                                        </button>
                                        <button class="stream-chip" data-filter="announcement"
                                            onclick="filterStream('announcement', this)">
                                            <i class="fa fa-bell" style="font-size:11px;"></i>
                                            Announcements
                                            <span class="chip-count"><?= $totalAnnouncements ?></span>
                                        </button>
                                    </div>

                                    <button type="button" class="chip-arrow right" aria-label="Scroll right">
                                        <i class="fa fa-chevron-right"></i>
                                    </button>
                                </div><!-- /chip-scroll -->

                                <?php if (!empty($streamItems)): ?>
                                    <?php foreach ($streamItems as $item): ?>
                                        <?php
                                        $pageUrl = "/learning_management/public/?url={$urlMap[$item['type']]}&subject=" . urlencode($subject) . "&id={$item['id']}";
                                        $label = $labelMap[$item['type']] ?? $item['type'];
                                        $date = date('M j', strtotime($item['date']));
                                        $subtext = mb_strimwidth(strip_tags($item['subtext']), 0, 120, '...');
                                        $isAnnouncement = $item['type'] === 'announcement';
                                        ?>
                                        <a href="<?= $pageUrl ?>" data-feed-type="<?= $item['type'] ?>">
                                            <div class="module-progress">
                                                <div class="module-parent">
                                                    <div class="module-icon <?= $isAnnouncement ? 'announcement-icon' : '' ?>">
                                                        <i class="fa <?= $isAnnouncement ? 'fa-bell' : 'fa-layer-group' ?>"></i>
                                                    </div>
                                                    <div class="module-content">
                                                        <span
                                                            class="feed-type-label <?= $isAnnouncement ? 'announcement' : 'material' ?>">
                                                            <?= htmlspecialchars($label) ?>
                                                        </span>
                                                        <h3><?= htmlspecialchars($item['heading']) ?></h3>
                                                        <p><?= htmlspecialchars($subtext) ?></p>
                                                    </div>
                                                </div>
                                                <hr>
                                                <div class="module-date"
                                                    style="display:flex; justify-content:space-between; align-items:center;">
                                                    <p style="margin:0;">Date Received: <?= $date ?></p>
                                                </div>
                                            </div>
                                        </a>
                                    <?php endforeach; ?>
                                    <p id="stream-empty-msg"
                                        style="display:none; color:#aaa; padding:2rem; font-size:14px; text-align:center;">
                                        No items to show.
                                    </p>
                                <?php else: ?>
                                    <p style="color:#aaa; padding:2rem; font-size:14px; text-align:center;">No materials or
                                        announcements posted yet.</p>
                                <?php endif; ?>

                            </div><!-- /subject-tab-stream -->

                            <!-- CLASSWORK TAB -->
                            <div class="subject-tab-pane <?= $activeTab === 'classwork' ? 'active' : '' ?>"
                                id="subject-tab-classwork">
                                <?php
                                $cwTypes = [
                                    'seatwork' => ['Seatwork', 'fa-chair'],
                                    'homework' => ['Homework', 'fa-house'],
                                    'project' => ['Project', 'fa-diagram-project'],
                                    'quiz' => ['Quiz', 'fa-circle-question'],
                                    'exam' => ['Exam', 'fa-file-pen'],
                                    'performance' => ['Performance Task', 'fa-star'],
                                ];
                                $cwCounts = [];
                                foreach ($classworkItems as $cw) {
                                    $slug = strtolower(trim((string) ($cw['item_type'] ?? '')));
                                    if ($slug !== '') {
                                        $cwCounts[$slug] = ($cwCounts[$slug] ?? 0) + 1;
                                    }
                                }
                                ?>

                                <?php if (!empty($classworkItems)): ?>
                                    <div class="chip-scroll">
                                        <button type="button" class="chip-arrow left" aria-label="Scroll left">
                                            <i class="fa fa-chevron-left"></i>
                                        </button>

                                        <div class="stream-filter-bar">
                                            <button class="stream-chip active" data-filter="all"
                                                onclick="filterClasswork('all', this)">
                                                <i class="fa fa-bars" style="font-size:11px;"></i>
                                                All
                                                <span class="chip-count">
                                                    <?= count($classworkItems) ?>
                                                </span>
                                            </button>
                                            <?php foreach ($cwTypes as $slug => [$cwLabel, $cwIcon]):
                                                if (empty($cwCounts[$slug]))
                                                    continue; // only show types this class actually has ?>
                                                <button class="stream-chip" data-filter="<?= $slug ?>"
                                                    onclick="filterClasswork('<?= $slug ?>', this)">
                                                    <i class="fa <?= $cwIcon ?>" style="font-size:11px;"></i>
                                                    <?= $cwLabel ?>
                                                    <span class="chip-count">
                                                        <?= $cwCounts[$slug] ?>
                                                    </span>
                                                </button>
                                            <?php endforeach; ?>
                                        </div>

                                        <button type="button" class="chip-arrow right" aria-label="Scroll right">
                                            <i class="fa fa-chevron-right"></i>
                                        </button>
                                    </div><!-- /chip-scroll -->
                                <?php endif; ?>

                                <?php if (!empty($classworkItems)): ?>
                                    <?php foreach ($classworkItems as $item): ?>
                                        <?php
                                        $pageUrl = "/learning_management/public/?url={$urlMap[$item['type']]}&subject=" . urlencode($subject) . "&id={$item['id']}";
                                        $label = !empty($item['item_type'])
                                            ? ($item['item_type'] === 'Performance' ? 'Performance Task' : $item['item_type'])
                                            : ($labelMap[$item['type']] ?? $item['type']);
                                        $date = date('M j', strtotime($item['date']));
                                        $subtext = mb_strimwidth(strip_tags($item['subtext']), 0, 120, '...');

                                        // Overdue = has a due date that already passed AND nothing turned in
                                        $isSubmitted = !empty($item['submission_id']) || !empty($item['attempt_id']);
                                        $isOverdue = false;
                                        if (!$isSubmitted && !empty($item['due_date'])) {
                                            $dueTs = strtotime($item['due_date'] . ' ' . ($item['due_time'] ?: '23:59:59'));
                                            $isOverdue = $dueTs < time();
                                        }
                                        ?>
                                        <a href="<?= $pageUrl ?>"
                                            data-cw-type="<?= htmlspecialchars(strtolower(trim((string) ($item['item_type'] ?? '')))) ?>">
                                            <div class="module-progress">
                                                <div class="module-parent">
                                                    <div class="module-icon"><i class="fa fa-layer-group"></i></div>
                                                    <div class="module-content">
                                                        <span class="feed-type-label classwork">
                                                            <?= htmlspecialchars($label) ?>
                                                        </span>
                                                        <h3><?= htmlspecialchars($item['heading']) ?></h3>
                                                        <p><?= htmlspecialchars($subtext) ?></p>
                                                    </div>
                                                </div>
                                                <hr>
                                                <div class="module-date"
                                                    style="display:flex; justify-content:space-between; align-items:center;">
                                                    <p style="margin:0;">Date Received: <?= $date ?></p>

                                                    <?php if (isset($item['points_earned']) && $item['points_earned'] !== null): ?>
                                                        <?php
                                                        $percent = $item['total_points'] > 0 ? ($item['points_earned'] / $item['total_points']) * 100 : 0;
                                                        $scoreColor = $percent >= 75 ? 'var(--text-bright)' : 'var(--text-bright)';
                                                        ?>
                                                        <p style="margin:0; font-weight:700;">
                                                            <span
                                                                style="color:<?= $scoreColor ?>;"><?= (int) $item['points_earned'] ?></span>
                                                            <span style="color:var(--text-bright);"> /
                                                                <?= (int) $item['total_points'] ?></span>
                                                        </p>
                                                    <?php elseif ($isOverdue): ?>
                                                        <p class="overdue-label">Overdue</p>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </a>
                                    <?php endforeach; ?>
                                    <p id="classwork-empty-msg"
                                        style="display:none; color:#aaa; padding:2rem; font-size:14px; text-align:center;">
                                        No classwork in this type yet.
                                    </p>
                                <?php else: ?>
                                    <p style="color:#aaa; padding:2rem; font-size:14px; text-align:center;">No assignments yet.</p>
                                <?php endif; ?>
                            </div><!-- /subject-tab-classwork -->

                        </div><!-- /module-parent-progress -->
                    </div><!-- /parent -->

                    <?php
                else:
                    // Subject slug not found in DB
                    ?>
                    <div style="padding:2rem;">
                        <h3>Subject not found.</h3>
                        <p>The subject "<strong><?= htmlspecialchars($subject) ?></strong>" does not exist.</p>
                        <a href="/learning_management/public/?url=classes">← Back to Courses</a>
                    </div>
                    <?php
                endif;
            else:
                ?>
                <div style="padding:2rem;">
                    <h3>No subject selected.</h3>
                    <a href="/learning_management/public/?url=classes">← Browse Courses</a>
                </div>
            <?php endif; ?>

        </div><!-- /rightbar -->
    </div><!-- /container-fluid -->

    <script>
        (function typewriter() {
            const el = document.getElementById('bonbonMessage');
            if (!el) return;

            const message = "You're viewing <?= htmlspecialchars(addslashes($subjectInfo['subject_name'])) ?>, and access all your assignments, materials and announcements.";
            const speed = 20; // ms per character — lower = faster
            let i = 0;

            // cursor span that blinks while typing
            const cursor = document.createElement('span');
            cursor.className = 'typing-cursor';
            el.appendChild(cursor);

            function type() {
                if (i < message.length) {
                    cursor.insertAdjacentText('beforebegin', message.charAt(i));
                    i++;
                    setTimeout(type, speed);
                } else {
                    // remove cursor once finished (optional)
                    setTimeout(() => cursor.remove(), 1200);
                }
            }

            type();
        })();
    </script>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // TABS
            const tabBtns = document.querySelectorAll('.subject-tab-btn');
            const tabPanes = document.querySelectorAll('.subject-tab-pane');

            tabBtns.forEach(btn => {
                btn.addEventListener('click', function () {
                    tabBtns.forEach(b => b.classList.remove('active'));
                    tabPanes.forEach(p => p.classList.remove('active'));
                    this.classList.add('active');
                    history.replaceState(null, '', '?url=subjects&subject=<?= urlencode($subject) ?>&tab=' + this.dataset.tab);
                    document.getElementById('subject-tab-' + this.dataset.tab).classList.add('active');
                });
            });
        });

        // STREAM FILTER
        function filterStream(type, btn) {
            document.querySelectorAll('#subject-tab-stream .stream-chip').forEach(c => c.classList.remove('active'));
            btn.classList.add('active');

            const items = document.querySelectorAll('#subject-tab-stream a[data-feed-type]');
            let visible = 0;

            items.forEach(item => {
                const show = type === 'all' || item.dataset.feedType === type;
                item.style.display = show ? 'block' : 'none';
                if (show) visible++;
            });

            const empty = document.getElementById('stream-empty-msg');
            if (empty) empty.style.display = visible === 0 ? 'block' : 'none';
        }

        // CLASSWORK FILTER (by type)
        function filterClasswork(type, btn) {
            document.querySelectorAll('#subject-tab-classwork .stream-chip').forEach(c => c.classList.remove('active'));
            btn.classList.add('active');

            const items = document.querySelectorAll('#subject-tab-classwork a[data-cw-type]');
            let visible = 0;

            items.forEach(item => {
                const show = type === 'all' || item.dataset.cwType === type;
                item.style.display = show ? 'block' : 'none';
                if (show) visible++;
            });

            const empty = document.getElementById('classwork-empty-msg');
            if (empty) empty.style.display = visible === 0 ? 'block' : 'none';
        }

        // CHIP ROW ARROWS (shown only when the row can scroll)
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('.chip-scroll').forEach(function (wrap) {
                const bar = wrap.querySelector('.stream-filter-bar');
                const left = wrap.querySelector('.chip-arrow.left');
                const right = wrap.querySelector('.chip-arrow.right');
                if (!bar || !left || !right) return;

                function update() {
                    const max = bar.scrollWidth - bar.clientWidth;
                    left.classList.toggle('show', bar.scrollLeft > 4);
                    right.classList.toggle('show', max > 4 && bar.scrollLeft < max - 4);
                }

                left.addEventListener('click', function () {
                    bar.scrollBy({ left: -180, behavior: 'smooth' });
                });
                right.addEventListener('click', function () {
                    bar.scrollBy({ left: 180, behavior: 'smooth' });
                });

                bar.addEventListener('scroll', update, { passive: true });
                window.addEventListener('resize', update);

                // also fires when a hidden tab becomes visible
                if ('ResizeObserver' in window) new ResizeObserver(update).observe(bar);

                update();
            });
        });
    </script>

    <script defer src="../bootstrap_folder/js/bootstrap.bundle.min.js"></script>

</body>

</html>