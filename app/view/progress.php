<?php
$ringR = 52;
$ringC = 2 * M_PI * $ringR;
$ringPct = max(0, min(100, (int) ($overallProgressPercent ?? 0)));
$ringOffset = $ringC * (1 - $ringPct / 100);

// ── Subject dropdown ──
$enrolledSubjects = $enrolledSubjects ?? [];
$moduleTotalsBySubject = $moduleTotalsBySubject ?? [];

$subjectCounts = [];
foreach ([$completedAssignments, $pendingAssignments, $missingAssignments] as $list) {
    foreach ($list as $a) {
        $c = $a['subject_code'];
        $subjectCounts[$c] = ($subjectCounts[$c] ?? 0) + 1;
    }
}

// Split by group
$electiveEnrolled = array_values(array_filter($enrolledSubjects, fn($s) => (int) ($s['is_core'] ?? 0) === 0));
$coreEnrolled = array_values(array_filter($enrolledSubjects, fn($s) => (int) ($s['is_core'] ?? 0) === 1));

$subjectGroupsUi = [];
if ($electiveEnrolled)
    $subjectGroupsUi[] = ['label' => 'Elective Subjects', 'icon' => 'fa-book', 'items' => $electiveEnrolled];
if ($coreEnrolled)
    $subjectGroupsUi[] = ['label' => 'Core Subjects', 'icon' => 'fa-graduation-cap', 'items' => $coreEnrolled];

$orderedSubjects = array_merge($electiveEnrolled, $coreEnrolled);
$validCodes = array_column($orderedSubjects, 'subject_code');
$defaultSubject = $_GET['subject'] ?? ($validCodes[0] ?? '');
if (!in_array($defaultSubject, $validCodes, true)) {
    $defaultSubject = $validCodes[0] ?? '';
}

$selectedSubject = null;
foreach ($orderedSubjects as $es) {
    if ($es['subject_code'] === $defaultSubject) {
        $selectedSubject = $es;
        break;
    }
}

// ══════════════════════════════════════════════════════════════
// BONBON STUDY TIPS — strengths & weaknesses per subject
// Built from lesson quiz + game scores ($lessonInsights) and classworks.
// ══════════════════════════════════════════════════════════════
$lessonInsights = $lessonInsights ?? [];
$STRONG_AT = 75;   // lesson average at or above this = strength
$kindLabel = [
    'quiz' => 'Quiz',
    'dragdrop' => 'Drag & Drop',
    'arrange' => 'Arrange the Steps',
    'connect' => 'Connect the Dots',
];

// group items by subject → lesson
$bySubjLesson = [];
foreach ($lessonInsights as $r) {
    $code = $r['subject_code'];
    $lid = (int) $r['lesson_id'];
    if (!isset($bySubjLesson[$code][$lid])) {
        $bySubjLesson[$code][$lid] = [
            'lesson' => preg_replace('/^Lesson\s*\d+\s*:\s*/i', '', (string) $r['lesson_title']),
            'module' => (string) $r['module_title'],
            'url' => '/learning_management/public/?url=subject_lessons&subject=' . urlencode($code)
                . '&id=' . (int) $r['module_id'] . '&lesson=' . $lid,
            'items' => [],
        ];
    }
    $bySubjLesson[$code][$lid]['items'][] = [
        'label' => ($kindLabel[$r['kind']] ?? 'Activity') . ': ' . $r['item_title'],
        'pct' => (int) $r['percentage'],
    ];
}

