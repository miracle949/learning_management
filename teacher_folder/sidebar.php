<?php
$current_url = isset($_GET['url']) ? $_GET['url'] : 'teacher';

$prPending = 0;
try {
    $prModel = new Teacher();
    $prTid = (int) ($_SESSION['teacher_id'] ?? 0);
    if (!$prTid) {
        $r = $prModel->getTeacherIdByUserId($_SESSION['user_id'] ?? 0);
        $prTid = (int) ($r['teacher_id'] ?? 0);
    }
    if ($prTid) {
        $prModel->ensurePasswordResetSchema();
        $prPending = $prModel->countPendingPasswordRequests($prTid);
    }
} catch (\Throwable $e) {
    $prPending = 0;
}

?>
<div class="sidebar">
    <div class="sidebar-logo">
        <img src="../images/logo1.png" alt="">
        <h3>SHS Strand</h3>
    </div>
    <div class="sidebar-menu">
        <ul>
            <div class="sidebar-category">
                <h5>Main</h5>
            </div>
            <li class="<?= $current_url === 'teacher' ? 'active' : '' ?>">
                <a href="/learning_management/public/?url=teacher" class="text-decoration-none">
                    <i class="fa fa-home"></i>
                    <span>Dashboard</span>
                </a>
            </li>

            <div class="sidebar-category">
                <h5>Content</h5>
            </div>
            <li class="<?= $current_url === 'classes_teacher' ? 'active' : '' ?>">
                <a href="/learning_management/public/?url=classes_teacher" class="text-decoration-none">
                    <i class="fa fa-book-open"></i>
                    <span>Classes</span>
                </a>
            </li>
            <li class="<?= $current_url === 'modules_teacher' ? 'active' : '' ?>">
                <a href="/learning_management/public/?url=modules_teacher" class="text-decoration-none">
                    <i class="fa fa-book"></i>
                    <span>Modules</span>
                </a>
            </li>

            <li class="<?= $current_url === 'password_requests' ? 'active' : '' ?>">
                <a href="/learning_management/public/?url=password_requests" class="text-decoration-none">
                    <i class="fa fa-key"></i>
                    <span>Password Reset</span>
                    <?php if ($prPending > 0): ?>
                        <span class="pr-badge"><?= (int) $prPending ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <!-- <li class="<?= $current_url === 'assignments' ? 'active' : '' ?>">
                <a href="#" class="text-decoration-none">
                    <i class="fa fa-pen"></i>
                    <span>Assignments</span>
                </a>
            </li> -->

            <div class="sidebar-category">
                <h5>Evaluation</h5>
            </div>
            <li class="<?= $current_url === 'teacher_reports' ? 'active' : '' ?>">
                <a href="/learning_management/public/?url=teacher_reports" class="text-decoration-none">
                    <i class="fa fa-chart-line"></i>
                    <span>Reports</span>
                </a>
            </li>

            <form action="?url=logout" method="post">
                <li>
                    <a href="#">
                        <i class="fa fa-sign-out"></i>
                        <button type="submit">Logout</button>
                    </a>
                </li>
            </form>
        </ul>

        <div class="account">
            <div class="initial">
                <h5>
                    <?php
                    $initial = isset($_SESSION['name']) ? strtoupper(substr($_SESSION['name'], 0, 1)) : '';
                    echo $initial;
                    ?>
                </h5>
            </div>
            <div class="first-last">
                <p><?= htmlspecialchars($_SESSION["name"]) ?></p>
                <span>Teacher</span>
            </div>
        </div>
    </div>
</div>