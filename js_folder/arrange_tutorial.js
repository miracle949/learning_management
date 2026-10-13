/* =========================================================
   ARRANGE THE STEPS — "how to play" hand tutorial
   ---------------------------------------------------------
   Load AFTER lessons.js:
     <script src="../js_folder/arrange_steps_tutorial.js?v=..."></script>

   When the student taps "Start the Activity", the Arrange the Steps page
   opens as usual. A hand then shows how to play ON that page:
     1. drags a card, 2. taps an arrow, 3. points at Ready.
   Cards always slide back afterwards (demo only — the student's order is
   never changed). BonBon explains each step. "Continue" ends the demo and
   the student can play.
========================================================= */
(function () {
    if (typeof window.openArrangeStage !== 'function') return;

    var realOpenArrangeStage = window.openArrangeStage;
    var runId = 0;          // bumps to stop a running demo
    var active = null;      // { gameTitle, section, originalMsg }

    /* ---------- open the game, then start the tutorial on top of it ---------- */
    window.openArrangeStage = function (gameTitle) {
        var lessonId = (typeof LESSON_DATA !== 'undefined' && LESSON_DATA.lessonId) ? LESSON_DATA.lessonId : '';
        // Page reload re-opens the game by itself -> don't replay the demo then
        var reopening = lessonId && sessionStorage.getItem('arrange_open_lesson_' + lessonId) === gameTitle;

        var result = realOpenArrangeStage.apply(this, arguments);

        var state = (typeof ARR_STAGE !== 'undefined') ? ARR_STAGE[gameTitle] : null;
        if (!reopening && !(state && state.locked)) {
            setTimeout(function () { startTutorial(gameTitle); }, 450); // let the page fade in
        }
        return result;
    };

    // If the student leaves the page with the back arrow during the demo, clean up
    if (typeof window.closeArrangeStage === 'function') {
        var realClose = window.closeArrangeStage;
        window.closeArrangeStage = function () {
            endTutorial(false);
            return realClose.apply(this, arguments);
        };
    }

    /* ---------- build the tutorial pieces ---------- */
    function startTutorial(gameTitle) {
        var section = (typeof arrFindSection === 'function') ? arrFindSection(gameTitle) : null;
        var overlay = document.getElementById('arrOverlay');
        if (!section || !overlay || !overlay.classList.contains('open')) return;
        if (section.querySelectorAll('.arr-row').length < 2) return;

        endTutorial(false);
        injectStyles();

        var msgEl = document.getElementById('arrOverlayMessage');
        active = {
            gameTitle: gameTitle,
            section: section,
            overlay: overlay,
            originalMsg: msgEl ? msgEl.textContent : ''
        };

        // invisible layer: blocks clicks/drags on the game while the demo runs
        var shield = document.createElement('div');
        shield.id = 'arrTutShield';
        document.body.appendChild(shield);

        var hand = document.createElement('div');
        hand.id = 'arrTutHand';
        hand.innerHTML = '<i class="fa fa-hand-pointer"></i>';
        document.body.appendChild(hand);

        var bar = document.createElement('div');
        bar.id = 'arrTutBar';
        bar.innerHTML =
            '<span class="arrtut-chip"><i class="fa fa-hand-pointer"></i> How to play</span>' +
            '<span class="arrtut-dots"><span></span><span></span><span></span></span>' +
            '<span class="arrtut-bar-btns">' +
            '<button type="button" class="arrtut-btn-light" id="arrTutReplay"><i class="fa fa-rotate-right"></i> Watch again</button>' +
            '<button type="button" class="arrtut-btn" id="arrTutContinue">Continue <i class="fa fa-arrow-right"></i></button>' +
            '</span>';
        document.body.appendChild(bar);
        requestAnimationFrame(function () { bar.classList.add('show'); });

        document.getElementById('arrTutContinue').addEventListener('click', function () { endTutorial(true); });
        document.getElementById('arrTutReplay').addEventListener('click', function () { playDemo(); });
        document.addEventListener('keydown', onKey);
        setTimeout(function () {
            var c = document.getElementById('arrTutContinue');
            if (c) c.focus({ preventScroll: true });
        }, 60);

        playDemo();
    }

    function onKey(e) {
        if (!active) { document.removeEventListener('keydown', onKey); return; }
        if (e.key === 'Escape' || e.key === 'Enter') { e.preventDefault(); endTutorial(true); }
    }

    function endTutorial(showYourTurn) {
        runId++;
        document.removeEventListener('keydown', onKey);
        ['arrTutShield', 'arrTutHand'].forEach(function (id) {
            var el = document.getElementById(id);
            if (el) el.remove();
        });
        var bar = document.getElementById('arrTutBar');
        if (bar) {
            bar.classList.remove('show');
            setTimeout(function () { bar.remove(); }, 200);
        }
        if (active) {
            resetCards(active.section, true);
            var ready = active.section.querySelector('.arr-ready-btn');
            if (ready) ready.classList.remove('arrtut-pressed', 'arrtut-glow');
            if (showYourTurn) {
                bubble('Your turn! Drag the cards or use the arrows to put the steps in the correct order.');
            } else {
                bubble(active.originalMsg);
            }
        }
        active = null;
    }

    /* ---------- helpers ---------- */
    function bubble(text) {
        var msgEl = document.getElementById('arrOverlayMessage');
        if (!msgEl || !text) return;
        msgEl.textContent = text;
        if (typeof adjustBonBonPosition === 'function') adjustBonBonPosition('#arrOverlay');
    }

    function dots(step) {
        document.querySelectorAll('#arrTutBar .arrtut-dots span').forEach(function (d, i) {
            d.classList.toggle('on', i === step);
        });
    }

    function items(section) {
        return Array.prototype.slice.call(section.querySelectorAll('.arr-row')).map(function (row) {
            return row.querySelector('.arr-item');
        });
    }

    function resetCards(section, instant) {
        items(section).forEach(function (it) {
            if (!it) return;
            it.style.transition = instant ? 'none' : 'transform .55s cubic-bezier(.2,.8,.2,1), box-shadow .2s';
            it.style.transform = '';
            it.classList.remove('arrtut-lifted');
            it.querySelectorAll('.arrtut-tap').forEach(function (b) { b.classList.remove('arrtut-tap'); });
            if (instant) {
                it.getBoundingClientRect();
                it.style.transition = '';
            }
        });
    }

    function center(el, dx, dy) {
        var r = el.getBoundingClientRect();
        return { x: r.left + r.width / 2 + (dx || 0), y: r.top + r.height / 2 + (dy || 0) };
    }

    /* ---------- the demo ---------- */
    function playDemo() {
        if (!active) return;
        var myRun = ++runId;
        var section = active.section;
        var overlay = active.overlay;
        var hand = document.getElementById('arrTutHand');
        if (!hand) return;

        function wait(ms) {
            return new Promise(function (res, rej) {
                setTimeout(function () { myRun === runId ? res() : rej('stopped'); }, ms);
            });
        }
        function moveHand(p, ms) {
            hand.style.transitionDuration = (ms || 700) + 'ms';
            hand.style.left = p.x + 'px';
            hand.style.top = p.y + 'px';
        }
        function press(on) { hand.classList.toggle('press', on); }
        function scrollTo(el) {
            var r = el.getBoundingClientRect();
            var o = overlay.getBoundingClientRect();
            var target = overlay.scrollTop + (r.top - o.top) - (o.height / 2) + r.height / 2;
            overlay.scrollTo({ top: Math.max(0, target), behavior: 'smooth' });
        }

        resetCards(section, true);
        hand.style.transitionDuration = '0ms';
        hand.style.left = (window.innerWidth / 2) + 'px';
        hand.style.top = (window.innerHeight + 40) + 'px';
        hand.classList.remove('press');

        (async function () {
            try {
                while (true) {
                    var its = items(section);
                    var first = its[0], second = its[1];
                    var readyBtn = section.querySelector('.arr-ready-btn');

                    /* intro */
                    dots(-1);
                    bubble('Let me show you how to play! Watch my hand. 👀');
                    scrollTo(first);
                    await wait(1400);

                    /* STEP 1 — drag a card */
                    dots(0);
                    bubble('Step 1: Hold a card by its dots and drag it to a new spot.');
                    var grip = first.querySelector('.arr-item-grip') || first;
                    moveHand(center(grip, 4, 10), 900);
                    await wait(1000);
                    press(true);
                    first.classList.add('arrtut-lifted');
                    await wait(350);

                    var delta = second.getBoundingClientRect().top - first.getBoundingClientRect().top;
                    first.style.transition = 'transform .8s cubic-bezier(.45,.05,.25,1), box-shadow .2s';
                    second.style.transition = 'transform .8s cubic-bezier(.45,.05,.25,1)';
                    first.style.transform = 'translateY(' + delta + 'px)';
                    second.style.transform = 'translateY(' + (-delta) + 'px)';
                    moveHand(center(grip, 4, 10 + delta), 800);
                    await wait(900);
                    press(false);
                    first.classList.remove('arrtut-lifted');
                    await wait(900);

                    bubble('This is only a practice — your cards go back to where they were.');
                    resetCards(section, false);
                    moveHand(center(grip, 60, 40), 500);
                    await wait(1400);

                    /* STEP 2 — arrows */
                    dots(1);
                    bubble('Step 2: Or tap the ▲ / ▼ arrows to move a card up or down one step.');
                    var down = first.querySelector('.arr-down') || first;
                    moveHand(center(down, 2, 8), 900);
                    await wait(1000);
                    press(true);
                    down.classList.add('arrtut-tap');
                    await wait(180);
                    delta = second.getBoundingClientRect().top - first.getBoundingClientRect().top;
                    first.style.transition = 'transform .45s cubic-bezier(.2,.8,.2,1)';
                    second.style.transition = 'transform .45s cubic-bezier(.2,.8,.2,1)';
                    first.style.transform = 'translateY(' + delta + 'px)';
                    second.style.transform = 'translateY(' + (-delta) + 'px)';
                    await wait(220);
                    press(false);
                    down.classList.remove('arrtut-tap');
                    await wait(1300);
                    resetCards(section, false);
                    await wait(700);

                    /* STEP 3 — Ready */
                    if (readyBtn) {
                        dots(2);
                        bubble('Step 3: When your order looks right, tap Ready — then Finish to submit.');
                        scrollTo(readyBtn);
                        await wait(700);
                        moveHand(center(readyBtn, 4, 8), 900);
                        await wait(1000);
                        press(true);
                        readyBtn.classList.add('arrtut-pressed');
                        await wait(220);
                        press(false);
                        readyBtn.classList.remove('arrtut-pressed');
                        readyBtn.classList.add('arrtut-glow');
                        await wait(1800);
                        readyBtn.classList.remove('arrtut-glow');
                    }

                    /* outro */
                    dots(-1);
                    bubble('Now it\'s your turn! Tap "Continue" to start. (Or "Watch again".)');
                    moveHand({ x: window.innerWidth - 120, y: window.innerHeight - 40 }, 900);
                    scrollTo(first);
                    await wait(4500);
                }
            } catch (e) { /* stopped */ }
        })();
    }

    /* ---------- styles ---------- */
    function injectStyles() {
        if (document.getElementById('arrTutStyles')) return;
        var css = document.createElement('style');
        css.id = 'arrTutStyles';
        css.textContent =
            '#arrTutShield{position:fixed;inset:0;z-index:99999;background:transparent;cursor:default}' +
            '#arrTutHand{position:fixed;left:0;top:0;z-index:100001;font-size:40px;color:#fff;pointer-events:none;transform:translate(-30%,-10%);' +
            'filter:drop-shadow(1.5px 0 0 #3B2A1A) drop-shadow(-1.5px 0 0 #3B2A1A) drop-shadow(0 1.5px 0 #3B2A1A) drop-shadow(0 -1.5px 0 #3B2A1A) drop-shadow(0 8px 10px rgba(0,0,0,.45));' +
            'transition-property:left,top,transform;transition-timing-function:cubic-bezier(.45,.05,.25,1)}' +
            '#arrTutHand.press{transform:translate(-30%,-10%) scale(.82)}' +
            '#arrTutHand::after{content:"";position:absolute;left:6px;top:-2px;width:20px;height:20px;border-radius:50%;border:3px solid rgba(255,255,255,.95);opacity:0}' +
            '#arrTutHand.press::after{animation:arrtutRipple .5s ease-out}' +
            '@keyframes arrtutRipple{from{opacity:1;transform:scale(.4)}to{opacity:0;transform:scale(1.9)}}' +

            '.arr-stage-section .arr-item.arrtut-lifted{position:relative;z-index:5;box-shadow:0 12px 0 #a06b31,0 18px 30px rgba(0,0,0,.35)!important}' +
            '.arr-stage-section .arr-item-btn.arrtut-tap{background:#3B2A1A!important;color:#f7f0dc!important}' +
            '.arr-stage-section .arr-ready-btn.arrtut-pressed{transform:translateY(3px) scale(.97)}' +
            '.arr-stage-section .arr-ready-btn.arrtut-glow{box-shadow:0 0 0 4px rgba(255,255,255,.85),0 0 24px 6px rgba(255,214,120,.9)!important;transition:box-shadow .25s}' +

            '#arrTutBar{position:fixed;left:50%;bottom:18px;z-index:100000;transform:translate(-50%,20px);opacity:0;transition:opacity .2s,transform .25s cubic-bezier(.2,.8,.2,1);' +
            'display:flex;align-items:center;gap:16px;background:#f7f0dc;border:3px solid #3B2A1A;border-radius:18px;box-shadow:0 6px 0 #a06b31,0 18px 40px rgba(0,0,0,.45);padding:10px 12px 10px 14px;max-width:calc(100vw - 24px)}' +
            '#arrTutBar.show{opacity:1;transform:translate(-50%,0)}' +
            '#arrTutBar *{box-sizing:border-box}' +
            '#arrTutBar .arrtut-chip{display:inline-flex;align-items:center;gap:6px;background:#dba05f;border:2px solid #3B2A1A;color:#3B2A1A;font-size:12px;font-weight:800;letter-spacing:.5px;text-transform:uppercase;padding:5px 12px;border-radius:30px;white-space:nowrap}' +
            '#arrTutBar .arrtut-dots{display:flex;gap:6px}' +
            '#arrTutBar .arrtut-dots span{width:8px;height:8px;border-radius:50%;background:#d6c7a4;transition:width .2s,background .2s}' +
            '#arrTutBar .arrtut-dots span.on{width:22px;border-radius:6px;background:#3B2A1A}' +
            '#arrTutBar .arrtut-bar-btns{display:flex;gap:10px}' +
            '#arrTutBar button{display:inline-flex;align-items:center;gap:8px;font-weight:800;font-size:14px;border-radius:12px;padding:9px 16px;cursor:pointer;border:2.5px solid #3B2A1A;color:#3B2A1A;white-space:nowrap;transition:transform .12s,box-shadow .12s}' +
            '#arrTutBar .arrtut-btn{background:#dba05f;box-shadow:0 4px 0 #a06b31}' +
            '#arrTutBar .arrtut-btn-light{background:#fff;box-shadow:0 4px 0 #d6c7a4}' +
            '#arrTutBar button:active{transform:translateY(3px);box-shadow:0 1px 0 #a06b31}' +
            '@media (max-width:600px){#arrTutBar{flex-wrap:wrap;justify-content:center;gap:10px;width:calc(100vw - 24px)}#arrTutBar .arrtut-bar-btns{width:100%}#arrTutBar button{flex:1;justify-content:center}}';
        document.head.appendChild(css);
    }
})();