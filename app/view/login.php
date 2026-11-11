<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <link rel="stylesheet" href="../css_folder/login.css">

    <!-- bootstrap link -->
    <link rel="stylesheet" href="../bootstrap_folder/css/bootstrap.min.css">

    <!-- font awesome cdn link -->
    <link rel="stylesheet" href="../font-awesome-icon/css/all.min.css">

    <!-- Sign-in button loading animation -->
    <style>
        .submit .btn-loading {
            display: none;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .submit.is-loading .btn-label {
            display: none;
        }

        .submit.is-loading .btn-loading {
            display: inline-flex;
        }

        .submit.is-loading {
            cursor: wait;
            opacity: 0.9;
            pointer-events: none;
        }

        .btn-spinner {
            width: 18px;
            height: 18px;
            border: 2.5px solid rgba(255, 255, 255, 0.35);
            border-top-color: #ffffff;
            border-radius: 50%;
            animation: btn-spin 0.7s linear infinite;
        }

        .btn-dots span {
            animation: btn-blink 1.4s infinite both;
        }

        .btn-dots span:nth-child(2) {
            animation-delay: 0.2s;
        }

        .btn-dots span:nth-child(3) {
            animation-delay: 0.4s;
        }

        @keyframes btn-spin {
            to {
                transform: rotate(360deg);
            }
        }

        @keyframes btn-blink {

            0%,
            80%,
            100% {
                opacity: 0;
            }

            40% {
                opacity: 1;
            }
        }
    </style>
</head>

<body>

    <div class="container-fluid p-0">

        <main>

            <?php $isSuper = (($_POST['login_as'] ?? '') === 'superadmin'); ?>
            <div class="main-sub-form-parent<?= $isSuper ? ' single-login' : '' ?>" id="login-card">
                <div class="main-image-form">
                    <div class="carousel-slide slide-1">
                        <img src="../images/login2.jpg" alt="">
                    </div>

                    <div class="carousel-slide slide-2">
                        <img src="../images/login5.jpg" alt="">
                    </div>

                    <div class="carousel-slide slide-3">
                        <img src="../images/login9.jpg" alt="">
                    </div>

                    <div class="wave-bottom">
                        <svg viewBox="0 0 500 150" preserveAspectRatio="none">
                            <path
                                d="M0,40 C60,10 120,70 180,40 C240,10 300,70 360,40 C420,10 460,60 500,40 L500,150 L0,150 Z"
                                fill="#ffffff"></path>
                        </svg>
                    </div>

                    <div class="main-image-text">
                        <div class="main-image-logo">
                            <a href="/learning_management/public/?url=landingpage">
                                <img src="../images/logo2.png" alt="">
                                <h3>SHS Strand</h3>
                            </a>
                        </div>
                        <div class="main-image-tag">Learning Management System</div>
                        <h1>Unlock your learning potential with one login.</h1>
                    </div>
                </div>

                <div class="main-parent-form">
                    <form action="?url=login" method="post" id="login-form">
                        <input type="hidden" name="login_as" id="login-as" value="<?= $isSuper ? 'superadmin' : '' ?>">

                        <div class="card-logo">
                            <a href="/learning_management/public/?url=landingpage">
                                <img src="../images/logo1.png" alt="SHS Strand logo">
                                <h3>SHS Strand</h3>
                            </a>
                        </div>

                        <h2 style="font-weight: bold;">Hi, Welcome <span id="back-toggle" class="back-toggle"
                                role="button" tabindex="0">Back</span>!</h2>
                        <span class="admin-badge" id="admin-badge"><i class="fa-solid fa-user-shield"></i> Super Admin
                            Login</span>

                        <p>Unlock a world of learning with just one click. Log in to get
                            started and access your account.</p>

                        <?php if (!empty($error)): ?>
                            <div id="login-error" class="alert alert-danger d-flex align-items-center gap-2 mb-3"
                                style="border-radius: 12px; padding: 10px 15px" role="alert">
                                <i class="fa-solid fa-circle-exclamation"></i>
                                <span style="font-size: 14px;"><?= htmlspecialchars($error) ?></span>
                            </div>
                        <?php endif; ?>

                        <div class="form-input form-input1">
                            <label>LRN or Email Address</label>
                            <input type="text" name="identifier" id="identifier-input"
                                value="<?= htmlspecialchars($_POST['identifier'] ?? '') ?>"
                                placeholder="Enter your LRN or email address" autocomplete="username" required>
                        </div>

                        <div class="form-input form-input2" style="position: relative;">
                            <label>Password</label>
                            <input type="password" id="login-password" name="password" placeholder="Enter your password"
                                style="padding-right: 40px;" required>
                            <span onclick="toggleLoginPassword()"
                                style="position: absolute; right: 12px; top: 75%; transform: translateY(-50%); cursor: pointer; color: #888;">
                                <i class="fa fa-eye" id="eye-login"></i>
                            </span>
                        </div>

                        <button type="submit" id="submit-btn" class="submit">
                            <span class="btn-label">Sign In</span>
                            <span class="btn-loading" aria-hidden="true">
                                <span class="btn-spinner"></span>
                                <span>Signing in<span
                                        class="btn-dots"><span>.</span><span>.</span><span>.</span></span></span>
                            </span>
                        </button>

                        <div class="need-help">
                            <p>
                                Forgot your password?
                                <b><a href="#" id="forgot-link" class="forgot-link">Reset it here</a></b>
                            </p>
                        </div>
                    </form>
                </div>
            </div>
        </main>

        <!-- Forgot password popup -->
        <div class="fp-overlay" id="fp-overlay" aria-hidden="true">
            <div class="fp-box" role="dialog" aria-labelledby="fp-title">
                <button type="button" class="fp-close" id="fp-close" aria-label="Close">&times;</button>

                <div class="fp-error" id="fp-error" style="display:none;"></div>

                <!-- Step 1: email -->
                <div id="fp-step-email">
                    <h3 id="fp-title">Forgot Password</h3>
                    <p class="fp-sub">Enter your email address. We will send a 6-digit code to it.</p>
                    <label for="fp-email">Email Address</label>
                    <input type="email" id="fp-email" placeholder="Enter your email address" autocomplete="email">
                    <button type="button" class="fp-submit" id="fp-send">Send Code</button>
                </div>

                <!-- Step 2: code -->
                <div id="fp-step-code" style="display:none;">
                    <h3>Enter the Code</h3>
                    <p class="fp-sub">If <b id="fp-sent-to"></b> is registered, we sent a 6-digit code to it. It expires
                        in 10 minutes.</p>
                    <label for="fp-code">6-digit code</label>
                    <input type="text" id="fp-code" placeholder="000000" inputmode="numeric" maxlength="6"
                        autocomplete="one-time-code" style="letter-spacing:6px; text-align:center; font-size:20px;">
                    <button type="button" class="fp-submit" id="fp-verify">Verify Code</button>
                    <button type="button" id="fp-resend"
                        style="background:none;border:none;color:#0077cc;font-weight:600;margin-top:10px;width:100%;cursor:pointer;">Resend
                        code</button>
                </div>

                <!-- Step 3: new password -->
                <div id="fp-step-pass" style="display:none;">
                    <h3>New Password</h3>
                    <p class="fp-sub">Choose a new password (at least 8 characters).</p>
                    <label for="fp-new">New password</label>
                    <input type="password" id="fp-new" placeholder="Enter new password" autocomplete="new-password">
                    <label for="fp-confirm" style="margin-top:10px;display:block;">Confirm new password</label>
                    <input type="password" id="fp-confirm" placeholder="Confirm new password"
                        autocomplete="new-password">
                    <button type="button" class="fp-submit" id="fp-reset">Change Password</button>
                </div>

                <!-- Step 4: done -->
                <div id="fp-step-done" style="display:none; text-align:center;">
                    <div class="fp-check"><i class="fa-solid fa-circle-check"></i></div>
                    <h3>Password Changed</h3>
                    <p class="fp-sub">Your password was changed. You can now log in with your new password.</p>
                    <button type="button" class="fp-submit" id="fp-done-btn">Back to Login</button>
                </div>
            </div>
        </div>

    </div>

    <script>
        const identifierInput = document.getElementById('identifier-input');
        const passwordInput = document.getElementById('login-password');
        const loginForm = document.getElementById('login-form');
        const submitBtn = document.getElementById('submit-btn');
        const loginError = document.getElementById('login-error');

        function toggleLoginPassword() {
            const icon = document.getElementById('eye-login');
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                icon.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                icon.classList.replace('fa-eye-slash', 'fa-eye');
            }
        }

        // Hide the error as soon as the user starts typing again
        [identifierInput, passwordInput].forEach(function (el) {
            el.addEventListener('input', function () {
                if (loginError) loginError.remove();
            });
        });

        // ---- Secret toggle: click "Back" for single (super admin) login ----
        const loginCard = document.getElementById('login-card');
        const loginAs = document.getElementById('login-as');
        const backToggle = document.getElementById('back-toggle');

        function toggleSuperLogin() {
            const on = loginCard.classList.toggle('single-login');
            loginAs.value = on ? 'superadmin' : '';
            identifierInput.focus();
        }
        backToggle.addEventListener('click', toggleSuperLogin);
        backToggle.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); toggleSuperLogin(); }
        });

        // ---- Sign-in loading animation ----
        function setLoading(isLoading) {
            submitBtn.classList.toggle('is-loading', isLoading);
            submitBtn.setAttribute('aria-busy', isLoading ? 'true' : 'false');
        }

        const LOGIN_DELAY_MS = 1500;

        try { sessionStorage.removeItem('showLoginLoader'); } catch (err) { }

        loginForm.addEventListener('submit', function (e) {
            e.preventDefault();
            if (submitBtn.classList.contains('is-loading')) return;

            setLoading(true);
            try { sessionStorage.setItem('showLoginLoader', '1'); } catch (err) { }

            setTimeout(function () {
                HTMLFormElement.prototype.submit.call(loginForm);
            }, LOGIN_DELAY_MS);
        });

        window.addEventListener('pageshow', function () {
            setLoading(false);
        });

        // ---- Forgot password popup (email + code) ----
        const fpOverlay = document.getElementById('fp-overlay');
        const fpError = document.getElementById('fp-error');
        const fpEmail = document.getElementById('fp-email');
        const fpCode = document.getElementById('fp-code');
        const fpNew = document.getElementById('fp-new');
        const fpConfirm = document.getElementById('fp-confirm');
        const fpSendBtn = document.getElementById('fp-send');
        const fpVerifyBtn = document.getElementById('fp-verify');
        const fpResetBtn = document.getElementById('fp-reset');
        const fpResendBtn = document.getElementById('fp-resend');
        const fpSteps = {
            email: document.getElementById('fp-step-email'),
            code: document.getElementById('fp-step-code'),
            pass: document.getElementById('fp-step-pass'),
            done: document.getElementById('fp-step-done')
        };
        let fpTimer = null;

        function fpShowStep(name) {
            Object.keys(fpSteps).forEach(k => fpSteps[k].style.display = (k === name ? '' : 'none'));
            fpError.style.display = 'none';
        }

        function fpShowError(msg) {
            fpError.textContent = msg;
            fpError.style.display = 'block';
        }

        function fpPost(data) {
            const fd = new FormData();
            Object.keys(data).forEach(k => fd.append(k, data[k]));
            return fetch('?url=request_password_reset', { method: 'POST', body: fd })
                .then(r => r.text())
                .then(t => {
                    try { return JSON.parse(t); }
                    catch (e) { console.error('Server replied:', t); throw e; }
                });
        }

        function fpRun(btn, busyText, work) {
            const label = btn.textContent;
            btn.disabled = true;
            btn.textContent = busyText;
            work()
                .catch(() => fpShowError('Could not connect. Please try again.'))
                .finally(() => { btn.disabled = false; btn.textContent = label; });
        }

        function fpStartResendTimer() {
            let left = 60;
            clearInterval(fpTimer);
            fpResendBtn.disabled = true;
            fpResendBtn.textContent = 'Resend code in ' + left + 's';
            fpTimer = setInterval(function () {
                left--;
                if (left <= 0) {
                    clearInterval(fpTimer);
                    fpResendBtn.disabled = false;
                    fpResendBtn.textContent = 'Resend code';
                    return;
                }
                fpResendBtn.textContent = 'Resend code in ' + left + 's';
            }, 1000);
        }

        function openForgot() {
            clearInterval(fpTimer);
            fpEmail.value = identifierInput.value.indexOf('@') > -1 ? identifierInput.value.trim() : '';
            fpCode.value = '';
            fpNew.value = '';
            fpConfirm.value = '';
            fpShowStep('email');
            fpOverlay.classList.add('open');
            fpOverlay.setAttribute('aria-hidden', 'false');
            setTimeout(() => fpEmail.focus(), 50);
        }

        function closeForgot() {
            fpOverlay.classList.remove('open');
            fpOverlay.setAttribute('aria-hidden', 'true');
        }

        // btn = the "Send Code" button, or null when called from "Resend code"
        function fpSendCode(btn) {
            fpError.style.display = 'none';
            const email = fpEmail.value.trim();

            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                fpShowError('Please enter a valid email address.');
                if (!btn) fpResendBtn.disabled = false;
                return;
            }

            if (btn) { btn.disabled = true; btn.textContent = 'Sending...'; }

            fpPost({ action: 'send', email: email })
                .then(data => {
                    if (!data.success) {
                        fpShowError(data.message || 'Something went wrong. Please try again.');
                        if (!btn) fpResendBtn.disabled = false;
                        return;
                    }
                    document.getElementById('fp-sent-to').textContent = email;
                    fpCode.value = '';
                    fpShowStep('code');
                    fpStartResendTimer();
                    setTimeout(() => fpCode.focus(), 50);
                })
                .catch(() => {
                    fpShowError('Could not connect. Please try again.');
                    if (!btn) fpResendBtn.disabled = false;
                })
                .finally(() => {
                    if (btn) { btn.disabled = false; btn.textContent = 'Send Code'; }
                });
        }

        fpCode.addEventListener('input', function () {
            this.value = this.value.replace(/\D/g, '').slice(0, 6);
        });

        document.getElementById('forgot-link').addEventListener('click', function (e) {
            e.preventDefault();
            openForgot();
        });
        document.getElementById('fp-close').addEventListener('click', closeForgot);
        fpOverlay.addEventListener('click', function (e) {
            if (e.target === fpOverlay) closeForgot();
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') closeForgot();
        });

        [[fpEmail, fpSendBtn], [fpCode, fpVerifyBtn], [fpConfirm, fpResetBtn]].forEach(function (pair) {
            pair[0].addEventListener('keydown', function (e) {
                if (e.key === 'Enter') { e.preventDefault(); pair[1].click(); }
            });
        });

        // Step 1 -> send code
        fpSendBtn.addEventListener('click', function () { fpSendCode(fpSendBtn); });

        // Resend
        fpResendBtn.addEventListener('click', function () {
            fpResendBtn.disabled = true;
            fpSendCode(null);
        });

        // Step 2 -> verify code
        fpVerifyBtn.addEventListener('click', function () {
            fpError.style.display = 'none';
            if (!/^\d{6}$/.test(fpCode.value)) {
                fpShowError('Please enter the 6-digit code.');
                return;
            }
            fpRun(fpVerifyBtn, 'Checking...', () =>
                fpPost({ action: 'verify', email: fpEmail.value.trim(), code: fpCode.value }).then(data => {
                    if (!data.success) {
                        fpShowError(data.message || 'That code is wrong or expired.');
                        return;
                    }
                    fpShowStep('pass');
                    setTimeout(() => fpNew.focus(), 50);
                })
            );
        });

        // Step 3 -> change password
        fpResetBtn.addEventListener('click', function () {
            fpError.style.display = 'none';
            if (fpNew.value.length < 8) {
                fpShowError('Your new password needs at least 8 characters.');
                return;
            }
            if (fpNew.value !== fpConfirm.value) {
                fpShowError('The new passwords do not match.');
                return;
            }
            fpRun(fpResetBtn, 'Saving...', () =>
                fpPost({
                    action: 'reset',
                    email: fpEmail.value.trim(),
                    code: fpCode.value,
                    password: fpNew.value,
                    confirm: fpConfirm.value
                }).then(data => {
                    if (!data.success) {
                        fpShowError(data.message || 'Something went wrong. Please try again.');
                        return;
                    }
                    clearInterval(fpTimer);
                    fpShowStep('done');
                })
            );
        });

        // Step 4 -> back to login with the email filled in
        document.getElementById('fp-done-btn').addEventListener('click', function () {
            identifierInput.value = fpEmail.value.trim();
            passwordInput.value = '';
            closeForgot();
            passwordInput.focus();
        });
    </script>

    <!-- bootstrap link javascript -->
    <script defer src="../bootstrap_folder/js/bootstrap.bundle.min.js"></script>
</body>

</html>