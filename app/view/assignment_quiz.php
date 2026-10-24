<?php
/**
 * Full-screen student quiz page — one question at a time,
 * Previous / Next, Submit on the last question, Back to the assignment.
 *
 * Variables from StudentsController::assignment_quiz():
 *   $assignment     array  (id, task, instructions, due_date, due_time, points, ...)
 *   $quizQuestions  array  (id, question, choice_a..choice_d) — NO correct answers
 *   $subjectSlug    string
 *   $backUrl        string (assignment_view page for this quiz)
 *   $quizAttempt    array|null  (score, total, submitted_at) — set once the quiz is taken
 *   $quizReview     array  (question, choices, student_answer, correct_answer, is_correct)
 */
$quizAttempt = $quizAttempt ?? null;
$quizReview = $quizReview ?? [];
$studentName = $_SESSION['name'] ?? '';
$qTotal = count($quizQuestions);
$qPassNeed = (int) ceil($qTotal * 0.75);

$dueDT = '';
if (!empty($assignment['due_date'])) {
    $dueDT = $assignment['due_date'] . (!empty($assignment['due_time']) ? ' ' . $assignment['due_time'] : '');
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($assignment['task'] ?? 'Quiz') ?> · Quiz</title>
    <link rel="stylesheet" href="../css_folder/components.css">
    <link rel="stylesheet" href="../bootstrap_folder/css/bootstrap.min.css">
    <link rel="stylesheet" href="../font-awesome-icon/css/all.min.css">
    <style>
        html,
        body {
            margin: 0;
            min-height: 100%;
        }

        body {
            background-image: radial-gradient(circle at 15% 0%, rgba(0, 119, 204, 0.06), transparent 45%), radial-gradient(circle at 100% 30%, rgba(85, 51, 204, 0.06), transparent 40%), repeating-linear-gradient(0deg, rgba(0, 100, 200, 0.035) 0px, rgba(0, 100, 200, 0.035) 1px, transparent 1px, transparent 42px), repeating-linear-gradient(90deg, rgba(0, 100, 200, 0.035) 0px, rgba(0, 100, 200, 0.035) 1px, transparent 1px, transparent 42px);
            color: var(--text-bright);
            position: relative;
            /* display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh; */
        }

        /* ── Top bar (full width, stays on top) ── */
        /* .qz-topbar {
            display: flex;
            align-items: center;
            gap: 16px;
            padding: 28px;
            background: transparent;
            color: #ffffff;
        } */

        .qz-topbar {
            /* padding: 28px; */
            padding: 1.8rem;
        }

        /* .qz-back {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 15.5px;
            font-weight: 500;
            color: var(--text-dim);
            text-decoration: none;
            padding: 8px 16px;
            border-radius: 999px;
            cursor: pointer;
            text-decoration: none;
            flex-shrink: 0;
            transition: background .15s;
        } */

        .qz-back {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 13.5px;
            font-weight: 500;
            /* color: var(--text-dim); */
            color: #ffffff;
            font-weight: 600;
            text-decoration: none;
            /* margin-bottom: 1.5rem; */
            padding: 10px 20px;
            border-radius: 10px;
            background-color: var(--neon-cyan);
        }

        .qz-back .fa {
            font-size: 11px;
        }

        /* .qz-back:hover {
            background: rgba(255, 255, 255, .24);
            color: #ffffff;
        } */

        .qz-title {
            flex: 1;
            min-width: 0;
        }

        .qz-title small {
            display: block;
            font-size: 11px;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            opacity: .85;
        }

        .qz-title h1 {
            font-family: "Orbitron", sans-serif;
            font-size: 18px;
            font-weight: 800;
            margin: 2px 0 0;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .qz-meta {
            font-size: 12.5px;
            text-align: right;
            flex-shrink: 0;
            opacity: .95;
            line-height: 1.5;
        }

        /* .qz-main-parent{
            height: 100vh;
            overflow-y: auto;
            display: flex;
            justify-content: center;
            align-items: center;
        } */

        /* ── Main area ── */
        .qz-main {
            /* max-width: 820px; */
            max-width: 1000px;
            margin: 0 auto;
            /* width: 100%;
            max-width: 1000px; */
            /* padding: 32px 20px 48px; */
            /* padding: 0 20px 48px; */
            /* padding: 48px 20px 48px; */
            /* padding: 0 20px 48px; */
            /* padding: 0 20px 20px; */
            padding: 0 1.8rem 1.8rem;
            /* padding: 0 20px 0; */
        }

        .qz-instr {
            font-size: 14px;
            color: var(--text-dim);
            margin: 0 0 18px;
        }

        .qz-card {
            background: var(--panel, #f7faff);
            border: 1px solid var(--border);
            border-radius: 18px;
            padding: 1.6rem 1.8rem;
            box-shadow: 0 8px 24px rgba(0, 85, 170, .06);
        }

        .qz-top {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: 10px;
            flex-wrap: wrap;
        }

        .qz-top h5 {
            font-family: "Orbitron", sans-serif;
            font-size: 15px;
            font-weight: 800;
            margin: 0;
        }

        .qz-count {
            font-size: 12.5px;
            font-weight: 600;
            color: var(--text-dim);
        }

        .qz-bar {
            height: 6px;
            border-radius: 99px;
            background: var(--panel-mid, #e8eef8);
            overflow: hidden;
            margin: 12px 0 14px;
        }

        .qz-bar i {
            display: block;
            height: 100%;
            width: 0;
            border-radius: 99px;
            background: linear-gradient(90deg, var(--neon-cyan), var(--electric-purple));
            transition: width .3s ease;
        }

        .qz-dots {
            display: none;
            flex-wrap: wrap;
            gap: 6px;
            margin-bottom: 18px;
        }

        .qz-dot {
            width: 34px;
            height: 34px;
            border-radius: 9px;
            border: 1px solid var(--border);
            background: #ffffff;
            font-size: 12.5px;
            font-weight: 700;
            color: var(--text-dim);
            cursor: pointer;
            transition: background .15s, border-color .15s, color .15s;
        }

        .qz-dot.answered {
            background: rgba(0, 119, 204, .1);
            border-color: var(--cyan-dim, rgba(0, 119, 204, .3));
            color: var(--neon-blue);
        }

        .qz-dot.current {
            background: var(--neon-cyan);
            border-color: var(--neon-cyan);
            color: #ffffff;
        }

        .qz-step {
            display: none;
            background: #ffffff;
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 24px 26px;
        }

        .qz-step.active {
            display: block;
            animation: qzIn .2s ease;
        }

        .qz-qnum {
            font-size: 11.5px;
            font-weight: 700;
            letter-spacing: 1px;
            text-transform: uppercase;
            color: var(--neon-cyan);
            margin-bottom: 6px;
        }

        .qz-qtext {
            font-size: 18px;
            font-weight: 700;
            margin-bottom: 20px;
        }

        .qz-choices {
            display: grid;
            gap: 10px;
        }

        .qz-choice {
            position: relative;
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 14px 16px;
            border: 1px solid var(--border);
            border-radius: 12px;
            background: var(--bg-section-alt, #f0f5fc);
            cursor: pointer;
            font-size: 15px;
            margin: 0;
            transition: border-color .15s, background .15s;
        }

        .qz-choice input {
            position: absolute;
            opacity: 0;
            pointer-events: none;
        }

        .qz-choice:hover {
            border-color: var(--cyan-dim, rgba(0, 119, 204, .3));
        }

        .qz-choice:focus-within {
            box-shadow: 0 0 0 3px rgba(0, 119, 204, .15);
        }

        .qz-choice.picked {
            border-color: var(--neon-cyan);
            background: rgba(0, 119, 204, .08);
        }

        .qz-letter {
            width: 32px;
            height: 32px;
            flex: 0 0 32px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 13px;
            background: #ffffff;
            border: 1px solid var(--border);
            color: var(--text-dim);
        }

        .qz-choice.picked .qz-letter {
            background: var(--neon-cyan);
            border-color: var(--neon-cyan);
            color: #ffffff;
        }

        .qz-nav {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-top: 22px;
        }

        .qz-btn,
        .qz-btn-primary {
            border-radius: 999px;
            font-weight: 700;
            font-size: 14px;
            padding: 11px 24px;
            display: inline-flex;
            align-items: center;
            gap: 9px;
            cursor: pointer;
            transition: transform .15s, box-shadow .15s, opacity .15s, color .15s;
        }

        .qz-btn {
            border: 1px solid var(--border);
            background: #ffffff;
            color: var(--text-dim);
        }

        .qz-btn:hover:not(:disabled) {
            color: var(--text-bright);
            border-color: var(--cyan-dim, rgba(0, 119, 204, .3));
        }

        .qz-btn-primary {
            border: 0;
            color: #ffffff;
            background: linear-gradient(120deg, var(--neon-cyan), var(--electric-purple));
            box-shadow: 0 6px 16px rgba(0, 85, 170, .22);
        }

        .qz-btn-primary:hover:not(:disabled) {
            transform: translateY(-1px);
            box-shadow: 0 10px 22px rgba(0, 85, 170, .28);
        }

        .qz-btn:disabled,
        .qz-btn-primary:disabled {
            opacity: .4;
            cursor: not-allowed;
            box-shadow: none;
        }

        .qz-btn-primary[hidden] {
            display: none;
        }

        .qz-hint {
            margin-top: 14px;
            font-size: 12px;
            color: var(--text-dim);
            text-align: center;
        }

        /* ── Dialogs ── */
        .qz-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, .45);
            z-index: 10000;
            align-items: center;
            justify-content: center;
        }

        .qz-overlay.open {
            display: flex;
        }

        .qz-dialog {
            background: #ffffff;
            border-radius: 14px;
            padding: 2rem 2rem 1.5rem;
            max-width: 380px;
            width: 90%;
            box-shadow: 0 12px 40px rgba(0, 0, 0, .18);
            text-align: center;
            animation: qzUp .22s ease;
        }

        .qz-dialog .qd-icon {
            font-size: 38px;
            color: var(--neon-cyan);
            margin-bottom: .8rem;
        }

        .qz-dialog.warn .qd-icon {
            color: var(--danger-red);
        }

        .qz-dialog h4 {
            font-size: 16px;
            font-weight: 800;
            margin-bottom: .4rem;
        }

        .qz-dialog p {
            font-size: 13px;
            color: var(--text-dim);
            margin-bottom: 1.4rem;
        }

        .qz-dialog .qd-btns {
            display: flex;
            gap: .8rem;
        }

        .qz-dialog .qd-btns button {
            border: none;
            border-radius: 8px;
            padding: 9px 18px;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            width: 100%;
        }

        .qd-cancel {
            background: var(--panel-mid, #e8eef8);
            color: var(--text-bright);
        }

        .qd-confirm {
            background: linear-gradient(120deg, var(--neon-cyan), var(--electric-purple));
            color: #ffffff;
        }

        .qz-dialog.warn .qd-confirm {
            background: var(--danger-red);
        }

        .qd-confirm:disabled {
            opacity: .6;
            cursor: wait;
        }

        /* ── Toast ── */
        #qzToast {
            position: fixed;
            bottom: 28px;
            left: 50%;
            transform: translateX(-50%);
            z-index: 99999;
            padding: 12px 20px;
            border-radius: 10px;
            font-size: 13.5px;
            font-weight: 600;
            color: #ffffff;
            min-width: 220px;
            max-width: 380px;
            text-align: center;
            box-shadow: 0 8px 28px rgba(0, 0, 0, .18);
            pointer-events: none;
            opacity: 0;
            transition: opacity .25s ease;
        }

        #qzToast.show {
            opacity: 1;
        }

        #qzToast.success {
            background: var(--neon-blue);
        }

        #qzToast.error {
            background: var(--danger-red);
        }

        #qzToast.warn {
            background: var(--accent-gold);
        }

        @keyframes qzIn {
            from {
                opacity: 0;
                transform: translateX(12px);
            }

            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        @keyframes qzUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* ══════════ RESULT SCREEN ══════════ */
        .rs-card {
            background: #ffffff;
            /* border: 1px solid var(--border); */
            border-radius: 20px;
            padding: 2rem 1.8rem;
            text-align: center;
            /* box-shadow: 0 8px 24px rgba(0, 85, 170, .08); */
            border: 1px solid var(--border);
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.06), 0 1px 2px rgba(0, 0, 0, 0.04);
        }

        .rs-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 12px;
            font-weight: 800;
            letter-spacing: 1.2px;
            text-transform: uppercase;
            padding: 6px 14px;
            border-radius: 999px;
        }

        .rs-card.pass .rs-badge {
            background: rgba(0, 119, 204, .1);
            color: var(--neon-blue);
        }

        .rs-card.fail .rs-badge {
            background: rgba(204, 34, 68, .08);
            color: var(--danger-red);
        }

        .rs-ring {
            width: 170px;
            height: 170px;
            margin: 22px auto 16px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .rs-ring-inner {
            width: 136px;
            height: 136px;
            border-radius: 50%;
            background: #ffffff;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }

        .rs-score {
            font-family: "Orbitron", sans-serif;
            font-size: 34px;
            font-weight: 800;
            line-height: 1;
        }

        .rs-card.pass .rs-score {
            color: var(--neon-blue);
        }

        .rs-card.fail .rs-score {
            color: var(--danger-red);
        }

        .rs-pct {
            font-size: 14px;
            font-weight: 700;
            color: var(--text-dim);
            margin-top: 6px;
        }

        .rs-title {
            font-family: "Orbitron", sans-serif;
            font-size: 16px;
            font-weight: 800;
            margin: 0 0 4px;
        }

        .rs-sub {
            font-size: 13px;
            color: var(--text-dim);
            margin: 0;
        }

        .rs-stats {
            display: flex;
            justify-content: center;
            gap: 12px;
            flex-wrap: wrap;
            margin: 20px 0 0;
        }

        .rs-stat {
            min-width: 120px;
            padding: 12px 16px;
            border-radius: 12px;
            border: 1px solid var(--border);
            background: var(--bg-section-alt, #f0f5fc);
        }

        .rs-stat b {
            display: block;
            font-family: "Orbitron", sans-serif;
            font-size: 20px;
        }

        .rs-stat span {
            font-size: 12px;
            color: var(--text-dim);
            font-weight: 600;
        }

        .rs-stat.ok b {
            color: var(--neon-blue);
        }

        .rs-stat.bad b {
            color: var(--danger-red);
        }

        .rs-actions {
            display: flex;
            justify-content: center;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 22px;
        }

        .rs-actions a.qz-btn-primary {
            text-decoration: none;
        }

        .rs-tip {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 18px;
            padding: 12px 16px;
            border-radius: 12px;
            background: rgba(0, 119, 204, .06);
            border: 1px dashed var(--cyan-dim, rgba(0, 119, 204, .3));
            font-size: 13px;
            color: var(--text-dim);
            text-align: left;
        }

        .rs-tip i {
            color: var(--neon-cyan);
            font-size: 18px;
        }

        /* ── answer review ── */
        /* ── Offcanvas (answer review) ── */
        .oc-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, .45);
            z-index: 10000;
            opacity: 0;
            visibility: hidden;
            transition: opacity .25s ease, visibility .25s ease;
        }

        .oc-backdrop.open {
            opacity: 1;
            visibility: visible;
        }

        .oc-panel {
            position: fixed;
            top: 0;
            right: 0;
            height: 100%;
            width: 520px;
            max-width: 100%;
            background: #ffffff;
            z-index: 10001;
            display: flex;
            flex-direction: column;
            box-shadow: -12px 0 40px rgba(0, 0, 0, .18);
            transform: translateX(100%);
            transition: transform .3s ease;
        }

        .oc-panel.open {
            transform: translateX(0);
        }

        .oc-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 18px 20px 12px;
            border-bottom: 1px solid var(--border);
        }

        .oc-head h5 {
            font-family: "Orbitron", sans-serif;
            font-size: 15px;
            font-weight: 800;
            margin: 0;
        }

        .oc-head small {
            font-size: 12px;
            color: var(--text-dim);
        }

        .oc-close {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            border: 1px solid var(--border);
            background: #ffffff;
            color: var(--text-dim);
            cursor: pointer;
            flex-shrink: 0;
        }

        .oc-close:hover {
            color: var(--text-bright);
            border-color: var(--cyan-dim, rgba(0, 119, 204, .3));
        }

        .oc-body {
            flex: 1;
            overflow-y: auto;
            padding: 16px 20px 28px;
            background: var(--bg-section-alt, #f0f5fc);
        }

        body.oc-lock {
            overflow: hidden;
        }

        .rv-filter {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
            padding: 12px 20px;
            border-bottom: 1px solid var(--border);
        }

        .rv-list {
            list-style: none;
            padding: 0;
            margin: 0;
            display: grid;
            gap: 14px;
        }

        .rv-filter button {
            border: 1px solid var(--border);
            background: #ffffff;
            color: var(--text-dim);
            font-size: 12.5px;
            font-weight: 700;
            padding: 7px 14px;
            border-radius: 999px;
            cursor: pointer;
        }

        .rv-filter button.active {
            background: var(--neon-cyan);
            border-color: var(--neon-cyan);
            color: #ffffff;
        }

        .rv-q {
            background: #ffffff;
            border: 1px solid var(--border);
            border-left: 5px solid var(--neon-blue);
            border-radius: 14px;
            padding: 18px 20px;
        }

        .rv-q.bad {
            border-left-color: var(--danger-red);
        }

        .rv-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            margin-bottom: 6px;
        }

        .rv-tag {
            font-size: 11.5px;
            font-weight: 800;
            padding: 3px 10px;
            border-radius: 999px;
            background: rgba(0, 119, 204, .1);
            color: var(--neon-blue);
        }

        .rv-q.bad .rv-tag {
            background: rgba(204, 34, 68, .08);
            color: var(--danger-red);
        }

        .rv-choices {
            display: grid;
            gap: 8px;
            margin-top: 12px;
        }

        .rv-choice {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 12px;
            border: 1px solid var(--border);
            border-radius: 10px;
            font-size: 14px;
            background: var(--bg-section-alt, #f0f5fc);
        }

        .rv-choice .qz-letter {
            width: 28px;
            height: 28px;
            flex: 0 0 28px;
        }

        .rv-choice .rv-note {
            margin-left: auto;
            font-size: 12px;
            font-weight: 700;
            white-space: nowrap;
        }

        .rv-choice.correct {
            border-color: var(--neon-blue);
            background: rgba(0, 119, 204, .08);
        }

        .rv-choice.correct .qz-letter {
            background: var(--neon-blue);
            border-color: var(--neon-blue);
            color: #ffffff;
        }

        .rv-choice.correct .rv-note {
            color: var(--neon-blue);
        }

        .rv-choice.wrong {
            border-color: var(--danger-red);
            background: rgba(204, 34, 68, .06);
        }

        .rv-choice.wrong .qz-letter {
            background: var(--danger-red);
            border-color: var(--danger-red);
            color: #ffffff;
        }

        .rv-choice.wrong .rv-note {
            color: var(--danger-red);
        }

        @media (max-width: 640px) {
            .qz-topbar {
                /* padding: 12px 16px; */
                padding: 1.5rem;
                flex-wrap: wrap;
            }

            .qz-meta {
                width: 100%;
                text-align: left;
            }

            .qz-back span {
                display: none;
            }

            .qz-card {
                padding: 1.2rem 1rem;
            }

            .qz-step {
                padding: 18px 16px;
            }

            .qz-qtext {
                font-size: 16px;
            }

            .qz-main {
                padding: 0 1.5rem 1.5rem;
            }
        }
    </style>
</head>

<body>

    <!-- Top bar -->
    <header class="qz-topbar">
        <a href="<?= htmlspecialchars($backUrl) ?>" class="qz-back" id="qzBackBtn">
            <!-- <i class="fa fa-arrow-left"></i> <span>Back</span> -->
            <i class="fa fa-chevron-left"></i>
            Back to Quiz page
        </a>

        <!-- <div class="qz-title">
            <small>Quiz</small>
            <h1><?= htmlspecialchars($assignment['task']) ?></h1>
        </div> -->

        <!-- <div class="qz-meta">
            <?= $qTotal ?> question<?= $qTotal === 1 ? '' : 's' ?> · Pass <?= $qPassNeed ?> of <?= $qTotal ?> (75%)
            <?php if ($dueDT): ?>
                <br><i class="fa fa-calendar-alt"></i>
                Due <?= date('M j, Y', strtotime($dueDT)) ?> at <?= date('g:i A', strtotime($dueDT)) ?>
            <?php endif; ?>
        </div> -->
    </header>

    <main class="qz-main">
        <?php if ($quizAttempt):
            $rTotal = max(1, (int) $quizAttempt['total']);
            $rScore = (int) $quizAttempt['score'];
            $rWrong = $rTotal - $rScore;
            $rPct = (int) round(($rScore / $rTotal) * 100);
            $rPassed = $rPct >= 75;
            $ringColor = $rPassed ? 'var(--neon-blue)' : 'var(--danger-red)';
            ?>

            <!-- ══════════ RESULT (screenshot this) ══════════ -->
            <div class="rs-card <?= $rPassed ? 'pass' : 'fail' ?>" id="resultCard">
                <span class="rs-badge">
                    <i class="fa <?= $rPassed ? 'fa-trophy' : 'fa-circle-exclamation' ?>"></i>
                    <?= $rPassed ? 'Passed' : 'Did not pass' ?>
                </span>

                <div class="rs-ring"
                    style="background: conic-gradient(<?= $ringColor ?> <?= $rPct ?>%, var(--panel-mid, #e8eef8) 0);">
                    <div class="rs-ring-inner">
                        <div class="rs-score"><?= $rScore ?> / <?= $rTotal ?></div>
                        <div class="rs-pct"><?= $rPct ?>%</div>
                    </div>
                </div>

                <h2 class="rs-title"><?= htmlspecialchars($assignment['task']) ?></h2>
                <p class="rs-sub">
                    <?php if ($studentName): ?><b><?= htmlspecialchars($studentName) ?></b> · <?php endif; ?>
                    Submitted <?= date('M j, Y g:i A', strtotime($quizAttempt['submitted_at'] ?? 'now')) ?>
                    · 75% needed to pass
                </p>

                <div class="rs-stats">
                    <div class="rs-stat ok"><b><?= $rScore ?></b><span>Correct</span></div>
                    <div class="rs-stat bad"><b><?= $rWrong ?></b><span>Wrong</span></div>
                    <div class="rs-stat"><b><?= $rTotal ?></b><span>Questions</span></div>
                </div>

                <div class="rs-actions">
                    <button type="button" class="qz-btn" id="rvToggle">
                        <i class="fa fa-list-check"></i> <span>See correct &amp; wrong answers</span>
                    </button>
                    <!-- <a href="<?= htmlspecialchars($backUrl) ?>#submissionArea" class="qz-btn-primary">
                            <i class="fa fa-upload"></i> Upload screenshot
                        </a> -->
                </div>

                <!-- <div class="rs-tip">
                        <i class="fa fa-camera"></i>
                        <span>Take a screenshot of this result, then click <b>Upload screenshot</b> and turn it in under
                            <b>Your submission</b>.</span>
                    </div> -->
            </div>

            <!-- ── Answer review (offcanvas) ── -->
            <div class="oc-backdrop" id="ocBackdrop"></div>

            <aside class="oc-panel" id="ocPanel" role="dialog" aria-modal="true" aria-labelledby="ocTitle"
                aria-hidden="true">
                <div class="oc-head">
                    <div>
                        <h5 id="ocTitle">Answer review</h5>
                        <small><?= $rScore ?> correct · <?= $rWrong ?> wrong · <?= $rTotal ?> questions</small>
                    </div>
                    <button type="button" class="oc-close" id="ocClose" aria-label="Close">
                        <i class="fa fa-xmark"></i>
                    </button>
                </div>

                <div class="rv-filter" id="rvFilter">
                    <button type="button" class="active" data-f="all">All (<?= $rTotal ?>)</button>
                    <button type="button" data-f="ok">Correct (<?= $rScore ?>)</button>
                    <button type="button" data-f="bad">Wrong (<?= $rWrong ?>)</button>
                </div>

                <div class="oc-body">
                    <ol class="rv-list" id="rvList">
                        <?php foreach ($quizReview as $i => $q):
                            $picked = $q['student_answer'] ?? null;
                            $correct = $q['correct_answer'] ?? null;
                            $isOk = (int) ($q['is_correct'] ?? 0) === 1;
                            ?>
                            <li class="rv-q <?= $isOk ? 'ok' : 'bad' ?>" data-r="<?= $isOk ? 'ok' : 'bad' ?>">
                                <div class="rv-head">
                                    <div class="qz-qnum" style="margin:0;">Question <?= $i + 1 ?></div>
                                    <span class="rv-tag">
                                        <i class="fa <?= $isOk ? 'fa-check' : 'fa-xmark' ?>"></i>
                                        <?= $isOk ? 'Correct' : 'Wrong' ?>
                                    </span>
                                </div>
                                <div class="qz-qtext" style="font-size:16px;margin-bottom:0;">
                                    <?= htmlspecialchars($q['question']) ?>
                                </div>

                                <div class="rv-choices">
                                    <?php foreach (['a', 'b', 'c', 'd'] as $L):
                                        if (($q['choice_' . $L] ?? '') === '')
                                            continue;
                                        $cls = '';
                                        $note = '';
                                        if ($L === $correct) {
                                            $cls = 'correct';
                                            $note = $L === $picked ? 'Your answer · Correct' : 'Correct answer';
                                        } elseif ($L === $picked) {
                                            $cls = 'wrong';
                                            $note = 'Your answer';
                                        }
                                        ?>
                                        <div class="rv-choice <?= $cls ?>">
                                            <span class="qz-letter"><?= strtoupper($L) ?></span>
                                            <span><?= htmlspecialchars($q['choice_' . $L]) ?></span>
                                            <?php if ($note): ?>
                                                <span class="rv-note">
                                                    <i class="fa <?= $cls === 'correct' ? 'fa-check' : 'fa-xmark' ?>"></i> <?= $note ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                </div>
            </aside>

        <?php else: ?>

            <!-- <?php if (!empty($assignment['instructions'])): ?>
                    <p class="qz-instr"><?= nl2br(htmlspecialchars($assignment['instructions'])) ?></p>
                <?php endif; ?> -->

            <form class="qz-card" id="quizForm" onsubmit="return false;">
                <div class="qz-top">
                    <h5>Question <span id="qzNum">1</span> of <?= $qTotal ?></h5>
                    <span class="qz-count"><span id="qzAnswered">0</span> of <?= $qTotal ?> answered</span>
                </div>

                <div class="qz-bar"><i id="qzBar"></i></div>

                <div class="qz-dots">
                    <?php for ($i = 0; $i < $qTotal; $i++): ?>
                        <button type="button" class="qz-dot" data-go="<?= $i ?>"
                            aria-label="Go to question <?= $i + 1 ?>"><?= $i + 1 ?></button>
                    <?php endfor; ?>
                </div>

                <?php foreach ($quizQuestions as $i => $q): ?>
                    <section class="qz-step<?= $i === 0 ? ' active' : '' ?>" data-step="<?= $i ?>">
                        <div class="qz-qnum">Question <?= $i + 1 ?></div>
                        <div class="qz-qtext"><?= htmlspecialchars($q['question']) ?></div>
                        <div class="qz-choices">
                            <?php foreach (['a', 'b', 'c', 'd'] as $L):
                                if (($q['choice_' . $L] ?? '') === '')
                                    continue; ?>
                                <label class="qz-choice">
                                    <input type="radio" name="answers[<?= (int) $q['id'] ?>]" value="<?= $L ?>">
                                    <span class="qz-letter"><?= strtoupper($L) ?></span>
                                    <span><?= htmlspecialchars($q['choice_' . $L]) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </section>
                <?php endforeach; ?>

                <div class="qz-nav">
                    <button type="button" class="qz-btn" id="qzPrev">
                        <i class="fa fa-arrow-left"></i> Previous
                    </button>
                    <button type="button" class="qz-btn-primary" id="qzNext">
                        Next <i class="fa fa-arrow-right"></i>
                    </button>
                    <button type="button" class="qz-btn-primary" id="qzSubmit" hidden>
                        Submit quiz <i class="fa fa-paper-plane"></i>
                    </button>
                </div>

                <!-- <div class="qz-hint">Tip: press A, B, C or D to pick an answer.</div> -->
            </form>
        <?php endif; ?>
    </main>

    <?php if (!$quizAttempt): ?>
        <!-- Submit confirm -->
        <div class="qz-overlay" id="qzConfirm">
            <div class="qz-dialog">
                <div class="qd-icon"><i class="fa fa-clipboard-check"></i></div>
                <h4>Submit your quiz?</h4>
                <p>You answered all <?= $qTotal ?> questions. You can take this quiz only once, and your score shows
                    right after you submit.</p>
                <div class="qd-btns">
                    <button type="button" class="qd-cancel" id="qzConfirmNo">Review answers</button>
                    <button type="button" class="qd-confirm" id="qzConfirmYes">Yes, submit</button>
                </div>
            </div>
        </div>

        <!-- Leave confirm (Back with unsaved answers) -->
        <div class="qz-overlay" id="qzLeave">
            <div class="qz-dialog warn">
                <div class="qd-icon"><i class="fa fa-exclamation-triangle"></i></div>
                <h4>Leave the quiz?</h4>
                <p>Your answers aren't saved yet. If you go back now, you'll start over next time.</p>
                <div class="qd-btns">
                    <button type="button" class="qd-cancel" id="qzLeaveNo">Stay</button>
                    <button type="button" class="qd-confirm" id="qzLeaveYes">Leave</button>
                </div>
            </div>
        </div>

    <?php endif; ?>

    <div id="qzToast"></div>

    <?php if ($quizAttempt): ?>
        <script>
            // ── Result screen: answer review offcanvas ──
            (function () {
                const btn = document.getElementById('rvToggle');
                const panel = document.getElementById('ocPanel');
                const backdrop = document.getElementById('ocBackdrop');
                const closeBtn = document.getElementById('ocClose');
                const list = document.getElementById('rvList');
                const filter = document.getElementById('rvFilter');
                if (!btn || !panel) return;

                function openPanel() {
                    panel.classList.add('open');
                    backdrop.classList.add('open');
                    panel.setAttribute('aria-hidden', 'false');
                    document.body.classList.add('oc-lock');
                    closeBtn.focus();
                }

                function closePanel() {
                    panel.classList.remove('open');
                    backdrop.classList.remove('open');
                    panel.setAttribute('aria-hidden', 'true');
                    document.body.classList.remove('oc-lock');
                    btn.focus();
                }

                btn.addEventListener('click', openPanel);
                closeBtn.addEventListener('click', closePanel);
                backdrop.addEventListener('click', closePanel);
                document.addEventListener('keydown', e => {
                    if (e.key === 'Escape' && panel.classList.contains('open')) closePanel();
                });

                filter.querySelectorAll('button').forEach(b => b.addEventListener('click', () => {
                    filter.querySelectorAll('button').forEach(x => x.classList.toggle('active', x === b));
                    list.querySelectorAll('.rv-q').forEach(q => {
                        q.style.display = (b.dataset.f === 'all' || q.dataset.r === b.dataset.f) ? '' : 'none';
                    });
                    panel.querySelector('.oc-body').scrollTo({ top: 0 });
                }));
            })();
        </script>
    <?php else: ?>
        <script>
            (function () {
                const ASSIGNMENT_ID = <?= (int) $assignment['id'] ?>;
                const BACK_URL = <?= json_encode($backUrl) ?>;

                const form = document.getElementById('quizForm');
                const steps = Array.from(form.querySelectorAll('.qz-step'));
                const dots = Array.from(document.querySelectorAll('.qz-dot'));
                const total = steps.length;

                const numEl = document.getElementById('qzNum');
                const answeredEl = document.getElementById('qzAnswered');
                const bar = document.getElementById('qzBar');
                const prevBtn = document.getElementById('qzPrev');
                const nextBtn = document.getElementById('qzNext');
                const submitBtn = document.getElementById('qzSubmit');
                const confirmBox = document.getElementById('qzConfirm');
                const leaveBox = document.getElementById('qzLeave');
                const yesBtn = document.getElementById('qzConfirmYes');

                let current = 0;
                let leaving = false; // true once submitted or the student chose to leave

                // ── Toast ──
                let toastTimer = null;
                function toast(msg, type) {
                    const t = document.getElementById('qzToast');
                    t.textContent = msg;
                    t.className = 'show ' + (type || 'error');
                    clearTimeout(toastTimer);
                    toastTimer = setTimeout(() => { t.className = type || 'error'; }, 3200);
                }

                // ── State ──
                const isAnswered = i => !!steps[i].querySelector('input:checked');
                const answeredCount = () => steps.filter((_, i) => isAnswered(i)).length;
                const anyDialogOpen = () => confirmBox.classList.contains('open') || leaveBox.classList.contains('open');

                function refresh() {
                    steps.forEach(s => s.querySelectorAll('.qz-choice').forEach(l =>
                        l.classList.toggle('picked', l.querySelector('input').checked)));

                    dots.forEach((d, i) => {
                        d.classList.toggle('answered', isAnswered(i));
                        d.classList.toggle('current', i === current);
                    });

                    const n = answeredCount();
                    answeredEl.textContent = n;
                    bar.style.width = (n / total * 100) + '%';

                    nextBtn.disabled = !isAnswered(current);   // NEW
                }

                function show(i) {
                    current = Math.max(0, Math.min(total - 1, i));
                    steps.forEach((s, k) => s.classList.toggle('active', k === current));
                    numEl.textContent = current + 1;

                    const last = current === total - 1;
                    prevBtn.disabled = current === 0;
                    nextBtn.hidden = last;
                    submitBtn.hidden = !last;
                    nextBtn.disabled = !isAnswered(current);

                    refresh();
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                }

                // ── Navigation ──
                form.addEventListener('change', refresh);
                prevBtn.addEventListener('click', () => show(current - 1));
                nextBtn.addEventListener('click', () => {
                    if (!isAnswered(current)) {
                        toast('Please choose an answer first.', 'warn');
                        return;
                    }
                    show(current + 1);
                });
                dots.forEach(d => d.addEventListener('click', () => show(+d.dataset.go)));

                // A–D or 1–4 picks an answer on the current question
                document.addEventListener('keydown', e => {
                    if (e.key === 'Escape') {
                        confirmBox.classList.remove('open');
                        leaveBox.classList.remove('open');
                        return;
                    }
                    if (anyDialogOpen() || e.ctrlKey || e.metaKey || e.altKey) return;

                    const map = { a: 0, b: 1, c: 2, d: 3, '1': 0, '2': 1, '3': 2, '4': 3 };
                    const idx = map[(e.key || '').toLowerCase()];
                    if (idx === undefined) return;

                    const input = steps[current].querySelectorAll('input[type="radio"]')[idx];
                    if (input) {
                        input.checked = true;
                        refresh();
                    }
                });

                // ── Back button ──
                document.getElementById('qzBackBtn').addEventListener('click', e => {
                    if (answeredCount() === 0) return; // nothing to lose, just go
                    e.preventDefault();
                    leaveBox.classList.add('open');
                });
                document.getElementById('qzLeaveNo').addEventListener('click', () => leaveBox.classList.remove('open'));
                document.getElementById('qzLeaveYes').addEventListener('click', () => {
                    leaving = true;
                    window.location.href = BACK_URL;
                });
                leaveBox.addEventListener('click', e => { if (e.target === leaveBox) leaveBox.classList.remove('open'); });

                // ── Submit ──
                submitBtn.addEventListener('click', () => {
                    const missing = steps.findIndex((_, i) => !isAnswered(i));
                    if (missing !== -1) {
                        show(missing);
                        toast('Question ' + (missing + 1) + ' has no answer yet.', 'warn');
                        return;
                    }
                    yesBtn.disabled = false;
                    yesBtn.textContent = 'Yes, submit';
                    confirmBox.classList.add('open');
                });

                document.getElementById('qzConfirmNo').addEventListener('click', () => confirmBox.classList.remove('open'));
                confirmBox.addEventListener('click', e => { if (e.target === confirmBox) confirmBox.classList.remove('open'); });

                yesBtn.addEventListener('click', () => {
                    yesBtn.disabled = true;
                    yesBtn.textContent = 'Submitting…';
                    submitBtn.disabled = true;

                    const fd = new FormData(form);
                    fd.append('assignment_id', ASSIGNMENT_ID);

                    fetch('/learning_management/public/?url=submit_assignment_quiz', { method: 'POST', body: fd })
                        .then(r => r.text())
                        .then(raw => {
                            let d;
                            try { d = JSON.parse(raw); } catch (e) { d = { success: false }; }

                            confirmBox.classList.remove('open');
                            if (d.success) {
                                // Stay on this page — it reloads into the result screen
                                leaving = true;
                                toast('Quiz submitted. Loading your result…', 'success');
                                setTimeout(() => { window.location.replace(window.location.href); }, 700);
                            } else {
                                toast(d.message || 'Could not submit the quiz.', 'error');
                                submitBtn.disabled = false;
                            }
                        })
                        .catch(() => {
                            confirmBox.classList.remove('open');
                            toast('Network problem. Check your connection and try again.', 'error');
                            submitBtn.disabled = false;
                        });
                });

                // Browser back / tab close with unsaved answers
                window.addEventListener('beforeunload', e => {
                    if (!leaving && answeredCount() > 0) {
                        e.preventDefault();
                        e.returnValue = '';
                    }
                });

                show(0);
            })();
        </script>
    <?php endif; ?>
</body>

</html>