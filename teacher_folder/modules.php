<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Modules</title>
    <link rel="stylesheet" href="../css_folder/modules_teacher.css">
    <link rel="stylesheet" href="../css_folder/modules_teacher_interactive.css">
    <link rel="stylesheet" href="../css_folder/components.css">
    <link rel="stylesheet" href="../bootstrap_folder/css/bootstrap.min.css">
    <link rel="stylesheet" href="../font-awesome-icon/css/all.min.css">
    <link rel="stylesheet" href="../css_folder/module_builder_modal.css">

    <style>
        /* ── Card options menu (⋮) ── */
        .module-feed-card {
            position: relative;
        }

        .card-menu-wrap {
            position: absolute;
            top: 12px;
            right: 12px;
            z-index: 5;
        }

        .card-menu-toggle {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            border: none;
            background: rgba(255, 255, 255, .9);
            color: #334155;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 1px 4px rgba(15, 23, 42, .12);
            cursor: pointer;
            transition: background .15s, color .15s;
        }

        .card-menu-toggle:hover,
        .card-menu-wrap.open .card-menu-toggle {
            background: #fff;
            color: #0B6FC6;
        }

        .card-menu {
            display: none;
            position: absolute;
            right: 0;
            top: 42px;
            min-width: 180px;
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(15, 23, 42, .15);
            padding: 6px;
        }

        .card-menu-wrap.open .card-menu {
            display: block;
        }

        .card-menu-item {
            display: flex;
            align-items: center;
            gap: 10px;
            width: 100%;
            padding: 9px 12px;
            border: none;
            background: none;
            border-radius: 8px;
            font-size: 14px;
            color: #1f2937;
            text-decoration: none;
            text-align: left;
            cursor: pointer;
        }

        .card-menu-item:hover {
            background: #eff6ff;
            color: #0B6FC6;
        }

        /* ── Edit button beside "View Lessons" ── */
        .card-actions {
            display: flex;
            gap: 8px;
        }

        .card-actions .btn-view-lessons {
            flex: 1;
        }

        .btn-edit-module-inline {
            flex: 0 0 auto;
            width: 56px;
            border: 1.5px solid #0B6FC6;
            color: #0B6FC6;
            background: #fff;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            cursor: pointer;
            transition: background .15s;
        }

        .btn-edit-module-inline:hover {
            background: #eff6ff;
        }

        /* ── Edit modal states ── */
        .edit-state {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 10px;
            padding: 3rem 1rem;
            color: #6b7280;
            text-align: center;
        }

        .edit-state i {
            font-size: 28px;
        }

        .edit-state.error i {
            color: #dc2626;
        }

        .edit-notice {
            display: flex;
            gap: 10px;
            align-items: flex-start;
            background: #fffbeb;
            border: 1px solid #fde68a;
            color: #92400e;
            border-radius: 10px;
            padding: 10px 14px;
            font-size: 13px;
            margin-bottom: 1rem;
        }

        .edit-module-number {
            display: inline-block;
            font-size: 12px;
            font-weight: 600;
            color: #0B6FC6;
            background: #eff6ff;
            border-radius: 20px;
            padding: 3px 12px;
            margin-bottom: .75rem;
        }

        /* ── Lesson "Show to students" switch ── */
        :is(#createModuleModal, #editModuleModal) .lesson-visibility {
            display: flex;
            align-items: center;
            gap: 12px;
            margin: 0.75rem 0 1rem;
            cursor: pointer;
            position: relative;
            user-select: none;
        }

        /* hide the real checkbox but keep it in the form so it still submits */
        :is(#createModuleModal, #editModuleModal) .lesson-visibility .lesson-visible-input {
            position: absolute;
            opacity: 0;
            width: 0;
            height: 0;
            margin: 0;
            pointer-events: none;
        }

        :is(#createModuleModal, #editModuleModal) .lesson-visibility .lv-switch {
            display: block;
            position: relative;
            flex: 0 0 44px;
            width: 44px;
            height: 24px;
            border-radius: 24px;
            background: #cbd5e1;
            transition: background .2s;
        }

        :is(#createModuleModal, #editModuleModal) .lesson-visibility .lv-switch::after {
            content: "";
            position: absolute;
            top: 3px;
            left: 3px;
            width: 18px;
            height: 18px;
            border-radius: 50%;
            background: #fff;
            box-shadow: 0 1px 3px rgba(15, 23, 42, .3);
            transition: transform .2s;
        }

        :is(#createModuleModal, #editModuleModal) .lesson-visibility .lesson-visible-input:checked+.lv-switch {
            background: var(--neon-cyan, #0077cc);
        }

        :is(#createModuleModal, #editModuleModal) .lesson-visibility .lesson-visible-input:checked+.lv-switch::after {
            transform: translateX(20px);
        }

        :is(#createModuleModal, #editModuleModal) .lesson-visibility .lesson-visible-input:focus-visible+.lv-switch {
            outline: 2px solid var(--neon-cyan, #0077cc);
            outline-offset: 2px;
        }

        :is(#createModuleModal, #editModuleModal) .lesson-visibility .lv-text {
            display: flex;
            flex-direction: column;
            line-height: 1.3;
        }

        :is(#createModuleModal, #editModuleModal) .lesson-visibility .lv-text strong {
            font-size: 14px;
            font-weight: 600;
            color: #1f2937;
        }

        :is(#createModuleModal, #editModuleModal) .lesson-visibility .lv-text small {
            font-size: 12px;
            color: #94a3b8;
        }

        .navbar-bread {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }

        .bread-crambs {
            color: var(--text-dim);
            font-size: 13.5px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .bread-crambs .fa {
            font-size: 9px;
        }

        .bread-crambs b {
            color: var(--text-bright);
            font-weight: 800;
            font-family: "Orbitron", sans-serif;
        }

        .mv-back-link {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 13.5px;
            font-weight: 500;
            color: #ffffff;
            font-weight: 600;
            text-decoration: none;
            margin-bottom: 1.5rem;
            padding: 10px 20px;
            border-radius: 10px;
            background-color: var(--neon-cyan);
        }

        .mv-back-link .fa {
            font-size: 11px;
        }

        /* ── Tabs: Modules / Student Results ── */
        .mt-tabs {
            display: flex;
            gap: 8px;
            margin: 1rem 0 1.2rem;
            border-bottom: 1px solid #e2e8f0;
        }

        .mt-tab {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 18px;
            background: none;
            border: 0;
            border-bottom: 3px solid transparent;
            font-size: 14px;
            font-weight: 600;
            color: #64748b;
            cursor: pointer;
            margin-bottom: -1px;
        }

        .mt-tab:hover {
            color: var(--neon-cyan, #0077cc);
        }

        .mt-tab.active {
            color: var(--neon-cyan, #0077cc);
            border-bottom-color: var(--neon-cyan, #0077cc);
        }

        .mt-count {
            min-width: 20px;
            height: 20px;
            padding: 0 6px;
            border-radius: 20px;
            background: #e7f1ff;
            color: #0077cc;
            font-size: 11px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .mt-pane {
            display: none;
        }

        .mt-pane.active {
            display: block;
        }

        /* ── Stop the results pane from stretching past the screen ── */
        .modules-main,
        .learning-module-wrap,
        .mt-pane {
            min-width: 0;
            max-width: 100%;
        }

        /* ── Tabs scroll sideways instead of overflowing ── */
        .mt-tabs {
            overflow-x: auto;
            overflow-y: hidden;
            scrollbar-width: none;
        }

        .mt-tabs::-webkit-scrollbar {
            display: none;
        }

        .mt-tab {
            white-space: nowrap;
            flex-shrink: 0;
        }

        /* ── Filters: grid instead of flex ── */
        .mt-filters {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr;
            gap: 10px;
            margin-bottom: 14px;
        }

        .mt-filters .mt-search,
        .mt-filters .form-select {
            width: 100%;
            min-width: 100%;
            margin: 0;
        }

        .mt-search {
            padding: 10px 16px;
            font-size: 13px;
            border: 1px solid #e2e8f0;
            border-radius: 28px;
            outline: none;
        }

        .mt-search:focus {
            border-color: #0077cc;
        }

        .mt-search {
            width: 100%;
            /* flex: 1; */
            /* min-width: 180px;
            max-width: 260px; */
            padding: 10px 16px;
            font-size: 13px;
            border: 1px solid #e2e8f0;
            border-radius: 28px;
            outline: none;
        }

        .mt-search:focus {
            border-color: #0077cc;
        }

        .mt-table-wrap {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            overflow-x: auto;
        }

        .mt-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13.5px;
        }

        .mt-table th {
            padding: 12px 16px;
            text-align: left;
            font-size: 11.5px;
            letter-spacing: .5px;
            text-transform: uppercase;
            color: #64748b;
            background: #f4f7fb;
            white-space: nowrap;
        }

        .mt-table td {
            padding: 12px 16px;
            border-top: 1px solid #eef1f0;
            vertical-align: middle;
        }

        .mt-table td small {
            display: block;
            font-size: 11.5px;
            color: #94a3b8;
        }

        .mt-kind {
            font-size: 11.5px;
            font-weight: 600;
            padding: 4px 10px;
            border-radius: 20px;
            white-space: nowrap;
        }

        .mt-kind.purple {
            background: #f2ebff;
            color: #8b5cf6;
        }

        .mt-kind.orange {
            background: #fff2e6;
            color: #f97316;
        }

        .mt-kind.blue {
            background: #e7f1ff;
            color: #3b82f6;
        }

        .mt-kind.pink {
            background: #ffe9f2;
            color: #ec4899;
        }

        .mt-score {
            font-size: 12px;
            font-weight: 600;
            padding: 4px 10px;
            border-radius: 20px;
            white-space: nowrap;
        }

        .mt-score.pass {
            background: #e8f5ee;
            color: #4CAF7D;
        }

        .mt-score.fail {
            background: #fee2e2;
            color: #dc2626;
        }

        .mt-empty {
            text-align: center;
            padding: 48px 16px;
            color: #94a3b8;
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
        }

        .mt-empty i {
            font-size: 28px;
        }

        .mt-empty p {
            margin: 8px 0 0;
            font-size: 14px;
        }

        .mt-no-match td {
            text-align: center;
            color: #94a3b8;
        }

        /* ── Results pagination (same style as assignments.php) ── */
        .mt-pagination {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 10px;
            /* margin-top: 1.8rem; */
            margin-top: 1.5rem;
        }

        .mt-pagination.is-hidden {
            display: none;
        }

        .mt-page-btn {
            width: 34px;
            height: 34px;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
            background: #fff;
            color: #6b7280;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .mt-page-btn .fa {
            font-size: 13.5px;
        }

        .mt-page-btn:disabled {
            opacity: .35;
            cursor: not-allowed;
        }

        .mt-page-info {
            font-size: 13.5px;
            color: #6b7280;
            min-width: 75px;
            text-align: center;
        }

        @media (max-width: 1081px) {
            .container-fluid .rightbar {
                padding: 1.4rem;
            }
        }

        /* tablet: search on its own row, the two selects share the next row */
        @media (max-width: 900px) {
            .mt-filters {
                grid-template-columns: 1fr 1fr;
            }

            .mt-filters .mt-search {
                grid-column: 1 / -1;
            }
        }

        /* phone: everything stacked, full width */
        @media (max-width: 576px) {
            .mt-filters {
                grid-template-columns: 1fr;
            }
        }

        /* ── Table becomes cards on tablet and phone ── */
        @media (max-width: 800px) {
            .mt-table-wrap {
                background: transparent;
                border: 0;
                overflow: visible;
            }

            .mt-table thead {
                display: none;
            }

            .mt-table,
            .mt-table tbody,
            .mt-table tr,
            .mt-table td {
                display: block;
                width: 100%;
            }

            .mt-table tr {
                background: #fff;
                border: 1px solid #e2e8f0;
                border-radius: 14px;
                padding: 12px 16px;
                margin-bottom: 10px;
            }

            .mt-table td {
                padding: 4px 0;
                border: 0;
            }

            .mt-table td[data-label]::before {
                content: attr(data-label) ": ";
                font-weight: 600;
                color: #64748b;
            }

            .mt-table td small {
                display: inline;
                margin-left: 6px;
            }

            .mt-table tr.mt-no-match {
                text-align: center;
            }

            .mt-pagination {
                justify-content: end;
            }
        }

        /* ── Hidden modules ── */
        .module-feed-card.is-hidden-module {
            opacity: .6;
        }

        .module-feed-card.is-hidden-module .card-img-banner {
            filter: grayscale(1);
        }

        .hidden-badge {
            position: absolute;
            top: 16px;
            left: 12px;
            z-index: 5;
            background: #334155;
            color: #fff;
            font-size: 11.5px;
            font-weight: 600;
            padding: 4px 10px;
            border-radius: 20px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .btn-show-hidden {
            margin-left: 10px;
            border: 1.5px solid #0B6FC6;
            background: #fff;
            color: #0B6FC6;
            border-radius: 8px;
            padding: 8px 14px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-show-hidden:hover,
        .btn-show-hidden.active {
            background: #eff6ff;
        }
    </style>
</head>

<body>

    <div class="container-fluid p-0">
        <?php include("sidebar.php") ?>
        <?php include("../teacher_folder/teacher_offcanvas.php"); ?>

        <div class="rightbar">
            <main>

                <?php if ($subjectInfo): ?>

                    <div class="navbar-bread">
                        <div class="burger-notification">
                            <?php include("../components/burder-button.php"); ?>
                        </div>
                        <div class="bread-crambs desktop">
                            Dashboard
                            <i class="fa fa-chevron-right"></i>
                            Modules
                            <i class="fa fa-chevron-right"></i>
                            <b>View Module</b>
                        </div>

                        <div class="welcome-nav-acc">
                            <?php include("../components/navbar2.php"); ?>
                        </div>
                    </div>

                    <div class="bread-crambs mobile">
                        Dashboard
                        <i class="fa fa-chevron-right"></i>
                        Modules
                        <i class="fa fa-chevron-right"></i>
                        <b>View Module</b>
                    </div>

                    <a href="/learning_management/public/?url=modules_teacher<?= !empty($gradeLevelId) ? '&grade_id=' . (int) $gradeLevelId : '' ?>"
                        class="mv-back-link">
                        <i class="fa fa-chevron-left"></i>
                        Back to Modules
                    </a>

                    <?php
                    $results = $results ?? [];

                    // hidden modules don't count in the banner
                    $hiddenCount = 0;
                    $totalModules = 0;
                    $totalQuizzes = 0;
                    $totalGames = 0;

                    foreach (($modules ?? []) as $m) {
                        if (!empty($m['is_hidden'])) {
                            $hiddenCount++;
                            continue;
                        }
                        $totalModules++;
                        $totalQuizzes += (int) ($m['quiz_count'] ?? 0);
                        $totalGames += (int) ($m['arrange_steps_count'] ?? 0)
                            + (int) ($m['connect_pairs_count'] ?? 0)
                            + (int) ($m['drag_drop_count'] ?? 0);
                    }
                    ?>

                    <!-- ── BANNER ── -->
                    <div class="module-title">
                        <div class="module-body">
                            <div>
                                <h1><?= htmlspecialchars($subjectInfo['subject_name']) ?></h1>
                                <p><?= htmlspecialchars($subjectInfo['subject_description'] ?? 'No description available.') ?>
                                </p>
                                <?php if (!empty($sectionInfo)): ?>
                                    <div class="grade-section">
                                        <span>
                                            <i class="fa fa-layer-group"></i>
                                            <?= htmlspecialchars($sectionInfo['grade'] ?? '') ?>
                                        </span>
                                        <span>
                                            <i class="fa fa-users"></i>
                                            <?= htmlspecialchars($sectionInfo['section'] ?? '') ?>
                                        </span>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="module-right">
                                <div class="interactive-card">
                                    <div class="interactive-num"><?= $totalModules ?></div>
                                    <div class="interactive-label">Module<?= $totalModules !== 1 ? 's' : '' ?></div>
                                </div>

                                <div class="interactive-card">
                                    <div class="interactive-num"><?= $totalQuizzes ?></div>
                                    <div class="interactive-label">Quiz<?= $totalQuizzes !== 1 ? 'zes' : '' ?></div>
                                </div>

                                <div class="interactive-card">
                                    <div class="interactive-num"><?= $totalGames ?></div>
                                    <div class="interactive-label">Game<?= $totalGames !== 1 ? 's' : '' ?></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ── MAIN LAYOUT ── -->
                    <div class="modules-main">

                        <!-- Learning Catalog -->
                        <div class="learning-catalog">
                            <h4>Learning Catalog</h4>
                            <p class="catalog-section-title">Modules</p>
                            <?php $catalogMods = array_values(array_filter($modules, fn($m) => empty($m['is_hidden']))); ?>
                            <ul class="catalog-list">
                                <?php foreach ($catalogMods as $i => $mod): ?>
                                    <li class="<?= $i >= 5 ? 'catalog-extra' : '' ?>"
                                        style="<?= $i >= 5 ? 'display:none;' : '' ?>">
                                        <?= htmlspecialchars($mod['title']) ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                            <?php if (count($catalogMods) > 5): ?>
                                <button class="see-more-btn" onclick="toggleCatalog(this)">
                                    See more <i class="fa fa-chevron-down"></i>
                                </button>
                            <?php endif; ?>
                            <?php if (count($modules) > 5): ?>
                                <button class="see-more-btn" onclick="toggleCatalog(this)">
                                    See more <i class="fa fa-chevron-down"></i>
                                </button>
                            <?php endif; ?>
                        </div>

                        <!-- Module List -->
                        <div class="learning-module-wrap" style="flex:1;">

                            <div class="modules-toolbar">
                                <div class="toolbar-heading">
                                    <button type="button" class="btn-open-create-module" data-bs-toggle="modal"
                                        data-bs-target="#createModuleModal">
                                        <i class="fa fa-plus"></i>
                                        <span>Create module</span>
                                    </button>

                                    <?php if ($hiddenCount > 0): ?>
                                        <button type="button" class="btn-show-hidden" id="btnShowHidden">
                                            <i class="fa fa-eye-slash"></i>
                                            <span>Show hidden (<?= $hiddenCount ?>)</span>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- ── TABS ── -->
                            <div class="mt-tabs" id="mtTabs">
                                <button type="button" class="mt-tab active" data-tab="modules">
                                    <i class="fa fa-book"></i> Modules
                                    <span class="mt-count"><?= $totalModules ?></span>
                                </button>
                                <button type="button" class="mt-tab" data-tab="results">
                                    <i class="fa fa-chart-simple"></i> Student Results
                                    <span class="mt-count"><?= count($results) ?></span>
                                </button>
                            </div>

                            <!-- ── TAB 1: MODULES ── -->
                            <div class="mt-pane active" id="mtPane-modules">

                                <div class="learning-module grid-view" id="learningModule">
                                    <?php if (empty($modules)): ?>
                                        <div class="modules-empty">
                                            <i class="fa fa-book-open"></i>
                                            <p>No modules yet for this subject.</p>
                                        </div>
                                    <?php else: ?>
                                        <?php
                                        $iconColors = [
                                            ['bg' => '#E4FCFF', 'fg' => '#00A8CC', 'icon' => 'fa-book-open'],
                                            ['bg' => '#E9F7FF', 'fg' => '#0EA5E9', 'icon' => 'fa-laptop-code'],
                                            ['bg' => '#EAFBFA', 'fg' => '#0D9488', 'icon' => 'fa-microchip'],
                                            ['bg' => '#EEF9FF', 'fg' => '#3B82F6', 'icon' => 'fa-network-wired'],
                                            ['bg' => '#FDF4FF', 'fg' => '#A855F7', 'icon' => 'fa-code'],
                                            ['bg' => '#FFF7ED', 'fg' => '#F97316', 'icon' => 'fa-layer-group'],
                                        ];
                                        ?>
                                        <?php foreach ($modules as $i => $mod):
                                            $lessonCount = (int) ($mod['lesson_count'] ?? 0);
                                            $videoCount = (int) ($mod['video_count'] ?? 0);
                                            $imageCount = (int) ($mod['image_count'] ?? 0);
                                            $activityCount = (int) ($mod['activity_count'] ?? 0);
                                            $quizCount = (int) ($mod['quiz_count'] ?? 0);
                                            $arrangeStepsCount = (int) ($mod['arrange_steps_count'] ?? 0);
                                            $color = $iconColors[$i % count($iconColors)];
                                            $connectPairsCount = (int) ($mod['connect_pairs_count'] ?? 0);
                                            $dragDropCount = (int) ($mod['drag_drop_count'] ?? 0);
                                            $moduleId = (int) $mod['id'];
                                            $isHidden = !empty($mod['is_hidden']);

                                            $firstLesson = $teacherModel->getLessonsByModule($mod['id']);
                                            $firstLessonId = !empty($firstLesson) ? (int) $firstLesson[0]['id'] : 0;
                                            $lessonsUrl = "/learning_management/public/?url=subject_lessons_teacher&subject_id={$subjectId}&id={$mod['id']}"
                                                . ($gradeLevelId ? "&grade_id={$gradeLevelId}" : '')
                                                . ($sectionId ? "&section_id={$sectionId}" : '')
                                                . ($firstLessonId ? "&lesson={$firstLessonId}" : '');
                                            ?>
                                            <div class="module-feed-card <?= $isHidden ? 'is-hidden-module' : '' ?>"
                                                data-module-id="<?= $moduleId ?>">

                                                <?php if ($isHidden): ?>
                                                    <span class="hidden-badge"><i class="fa fa-eye-slash"></i> Hidden</span>
                                                <?php endif; ?>

                                                <!-- ⋮ options menu -->
                                                <div class="card-menu-wrap">
                                                    <button type="button" class="card-menu-toggle" aria-label="Module options"
                                                        aria-expanded="false">
                                                        <i class="fa fa-ellipsis-vertical"></i>
                                                    </button>
                                                    <div class="card-menu">
                                                        <button type="button" class="card-menu-item btn-edit-module"
                                                            data-module-id="<?= $moduleId ?>">
                                                            <i class="fa fa-pen-to-square"></i> Edit module
                                                        </button>
                                                        <a class="card-menu-item" href="<?= htmlspecialchars($lessonsUrl) ?>">
                                                            <i class="fa fa-eye"></i> View lessons
                                                        </a>
                                                        <button type="button" class="card-menu-item btn-toggle-hide"
                                                            data-module-id="<?= $moduleId ?>" data-hide="<?= $isHidden ? 0 : 1 ?>">
                                                            <i class="fa <?= $isHidden ? 'fa-eye' : 'fa-eye-slash' ?>"></i>
                                                            <?= $isHidden ? 'Unhide module' : 'Hide module' ?>
                                                        </button>
                                                    </div>
                                                </div>

                                                <div class="modal-header card-img-banner"
                                                    style="background:<?= $color['bg'] ?>; height:120px; display:flex; align-items:center; justify-content:center; border-top-left-radius: 20px; border-top-right-radius: 20px;">
                                                    <i class="fa <?= $color['icon'] ?>"
                                                        style="color:<?= $color['fg'] ?>; font-size:36px;"></i>
                                                </div>
                                                <div class="card-body">
                                                    <h3><?= htmlspecialchars($mod['title']) ?></h3>
                                                    <p><?= htmlspecialchars(
                                                        !empty($mod['description'])
                                                        ? mb_strimwidth($mod['description'], 0, 100, '...')
                                                        : 'No description available.'
                                                    ) ?></p>
                                                    <div class="card-stats">
                                                        <?php if ($lessonCount > 0): ?>
                                                            <span class="stat-pill"><i class="fa fa-book-open"></i>
                                                                <?= $lessonCount ?>
                                                                Lesson<?= $lessonCount !== 1 ? 's' : '' ?></span>
                                                        <?php endif; ?>

                                                        <?php if ($videoCount > 0): ?>
                                                            <span class="stat-pill"><i class="fa fa-circle-play"></i>
                                                                <?= $videoCount ?>
                                                                Video<?= $videoCount !== 1 ? 's' : '' ?></span>
                                                        <?php endif; ?>

                                                        <?php if ($imageCount > 0): ?>
                                                            <span class="stat-pill"><i class="fa fa-image"></i> <?= $imageCount ?>
                                                                Image<?= $imageCount !== 1 ? 's' : '' ?></span>
                                                        <?php endif; ?>

                                                        <?php if ($activityCount > 0): ?>
                                                            <span class="stat-pill"><i class="fa fa-pen"></i> <?= $activityCount ?>
                                                                Activit<?= $activityCount !== 1 ? 'ies' : 'y' ?></span>
                                                        <?php endif; ?>

                                                        <?php if ($quizCount > 0): ?>
                                                            <span class="stat-pill"><i class="fa fa-circle-question"></i>
                                                                <?= $quizCount ?>
                                                                Quiz<?= $quizCount !== 1 ? 'zes' : '' ?></span>
                                                        <?php endif; ?>

                                                        <?php if ($arrangeStepsCount > 0): ?>
                                                            <span class="stat-pill"><i class="fa fa-random"></i>
                                                                <?= $arrangeStepsCount ?>
                                                                Arrange<?= $arrangeStepsCount !== 1 ? ' Games' : ' Game' ?></span>
                                                        <?php endif; ?>

                                                        <?php if ($connectPairsCount > 0): ?>
                                                            <span class="stat-pill"><i class="fa fa-timeline"></i>
                                                                <?= $connectPairsCount ?>
                                                                Connect Game<?= $connectPairsCount !== 1 ? 's' : '' ?></span>
                                                        <?php endif; ?>

                                                        <?php if ($dragDropCount > 0): ?>
                                                            <span class="stat-pill"><i class="fa fa-up-down-left-right"></i>
                                                                <?= $dragDropCount ?>
                                                                Drag and Drop Game<?= $dragDropCount !== 1 ? 's' : '' ?></span>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                                <div class="card-actions">
                                                    <a href="<?= htmlspecialchars($lessonsUrl) ?>" class="btn-view-lessons">
                                                        View Lessons <i class="fa fa-arrow-right"></i>
                                                    </a>
                                                    <button type="button" class="btn-edit-module btn-edit-module-inline"
                                                        data-module-id="<?= $moduleId ?>" title="Edit module"
                                                        aria-label="Edit module">
                                                        <i class="fa fa-pen"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>

                                <!-- ── PAGINATION (client-side, 10 per page) ── -->
                                <div class="modules-pagination" id="modulesPagination">
                                    <span class="pagination-info" id="paginationInfo"></span>
                                    <div class="pagination-controls" id="paginationControls"></div>
                                </div>

                            </div><!-- /mtPane-modules -->

                            <!-- ── TAB 2: STUDENT RESULTS ── -->
                            <div class="mt-pane" id="mtPane-results">
                                <?php
                                $resKind = [
                                    'quiz' => ['Quiz', 'purple'],
                                    'dragdrop' => ['Drag & Drop', 'orange'],
                                    'arrange' => ['Arrange the Steps', 'blue'],
                                    'connect' => ['Connect the Dots', 'pink'],
                                ];
                                $moduleOptions = [];
                                foreach ($results as $r) {
                                    $moduleOptions[(int) $r['module_id']] = $r['module_title'];
                                }
                                // order by module number: Module 1, Module 2, ... Module 10
                                asort($moduleOptions, SORT_NATURAL | SORT_FLAG_CASE);
                                ?>
                                <?php if (empty($results)): ?>
                                    <div class="mt-empty">
                                        <i class="fa fa-circle-info"></i>
                                        <p>No students have answered quizzes or games in this class yet.</p>
                                    </div>
                                <?php else: ?>
                                    <div class="mt-filters">
                                        <input type="search" id="mtFilterName" class="mt-search" placeholder="Search student…">
                                        <select id="mtFilterModule" class="form-select">
                                            <option value="">All modules</option>
                                            <?php foreach ($moduleOptions as $mid => $mtitle): ?>
                                                <option value="<?= $mid ?>"><?= htmlspecialchars($mtitle) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <select id="mtFilterKind" class="form-select">
                                            <option value="">All types</option>
                                            <?php foreach ($resKind as $k => $meta): ?>
                                                <option value="<?= $k ?>"><?= $meta[0] ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="mt-table-wrap">
                                        <table class="mt-table">
                                            <thead>
                                                <tr>
                                                    <th>Student</th>
                                                    <th>Module · Lesson</th>
                                                    <th>Type</th>
                                                    <th>Quiz / Game</th>
                                                    <th>Score</th>
                                                    <th>Answered</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($results as $r):
                                                    [$kindLabel, $kindColor] = $resKind[$r['kind']] ?? ['Activity', 'blue'];
                                                    $pass = (int) $r['percentage'] >= 75;
                                                    ?>
                                                    <tr data-module="<?= (int) $r['module_id'] ?>"
                                                        data-kind="<?= htmlspecialchars($r['kind']) ?>"
                                                        data-name="<?= htmlspecialchars(strtolower($r['student_name'])) ?>">
                                                        <td data-label="Student">
                                                            <strong><?= htmlspecialchars($r['student_name']) ?></strong>
                                                        </td>
                                                        <td data-label="Module">
                                                            <?= htmlspecialchars($r['module_title']) ?>
                                                            <small><?= htmlspecialchars(preg_replace('/^Lesson\s*\d+\s*:\s*/i', '', $r['lesson_title'])) ?></small>
                                                        </td>
                                                        <td data-label="Type">
                                                            <span class="mt-kind <?= $kindColor ?>"><?= $kindLabel ?></span>
                                                        </td>
                                                        <td data-label="Quiz / Game"><?= htmlspecialchars($r['item_title']) ?></td>
                                                        <td data-label="Score">
                                                            <span class="mt-score <?= $pass ? 'pass' : 'fail' ?>">
                                                                <?= (int) $r['score'] ?>/<?= (int) $r['total'] ?> ·
                                                                <?= (int) $r['percentage'] ?>%
                                                            </span>
                                                        </td>
                                                        <td data-label="Answered">
                                                            <?= date('M d, Y g:i A', strtotime($r['done_at'])) ?>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                                <tr class="mt-no-match" style="display:none">
                                                    <td colspan="6">No results match your filters.</td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>

                                    <div class="mt-pagination is-hidden" id="mtPagination">
                                        <button type="button" class="mt-page-btn" id="mtPrevPage" aria-label="Previous page">
                                            <i class="fa fa-chevron-left"></i>
                                        </button>
                                        <span class="mt-page-info" id="mtPageInfo">1 of 1</span>
                                        <button type="button" class="mt-page-btn" id="mtNextPage" aria-label="Next page">
                                            <i class="fa fa-chevron-right"></i>
                                        </button>
                                    </div>
                                <?php endif; ?>
                            </div><!-- /mtPane-results -->

                        </div><!-- /learning-module-wrap -->

                    </div><!-- /modules-main -->

                <?php else: ?>
                    <div style="padding:2rem;">
                        <h3>Subject not found.</h3>
                        <a href="/learning_management/public/?url=modules_teacher">← Back to Modules</a>
                    </div>
                <?php endif; ?>

            </main>
        </div>
    </div>

    <script>
        function toggleCatalog(btn) {
            var extras = document.querySelectorAll('.catalog-extra');
            var hidden = extras.length && extras[0].style.display === 'none';
            extras.forEach(function (el) { el.style.display = hidden ? 'block' : 'none'; });
            btn.innerHTML = hidden
                ? 'See less <i class="fa fa-chevron-up"></i>'
                : 'See more <i class="fa fa-chevron-down"></i>';
        }

        // ── PAGINATION (client-side, 10 modules per page) ──
        var MODULES_PER_PAGE = 10;
        var currentModulePage = 1;

        var showHiddenModules = false;

        function paginateModules() {
            var container = document.getElementById('learningModule');
            if (!container) return;

            var allCards = Array.prototype.slice.call(container.querySelectorAll('.module-feed-card'));

            // hidden modules only count while "Show hidden" is on
            var cards = allCards.filter(function (c) {
                return showHiddenModules || !c.classList.contains('is-hidden-module');
            });
            allCards.forEach(function (c) {
                if (cards.indexOf(c) === -1) c.style.display = 'none';
            });

            var totalItems = cards.length;
            var totalPages = Math.max(1, Math.ceil(totalItems / MODULES_PER_PAGE));

            if (currentModulePage > totalPages) currentModulePage = totalPages;
            if (currentModulePage < 1) currentModulePage = 1;

            var start = (currentModulePage - 1) * MODULES_PER_PAGE;
            var end = start + MODULES_PER_PAGE;

            cards.forEach(function (card, i) {
                card.style.display = (i >= start && i < end) ? '' : 'none';
            });

            renderModulePagination(totalItems, totalPages, start, end);
        }

        function renderModulePagination(totalItems, totalPages, start, end) {
            var wrap = document.getElementById('modulesPagination');
            var infoEl = document.getElementById('paginationInfo');
            var controlsEl = document.getElementById('paginationControls');
            if (!wrap || !infoEl || !controlsEl) return;

            if (totalItems <= MODULES_PER_PAGE) {
                wrap.style.display = 'none';
                return;
            }
            wrap.style.display = 'flex';

            var shownEnd = Math.min(end, totalItems);
            infoEl.textContent = 'Showing ' + shownEnd + ' of ' + totalItems + ' modules';

            var html = '';
            html += '<button type="button" class="page-nav-btn" onclick="goToModulePage(' + (currentModulePage - 1) + ')"' +
                (currentModulePage === 1 ? ' disabled' : '') + '><i class="fa fa-chevron-left"></i></button>';

            for (var p = 1; p <= totalPages; p++) {
                html += '<button type="button" class="page-num-btn' + (p === currentModulePage ? ' active' : '') +
                    '" onclick="goToModulePage(' + p + ')">' + p + '</button>';
            }

            html += '<button type="button" class="page-nav-btn" onclick="goToModulePage(' + (currentModulePage + 1) + ')"' +
                (currentModulePage === totalPages ? ' disabled' : '') + '><i class="fa fa-chevron-right"></i></button>';

            controlsEl.innerHTML = html;
        }

        function goToModulePage(page) {
            currentModulePage = page;
            paginateModules();

            var wrapEl = document.querySelector('.learning-module-wrap');
            if (wrapEl) wrapEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }

        // pagination was defined but never started — run it once on load
        document.addEventListener('DOMContentLoaded', paginateModules);

        // ── HIDE / UNHIDE MODULE ──
        document.addEventListener('click', function (e) {
            var btn = e.target.closest('.btn-toggle-hide');
            if (!btn) return;

            var fd = new FormData();
            fd.append('module_id', btn.dataset.moduleId);
            fd.append('hidden', btn.dataset.hide);

            btn.disabled = true;
            fetch('/learning_management/public/?url=toggle_module_hidden', {
                method: 'POST',
                body: fd
            })
                .then(function (r) { return r.json(); })
                .then(function (res) {
                    if (res.success) {
                        location.reload();
                    } else {
                        btn.disabled = false;
                        alert(res.message || 'Could not update the module.');
                    }
                })
                .catch(function () {
                    btn.disabled = false;
                    alert('Something went wrong. Please try again.');
                });
        });

        // ── SHOW / HIDE the hidden modules in the list ──
        (function () {
            var toggle = document.getElementById('btnShowHidden');
            if (!toggle) return;

            var label = toggle.querySelector('span');
            var count = label.textContent.match(/\((\d+)\)/);
            var n = count ? count[1] : '';

            toggle.addEventListener('click', function () {
                showHiddenModules = !showHiddenModules;
                toggle.classList.toggle('active', showHiddenModules);
                label.textContent = showHiddenModules ? 'Hide hidden (' + n + ')' : 'Show hidden (' + n + ')';
                currentModulePage = 1;
                paginateModules();
            });
        })();

        // ── TABS: Modules / Student Results ──
        (function () {
            var tabs = document.querySelectorAll('#mtTabs .mt-tab');
            if (!tabs.length) return;

            function openTab(name) {
                tabs.forEach(function (t) { t.classList.toggle('active', t.dataset.tab === name); });
                document.querySelectorAll('.mt-pane').forEach(function (p) {
                    p.classList.toggle('active', p.id === 'mtPane-' + name);
                });
            }
            tabs.forEach(function (t) {
                t.addEventListener('click', function () {
                    openTab(t.dataset.tab);
                    history.replaceState(null, '', '#' + t.dataset.tab);
                });
            });
            if (location.hash === '#results') openTab('results');


            var fm = document.getElementById('mtFilterModule');
            var fk = document.getElementById('mtFilterKind');
            var fn = document.getElementById('mtFilterName');
            if (!fm) return;

            var rows = Array.prototype.slice.call(document.querySelectorAll('.mt-table tbody tr[data-module]'));
            var none = document.querySelector('.mt-no-match');
            var pager = document.getElementById('mtPagination');
            var pageInfo = document.getElementById('mtPageInfo');
            var prevBtn = document.getElementById('mtPrevPage');
            var nextBtn = document.getElementById('mtNextPage');
            var PER_PAGE = 10;
            var page = 1;

            function render() {
                var m = fm.value, k = fk.value, n = fn.value.trim().toLowerCase();

                var matches = rows.filter(function (r) {
                    return (!m || r.dataset.module === m)
                        && (!k || r.dataset.kind === k)
                        && (!n || r.dataset.name.indexOf(n) !== -1);
                });

                var totalPages = Math.max(1, Math.ceil(matches.length / PER_PAGE));
                if (page > totalPages) page = totalPages;
                if (page < 1) page = 1;

                var start = (page - 1) * PER_PAGE;
                var end = start + PER_PAGE;

                rows.forEach(function (r) { r.style.display = 'none'; });
                matches.slice(start, end).forEach(function (r) { r.style.display = ''; });

                none.style.display = matches.length ? 'none' : '';

                pager.classList.toggle('is-hidden', totalPages <= 1);
                pageInfo.textContent = page + ' of ' + totalPages;
                prevBtn.disabled = page <= 1;
                nextBtn.disabled = page >= totalPages;
            }

            function reset() { page = 1; render(); }

            fm.addEventListener('change', reset);
            fk.addEventListener('change', reset);
            fn.addEventListener('input', reset);

            prevBtn.addEventListener('click', function () {
                if (page > 1) { page--; render(); }
            });
            nextBtn.addEventListener('click', function () {
                page++;
                render();
            });

            render();
        })();
    </script>

    <script defer src="../bootstrap_folder/js/bootstrap.bundle.min.js"></script>

    <!-- ── CREATE MODULE MODAL ── -->
    <div class="modal fade module-builder-modal" id="createModuleModal" tabindex="-1"
        aria-labelledby="createModuleModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content" style="border-radius:16px; border:none;">

                <div class="modal-header" style="border-bottom:1px solid var(--border);">
                    <h5 class="modal-title" id="createModuleModalLabel">
                        Create Module —
                        <?= htmlspecialchars($subjectInfo['subject_name'] ?? '') ?>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body">
                    <form id="createModuleForm" action="/learning_management/public/?url=save_module" method="POST"
                        enctype="multipart/form-data">

                        <input type="hidden" name="subject_id" value="<?= htmlspecialchars($subjectId ?? '') ?>">
                        <input type="hidden" name="grade_level_id" value="<?= htmlspecialchars($gradeLevelId ?? '') ?>">
                        <input type="hidden" name="section_id" value="<?= htmlspecialchars($sectionId ?? '') ?>">

                        <div class="card-parent-box">
                            <div class="card-header" style="margin-bottom:0;">
                                <h3>Create Module</h3>
                                <div class="buttons">
                                    <button type="button" id="addModuleBtn">
                                        <i class="fa fa-plus"></i> Add Module
                                    </button>
                                </div>
                            </div>

                            <div id="contentContainer" style="padding:1.5rem 0 0 0;">
                                <div class="text-content" id="contentEmpty" style="display:flex;">
                                    <i class="fa fa-inbox"></i>
                                    <p>No modules yet — click "Add Module" to start.</p>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>

                <div class="modal-footer" style="border-top:1px solid var(--border); padding: 16px 22px;">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" form="createModuleForm" class="btn" id="saveModuleBtn" disabled
                        style="background-color: var(--neon-cyan); color:#fff;">
                        Save Module
                    </button>
                </div>

            </div>
        </div>
    </div>

    <!-- ── EDIT MODULE MODAL ── -->
    <div class="modal fade module-builder-modal" id="editModuleModal" tabindex="-1"
        aria-labelledby="editModuleModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content" style="border-radius:16px; border:none;">

                <div class="modal-header" style="border-bottom:1px solid var(--border);">
                    <h5 class="modal-title" id="editModuleModalLabel">
                        <i class="fa fa-pen-to-square" style="color:#0B6FC6;"></i>
                        Edit Module —
                        <?= htmlspecialchars($subjectInfo['subject_name'] ?? '') ?>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body">
                    <form id="editModuleForm" action="/learning_management/public/?url=update_module" method="POST"
                        enctype="multipart/form-data" novalidate>

                        <input type="hidden" name="subject_id" value="<?= htmlspecialchars($subjectId ?? '') ?>">
                        <input type="hidden" name="grade_level_id" value="<?= htmlspecialchars($gradeLevelId ?? '') ?>">
                        <input type="hidden" name="section_id" value="<?= htmlspecialchars($sectionId ?? '') ?>">

                        <!-- filled in by edit_module.js -->
                        <div id="editModuleBody"></div>
                    </form>
                </div>

                <div class="modal-footer" style="border-top:1px solid var(--border); padding: 16px 22px;">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" form="editModuleForm" class="btn" id="saveEditModuleBtn" disabled
                        style="background-color: var(--neon-cyan); color:#fff;">
                        Save changes
                    </button>
                </div>

            </div>
        </div>
    </div>

    <?php
    $savedOk = isset($_GET['saved']) && $_GET['saved'] === '1';
    $updatedOk = isset($_GET['updated']) && $_GET['updated'] === '1';
    $editError = $_SESSION['edit_error'] ?? null;
    unset($_SESSION['edit_error']);
    ?>

    <?php if ($editError): ?>
        <div class="toast-success" id="moduleSavedToast">
            <div class="toast-icon" style="background:#fee2e2;color:#dc2626;"><i class="fa fa-exclamation"></i></div>
            <div class="toast-text">
                <p class="toast-title">Changes not saved</p>
                <p class="toast-desc"><?= htmlspecialchars($editError) ?></p>
            </div>
            <button type="button" class="toast-close" onclick="dismissToast()"><i class="fa fa-times"></i></button>
        </div>
    <?php elseif ($updatedOk): ?>
        <div class="toast-success" id="moduleSavedToast">
            <div class="toast-icon"><i class="fa fa-check"></i></div>
            <div class="toast-text">
                <p class="toast-title">Module updated</p>
                <p class="toast-desc">Your changes have been saved.</p>
            </div>
            <button type="button" class="toast-close" onclick="dismissToast()"><i class="fa fa-times"></i></button>
        </div>
    <?php elseif ($savedOk): ?>
        <div class="toast-success" id="moduleSavedToast">
            <div class="toast-icon"><i class="fa fa-check"></i></div>
            <div class="toast-text">
                <p class="toast-title">Module created successfully</p>
                <p class="toast-desc">Your module has been added to this subject.</p>
            </div>
            <button type="button" class="toast-close" onclick="dismissToast()"><i class="fa fa-times"></i></button>
        </div>
    <?php endif; ?>

    <script src="../teacher_folder/create_module_folder/create_module.js"></script>
    <!-- must load AFTER create_module.js — it reuses its block builders -->
    <script src="../teacher_folder/create_module_folder/edit_module.js"></script>
</body>

</html>