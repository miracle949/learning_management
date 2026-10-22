<?php
/**
 * TEACHER PROFILE DROPDOWN — reusable component
 * Click the avatar -> profile card, change/remove photo, Reset password.
 *     <?php include("../components/teacher_profile_menu.php"); ?>
 */
if (defined('TP_MENU_LOADED')) {
    return;
}
define('TP_MENU_LOADED', true);
require_once "../app/models/Teacher.php";

$tpUserId = (int) ($_SESSION['user_id'] ?? 0);
$tpName = $_SESSION['name'] ?? 'Teacher';
$tpImage = '';
$tpEmail = '';
$tpClasses = 0;

if ($tpUserId && ($_SESSION['role'] ?? '') === 'teacher') {
    try {
        $tpModel = new Teacher();
        $tpModel->ensureProfileSchema();
        $p = $tpModel->getTeacherProfile($tpUserId);
        if ($p) {
            $tpName = $p['name'] ?: $tpName;
            $tpImage = (string) ($p['profile_image'] ?? '');
            $tpEmail = (string) ($p['email'] ?? '');
            $tpClasses = (int) ($p['class_count'] ?? 0);
        }
    } catch (\Throwable $e) {
    }
}
$tpInitial = strtoupper(function_exists('mb_substr') ? mb_substr(trim($tpName), 0, 1) : substr(trim($tpName), 0, 1));
?>

<div class="tp-wrap" id="tpWrap">
    <button type="button" class="tp-trigger" id="tpTrigger" aria-haspopup="true" aria-expanded="false"
        aria-label="Open profile menu">
        <span class="tp-av" data-tp-avatar>
            <?php if ($tpImage): ?>
                <img src="<?= htmlspecialchars($tpImage) ?>" alt="">
            <?php else: ?>
                <span class="tp-initial"><?= htmlspecialchars($tpInitial) ?></span>
            <?php endif; ?>
        </span>
    </button>

    <div class="tp-panel" id="tpPanel" role="menu">
        <div class="tp-head">
            <div class="tp-big">
                <span class="tp-av tp-av-lg" data-tp-avatar>
                    <?php if ($tpImage): ?>
                        <img src="<?= htmlspecialchars($tpImage) ?>" alt="">
                    <?php else: ?>
                        <span class="tp-initial"><?= htmlspecialchars($tpInitial) ?></span>
                    <?php endif; ?>
                </span>
                <button type="button" class="tp-cam" id="tpCam" title="Change profile photo">
                    <i class="fa fa-camera"></i>
                </button>
            </div>
            <div class="tp-name"><?= htmlspecialchars($tpName) ?></div>
            <div class="tp-sub">Teacher</div>
            <?php if ($tpEmail): ?>
                <div class="tp-sub"><?= htmlspecialchars($tpEmail) ?></div><?php endif; ?>
            <?php if ($tpClasses): ?>
                <div class="tp-sub"><?= $tpClasses ?> class<?= $tpClasses === 1 ? '' : 'es' ?> handled</div><?php endif; ?>
        </div>

        <div class="tp-status" id="tpStatus"></div>

        <div class="tp-list">
            <button type="button" class="tp-item" id="tpChange">
                <i class="fa fa-image"></i> Change profile photo
            </button>
            <button type="button" class="tp-item tp-danger" id="tpRemove" <?= $tpImage ? '' : 'style="display:none"' ?>>
                <i class="fa fa-trash"></i> Remove photo
            </button>
        </div>

        <div class="tp-foot">
            <button type="button" class="tp-item" id="tpResetBtn">
                <i class="fa fa-lock"></i> Reset password
            </button>
        </div>
    </div>

    <input type="file" id="tpFile" accept="image/png,image/jpeg,image/gif,image/webp" hidden>
</div>

<!-- RESET PASSWORD POP-UP -->
<div class="tp-modal" id="tpPwModal" aria-hidden="true">
    <div class="tp-modal-box" role="dialog" aria-labelledby="tpPwTitle">
        <div class="tp-modal-head">
            <h5 id="tpPwTitle"><i class="fa fa-lock"></i> Reset password</h5>
            <button type="button" class="tp-x" data-tp-close aria-label="Close">&times;</button>
        </div>
        <form id="tpPwForm" autocomplete="off" novalidate>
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
            <label class="tp-show"><input type="checkbox" id="tpShowPw"> Show passwords</label>
            <div class="tp-msg" id="tpPwMsg"></div>
            <div class="tp-modal-foot">
                <button type="button" class="tp-btn-light" data-tp-close>Cancel</button>
                <button type="submit" class="tp-btn" id="tpPwSave">Save password</button>
            </div>
        </form>
    </div>
