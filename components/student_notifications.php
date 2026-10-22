<?php
/**
 * STUDENT NOTIFICATION BELL — reusable component
 * ------------------------------------------------
 * Put this ONE line wherever the bell should appear on a student page:
 *
 *     <?php include("../components/student_notifications.php"); ?>
 *
 * It loads its own data, styles and script. Nothing is needed in the controller.
 * Shows: change-password reminder (pinned), announcements, new assignments, due soon.
 */
// Only draw the bell once per page, even if included twice
if (defined('SN_BELL_LOADED')) {
    return;
}
define('SN_BELL_LOADED', true);
require_once "../app/models/Students.php";

$snUserId = (int) ($_SESSION['user_id'] ?? 0);
$snItems = [];
$snRead = [];
$snNeedsPassword = false;
$snSeenAt = null;

if ($snUserId && ($_SESSION['role'] ?? '') === 'student') {
    try {
        $snModel = new Students();
        $snModel->ensureNotificationSchema();

        $snStudentId = (int) ($_SESSION['student_id'] ?? 0);
        if (!$snStudentId) {
            $snStudentId = (int) ($snModel->getStudentIdByUserId($snUserId) ?? 0);
            if ($snStudentId) {
                $_SESSION['student_id'] = $snStudentId;
            }
        }

        $snRead = $snModel->getReadNotificationKeys($snUserId);

        $snNeedsPassword = $snModel->studentNeedsPasswordChange($snUserId);
        $snSeenAt = $snModel->getNotificationSeenAt($snUserId);
        $snItems = $snModel->getStudentNotifications($snStudentId, 50);

        $snAllowed = $snModel->getAccessibleSubjectCodes($snUserId);
        $snItems = array_values(array_filter($snItems, function ($it) use ($snAllowed) {
            parse_str((string) parse_url($it['link'] ?? '', PHP_URL_QUERY), $q);
            return in_array(strtolower($q['subject'] ?? ''), $snAllowed, true);
        }));
    } catch (\Throwable $e) {
        $snItems = [];
        $snRead = [];
    }
}

$snItems = array_values(array_filter($snItems, fn($it) => !in_array($it['key'] ?? '', $snRead, true)));
$snItems = array_slice($snItems, 0, 30);

$snUnread = $snNeedsPassword ? 1 : 0;

foreach ($snItems as &$snIt) {
    $snIt['unread'] = true;
    $snUnread++;
}

unset($snIt);

if (!function_exists('sn_short')) {
    function sn_short(string $text, int $max): string
    {
        $text = trim(preg_replace('/\s+/', ' ', $text));
        if (function_exists('mb_strimwidth')) {
            return mb_strimwidth($text, 0, $max, '…');
        }
        return strlen($text) > $max ? substr($text, 0, $max - 1) . '…' : $text;
    }
}