$insights = [];   // [subject_code => ['strong'=>[], 'focus'=>[], 'tips'=>[], 'message'=>string]]
foreach ($orderedSubjects as $es) {
    $code = $es['subject_code'];
    $strong = [];
    $focus = [];
    foreach ($bySubjLesson[$code] ?? [] as $L) {
        $pcts = array_column($L['items'], 'pct');
        $L['avg'] = (int) round(array_sum($pcts) / max(1, count($pcts)));
        usort($L['items'], fn($a, $b) => $a['pct'] <=> $b['pct']);   // weakest item first
        if ($L['avg'] >= $STRONG_AT)
            $strong[] = $L;
        else
            $focus[] = $L;
    }
    usort($strong, fn($a, $b) => $b['avg'] <=> $a['avg']);
    usort($focus, fn($a, $b) => $a['avg'] <=> $b['avg']);

    // classwork reminders for this subject
    $tips = [];
    $missing = count(array_filter($missingAssignments, fn($a) => $a['subject_code'] === $code));
    $notYet = count(array_filter($pendingAssignments, fn($a) => $a['subject_code'] === $code));
    if ($missing)
        $tips[] = ['icon' => 'fa-triangle-exclamation', 'tone' => 'bad', 'text' => "You have {$missing} missing classwork" . ($missing > 1 ? 's' : '') . '. Ask your teacher if you can still pass ' . ($missing > 1 ? 'them' : 'it') . '.'];
    if ($notYet)
        $tips[] = ['icon' => 'fa-clock', 'tone' => 'warn', 'text' => "{$notYet} classwork" . ($notYet > 1 ? 's are' : ' is') . ' still waiting for you. Finish ' . ($notYet > 1 ? 'them' : 'it') . ' before the due date.'];
    $typeScores = [];
    foreach ($completedAssignments as $a) {
        if ($a['subject_code'] !== $code || $a['points_earned'] === null || (int) $a['total_points'] <= 0)
            continue;
        $t = trim((string) ($a['type'] ?? '')) ?: 'Classwork';
        $typeScores[$t][] = $a['points_earned'] / $a['total_points'] * 100;
    }
    $lowType = null;
    $lowAvg = 101;
    foreach ($typeScores as $t => $list) {
        $avg = array_sum($list) / count($list);
        if ($avg < $lowAvg) {
            $lowAvg = $avg;
            $lowType = $t;
        }
    }
    if ($lowType !== null && $lowAvg < $STRONG_AT)
        $tips[] = ['icon' => 'fa-chart-line', 'tone' => 'warn', 'text' => 'Your ' . ($lowType === 'Performance' ? 'Performance Task' : $lowType) . ' scores are lower (' . (int) round($lowAvg) . '% average). Review your teacher\'s feedback on them.'];

    // what BonBon says
    if (!$strong && !$focus) {
        $msg = "Take a lesson quiz or game and I'll tell you what you're great at and what to review next!";
    } elseif ($strong && $focus) {
        $msg = 'Nice work on "' . $strong[0]['lesson'] . '"! Let\'s spend more time on "' . $focus[0]['lesson'] . '". That\'s where your score is lowest (' . $focus[0]['avg'] . '%).';
    } elseif ($strong) {
        $msg = "Amazing! You're doing great in every lesson you've tried. Keep going and finish the rest of the module!";
    } else {
        $msg = 'Don\'t worry, we\'ll fix this together! Re-read "' . $focus[0]['lesson'] . '", then try its quiz or game again.';
    }
    if ($missing)
        $msg .= " Also, don't forget your {$missing} missing classwork" . ($missing > 1 ? 's' : '') . '.';

    $insights[$code] = ['strong' => array_slice($strong, 0, 4), 'focus' => array_slice($focus, 0, 4), 'tips' => $tips, 'message' => $msg];
}
$bonbonMessages = array_map(fn($i) => $i['message'], $insights);

// ══════════════════════════════════════════════════════════════
// CLASSWORKS — grouped by category
// ══════════════════════════════════════════════════════════════
if (!function_exists('cwCategory')) {
    function cwCategory(array $a): string
    {
        $t = strtolower(trim((string) ($a['type'] ?? '')));
        if ($t === '') {   // no type saved → guess from the title
            $t = strtolower((string) ($a['task'] ?? ''));
        }
        if (preg_match('/quiz|exam|test/', $t))
            return 'quiz';
        if (preg_match('/performance/', $t))
            return 'performance';
        if (preg_match('/project/', $t))
            return 'project';
        if (preg_match('/essay/', $t))
            return 'essay';
        if (preg_match('/seatwork|activity|exercise|lab/', $t))
            return 'seatwork';
        if (preg_match('/homework|assignment/', $t))
            return 'homework';
        return 'other';
    }
}
$cwGroupsMeta = [
    'quiz' => ['Quizzes & Exams', 'fa-square-check', '#5533cc'],
    'performance' => ['Performance Tasks', 'fa-star', '#e08e00'],
    'seatwork' => ['Seatworks & Activities', 'fa-pen-to-square', '#0EA5E9'],
    'homework' => ['Assignments & Homework', 'fa-house-laptop', '#0077cc'],
    'project' => ['Projects', 'fa-diagram-project', '#7c3aed'],
    'essay' => ['Essays', 'fa-feather-pointed', '#1D9E75'],
    'other' => ['Other Classworks', 'fa-file-lines', '#64748b'],
];
$cwGroups = array_fill_keys(array_keys($cwGroupsMeta), []);
// status order inside a group: what needs action first
foreach ($missingAssignments as $a)
    $cwGroups[cwCategory($a)][] = ['a' => $a, 'state' => 'missing'];
