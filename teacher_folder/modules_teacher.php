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
</head>

<body>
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
                    <!-- <div>
                        <a class="<?= ($current_url ?? '') === 'modules_teacher' ? 'active' : '' ?>"
                            href="/learning_management/public/?url=create_module&subject_id=<?= (int) $subject['id'] ?>">
                            <i class="fa fa-plus"></i>
                            <span>Create module</span>
                        </a>
                    </div> -->
                </div>

                <!-- Grade Level Filter -->
                <div class="grade-filter" style="margin: 2rem 0 0;">
                    <form method="GET" action="/learning_management/public/">
                        <input type="hidden" name="url" value="modules_teacher">
                        <select name="grade_id" class="form-select" onchange="this.form.submit()">
                            <option value="">All Grade Levels</option>
                            <?php foreach ($gradeLevels as $gl): ?>
                                <option value="<?= $gl['id'] ?>" <?= (isset($selectedGrade) && $selectedGrade == $gl['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($gl['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                </div>

                <!-- Subject Cards -->
                <div class="card-parent-box">
                    <?php if (empty($subjects)): ?>
                        <p style="color:#9ca3af;font-size:13px;">No classes assigned to you yet.</p>
                    <?php else: ?>
                        <?php foreach ($subjects as $subject): ?>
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
            </main>
        </div>
    </div>
    <script defer src="../bootstrap_folder/js/bootstrap.bundle.min.js"></script>
    <script src="../teacher_folder/create_module_folder/create_module.js"></script>
</body>

</html>