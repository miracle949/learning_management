<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Interactive Modules</title>
    <link rel="stylesheet" href="../css_folder/modules_teacher.css">
    <link rel="stylesheet" href="../css_folder/components.css">
    <link rel="stylesheet" href="../bootstrap_folder/css/bootstrap.min.css">
    <link rel="stylesheet" href="../font-awesome-icon/css/all.min.css">

    <style>
        /* Grade + section badges side by side */
        .container-fluid main .card-parent-box .card .card-body .card-text .card-badges {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .container-fluid main .card-parent-box .card .card-body .card-link a {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            white-space: nowrap;
        }
    </style>
</head>

<body>
    <div class="container-fluid p-0">
        <?php include("../super_admin_folder/sidebar.php") ?>

        <div class="rightbar">
            <main>
                <div class="header">
                    <div>
                        <h4>Interactive Modules</h4>
                        <p>Upload, manage and distribute learning content</p>
                    </div>
                </div>

                <!-- Grade Level Filter -->
                <div class="grade-filter" style="margin: 2rem 0;">
                    <form method="GET" action="/learning_management/public/">
                        <input type="hidden" name="url" value="activities">
                        <select name="grade_id" class="form-select" onchange="this.form.submit()">
                            <option value="">All Grade Levels</option>
                            <?php foreach ($gradeLevels as $gl): ?>
                                <option value="<?= (int) $gl['id'] ?>" <?= (isset($selectedGrade) && $selectedGrade == $gl['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($gl['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                </div>

                <!-- Subject Cards (one per subject + section) -->
                <div class="card-parent-box">
                    <?php if (empty($subjects)): ?>
                        <p style="color:#9ca3af;font-size:13px;">No subjects found.</p>
                    <?php else: ?>
                        <?php foreach ($subjects as $subject):
                            $viewUrl = "/learning_management/public/?url=create_activities"
                                . "&subject_id=" . (int) $subject['id']
                                . (!empty($subject['grade_level_id']) ? "&grade_id=" . (int) $subject['grade_level_id'] : '')
                                . (!empty($subject['section_id']) ? "&section_id=" . (int) $subject['section_id'] : '');
                            ?>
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
                                                : 'No description available.') ?>
                                        </span>
                                        <div class="card-badges">
                                            <?php if (!empty($subject['grade_name'])): ?>
                                                <small>
                                                    <i class="fa fa-layer-group"></i>
                                                    <?= htmlspecialchars($subject['grade_name']) ?>
                                                </small>
                                            <?php endif; ?>
                                            <small>
                                                <i class="fa fa-users"></i>
                                                <?= htmlspecialchars(!empty($subject['section_name'])
                                                    ? $subject['section_name']
                                                    : 'No section assigned') ?>
                                            </small>
                                        </div>
                                    </div>
                                    <div class="card-link">
                                        <a href="<?= htmlspecialchars($viewUrl) ?>">
                                            <span>View module</span>
                                            <i class="fa fa-arrow-right"></i>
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
</body>

</html>