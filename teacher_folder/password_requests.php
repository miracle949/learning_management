<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Password Requests</title>
    <link rel="stylesheet" href="../css_folder/password_requests.css">
    <link rel="stylesheet" href="../css_folder/components.css">
    <link rel="stylesheet" href="../bootstrap_folder/css/bootstrap.min.css">
    <link rel="stylesheet" href="../font-awesome-icon/css/all.min.css">
</head>

<body>
    <div class="container-fluid p-0">

        <?php include("../teacher_folder/sidebar.php") ?>
        <?php include("../teacher_folder/teacher_offcanvas.php"); ?>

        <div class="rightbar">
            <main class="main">

                <!-- Page header -->
                <div class="pr-header">
                    <div class="welcome-nav-text">
                        <?php include("../components/burder-button.php"); ?>
                        <div class="welcome-nav-text-sub">
                            <h1>Password Requests</h1>
                            <p>Students who forgot their password. Confirm it is really the student before approving.
                            </p>
                        </div>
                    </div>
                    <div class="header-nav-acc">
                        <div class="welcome-nav-acc">
                            <?php include("../components/navbar2.php"); ?>
                        </div>
                    </div>
                    <!-- <div class="pr-count">
                        <span><?= (int) $pendingCount ?></span> waiting
                    </div> -->
                </div>

                <!-- Pending requests -->
                <section class="pr-card">
                    <div class="pr-card-head">
                        <h2>Pending</h2>
                    </div>

                    <?php if (empty($requests)): ?>
                        <div class="pr-empty">
                            <i class="fa fa-circle-check"></i>
                            <p>No pending password requests.</p>
                        </div>
                    <?php else: ?>
                        <div class="pr-table-wrap">
                            <table class="pr-table">
                                <thead>
                                    <tr>
                                        <th>Student</th>
                                        <th>LRN</th>
                                        <th>Section</th>
                                        <th>Requested</th>
                                        <th class="pr-right">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($requests as $r): ?>
                                        <tr>
                                            <td data-label="Student">
                                                <strong><?= htmlspecialchars($r['student_name']) ?></strong>
                                            </td>
                                            <td data-label="LRN"><?= htmlspecialchars($r['student_LRN']) ?></td>
                                            <td data-label="Section">
                                                <?= htmlspecialchars(trim(($r['grade_name'] ?? '') . ' - ' . ($r['section_name'] ?? ''), ' -')) ?>
                                            </td>
                                            <td data-label="Requested"><?= date('M j, g:i A', strtotime($r['requested_at'])) ?>
                                            </td>
                                            <td class="pr-right">
                                                <button type="button" class="pr-btn pr-btn-approve"
                                                    data-id="<?= (int) $r['id'] ?>"
                                                    data-name="<?= htmlspecialchars($r['student_name'], ENT_QUOTES) ?>">
                                                    Approve
                                                </button>
                                                <button type="button" class="pr-btn pr-btn-reject"
                                                    data-id="<?= (int) $r['id'] ?>"
                                                    data-name="<?= htmlspecialchars($r['student_name'], ENT_QUOTES) ?>">
                                                    Reject
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </section>

                <!-- History -->
                <?php if (!empty($history)): ?>
                    <section class="pr-card">
                        <div class="pr-card-head">
                            <h2>Recent history</h2>
                        </div>
                        <div class="pr-table-wrap">
                            <table class="pr-table">
                                <thead>
                                    <tr>
                                        <th>Student</th>
                                        <th>LRN</th>
                                        <th>Section</th>
                                        <th>Result</th>
                                        <th>Handled</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($history as $h): ?>
                                        <tr>
                                            <td data-label="Student"><?= htmlspecialchars($h['student_name']) ?></td>
                                            <td data-label="LRN"><?= htmlspecialchars($h['student_LRN']) ?></td>
                                            <td data-label="Section">
                                                <?= htmlspecialchars(trim(($h['grade_name'] ?? '') . ' - ' . ($h['section_name'] ?? ''), ' -')) ?>
                                            </td>
                                            <td data-label="Result">
                                                <span
                                                    class="pr-badge pr-badge-<?= $h['status'] === 'approved' ? 'ok' : 'no' ?>">
                                                    <?= $h['status'] === 'approved' ? 'Approved' : 'Rejected' ?>
                                                </span>
                                            </td>
                                            <td data-label="Handled">
                                                <?= !empty($h['handled_at']) ? date('M j, g:i A', strtotime($h['handled_at'])) : '-' ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </section>
                <?php endif; ?>

            </main>
        </div>
    </div>

    <!-- Confirm modal (used for Approve and Reject) -->
    <div class="pr-overlay" id="pr-confirm" aria-hidden="true">
        <div class="pr-modal" role="dialog" aria-labelledby="pr-confirm-title">
            <h3 id="pr-confirm-title"></h3>
            <p id="pr-confirm-text"></p>
            <div class="pr-error" id="pr-confirm-error" style="display:none;"></div>
            <div class="pr-modal-actions">
                <button type="button" class="pr-btn pr-btn-ghost" id="pr-confirm-cancel">Cancel</button>
                <button type="button" class="pr-btn" id="pr-confirm-ok">Confirm</button>
            </div>
        </div>
    </div>

    <!-- Temporary password modal (shown once) -->
    <div class="pr-overlay" id="pr-result" aria-hidden="true">
        <div class="pr-modal" role="dialog" aria-labelledby="pr-result-title">
            <h3 id="pr-result-title">Temporary Password</h3>
            <p id="pr-result-who"></p>
            <div class="pr-temp" id="pr-result-temp"></div>
            <p class="pr-note">
                This is shown only once and is not saved anywhere. Tell it to the student in person.
                They will be asked to set a new password after logging in.
            </p>
            <div class="pr-modal-actions">
                <button type="button" class="pr-btn pr-btn-ghost" id="pr-copy">Copy</button>
                <button type="button" class="pr-btn pr-btn-approve" id="pr-result-done">Done</button>
            </div>
        </div>
    </div>

    <script>
        (function () {
            const confirmBox = document.getElementById('pr-confirm');
            const confirmTitle = document.getElementById('pr-confirm-title');
            const confirmText = document.getElementById('pr-confirm-text');
            const confirmErr = document.getElementById('pr-confirm-error');
            const confirmOk = document.getElementById('pr-confirm-ok');
            const resultBox = document.getElementById('pr-result');
            const resultWho = document.getElementById('pr-result-who');
            const resultTemp = document.getElementById('pr-result-temp');

            let pending = null; // { action, id, name }

            function open(el) { el.classList.add('open'); el.setAttribute('aria-hidden', 'false'); }
            function close(el) { el.classList.remove('open'); el.setAttribute('aria-hidden', 'true'); }

            function post(url, id) {
                const fd = new FormData();
                fd.append('request_id', id);
                return fetch('?url=' + url, { method: 'POST', body: fd }).then(r => r.json());
            }

            function ask(action, id, name) {
                pending = { action, id, name };
                confirmErr.style.display = 'none';
                confirmOk.disabled = false;

                if (action === 'approve') {
                    confirmTitle.textContent = 'Approve request?';
                    confirmText.textContent = 'Only approve after you have confirmed that you are really talking to '
                        + name + '. A temporary password will be created.';
                    confirmOk.textContent = 'Approve';
                    confirmOk.className = 'pr-btn pr-btn-approve';
                } else {
                    confirmTitle.textContent = 'Reject request?';
                    confirmText.textContent = 'The request from ' + name + ' will be rejected. They can send a new one later.';
                    confirmOk.textContent = 'Reject';
                    confirmOk.className = 'pr-btn pr-btn-reject';
                }
                open(confirmBox);
            }

            document.querySelectorAll('.pr-btn-approve[data-id]').forEach(b =>
                b.addEventListener('click', () => ask('approve', b.dataset.id, b.dataset.name)));
            document.querySelectorAll('.pr-btn-reject[data-id]').forEach(b =>
                b.addEventListener('click', () => ask('reject', b.dataset.id, b.dataset.name)));

            document.getElementById('pr-confirm-cancel').addEventListener('click', () => close(confirmBox));

            confirmOk.addEventListener('click', function () {
                if (!pending) return;
                confirmOk.disabled = true;

                const url = pending.action === 'approve' ? 'approve_password_reset' : 'reject_password_reset';
                post(url, pending.id)
                    .then(d => {
                        if (!d.success) {
                            confirmErr.textContent = d.message || 'Something went wrong.';
                            confirmErr.style.display = 'block';
                            confirmOk.disabled = false;
                            return;
                        }
                        close(confirmBox);
                        if (pending.action === 'approve') {
                            resultWho.textContent = d.student_name + ' (LRN ' + d.lrn + ')';
                            resultTemp.textContent = d.temp_password;
                            open(resultBox);
                        } else {
                            location.reload();
                        }
                    })
                    .catch(() => {
                        confirmErr.textContent = 'Could not connect. Please try again.';
                        confirmErr.style.display = 'block';
                        confirmOk.disabled = false;
                    });
            });

            document.getElementById('pr-copy').addEventListener('click', function () {
                const text = resultTemp.textContent;
                const done = () => { this.textContent = 'Copied'; setTimeout(() => this.textContent = 'Copy', 1500); };
                if (navigator.clipboard) {
                    navigator.clipboard.writeText(text).then(done);
                } else {
                    const t = document.createElement('textarea');
                    t.value = text; document.body.appendChild(t); t.select();
                    document.execCommand('copy'); t.remove(); done();
                }
            });

            // reload so the list and the sidebar badge update; the password is cleared first
            document.getElementById('pr-result-done').addEventListener('click', function () {
                resultTemp.textContent = '';
                location.reload();
            });

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') close(confirmBox); // result modal is closed only with Done
            });
        })();
    </script>

    <script defer src="../bootstrap_folder/js/bootstrap.bundle.min.js"></script>
</body>

</html>