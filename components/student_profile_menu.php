<?php
/**
 * STUDENT PROFILE DROPDOWN — reusable component
 * Click the avatar -> profile card, change/remove photo, Reset password.
 *     <?php include("../components/student_profile_menu.php"); ?>
 */
if (defined('SP_MENU_LOADED')) {
    return;
}
define('SP_MENU_LOADED', true);
require_once "../app/models/Students.php";

$spUserId = (int) ($_SESSION['user_id'] ?? 0);
$spName = $_SESSION['name'] ?? 'Student';
$spImage = '';
$spLrn = '';
$spClass = '';

if ($spUserId && ($_SESSION['role'] ?? '') === 'student') {
    try {
        $spModel = new Students();
        $spModel->ensureProfileSchema();
        $p = $spModel->getStudentProfile($spUserId);
        if ($p) {
            $spName = $p['name'] ?: $spName;
            $spImage = (string) ($p['profile_image'] ?? '');
            $spLrn = (string) ($p['student_LRN'] ?? '');
            $spClass = trim(($p['grade_level'] ?? '') . ' ' . ($p['section_name'] ?? ''));
        }
    } catch (\Throwable $e) {
    }
}
$spInitial = strtoupper(function_exists('mb_substr') ? mb_substr(trim($spName), 0, 1) : substr(trim($spName), 0, 1));
?>

<div class="sp-wrap" id="spWrap">
    <button type="button" class="sp-trigger" id="spTrigger" aria-haspopup="true" aria-expanded="false"
        aria-label="Open profile menu">
        <span class="sp-av" data-sp-avatar>
            <?php if ($spImage): ?>
                <img src="<?= htmlspecialchars($spImage) ?>" alt="">
            <?php else: ?>
                <span class="sp-initial"><?= htmlspecialchars($spInitial) ?></span>
            <?php endif; ?>
        </span>
    </button>

    <div class="sp-panel" id="spPanel" role="menu">
        <div class="sp-head">
            <div class="sp-big">
                <span class="sp-av sp-av-lg" data-sp-avatar>
                    <?php if ($spImage): ?>
                        <img src="<?= htmlspecialchars($spImage) ?>" alt="">
                    <?php else: ?>
                        <span class="sp-initial"><?= htmlspecialchars($spInitial) ?></span>
                    <?php endif; ?>
                </span>
                <button type="button" class="sp-cam" id="spCam" title="Change profile photo">
                    <i class="fa fa-camera"></i>
                </button>
            </div>
            <div class="sp-name"><?= htmlspecialchars($spName) ?></div>
            <?php if ($spLrn): ?>
                <div class="sp-sub">LRN: <?= htmlspecialchars($spLrn) ?></div><?php endif; ?>
            <?php if ($spClass): ?>
                <div class="sp-sub"><?= htmlspecialchars($spClass) ?></div><?php endif; ?>
        </div>

        <div class="sp-status" id="spStatus"></div>

        <div class="sp-list">
            <button type="button" class="sp-item" id="spChange">
                <i class="fa fa-image"></i> Change profile photo
            </button>
            <button type="button" class="sp-item sp-danger" id="spRemove" <?= $spImage ? '' : 'style="display:none"' ?>>
                <i class="fa fa-trash"></i> Remove photo
            </button>
        </div>

        <div class="sp-foot">
            <button type="button" class="sp-item" id="spResetBtn">
                <i class="fa fa-lock"></i> Reset password
            </button>
        </div>
    </div>

    <input type="file" id="spFile" accept="image/png,image/jpeg,image/gif,image/webp" hidden>
</div>

<!-- RESET PASSWORD POP-UP -->
<div class="sp-modal" id="spPwModal" aria-hidden="true">
    <div class="sp-modal-box" role="dialog" aria-labelledby="spPwTitle">
        <div class="sp-modal-head">
            <h5 id="spPwTitle"><i class="fa fa-lock"></i> Reset password</h5>
            <button type="button" class="sp-x" data-sp-close aria-label="Close">&times;</button>
        </div>
        <form id="spPwForm" autocomplete="off" novalidate>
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
            <label class="sp-show"><input type="checkbox" id="spShowPw"> Show passwords</label>
            <div class="sp-msg" id="spPwMsg"></div>
            <div class="sp-modal-foot">
                <button type="button" class="sp-btn-light" data-sp-close>Cancel</button>
                <button type="submit" class="sp-btn" id="spPwSave">Save password</button>
            </div>
        </form>
    </div>
</div>

