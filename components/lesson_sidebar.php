<?php
/**
 * LESSON SIDEBAR
 * Every lesson in the module; each one opens to show its parts
 * (reading, images, video, quiz, flashcards, activity, games).
 * Clicking a part shows ONLY that part on the right (see the
 * "LESSON PAGER" code at the end of lessons.js).
 *
 * Uses variables already set by StudentsController::subject_lessons():
 *   $lessons, $lessonOutline, $lessonId, $lessonCompletion, $subject,
 *   $moduleId, $module, $completedCount, $totalLessons, $progressPct
 */
$lsIcons = [
    'text' => ['fa-book-open', 't-read'],
    'image' => ['fa-image', 't-image'],
    'video' => ['fa-play', 't-video'],
    'flashcards' => ['fa-clone', 't-flash'],
    'quiz' => ['fa-bolt', 't-quiz'],
    'activity' => ['fa-pencil', 't-act'],
    'dragdrop' => ['fa-arrows-alt', 't-game'],
    'arrange' => ['fa-arrows-up-down', 't-game'],
    'connect' => ['fa-link', 't-game'],
];
$lessonOutline = $lessonOutline ?? [];

/* Fallback (teacher / super admin preview): the controller didn't build
   $lessonOutline, so build it for the OPEN lesson from the page's own data. */
if (!empty($lessonId) && empty($lessonOutline[(int) $lessonId])) {
    $built = [];
    $blocks = array_values($contentBlocks ?? []);
    $i = 0;
    $n = count($blocks);

    while ($i < $n) {
        $b = $blocks[$i];
        $type = $b['type'] ?? '';

        if ($type === 'text' && (trim($b['title'] ?? '') !== '' || trim($b['body'] ?? '') !== '')) {
            $built[] = [
                'type' => 'text',
                'anchor' => 'block-' . (int) $b['id'],
                'title' => trim($b['title'] ?? '') !== '' ? trim($b['title']) : 'Reading',
                'meta' => 'Reading',
                'done' => false,
            ];
            $i++;
        } elseif ($type === 'image') {
            // consecutive images = ONE gallery page (same grouping as the lesson page)
            $start = $i;
            $count = 0;
            while ($i < $n && ($blocks[$i]['type'] ?? '') === 'image') {
                $count++;
                $i++;
            }
            $built[] = [
                'type' => 'image',
                'anchor' => 'block-' . (int) $blocks[$start]['id'],
                'title' => trim($blocks[$start]['title'] ?? '') !== '' ? trim($blocks[$start]['title']) : 'Image Gallery',
                'meta' => $count . ' image' . ($count > 1 ? 's' : ''),
                'done' => false,
            ];
        } elseif ($type === 'video' && !empty($b['file_path']) && function_exists('youtubeEmbed') && youtubeEmbed($b['file_path'])) {
            $built[] = [
                'type' => 'video',
                'anchor' => 'block-' . (int) $b['id'],
                'title' => trim($b['title'] ?? '') !== '' ? trim($b['title']) : 'Video',
                'meta' => 'Video',
                'done' => false,
            ];
            $i++;
        } else {
            $i++;
        }
    }

    // same order as the lesson page
    if (!empty($quizData))
        $built[] = ['type' => 'quiz', 'anchor' => 'quizCta', 'title' => 'Quiz', 'meta' => 'Quiz', 'done' => false];
    if (!empty($flashcards))
        $built[] = ['type' => 'flashcards', 'anchor' => 'section-flashcards', 'title' => 'Flashcards', 'meta' => count($flashcards) . ' cards', 'done' => false];
    if (!empty($activityData))
        $built[] = ['type' => 'activity', 'anchor' => 'section-activities', 'title' => 'Activity', 'meta' => 'Activity', 'done' => false];
    if (!empty($arrangeStepsData))
        $built[] = ['type' => 'arrange', 'anchor' => 'section-arrangesteps', 'title' => 'Arrange the Steps', 'meta' => 'Game', 'done' => false];
    if (!empty($connectPairsData))
        $built[] = ['type' => 'connect', 'anchor' => 'section-connectpairs', 'title' => 'Connect the Dots', 'meta' => 'Game', 'done' => false];
    if (!empty($dragDropData))
        $built[] = ['type' => 'dragdrop', 'anchor' => 'section-dragdrop', 'title' => 'Drag and Drop', 'meta' => 'Game', 'done' => false];

    $lessonOutline[(int) $lessonId] = $built;
}
?>