</div>

<style>
    .tp-wrap {
        --tp-size: 44px;
        position: relative;
        display: inline-flex;
    }

    /* page styles must not reach the buttons inside the panel/pop-up */
    .tp-wrap button,
    .tp-modal button {
        margin: 0;
        box-shadow: none;
        font-family: inherit;
        line-height: 1.3;
    }

    .tp-wrap *,
    .tp-modal * {
        box-sizing: border-box;
    }

    .tp-wrap .tp-trigger {
        width: var(--tp-size);
        height: var(--tp-size);
        padding: 0;
        border: 0;
        border-radius: 50%;
        background: transparent;
        cursor: pointer;
        display: inline-flex;
    }

    .tp-av {
        width: 100%;
        height: 100%;
        border-radius: 50%;
        overflow: hidden;
        background: #0077cc;
        color: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 17px;
    }

    .tp-av img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }

    .tp-wrap .tp-trigger:focus-visible {
        outline: 3px solid rgba(0, 119, 204, .35);
        outline-offset: 2px;
    }

    .tp-panel {
        position: absolute;
        top: calc(100% + 10px);
        right: 0;
        width: 290px;
        max-width: calc(100vw - 32px);
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 14px;
        box-shadow: 0 12px 32px rgba(15, 23, 42, .14);
        z-index: 9999;
        display: none;
        overflow: hidden;
        text-align: left;
    }

    .tp-wrap.tp-open .tp-panel {
        display: block;
    }

    .tp-head {
        padding: 22px 16px 14px;
        text-align: center;
        border-bottom: 1px solid #f1f5f9;
    }

    .tp-big {
        position: relative;
        width: 84px;
        height: 84px;
        margin: 0 auto 10px;
    }

    .tp-av-lg {
        font-size: 32px;
    }

    .tp-wrap .tp-cam {
        position: absolute;
        right: -2px;
        bottom: -2px;
        width: 28px;
        height: 28px;
        padding: 0;
        border-radius: 50%;
        border: 2px solid #fff;
        background: #0077cc;
        color: #fff;
        font-size: 12px;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .tp-wrap .tp-cam:hover {
        background: #005fa3;
    }

    .tp-name {
        font-size: 15px;
        font-weight: 700;
        color: #111827;
    }

    .tp-sub {
        font-size: 12.5px;
        color: #6b7280;
        margin-top: 2px;
        word-break: break-all;
    }

    .tp-status {
        display: none;
        margin: 10px 12px 0;
        padding: 8px 12px;
        border-radius: 8px;
        font-size: 12.5px;
    }

    .tp-status.tp-err {
        display: block;
        background: #fef2f2;
        color: #b91c1c;
        border: 1px solid #fecaca;
    }

    .tp-status.tp-ok {
        display: block;
        background: #f0fdf4;
        color: #15803d;
        border: 1px solid #bbf7d0;
    }

    .tp-status.tp-info {
        display: block;
        background: #eff6ff;
        color: #1d4ed8;
        border: 1px solid #bfdbfe;
    }

    .tp-list {
        padding: 8px;
    }

    .tp-foot {
        padding: 8px;
        border-top: 1px solid #f1f5f9;
    }

    .tp-wrap .tp-item {
        width: 100%;
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 10px 12px;
        border: 0;
        border-radius: 8px;
        background: none;
        color: #374151;
        font-size: 13.5px;
        font-weight: 600;
        text-align: left;
        cursor: pointer;
    }

    .tp-wrap .tp-item i {
        width: 16px;
        text-align: center;
        color: #6b7280;
    }

    .tp-wrap .tp-item:hover {
        background: #f3f4f6;
    }

    .tp-wrap .tp-item.tp-danger,
    .tp-wrap .tp-item.tp-danger i {
        color: #dc2626;
    }

    /* pop-up */
    .tp-modal {
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, .45);
        display: none;
        align-items: center;
        justify-content: center;
        z-index: 99999;
        padding: 16px;
    }

    .tp-modal.tp-show-modal {
        display: flex;
    }

    .tp-modal-box {
        background: #fff;
        border-radius: 16px;
        width: 100%;
        max-width: 420px;
        box-shadow: 0 20px 50px rgba(0, 0, 0, .2);
        text-align: left;
        z-index: 99999;
    }

    .tp-modal-head {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 16px 20px;
        border-bottom: 1px solid #eef0f3;
    }

    .tp-modal-head h5 {
        margin: 0;
        font-size: 14.5px;
        font-weight: 700;
        color: #111827;
    }

    .tp-modal-head h5 i {
        color: #0077cc;
        margin-right: 6px;
    }

    .tp-modal .tp-x {
        background: none;
        border: 0;
        font-size: 24px;
        line-height: 1;
        color: #9ca3af;
        cursor: pointer;
        padding: 2px 6px;
    }

    #tpPwForm {
        padding: 16px 20px 18px;
    }

    #tpPwForm label {
        display: block;
        font-size: 13.5px;
        font-weight: 600;
        color: #374151;
        margin-bottom: 12px;
    }

    #tpPwForm input[type=password],
    #tpPwForm input[type=text] {
        display: block;
        width: 100%;
        margin-top: 5px;
        padding: 9px 12px;
        font-size: 14px;
        border: 1px solid #d1d5db;
        border-radius: 8px;
        outline: none;
    }

    #tpPwForm input:focus {
        border-color: #0077cc;
        box-shadow: 0 0 0 3px rgba(0, 119, 204, .12);
    }

    #tpPwForm small {
        font-weight: 500;
        color: #9ca3af;
        font-size: 12px;
    }

    #tpPwForm .tp-show {
        font-weight: 500;
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .tp-msg {
        display: none;
        font-size: 13px;
        padding: 9px 12px;
        border-radius: 8px;
        margin-bottom: 12px;
    }

    .tp-msg.tp-err {
        display: block;
        background: #fef2f2;
        color: #b91c1c;
        border: 1px solid #fecaca;
    }

    .tp-msg.tp-ok {
        display: block;
        background: #f0fdf4;
        color: #15803d;
        border: 1px solid #bbf7d0;
    }

    .tp-modal-foot {
        display: flex;
        justify-content: space-between;
        gap: 10px;
    }

    .tp-modal .tp-btn,
    .tp-modal .tp-btn-light {
        border-radius: 50px;
        padding: 9px 20px;
        font-size: 14px;
        font-weight: 600;
        cursor: pointer;
    }

    .tp-modal .tp-btn {
        background: #0077cc;
        color: #fff;
        border: 0;
    }

    .tp-modal .tp-btn:disabled {
        opacity: .6;
        cursor: default;
    }

    .tp-modal .tp-btn-light {
        background: none;
        color: #6b7280;
        border: 1px solid #e4e7eb;
    }

    #tpPwForm input.tp-invalid {
        border-color: #dc2626;
        box-shadow: 0 0 0 3px rgba(220, 38, 38, .12);
    }
