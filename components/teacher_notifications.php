<?php
/**
 * TEACHER NOTIFICATION BELL — reusable component
 * ------------------------------------------------
 * Put this ONE line wherever the bell should appear on a teacher page:
 *
 *     <?php include("../components/teacher_notifications.php"); ?>
 *
 * It loads its own data, styles and script. Nothing is needed in the controller.
 * Shows: change-password reminder (pinned), masterlist imports, new student submissions.
 */
if (defined('TN_BELL_LOADED')) {
    return;
}
define('TN_BELL_LOADED', true);
date_default_timezone_set('Asia/Manila');
require_once "../app/models/Teacher.php";

$tnUserId = (int) ($_SESSION['user_id'] ?? 0);
$tnItems = [];
$tnNeedsPassword = false;
$tnReadKeys = [];

if ($tnUserId && ($_SESSION['role'] ?? '') === 'teacher') {
    try {
        $tnModel = new Teacher();
        $tnModel->ensureNotificationSchema();

        $tnTeacherId = (int) ($_SESSION['teacher_id'] ?? 0);
        if (!$tnTeacherId) {
            $tnRes = $tnModel->getTeacherIdByUserId($tnUserId);
            $tnTeacherId = (int) ($tnRes['teacher_id'] ?? 0);
            if ($tnTeacherId) {
                $_SESSION['teacher_id'] = $tnTeacherId;
            }
        }

        $tnNeedsPassword = $tnModel->teacherNeedsPasswordChange($tnUserId);
        $tnReadKeys = $tnModel->getReadNotificationKeys($tnUserId);
        $tnItems = $tnModel->getTeacherBellNotifications($tnTeacherId, $tnUserId);
    } catch (\Throwable $e) {
        $tnItems = [];
    }
}

// Unread = not clicked yet. The password reminder counts as 1 until it is changed.
$tnUnread = $tnNeedsPassword ? 1 : 0;
$tnVisible = [];
foreach ($tnItems as $tnIt) {
    $isRead = in_array($tnIt['key'] ?? '', $tnReadKeys, true);

    // submissions/quizzes disappear once clicked; masterlist items stay
    if ($isRead && ($tnIt['kind'] ?? '') !== 'masterlist') {
        continue;
    }

    $tnIt['unread'] = !$isRead;
    if ($tnIt['unread']) {
        $tnUnread++;
    }
    $tnVisible[] = $tnIt;
}
$tnItems = $tnVisible;

$tnTotal = $tnUnread; // badge + header both show the unread number

if (!function_exists('tn_short')) {
    function tn_short(string $text, int $max): string
    {
        $text = trim(preg_replace('/\s+/', ' ', $text));
        if (function_exists('mb_strimwidth')) {
            return mb_strimwidth($text, 0, $max, '…');
        }
        return strlen($text) > $max ? substr($text, 0, $max - 1) . '…' : $text;
    }
}

if (!function_exists('tn_time_ago')) {
    function tn_time_ago($datetime)
    {
        $ts = strtotime((string) $datetime);
        if (!$ts)
            return '';
        $diff = max(0, time() - $ts);
        if ($diff < 60)
            return 'just now';
        if ($diff < 3600)
            return floor($diff / 60) . ' min ago';
        if ($diff < 86400)
            return floor($diff / 3600) . ' hr ago';
        if ($diff < 604800) {
            $d = (int) floor($diff / 86400);
            return $d . ' day' . ($d === 1 ? '' : 's') . ' ago';
        }
        return date('M j, Y', $ts);
    }
}

$tnIcons = [
    'masterlist' => ['fa-users', 'tn-ic-blue'],
    'submission' => ['fa-file-circle-check', 'tn-ic-purple'],
    'quiz' => ['fa-clipboard-check', 'tn-ic-orange'],
    'password_request' => ['fa-key', 'tn-ic-red'],
];
?>

