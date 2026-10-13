<?php
$electiveSubjects = $electiveSubjects ?? [];
$coreSubjects = $coreSubjects ?? [];

$renderCard = function (array $sub, int $i) {
    $teacherName = trim((string) ($sub['teacher_name'] ?? '')) ?: 'No teacher assigned';
    $initials = '';
    foreach (preg_split('/\s+/', $teacherName) as $part) {
        if ($part !== '' && mb_strlen($initials) < 2) {
            $initials .= mb_strtoupper(mb_substr($part, 0, 1));
        }
    }
    $code = trim((string) ($sub['subject_code'] ?? ''));
    $link = $code !== ''
        ? '/learning_management/public/?url=subjects&subject=' . urlencode($code)
        : null;
    $tag = $link ? 'a' : 'div';
    ?>
    <<?= $tag ?> class="as-card as-tone-<?= $i % 4 ?>" <?= $link ? 'href="' . htmlspecialchars($link) . '"' : 'style="cursor:default;"' ?>>
        <div class="as-card-top">
            <i class="fa fa-book-open main-icon"></i>
            <span class="as-code"><?= htmlspecialchars($code !== '' ? strtoupper($code) : 'NO CODE YET') ?></span>
        </div>

        <div class="as-card-body">
            <h3><?= htmlspecialchars($sub['subject_name']) ?></h3>
            <p class="as-desc"><?= htmlspecialchars($sub['subject_description'] ?? '') ?></p>
        </div>

        <div class="as-card-foot">
            <span class="as-teacher">
                <span class="as-avatar"><?= htmlspecialchars($initials ?: '?') ?></span>
                <?= htmlspecialchars($teacherName) ?>
            </span>
            <?php if ($link): ?>
                <span class="as-open"><i class="fa-solid fa-arrow-right"></i></span>
            <?php endif; ?>
        </div>
    </<?= $tag ?>>
    <?php
};
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Subjects</title>
    <link rel="stylesheet" href="../css_folder/all_subjects.css">
    <link rel="stylesheet" href="../css_folder/components.css">
    <link rel="stylesheet" href="../bootstrap_folder/css/bootstrap.min.css">
    <link rel="stylesheet" href="../font-awesome-icon/css/all.min.css">
    <style>
        .as-group {
            margin-bottom: 32px;
        }

        .as-group-head {
            display: none;
            align-items: center;
            gap: 10px;
            margin: 0 0 14px;
            font-size: 18px;
            font-weight: 600;
            color: #111827;
        }

        .as-group-head i {
            color: #0d6efd;
        }

        .as-group-count {
            padding: 2px 10px;
            border-radius: 999px;
            background: #dbeafe;
            color: #1d4ed8;
            font-size: 12.5px;
            font-weight: 600;
        }
    </style>
</head>

<body>

    <div class="container-fluid p-0">
        <?php include("../components/offcanvas.php"); ?>
        <?php include("../components/sidebar.php"); ?>

        <div class="rightbar">

            <div class="navbar-bread">
                <div class="burger-notification">
                    <?php include("../components/burder-button.php"); ?>
                </div>
                <div class="as-breadcrumb">
                    <a href="/learning_management/public/?url=dashboard">Dashboard</a>
                    <i class="fa-solid fa-chevron-right"></i>
                    <strong>My Classes</strong>
                </div>
                <div class="notification">
                    <?php include("../components/navbar.php"); ?>
                </div>
            </div>

            <?php if (empty($electiveSubjects) && empty($coreSubjects)): ?>

                <div class="as-empty">
                    <i class="fa-solid fa-book-open"></i>
                    <h2>No subjects are open for your section yet</h2>
                    <p>Your subjects will appear here once your school turns them on for your section.</p>
                </div>

            <?php else: ?>

                <?php if (!empty($electiveSubjects)): ?>
                    <div class="as-group">
                        <h2 class="as-group-head">
                            <i class="fa fa-book"></i> Elective Subjects
                            <span class="as-group-count"><?= count($electiveSubjects) ?></span>
                        </h2>
                        <div class="as-grid">
                            <?php foreach ($electiveSubjects as $i => $sub)
                                $renderCard($sub, $i); ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (!empty($coreSubjects)): ?>
                    <div class="as-group">
                        <h2 class="as-group-head">
                            <i class="fa fa-graduation-cap"></i> Core Subjects
                            <span class="as-group-count"><?= count($coreSubjects) ?></span>
                        </h2>
                        <div class="as-grid">
                            <?php foreach ($coreSubjects as $i => $sub)
                                $renderCard($sub, $i); ?>
                        </div>
                    </div>
                <?php endif; ?>

            <?php endif; ?>

        </div>
    </div>

    <script defer src="../bootstrap_folder/js/bootstrap.bundle.min.js"></script>
</body>

</html>