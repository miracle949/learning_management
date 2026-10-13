<?php
$current_url = $_GET['url'] ?? 'dashboard';
$current_subject = $_GET['subject'] ?? '';

require_once '../app/models/subjects.php';
$sbData = ['electives' => [], 'has_strand_based' => false];
try {
    $sbData = (new subjects())->getSidebarSubjectsForStudent((int) ($_SESSION['user_id'] ?? 0));
} catch (Throwable $e) {
    // never break the page because of the sidebar
}
$sbElectives = $sbData['electives'];

$sbElectiveCodes = array_values(array_filter(array_column($sbElectives, 'subject_code')));
$sbModulesHref = '/learning_management/public/?url=modules';
if (in_array($current_subject, $sbElectiveCodes, true)) {
    $sbModulesHref .= '&subject=' . urlencode($current_subject);
}

// ── Real LRN of the logged-in student (loaded once, then kept in the session) ──
if (empty($_SESSION['student_lrn']) && !empty($_SESSION['user_id'])) {
    try {
        require_once '../app/models/Students.php';
        $sbProfile = (new Students())->getStudentProfile((int) $_SESSION['user_id']);
        if (!empty($sbProfile['student_LRN'])) {
            $_SESSION['student_lrn'] = $sbProfile['student_LRN'];
        }
    } catch (Throwable $e) {
        // never break the page because of the sidebar
    }
}
$sbLrn = $_SESSION['student_lrn'] ?? '';
?>
<style>
    .sidebar .sidebar-menu li.sb-disabled>a {
        pointer-events: none;
        cursor: not-allowed;
        opacity: .45;
    }
</style>

<div class="sidebar-overlay" id="sidebarOverlay"></div>
<div class="sidebar" id="appSidebar">
    <div class="sidebar-logo">
        <img src="../images/logo1.png" alt="">
        <h3>SHS Strand</h3>
        <!-- <button type="button" class="sidebar-close" id="sidebarClose" aria-label="Close menu">
            <i class="fa fa-xmark"></i>
        </button> -->
    </div>
    <div class="sidebar-menu">
        <ul>
            <div class="sidebar-category">
                <h5>main</h5>
            </div>

            <li class="<?= $current_url === 'dashboard' ? 'active' : '' ?>">
                <a href="/learning_management/public/?url=dashboard" class="text-decoration-none">
                    <i class="fa fa-home"></i>
                    <span>Dashboard</span>
                </a>
            </li>

            <li class="<?= ($current_url === 'all_subjects' || $current_url === 'subjects') ? 'active' : '' ?>">
                <a href="/learning_management/public/?url=all_subjects" class="text-decoration-none">
                    <i class="fa fa-book-open"></i>
                    <span>My Classes</span>
                </a>
            </li>

            <li class="<?= $current_url === 'modules' ? 'active' : '' ?>">
                <a href="<?= htmlspecialchars($sbModulesHref) ?>" class="text-decoration-none">
                    <i class="fa fa-book"></i>
                    <span>Modules</span>
                </a>
            </li>

            <div class="sidebar-category">
                <h5>Monitoring</h5>
            </div>

            <li class="<?= $current_url === 'classworks' ? 'active' : '' ?>">
                <a href="/learning_management/public/?url=classworks" class="text-decoration-none">
                    <i class="fa fa-calendar-check"></i>
                    <span>Classworks</span>
                </a>
            </li>

            <li class="<?= $current_url === 'progress' ? 'active' : '' ?>">
                <a href="/learning_management/public/?url=progress" class="text-decoration-none">
                    <i class="fa fa-chart-line"></i>
                    <span>Progress</span>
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
                <h5><?= isset($_SESSION['name']) ? strtoupper(substr($_SESSION['name'], 0, 1)) : '' ?></h5>
            </div>
            <div class="first-last">
                <p><?= htmlspecialchars($_SESSION['name'] ?? '') ?></p>
                <span>LRN: <?= $sbLrn !== '' ? htmlspecialchars($sbLrn) : '—' ?></span>
            </div>
        </div>
    </div>
    <?php
    $mName = $_SESSION['name'] ?? '';
    $mInitial = $mName !== '' ? strtoupper(substr($mName, 0, 1)) : '';
    $mSections = [
        'Main' => [
            ['fa-home', 'Dashboard', '/learning_management/public/?url=dashboard', $current_url === 'dashboard'],
            ['fa-book-open', 'My Classes', '/learning_management/public/?url=all_subjects', in_array($current_url, ['all_subjects', 'subjects'], true)],
            ['fa-book', 'Modules', $sbModulesHref, $current_url === 'modules'],
        ],
        'Monitoring' => [
            ['fa-calendar-check', 'Classworks', '/learning_management/public/?url=classworks', $current_url === 'classworks'],
            ['fa-chart-line', 'Progress', '/learning_management/public/?url=progress', $current_url === 'progress'],
        ],
    ];
    ?>

    <!-- ===== MOBILE DRAWER (off-canvas) ===== -->
    <div class="m-overlay" id="mOverlay"></div>

    <aside class="m-drawer" id="mDrawer" aria-label="Mobile menu">
        <div class="m-head">
            <button type="button" class="m-close" id="mClose" aria-label="Close menu">
                <i class="fa fa-xmark"></i>
            </button>

            <div class="m-brand">
                <img src="../images/logo1.png" alt="">
                <span>SHS Strand</span>
            </div>

            <div class="m-user">
                <div class="m-avatar"><?= htmlspecialchars($mInitial) ?></div>
                <div class="m-user-text">
                    <p><?= htmlspecialchars($mName) ?></p>
                    <span>LRN: <?= $sbLrn !== '' ? htmlspecialchars($sbLrn) : '—' ?></span>
                </div>
            </div>
        </div>

        <div class="m-nav">
            <?php foreach ($mSections as $label => $links): ?>
                <h6 class="m-label"><?= htmlspecialchars($label) ?></h6>
                <?php foreach ($links as [$icon, $text, $href, $active]): ?>
                    <a href="<?= htmlspecialchars($href) ?>" class="m-link <?= $active ? 'active' : '' ?>">
                        <span class="m-ic"><i class="fa <?= $icon ?>"></i></span>
                        <span class="m-text"><?= htmlspecialchars($text) ?></span>
                        <i class="fa fa-chevron-right m-arrow"></i>
                    </a>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </div>

        <form action="?url=logout" method="post" class="m-foot">
            <button type="submit" class="m-logout">
                <i class="fa fa-sign-out"></i> Logout
            </button>
        </form>
    </aside>

    <script>
        (function () {
            const drawer = document.getElementById('mDrawer');
            const overlay = document.getElementById('mOverlay');
            if (!drawer || !overlay) return;

            const open = () => { drawer.classList.add('open'); overlay.classList.add('show'); document.body.classList.add('m-lock'); };
            const close = () => { drawer.classList.remove('open'); overlay.classList.remove('show'); document.body.classList.remove('m-lock'); };

            document.addEventListener('click', function (e) {
                if (e.target.closest('.burger-button button')) return open();
                if (e.target.closest('#mClose') || e.target === overlay) return close();
            });
            document.addEventListener('keydown', e => { if (e.key === 'Escape') close(); });
            window.addEventListener('resize', () => { if (window.innerWidth > 1081) close(); });
        })();
    </script>
</div>