if (!function_exists('sn_time_ago')) {
    function sn_time_ago($datetime)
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

$snIcons = [
    'announcement' => ['fa-bullhorn', 'sn-ic-blue'],
    'assignment' => ['fa-file-pen', 'sn-ic-purple'],
    'due' => ['fa-clock', 'sn-ic-amber'],
    'overdue' => ['fa-triangle-exclamation', 'sn-ic-red'],
    'returned' => ['fa-clipboard-check', 'sn-ic-green'],
];
?>

<div class="sn-wrap" id="snWrap">
    <button type="button" class="sn-bell" id="snBell" aria-label="Notifications" aria-expanded="false">
        <div class="notification-icon">
            <i class="fa fa-bell"></i>
        </div>
        <?php if ($snUnread > 0): ?>
            <span class="sn-badge" id="snBadge" data-count="<?= $snUnread ?>"><?= $snUnread > 9 ? '9+' : $snUnread ?></span>
        <?php endif; ?>
    </button>

    <div class="sn-panel" id="snPanel" role="dialog" aria-label="Notifications">
        <div class="sn-head">
            <strong>Notifications</strong>
            <?php if ($snUnread > 0): ?>
                <span class="sn-head-count" id="snHeadCount" data-count="<?= $snUnread ?>"><?= $snUnread ?> new</span>
            <?php endif; ?>
        </div>

        <div class="sn-list">
            <?php if ($snNeedsPassword): ?>
                <button type="button" class="sn-item sn-item-pinned sn-unread" id="snOpenPassword">
                    <div class="sn-ic sn-ic-red"><i class="fa fa-key"></i></div>
                    <div class="sn-body">
                        <div class="sn-title">Please change your password</div>
                        <div class="sn-text">You are still using the password you were given. Change it now to keep your
                            account safe.</div>
                        <div class="sn-meta"><span class="sn-action">Change password <i
                                    class="fa fa-arrow-right"></i></span></div>
                    </div>
                </button>
            <?php endif; ?>

            <?php foreach ($snItems as $it): ?>
                <?php [$ic, $tone] = $snIcons[$it['kind']] ?? ['fa-bell', 'sn-ic-blue']; ?>
                <a href="<?= htmlspecialchars($it['link']) ?>" class="sn-item <?= $it['unread'] ? 'sn-unread' : '' ?>"
                    data-key="<?= htmlspecialchars($it['key'] ?? '') ?>">
                    <div class="sn-ic <?= $tone ?>"><i class="fa <?= $ic ?>"></i></div>
                    <div class="sn-body">
                        <div class="sn-title"><?= htmlspecialchars($it['title']) ?></div>
                        <?php if (!empty($it['text'])): ?>
                            <div class="sn-text"><?= htmlspecialchars(sn_short(strip_tags($it['text']), 110)) ?></div>
                        <?php endif; ?>
                        <div class="sn-meta">
                            <?php if (!empty($it['subject'])): ?>
                                <span><?= htmlspecialchars($it['subject']) ?></span> ·
                            <?php endif; ?>
                            <span><?= $it['kind'] === 'overdue' ? 'Overdue' : ($it['kind'] === 'due' ? 'Reminder' : sn_time_ago($it['date'])) ?></span>
                        </div>
                    </div>
                </a>
            <?php endforeach; ?>

            <?php if (!$snNeedsPassword && empty($snItems)): ?>
                <div class="sn-empty">
                    <i class="fa fa-bell-slash"></i>
                    <p>You're all caught up!</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if ($snNeedsPassword): ?>
    <!-- CHANGE PASSWORD POP-UP -->
    <div class="sn-modal" id="snPwModal" aria-hidden="true">
        <div class="sn-modal-box" role="dialog" aria-labelledby="snPwTitle">
            <div class="sn-modal-head">
                <h5 id="snPwTitle"><i class="fa fa-key"></i> Change your password</h5>
                <button type="button" class="sn-x" data-sn-close aria-label="Close">&times;</button>
            </div>
            <form id="snPwForm" autocomplete="off" novalidate>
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
                <label class="sn-show"><input type="checkbox" id="snShowPw"> Show passwords</label>
                <div class="sn-msg" id="snPwMsg"></div>
                <div class="sn-modal-foot">
                    <button type="button" class="sn-btn-light" data-sn-close>Later</button>
                    <button type="submit" class="sn-btn" id="snPwSave">Save password</button>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>

<style>
    .sn-wrap {
        position: relative;
        display: inline-flex;
    }

    /* Page styles like ".welcome-nav-acc button" must not reach the buttons inside the panel/pop-up */
    .sn-wrap .sn-panel button,
    .sn-modal button {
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

    .sn-wrap .sn-panel *,
    .sn-modal * {
        box-sizing: border-box;
    }

    .sn-wrap .sn-bell {
        position: relative;
        border: none;
        outline: none;
        font-size: 17px;
        background: transparent;
        color: var(--text-dim);
    }

    .sn-badge {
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
        font-weight: 700;
    }

    .sn-panel {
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

    .sn-wrap.sn-open .sn-panel {
        display: block;
    }

    .sn-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 14px 16px;
        border-bottom: 1px solid #f1f5f9;
        font-size: 15px;
        color: #111827;
    }

    .sn-head-count {
        font-size: 12px;
        font-weight: 600;
        color: #0077cc;
        background: rgba(0, 119, 204, .08);
        padding: 2px 10px;
        border-radius: 20px;
    }

    .sn-list {
        max-height: 400px;
        overflow-y: auto;
    }

    .sn-wrap .sn-panel .sn-item {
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

    .sn-wrap .sn-panel .sn-item:hover {
        background: #f8fafc;
    }

    .sn-wrap .sn-panel .sn-item.sn-unread {
        background: #f5faff;
    }

    .sn-wrap .sn-panel .sn-item.sn-unread:hover {
        background: #eef6ff;
    }

    .sn-item-pinned {
        background: #fff7f7 !important;
    }

    .sn-item-pinned:hover {
        background: #fff0f0 !important;
    }

    .sn-ic {
        flex-shrink: 0;
        width: 36px;
        height: 36px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 15px;
    }

    .sn-ic-blue {
        background: rgba(0, 119, 204, .1);
        color: #0077cc;
    }

    .sn-ic-purple {
        background: #ede9fe;
        color: #6d28d9;
    }

    .sn-ic-amber {
        background: #fef3c7;
        color: #b45309;
    }

    .sn-ic-red {
        background: #fee2e2;
        color: #dc2626;
    }

    .sn-body {
        min-width: 0;
        flex: 1;
    }

    .sn-title {
        font-size: 13.5px;
        font-weight: 600;
        color: #111827;
        line-height: 1.35;
    }

    .sn-text {
        font-size: 12.5px;
        color: #6b7280;
        margin-top: 2px;
        line-height: 1.4;
    }

    .sn-meta {
        font-size: 11.5px;
        color: #9ca3af;
        margin-top: 4px;
    }

    .sn-action {
        color: #dc2626;
        font-weight: 600;
    }

    .sn-empty {
        padding: 36px 16px;
        text-align: center;
        color: #9ca3af;
    }

    .sn-empty i {
        font-size: 22px;
    }

    .sn-empty p {
        margin: 8px 0 0;
        font-size: 13.5px;
    }

    .sn-modal {
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, .45);
        display: none;
        align-items: center;
        justify-content: center;
        z-index: 2000;
        padding: 16px;
    }

    .sn-modal.sn-show-modal {
        display: flex;
    }

    .sn-modal-box {
        background: #fff;
        border-radius: 16px;
        width: 100%;
        max-width: 420px;
        box-shadow: 0 20px 50px rgba(0, 0, 0, .2);
        text-align: left;
    }

    .sn-modal-head {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 16px 20px;
        border-bottom: 1px solid #eef0f3;
    }

    .sn-modal-head h5 {
        margin: 0;
        font-size: 14.5px;
        font-weight: 700;
        color: #111827;
    }

    .sn-modal-head h5 i {
        color: #0077cc;
        margin-right: 6px;
    }

    .sn-modal .sn-x {
        background: none;
        border: 0;
        border-radius: 8px;
        padding: 2px 6px;
        font-size: 24px;
        line-height: 1;
        color: #9ca3af;
        cursor: pointer;
    }

    #snPwForm {
        padding: 16px 20px 18px;
    }

    #snPwForm label {
        display: block;
        font-size: 13.5px;
        font-weight: 600;
        color: #374151;
        margin-bottom: 12px;
    }

    #snPwForm input[type=password],
    #snPwForm input[type=text] {
        display: block;
        width: 100%;
        margin-top: 5px;
        padding: 9px 12px;
        font-size: 14px;
        border: 1px solid #d1d5db;
        border-radius: 8px;
        outline: none;
    }

    #snPwForm input:focus {
        border-color: #0077cc;
        box-shadow: 0 0 0 3px rgba(0, 119, 204, .12);
    }

    #snPwForm small {
        font-weight: 500;
        color: #9ca3af;
        font-size: 12px;
    }

    #snPwForm .sn-show {
        font-weight: 500;
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .sn-msg {
        display: none;
        font-size: 13px;
        padding: 9px 12px;
        border-radius: 8px;
        margin-bottom: 12px;
    }

    .sn-msg.sn-err {
        display: block;
        background: #fef2f2;
        color: #b91c1c;
        border: 1px solid #fecaca;
    }

    .sn-msg.sn-ok {
        display: block;
        background: #f0fdf4;
        color: #15803d;
        border: 1px solid #bbf7d0;
    }

    .sn-modal-foot {
        display: flex;
        justify-content: space-between;
        gap: 10px;
    }

    .sn-modal .sn-btn,
    .sn-modal .sn-btn-light {
        border-radius: 50px;
        padding: 9px 20px;
        font-size: 14px;
        font-weight: 600;
        cursor: pointer;
    }

    .sn-modal .sn-btn {
        background: #0077cc;
        color: #fff;
        border: 0;
    }

    .sn-modal .sn-btn:disabled {
        opacity: .6;
        cursor: default;
    }

    .sn-modal .sn-btn-light {
        background: none;
        color: #6b7280;
        border: 1px solid #e4e7eb;
    }

    @media (max-width: 576px) {
        .sn-panel {
            position: fixed;
            top: 70px;
            left: 16px;
            right: 16px;
            width: auto;
        }
    }

    .sn-ic-green {
        background: #dcfce7;
        color: #15803d;
    }

    #snPwForm input.sn-invalid {
        border-color: #dc2626;
        box-shadow: 0 0 0 3px rgba(220, 38, 38, .12);
    }