<style>
    .sp-wrap {
        --sp-size: 44px;
        position: relative;
        display: inline-flex;
    }

    /* page styles must not reach the buttons inside the panel/pop-up */
    .sp-wrap button,
    .sp-modal button {
        margin: 0;
        box-shadow: none;
        font-family: inherit;
        line-height: 1.3;
    }

    .sp-wrap *,
    .sp-modal * {
        box-sizing: border-box;
    }

    .sp-wrap .sp-trigger {
        width: var(--sp-size);
        height: var(--sp-size);
        padding: 0;
        border: 0;
        border-radius: 50%;
        background: transparent;
        cursor: pointer;
        display: inline-flex;
    }

    .sp-av {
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

    .sp-av img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }

    .sp-wrap .sp-trigger:focus-visible {
        outline: 3px solid rgba(0, 119, 204, .35);
        outline-offset: 2px;
    }

    .sp-panel {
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

    .sp-wrap.sp-open .sp-panel {
        display: block;
    }

    .sp-head {
        padding: 22px 16px 14px;
        text-align: center;
        border-bottom: 1px solid #f1f5f9;
    }

    .sp-big {
        position: relative;
        width: 84px;
        height: 84px;
        margin: 0 auto 10px;
    }

    .sp-av-lg {
        font-size: 32px;
    }

    .sp-wrap .sp-cam {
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

    .sp-wrap .sp-cam:hover {
        background: #005fa3;
    }

    .sp-name {
        font-size: 15px;
        font-weight: 700;
        color: #111827;
    }

    .sp-sub {
        font-size: 12.5px;
        color: #6b7280;
        margin-top: 2px;
    }

    .sp-status {
        display: none;
        margin: 10px 12px 0;
        padding: 8px 12px;
        border-radius: 8px;
        font-size: 12.5px;
    }

    .sp-status.sp-err {
        display: block;
        background: #fef2f2;
        color: #b91c1c;
        border: 1px solid #fecaca;
    }

    .sp-status.sp-ok {
        display: block;
        background: #f0fdf4;
        color: #15803d;
        border: 1px solid #bbf7d0;
    }

    .sp-status.sp-info {
        display: block;
        background: #eff6ff;
        color: #1d4ed8;
        border: 1px solid #bfdbfe;
    }

    .sp-list {
        padding: 8px;
    }

    .sp-foot {
        padding: 8px;
        border-top: 1px solid #f1f5f9;
    }

    .sp-wrap .sp-item {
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

    .sp-wrap .sp-item i {
        width: 16px;
        text-align: center;
        color: #6b7280;
    }

    .sp-wrap .sp-item:hover {
        background: #f3f4f6;
    }

    .sp-wrap .sp-item.sp-danger,
    .sp-wrap .sp-item.sp-danger i {
        color: #dc2626;
    }

    /* pop-up */
    .sp-modal {
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, .45);
        display: none;
        align-items: center;
        justify-content: center;
        z-index: 2000;
        padding: 16px;
    }

    .sp-modal.sp-show-modal {
        display: flex;
    }

    .sp-modal-box {
        background: #fff;
        border-radius: 16px;
        width: 100%;
        max-width: 420px;
        box-shadow: 0 20px 50px rgba(0, 0, 0, .2);
        text-align: left;
    }

    .sp-modal-head {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 16px 20px;
        border-bottom: 1px solid #eef0f3;
    }

    .sp-modal-head h5 {
        margin: 0;
        font-size: 14.5px;
        font-weight: 700;
        color: #111827;
    }

    .sp-modal-head h5 i {
        color: #0077cc;
        margin-right: 6px;
    }

    .sp-modal .sp-x {
        background: none;
        border: 0;
        font-size: 24px;
        line-height: 1;
        color: #9ca3af;
        cursor: pointer;
        padding: 2px 6px;
    }

    #spPwForm {
        padding: 16px 20px 18px;
    }

    #spPwForm label {
        display: block;
        font-size: 13.5px;
        font-weight: 600;
        color: #374151;
        margin-bottom: 12px;
    }

    #spPwForm input[type=password],
    #spPwForm input[type=text] {
        display: block;
        width: 100%;
        margin-top: 5px;
        padding: 9px 12px;
        font-size: 14px;
        border: 1px solid #d1d5db;
        border-radius: 8px;
        outline: none;
    }

    #spPwForm input:focus {
        border-color: #0077cc;
        box-shadow: 0 0 0 3px rgba(0, 119, 204, .12);
    }

    #spPwForm small {
        font-weight: 500;
        color: #9ca3af;
        font-size: 12px;
    }

    #spPwForm .sp-show {
        font-weight: 500;
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .sp-msg {
        display: none;
        font-size: 13px;
        padding: 9px 12px;
        border-radius: 8px;
        margin-bottom: 12px;
    }

    .sp-msg.sp-err {
        display: block;
        background: #fef2f2;
        color: #b91c1c;
        border: 1px solid #fecaca;
    }

    .sp-msg.sp-ok {
        display: block;
        background: #f0fdf4;
        color: #15803d;
        border: 1px solid #bbf7d0;
    }

    .sp-modal-foot {
        display: flex;
        justify-content: space-between;
        gap: 10px;
    }

    .sp-modal .sp-btn,
    .sp-modal .sp-btn-light {
        border-radius: 50px;
        padding: 9px 20px;
        font-size: 14px;
        font-weight: 600;
        cursor: pointer;
    }

    .sp-modal .sp-btn {
        background: #0077cc;
        color: #fff;
        border: 0;
    }

    .sp-modal .sp-btn:disabled {
        opacity: .6;
        cursor: default;
    }

    .sp-modal .sp-btn-light {
        background: none;
        color: #6b7280;
        border: 1px solid #e4e7eb;
    }

    #spPwForm input.sp-invalid {
        border-color: #dc2626;
        box-shadow: 0 0 0 3px rgba(220, 38, 38, .12);
    }