foreach ($pendingAssignments as $a)
    $cwGroups[cwCategory($a)][] = ['a' => $a, 'state' => 'todo'];
foreach ($completedAssignments as $a) {
    $graded = isset($a['points_earned']) && $a['points_earned'] !== null;
    $cwGroups[cwCategory($a)][] = ['a' => $a, 'state' => $graded ? 'graded' : 'review'];
}
?>
<?php
if (!function_exists('cwRenderRow')) {
    function cwRenderRow(array $row, string $gIcon): void
    {
        $a = $row['a'];
        $state = $row['state'];
        $pct = null;
        if ($state === 'graded' && (int) $a['total_points'] > 0)
            $pct = (int) round(($a['points_earned'] / $a['total_points']) * 100);
        if ($state === 'missing')
            $pct = 0;
        $typeLabel = trim((string) ($a['type'] ?? ''));
        if ($typeLabel === 'Performance')
            $typeLabel = 'Performance Task';
        ?>
        <div class="progress-row cw-row cw-row--<?= $state ?>" data-subject="<?= htmlspecialchars($a['subject_code']) ?>"
            data-kind="assignment" data-done="<?= in_array($state, ['graded', 'review'], true) ? 1 : 0 ?>"
            data-pct="<?= $state === 'graded' && $pct !== null ? $pct : '' ?>">
            <div class="row-icon cw-row-icon"><i class="fa <?= $gIcon ?>"></i></div>
            <div class="row-info">
                <div class="row-title"><?= htmlspecialchars($a['task']) ?></div>
                <div class="row-sub">
                    <?php if ($typeLabel !== ''): ?>
                        <span class="cw-type"><?= htmlspecialchars($typeLabel) ?></span>
                    <?php endif; ?>
                    <?php if ($state === 'graded' || $state === 'review'): ?>
                        Submitted <?= date('M d', strtotime($a['submitted_at'])) ?>
                        <?php if ($state === 'graded'): ?>
                            ·
                            <?= rtrim(rtrim(number_format((float) $a['points_earned'], 2), '0'), '.') ?>/<?= (int) $a['total_points'] ?>
                            pts
                        <?php endif; ?>
                    <?php elseif ($state === 'todo'): ?>
                        Due <?= $a['due_date'] ? date('M d', strtotime($a['due_date'])) : 'anytime' ?>
                    <?php else: ?>
                        Was due <?= date('M d', strtotime($a['due_date'])) ?>
                    <?php endif; ?>
                </div>
            </div>
            <?php if ($state === 'graded'): ?>
                <span class="status-pill status-pill--passed">Graded</span>
            <?php elseif ($state === 'review'): ?>
                <span class="status-pill status-pill--review">Pending Review</span>
            <?php elseif ($state === 'todo'): ?>
                <span class="status-pill status-pill--pending">Not Submitted</span>
            <?php else: ?>
                <span class="status-pill status-pill--failed">Missing</span>
            <?php endif; ?>
            <div class="row-pct<?= $pct !== null && $pct < 60 ? ' is-low' : '' ?>">
                <?= $pct === null ? '—' : $pct . '%' ?>
            </div>
        </div>
        <?php
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Progress</title>
    <link rel="stylesheet" href="../css_folder/progress.css">
    <link rel="stylesheet" href="../css_folder/components.css">
    <link rel="stylesheet" href="../bootstrap_folder/css/bootstrap.min.css">
    <link rel="stylesheet" href="../font-awesome-icon/css/all.min.css">

    <style>

    </style>
</head>

<body>

    <div class="container-fluid p-0">

        <?php include("../components/offcanvas.php"); ?>
        <?php include("../components/sidebar.php"); ?>

        <div class="rightbar">

            <!-- ── TOP NAV ── -->
            <div class="navbar-bread">
                <div class="burger-notification">
                    <?php include("../components/burder-button.php"); ?>
                </div>
                <div class="bread-crambs">
                    Dashboard <i class="fa fa-chevron-right"></i> <b>Progress</b>
                </div>
                <div class="notification">
                    <?php include("../components/navbar.php"); ?>
                </div>
            </div>

            <!-- ═══════════════ SUBJECT TABS ═══════════════ -->
            <div class="subject-dropdown" id="subjectDropdown">
                <button type="button" class="subject-dropdown-toggle" id="subjectDropdownToggle" aria-haspopup="listbox"
                    aria-expanded="false">
                    <i class="fa fa-book-open"></i>
                    <span class="subject-dropdown-label" id="subjectDropdownLabel">
                        <?= htmlspecialchars($selectedSubject['subject_name'] ?? 'No subjects') ?>
                    </span>
                    <i class="fa fa-chevron-down subject-dropdown-caret"></i>
                </button>

                <div class="subject-dropdown-menu" id="subjectDropdownMenu" role="listbox">
                    <?php foreach ($subjectGroupsUi as $grp): ?>
                        <div class="subject-group-label">
                            <i class="fa <?= $grp['icon'] ?>"></i> <?= $grp['label'] ?>
                        </div>
                        <?php foreach ($grp['items'] as $es):
                            $cnt = $subjectCounts[$es['subject_code']] ?? 0; ?>
                            <button type="button" role="option"
                                class="subject-option<?= $es['subject_code'] === $defaultSubject ? ' active' : '' ?>"
                                data-subject="<?= htmlspecialchars($es['subject_code']) ?>"
                                data-name="<?= htmlspecialchars($es['subject_name']) ?>" data-count="<?= (int) $cnt ?>">
                                <span class="subject-option-name"><?= htmlspecialchars($es['subject_name']) ?></span>
                            </button>
                        <?php endforeach; ?>
                    <?php endforeach; ?>

                    <?php if (empty($subjectGroupsUi)): ?>
                        <div class="subject-group-label">No subjects yet</div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- ═══════════════ MOBILE HEADING + PROGRESS CARD ═══════════════ -->
            <div class="progress-text-mobile">
                <h2>My Progress</h2>
                <p>Track your assignments, quizzes, and modules all in one place. Keep going —
                    every completed activity brings you closer to finishing strong.</p>

                <div class="mobile-pct">
                    <div class="mobile-pct-ring">
                        <svg viewBox="0 0 120 120">
                            <circle class="ring-bg" cx="60" cy="60" r="<?= $ringR ?>" />
                            <circle class="ring-fill mobile-ring-fill" cx="60" cy="60" r="<?= $ringR ?>"
                                stroke-dasharray="<?= $ringC ?>" stroke-dashoffset="<?= $ringOffset ?>" />
                        </svg>
                        <b id="mobileRingPct">
                            <?= $ringPct ?>%
                        </b>
                    </div>

                    <div class="mobile-pct-text">
                        <span class="mobile-pct-label">Overall Progress</span>
                        <strong id="mobileModules">
                            <?= (int) $completeModules ?> of
                            <?= (int) $totalModulesEnrolled ?> modules
                        </strong>
                        <small>completed · keep it up!</small>
                    </div>

                    <img class="mobile-pct-bot" src="../images/robot-lesson1.png" alt="">
                </div>
            </div>

            <!-- ═══════════════ HERO BANNER ═══════════════ -->
            <div class="progress-hero">
                <div class="progress-hero-text">
                    <h1>My Progress</h1>
                    <p>Track your assignments, quizzes, and modules all in one place. Keep going —
                        every completed activity brings you closer to finishing strong.</p>
                </div>
                <div class="progress-side">
                    <div class="speech-bubble">
                        <strong>BonBon</strong>


                        <p id="bonbonMessage"></p>


                    </div>
                    <img src="../images/robot-lesson1.png" alt="">
                    <div class="progress-hero-ring">
                        <svg viewBox="0 0 120 120">
                            <circle class="ring-bg" cx="60" cy="60" r="<?= $ringR ?>"></circle>
                            <circle class="ring-fill" id="ringFill" cx="60" cy="60" r="<?= $ringR ?>"
                                stroke-dasharray="<?= $ringC ?>" stroke-dashoffset="<?= $ringOffset ?>"></circle>
                        </svg>
                        <div class="ring-label">
                            <span class="ring-pct" id="ringPct">
                                <?= $ringPct ?>%
                            </span>
                            <span class="ring-sub">Overall</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ═══════════════ STAT CARDS ═══════════════ -->
            <div class="parent-card">
                <div class="box-card">
                    <div class="box-text">
                        <p>Modules Taken</p>
                        <h4 id="statModulesTaken"><?= (int) $modulesTaken ?></h4>
                    </div>
                    <div class="box-icon"><i class="fa fa-layer-group"></i></div>
                </div>

                <div class="box-card">
                    <div class="box-text">
                        <p>Complete Modules</p>
                        <h4 id="statCompleteModules"><?= (int) $completeModules ?></h4>
                    </div>
                    <div class="box-icon"><i class="fa fa-check"></i></div>
                </div>

                <div class="box-card">
                    <div class="box-text">
                        <p>Quizzes Taken</p>
                        <h4 id="statQuizzes"><?= (int) $quizzesTaken ?></h4>
                    </div>
                    <div class="box-icon"><i class="fa fa-file-pen"></i></div>
                </div>

                <div class="box-card">
                    <div class="box-text">
                        <p>Assignments Done</p>
                        <h4 id="statAssignmentsDone"><?= (int) $assignmentsCompletedCount ?></h4>
                    </div>
                    <div class="box-icon"><i class="fa fa-clipboard-check"></i></div>
                </div>
            </div>

            <!-- ═══════════════ BONBON STUDY TIPS ═══════════════ -->
            <div class="progress-section insight-card">
                <div class="progress-section-head">
                    <h2><i class="fa fa-lightbulb"></i> BonBon's Study Tips</h2>
                    <span>Based on your lesson quizzes, games and classworks</span>
                </div>

                <?php foreach ($insights as $code => $ins): ?>
                    <div class="insight-body" data-subject="<?= htmlspecialchars($code) ?>">
                        <div class="insight-bot">
                            <img src="../images/robot-ai5.png" alt="BonBon">
                            <div class="insight-bubble">
                                <strong>BonBon</strong>
                                <p><?= htmlspecialchars($ins['message']) ?></p>
                            </div>
                        </div>

                        <div class="insight-cols">
                            <!-- Strengths -->
                            <div class="insight-col insight-col--good">
                                <div class="insight-col-head">
                                    <span class="insight-col-icon"><i class="fa fa-trophy"></i></span>
                                    <div>
                                        <h3>Your strengths</h3>
                                        <small>Lessons where you scored <?= $STRONG_AT ?>% or higher</small>
                                    </div>
                                </div>
                                <?php if ($ins['strong']): ?>

                                    <?php foreach ($ins['strong'] as $L): ?>
                                        <div class="insight-body-sub">
                                            <?php if ($ins['focus']): ?>
                                                <?php foreach ($ins['focus'] as $L):
                                                    $tone = $L['avg'] < 50 ? 'bad' : 'warn'; ?>
                                                    <div class="insight-item">
                                                        ... (keep your existing insight-item content exactly as it is) ...
                                                    </div>
                                                <?php endforeach; ?>
                                            <?php else: ?>
                                                <p class="insight-empty">
                                                    <?= ($ins['strong'] ? 'Nothing to worry about. Every lesson you tried is above ' . $STRONG_AT . '%. 🎉' : 'Nothing here yet. Your lesson results will appear after you take a quiz or game.') ?>
                                                </p>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>

                                <?php else: ?>
                                    <p class="insight-empty">No strengths yet. Score <?= $STRONG_AT ?>% or higher on a lesson
                                        quiz or game and it will show up here!</p>
                                <?php endif; ?>
                            </div>

                            <!-- Focus -->
                            <div class="insight-col insight-col--focus">
                                <div class="insight-col-head">
                                    <span class="insight-col-icon"><i class="fa fa-bullseye"></i></span>
                                    <div>
                                        <h3>Focus on these</h3>
                                        <small>Lessons below <?= $STRONG_AT ?>%: review, then try again</small>
                                    </div>
                                </div>

                                <?php if ($ins['focus']): ?>
                                    <div class="insight-body-sub">
                                        <?php foreach ($ins['focus'] as $L):
                                            $tone = $L['avg'] < 50 ? 'bad' : 'warn'; ?>

                                            <div class="insight-item">
                                                <div class="insight-item-top">
                                                    <div class="insight-item-name">
                                                        <b><?= htmlspecialchars($L['lesson']) ?></b>
                                                        <span><?= htmlspecialchars($L['module']) ?></span>
                                                    </div>
                                                    <span class="insight-score <?= $tone ?>"><?= $L['avg'] ?>%</span>
                                                </div>
                                                <div class="insight-bar"><span class="<?= $tone ?>"
                                                        style="width:<?= max(4, $L['avg']) ?>%"></span></div>
                                                <ul class="insight-detail">
                                                    <?php foreach (array_slice($L['items'], 0, 3) as $it): ?>
                                                        <li><?= htmlspecialchars($it['label']) ?> <b><?= $it['pct'] ?>%</b></li>
                                                    <?php endforeach; ?>
                                                </ul>
                                                <a class="insight-review" href="<?= htmlspecialchars($L['url']) ?>">
                                                    <i class="fa fa-rotate-left"></i> Review this lesson
                                                </a>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <p class="insight-empty">
                                        <?= ($ins['strong'] ? 'Nothing to worry about. Every lesson you tried is above ' . $STRONG_AT . '%. 🎉' : 'Nothing here yet. Your lesson results will appear after you take a quiz or game.') ?>
                                    </p>
                                <?php endif; ?>
                            </div>
                        </div>

                        <?php if ($ins['tips']): ?>
                            <div class="insight-tips">
                                <?php foreach ($ins['tips'] as $t): ?>
                                    <div class="insight-tip <?= $t['tone'] ?>">
                                        <i class="fa <?= $t['icon'] ?>"></i> <?= htmlspecialchars($t['text']) ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- ═══════════════ CLASSWORKS (grouped by category) ═══════════════ -->
            <div class="progress-section" id="cwSection">
                <div class="progress-section-head">
                    <h2><i class="fa fa-clipboard-list"></i> Classworks</h2>
                    <span id="clsHeadCount"><?= count($completedAssignments) ?> of <?= $assignmentsTotalCount ?>
                        completed</span>
                </div>

                <div class="progress-section-body cw-body">
                    <?php foreach ($cwGroups as $key => $rows):
                        if (!$rows || $key === 'quiz')   // quizzes & exams live in the Quizzes card
                            continue;
                        [$gLabel, $gIcon, $gColor] = $cwGroupsMeta[$key]; ?>
                        <details class="cw-group" open style="--cw: <?= $gColor ?>;">
                            <summary class="cw-group-head">
                                <span class="cw-group-icon"><i class="fa <?= $gIcon ?>"></i></span>
                                <span class="cw-group-title"><?= $gLabel ?></span>
                                <span class="cw-group-meta js-cw-meta"></span>
                                <span class="cw-group-avg js-cw-avg"></span>
                                <i class="fa fa-chevron-down cw-group-caret"></i>
                            </summary>

                            <div class="cw-group-list">
                                <?php foreach ($rows as $row)
                                    cwRenderRow($row, $gIcon); ?>
                            </div>
                        </details>
                    <?php endforeach; ?>

                    <p class="progress-empty js-empty" style="display:none;">No classworks yet in this subject.</p>
                </div>
            </div>

            <!-- ═══════════════ QUIZZES (classwork quizzes & exams + lesson quizzes) ═══════════════ -->
            <div class="progress-section" id="quizSection">
                <div class="progress-section-head">
                    <h2><i class="fa fa-file-pen"></i> Quizzes & Exams</h2>
                    <span id="quizHeadCount"></span>
                </div>

                <div class="progress-section-body cw-body" style="--cw: #5533cc;">
                    <div class="cw-group-list cw-flat">
                        <?php foreach ($cwGroups['quiz'] as $row)
                            cwRenderRow($row, 'fa-square-check'); ?>

                        <?php foreach ($quizProgress as $q): ?>
                            <div class="progress-row cw-row" data-subject="<?= htmlspecialchars($q['subject_code']) ?>"
                                data-kind="quiz" data-done="1" data-pct="<?= (int) $q['percentage'] ?>">
                                <div class="row-icon cw-row-icon"><i class="fa fa-square-check"></i></div>
                                <div class="row-info">
                                    <div class="row-title"><?= htmlspecialchars($q['quiz_title']) ?></div>
                                    <div class="row-sub">
                                        <span class="cw-type">Lesson Quiz</span>
                                        <?= (int) $q['correct_count'] ?>/<?= (int) $q['total_questions'] ?> correct
                                    </div>
                                </div>
                                <span class="status-pill status-pill--passed">Taken</span>
                                <div class="row-pct<?= $q['percentage'] < 60 ? ' is-low' : '' ?>"><?= $q['percentage'] ?>%
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <p class="progress-empty js-empty" style="display:none;">No quizzes yet in this subject.</p>
                </div>
            </div>

            <!-- ═══════════════ MODULES ═══════════════ -->
            <div class="progress-section">
                <div class="progress-section-head">
                    <h2><i class="fa fa-layer-group"></i> Modules</h2>
                    <span id="modHeadCount"><?= (int) $completeModules ?> of <?= (int) $totalModulesEnrolled ?>
                        completed</span>
                </div>

                <div class="progress-section-body">
                    <?php foreach ($moduleProgressList as $m): ?>
                        <div class="progress-row" data-subject="<?= htmlspecialchars($m['subject_code']) ?>"
                            data-kind="module" data-finished="<?= (int) $m['is_finished'] ?>"
                            data-pct="<?= (float) $m['completion_percentage'] ?>">
                            <div class="row-icon icon--module"><i class="fa fa-book-open"></i></div>
                            <div class="row-info">
                                <div class="row-title"><?= htmlspecialchars($m['title']) ?></div>
                                <div class="row-sub">
                                    <?= htmlspecialchars($m['subject_name']) ?> ·
                                    <?= (int) $m['completed_lessons'] ?> of
                                    <?= (int) $m['total_lessons'] ?> lessons
                                </div>
                            </div>
                            <div class="row-bar-wrap">
                                <div class="row-bar-track">
                                    <div class="row-bar-fill"
                                        style="width:<?= (float) $m['completion_percentage'] ?>%; background:<?= $m['is_finished'] ? 'var(--green)' : '#e08e00' ?>;">
                                    </div>
                                </div>
                            </div>
                            <div class="row-pct"><?= (int) round($m['completion_percentage']) ?>%</div>
                        </div>
                    <?php endforeach; ?>

                    <p class="progress-empty js-empty" style="display:none;">No modules started yet in this subject.</p>
                </div>
            </div>

        </div>

    </div>

    <script defer src="../bootstrap_folder/js/bootstrap.bundle.min.js"></script>

    <script>
        // BonBon (hero) — types a message made for the selected subject
        var BONBON_MESSAGES = <?= json_encode($bonbonMessages, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
        var bonbonTypeTimer = null;
        function typeBonbon(subject) {
            var el = document.getElementById('bonbonMessage');
            if (!el) return;
            clearTimeout(bonbonTypeTimer);
            el.textContent = '';

            var message = BONBON_MESSAGES[subject]
                || "This is your overall progress. You're doing better than you think! Keep completing modules and you'll reach 100%.";
            var speed = 22;
            var i = 0;

            var cursor = document.createElement('span');
            cursor.className = 'typing-cursor';
            el.appendChild(cursor);

            (function type() {
                if (i < message.length) {
                    cursor.insertAdjacentText('beforebegin', message.charAt(i));
                    i++;
                    bonbonTypeTimer = setTimeout(type, speed);
                } else {
                    bonbonTypeTimer = setTimeout(function () { cursor.remove(); }, 1200);
                }
            })();
        }
    </script>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var RING_C = <?= json_encode($ringC) ?>;
            var moduleTotals = <?= json_encode($moduleTotalsBySubject) ?>;
            var current = <?= json_encode($defaultSubject) ?>;

            function setText(id, v) {
                var el = document.getElementById(id);
                if (el) el.textContent = v;
            }

            function apply() {
                // 1) show only rows for the selected subject
                document.querySelectorAll('.progress-row[data-subject]').forEach(function (r) {
                    r.classList.toggle('is-hidden', r.dataset.subject !== current);
                });

                // 1b) BonBon study tips for this subject
                document.querySelectorAll('.insight-body').forEach(function (b) {
                    b.style.display = b.dataset.subject === current ? '' : 'none';
                });
                typeBonbon(current);

                // 1c) classwork categories: hide empty ones, fill "x of y done" + average
                document.querySelectorAll('.cw-group').forEach(function (g) {
                    var rows = g.querySelectorAll('.cw-row:not(.is-hidden)');
                    g.style.display = rows.length ? '' : 'none';
                    var done = 0, sum = 0, n = 0;
                    rows.forEach(function (r) {
                        if (r.dataset.done === '1') done++;
                        if (r.dataset.pct !== '') { sum += parseFloat(r.dataset.pct); n++; }
                    });
                    var meta = g.querySelector('.js-cw-meta');
                    var avg = g.querySelector('.js-cw-avg');
                    if (meta) meta.textContent = done + ' of ' + rows.length + ' done';
                    if (avg) {
                        if (n) {
                            var v = Math.round(sum / n);
                            avg.textContent = 'Avg ' + v + '%';
                            avg.className = 'cw-group-avg js-cw-avg ' + (v >= 75 ? 'good' : (v >= 50 ? 'warn' : 'bad'));
                        } else {
                            avg.textContent = '';
                            avg.className = 'cw-group-avg js-cw-avg';
                        }
                    }
                });

                // 2) first/last styling + empty messages for each list
                document.querySelectorAll('.progress-section-body').forEach(function (box) {
                    box.querySelectorAll('.progress-row').forEach(function (r) {
                        r.classList.remove('is-first', 'is-last');
                    });
                    var vis = box.querySelectorAll('.progress-row:not(.is-hidden)');
                    if (vis.length) {
                        vis[0].classList.add('is-first');
                        vis[vis.length - 1].classList.add('is-last');
                    }
                    var empty = box.querySelector('.js-empty');
                    if (empty) empty.style.display = vis.length ? 'none' : 'block';
                });

                // 3) counts for the current subject
                var assignTotal = 0, assignDone = 0;
                var quizCount = 0;
                var modTaken = 0, modFinished = 0, modPctSum = 0;

                document.querySelectorAll('.progress-row[data-subject="' + current + '"]').forEach(function (r) {
                    var kind = r.dataset.kind;
                    if (kind === 'assignment') {
                        assignTotal++;
                        if (r.dataset.done === '1') assignDone++;
                    } else if (kind === 'quiz') {
                        quizCount++;
                    } else if (kind === 'module') {
                        modTaken++;
                        modPctSum += parseFloat(r.dataset.pct) || 0;
                        if (r.dataset.finished === '1') modFinished++;
                    }
                });

                var modTotal = moduleTotals[current] || 0;

                setText('statModulesTaken', modTaken);
                setText('statCompleteModules', modFinished);
                // Classworks card (without quizzes) and Quizzes card counts
                function cardCount(id) {
                    var t = 0, d = 0;
                    document.querySelectorAll('#' + id + ' .progress-row[data-subject="' + current + '"]').forEach(function (r) {
                        t++;
                        if (r.dataset.done === '1') d++;
                    });
                    return { total: t, done: d };
                }
                var cw = cardCount('cwSection');
                var qz = cardCount('quizSection');

                setText('statQuizzes', qz.done);
                setText('statAssignmentsDone', cw.done);

                setText('clsHeadCount', cw.done + ' of ' + cw.total + ' completed');
                setText('quizHeadCount', qz.done + ' of ' + qz.total + ' done');
                setText('modHeadCount', modFinished + ' of ' + modTotal + ' completed');

                // 4) overall ring for this subject (same formula as the model)
                var modulePct = modTotal > 0 ? Math.round(modPctSum / modTotal) : 0;
                var assignPct = assignTotal > 0 ? (assignDone / assignTotal) * 100 : 0;
                var overall = 0;
                if (modTotal > 0 && assignTotal > 0) overall = Math.round((assignPct + modulePct) / 2);
                else if (modTotal > 0) overall = modulePct;
                else if (assignTotal > 0) overall = Math.round(assignPct);
                overall = Math.max(0, Math.min(100, overall));

                setText('ringPct', overall + '%');
                var ring = document.getElementById('ringFill');
                if (ring) ring.style.strokeDashoffset = RING_C * (1 - overall / 100);

                document.querySelectorAll('.mobile-ring-fill').forEach(function (el) {
                    el.style.strokeDashoffset = RING_C * (1 - overall / 100);
                });
                setText('mobileRingPct', overall + '%');
                setText('mobileModules', modFinished + ' of ' + modTotal + ' modules');
            }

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
                    closeSubjectDropdown();

                    document.querySelectorAll('.subject-option').forEach(function (o) { o.classList.remove('active'); });
                    opt.classList.add('active');

                    ddLabel.textContent = opt.dataset.name;

                    current = opt.dataset.subject;
                    apply();
                });
            });

            apply();
        });
    </script>

</body>

</html>