</style>

<script>
    (function () {
        const API = '/learning_management/components/student_notifications_api.php';
        const wrap = document.getElementById('snWrap');
        const bell = document.getElementById('snBell');
        if (!wrap || !bell) return;

        function post(data, keepalive) {
            return fetch(API, {
                method: 'POST',
                body: new URLSearchParams(data),
                credentials: 'same-origin',
                keepalive: !!keepalive
            }).then(r => r.json());
        }

        // lowers the red badge and the "N new" label by one
        function dropCount() {
            const badge = document.getElementById('snBadge');
            const head = document.getElementById('snHeadCount');
            if (badge) {
                const n = (parseInt(badge.dataset.count, 10) || 0) - 1;
                if (n > 0) { badge.dataset.count = n; badge.textContent = n > 9 ? '9+' : n; }
                else badge.remove();
            }
            if (head) {
                const n = (parseInt(head.dataset.count, 10) || 0) - 1;
                if (n > 0) { head.dataset.count = n; head.textContent = n + ' new'; }
                else head.remove();
            }
        }

        bell.addEventListener('click', function (e) {
            e.stopPropagation();
            const open = wrap.classList.toggle('sn-open');
            bell.setAttribute('aria-expanded', open ? 'true' : 'false');
        });

        document.addEventListener('click', function (e) {
            if (!wrap.contains(e.target)) wrap.classList.remove('sn-open');
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') wrap.classList.remove('sn-open');
        });

        // ---- clicking a notification marks it as read and removes it ----
        function showEmptyIfNeeded() {
            const list = wrap.querySelector('.sn-list');
            if (list.querySelector('.sn-item')) return;
            list.insertAdjacentHTML('beforeend',
                '<div class="sn-empty"><i class="fa fa-bell-slash"></i><p>You\'re all caught up!</p></div>');
        }

        wrap.querySelectorAll('a.sn-item[data-key]').forEach(function (a) {
            a.addEventListener('click', function (e) {
                const key = a.dataset.key;
                if (!key) return;

                const href = a.href;
                const newTab = e.ctrlKey || e.metaKey || e.shiftKey || e.button === 1;
                if (!newTab) e.preventDefault();

                // remove only the notification that was clicked
                if (a.classList.contains('sn-unread')) dropCount();
                a.remove();
                showEmptyIfNeeded();

                // wait for the save to finish, then open the page
                const go = () => { if (!newTab) window.location.href = href; };
                post({ action: 'read', key: key }, true).then(go).catch(go);
            });
        });

        // ---- change password pop-up ----
        const modal = document.getElementById('snPwModal');
        const openPw = document.getElementById('snOpenPassword');
        if (!modal || !openPw) return;

        const form = document.getElementById('snPwForm');
        const msg = document.getElementById('snPwMsg');
        const save = document.getElementById('snPwSave');

        function showMsg(text, ok) {
            msg.textContent = text;
            msg.className = 'sn-msg ' + (ok ? 'sn-ok' : 'sn-err');
        }
        function openModal() {
            wrap.classList.remove('sn-open');
            form.reset();
            msg.className = 'sn-msg';
            modal.classList.add('sn-show-modal');
            modal.setAttribute('aria-hidden', 'false');
            setTimeout(() => form.current_password.focus(), 50);
        }
        function closeModal() {
            modal.classList.remove('sn-show-modal');
            modal.setAttribute('aria-hidden', 'true');
        }

        openPw.addEventListener('click', openModal);
        modal.querySelectorAll('[data-sn-close]').forEach(b => b.addEventListener('click', closeModal));
        modal.addEventListener('click', e => { if (e.target === modal) closeModal(); });

        document.getElementById('snShowPw').addEventListener('change', function () {
            form.querySelectorAll('input[name$="password"]').forEach(i => i.type = this.checked ? 'text' : 'password');
        });

        function markInvalid(input, text) {
            form.querySelectorAll('input').forEach(i => i.classList.remove('sn-invalid'));
            input.classList.add('sn-invalid');
            input.focus();
            showMsg(text, false);
        }

        // clear the red border and message once the user starts typing again
        form.querySelectorAll('input[type=password], input[type=text]').forEach(i => {
            i.addEventListener('input', () => {
                i.classList.remove('sn-invalid');
                msg.className = 'sn-msg';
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
                    dropCount();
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
        wrap.classList.remove('sn-open');
        form.reset();
        form.querySelectorAll('input[name$="password"]').forEach(i => i.type = 'password');
        msg.className = 'sn-msg';
        form.querySelectorAll('input').forEach(i => i.classList.remove('sn-invalid'));
        modal.classList.add('sn-show-modal');
        modal.setAttribute('aria-hidden', 'false');
        setTimeout(() => form.current_password.focus(), 50);
    }
</script>