<style>
    /* =========================================================
       LESSON SIDEBAR — light theme, neon-cyan (#0077cc) accents
    ========================================================= */
    :root {
        --ls-w: 340px;
        --ls-cyan: #0077cc;
        /* = --neon-cyan */
        --ls-cyan-soft: rgba(0, 119, 204, .08);
        --ls-cyan-line: rgba(0, 119, 204, .22);
        --ls-bg: #ffffff;
        --ls-bg2: #f5f9fd;
        /* open lesson card */
        --ls-edge: #e3ebf4;
        --ls-text: #0a1a2e;
        --ls-muted: #6b7f99;
        --ls-green: #16a34a;

        /* part icon colors (soft tinted tiles) */
        --t-read: #0077cc;
        --t-video: #e8590c;
        --t-image: #b38a00;
        --t-flash: #3b6fd8;
        --t-quiz: #0a8f4f;
        --t-act: #7b4fd6;
        --t-game: #d63384;
        --t-open: #6b7f99;
    }

    /* ---------- Two-column shell: sidebar | lesson ---------- */
    .lessons-shell,
    .lessons-shell.view-list,
    .lessons-shell.view-lesson {
        display: grid;
        grid-template-columns: var(--ls-w) minmax(0, 1fr);
        grid-template-rows: minmax(0, 1fr);
        height: 100vh;
        overflow: hidden;
    }

    .lessons-shell>.ls-side {
        grid-column: 1;
        grid-row: 1;
    }

    .lessons-shell>.lessons-main {
        grid-column: 2;
        grid-row: 1;
        display: flex !important;
        flex-direction: column;
        height: 100vh;
        overflow-y: auto;
        overflow-x: hidden;
    }

    .lessons-shell .lessons-sidebar {
        display: none !important;
    }

    .lessons-shell.shell-visible .ls-side {
        animation: sidebarSlideIn .55s cubic-bezier(.2, .8, .2, 1) both;
    }

    .lessons-content-wrap {
        width: 100%;
        max-width: 1000px;
        margin: 0 auto;
        padding: 44px 40px 40px;
    }

    /* =========================================================
       ONE PART AT A TIME
    ========================================================= */
    .ls-paged .ls-page {
        display: none !important;
    }

    .ls-paged .ls-page.is-shown {
        display: block !important;
        animation: lsPageIn .3s ease both;
    }

    @keyframes lsPageIn {
        from {
            opacity: 0;
            transform: translateY(8px);
        }

        to {
            opacity: 1;
            transform: none;
        }
    }

    /* Bottom nav: Previous | Part 2 of 8 | Next */
    .lesson-bottom-nav {
        gap: 12px;
    }

    .ls-nav-group {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .ls-pg-btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 10px 22px;
        border-radius: 9px;
        font-size: 14.5px;
        font-weight: 700;
        cursor: pointer;
        transition: transform .15s, box-shadow .15s, background .15s;
    }

    .ls-pg-prev {
        background: #fff;
        border: 1.5px solid var(--panel-border, rgba(0, 100, 200, .15));
        color: var(--text-dim, #4a6080);
    }

    .ls-pg-prev:hover {
        border-color: #0077cc;
        color: #0077cc;
    }

    .ls-pg-next {
        background: #0077cc;
        border: none;
        color: #fff;
    }

    .ls-pg-next:hover {
        transform: translateY(-1px);
        box-shadow: 0 6px 16px rgba(0, 119, 204, .3);
    }

    .ls-pg-count {
        font-size: 13px;
        font-weight: 600;
        color: var(--text-dim, #4a6080);
    }

    /* "Lessons" button above the lesson: phones only */
    .ls-open-btn {
        display: none;
    }

    /* =========================================================
       SIDEBAR
    ========================================================= */
    .ls-side {
        background: var(--ls-bg);
        color: var(--ls-text);
        border-right: 1px solid var(--ls-edge);
        display: flex;
        flex-direction: column;
        min-height: 0;
        height: 100vh;
        z-index: 20;
        position: relative;
    }

    .ls-side-head {
        padding: 24px 22px 20px;
        /* padding: 24px 12px 20px; */
        /* thin neon-cyan line on top */
        flex-shrink: 0;
    }

    .ls-side-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 16px;
    }

    /* .ls-side-back {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-size: 13.5px;
        font-weight: 600;
        color: var(--ls-muted);
        transition: color .15s, transform .15s;
    } */

    .ls-side-back {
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
        /* margin-bottom: 1rem; */
        padding: 10px 20px;
        border-radius: 10px;
        background-color: var(--neon-cyan);
    }

    .ls-side-back .fa {
        font-size: 11px;
    }

    /* .ls-side-back:hover {
        color: var(--ls-cyan);
        transform: translateX(-2px);
    } */

    .ls-side-close {
        display: none;
        width: 34px;
        height: 34px;
        border-radius: 9px;
        border: 1px solid var(--ls-edge);
        align-items: center;
        justify-content: center;
        color: var(--ls-muted);
        cursor: pointer;
        margin: 0;
    }

    .ls-side-chip {
        display: inline-block;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: .1em;
        text-transform: uppercase;
        padding: 5px 12px;
        border-radius: 99px;
        background: var(--ls-cyan-soft);
        border: 1px solid var(--ls-cyan-line);
        color: var(--ls-cyan);
        margin-bottom: 10px;
    }

    .ls-side-title {
        font-family: "Orbitron", sans-serif;
        font-size: 16px;
        font-weight: 700;
        line-height: 1.45;
        color: var(--ls-text);
        margin-bottom: 18px;
    }

    .ls-side-progress-label {
        display: flex;
        justify-content: space-between;
        font-size: 12px;
        color: var(--ls-muted);
        margin-bottom: 8px;
    }

    .ls-side-progress-label b {
        color: var(--ls-cyan);
    }

    .ls-side-track {
        height: 8px;
        border-radius: 99px;
        background: var(--ls-edge);
        overflow: hidden;
    }

    .ls-side-fill {
        height: 100%;
        border-radius: 99px;
        background: var(--ls-cyan);
        transition: width .6s ease;
    }

    .ls-side-scroll {
        flex: 1;
        overflow-y: auto;
        padding: 16px 12px 30px;
        border-top: 1px solid var(--border);
    }

    .ls-side-scroll::-webkit-scrollbar {
        width: 6px;
    }

    .ls-side-scroll::-webkit-scrollbar-thumb {
        background: #cfdbe8;
        border-radius: 6px;
    }

    .ls-side-label {
        font-size: 11px;
        font-weight: 700;
        letter-spacing: .14em;
        text-transform: uppercase;
        color: var(--ls-muted);
        padding: 6px 10px 10px;
    }

    /* ---------- One lesson (accordion) ---------- */
    .ls-lesson {
        border-radius: 14px;
        margin-bottom: 6px;
        border: 1px solid transparent;
        transition: background .2s, border-color .2s;
    }

    .ls-lesson[open] {
        background: var(--ls-bg2);
        border-color: var(--ls-edge);
    }

    .ls-lesson.is-active {
        border-color: var(--ls-cyan-line);
    }

    .ls-lesson-sum {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 12px;
        border-radius: 14px;
        cursor: pointer;
        list-style: none;
        user-select: none;
        transition: background .15s;
    }

    .ls-lesson-sum::-webkit-details-marker {
        display: none;
    }

    .ls-lesson-sum:hover {
        background: var(--ls-cyan-soft);
    }

    .ls-lesson-num {
        width: 40px;
        height: 40px;
        flex-shrink: 0;
        border-radius: 11px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-family: "Orbitron", sans-serif;
        font-size: 14px;
        font-weight: 700;
        background: #fff;
        color: var(--ls-muted);
        border: 1px solid var(--ls-edge);
    }

    .ls-lesson.is-active .ls-lesson-num {
        background: var(--ls-cyan);
        border-color: var(--ls-cyan);
        color: #fff;
    }

    .ls-lesson.is-done .ls-lesson-num {
        /* background: #e9f8ef; */
        background-color: var(--neon-cyan);
        /* border-color: #bfe8cf; */
        /* color: var(--ls-green); */
        /* color: var(--neon-cyan); */
        color: #ffffff;
    }

    .ls-lesson-info {
        flex: 1;
        min-width: 0;
        display: flex;
        flex-direction: column;
    }

    .ls-lesson-title {
        font-size: 14px;
        font-weight: 600;
        line-height: 1.3;
        color: var(--ls-text);
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .ls-lesson.is-active .ls-lesson-title {
        color: var(--ls-cyan);
    }

    .ls-lesson-meta {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-top: 5px;
        font-size: 11.5px;
        color: var(--ls-muted);
    }

    .ls-mini-track {
        width: 64px;
        height: 4px;
        border-radius: 99px;
        background: var(--ls-edge);
        overflow: hidden;
        flex-shrink: 0;
    }

    .ls-mini-track span {
        display: block;
        height: 100%;
        background: var(--ls-cyan);
        border-radius: 99px;
    }

    .ls-lesson.is-done .ls-mini-track span {
        /* background: var(--ls-green); */
        background: var(--neon-cyan);
    }

    .ls-lesson-chev {
        color: var(--ls-muted);
        font-size: 12px;
        transition: transform .25s ease;
    }

    .ls-lesson[open] .ls-lesson-chev {
        transform: rotate(180deg);
        color: var(--ls-cyan);
    }

    /* ---------- Parts inside a lesson ---------- */
    .ls-parts {
        position: relative;
        list-style: none;
        margin: 0;
        padding: 2px 10px 12px 30px;
    }

    /* .ls-parts::before {
        content: "";
        position: absolute;
        left: 31px;
        top: 4px;
        bottom: 18px;
        width: 2px;
        background: var(--ls-edge);
        border-radius: 2px;
    } */

    .ls-part {
        position: relative;
        display: flex;
        align-items: center;
        gap: 11px;
        padding: 9px 10px 9px 22px;
        border-radius: 10px;
        color: var(--ls-text);
        transition: background .15s;
    }

    /* .ls-part::before {
        content: "";
        position: absolute;
        left: 2px;
        top: 50%;
        width: 14px;
        height: 2px;
        background: var(--ls-edge);
    } */

    .ls-part:hover {
        background: #fff;
        color: var(--ls-text);
    }

    /* the part shown on the right */
    .ls-part.is-current,
    .ls-part.is-reading {
        background: #fff;
        box-shadow: 0 1px 4px rgba(10, 26, 46, .06), inset 3px 0 0 var(--ls-cyan);
    }

    .ls-part.is-current .ls-part-title,
    .ls-part.is-reading .ls-part-title {
        color: var(--ls-cyan);
    }

    .ls-part.is-current::before,
    .ls-part.is-reading::before {
        background: var(--ls-cyan);
    }

    .ls-part-icon {
        width: 32px;
        height: 32px;
        flex-shrink: 0;
        border-radius: 9px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 13px;
        color: var(--c);
        background: color-mix(in srgb, var(--c) 10%, #fff);
        border: 1px solid color-mix(in srgb, var(--c) 18%, #fff);
    }

    .t-read {
        --c: var(--t-read);
    }

    .t-video {
        --c: var(--t-video);
    }

    .t-image {
        --c: var(--t-image);
    }

    .t-flash {
        --c: var(--t-flash);
    }

    .t-quiz {
        --c: var(--t-quiz);
    }

    .t-act {
        --c: var(--t-act);
    }

    .t-game {
        --c: var(--t-game);
    }

    .t-open {
        --c: var(--t-open);
    }

    .ls-part-info {
        flex: 1;
        min-width: 0;
        display: flex;
        flex-direction: column;
    }

    .ls-part-title {
        font-size: 13px;
        font-weight: 600;
        line-height: 1.3;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .ls-part-meta {
        font-size: 11px;
        color: var(--ls-muted);
        margin-top: 2px;
    }

    .ls-part-open .ls-part-title {
        color: var(--ls-muted);
    }

    .ls-part-status {
        width: 9px;
        height: 9px;
        flex-shrink: 0;
        border-radius: 50%;
        background: #d5dfea;
    }

    .ls-part-status.done {
        background: var(--ls-green);
    }

    .ls-part-status.current {
        background: var(--ls-cyan);
        box-shadow: 0 0 0 4px var(--ls-cyan-soft);
    }

    .ls-part-empty {
        font-size: 12px;
        color: var(--ls-muted);
        padding: 8px 10px 8px 22px;
        font-style: italic;
    }

    .ls-side-backdrop {
        display: none;
    }

    /* =========================================================
       PHONES / TABLETS — sidebar becomes a slide-in drawer
    ========================================================= */
    @media (max-width: 960px) {

        .lessons-shell,
        .lessons-shell.view-list,
        .lessons-shell.view-lesson {
            grid-template-columns: minmax(0, 1fr);
        }

        .lessons-shell>.lessons-main {
            grid-column: 1;
        }

        .ls-side {
            position: fixed;
            inset: 0 auto 0 0;
            width: min(var(--ls-w), 88vw);
            z-index: 1000;
            transform: translateX(-100%);
            transition: transform .3s cubic-bezier(.2, .8, .2, 1);
        }

        .lessons-shell.shell-visible .ls-side {
            animation: none;
        }

        .ls-side-toggle:checked~.ls-side {
            transform: none;
        }

        .ls-side-backdrop {
            display: block;
            position: fixed;
            inset: 0;
            z-index: 999;
            margin: 0;
            background: rgba(5, 13, 20, .5);
            opacity: 0;
            pointer-events: none;
            transition: opacity .25s;
        }

        .ls-side-toggle:checked~.ls-side-backdrop {
            opacity: 1;
            pointer-events: auto;
        }

        .ls-side-close {
            display: flex;
        }

        .ls-open-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 16px;
            padding: 8px 14px;
            border-radius: 9px;
            background: #0077cc;
            color: #fff;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
        }

        .lessons-content-wrap {
            padding: 24px 16px 40px;
        }

        .ls-pg-count {
            display: none;
        }
    }

    .ls-lesson.is-locked {
        opacity: .6;
        cursor: not-allowed;
    }

    .ls-lesson.is-locked .ls-lesson-sum {
        cursor: not-allowed;
    }

    .ls-lesson.is-locked .ls-lesson-sum:hover {
        background: transparent;
    }

    .ls-lesson.is-locked .ls-lesson-num {
        background: #f1f5f9;
        color: #94a3b8;
    }
</style>

<input type="checkbox" id="lsSideToggle" class="ls-side-toggle" hidden>

<aside class="ls-side" id="lsSide" aria-label="Lessons">
    <div class="ls-side-head">
        <div class="ls-side-top">
            <?php
            // Teacher / super admin preview sets $pvBackUrl. Students fall back to their own modules page.
            $sbBackUrl = !empty($pvBackUrl)
                ? $pvBackUrl
                : '/learning_management/public/?url=modules&subject=' . urlencode($subject);
            ?>
            <a class="ls-side-back" href="<?= htmlspecialchars($sbBackUrl) ?>">
                <i class="fa fa-chevron-left"></i> Back to Modules
            </a>
            <label for="lsSideToggle" class="ls-side-close" aria-label="Close lessons"><i
                    class="fa fa-times"></i></label>
        </div>

        <span class="ls-side-chip"><?= htmlspecialchars($module['subject_name'] ?? $subject) ?></span>
        <div class="ls-side-title"><?= htmlspecialchars($module['title'] ?? '') ?></div>

        <div class="ls-side-progress-label">
            <span><?= (int) $completedCount ?> of <?= (int) $totalLessons ?> lessons done</span>
            <b id="progressPercent"><?= (int) $progressPct ?>%</b>
        </div>
        <div class="ls-side-track">
            <div class="ls-side-fill" id="progressBar" style="width:<?= (int) $progressPct ?>%"></div>
        </div>
    </div>

    <nav class="ls-side-scroll" id="lsSideScroll">
        <div class="ls-side-label">Lessons · <?= count($lessons) ?></div>

        <?php foreach ($lessons as $i => $l):
            $lid = (int) $l['id'];
            $isActive = ($lid === (int) $lessonId);
            $isDone = !empty($lessonCompletion[$lid]);
            $parts = $lessonOutline[$lid] ?? [];
            $partsTotal = count($parts);
            $partsDone = count(array_filter($parts, fn($p) => !empty($p['done'])));
            $pct = $partsTotal ? (int) round($partsDone / $partsTotal * 100) : ($isDone ? 100 : 0);
            $rawTitle = preg_replace('/^Lesson\s*\d+\s*:\s*/i', '', $l['title']);
            $lessonUrl = lUrl($subject, $moduleId, $lid);

            $isLocked = !empty($lockedLessons[$lid] ?? false);
            if ($isLocked): ?>
                <div class="ls-lesson is-locked" aria-disabled="true" title="Locked by your teacher">
                    <div class="ls-lesson-sum">
                        <span class="ls-lesson-num"><i class="fa fa-lock"></i></span>
                        <span class="ls-lesson-info">
                            <span class="ls-lesson-title">Lesson <?= $i + 1 ?>: <?= htmlspecialchars($rawTitle) ?></span>
                            <span class="ls-lesson-meta">Locked by your teacher</span>
                        </span>
                    </div>
                </div>
                <?php continue;
            endif;

            // First unfinished part of the open lesson
            $currentIdx = null;
            if ($isActive) {
                foreach ($parts as $pi => $p) {
                    if (empty($p['done'])) {
                        $currentIdx = $pi;
                        break;
                    }
                }
            }
            ?>
            <details class="ls-lesson<?= $isActive ? ' is-active' : '' ?><?= $isDone ? ' is-done' : '' ?>" <?= $isActive ? 'open' : '' ?>>
                <summary class="ls-lesson-sum">
                    <span class="ls-lesson-num">
                        <?php if ($isDone): ?><i class="fa fa-check"></i><?php else: ?><?= $i + 1 ?><?php endif; ?>
                    </span>
                    <span class="ls-lesson-info">
                        <span class="ls-lesson-title">Lesson <?= $i + 1 ?>: <?= htmlspecialchars($rawTitle) ?></span>
                        <span class="ls-lesson-meta">
                            <span class="ls-mini-track"><span style="width:<?= $pct ?>%"></span></span>
                            <?= $partsTotal ? "{$partsDone}/{$partsTotal} done" : ($isDone ? 'Completed' : 'Not started') ?>
                        </span>
                    </span>
                    <i class="fa fa-chevron-down ls-lesson-chev"></i>
                </summary>

                <ul class="ls-parts">
                    <?php if (!$isActive): ?>
                        <li>
                            <a class="ls-part ls-part-open" href="<?= $lessonUrl ?>">
                                <span class="ls-part-icon t-open"><i class="fa fa-arrow-right"></i></span>
                                <span class="ls-part-info"><span class="ls-part-title">Open this lesson</span></span>
                            </a>
                        </li>
                    <?php endif; ?>

                    <?php foreach ($parts as $pi => $p):
                        [$icon, $cls] = $lsIcons[$p['type']] ?? ['fa-cube', 't-read'];
                        $href = $isActive ? '#' . $p['anchor'] : $lessonUrl . '#' . $p['anchor'];
                        $isCurrent = ($pi === $currentIdx);
                        $dot = !empty($p['done']) ? 'done' : ($isCurrent ? 'current' : '');
                        ?>
                        <li>
                            <a class="ls-part<?= $isCurrent ? ' is-current' : '' ?>" href="<?= htmlspecialchars($href) ?>"
                                <?= $isActive ? 'data-anchor="' . htmlspecialchars($p['anchor']) . '"' : '' ?>>
                                <span class="ls-part-icon <?= $cls ?>"><i class="fa <?= $icon ?>"></i></span>
                                <span class="ls-part-info">
                                    <span class="ls-part-title"><?= htmlspecialchars($p['title']) ?></span>
                                    <?php if (!empty($p['meta'])): ?>
                                        <span class="ls-part-meta"><?= htmlspecialchars($p['meta']) ?></span>
                                    <?php endif; ?>
                                </span>
                                <span class="ls-part-status <?= $dot ?>"></span>
                            </a>
                        </li>
                    <?php endforeach; ?>

                    <?php if (!$parts && ($isActive || isset($lessonOutline[$lid]))): ?>
                        <li class="ls-part-empty">No content in this lesson yet.</li>
                    <?php endif; ?>
                </ul>
            </details>
        <?php endforeach; ?>
    </nav>
</aside>

<!-- tapping the dark area closes the drawer on phones -->
<label for="lsSideToggle" class="ls-side-backdrop" aria-hidden="true"></label>