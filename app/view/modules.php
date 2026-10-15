<!DOCTYPE html>
<html lang="en">


<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modules</title>
    <link rel="stylesheet" href="../css_folder/components.css">
    <link rel="stylesheet" href="../css_folder/modules.css">
    <link rel="stylesheet" href="../bootstrap_folder/css/bootstrap.min.css">
    <link rel="stylesheet" href="../font-awesome-icon/css/all.min.css">
</head>


<body>
    <div class="container-fluid p-0">


        <?php include("../components/offcanvas.php"); ?>
        <?php include("../components/sidebar.php"); ?>


        <div class="rightbar">


            <?php
            $moduleProgress = $moduleProgress ?? [];


            ?>


            <!-- ── TOP NAV ── -->
            <div class="navbar-bread">
                <div class="burger-notification">
                    <?php include("../components/burder-button.php"); ?>
                </div>
                <div class="bread-crambs">
                    Dashboard <i class="fa fa-chevron-right"></i> <b>Modules</b>
                </div>


                <div class="notification">
                    <!-- <button>
                                <i class="fa fa-bell"></i>
                            </button> -->
                    <?php include("../components/navbar.php"); ?>
                </div>
            </div>
            

            <?php
            // Count modules per subject for the badges
            $subjectCounts = [];
            foreach ($modules as $m) {
                $subjectCounts[$m['subject_code']] = ($subjectCounts[$m['subject_code']] ?? 0) + 1;
            }

            // Default subject: the one in the URL (?subject=css) if enrolled, otherwise the first enrolled subject
            $defaultSubject = $_GET['subject'] ?? ($enrolledSubjects[0]['subject_code'] ?? '');
            $validCodes = array_column($enrolledSubjects, 'subject_code');
            if (!in_array($defaultSubject, $validCodes, true)) {
                $defaultSubject = $enrolledSubjects[0]['subject_code'] ?? '';
            }

            // Split by group
            $electiveEnrolled = array_values(array_filter($enrolledSubjects, fn($s) => (int) ($s['is_core'] ?? 0) === 0));
            $coreEnrolled = array_values(array_filter($enrolledSubjects, fn($s) => (int) ($s['is_core'] ?? 0) === 1));

            $subjectGroupsUi = [];
            if ($electiveEnrolled)
                $subjectGroupsUi[] = ['label' => 'Elective Subjects', 'icon' => 'fa-book', 'items' => $electiveEnrolled];
            if ($coreEnrolled)
                $subjectGroupsUi[] = ['label' => 'Core Subjects', 'icon' => 'fa-graduation-cap', 'items' => $coreEnrolled];

            // Currently selected subject (for the button label)
            $selectedSubject = null;
            foreach ($enrolledSubjects as $es) {
                if ($es['subject_code'] === $defaultSubject) {
                    $selectedSubject = $es;
                    break;
                }
            }
            ?>
            <div class="subject-dropdown" id="subjectDropdown">
                <button type="button" class="subject-dropdown-toggle" id="subjectDropdownToggle" aria-haspopup="listbox"
                    aria-expanded="false">
                    <i class="fa fa-book-open"></i>
                    <span class="subject-dropdown-label" id="subjectDropdownLabel">
                        <?= htmlspecialchars($selectedSubject['subject_name'] ?? 'No subjects') ?>
                    </span>
                    <!-- <span class="subject-count" id="subjectDropdownCount">
                        <?= (int) ($subjectCounts[$selectedSubject['subject_code'] ?? ''] ?? 0) ?>
                    </span> -->
                    <i class="fa fa-chevron-down subject-dropdown-caret"></i>
                </button>

                <div class="subject-dropdown-menu" id="subjectDropdownMenu" role="listbox">
                    <?php foreach ($subjectGroupsUi as $grp): ?>
                        <div class="subject-group-label">
                            <i class="fa <?= $grp['icon'] ?>"></i> <?= $grp['label'] ?>
                        </div>
                        <?php foreach ($grp['items'] as $es): ?>
                            <button type="button" role="option"
                                class="subject-option<?= $es['subject_code'] === $defaultSubject ? ' active' : '' ?>"
                                data-subject="<?= htmlspecialchars($es['subject_code']) ?>"
                                data-name="<?= htmlspecialchars($es['subject_name']) ?>"
                                data-count="<?= (int) ($subjectCounts[$es['subject_code']] ?? 0) ?>">
                                <span class="subject-option-name"><?= htmlspecialchars($es['subject_name']) ?></span>
                            </button>
                        <?php endforeach; ?>
                    <?php endforeach; ?>

                    <?php if (empty($subjectGroupsUi)): ?>
                        <div class="subject-group-label">No subjects yet</div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="progress-text-mobile">
                <h2>You're doing great — keep the momentum going.</h2>
                <p>Keep learning to unlock more lessons and quizzes. You've completed
                    <b class="banner-modules">
                        <?= $overallProgress['completed'] ?> of
                        <?= $overallProgress['total'] ?> modules
                    </b>
                    stay consistent and you'll finish the rest in no time.
                </p>

                <?php
                $mRingC = 2 * M_PI * 52;
                $mRingOffset = $mRingC * (1 - $overallProgress['percentage'] / 100);
                ?>
                <div class="mobile-pct">
                    <div class="mobile-pct-ring">
                        <svg viewBox="0 0 120 120">
                            <circle class="ring-bg" cx="60" cy="60" r="52" />
                            <circle class="ring-fill mobile-ring-fill" cx="60" cy="60" r="52"
                                style="stroke-dasharray: <?= $mRingC ?>; stroke-dashoffset: <?= $mRingOffset ?>;" />
                        </svg>
                        <b class="banner-pct"><?= $overallProgress['percentage'] ?>%</b>
                    </div>

                    <div class="mobile-pct-text">
                        <span class="mobile-pct-label">Overall Progress</span>
                        <strong class="banner-modules">
                            <?= $overallProgress['completed'] ?> of <?= $overallProgress['total'] ?> modules
                        </strong>
                        <small>completed · keep it up!</small>
                    </div>

                    <img class="mobile-pct-bot" src="../images/robot-ai8.png" alt="">
                </div>
            </div>

            <div class="progress-banner">
                <div class="progress-text">
                    <!-- <div class="progress-nav">
                                <span class="pulse-dot"></span>Pick up right where you left off.
                            </div> -->
                    <h2>You're doing great — keep the momentum going.</h2>
                    <p>Keep learning to unlock more lessons and quizzes. You've completed
                        <b id="bannerModules"><?= $overallProgress['completed'] ?> of <?= $overallProgress['total'] ?>
                            modules</b> stay
                        consistent and you'll finish the rest in no time.
                    </p>


                    <!-- <div class="continue-learning">
                                <a href="#">Continue Learning <i class="fa fa-arrow-right"></i></a>
                            </div> -->


                </div>


                <?php
                $ringRadius = 52;
                $circumference = 2 * M_PI * $ringRadius;
                $ringOffset = $circumference - ($circumference * $overallProgress['percentage'] / 100);
                ?>
                <div class="progress-side">
                    <div class="speech-bubble">
                        <strong>BonBon</strong>


                        <p id="bonbonMessage"></p>


                    </div>
                    <img src="../images/robot-ai8.png" alt="">
                    <div class="progress-parent">
                        <div class="progress-ring-wrap">
                            <svg class="progress-ring" viewBox="0 0 120 120">
                                <defs>
                                    <linearGradient id="ringGradient" x1="0%" y1="0%" x2="100%" y2="100%">
                                        <stop offset="0%" stop-color="#EAF0F8" />
                                        <stop offset="100%" stop-color="#FFFFFF" />
                                    </linearGradient>
                                </defs>
                                <circle class="ring-bg" cx="60" cy="60" r="<?= $ringRadius ?>" />
                                <circle class="ring-fill" id="ringFill" cx="60" cy="60" r="<?= $ringRadius ?>"
                                    style="stroke-dasharray: <?= $circumference ?>; stroke-dashoffset: <?= $ringOffset ?>;" />
                            </svg>
                            <div class="ring-label">
                                <div class="ring-pct" id="ringPct">
                                    <?= $overallProgress['percentage'] ?>%
                                </div>
                                <div class="ring-sub">Overall Progress</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>


            <!-- ── STAT CARDS ── -->
            <div class="card-box-parent">
                <div class="card-box">
                    <div class="card-text">
                        <div class="data-head">Total Modules</div>
                        <p id="statTotal"><?= $totalModulesAll ?></p>
                        <span class="card-badge card-badge--green">
                            <i class="fa fa-arrow-up"></i> <span id="statTotalNote">Across <?= $enrolledClassesCount ?>
                                class<?= $enrolledClassesCount !== 1 ? 'es' : '' ?></span>
                        </span>
                    </div>
                    <div class="card-icon card-icon--modules"><i class="fa fa-layer-group"></i></div>
                </div>

                <div class="card-box">
                    <div class="card-text">
                        <div class="data-head">Quizzes</div>
                        <p id="statQuizzes"><?= $totalQuizzesAll ?></p>
                        <span class="card-badge card-badge--blue"><span
                                id="statQuizzesDone"><?= $completedQuizzesAll ?></span> Completed</span>
                    </div>
                    <div class="card-icon card-icon--quiz"><i class="fa fa-pen-to-square"></i></div>
                </div>

                <div class="card-box">
                    <div class="card-text">
                        <div class="data-head">Modules in progress</div>
                        <p id="statInProgress"><?= $inProgressModulesAll ?></p>
                        <span class="card-badge card-badge--orange">where you left off</span>
                    </div>
                    <div class="card-icon card-icon--progress"><i class="fa fa-spinner"></i></div>
                </div>

                <div class="card-box">
                    <div class="card-text">
                        <div class="data-head">Activities</div>
                        <p id="statActivities"><?= $totalActivitiesAll ?></p>
                        <span class="card-badge card-badge--green">
                            <i class="fa fa-arrow-up"></i> <span
                                id="statActivitiesWeek"><?= $activitiesThisWeek ?></span> this week
                        </span>
                    </div>
                    <div class="card-icon card-icon--percent"><i class="fa fa-chart-line"></i></div>
                </div>
            </div>


            <!-- ── FILTER TABS + SEARCH ── -->
            <div class="module-filter-bar">
                <div class="module-tabs">
                    <button class="tab-btn active" data-filter="all">
                        <i class="fa fa-book-open"></i>
                        All Modules</button>
                    <button class="tab-btn" data-filter="in-progress">
                        <i class="fa fa-hourglass-half"></i>
                        In Progress</button>
                    <button class="tab-btn" data-filter="not-started">
                        <i class="fa fa-pause"></i>
                        Not Started</button>
                    <button class="tab-btn" data-filter="completed">
                        <i class="fa fa-circle-check"></i>
                        Completed</button>
                </div>
                <div class="module-search">
                    <i class="fa fa-search"></i>
                    <input type="text" id="moduleSearchInput" placeholder="Search modules...">
                </div>
            </div>


            <!-- ── MODULE CARDS GRID ── -->
            <div class="modules-main">
                <div class="learning-module" id="moduleGrid">
                    <?php if (empty($modules)): ?>
                        <div class="modules-empty">
                            <i class="fa fa-book-open"></i>
                            <p>No interactive modules available yet.</p>
                        </div>
                    <?php else: ?>
                        <?php
                        $cardIconSets = [
                            ['bg' => '#E4FCFF', 'fg' => '#00A8CC', 'icon' => 'fa-book-open'],
                            ['bg' => '#E9F7FF', 'fg' => '#0EA5E9', 'icon' => 'fa-laptop-code'],
                            ['bg' => '#EAFBFA', 'fg' => '#0D9488', 'icon' => 'fa-microchip'],
                            ['bg' => '#EEF9FF', 'fg' => '#3B82F6', 'icon' => 'fa-network-wired'],
                            ['bg' => '#FDF4FF', 'fg' => '#A855F7', 'icon' => 'fa-code'],
                            ['bg' => '#FFF7ED', 'fg' => '#F97316', 'icon' => 'fa-layer-group'],
                        ];
                        ?>
                        <?php foreach ($modules as $i => $mod):
                            $cardIcon = $cardIconSets[$i % count($cardIconSets)];
                            $detailUrl = "/learning_management/public/?url=subject_lessons&subject=" . urlencode($mod['subject_code']) . "&id={$mod['id']}";
                            $count = $lessonCounts[$mod['id']] ?? 0;
                            $imgCount = $imageCounts[$mod['id']] ?? 0;
                            $vidCount = $videoCounts[$mod['id']] ?? 0;
                            $actCount = $activityCounts[$mod['id']] ?? 0;
                            $qzCount = $quizCounts[$mod['id']] ?? 0;
                            $ddCount = $dragDropCounts[$mod['id']] ?? 0;

                            $qzDone = $completedQuizCounts[$mod['id']] ?? 0;
                            $actWeek = $activitiesWeekCounts[$mod['id']] ?? 0;


                            // ✅ Progress-aware status: completed > in-progress > not-started
                            $prog = $moduleProgress[$mod['id']] ?? null;
                            $isFinished = $prog && (int) $prog['is_finished'] === 1;


                            $isStarted = in_array($mod['id'], $startedModuleIds);
                            $pct = $prog ? (float) $prog['completion_percentage'] : 0;
                            $pct = max(0, min(100, $pct)); // clamp for safety
                    
                            if ($isFinished) {
                                $statusAttr = 'completed';
                                $btnText = 'Review Module';
                                $btnClass = 'start-now-btn btn-completed';
                            } elseif ($pct > 0) {
                                // ✅ "In Progress" now means the student has actually made
                                // progress (pct > 0), not merely opened the module.
                                $statusAttr = 'in-progress';
                                $btnText = 'Continue Learning';
                                $btnClass = 'start-now-btn btn-continue';
                            } else {
                                // 0% — whether or not it was opened, it stays "Not Started"
                                // until real progress exists. Button still says "Continue"
                                // if they've opened it before, so it doesn't feel like a reset.
                                $statusAttr = 'not-started';
                                $btnText = $isStarted ? 'Continue Learning' : 'Start Now';
                                $btnClass = $isStarted ? 'start-now-btn btn-continue' : 'start-now-btn';
                            }
                            ?>
                            <div class="module-feed-card" data-status="<?= $statusAttr ?>" data-pct="<?= (float) $pct ?>"
                                data-subject="<?= htmlspecialchars($mod['subject_code']) ?>"
                                data-quizzes="<?= (int) $qzCount ?>" data-quizzes-done="<?= (int) $qzDone ?>"
                                data-activities="<?= (int) $actCount ?>" data-activities-week="<?= (int) $actWeek ?>"
                                data-title="<?= htmlspecialchars(strtolower($mod['title'])) ?>">


                                <div class="card-img" style="background:<?= $cardIcon['bg'] ?>;">
                                    <div class="card-text">
                                        <div class="module-banner-tag" style="color:<?= $cardIcon['fg'] ?>;">
                                            <?= htmlspecialchars($mod['subject_code']) ?>
                                        </div>
                                    </div>

                                    <i class="fa <?= $cardIcon['icon'] ?> main-icon" style="color:<?= $cardIcon['fg'] ?>;"></i>

                                    <?php if ($isFinished): ?>
                                        <span class="completed-pill">
                                            <i class="fa fa-circle-check"></i> Completed
                                        </span>
                                    <?php endif; ?>
                                </div>


                                <div class="card-body">
                                    <h3><?= htmlspecialchars($mod['title']) ?></h3>
                                    <p><?= htmlspecialchars(
                                        !empty($mod['description'])
                                        ? mb_strimwidth($mod['description'], 0, 100, '...')
                                        : 'No description available.'
                                    ) ?></p>


                                    <!-- ── CONTENT TYPE BADGES ── -->
                                    <div class="module-content-badges">
                                        <?php if ($count > 0): ?>
                                            <span class="content-badge badge--lesson">
                                                <i class="fa fa-book-open"></i>
                                                <?= $count ?> Lesson<?= $count !== 1 ? 's' : '' ?>
                                            </span>
                                        <?php endif; ?>
                                        <?php if ($vidCount > 0): ?>
                                            <span class="content-badge badge--video">
                                                <i class="fa fa-video"></i>
                                                <?= $vidCount ?> Video<?= $vidCount !== 1 ? 's' : '' ?>
                                            </span>
                                        <?php endif; ?>
                                        <?php if ($imgCount > 0): ?>
                                            <span class="content-badge badge--image">
                                                <i class="fa fa-image"></i>
                                                <?= $imgCount ?> Image<?= $imgCount !== 1 ? 's' : '' ?>
                                            </span>
                                        <?php endif; ?>
                                        <?php if ($actCount > 0): ?>
                                            <span class="content-badge badge--activity">
                                                <i class="fa fa-pen-to-square"></i>
                                                <?= $actCount ?> Activit<?= $actCount !== 1 ? 'ies' : 'y' ?>
                                            </span>
                                        <?php endif; ?>
                                        <?php if ($qzCount > 0): ?>
                                            <span class="content-badge badge--quiz">
                                                <i class="fa fa-circle-question"></i>
                                                <?= $qzCount ?> Quiz<?= $qzCount !== 1 ? 'zes' : '' ?>
                                            </span>
                                        <?php endif; ?>
                                        <?php $ddCount = $dragDropCounts[$mod['id']] ?? 0;
                                        if ($ddCount > 0): ?>
                                            <span class="content-badge badge--dragdrop">
                                                <i class="fa fa-arrows-alt"></i>
                                                <?= $ddCount ?> Drag and Drop<?= $ddCount !== 1 ? ' Games' : ' Game' ?>
                                            </span>
                                        <?php endif; ?>

                                        <?php $asCount = $arrangeStepsCounts[$mod['id']] ?? 0;
                                        if ($asCount > 0): ?>
                                            <span class="content-badge badge--arrangesteps">
                                                <i class="fa fa-arrows-up-down"></i>
                                                <?= $asCount ?> Arrange the Step<?= $asCount !== 1 ? 's' : '' ?>
                                            </span>
                                        <?php endif; ?>

                                        <?php $cpCount = $connectPairsCounts[$mod['id']] ?? 0;
                                        if ($cpCount > 0): ?>
                                            <span class="content-badge badge--connectpairs">
                                                <i class="fa fa-link"></i>
                                                <?= $cpCount ?> Connect the Dots
                                            </span>
                                        <?php endif; ?>
                                    </div>


                                    <!-- ── PER-MODULE PROGRESS BAR ── -->
                                    <!-- ── PER-MODULE PROGRESS BAR (segmented/dash style) ── -->
                                    <?php if ($prog):
                                        $totalSegments = 5;
                                        $filledSegments = (int) round(($pct / 100) * $totalSegments);
                                        $segmentClass = $isFinished ? ' completed' : '';
                                        ?>
                                        <div style="margin:4px 0 14px;">
                                            <div
                                                style="display:flex; justify-content:space-between; align-items:baseline; margin-bottom:6px;">
                                                <span
                                                    style="font-size:11px; font-weight:600; text-transform:uppercase; letter-spacing:.04em; color:#4A6B8A;">
                                                    Progress
                                                </span>
                                                <span
                                                    style="font-size:12.5px; font-weight:700; color:<?= $isFinished ? 'var(--neon-cyan)' : '#ff7a00' ?>;">
                                                    <?= (int) round($pct) ?>%
                                                </span>
                                            </div>
                                            <div class="segmented-progress">
                                                <?php for ($i = 1; $i <= $totalSegments; $i++): ?>
                                                    <div class="segment<?= $i <= $filledSegments ? ' filled' . $segmentClass : '' ?>">
                                                    </div>
                                                <?php endfor; ?>
                                            </div>
                                        </div>
                                    <?php endif; ?>


                                    <button class="<?= $btnClass ?>" data-module-id="<?= (int) $mod['id'] ?>"
                                        data-href="<?= htmlspecialchars($detailUrl) ?>" onclick="handleModuleStart(this)">
                                        <?= $btnText ?> <i class="fa fa-arrow-right"></i>
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>


                <!-- Empty state for filtering -->
                <div class="modules-empty filter-empty" id="filterEmpty" style="display:none;">
                    <i class="fa fa-filter"></i>
                    <p>No modules match this filter.</p>
                </div>


                <!-- ── PAGINATION ── -->
                <div class="modules-pagination" id="modulesPagination" style="display:none;">
                    <button class="page-nav-btn" id="pagePrevBtn" type="button">
                        <i class="fa fa-chevron-left"></i>
                    </button>
                    <div class="page-numbers" id="pageNumbers"></div>
                    <button class="page-nav-btn" id="pageNextBtn" type="button">
                        <i class="fa fa-chevron-right"></i>
                    </button>
                </div>
            </div>
        </div>


    </div>




    <script>
        var bonbonTimer = null;
        function typeBonbon(message) {
            var el = document.getElementById('bonbonMessage');
            if (!el) return;
            clearTimeout(bonbonTimer);
            el.textContent = '';
            var cursor = document.createElement('span');
            cursor.className = 'typing-cursor';
            el.appendChild(cursor);
            var i = 0;
            (function step() {
                if (i < message.length) {
                    cursor.insertAdjacentText('beforebegin', message.charAt(i++));
                    bonbonTimer = setTimeout(step, 28);
                } else {
                    bonbonTimer = setTimeout(function () { cursor.remove(); }, 1200);
                }
            })();
        }
    </script>


    <script>
        var currentFilter = 'all';
        var currentSearch = '';

        var currentSubject = <?= json_encode($defaultSubject) ?>;

        var statEls = {
            total: document.getElementById('statTotal'),
            totalNote: document.getElementById('statTotalNote'),
            quizzes: document.getElementById('statQuizzes'),
            quizzesDone: document.getElementById('statQuizzesDone'),
            inProgress: document.getElementById('statInProgress'),
            activities: document.getElementById('statActivities'),
            activitiesWeek: document.getElementById('statActivitiesWeek')
        };
        var statOriginal = {};
        Object.keys(statEls).forEach(function (k) { statOriginal[k] = statEls[k].textContent; });

        function updateStats() {
            var bTotal = 0, bDone = 0, bSum = 0;
            var inProg = 0, quizzes = 0, quizzesDone = 0, acts = 0, actsWeek = 0;

            document.querySelectorAll('.module-feed-card').forEach(function (card) {
                if (card.dataset.subject !== currentSubject) return;
                bTotal++;
                bSum += parseFloat(card.dataset.pct) || 0;
                if (card.dataset.status === 'completed') bDone++;
                if (card.dataset.status === 'in-progress') inProg++;
                quizzes += parseInt(card.dataset.quizzes, 10) || 0;
                quizzesDone += parseInt(card.dataset.quizzesDone, 10) || 0;
                acts += parseInt(card.dataset.activities, 10) || 0;
                actsWeek += parseInt(card.dataset.activitiesWeek, 10) || 0;
            });

            var bPct = bTotal ? Math.round(bSum / bTotal) : 0;
            var name = document.getElementById('subjectDropdownLabel').textContent.trim();

            // Banner
            document.querySelectorAll('#bannerModules, .banner-modules').forEach(function (el) {
                el.textContent = bDone + ' of ' + bTotal + ' modules';
            });

            document.getElementById('ringPct').textContent = bPct + '%';

            document.querySelectorAll('.banner-pct').forEach(function (el) {
                el.textContent = bPct + '%';
            });

            document.getElementById('ringFill').style.strokeDashoffset = (2 * Math.PI * 52) * (1 - bPct / 100);

            document.querySelectorAll('.mobile-ring-fill').forEach(function (el) {
                el.style.strokeDashoffset = (2 * Math.PI * 52) * (1 - bPct / 100);
            });

            // Stat cards (now per subject)
            statEls.total.textContent = bTotal;
            statEls.totalNote.textContent = 'In this subject';
            statEls.quizzes.textContent = quizzes;
            statEls.quizzesDone.textContent = quizzesDone;
            statEls.inProgress.textContent = inProg;
            statEls.activities.textContent = acts;
            statEls.activitiesWeek.textContent = actsWeek;

            // BonBon message
            var msg;
            if (bTotal === 0) msg = 'No modules in ' + name + ' yet. Check back soon!';
            else if (bPct >= 100) msg = 'Amazing! You finished every module in ' + name + '.';
            else if (bPct > 0) msg = "You're " + bPct + '% through ' + name + '. Keep going, you can reach 100%!';
            else msg = 'Ready to start ' + name + "? Pick a module and let's go!";
            typeBonbon(msg);
        }

        var ddWrap = document.getElementById('subjectDropdown');
        var ddToggle = document.getElementById('subjectDropdownToggle');
        var ddLabel = document.getElementById('subjectDropdownLabel');

        // ── Banner for the selected subject ──
        var bTotal = 0, bDone = 0, bSum = 0;
        document.querySelectorAll('.module-feed-card').forEach(function (card) {
            if (card.dataset.subject !== currentSubject) return;
            bTotal++;
            bSum += parseFloat(card.dataset.pct) || 0;
            if (card.dataset.status === 'completed') bDone++;
        });
        var bPct = bTotal ? Math.round(bSum / bTotal) : 0;
        var name = document.getElementById('subjectDropdownLabel').textContent.trim();

        document.getElementById('bannerModules').textContent = bDone + ' of ' + bTotal + ' modules';
        document.getElementById('ringPct').textContent = bPct + '%';
        document.getElementById('ringFill').style.strokeDashoffset = (2 * Math.PI * 52) * (1 - bPct / 100);

        var msg;
        if (bTotal === 0) msg = 'No modules in ' + name + ' yet. Check back soon!';
        else if (bPct >= 100) msg = 'Amazing! You finished every module in ' + name + '.';
        else if (bPct > 0) msg = "You're " + bPct + '% through ' + name + '. Keep going, you can reach 100%!';
        else msg = 'Ready to start ' + name + "? Pick a module and let's go!";
        typeBonbon(msg);

        var ddWrap = document.getElementById('subjectDropdown');
        var ddToggle = document.getElementById('subjectDropdownToggle');
        var ddLabel = document.getElementById('subjectDropdownLabel');

        function closeSubjectDropdown() {
            ddWrap.classList.remove('open');
            ddToggle.setAttribute('aria-expanded', 'false');
        }

        ddToggle.addEventListener('click', function (e) {
            e.stopPropagation();
            var isOpen = ddWrap.classList.toggle('open');
            ddToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });

        document.addEventListener('click', function (e) {
            if (!ddWrap.contains(e.target)) closeSubjectDropdown();
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') closeSubjectDropdown();
        });

        document.querySelectorAll('.subject-option').forEach(function (opt) {
            opt.addEventListener('click', function () {
                closeSubjectDropdown();   // close immediately

                document.querySelectorAll('.subject-option').forEach(function (o) { o.classList.remove('active'); });
                opt.classList.add('active');

                ddLabel.textContent = opt.dataset.name;

                currentSubject = opt.dataset.subject;
                currentPage = 1;
                applyFilters();
                updateStats();
            });
        });

        var currentPage = 1;
        var PER_PAGE = 10;


        document.querySelectorAll('.tab-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                document.querySelectorAll('.tab-btn').forEach(function (b) { b.classList.remove('active'); });
                btn.classList.add('active');
                currentFilter = btn.dataset.filter;
                currentPage = 1;
                applyFilters();
            });
        });


        document.getElementById('moduleSearchInput').addEventListener('input', function () {
            currentSearch = this.value.trim().toLowerCase();
            currentPage = 1;
            applyFilters();
        });


        document.getElementById('pagePrevBtn').addEventListener('click', function () {
            if (currentPage > 1) {
                currentPage--;
                applyFilters();
            }
        });


        document.getElementById('pageNextBtn').addEventListener('click', function () {
            currentPage++;
            applyFilters();
        });


        function applyFilters() {
            var cards = document.querySelectorAll('.module-feed-card');
            var matching = [];


            cards.forEach(function (card) {
                var status = card.dataset.status;
                var title = card.dataset.title;


                var matchesFilter = currentFilter === 'all' || status === currentFilter;
                var matchesSearch = currentSearch === '' || title.indexOf(currentSearch) !== -1;
                var matchesSubject = currentSubject === 'all' || card.dataset.subject === currentSubject;

                if (matchesFilter && matchesSearch && matchesSubject) {
                    matching.push(card);
                } else {
                    card.style.display = 'none';
                }
            });


            var totalPages = Math.max(1, Math.ceil(matching.length / PER_PAGE));
            if (currentPage > totalPages) currentPage = totalPages;


            var start = (currentPage - 1) * PER_PAGE;
            var end = start + PER_PAGE;


            matching.forEach(function (card, i) {
                card.style.display = (i >= start && i < end) ? '' : 'none';
            });


            document.getElementById('filterEmpty').style.display = matching.length === 0 ? 'flex' : 'none';
            document.getElementById('moduleGrid').style.display = matching.length === 0 ? 'none' : '';


            renderPagination(totalPages, matching.length);
        }


        function renderPagination(totalPages, matchCount) {
            var pagBar = document.getElementById('modulesPagination');
            var numsWrap = document.getElementById('pageNumbers');
            var prevBtn = document.getElementById('pagePrevBtn');
            var nextBtn = document.getElementById('pageNextBtn');


            if (matchCount === 0 || totalPages <= 1) {
                pagBar.style.display = 'none';
                return;
            }


            pagBar.style.display = 'flex';
            prevBtn.disabled = (currentPage === 1);
            nextBtn.disabled = (currentPage === totalPages);


            numsWrap.innerHTML = '';
            for (var p = 1; p <= totalPages; p++) {
                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'page-num-btn' + (p === currentPage ? ' active' : '');
                btn.textContent = p;
                btn.addEventListener('click', (function (page) {
                    return function () {
                        currentPage = page;
                        applyFilters();
                    };
                })(p));
                numsWrap.appendChild(btn);
            }
        }


        applyFilters();
        updateStats();


        // Always logs the open — whether the module is not-started, in-progress,
        // or completed — so every module open shows up in "My Recent Activity"
        // on the dashboard, the same way lesson opens already do. The backend's
        // 30-minute cooldown inside logActivity() stops duplicate spam if the
        // student re-opens the same module repeatedly in a short window.
        function handleModuleStart(btn) {
            var moduleId = btn.dataset.moduleId;
            var href = btn.dataset.href;
            var isStarted = btn.classList.contains('btn-continue') || btn.classList.contains('btn-completed');


            // Only show the "Starting..." loading state for brand-new modules;
            // continue/review should feel instant.
            if (!isStarted) {
                btn.disabled = true;
                btn.innerHTML = 'Starting... <i class="fa fa-spinner fa-spin"></i>';
            }


            var fd = new FormData();
            fd.append('module_id', moduleId);
            fetch('/learning_management/public/?url=mark_module_started', {
                method: 'POST',
                body: fd
            })
                .then(function (res) { return res.json(); })
                .then(function () {
                    window.location.href = href;
                })
                .catch(function () {
                    window.location.href = href;
                });
        }
    </script>


    <script defer src="../bootstrap_folder/js/bootstrap.bundle.min.js"></script>
</body>


</html>