</style>

<script>
    (function () {
        const wrap = document.getElementById('tpWrap');
        const trigger = document.getElementById('tpTrigger');
        if (!wrap || !trigger) return;

        const IMG_API = '/learning_management/public/?url=update_teacher_profile_image';
        const PW_API = '/learning_management/components/teacher_notifications_api.php'; // same endpoint the teacher bell uses
        const INITIAL = <?= json_encode($tpInitial) ?>;

        const fileInput = document.getElementById('tpFile');
        const removeBtn = document.getElementById('tpRemove');
        const statusBox = document.getElementById('tpStatus');

        /* ---------- open / close ---------- */
        trigger.addEventListener('click', function (e) {
            e.stopPropagation();
            const open = wrap.classList.toggle('tp-open');
            trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
            if (open) document.getElementById('tnWrap')?.classList.remove('tn-open'); // close the bell if it's open
        });
        document.addEventListener('click', e => { if (!wrap.contains(e.target)) wrap.classList.remove('tp-open'); });
        document.addEventListener('keydown', e => { if (e.key === 'Escape') wrap.classList.remove('tp-open'); });

        /* ---------- profile photo ---------- */
        function say(text, kind) {
            statusBox.textContent = text || '';
            statusBox.className = 'tp-status' + (text ? ' tp-' + kind : '');
        }

        // updates every avatar on the page (add data-tp-avatar to any other avatar, e.g. the sidebar)
        function setAvatars(url) {
            document.querySelectorAll('[data-tp-avatar]').forEach(el => {
                el.innerHTML = '';
                if (url) {
                    const img = document.createElement('img');
                    img.src = url; img.alt = '';
                    el.appendChild(img);
                } else {
                    const s = document.createElement('span');
                    s.className = 'tp-initial'; s.textContent = INITIAL;
                    el.appendChild(s);
                }
            });
            removeBtn.style.display = url ? '' : 'none';
        }

        function pick() { fileInput.click(); }
        document.getElementById('tpChange').addEventListener('click', pick);
        document.getElementById('tpCam').addEventListener('click', pick);

        fileInput.addEventListener('change', function () {
            const f = this.files[0];
            if (!f) return;
            if (!/^image\/(png|jpe?g|gif|webp)$/.test(f.type)) { say('Only JPG, PNG, GIF or WEBP images are allowed.', 'err'); this.value = ''; return; }
            if (f.size > 3 * 1024 * 1024) { say('Image must be 3 MB or smaller.', 'err'); this.value = ''; return; }

            const fd = new FormData();
            fd.append('action', 'upload');
            fd.append('profile_image', f);
            say('Uploading…', 'info');

            fetch(IMG_API, { method: 'POST', body: fd, credentials: 'same-origin' })
                .then(r => r.json())
                .then(d => {
                    if (d.ok) { setAvatars(d.url); say('Profile photo updated.', 'ok'); }
                    else say(d.msg || 'Could not upload the photo.', 'err');
                })
                .catch(() => say('Network error. Please try again.', 'err'))
                .finally(() => { fileInput.value = ''; });
        });

        removeBtn.addEventListener('click', function () {
            const fd = new FormData();
            fd.append('action', 'remove');
            fetch(IMG_API, { method: 'POST', body: fd, credentials: 'same-origin' })
                .then(r => r.json())
                .then(d => {
                    if (d.ok) { setAvatars(null); say('Profile photo removed.', 'ok'); }
                    else say(d.msg || 'Could not remove the photo.', 'err');
                })
                .catch(() => say('Network error. Please try again.', 'err'));
        });

        /* ---------- reset password ---------- */
        const modal = document.getElementById('tpPwModal');
        const form = document.getElementById('tpPwForm');
        const msg = document.getElementById('tpPwMsg');
        const save = document.getElementById('tpPwSave');

        // move the pop-up to <body> so no page element (like the ⋮ card buttons) can sit above it
        document.body.appendChild(modal);

        function showMsg(text, ok) { msg.textContent = text; msg.className = 'tp-msg ' + (ok ? 'tp-ok' : 'tp-err'); }
        function openModal() {
            wrap.classList.remove('tp-open');
            form.reset();
            form.querySelectorAll('input[name$="password"]').forEach(i => i.type = 'password');
            msg.className = 'tp-msg';
            modal.classList.add('tp-show-modal');
            modal.setAttribute('aria-hidden', 'false');
            setTimeout(() => form.current_password.focus(), 50);
        }
        function closeModal() {
            modal.classList.remove('tp-show-modal');
            modal.setAttribute('aria-hidden', 'true');
        }

        document.getElementById('tpResetBtn').addEventListener('click', openModal);
        modal.querySelectorAll('[data-tp-close]').forEach(b => b.addEventListener('click', closeModal));
        modal.addEventListener('click', e => { if (e.target === modal) closeModal(); });
        document.addEventListener('keydown', e => { if (e.key === 'Escape') closeModal(); });

        document.getElementById('tpShowPw').addEventListener('change', function () {
            form.querySelectorAll('input[name$="password"]').forEach(i => i.type = this.checked ? 'text' : 'password');
        });

        function markInvalid(input, text) {
            form.querySelectorAll('input').forEach(i => i.classList.remove('tp-invalid'));
            input.classList.add('tp-invalid');
            input.focus();
            showMsg(text, false);
        }

        // clear the red border and message once the user starts typing again
        form.querySelectorAll('input[type=password], input[type=text]').forEach(i => {
            i.addEventListener('input', () => {
                i.classList.remove('tp-invalid');
                msg.className = 'tp-msg';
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

            fetch(PW_API, { method: 'POST', body: new URLSearchParams(Object.fromEntries(fd)), credentials: 'same-origin' })
                .then(r => r.json())
                .then(data => {
                    save.disabled = false;
                    save.textContent = 'Save password';
                    if (data.success) {
                        showMsg(data.message || 'Your password has been changed.', true);
                        setTimeout(closeModal, 1400);
                    } else {
                        showMsg(data.message || 'Could not change the password.', false);
                    }
                })
                .catch(() => {
                    save.disabled = false;
                    save.textContent = 'Save password';
                    showMsg('Network error. Please try again.', false);
                });
        });
    })();

    function openModal() {
        wrap.classList.remove('tp-open');
        form.reset();
        form.querySelectorAll('input[name$="password"]').forEach(i => i.type = 'password');
        msg.className = 'tp-msg';
        modal.classList.add('tp-show-modal');
        modal.setAttribute('aria-hidden', 'false');
        setTimeout(() => form.current_password.focus(), 50);

        form.querySelectorAll('input').forEach(i => i.classList.remove('tp-invalid'));
    }
</script>