</style>

<script>
    (function () {
        const wrap = document.getElementById('spWrap');
        const trigger = document.getElementById('spTrigger');
        if (!wrap || !trigger) return;

        const IMG_API = '/learning_management/public/?url=update_profile_image';
        const PW_API = '/learning_management/components/student_notifications_api.php'; // same endpoint the bell uses
        const INITIAL = <?= json_encode($spInitial) ?>;

        const fileInput = document.getElementById('spFile');
        const removeBtn = document.getElementById('spRemove');
        const statusBox = document.getElementById('spStatus');

        /* ---------- open / close ---------- */
        trigger.addEventListener('click', function (e) {
            e.stopPropagation();
            const open = wrap.classList.toggle('sp-open');
            trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
            if (open) document.getElementById('snWrap')?.classList.remove('sn-open'); // close the bell
        });
        document.addEventListener('click', e => { if (!wrap.contains(e.target)) wrap.classList.remove('sp-open'); });
        document.addEventListener('keydown', e => { if (e.key === 'Escape') wrap.classList.remove('sp-open'); });

        /* ---------- profile photo ---------- */
        function say(text, kind) {
            statusBox.textContent = text || '';
            statusBox.className = 'sp-status' + (text ? ' sp-' + kind : '');
        }

        // updates every avatar on the page (add data-sp-avatar to any other avatar, e.g. the sidebar)
        function setAvatars(url) {
            document.querySelectorAll('[data-sp-avatar]').forEach(el => {
                el.innerHTML = '';
                if (url) {
                    const img = document.createElement('img');
                    img.src = url; img.alt = '';
                    el.appendChild(img);
                } else {
                    const s = document.createElement('span');
                    s.className = 'sp-initial'; s.textContent = INITIAL;
                    el.appendChild(s);
                }
            });
            removeBtn.style.display = url ? '' : 'none';
        }

        function pick() { fileInput.click(); }
        document.getElementById('spChange').addEventListener('click', pick);
        document.getElementById('spCam').addEventListener('click', pick);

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
        const modal = document.getElementById('spPwModal');
        const form = document.getElementById('spPwForm');
        const msg = document.getElementById('spPwMsg');
        const save = document.getElementById('spPwSave');

        function showMsg(text, ok) { msg.textContent = text; msg.className = 'sp-msg ' + (ok ? 'sp-ok' : 'sp-err'); }
        function openModal() {
            wrap.classList.remove('sp-open');
            form.reset();
            form.querySelectorAll('input[name$="password"]').forEach(i => i.type = 'password');
            msg.className = 'sp-msg';
            modal.classList.add('sp-show-modal');
            modal.setAttribute('aria-hidden', 'false');
            setTimeout(() => form.current_password.focus(), 50);

            form.querySelectorAll('input').forEach(i => i.classList.remove('sp-invalid'));
        }

        function closeModal() {
            modal.classList.remove('sp-show-modal');
            modal.setAttribute('aria-hidden', 'true');
        }

        document.getElementById('spResetBtn').addEventListener('click', openModal);
        modal.querySelectorAll('[data-sp-close]').forEach(b => b.addEventListener('click', closeModal));
        modal.addEventListener('click', e => { if (e.target === modal) closeModal(); });
        document.addEventListener('keydown', e => { if (e.key === 'Escape') closeModal(); });

        document.getElementById('spShowPw').addEventListener('change', function () {
            form.querySelectorAll('input[name$="password"]').forEach(i => i.type = this.checked ? 'text' : 'password');
        });

        function markInvalid(input, text) {
            form.querySelectorAll('input').forEach(i => i.classList.remove('sp-invalid'));
            input.classList.add('sp-invalid');
            input.focus();
            showMsg(text, false);
        }

        // clear the red border and message once the user starts typing again
        form.querySelectorAll('input[type=password], input[type=text]').forEach(i => {
            i.addEventListener('input', () => {
                i.classList.remove('sp-invalid');
                msg.className = 'sp-msg';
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
</script>