<?php
/*
 * Page loader — full-screen loading animation shown ONLY right after login.
 *
 * Usage: put this line right after <body> on each dashboard
 * (student, teacher, admin, super admin):
 *
 *     <?php include("../components/page_loader.php"); ?>
 *
 * login.php sets a one-time flag when the user signs in. This loader plays
 * only when that flag is present, then clears it — so normal visits to the
 * dashboard (sidebar clicks, refresh, Back button) do NOT show it.
 *
 * Styles live in components.css (the "PAGE LOADER" section).
 */
$loaderText = $loaderText ?? 'Loading your dashboard';
?>
<div id="page-loader" style="display: none;" role="status" aria-live="polite"
    aria-label="<?= htmlspecialchars($loaderText) ?>">
    <div class="page-loader-inner">
        <div class="page-loader-logo">
            <span class="page-loader-ring"></span>
            <img src="../images/logo1.png" alt="">
        </div>

        <h3 class="page-loader-brand">SHS Strand</h3>

        <p class="page-loader-text">
            <?= htmlspecialchars($loaderText) ?><span
                class="page-loader-dots"><span>.</span><span>.</span><span>.</span></span>
        </p>

        <div class="page-loader-bar"><span></span></div>
    </div>
</div>

<script>
    (function () {
        var loader = document.getElementById('page-loader');
        if (!loader) return;

        // Only show if we just came from the login page.
        var justLoggedIn = false;
        try {
            justLoggedIn = sessionStorage.getItem('showLoginLoader') === '1';
            sessionStorage.removeItem('showLoginLoader'); // one time only
        } catch (err) { }

        if (!justLoggedIn) {
            loader.parentNode.removeChild(loader);
            return;
        }

        // Keep the animation on screen for at least this long (milliseconds).
        // 2000 = 2 seconds. Change this number to make it longer or shorter.
        var MIN_SHOW_MS = 2000;
        // Safety net: never block the page longer than this.
        var MAX_SHOW_MS = 8000;

        var start = Date.now();
        var hidden = false;

        loader.style.display = '';
        document.documentElement.classList.add('page-loading');

        function hideLoader() {
            if (hidden) return;
            hidden = true;
            var wait = Math.max(0, MIN_SHOW_MS - (Date.now() - start));
            setTimeout(function () {
                loader.classList.add('is-hidden');
                document.documentElement.classList.remove('page-loading');
                setTimeout(function () {
                    if (loader.parentNode) loader.parentNode.removeChild(loader);
                }, 500);
            }, wait);
        }

        if (document.readyState === 'complete') {
            hideLoader();
        } else {
            window.addEventListener('load', hideLoader);
        }
        setTimeout(hideLoader, MAX_SHOW_MS);
    })();
</script>