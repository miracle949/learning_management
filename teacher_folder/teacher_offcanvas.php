<?php
$currentUrl = $_GET['url'] ?? 'teacher';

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

$isActive = fn(array $urls) => in_array($currentUrl, $urls, true) ? 'active' : '';
$initial = isset($_SESSION['name']) ? strtoupper(substr($_SESSION['name'], 0, 1)) : '';
?>

<div class="m-overlay" id="teacherOverlay"></div>

<aside class="m-drawer" id="appSidebar" aria-hidden="true">
    <div class="m-head">
        <div class="m-brand">
            <img src="../images/logo1.png" alt="">
            <span>SHS Strand</span>
        </div>
    </div>

    <div class="m-nav">
        <div class="m-label">Main</div>
        <a class="m-link <?= $isActive(['teacher']) ?>" href="/learning_management/public/?url=teacher">
            <span class="m-ic"><i class="fa fa-home"></i></span>
            <span class="m-text">Dashboard</span>
            <i class="fa fa-chevron-right m-arrow"></i>
        </a>

        <div class="m-label">Content</div>
        <a class="m-link <?= $isActive(['classes_teacher', 'teacher_class']) ?>"
            href="/learning_management/public/?url=classes_teacher">
            <span class="m-ic"><i class="fa fa-book-open"></i></span>
            <span class="m-text">Classes</span>
            <i class="fa fa-chevron-right m-arrow"></i>
        </a>
        <a class="m-link <?= $isActive(['modules_teacher']) ?>" href="/learning_management/public/?url=modules_teacher">
            <span class="m-ic"><i class="fa fa-book"></i></span>
            <span class="m-text">Modules</span>
            <i class="fa fa-chevron-right m-arrow"></i>
        </a>

        <a class="m-link <?= $isActive(['password_requests']) ?>"
            href="/learning_management/public/?url=password_requests">
            <span class="m-ic"><i class="fa fa-key"></i></span>
            <span class="m-text">Password Reset</span>
            <?php if ($prPending > 0): ?>
                <span style="background:#cc2244;color:#fff;font-size:11px;font-weight:700;
                             min-width:20px;height:20px;padding:0 6px;border-radius:10px;
                             display:inline-flex;align-items:center;justify-content:center;
                             margin-right:6px;">
                    <?= (int) $prPending ?>
                </span>
            <?php endif; ?>
            <i class="fa fa-chevron-right m-arrow"></i>
        </a>

        <div class="m-label">Evaluation</div>
        <a class="m-link <?= $isActive(['teacher_reports']) ?>" href="/learning_management/public/?url=teacher_reports">
            <span class="m-ic"><i class="fa fa-chart-line"></i></span>
            <span class="m-text">Reports</span>
            <i class="fa fa-chevron-right m-arrow"></i>
        </a>
    </div>

    <div class="m-foot">
        <form action="?url=logout" method="post">
            <button type="submit" class="m-logout">
                <i class="fa fa-sign-out"></i> Logout
            </button>
        </form>
    </div>
</aside>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const drawer = document.getElementById('appSidebar');
        const overlay = document.getElementById('teacherOverlay');
        console.log('drawer found:', !!drawer, '| overlay found:', !!overlay);
        if (!drawer || !overlay) return;

        function open() {
            drawer.classList.add('open');
            overlay.classList.add('show');
            document.body.classList.add('m-lock');
            drawer.setAttribute('aria-hidden', 'false');
        }
        function close() {
            drawer.classList.remove('open');
            overlay.classList.remove('show');
            document.body.classList.remove('m-lock');
            drawer.setAttribute('aria-hidden', 'true');
        }

        document.addEventListener('click', function (e) {
            if (!e.target.closest('.burger-button button')) return;
            console.log('burger clicked');
            e.preventDefault();
            e.stopImmediatePropagation();
            drawer.classList.contains('open') ? close() : open();
        }, true);

        overlay.addEventListener('click', close);
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });
        window.addEventListener('resize', function () { if (window.innerWidth > 1081) close(); });
    });
</script>