<div class="tn-wrap" id="tnWrap">
    <button type="button" class="tn-bell" id="tnBell" aria-label="Notifications" aria-expanded="false">
        <div class="notification-icon">
            <i class="fa fa-bell"></i>
        </div>
        <span class="tn-badge" id="tnBadge" <?= $tnTotal > 0 ? '' : 'style="display:none"' ?>><?= $tnTotal > 9 ? '9+' : $tnTotal ?></span>
    </button>

    <div class="tn-panel" id="tnPanel" role="dialog" aria-label="Notifications">
        <div class="tn-head">
            <strong>Notifications</strong>
            <span class="tn-head-count" id="tnHeadCount" <?= $tnTotal > 0 ? '' : 'style="display:none"' ?>><?= $tnTotal ?> new</span>
        </div>

        <div class="tn-list">
            <?php if ($tnNeedsPassword): ?>
                <button type="button" class="tn-item tn-item-pinned tn-unread" id="tnOpenPassword">
                    <div class="tn-ic tn-ic-red"><i class="fa fa-key"></i></div>
                    <div class="tn-body">
                        <div class="tn-title">Please change your password</div>
                        <div class="tn-text">You are still using the password you were given. Change it now to keep your
                            account safe.</div>
                        <div class="tn-meta"><span class="tn-action">Change password <i
                                    class="fa fa-arrow-right"></i></span></div>
                    </div>
                </button>
            <?php endif; ?>

            <?php foreach ($tnItems as $it): ?>
                <?php [$ic, $tone] = $tnIcons[$it['kind']] ?? ['fa-bell', 'tn-ic-blue']; ?>
                <div class="tn-row <?= $it['unread'] ? 'tn-unread' : '' ?>">
                    <a href="<?= htmlspecialchars($it['link']) ?>" class="tn-item <?= $it['unread'] ? 'tn-unread' : '' ?>"
                        data-key="<?= htmlspecialchars($it['key'] ?? '') ?>"
                        data-kind="<?= htmlspecialchars($it['kind'] ?? '') ?>"
                        data-unread="<?= $it['unread'] ? '1' : '0' ?>">
                        <div class="tn-ic <?= $tone ?>"><i class="fa <?= $ic ?>"></i></div>
                        <div class="tn-body">
                            <div class="tn-title"><?= htmlspecialchars($it['title']) ?></div>
                            <?php if (!empty($it['text'])): ?>
                                <div class="tn-text"><?= htmlspecialchars(tn_short(strip_tags($it['text']), 110)) ?></div>
                            <?php endif; ?>
                            <div class="tn-meta">
                                <?php if (!empty($it['subject'])): ?>
                                    <span><?= htmlspecialchars($it['subject']) ?></span> ·
                                <?php endif; ?>
                                <span><?= tn_time_ago($it['date']) ?></span>
                            </div>
                        </div>
                    </a>
                    <?php if ($it['kind'] === 'masterlist' && !empty($it['download'])): ?>
                        <div class="tn-dl-wrap">
                            <a href="<?= htmlspecialchars($it['download']) ?>" class="tn-dl" download>
                                <i class="fa fa-download"></i> Download
                                masterlist<?= !empty($it['subject']) ? ' (' . htmlspecialchars($it['subject']) . ')' : '' ?>
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>

            <?php if (!$tnNeedsPassword && empty($tnItems)): ?>
                <div class="tn-empty">
                    <i class="fa fa-bell-slash"></i>
                    <p>You're all caught up!</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if ($tnNeedsPassword): ?>
    <!-- CHANGE PASSWORD POP-UP -->
    <div class="tn-modal" id="tnPwModal" aria-hidden="true">
        <div class="tn-modal-box" role="dialog" aria-labelledby="tnPwTitle">
            <div class="tn-modal-head">
                <h5 id="tnPwTitle"><i class="fa fa-key"></i> Change your password</h5>
                <button type="button" class="tn-x" data-tn-close aria-label="Close">&times;</button>
            </div>
            <form id="tnPwForm" autocomplete="off" novalidate>
                <label>Current password
                    <input type="password" name="current_password">
                </label>
                <label>New password
                    <input type="password" name="new_password">
                    <small>At least 8 characters.</small>
                </label>
                <label>Confirm password
                    <input type="password" name="confirm_password">
                </label>
                <label class="tn-show"><input type="checkbox" id="tnShowPw"> Show passwords</label>
                <div class="tn-msg" id="tnPwMsg"></div>
                <div class="tn-modal-foot">
                    <button type="button" class="tn-btn-light" data-tn-close>Later</button>
                    <button type="submit" class="tn-btn" id="tnPwSave">Save password</button>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>

