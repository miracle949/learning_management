<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Works</title>
    <link rel="stylesheet" href="../css_folder/student_works.css">
    <link rel="stylesheet" href="../css_folder/components.css">
    <link rel="stylesheet" href="../bootstrap_folder/css/bootstrap.min.css">
    <link rel="stylesheet" href="../font-awesome-icon/css/all.min.css">
</head>

<body>

    <?php
    $assignment_id = isset($_GET['assignment_id']) ? (int) $_GET['assignment_id'] : 0;
    $subject_id = isset($_GET['subject_id']) ? (int) $_GET['subject_id'] : 0;
    $grade_id = isset($_GET['grade_id']) ? (int) $_GET['grade_id'] : 0;
    $section_id = isset($_GET['section_id']) ? (int) $_GET['section_id'] : 0;

    require_once "../app/models/Teacher.php";
    $teacherModel = new Teacher();

    $assignmentInfo = $assignment_id ? $teacherModel->getAssignmentById($assignment_id) : null;

    if (!empty($assignmentInfo['section_id'])) {
        $section_id = (int) $assignmentInfo['section_id'];
    }

    $submissions = $assignment_id ? $teacherModel->getSubmissions($assignment_id, $section_id) : [];

    // Fallback: if grade/section were lost in the URL, take them from the assignment row
    if (!$grade_id && !empty($assignmentInfo['grade_level_id'])) {
        $grade_id = (int) $assignmentInfo['grade_level_id'];
    }
    if (!$section_id && !empty($assignmentInfo['section_id'])) {
        $section_id = (int) $assignmentInfo['section_id'];
    }
    if (!$subject_id && !empty($assignmentInfo['subject_id'])) {
        $subject_id = (int) $assignmentInfo['subject_id'];
    }

    // Shared query string so every link keeps the class context
    $ctx = "&subject_id={$subject_id}&grade_id={$grade_id}&section_id={$section_id}";

    // Only true when the teacher arrived from Class Records
    $fromRecords = (($_GET['from'] ?? '') === 'records');
    $recordsUrl = "/learning_management/public/?url=class_records&id={$subject_id}&grade_id={$grade_id}&section_id={$section_id}";
    if ($fromRecords) {
        $ctx .= '&from=records';
    }

    $backUrl = "/learning_management/public/?url=teacher_class&id={$subject_id}&grade_id={$grade_id}&section_id={$section_id}#classwork";

    $isQuiz = in_array(strtolower($assignmentInfo['type'] ?? ''), ['quiz', 'exam'], true);
    $quizResults = ($isQuiz && $assignment_id) ? $teacherModel->getAssignmentQuizResults($assignment_id, $section_id) : null;
    ?>

    <div class="container-fluid p-0">

        <div class="rightbar">

            <main>
                <div class="sidebar-works">
                    <div class="nav-back">
                        <div class="mv-back-link">
                            <a href="<?= $backUrl ?>" class="tc-manage">
                                <i class="fa fa-chevron-left"></i>
                                Back to Classwork
                            </a>
                        </div>
                    </div>
                    <div class="student-sub-header" <?php if ($isQuiz): ?>onclick="showQuizOverall()"
                            style="cursor:pointer;" <?php endif; ?>>
                        <i class="fa fa-users"></i>
                        <p>All Students</p>
                    </div>

                    <h5>Submitted Works</h5>

                    <div class="sidebar-list">
                        <?php foreach ($submissions as $loop_index => $sub):
                            $initials = strtoupper(substr($sub['student_name'] ?? 'S', 0, 1));
                            $sid = (int) $sub['student_id'];
                            $go = $isQuiz
                                ? "showQuizStudent({$sid}, this)"
                                : "window.location.href='/learning_management/public/?url=works&assignment_id={$assignment_id}{$ctx}&student_id={$sid}'";
                            ?>
                            <div class="student" style="cursor:pointer" onclick="<?= $go ?>">
                                <div class="name">
                                    <div class="icon"><span><?= $initials ?></span></div>
                                    <p><?= htmlspecialchars($sub['student_name'] ?? '—') ?></p>
                                </div>
                                <div class="grade">
                                    <p>
                                        <?= $sub['points_earned'] !== null && $sub['points_earned'] !== ''
                                            ? (int) $sub['points_earned'] : '__' ?>
                                        / <?= (int) ($assignmentInfo['points'] ?? 100) ?>
                                    </p>
                                </div>
                            </div>
                        <?php endforeach; ?>

                        <?php if (empty($submissions)): ?>
                            <p style="font-size:13px;color:#9ca3af;padding:1rem;">No submissions yet.</p>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="rightbar-works">
                    <div class="assignment-name">
                        <h5><?= htmlspecialchars($assignmentInfo['title'] ?? 'Assignment') ?></h5>
                    </div>
                    <div class="rightbar-submit">
                        <p id="due-display">
                            <?php if (!empty($assignmentInfo['due_date'])): ?>
                                Submission closed
                                <?= date('M d, h:i A', strtotime($assignmentInfo['due_date'] . ' ' . ($assignmentInfo['due_time'] ?? '00:00:00'))) ?>
                            <?php else: ?>
                                No due date set
                            <?php endif; ?>
                        </p>
                        <i class="fa fa-pen" id="edit-due-btn" title="Edit due date" style="cursor:pointer;"></i>
                    </div>

                    <!-- Edit Due Date Modal -->
                    <div id="due-modal"
                        style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.4);z-index:9999;align-items:center;justify-content:center;">
                        <div
                            style="background:#fff;border-radius:12px;padding:28px 32px;width:340px;box-shadow:0 8px 32px rgba(0,0,0,.15);">
                            <h5 style="margin:0 0 18px;font-size:16px;font-weight:700;color:#111827;">Edit Due Date &
                                Time</h5>
                            <div style="margin-bottom:14px;">
                                <label
                                    style="font-size:13px;color:#6b7280;font-weight:500;display:block;margin-bottom:4px;">Due
                                    Date</label>
                                <input type="date" id="input-due-date"
                                    value="<?= htmlspecialchars($assignmentInfo['due_date'] ?? '') ?>"
                                    style="width:100%;padding:8px 12px;border:1px solid #d1d5db;border-radius:8px;font-size:14px;outline:none;">
                            </div>
                            <div style="margin-bottom:20px;">
                                <label
                                    style="font-size:13px;color:#6b7280;font-weight:500;display:block;margin-bottom:4px;">Due
                                    Time</label>
                                <input type="time" id="input-due-time"
                                    value="<?= htmlspecialchars($assignmentInfo['due_time'] ?? '23:59') ?>"
                                    style="width:100%;padding:8px 12px;border:1px solid #d1d5db;border-radius:8px;font-size:14px;outline:none;">
                            </div>
                            <div style="display:flex;gap:10px;justify-content:flex-end;">
                                <button id="cancel-due-btn"
                                    style="padding:8px 18px;border:1px solid #d1d5db;background:#fff;border-radius:8px;font-size:14px;cursor:pointer;color:#374151;">
                                    Cancel
                                </button>
                                <button id="save-due-btn"
                                    style="padding:8px 18px;background:var(--neon-cyan);color:#fff;border:none;border-radius:8px;font-size:14px;font-weight:600;cursor:pointer;">
                                    Save
                                </button>
                            </div>
                            <p id="due-save-error" style="color:#C82525;font-size:13px;margin:10px 0 0;display:none;">
                            </p>
                        </div>
                    </div>

                    <?php if (!$isQuiz): ?>
                        <div class="parent-submit-file">
                            <?php foreach ($submissions as $loop_index => $sub):
                                $initials = strtoupper(substr($sub['student_name'] ?? 'S', 0, 1));
                                $filePath = $sub['file_path'] ?? '';
                                $fileName = basename($filePath);
                                $cleanName = preg_replace('/^[a-f0-9]+_/', '', $fileName);

                                $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
                                if (in_array($ext, ['mp4', 'mov', 'webm', 'avi', 'mkv'])) {
                                    $fileIcon = 'fa-file-video';
                                    $iconColor = '#7c3aed';
                                } elseif (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'heic'])) {
                                    $fileIcon = 'fa-file-image';
                                    $iconColor = '#16a34a';
                                } elseif (in_array($ext, ['doc', 'docx'])) {
                                    $fileIcon = 'fa-file-word';
                                    $iconColor = '#2b579a';
                                } elseif (in_array($ext, ['ppt', 'pptx'])) {
                                    $fileIcon = 'fa-file-powerpoint';
                                    $iconColor = '#d97706';
                                } else {
                                    $fileIcon = 'fa-file-pdf';
                                    $iconColor = '#e53e3e';
                                }

                                if ($filePath && !str_starts_with($filePath, '/') && !str_starts_with($filePath, 'http')) {
                                    $filePath = '/learning_management/' . $filePath;
                                }
                                $worksUrl = "/learning_management/public/?url=works&assignment_id={$assignment_id}{$ctx}&student_id=" . (int) $sub['student_id'];
                                ?>
                                <div class="student-submit" style="cursor:pointer"
                                    onclick="window.location.href='<?= $worksUrl ?>'">
                                    <div class="student-header">
                                        <div class="icon"><span><?= $initials ?></span></div>
                                        <p><?= htmlspecialchars($sub['student_name'] ?? '—') ?></p>
                                    </div>
                                    <div class="student-body">
                                        <div class="file-box">
                                            <i class="fa <?= $fileIcon ?>" style="font-size:2rem;color:<?= $iconColor ?>;"></i>
                                        </div>
                                        <p style="font-weight: 500;"><?= htmlspecialchars($cleanName) ?></p>
                                        <p style="color: var(--green);color: var(--green); font-weight: 600; margin: 5px 0 0;">
                                            Submitted</p>
                                    </div>
                                </div>
                            <?php endforeach; ?>

                            <?php if (empty($submissions)): ?>
                                <div
                                    style="grid-column:1/-1;text-align:center;padding:1rem;color:#9ca3af; display: flex; align-items: center; gap: 1rem;">
                                    <i class="fa fa-inbox" style="font-size:2rem;opacity:.3;display:block;"></i>
                                    <p class="m-0">No submissions yet.</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                    <?php if ($quizResults): ?>
                        <?php
                        $qs = $quizResults['questions'];
                        $stuResult = $quizResults['students'];
                        $totalQ = count($qs);
                        $totalStu = count($stuResult);
                        $sumCorrect = array_sum(array_column($stuResult, 'correct'));
                        $avg = ($totalQ && $totalStu) ? round($sumCorrect / $totalStu, 1) : 0;
                        ?>
                        <div class="qr-wrap">
                            <h5 class="qr-title">Quiz Results</h5>

                            <div id="qr-overall">
                                <?php if (!$quizResults['answers_available'] && $totalStu > 0): ?>
                                    <div
                                        style="display:flex;gap:10px;align-items:flex-start;background:#fffbeb;border:1px solid #fde68a;color:#92400e;border-radius:10px;padding:12px 16px;font-size:13.5px;margin-bottom:1rem;">
                                        <i class="fa fa-triangle-exclamation" style="margin-top:2px;"></i>
                                        <div>
                                            <?php if (($quizResults['reason'] ?? '') === 'edited'): ?>
                                                The quiz questions were changed after students answered, so we can't show who got
                                                each question right or wrong.
                                            <?php else: ?>
                                                Students' individual answers for this quiz weren't saved, so we can't show who got
                                                each question right or wrong.
                                                Only their total scores are available.
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endif; ?>
                                <div class="qr-summary">
                                    <div class="qr-box"><b>
                                            <?= $totalQ ?>
                                        </b><span>Questions</span></div>
                                    <div class="qr-box"><b>
                                            <?= $totalStu ?>
                                        </b><span>Students submitted</span></div>
                                    <div class="qr-box"><b>
                                            <?= $avg ?> /
                                            <?= $totalQ ?>
                                        </b><span>Average correct</span></div>
                                </div>

                                <?php
                                // ── Chart data ──
                                $qAcc = [];
                                foreach ($qs as $i => $q) {
                                    $rs = $q['results'] ?? [];
                                    $t = count($rs);
                                    $okN = 0;
                                    foreach ($rs as $r) {
                                        if (!empty($r['is_correct'])) {
                                            $okN++;
                                        }
                                    }
                                    $p = $t ? (int) round(($okN / $t) * 100) : 0;
                                    $qAcc[] = [
                                        'n' => $i + 1,
                                        'pct' => $p,
                                        'ok' => $okN,
                                        'total' => $t,
                                        'cls' => $p >= 80 ? 'easy' : ($p >= 50 ? 'moderate' : 'hard'),
                                    ];
                                }

                                $dist = array_fill(0, $totalQ + 1, 0);
                                foreach ($stuResult as $stu) {
                                    $c = min((int) $stu['correct'], $totalQ);
                                    $dist[$c]++;
                                }
                                $maxDist = max(1, max($dist));
                                ?>

                                <?php if ($totalQ > 0 && $totalStu > 0): ?>
                                    <div class="qr-charts">

                                        <!-- Accuracy per question -->
                                        <div class="qr-chart-card">
                                            <div class="qr-chart-head">
                                                <h6>Accuracy per question</h6>
                                                <div class="qr-chart-legend">
                                                    <span><i class="dot easy"></i>Easy</span>
                                                    <span><i class="dot moderate"></i>Moderate</span>
                                                    <span><i class="dot hard"></i>Hard</span>
                                                </div>
                                            </div>
                                            <div class="qr-chart-scroll">
                                                <div class="qr-chart">
                                                    <div class="qr-yaxis"><span>100%</span><span>50%</span><span>0%</span></div>
                                                    <div class="qr-plot">
                                                        <?php foreach ($qAcc as $a): ?>
                                                            <div class="qr-col"
                                                                title="Q<?= $a['n'] ?>: <?= $a['ok'] ?> of <?= $a['total'] ?> correct (<?= $a['pct'] ?>%)">
                                                                <span class="qr-col-val">
                                                                    <?= $a['pct'] ?>%
                                                                </span>
                                                                <div class="qr-col-bar <?= $a['cls'] ?>"
                                                                    style="height:<?= max($a['pct'], 2) ?>%"></div>
                                                                <span class="qr-col-lbl">Q
                                                                    <?= $a['n'] ?>
                                                                </span>
                                                            </div>
                                                        <?php endforeach; ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Score distribution -->
                                        <div class="qr-chart-card">
                                            <div class="qr-chart-head">
                                                <h6>Score distribution</h6>
                                                <span class="qr-chart-sub">Students per score</span>
                                            </div>
                                            <div class="qr-chart-scroll">
                                                <div class="qr-chart">
                                                    <div class="qr-yaxis">
                                                        <span>
                                                            <?= $maxDist ?>
                                                        </span>
                                                        <span>
                                                            <?= $maxDist > 1 ? round($maxDist / 2, 1) : '' ?>
                                                        </span>
                                                        <span>0</span>
                                                    </div>
                                                    <div class="qr-plot">
                                                        <?php foreach ($dist as $score => $count):
                                                            $h = ($count / $maxDist) * 100;
                                                            $scorePct = $totalQ ? ($score / $totalQ) * 100 : 0;
                                                            $cls = $scorePct >= 80 ? 'easy' : ($scorePct >= 50 ? 'moderate' : 'hard');
                                                            ?>
                                                            <div class="qr-col"
                                                                title="<?= $count ?> student<?= $count === 1 ? '' : 's' ?> scored <?= $score ?>/<?= $totalQ ?>">
                                                                <span class="qr-col-val">
                                                                    <?= $count ?>
                                                                </span>
                                                                <div class="qr-col-bar <?= $cls ?>"
                                                                    style="height:<?= $count ? max($h, 2) : 0 ?>%"></div>
                                                                <span class="qr-col-lbl">
                                                                    <?= $score ?>/
                                                                    <?= $totalQ ?>
                                                                </span>
                                                            </div>
                                                        <?php endforeach; ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                    </div>
                                <?php endif; ?>

                                <!-- Per student -->
                                <table class="qr-table">
                                    <thead>
                                        <tr>
                                            <th>Student</th>
                                            <th>Correct</th>
                                            <th>Wrong</th>
                                            <th>Score</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($stuResult as $stu):
                                            $wrongTotal = $stu['wrong'] + $stu['unanswered'];
                                            ?>
                                            <tr>
                                                <td>
                                                    <?= htmlspecialchars($stu['name']) ?>
                                                </td>
                                                <td class="qr-ok">
                                                    <?= $stu['correct'] ?>
                                                </td>
                                                <td class="qr-bad">
                                                    <?= $wrongTotal ?>
                                                </td>
                                                <td>
                                                    <?= $stu['correct'] ?> /
                                                    <?= $totalQ ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                        <?php if (empty($stuResult)): ?>
                                            <tr>
                                                <td colspan="4" style="color:#9ca3af;">No submissions yet.</td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>

                                <!-- Per question -->
                                <?php foreach ($qs as $i => $q):
                                    $right = strtolower($q['correct_ans'] ?? '');

                                    // Split results + count how many picked each choice
                                    $okList = [];
                                    $badList = [];
                                    $picks = ['a' => 0, 'b' => 0, 'c' => 0, 'd' => 0];
                                    $noAnswer = 0;
                                    foreach ($q['results'] as $r) {
                                        if (!empty($r['is_correct'])) {
                                            $okList[] = $r;
                                        } else {
                                            $badList[] = $r;
                                        }
                                        $sel = strtolower((string) ($r['selected'] ?? ''));
                                        if (isset($picks[$sel])) {
                                            $picks[$sel]++;
                                        } else {
                                            $noAnswer++;
                                        }
                                    }
                                    $respTotal = count($q['results']);
                                    $okCount = count($okList);
                                    $badCount = count($badList);
                                    $okPct = $respTotal ? round(($okCount / $respTotal) * 100) : 0;
                                    $badPct = $respTotal ? 100 - $okPct : 0;

                                    if ($okPct >= 80) {
                                        $level = 'easy';
                                        $levelText = 'Easy';
                                    } elseif ($okPct >= 50) {
                                        $level = 'moderate';
                                        $levelText = 'Moderate';
                                    } else {
                                        $level = 'hard';
                                        $levelText = 'Hard';
                                    }
                                    ?>
                                    <div class="qr-q">
                                        <div class="qr-q-head">
                                            <div class="qr-q-left">
                                                <span class="qr-q-num"><?= $i + 1 ?></span>
                                                <div class="qr-q-text"><?= htmlspecialchars($q['question']) ?></div>
                                            </div>
                                            <?php if ($quizResults['answers_available'] && $respTotal): ?>
                                                <div class="qr-score-pill <?= $level ?>">
                                                    <b><?= $okPct ?>%</b>
                                                    <span><?= $levelText ?></span>
                                                </div>
                                            <?php endif; ?>
                                        </div>

                                        <?php if ($quizResults['answers_available']): ?>
                                            <!-- Correct vs wrong bar -->
                                            <div class="qr-split">
                                                <div class="qr-split-bar">
                                                    <?php if ($respTotal): ?>
                                                        <div class="seg ok" style="width:<?= $okPct ?>%"></div>
                                                        <div class="seg bad" style="width:<?= $badPct ?>%"></div>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="qr-split-legend">
                                                    <span class="qr-ok"><i class="fa fa-check"></i> <?= $okCount ?> correct</span>
                                                    <span class="qr-bad"><i class="fa fa-xmark"></i> <?= $badCount ?> wrong</span>
                                                </div>
                                            </div>
                                        <?php endif; ?>

                                        <!-- Choices with how many students picked each -->
                                        <div class="qr-dist">
                                            <?php foreach (['a', 'b', 'c', 'd'] as $letter):
                                                $text = $q['choice_' . $letter] ?? '';
                                                if ($text === '' || $text === null)
                                                    continue;
                                                $isRight = ($letter === $right);
                                                $n = $picks[$letter];
                                                $pct = $respTotal ? round(($n / $respTotal) * 100) : 0;
                                                ?>
                                                <div class="qr-opt <?= $isRight ? 'correct' : '' ?>">
                                                    <div class="qr-opt-top">
                                                        <span class="qr-opt-letter"><?= strtoupper($letter) ?></span>
                                                        <span class="qr-opt-text">
                                                            <?= htmlspecialchars($text) ?>
                                                            <?php if ($isRight): ?>
                                                                <em class="qr-opt-tag"><i class="fa fa-check"></i> Correct answer</em>
                                                            <?php endif; ?>
                                                        </span>
                                                        <?php if ($quizResults['answers_available']): ?>
                                                            <span class="qr-opt-count"><b><?= $n ?></b>
                                                                <?= $n === 1 ? 'student' : 'students' ?> · <?= $pct ?>%</span>
                                                        <?php endif; ?>
                                                    </div>
                                                    <?php if ($quizResults['answers_available']): ?>
                                                        <div class="qr-opt-bar">
                                                            <div style="width:<?= $pct ?>%"></div>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            <?php endforeach; ?>

                                            <?php if ($quizResults['answers_available'] && $noAnswer > 0): ?>
                                                <div class="qr-noans"><i class="fa fa-circle-minus"></i> <?= $noAnswer ?> did not
                                                    answer</div>
                                            <?php endif; ?>
                                        </div>

                                        <?php if ($quizResults['answers_available'] && $respTotal): ?>
                                            <!-- Student list: collapsed, scrollable, filterable -->
                                            <details class="qr-details">
                                                <summary>
                                                    <span><i class="fa fa-users"></i> View student responses
                                                        (<?= $respTotal ?>)</span>
                                                    <i class="fa fa-chevron-down qr-caret"></i>
                                                </summary>

                                                <div class="qr-filter">
                                                    <button type="button" class="qr-fbtn active"
                                                        onclick="filterResp(this,'all')">All (<?= $respTotal ?>)</button>
                                                    <button type="button" class="qr-fbtn" onclick="filterResp(this,'ok')">Correct
                                                        (<?= $okCount ?>)</button>
                                                    <button type="button" class="qr-fbtn" onclick="filterResp(this,'bad')">Wrong
                                                        (<?= $badCount ?>)</button>
                                                </div>

                                                <div class="qr-resp-scroll">
                                                    <table class="qr-resp">
                                                        <thead>
                                                            <tr>
                                                                <th>Student</th>
                                                                <th>Answered</th>
                                                                <th class="t-right">Result</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            <?php foreach ($q['results'] as $r):
                                                                $sel = strtolower((string) ($r['selected'] ?? ''));
                                                                $selText = isset($picks[$sel]) ? ($q['choice_' . $sel] ?? '') : '';
                                                                $isOk = !empty($r['is_correct']);
                                                                ?>
                                                                <tr data-res="<?= $isOk ? 'ok' : 'bad' ?>">
                                                                    <td>
                                                                        <span
                                                                            class="qr-avatar"><?= strtoupper(substr($r['name'] ?? 'S', 0, 1)) ?></span>
                                                                        <?= htmlspecialchars($r['name']) ?>
                                                                    </td>
                                                                    <td>
                                                                        <?php if (isset($picks[$sel])): ?>
                                                                            <b><?= strtoupper($sel) ?>.</b>
                                                                            <?= htmlspecialchars($selText) ?>
                                                                        <?php else: ?>
                                                                            <span class="qr-none">No answer</span>
                                                                        <?php endif; ?>
                                                                    </td>
                                                                    <td class="t-right">
                                                                        <span
                                                                            class="qr-badge <?= $isOk ? 'ok' : 'bad' ?>"><?= $isOk ? 'Correct' : 'Wrong' ?></span>
                                                                    </td>
                                                                </tr>
                                                            <?php endforeach; ?>
                                                        </tbody>
                                                    </table>
                                                </div>
                                            </details>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>

                                <?php if (empty($qs)): ?>
                                    <p style="color:#9ca3af;font-size:13px;">This quiz has no questions saved.</p>
                                <?php endif; ?>

                            </div>



                            <?php foreach ($stuResult as $sid => $stu): ?>
                                <div class="qr-stu-panel" id="qr-stu-<?= (int) $sid ?>" style="display:none;">

                                    <div class="back-parent">
                                        <?php if ($fromRecords): ?>
                                            <div class="mv-back-link">
                                                <a href="<?= $recordsUrl ?>" class="tc-manage">
                                                    <i class="fa fa-table-list"></i>
                                                    Back to Class Records
                                                </a>
                                            </div>
                                        <?php endif; ?>
                                        <button type="button" class="qr-back-btn" onclick="showQuizOverall()">
                                            <i class="fa fa-chevron-left"></i> Back to all students
                                        </button>
                                    </div>

                                    <div class="qr-stu-head">
                                        <b>
                                            <?= htmlspecialchars($stu['name']) ?>
                                        </b>
                                        <span>
                                            <span class="qr-ok">Correct (
                                                <?= (int) $stu['correct'] ?>)
                                            </span>
                                            <span class="qr-bad">Wrong (
                                                <?= (int) ($stu['wrong'] + $stu['unanswered']) ?>)
                                            </span>
                                        </span>
                                    </div>

                                    <?php foreach ($qs as $i => $q):
                                        $res = null;
                                        foreach ($q['results'] as $r) {
                                            if ((int) ($r['sid'] ?? 0) === (int) $sid) {
                                                $res = $r;
                                                break;
                                            }
                                        }
                                        $right = strtolower($q['correct_ans'] ?? '');
                                        ?>
                                        <div class="qr-q">
                                            <div class="qr-q-head">
                                                <div class="qr-q-text">
                                                    <?= ($i + 1) ?>.
                                                    <?= htmlspecialchars($q['question']) ?>
                                                </div>
                                                <?php if ($res !== null): ?>
                                                    <span class="qr-badge <?= $res['is_correct'] ? 'ok' : 'bad' ?>">
                                                        <?= $res['is_correct'] ? 'Correct' : 'Wrong' ?>
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                            <?php foreach (['a', 'b', 'c', 'd'] as $letter):
                                                $text = $q['choice_' . $letter] ?? '';
                                                if ($text === '' || $text === null)
                                                    continue;
                                                $isRight = ($letter === $right);
                                                ?>
                                                <div
                                                    class="qr-choice <?= $isRight ? 'correct' : '' ?> <?= (!$isRight && $res && $res['selected'] === $letter) ? 'wrong' : '' ?>">
                                                    <?= strtoupper($letter) ?>.
                                                    <?= htmlspecialchars($text) ?>
                                                    <?= $isRight ? ' ✓ Correct answer' : '' ?>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </main>
        </div>

    </div>

    <!-- Save Toast -->
    <div id="saveToast" style="
        display:none;
        position:fixed;
        bottom:28px;
        right:28px;
        background:#111827;
        color:#fff;
        padding:13px 22px;
        border-radius:50px;
        font-size:13px;
        font-weight:600;
        z-index:10001;
        box-shadow:0 4px 20px rgba(0,0,0,.25);
        align-items:center;
        gap:10px;
    ">
        <span style="color:#00C950;font-size:16px;">✓</span>
        <span id="saveToastMsg">Due date updated!</span>
    </div>

    <script>
        function showQuizStudent(sid, el) {
            const overall = document.getElementById('qr-overall');
            if (!overall) return;
            overall.style.display = 'none';
            document.querySelectorAll('.qr-stu-panel').forEach(p => p.style.display = 'none');
            const panel = document.getElementById('qr-stu-' + sid);
            if (panel) panel.style.display = 'block';
            document.querySelectorAll('.sidebar-list .student').forEach(s => s.classList.remove('active'));
            if (el) el.classList.add('active');
        }

        function showQuizOverall() {
            const overall = document.getElementById('qr-overall');
            if (!overall) return;
            overall.style.display = 'block';
            document.querySelectorAll('.qr-stu-panel').forEach(p => p.style.display = 'none');
            document.querySelectorAll('.sidebar-list .student').forEach(s => s.classList.remove('active'));
            window.scrollTo({ top: 0 });
        }

        function filterResp(btn, mode) {
            const box = btn.closest('.qr-details');
            box.querySelectorAll('.qr-fbtn').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            box.querySelectorAll('.qr-resp tbody tr').forEach(tr => {
                tr.style.display = (mode === 'all' || tr.dataset.res === mode) ? '' : 'none';
            });
        }

        // Coming from Class Records: open this student's quiz panel directly
        (function () {
            const sid = <?= (int) ($_GET['student_id'] ?? 0) ?>;
            if (!sid) return;

            const panel = document.getElementById('qr-stu-' + sid);
            if (!panel) return; // student has no quiz result, stay on the overview

            // Highlight the matching student in the left sidebar
            let match = null;
            document.querySelectorAll('.sidebar-list .student').forEach(function (el) {
                if ((el.getAttribute('onclick') || '').indexOf('showQuizStudent(' + sid + ',') === 0) {
                    match = el;
                }
            });

            showQuizStudent(sid, match);
        })();
    </script>

    <script>
        function showSaveToast(msg) {
            const toast = document.getElementById('saveToast');
            const msgEl = document.getElementById('saveToastMsg');
            msgEl.textContent = msg;
            toast.style.display = 'flex';
            toast.style.opacity = '1';
            toast.style.transition = '';
            setTimeout(() => {
                toast.style.opacity = '0';
                toast.style.transition = 'opacity .4s ease';
                setTimeout(() => {
                    toast.style.display = 'none';
                    toast.style.opacity = '1';
                    toast.style.transition = '';
                }, 400);
            }, 3000);
        }

        const modal = document.getElementById('due-modal');
        const editBtn = document.getElementById('edit-due-btn');
        const cancelBtn = document.getElementById('cancel-due-btn');
        const saveBtn = document.getElementById('save-due-btn');
        const dueDateInput = document.getElementById('input-due-date');
        const dueTimeInput = document.getElementById('input-due-time');
        const dueDisplay = document.getElementById('due-display');
        const errorMsg = document.getElementById('due-save-error');
        const assignmentId = <?= (int) $assignment_id ?>;

        editBtn.addEventListener('click', () => {
            modal.style.display = 'flex';
            errorMsg.style.display = 'none';
        });

        cancelBtn.addEventListener('click', () => {
            modal.style.display = 'none';
        });

        modal.addEventListener('click', (e) => {
            if (e.target === modal) modal.style.display = 'none';
        });

        saveBtn.addEventListener('click', async () => {
            const dueDate = dueDateInput.value;
            const dueTime = dueTimeInput.value || '23:59';

            if (!dueDate) {
                errorMsg.textContent = 'Please select a due date.';
                errorMsg.style.display = 'block';
                return;
            }

            saveBtn.textContent = 'Saving...';
            saveBtn.disabled = true;
            errorMsg.style.display = 'none';

            try {
                const formData = new FormData();
                formData.append('assignment_id', assignmentId);
                formData.append('due_date', dueDate);
                formData.append('due_time', dueTime + ':00');

                const res = await fetch('/learning_management/public/?url=update_due_date', {
                    method: 'POST',
                    body: formData
                });

                if (!res.ok) {
                    throw new Error('Server returned ' + res.status);
                }

                const text = await res.text();

                let data;
                try {
                    data = JSON.parse(text);
                } catch (e) {
                    console.error('Non-JSON response:', text);
                    errorMsg.textContent = 'Server error. Check console for details.';
                    errorMsg.style.display = 'block';
                    saveBtn.textContent = 'Save';
                    saveBtn.disabled = false;
                    return;
                }

                if (data.success) {
                    // Format client-side so display updates immediately and correctly
                    const [year, month, day] = dueDateInput.value.split('-');
                    const [hour, minute] = dueTimeInput.value.split(':');
                    const dateObj = new Date(year, month - 1, day, hour, minute);
                    const formatted = dateObj.toLocaleString('en-US', {
                        month: 'short', day: '2-digit',
                        hour: '2-digit', minute: '2-digit', hour12: true
                    });
                    dueDisplay.textContent = 'Submission closed ' + formatted;
                    modal.style.display = 'none';
                    showSaveToast('Due date updated successfully!');
                } else {
                    errorMsg.textContent = data.message || 'Something went wrong.';
                    errorMsg.style.display = 'block';
                }
            } catch (err) {
                console.error('Fetch error:', err);
                errorMsg.textContent = 'Network error: ' + err.message;
                errorMsg.style.display = 'block';
            }

            saveBtn.textContent = 'Save';
            saveBtn.disabled = false;
        });
    </script>

    <script src="../bootstrap_folder/js/bootstrap.bundle.min.js"></script>

</body>

</html>