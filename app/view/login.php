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

            <div class="main-sub-form-parent">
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

                        <!-- Tracks which form is active: "student" or "staff".
                             The controller reads this to decide loginByLRN() vs loginByIdentifier(). -->
                        <input type="hidden" name="login_type" id="login_type"
                            value="<?= (($_POST['login_type'] ?? 'student') === 'staff') ? 'staff' : 'student' ?>">

                        <div class="login-tabs" role="tablist">
                            <a href="#" id="tab-student" class="login-tab active" role="tab">Student</a>
                            <!-- <a href="#" id="tab-staff" class="login-tab" role="tab">Teacher / Admin</a> -->

                            <a href="#" id="tab-staff" class="login-tab" role="tab">Teacher</a>
                        </div>

                        <!-- <div class="card-logo">
                            <a href="/learning_management/public/?url=landingpage">
                                <img src="../images/logo1.png" alt="">
                                <h3>SHS Strand</h3>
                            </a>
                        </div> -->

                        <h2>
                            <span id="login-heading-student" style="font-weight: bold;">Hi, Welcome Back!</span>
                            <span id="login-heading-staff" style="display: none; font-weight: bold;">Teacher
                                Login</span>
                        </h2>

                        <p id="login-subtext-student">Unlock a world of learning with just one click. Log in to get
                            started and access your account.
                        </p>
                        <p id="login-subtext-staff" style="display: none;">
                            For Teachers
                        </p>

                        <!-- <p id="login-subtext-staff" style="display: none;">
                            For Teachers, Admins, and Super Admins.
                        </p> -->

                        <?php if (!empty($error)): ?>
                            <div id="login-error" class="alert alert-danger d-flex align-items-center gap-2 mb-3"
                                style="border-radius: 12px; padding: 10px 15px" role="alert">
                                <i class="fa-solid fa-circle-exclamation"></i>
                                <span style="font-size: 14px;"><?= htmlspecialchars($error) ?></span>
                            </div>
                        <?php endif; ?>

                        <!-- Student field: LRN -->
                        <div class="form-input form-input1" id="field-lrn">
                            <label>Learner Reference Number (LRN)</label>
                            <input type="text" name="lrn" id="lrn-input"
                                value="<?= htmlspecialchars($_POST['lrn'] ?? '') ?>" placeholder="Enter your LRN"
                                inputmode="numeric" pattern="\d{12}" maxlength="12" autocomplete="off"
                                title="LRN must be 12 digits">
                        </div>

                        <!-- Staff field: username -->
                        <div class="form-input form-input1" id="field-identifier" style="display: none;">
                            <label>Username</label>
                            <input type="text" name="identifier" id="identifier-input"
                                value="<?= htmlspecialchars($_POST['identifier'] ?? '') ?>"
                                placeholder="Enter your username" autocomplete="off">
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

                        <div class="form-forgot">
                            <a href="#">Forgot Password</a>
                        </div>

                        <button type="submit" id="submit-btn"
                            class="submit <?= ($current_url ?? '') === 'dashboard' ? 'active' : '' ?>">
                            <span class="btn-label">Sign In</span>
                            <span class="btn-loading" aria-hidden="true">
                                <span class="btn-spinner"></span>
                                <span>Signing in<span
                                        class="btn-dots"><span>.</span><span>.</span><span>.</span></span></span>
                            </span>
                        </button>

                        <div class="need-help">
                            <p id="forgot-student">
                                Forgot your password?
                                <b><a href="#" id="forgot-link" class="forgot-link">Reset it here</a></b>
                            </p>
                            <p id="forgot-staff" style="display: none;">
                                Forgot your password? Please contact your school administrator.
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

                <div id="fp-step-form">
                    <h3 id="fp-title">Forgot Password</h3>
                    <p class="fp-sub">Enter your LRN. Your request will be sent to your teacher, who will help you reset
                        your password.</p>

                    <div class="fp-error" id="fp-error" style="display:none;"></div>

                    <label for="fp-lrn">Learner Reference Number (LRN)</label>
                    <input type="text" id="fp-lrn" placeholder="Enter your LRN" inputmode="numeric" maxlength="12"
                        autocomplete="off">

                    <button type="button" class="fp-submit" id="fp-submit">Send Request</button>
                </div>

                <div id="fp-step-done" style="display:none; text-align:center;">
                    <div class="fp-check"><i class="fa-solid fa-circle-check"></i></div>
                    <h3>Request Sent</h3>
                    <p class="fp-sub" id="fp-done-msg"></p>
                    <button type="button" class="fp-submit" id="fp-done-btn">Back to Login</button>
                </div>
            </div>
        </div>

    </div>

    <script>
        const lrnInput = document.getElementById('lrn-input');
        const identifierInput = document.getElementById('identifier-input');
        const loginTypeField = document.getElementById('login_type');

        const fieldLrn = document.getElementById('field-lrn');
        const fieldIdentifier = document.getElementById('field-identifier');

        const headingStudent = document.getElementById('login-heading-student');
        const headingStaff = document.getElementById('login-heading-staff');
        const subtextStudent = document.getElementById('login-subtext-student');
        const subtextStaff = document.getElementById('login-subtext-staff');

        const tabStudent = document.getElementById('tab-student');
        const tabStaff = document.getElementById('tab-staff');

        const loginForm = document.getElementById('login-form');
        const submitBtn = document.getElementById('submit-btn');

        const loginError = document.getElementById('login-error');

        function hideError() {
            if (loginError) loginError.remove();
        }

        function clearInputs() {
            lrnInput.value = '';
            identifierInput.value = '';
            document.getElementById('login-password').value = '';
        }

        // Strip anything that isn't a digit as the user types — pattern="" alone
        // only validates on submit, it doesn't block keystrokes.
        lrnInput.addEventListener('input', function () {
            this.value = this.value.replace(/\D/g, '').slice(0, 12);
        });

        function toggleLoginPassword() {
            const input = document.getElementById('login-password');
            const icon = document.getElementById('eye-login');
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.replace('fa-eye-slash', 'fa-eye');
            }
        }

        function showStaffLogin() {
            fieldLrn.style.display = 'none';
            fieldIdentifier.style.display = '';
            headingStudent.style.display = 'none';
            headingStaff.style.display = '';
            subtextStudent.style.display = 'none';
            subtextStaff.style.display = '';

            lrnInput.required = false;
            identifierInput.required = true;
            loginTypeField.value = 'staff';

            tabStaff.classList.add('active');
            tabStudent.classList.remove('active');

            syncForgotText(true);
        }

        function showStudentLogin() {
            fieldIdentifier.style.display = 'none';
            fieldLrn.style.display = '';
            headingStaff.style.display = 'none';
            headingStudent.style.display = '';
            subtextStaff.style.display = 'none';
            subtextStudent.style.display = '';

            identifierInput.required = false;
            lrnInput.required = true;
            loginTypeField.value = 'student';

            tabStudent.classList.add('active');
            tabStaff.classList.remove('active');

            syncForgotText(false);
        }

        // ---- Sign-in loading animation ----
        function setLoading(isLoading) {
            submitBtn.classList.toggle('is-loading', isLoading);
            submitBtn.setAttribute('aria-busy', isLoading ? 'true' : 'false');
        }

        // How long the "Signing in..." animation shows before the form is sent.
        // 1500 = 1.5 seconds. Change this number to make it longer or shorter.
        const LOGIN_DELAY_MS = 1500;

        // The dashboard loader only plays right after logging in.
        // Clear the flag whenever the login page loads (e.g. after a wrong password),
        // and set it again only when the user actually signs in.
        try { sessionStorage.removeItem('showLoginLoader'); } catch (err) { }

        loginForm.addEventListener('submit', function (e) {
            // Hold the submit so the animation can play first.
            e.preventDefault();

            // Ignore extra clicks while it's already loading.
            if (submitBtn.classList.contains('is-loading')) return;

            setLoading(true);

            // Tell the next page (the dashboard) to show the loading screen once.
            try { sessionStorage.setItem('showLoginLoader', '1'); } catch (err) { }

            setTimeout(function () {
                // Native submit() sends the form without firing this
                // 'submit' listener again, so there's no loop.
                HTMLFormElement.prototype.submit.call(loginForm);
            }, LOGIN_DELAY_MS);
        });

        // Reset the button if the user comes back with the browser Back button
        // (the page may be restored from cache still showing the spinner).
        window.addEventListener('pageshow', function () {
            setLoading(false);
        });

        // ---- Forgot password popup ----
        const fpOverlay = document.getElementById('fp-overlay');
        const fpLrn = document.getElementById('fp-lrn');
        const fpError = document.getElementById('fp-error');
        const fpSubmit = document.getElementById('fp-submit');
        const fpStepForm = document.getElementById('fp-step-form');
        const fpStepDone = document.getElementById('fp-step-done');

        function openForgot() {
            fpStepForm.style.display = '';
            fpStepDone.style.display = 'none';
            fpError.style.display = 'none';
            fpLrn.value = lrnInput.value;           // reuse what they already typed
            fpOverlay.classList.add('open');
            fpOverlay.setAttribute('aria-hidden', 'false');
            setTimeout(() => fpLrn.focus(), 50);
        }

        function closeForgot() {
            fpOverlay.classList.remove('open');
            fpOverlay.setAttribute('aria-hidden', 'true');
        }

        function fpShowError(msg) {
            fpError.textContent = msg;
            fpError.style.display = 'block';
        }

        fpLrn.addEventListener('input', function () {
            this.value = this.value.replace(/\D/g, '').slice(0, 12);
        });

        document.getElementById('forgot-link').addEventListener('click', function (e) {
            e.preventDefault();
            openForgot();
        });
        document.getElementById('fp-close').addEventListener('click', closeForgot);
        document.getElementById('fp-done-btn').addEventListener('click', closeForgot);
        fpOverlay.addEventListener('click', function (e) {
            if (e.target === fpOverlay) closeForgot();
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') closeForgot();
        });
        fpLrn.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') { e.preventDefault(); fpSubmit.click(); }
        });

        fpSubmit.addEventListener('click', function () {
            fpError.style.display = 'none';

            if (!/^\d{12}$/.test(fpLrn.value)) {
                fpShowError('Please enter your 12-digit LRN.');
                return;
            }

            fpSubmit.disabled = true;
            fpSubmit.textContent = 'Sending...';

            const fd = new FormData();
            fd.append('lrn', fpLrn.value);

            fetch('?url=request_password_reset', { method: 'POST', body: fd })
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('fp-done-msg').textContent = data.message;
                        fpStepForm.style.display = 'none';
                        fpStepDone.style.display = '';
                    } else {
                        fpShowError(data.message || 'Something went wrong. Please try again.');
                    }
                })
                .catch(() => fpShowError('Could not connect. Please try again.'))
                .finally(() => {
                    fpSubmit.disabled = false;
                    fpSubmit.textContent = 'Send Request';
                });
        });

        // Teachers don't use this popup, so swap the text on the Teacher tab
        function syncForgotText(isStaff) {
            document.getElementById('forgot-student').style.display = isStaff ? 'none' : '';
            document.getElementById('forgot-staff').style.display = isStaff ? '' : 'none';
        }

        tabStaff.addEventListener('click', function (e) {
            e.preventDefault();
            hideError();
            clearInputs();
            showStaffLogin();
        });

        tabStudent.addEventListener('click', function (e) {
            e.preventDefault();
            hideError();
            clearInputs();
            showStudentLogin();
        });

        // If the page reloaded after a failed staff-login POST, stay on the staff form.
        if (loginTypeField.value === 'staff') {
            showStaffLogin();
        } else {
            showStudentLogin();
        }

        // On a manual reload, go back to the student tab and clear everything.
        const navEntry = performance.getEntriesByType('navigation')[0];
        if (navEntry && navEntry.type === 'reload') {
            lrnInput.value = '';
            identifierInput.value = '';
            document.getElementById('login-password').value = '';
            hideError();
            showStudentLogin();
        }
    </script>

    <!-- bootstrap link javascript -->
    <script defer src="../bootstrap_folder/js/bootstrap.bundle.min.js"></script>
</body>

</html>