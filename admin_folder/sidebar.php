<?php
$current_url = isset($_GET['url']) ? $_GET['url'] : 'admin';

// Pages that now live under the single "Academics" menu item
$academicsPages = ['Adminsections', 'Adminsubjects', 'teacher_users'];

$prPending = 0;
try {
    if (!class_exists('Admin')) {
        require_once "../app/models/Admin.php";
    }
    $prPending = (new Admin())->countPendingStudentPasswordRequests();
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
            <li class="<?= $current_url === 'admin' ? 'active' : '' ?>">
                <a href="/learning_management/public/?url=admin" class="text-decoration-none">
                    <i class="fa fa-home"></i>
                    <span>Dashboard</span>
                </a>
            </li>

            <div class="sidebar-category">
                <h5>Records</h5>
            </div>

            <li class="<?= $current_url === 'student_users' ? 'active' : '' ?>">
                <a href="/learning_management/public/?url=student_users" class="text-decoration-none">
                    <i class="fa fa-users"></i>
                    <span>Students</span>
                </a>
            </li>

            <!-- Sections + Subjects + Teachers combined into one menu item -->
            <li class="<?= in_array($current_url, $academicsPages, true) ? 'active' : '' ?>">
                <a href="/learning_management/public/?url=Adminsections" class="text-decoration-none">
                    <i class="fa fa-school"></i>
                    <span>Academics</span>
                </a>
            </li>

            <div class="sidebar-category">
                <h5>Access Monitoring</h5>
            </div>

            <li class="<?= $current_url === 'subject_access' ? 'active' : '' ?>">
                <a href="/learning_management/public/?url=subject_access" class="text-decoration-none">
                    <i class="fa fa-unlock-keyhole"></i>
                    <span>Subject Access</span>
                </a>
            </li>

            <!-- <li class="<?= $current_url === 'password_requests' ? 'active' : '' ?>">
                <a href="/learning_management/public/?url=password_requests" class="text-decoration-none">
                    <i class="fa fa-key"></i>
                    <span>Password Reset</span>
                    <?php if ($prPending > 0): ?>
                        <span class="pr-badge">
                            <?= (int) $prPending ?>
                        </span>
                    <?php endif; ?>
                </a>
            </li> -->

            <div class="sidebar-category">
                <h5>Reports</h5>
            </div>

            <li class="<?= $current_url === 'Reports' ? 'active' : '' ?>">
                <a href="/learning_management/public/?url=Reports" class="text-decoration-none">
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
                <span>Administrator</span>
            </div>
        </div>
    </div>
</div>