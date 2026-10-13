/* ============================================================
   LESSON PREVIEW — js_folder/lesson_preview.js
   ------------------------------------------------------------
   Loaded AFTER lessons.js on the teacher / super admin lesson
   preview. Teachers and admins can open every quiz, activity
   and game to see it, but they cannot answer, submit or finish
   anything. Nothing is saved (the page also blocks every
   submit_ / save_ / finish_ / mark_ request).
============================================================ */
(function () {
    if (!window.LESSON_PREVIEW) return;

    /* ---------- small "view only" toast ---------- */
    var toastTimer = null;
    function pvNotice(msg) {
        var t = document.getElementById('pvToast');
        if (!t) {
            t = document.createElement('div');
            t.id = 'pvToast';
            t.className = 'pv-toast';
            document.body.appendChild(t);
        }
        t.innerHTML = '<i class="fa fa-eye"></i> ' +
            (msg || 'Preview only — you can view this, but not answer it.');
        t.classList.add('show');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(function () { t.classList.remove('show'); }, 2200);
    }
    window.pvNotice = pvNotice;

    function exists(name) { return typeof window[name] === 'function'; }
    function wrapAfter(name, after) {
        if (!exists(name)) return;
        var original = window[name];
        window[name] = function () {
            var result = original.apply(this, arguments);
            try { after.apply(this, arguments); } catch (e) { console.warn('[preview]', name, e); }
            return result;
        };
    }
    function block(names, msg) {
        names.forEach(function (name) {
            if (exists(name)) window[name] = function () { pvNotice(msg); };
        });
    }

    /* ---------- no answering ---------- */
    block(['qzPick', 'pickMC']);                                          // quiz + activity choices
    block(['ddSelectItem', 'ddPlaceSelected', 'ddDropInto',
        'ddReturnToBank', 'ddReturnSelectedToBank']);                    // drag & drop
    block(['arrMove']);                                                  // arrange the steps
    block(['cpMakeConnection', 'cpRemoveConnection']);                   // connect the dots

    /* ---------- no submitting / finishing ---------- */
    block(['ddSubmit', 'arrSubmit', 'cpSubmit', 'arrReady', 'cpReady', 'arrEdit', 'cpEdit',
        'submitQuizStageResults', 'submitActivitiesSequentially', 'doFinishModule'],
        'Preview only — nothing is submitted.');

    if (exists('finishQuiz')) window.finishQuiz = function () { if (exists('closeQuizStage')) closeQuizStage(); };

    /* ---------- quiz: browse every question without answering ---------- */
    wrapAfter('qzUpdateNav', function () {
        if (typeof QZ_LOCKED !== 'undefined' && QZ_LOCKED) return;
        var blocks = document.querySelectorAll('.qz-question-block:not(.act-question-block)');
        var nextBtn = document.getElementById('qzNextBtn');
        if (!nextBtn || !blocks.length) return;
        nextBtn.disabled = false;
        nextBtn.classList.remove('is-finish');
        if (UNIFIED_QZ.cur === blocks.length - 1) {
            nextBtn.innerHTML = 'Close <i class="fa fa-times"></i>';
            nextBtn.onclick = function () { if (exists('closeQuizStage')) closeQuizStage(); };
        }
    });

    /* ---------- activity: browse every question without answering ---------- */
    wrapAfter('actUpdateNav', function () {
        var blocks = document.querySelectorAll('.act-question-block');
        var nextBtn = document.getElementById('actNextBtn');
        if (!nextBtn || !blocks.length) return;
        nextBtn.disabled = false;
        nextBtn.classList.remove('is-finish');
        if (ACT_STAGE.cur === blocks.length - 1) {
            nextBtn.innerHTML = 'Close <i class="fa fa-times"></i>';
            nextBtn.onclick = function () { if (exists('closeActivityStage')) closeActivityStage(); };
        }
    });

    /* ---------- drag & drop: flip through pages without placing cards ---------- */
    if (exists('ddPageNav')) {
        window.ddPageNav = function (gameTitle, dir) {
            var state = DD_STAGE[gameTitle];
            if (!state) return;
            var newPage = state.page + dir;
            if (newPage < 0 || newPage >= state.totalPages) return;
            state.page = newPage;
            ddRenderPage(gameTitle);
            ddShowPageCategories(gameTitle);
            ddUpdateBoardNav(gameTitle);
        };
    }
    wrapAfter('ddUpdateBoardNav', function (gameTitle) {
        var section = ddFindSection(gameTitle);
        if (!section) return;
        var nextBtn = section.querySelector('.dd-next-btn');
        if (nextBtn) nextBtn.classList.remove('is-locked');
    });

    /* ---------- arrange / connect: open locked so nothing can be moved ---------- */
    wrapAfter('openArrangeStage', function (gameTitle) {
        if (ARR_STAGE[gameTitle]) {
            ARR_STAGE[gameTitle].locked = true;
            arrApplyLockState(gameTitle);
        }
    });
    wrapAfter('openConnectPairsStage', function (gameTitle) {
        if (CP_STAGE[gameTitle]) {
            CP_STAGE[gameTitle].locked = true;
            cpApplyLockState(gameTitle);
        }
    });

    /* ---------- lesson Prev / Next: just move, never save ---------- */
    window.checkLessonComplete = function () {
        var nextBtn = document.getElementById('nextBtn');
        if (nextBtn && exists('_unlock')) _unlock(nextBtn, document.getElementById('lessonLockNotice'));
    };
    window.saveAndGo = function (href, isFinish) {
        if (isFinish || !href || href === '#') {
            window.location.href = window.PV_BACK_URL;
        } else {
            window.location.href = href;
        }
    };

    /* ---------- page setup ---------- */
    var OPEN_LABELS = {
        openQuizStage: 'View Quiz',
        openActivityStage: 'View Activity',
        openDragDropStage: 'View Drag & Drop',
        openArrangeStage: 'View Arrange the Steps',
        openConnectPairsStage: 'View Connect the Dots'
    };

    function setupPreview() {
        // Replace each BonBon call-to-action with a plain "View ..." button
        document.querySelectorAll('.content-quiz-cta').forEach(function (cta) {
            var bar = null;
            cta.querySelectorAll('button[onclick]').forEach(function (btn) {
                var m = (btn.getAttribute('onclick') || '').match(/^\s*(open\w*Stage)\(/);
                if (!m || /Review/.test(m[1])) return;
                if (!bar) {
                    bar = document.createElement('div');
                    bar.className = 'pv-open-bar';
                    cta.parentNode.insertBefore(bar, cta);
                }
                var label = OPEN_LABELS[m[1]] || 'View';
                btn.classList.add('btn-visible');
                btn.innerHTML = '<i class="fa fa-eye"></i> ' + label;
                bar.appendChild(btn);
            });
        });

        // Essay answers are read-only
        document.querySelectorAll('.qz-activity-textarea').forEach(function (ta) {
            ta.readOnly = true;
            ta.placeholder = 'Students type their answer here.';
            ta.addEventListener('focus', function () { pvNotice(); });
        });

        // Last lesson: "Finish" becomes "Back to Modules"
        var nextBtn = document.getElementById('nextBtn');
        if (nextBtn && nextBtn.tagName === 'BUTTON') {
            nextBtn.innerHTML = 'Back to Modules <i class="fa fa-arrow-right"></i>';
        }
        window.checkLessonComplete();
    }

    // Don't auto-reopen a quiz/game left open on a reload — runs now,
    // before lessons.js checks these flags on DOMContentLoaded.
    try {
        ['quiz_open_lesson_', 'activity_open_lesson_', 'dragdrop_open_lesson_',
            'dragdrop_review_open_lesson_', 'arrange_open_lesson_',
            'connectpairs_open_lesson_', 'connectpairs_review_open_lesson_'].forEach(function (k) {
                sessionStorage.removeItem(k + (window.LESSON_DATA ? LESSON_DATA.lessonId : ''));
            });
    } catch (e) { /* storage unavailable */ }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', setupPreview);
    } else {
        setupPreview();
    }
})();