<style>
    .tn-wrap {
        position: relative;
        display: inline-flex;
    }

    /* Page styles must not reach the buttons inside the panel/pop-up */
    .tn-wrap .tn-panel button,
    .tn-modal button {
        width: auto;
        height: auto;
        min-width: 0;
        min-height: 0;
        margin: 0;
        box-shadow: none;
        font-family: inherit;
        line-height: 1.3;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    .tn-wrap .tn-panel *,
    .tn-modal * {
        box-sizing: border-box;
    }

    .tn-wrap .tn-bell {
        position: relative;
        border: none;
        outline: none;
        font-size: 17px;
        background: transparent;
        color: var(--text-dim, #6b7280);
        cursor: pointer;
    }

    .tn-badge {
        position: absolute;
        top: -3px;
        right: -1px;
        background: #ef4444;
        color: #fff;
        font-size: 10px;
        font-weight: 700;
        min-width: 16px;
        height: 16px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 0 3px;
        line-height: 1;
    }

    .tn-panel {
        position: absolute;
        top: calc(100% + 10px);
        right: 0;
        width: 360px;
        max-width: calc(100vw - 32px);
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 14px;
        z-index: 1050;
        box-shadow: 0 12px 32px rgba(15, 23, 42, .14);
        display: none;
        overflow: hidden;
        text-align: left;
    }

    .tn-wrap.tn-open .tn-panel {
        display: block;
    }

    .tn-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 14px 16px;
        border-bottom: 1px solid #f1f5f9;
        font-size: 15px;
        color: #111827;
    }

    .tn-head-count {
        font-size: 12px;
        font-weight: 600;
        color: #00a344;
        background: rgba(0, 201, 80, .1);
        padding: 2px 10px;
        border-radius: 20px;
    }

    .tn-list {
        max-height: 400px;
        overflow-y: auto;
    }

    .tn-wrap .tn-panel .tn-item {
        display: flex;
        align-items: flex-start;
        justify-content: flex-start;
        border-radius: 0;
        font-size: inherit;
        gap: 12px;
        padding: 12px 16px;
        border: 0;
        border-bottom: 1px solid #f3f4f6;
        background: #fff;
        width: 100%;
        text-align: left;
        text-decoration: none;
        color: inherit;
        cursor: pointer;
    }

    .tn-wrap .tn-panel .tn-item:hover {
        background: #f8fafc;
    }

    .tn-wrap .tn-panel .tn-item.tn-unread {
        background: #f5faff;
    }

    .tn-wrap .tn-panel .tn-item.tn-unread:hover {
        background: #eef6ff;
    }

    .tn-item-pinned {
        background: #fff7f7 !important;
    }

    .tn-item-pinned:hover {
        background: #fff0f0 !important;
    }

    .tn-row {
        border-bottom: 1px solid #f3f4f6;
        background: #fff;
    }

    .tn-row.tn-unread {
        background: #f5faff;
    }

    .tn-wrap .tn-panel .tn-row .tn-item {
        border-bottom: 0;
    }

    .tn-dl-wrap {
        /* padding: 0 16px 12px 64px; */
        padding: 0 16px 12px;
        display: flex;
        justify-content: center;
        align-items: center;
    }

    .tn-wrap .tn-panel a.tn-dl {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 5px 14px;
        font-size: 12px;
        font-weight: 600;
        color: #0077cc;
        background: rgba(0, 119, 204, .1);
        border-radius: 50px;
        text-decoration: none;
    }

    .tn-wrap .tn-panel a.tn-dl:hover {
        background: #0077cc;
        color: #fff;
    }

    .tn-ic {
        flex-shrink: 0;
        width: 36px;
        height: 36px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 15px;
    }

    .tn-ic-blue {
        background: rgba(0, 119, 204, .1);
        color: #0077cc;
    }

    .tn-ic-purple {
        background: #ede9fe;
        color: #6d28d9;
    }

    .tn-ic-red {
        background: #fee2e2;
        color: #dc2626;
    }

    .tn-body {
        min-width: 0;
        flex: 1;
    }

    .tn-title {
        font-size: 13.5px;
        font-weight: 600;
        color: #111827;
        line-height: 1.35;
    }

    .tn-text {
        font-size: 12.5px;
        color: #6b7280;
        margin-top: 2px;
        line-height: 1.4;
    }

    .tn-meta {
        font-size: 11.5px;
        color: #9ca3af;
        margin-top: 4px;
    }

    .tn-action {
        color: #dc2626;
        font-weight: 600;
    }

    .tn-empty {
        padding: 36px 16px;
        text-align: center;
        color: #9ca3af;
    }

    .tn-empty i {
        font-size: 22px;
    }

    .tn-empty p {
        margin: 8px 0 0;
        font-size: 13.5px;
    }

    .tn-modal {
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, .45);
        display: none;
        align-items: center;
        justify-content: center;
        z-index: 99999;
        padding: 16px;
    }

    .tn-modal.tn-show-modal {
        display: flex;
    }

    .tn-modal-box {
        background: #fff;
        border-radius: 16px;
        width: 100%;
        max-width: 420px;
        box-shadow: 0 20px 50px rgba(0, 0, 0, .2);
        text-align: left;
        z-index: 999;
    }

    .tn-modal-head {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 16px 20px;
        border-bottom: 1px solid #eef0f3;
    }

    .tn-modal-head h5 {
        margin: 0;
        font-size: 14.5px;
        font-weight: 700;
        color: #111827;
    }

    .tn-modal-head h5 i {
        /* color: #00a344; */
        color: var(--neon-cyan);
        margin-right: 6px;
    }

    .tn-modal .tn-x {
        background: none;
        border: 0;
        border-radius: 8px;
        padding: 2px 6px;
        font-size: 24px;
        line-height: 1;
        color: #9ca3af;
        cursor: pointer;
    }

    #tnPwForm {
        padding: 16px 20px 18px;
    }

    #tnPwForm label {
        display: block;
        font-size: 13.5px;
        font-weight: 600;
        color: #374151;
        margin-bottom: 12px;
    }

    #tnPwForm input[type=password],
    #tnPwForm input[type=text] {
        display: block;
        width: 100%;
        margin-top: 5px;
        padding: 9px 12px;
        font-size: 14px;
        border: 1px solid #d1d5db;
        border-radius: 8px;
        outline: none;
    }

    #tnPwForm input:focus {
        /* border-color: #00C950; */
        border-color: #0077cc;
        box-shadow: 0 0 0 3px rgba(0, 119, 204, .12);
    }

    #tnPwForm small {
        font-weight: 500;
        color: #9ca3af;
        font-size: 12px;
    }

    #tnPwForm .tn-show {
        font-weight: 500;
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .tn-msg {
        display: none;
        font-size: 13px;
        padding: 9px 12px;
        border-radius: 8px;
        margin-bottom: 12px;
    }

    .tn-msg.tn-err {
        display: block;
        background: #fef2f2;
        color: #b91c1c;
        border: 1px solid #fecaca;
    }

    .tn-msg.tn-ok {
        display: block;
        background: #f0fdf4;
        color: #15803d;
        border: 1px solid #bbf7d0;
    }

    .tn-modal-foot {
        display: flex;
        justify-content: space-between;
        gap: 10px;
    }

    .tn-modal .tn-btn,
    .tn-modal .tn-btn-light {
        border-radius: 50px;
        padding: 9px 20px;
        font-size: 14px;
        font-weight: 600;
        cursor: pointer;
    }

    .tn-modal .tn-btn {
        /* background: #00C950; */
        background-color: var(--neon-cyan);
        color: #fff;
        border: 0;
    }

    .tn-modal .tn-btn:disabled {
        opacity: .6;
        cursor: default;
    }

    .tn-modal .tn-btn-light {
        background: none;
        color: #6b7280;
        border: 1px solid #e4e7eb;
    }

    @media (max-width: 576px) {
        .tn-panel {
            position: fixed;
            top: 70px;
            left: 16px;
            right: 16px;
            width: auto;
        }
    }

    .tn-ic-orange {
        background: #ffedd5;
        color: #ea580c;
    }

    .tn-row {
        transition: opacity .25s ease, max-height .25s ease;
        max-height: 300px;
        overflow: hidden;
    }

    .tn-row.tn-removing {
        opacity: 0;
        max-height: 0;
        border-bottom-width: 0;
    }

    #tnPwForm input.tn-invalid {
        border-color: #dc2626;
        box-shadow: 0 0 0 3px rgba(220, 38, 38, .12);
    }
