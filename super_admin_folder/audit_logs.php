<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Audit Trail / Logs</title>
    <link rel="stylesheet" href="../css_folder/audit_logs.css">
    <link rel="stylesheet" href="../css_folder/components.css">
    <link rel="stylesheet" href="../bootstrap_folder/css/bootstrap.min.css">
    <link rel="stylesheet" href="../font-awesome-icon/css/all.min.css">
</head>

<body>

    <div class="container-fluid p-0">

        <?php include("../super_admin_folder/sidebar.php") ?>

        <div class="rightbar">
            <main class="main">

                <div class="main-header">
                    <div class="main-text-header">
                        <h2>Audit Trail / Logs</h2>
                        <p>A combined feed of enrollments, submissions, content changes, and system events</p>
                    </div>
                </div>

                <div class="main-body">

                    <!-- STAT CARDS -->

                    <!-- LOG TABLE -->
                    <div class="al-card">
                        <div class="al-card-header">
                            <h3>Activity log</h3>
                            <p>Filter by role, status, or search by description and user</p>
                        </div>

                        <form method="GET" action="/learning_management/public/" class="al-filters" id="alFilters">
                            <input type="hidden" name="url" value="audit_logs">
                            <input type="text" name="search" id="alSearch" class="al-search-input"
                                placeholder="Search description or user..." value="<?= htmlspecialchars($search) ?>"
                                autocomplete="off">

                            <select name="role" class="al-select">
                                <option value="">All roles</option>
                                <?php foreach (['student', 'teacher', 'admin', 'superadmin', 'system', 'unknown'] as $r): ?>
                                    <option value="<?= $r ?>" <?= $role === $r ? 'selected' : '' ?>><?= ucfirst($r) ?></option>
                                <?php endforeach; ?>
                            </select>

                            <select name="status" class="al-select">
                                <option value="">All statuses</option>
                                <?php foreach (['Success', 'Review', 'Flagged'] as $s): ?>
                                    <option value="<?= $s ?>" <?= strtolower($status) === strtolower($s) ? 'selected' : '' ?>>
                                        <?= $s ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>

                        </form>

                        <?php if (empty($logs)): ?>
                            <div class="al-empty">
                                <i class="fa fa-inbox"></i>
                                <p>No matching activity found.</p>
                            </div>
                        <?php else: ?>
                            <div class="al-table-wrap">
                                <table class="al-table">
                                    <thead>
                                        <tr>
                                            <th>Event</th>
                                            <th>User</th>
                                            <th>Role</th>
                                            <th>Status</th>
                                            <th>When</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($logs as $log): ?>
                                            <?php
                                            $statusLower = strtolower($log['status']);
                                            $statusClass = $statusLower === 'success' ? 'al-badge-success'
                                                : ($statusLower === 'review' ? 'al-badge-review' : 'al-badge-flagged');
                                            ?>
                                            <tr>
                                                <td class="al-description"><?= htmlspecialchars($log['description']) ?></td>
                                                <td><?= htmlspecialchars($log['user_name']) ?></td>
                                                <td><span
                                                        class="al-badge al-badge-role"><?= htmlspecialchars(ucfirst($log['role'])) ?></span>
                                                </td>
                                                <td><span
                                                        class="al-badge <?= $statusClass ?>"><?= htmlspecialchars($log['status']) ?></span>
                                                </td>
                                                <td class="al-time"><?= htmlspecialchars($log['time_ago']) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- PAGINATION (matches the student page's style) -->
                    <?php
                    $baseQuery = array_filter([
                        'url' => 'audit_logs',
                        'search' => $search,
                        'role' => $role,
                        'status' => $status,
                    ]);
                    $startRecord = $totalLogs > 0 ? (($page - 1) * $limit) + 1 : 0;
                    $endRecord = min($page * $limit, $totalLogs);
                    ?>
                    <div class="al-pagination-bar">
                        <div class="al-showing-text">
                            Showing
                            <?= $endRecord ?> of
                            <?= $totalLogs ?> events
                        </div>
                        <div class="al-pagination">
                            <a class="al-page-nav <?= $page <= 1 ? 'disabled' : '' ?>"
                                href="<?= $page > 1 ? '/learning_management/public/?' . http_build_query(array_merge($baseQuery, ['page' => $page - 1])) : '#' ?>">
                                <i class="fa fa-chevron-left"></i>
                            </a>

                            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                                <a href="/learning_management/public/?<?= http_build_query(array_merge($baseQuery, ['page' => $p])) ?>"
                                    class="al-page-btn <?= $p === $page ? 'active' : '' ?>">
                                    <?= $p ?>
                                </a>
                            <?php endfor; ?>

                            <a class="al-page-nav <?= $page >= $totalPages ? 'disabled' : '' ?>"
                                href="<?= $page < $totalPages ? '/learning_management/public/?' . http_build_query(array_merge($baseQuery, ['page' => $page + 1])) : '#' ?>">
                                <i class="fa fa-chevron-right"></i>
                            </a>
                        </div>
                    </div>

                </div><!-- /main-body -->

            </main>
        </div>
    </div>

    <script>
        (function () {
            const form = document.getElementById('alFilters');
            const search = document.getElementById('alSearch');
            if (!form || !search) return;

            // Dropdowns apply immediately
            form.querySelectorAll('select').forEach(function (sel) {
                sel.addEventListener('change', function () {
                    form.submit();
                });
            });

            // Search applies shortly after the user stops typing
            let timer;
            search.addEventListener('input', function () {
                clearTimeout(timer);
                timer = setTimeout(function () {
                    sessionStorage.setItem('alKeepSearchFocus', '1');
                    form.submit();
                }, 500);
            });

            // After the page reloads, put the cursor back at the end of the search box
            if (sessionStorage.getItem('alKeepSearchFocus') === '1') {
                sessionStorage.removeItem('alKeepSearchFocus');
                search.focus();
                const end = search.value.length;
                search.setSelectionRange(end, end);
            }
        })();
    </script>

    <script defer src="../bootstrap_folder/js/bootstrap.bundle.min.js"></script>
</body>

</html>