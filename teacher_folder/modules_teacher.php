<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modules</title>
    <link rel="stylesheet" href="../css_folder/modules_teacher.css">
    <link rel="stylesheet" href="../css_folder/components.css">
    <link rel="stylesheet" href="../bootstrap_folder/css/bootstrap.min.css">
    <link rel="stylesheet" href="../font-awesome-icon/css/all.min.css">
    <style>
        /* Grade level tabs */
        .grade-tabs {
            display: flex;
            gap: 8px;
            margin: 1.5rem 0 1.5rem;
            border-bottom: 1px solid #e5e7eb;
            overflow: visible;
            flex-wrap: wrap;
        }

        .grade-tab {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 20px;
            background: none;
            border: none;
            border-bottom: 2px solid transparent;
            margin-bottom: -1px;
            font-size: 14px;
            font-weight: 600;
            color: #6b7280;
            cursor: pointer;
            white-space: nowrap;
            transition: color .2s, border-color .2s;
        }

        .grade-tab:hover {
            color: #0077cc;
        }

        .grade-tab.active {
            color: #0077cc;
            border-bottom-color: #0077cc;
        }

        .grade-tab .tab-count {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 22px;
            height: 22px;
            padding: 0 6px;
            border-radius: 999px;
            background: #e8f1fb;
            color: #0077cc;
            font-size: 11px;
            font-weight: 600;
        }

        .grade-panel {
            display: none;
        }

        .grade-panel.active {
            display: block;
        }
    </style>
</head>

<body>
    <?php
    // Group subjects by grade level id
    $subjectsByGrade = [];
    foreach (($subjects ?? []) as $s) {
        $subjectsByGrade[(int) $s['grade_level_id']][] = $s;
    }

    // Pick which tab is active: ?grade_id=... if given, otherwise the first grade level
    $activeGrade = !empty($selectedGrade) ? (int) $selectedGrade : (int) ($gradeLevels[0]['id'] ?? 0);
    ?>

    <div class="container-fluid p-0">
        <?php include("sidebar.php") ?>
        <?php include("../teacher_folder/teacher_offcanvas.php"); ?>

        <div class="rightbar">
            <main>
                <div class="header">
                    <div class="welcome-nav-text">
                        <?php include("../components/burder-button.php"); ?>
                        <div class="welcome-nav-text-sub">
                            <h4>Interactive Modules</h4>
                            <p>Upload, manage and distribute learning content</p>
                        </div>
                    </div>
                    <div class="header-nav-acc">
                        <div class="welcome-nav-acc">
                            <?php include("../components/navbar2.php"); ?>
                        </div>
                    </div>
                </div>

                <!-- Grade Level Tabs -->
                <div class="grade-tabs" role="tablist">
                    <?php foreach ($gradeLevels as $gl): ?>
                        <?php $gid = (int) $gl['id']; ?>
                        <button type="button" role="tab"
                            class="grade-tab <?= $gid === $activeGrade ? 'active' : '' ?>"
                            data-target="grade-panel-<?= $gid ?>">
                            <i class="fa fa-graduation-cap"></i>
                            <?= htmlspecialchars($gl['name']) ?>
                            <span class="tab-count"><?= count($subjectsByGrade[$gid] ?? []) ?></span>
                        </button>
                    <?php endforeach; ?>
                </div>

                <!-- Subject Cards, one panel per grade level -->
                <?php foreach ($gradeLevels as $gl): ?>
                    <?php
                    $gid = (int) $gl['id'];
                    $gradeSubjects = $subjectsByGrade[$gid] ?? [];
                    ?>
                    <div class="grade-panel <?= $gid === $activeGrade ? 'active' : '' ?>" id="grade-panel-<?= $gid ?>">
                        <div class="card-parent-box">
                            <?php if (empty($gradeSubjects)): ?>
                                <p style="color:#9ca3af;font-size:13px;">
                                    No classes assigned to you for <?= htmlspecialchars($gl['name']) ?> yet.
                                </p>
                            <?php else: ?>
                                <?php foreach ($gradeSubjects as $subject): ?>
                                    <div class="card">
                                        <div class="card-header"
                                            style="background:var(--neon-cyan); display:flex; align-items:center; justify-content:center;">
                                            <i class="fa fa-laptop-code" style="font-size:64px; color:rgba(255,255,255,.85);"></i>
                                        </div>
                                        <div class="card-body">
                                            <div class="card-text">
                                                <h4><?= htmlspecialchars($subject['subject_name']) ?></h4>
                                                <span>
                                                    <?= htmlspecialchars(!empty($subject['subject_description'])
                                                        ? $subject['subject_description']
                                                        : 'Lorem ipsum dolor sit amet consectetur adipisicing elit.') ?>
                                                </span>
                                                <?php if (!empty($subject['grade_name'])): ?>
                                                    <small>
                                                        <i class="fa fa-layer-group"></i>
                                                        <?= htmlspecialchars($subject['grade_name']) ?>
                                                    </small>
                                                <?php endif; ?>
                                                <?php if (!empty($subject['section_name'])): ?>
                                                    <small>
                                                        <i class="fa fa-users"></i>
                                                        <?= htmlspecialchars($subject['section_name']) ?>
                                                    </small>
                                                <?php endif; ?>
                                            </div>
                                            <div class="card-link">
                                                <a class="<?= ($current_url ?? '') === 'modules_teacher' ? 'active' : '' ?>"
                                                    href="/learning_management/public/?url=view_modules_teacher&subject_id=<?= (int) $subject['subject_id'] ?>&grade_id=<?= (int) $subject['grade_level_id'] ?>&section_id=<?= (int) $subject['section_id'] ?>">
                                                    <span>View module</span>
                                                    <i class="fa fa-chevron-right"></i>
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </main>
        </div>
    </div>

    <script defer src="../bootstrap_folder/js/bootstrap.bundle.min.js"></script>
    <script src="../teacher_folder/create_module_folder/create_module.js"></script>
    <script>
        document.querySelectorAll('.grade-tab').forEach(function (tab) {
            tab.addEventListener('click', function () {
                document.querySelectorAll('.grade-tab').forEach(function (t) { t.classList.remove('active'); });
                document.querySelectorAll('.grade-panel').forEach(function (p) { p.classList.remove('active'); });
                tab.classList.add('active');
                document.getElementById(tab.dataset.target).classList.add('active');
            });
        });
    </script>
</body>

</html>