</style>

<script>
    (function () {
        const API = '/learning_management/components/teacher_notifications_api.php';
        const wrap = document.getElementById('tnWrap');
        const bell = document.getElementById('tnBell');
        if (!wrap || !bell) return;

        const badge = document.getElementById('tnBadge');
        const head = document.getElementById('tnHeadCount');
        let unread = <?= (int) $tnTotal ?>;

        function post(data, keepalive) {
            return fetch(API, {
                method: 'POST',
                body: new URLSearchParams(data),
                credentials: 'same-origin',
                keepalive: !!keepalive
            }).then(r => r.json());
        }

        // update the red badge + the "N new" label
        function setUnread(n) {
            unread = Math.max(0, n);
            if (badge) {
                badge.textContent = unread > 9 ? '9+' : unread;
                badge.style.display = unread > 0 ? '' : 'none';
            }
            if (head) {
                head.textContent = unread + ' new';
                head.style.display = unread > 0 ? '' : 'none';
            }
        }

        bell.addEventListener('click', function (e) {
            e.stopPropagation();
            const open = wrap.classList.toggle('tn-open');
            bell.setAttribute('aria-expanded', open ? 'true' : 'false');
        });

        document.addEventListener('click', function (e) {
            if (!wrap.contains(e.target)) wrap.classList.remove('tn-open');
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') wrap.classList.remove('tn-open');
        });

        // show "all caught up" when nothing is left
        function checkEmpty() {
            const list = wrap.querySelector('.tn-list');
            if (!list) return;
            const hasRows = list.querySelector('.tn-row, #tnOpenPassword');
            if (!hasRows && !list.querySelector('.tn-empty')) {
                list.insertAdjacentHTML('beforeend',
                    '<div class="tn-empty"><i class="fa fa-bell-slash"></i><p>You\'re all caught up!</p></div>');
            }
        }

        // ---- clicking a notification: save it as read, remove it from the list, number -1 ----
        wrap.querySelectorAll('a.tn-item[data-key]').forEach(function (a) {
            a.addEventListener('click', function () {
                if (a.dataset.unread !== '1') return;
                a.dataset.unread = '0';

                setUnread(unread - 1);

                // save to the database (sendBeacon keeps working while the page changes)
                const body = new URLSearchParams({ action: 'read', key: a.dataset.key });
                if (navigator.sendBeacon) {
                    navigator.sendBeacon(API, body);
                } else {
                    post({ action: 'read', key: a.dataset.key }, true).catch(() => { });
                }

                const row = a.closest('.tn-row');

                // masterlist: keep it in the list so the teacher can download it any time
                if (a.dataset.kind === 'masterlist') {
                    a.classList.remove('tn-unread');
                    if (row) row.classList.remove('tn-unread');
                    return;
                }

                // everything else: remove AFTER the click finishes, so the link still opens
                setTimeout(function () {
                    if (!row) return;
                    row.classList.add('tn-removing');
                    setTimeout(function () {
                        row.remove();
                        checkEmpty();
                    }, 260);
                }, 120);
            });
        });

        // ---- change password pop-up ----
        const modal = document.getElementById('tnPwModal');
        const openPw = document.getElementById('tnOpenPassword');
        if (!modal || !openPw) return;

        // move the pop-up to <body> so no page element (like the ⋮ card buttons) can sit above it
        document.body.appendChild(modal);

        const form = document.getElementById('tnPwForm');
        const msg = document.getElementById('tnPwMsg');
        const save = document.getElementById('tnPwSave');

        function showMsg(text, ok) {
            msg.textContent = text;
            msg.className = 'tn-msg ' + (ok ? 'tn-ok' : 'tn-err');
        }
        function openModal() {
            wrap.classList.remove('tn-open');
            form.reset();
            msg.className = 'tn-msg';
            modal.classList.add('tn-show-modal');
            modal.setAttribute('aria-hidden', 'false');
            setTimeout(() => form.current_password.focus(), 50);
        }
        function closeModal() {
            modal.classList.remove('tn-show-modal');
            modal.setAttribute('aria-hidden', 'true');
        }

        openPw.addEventListener('click', openModal);
        modal.querySelectorAll('[data-tn-close]').forEach(b => b.addEventListener('click', closeModal));
        modal.addEventListener('click', e => { if (e.target === modal) closeModal(); });

        document.getElementById('tnShowPw').addEventListener('change', function () {
            form.querySelectorAll('input[name$="password"]').forEach(i => i.type = this.checked ? 'text' : 'password');
        });

        function markInvalid(input, text) {
            form.querySelectorAll('input').forEach(i => i.classList.remove('tn-invalid'));
            input.classList.add('tn-invalid');
            input.focus();
            showMsg(text, false);
        }

        // clear the red border and message once the user starts typing again
        form.querySelectorAll('input[type=password], input[type=text]').forEach(i => {
            i.addEventListener('input', () => {
                i.classList.remove('tn-invalid');
                msg.className = 'tn-msg';
            });
        });

        form.addEventListener('submit', function (e) {
            e.preventDefault();

            const cur = form.current_password.value;
            const np = form.new_password.value;
            const cp = form.confirm_password.value;

            if (!cur) return markInvalid(form.current_password, 'Please enter your current password.');
            if (!np) return markInvalid(form.new_password, 'Please enter a new password.');
            if (np.length < 8) return markInvalid(form.new_password, 'New password must be at least 8 characters long.');
            if (np === cur) return markInvalid(form.new_password, 'New password must be different from your current password.');
            if (!cp) return markInvalid(form.confirm_password, 'Please confirm your new password.');
            if (np !== cp) return markInvalid(form.confirm_password, 'Passwords do not match. Please try again.');

            save.disabled = true;
            save.textContent = 'Saving...';

            const fd = new FormData(form);
            fd.append('action', 'change_password');

            post(Object.fromEntries(fd)).then(data => {
                save.disabled = false;
                save.textContent = 'Save password';
                if (data.success) {
                    showMsg(data.message || 'Your password has been changed.', true);
                    openPw.remove();
                    setUnread(unread - 1);                 // password reminder is gone
                    checkEmpty();
                    setTimeout(closeModal, 1400);
                } else {
                    showMsg(data.message || 'Could not change the password.', false);
                }
            }).catch(() => {
                save.disabled = false;
                save.textContent = 'Save password';
                showMsg('Network error. Please try again.', false);
            });
        });
    })();

    function openModal() {
        wrap.classList.remove('tn-open');
        form.reset();
        form.querySelectorAll('input[name$="password"]').forEach(i => i.type = 'password');
        msg.className = 'tn-msg';
        form.querySelectorAll('input').forEach(i => i.classList.remove('tn-invalid'));
        modal.classList.add('tn-show-modal');
        modal.setAttribute('aria-hidden', 'false');
        setTimeout(() => form.current_password.focus(), 50);
    }
</script>