<?php

function lUrl($subject, $moduleId, $lessonId)
{
    return "/learning_management/public/?url=subject_lessons&subject="
        . urlencode($subject) . "&id={$moduleId}&lesson={$lessonId}";
}

// "Try Again" button + attempts note, shown under a completed quiz/game
function retryUi($att, $kind, $key = '')
{
    if (!$att)
        return '';
    $k = htmlspecialchars(addslashes($key), ENT_QUOTES);
    $max = (int) ($att['max'] ?? 0);
    $used = (int) ($att['used'] ?? 0);

    if (!empty($att['can_retry'])) {
        $note = $max > 0 ? "{$used} of {$max} attempts used" : 'Unlimited attempts';
        return '<div style="margin-top:8px">'
            . '<button type="button" class="btn-take-quiz btn-visible btn-retry" onclick="startRetry(\'' . $kind . '\', \'' . $k . '\')">'
            . '<i class="fa fa-rotate-right"></i> Try Again</button>'
            . '<p class="attempts-note">' . $note . '</p></div>';
    }
    if ($max > 0) {
        return '<p class="attempts-note">No attempts left (' . $used . ' of ' . $max . ' used).</p>';
    }
    return '';
}

// Game type tag + title + description (shown before AND after the first attempt)
function gameHeroCard($tag, $title, $game, $fallbackDesc, $showMeta = false, $att = null)
{
    $h = '<div class="activity-hero-card">';
    $h .= '<div class="act-hero-tag">' . htmlspecialchars($tag) . '</div>';
    $h .= '<div class="act-hero-title">' . htmlspecialchars($title) . '</div>';
    $h .= '<div class="act-hero-desc">'
        . (!empty($game['instructions'])
            ? nl2br(htmlspecialchars($game['instructions']))
            : htmlspecialchars($fallbackDesc))
        . '</div>';

    // time limit + "Attempt x of y" only make sense BEFORE the attempt
    if ($showMeta) {
        if (!empty($game['duration_minutes'])) {
            $h .= '<div class="time-limit-pill"><i class="fa fa-clock"></i> '
                . (int) $game['duration_minutes'] . ' min time limit</div>';
        }
        $h .= attemptPill($att);
    }
    return $h . '</div>';
}

// "Attempt 2 of 3" pill for the intro card before a quiz/game
function attemptPill($att)
{
    if (!$att)
        return '';
    if (empty($att['max']))
        return '<div class="time-limit-pill"><i class="fa fa-rotate-right"></i> Unlimited attempts</div>';
    return '<div class="time-limit-pill"><i class="fa fa-rotate-right"></i> Attempt '
        . ((int) $att['used'] + 1) . ' of ' . (int) $att['max'] . '</div>';
}

/**
 * Convert a YouTube URL (watch, youtu.be, embed, shorts, etc.)
 * into a safe embeddable URL. Returns null if no valid video ID
 * can be extracted, so callers can skip rendering the video block
 * instead of fataling.
 */
function youtubeEmbed($url)
{
    if (empty($url) || !is_string($url)) {
        return null;
    }

    $videoId = null;

    // Covers: watch?v=ID, youtu.be/ID, embed/ID, v/ID, shorts/ID
    if (
        preg_match(
            '~(?:youtube\.com/(?:watch\?v=|embed/|v/|shorts/)|youtu\.be/)([A-Za-z0-9_-]{11})~',
            $url,
            $matches
        )
    ) {
        $videoId = $matches[1];
    }

    if (!$videoId) {
        return null;
    }

    return 'https://www.youtube.com/embed/' . $videoId;
}

function ddIconForLabel($label)
{
    $l = strtolower($label);
    if (strpos($l, 'cpu') !== false || strpos($l, 'processor') !== false)
        return 'fa-microchip';
    if (strpos($l, 'ram') !== false || strpos($l, 'memory') !== false)
        return 'fa-memory';
    if (strpos($l, 'gpu') !== false || strpos($l, 'graphics') !== false)
        return 'fa-tv';
    if (strpos($l, 'psu') !== false || strpos($l, 'power') !== false)
        return 'fa-bolt';
    if (strpos($l, 'hdd') !== false || strpos($l, 'hard drive') !== false)
        return 'fa-hdd';
    if (strpos($l, 'ssd') !== false)
        return 'fa-save';
    if (strpos($l, 'motherboard') !== false)
        return 'fa-sitemap';
    if (strpos($l, 'cooler') !== false || strpos($l, 'fan') !== false)
        return 'fa-snowflake';
    return 'fa-cube';
}


// Work out current lesson number + nearest unlocked prev/next lessons
$currentIndex  = 0;
$prevLessonId  = null;
$nextLessonId  = null;
$nextLocked    = false;

$lessons       = $lessons ?? [];
$lockedLessons = $lockedLessons ?? [];

foreach ($lessons as $i => $l) {
    if ((int) $l['id'] === (int) ($lessonId ?? 0)) {
        $currentIndex = $i + 1;

        for ($k = $i - 1; $k >= 0; $k--) {
            if (!isset($lockedLessons[(int) $lessons[$k]['id']])) {
                $prevLessonId = $lessons[$k]['id'];
                break;
            }
        }
        for ($k = $i + 1; $k < count($lessons); $k++) {
            if (!isset($lockedLessons[(int) $lessons[$k]['id']])) {
                $nextLessonId = $lessons[$k]['id'];
                break;
            }
        }
        if (!$nextLessonId && $i < count($lessons) - 1) {
            $nextLocked = true;
        }
        break;
    }
}

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>iLearn-CSS | Lessons</title>
    <link rel="stylesheet" href="../css_folder/lessons.css">
    <link rel="stylesheet" href="../css_folder/components.css">
    <link rel="stylesheet" href="../bootstrap_folder/css/bootstrap.min.css">
    <link rel="stylesheet" href="../font-awesome-icon/css/all.min.css">

    <style>
        :root {
            --neon-cyan: #0077cc;
            --neon-light: #33e6ff;
            --neon-blue: #0055aa;
            --electric-purple: #5533cc;
            --deep-navy: #ffffff;
            --panel-dark: #f4f7fb;
            --panel-mid: #e8eef8;
            --panel-border: rgba(0, 100, 200, 0.15);
            --text-bright: #0a1a2e;
            --text-dim: #4a6080;
            --accent-gold: #cc7700;
            --danger-red: #cc2244;
            --bg-main: #ffffff;
            --bg-section-alt: #f0f5fc;
            --panel-edge: #1c2a63;
            --panel-bg: #f5f7fb;
            --hero-height: 100px;
            --bg-deep: #0a0e27;
            --bg-mid: #151b3d;
            --arcade-cyan: #33e6ff;
            --arcade-pink: #ff2e97;
            --panel: #0f1a45;
            --text-light: #eaf3ff;
            --neon-green: #39ff9e;
        }

        *,
        *::before,
        *::after {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html,
        body {
            background-image: radial-gradient(circle at 15% 0%, rgba(0, 119, 204, 0.06), transparent 45%), radial-gradient(circle at 100% 30%, rgba(85, 51, 204, 0.06), transparent 40%), repeating-linear-gradient(0deg, rgba(0, 100, 200, 0.035) 0px, rgba(0, 100, 200, 0.035) 1px, transparent 1px, transparent 42px), repeating-linear-gradient(90deg, rgba(0, 100, 200, 0.035) 0px, rgba(0, 100, 200, 0.035) 1px, transparent 1px, transparent 42px);
            color: var(--page-text);
            height: 100%;
            overflow: hidden;
        }

        a {
            text-decoration: none;
            color: inherit;
        }

        /* change to: */
        .sb-lesson-list,
        .sb-nav-group-label,
        .dd-item-row,
        .dd-target-row,
        .arr-list,
        .cp-column {
            list-style: none;
        }



        .lesson-text-card ul {
            list-style: disc;
            padding-left: 1.4em;
            margin: 0 0 12px;
        }

        .lesson-text-card ol {
            list-style: decimal;
            padding-left: 1.4em;
            margin: 0 0 12px;
        }

        .lesson-text-card li {
            margin-bottom: 4px;
        }

        button {
            cursor: pointer;
            border: none;
            background: none;
        }

        .back-module {
            position: fixed;
            left: 30px;
            top: 30px;
        }

        .back-module a {
            font-size: 20px;
            color: #ffffff;
        }

        .module-splash {
            position: fixed;
            inset: 0;
            z-index: 99999;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            background-color: var(--neon-cyan);
            animation: splashFadeIn .5s ease both;
        }

        .module-splash::before {
            content: '';
            position: absolute;
            inset: 0;
            background: repeating-linear-gradient(120deg, rgba(255, 255, 255, 0.05) 0 2px, transparent 2px 26px);
            pointer-events: none;
        }

        @keyframes splashFadeIn {
            from {
                opacity: 0;
            }

            to {
                opacity: 1;
            }
        }

        .module-splash.splash-exit {
            animation: splashFadeOut .45s ease forwards;
            pointer-events: none;
        }

        @keyframes splashFadeOut {
            to {
                opacity: 0;
                transform: scale(1.04);
            }
        }

        .speech-bubble-progress {
            margin-top: 5px;
        }

        .sb-progress-row {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            margin-bottom: 6px;
        }

        .sb-progress-row .sbp-label {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .06em;
            color: var(--text-dim);
            opacity: 0.75;
        }

        .sb-progress-row .sbp-pct {
            font-size: 12px;
            font-weight: 700;
        }

        .sbp-segments {
            display: flex;
            gap: 4px;
        }

        .sbp-segment {
            flex: 1;
            height: 15px;
            border-radius: 4px;
            background-color: rgba(0, 119, 204, 0.10);
        }

        .sbp-segment.filled {
            background: linear-gradient(135deg, #ffb347, #ff7a00);
        }

        .sbp-segment.filled.completed {
            background-color: var(--neon-cyan);
            background-image: none;
        }

        .speech-bubble {
            position: absolute;
            left: -300px;
            width: 300px;
            background-color: var(--bg-main);
            color: var(--text-bright);
            font-family: var(--font-body);
            line-height: 1.4;
            padding: 16px 19px;
            border-radius: 14px;
        }

        .speech-bubble strong {
            display: block;
            color: var(--neon-cyan);
            font-family: "Orbitron", sans-serif;
            font-weight: 700;
            margin-bottom: 2px;
            font-size: 14.5px;
        }

        .speech-bubble p {
            margin: 0;
            font-size: 13.5px;
            color: var(--text-dim);
            line-height: 22px;
        }

        .speech-bubble p .typing-cursor {
            display: inline-block;
            width: 2px;
            height: 14px;
            background: var(--neon-cyan);
            margin-left: 2px;
            vertical-align: middle;
            animation: cursorBlink 0.8s step-end infinite;
        }

        @keyframes cursorBlink {

            0%,
            100% {
                opacity: 1;
            }

            50% {
                opacity: 0;
            }
        }

        .speech-bubble::after {
            content: '';
            position: absolute;
            right: -6px;
            top: 50px;
            width: 12px;
            height: 12px;
            background: #fff;
            transform: rotate(45deg);
        }

        @keyframes bubblePop {

            0%,
            8% {
                opacity: 0;
                transform: translateY(6px) scale(.92);
            }

            16%,
            84% {
                opacity: 1;
                transform: translateY(0) scale(1);
            }

            92%,
            100% {
                opacity: 0;
                transform: translateY(6px) scale(.92);
            }
        }

        .splash-card {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            max-width: 420px;
            animation: splashCardUp .55s cubic-bezier(.2, .8, .2, 1) both .1s;
            margin-left: 15rem;
        }

        .splash-module-meta {
            color: #fff;
            width: 520px;
            margin: -3rem 0 2rem;
            text-align: center;
            display: none;
        }

        .splash-module-position {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 6px 15px;
            border-radius: 28px;
            background: rgba(255, 255, 255, 0.16);
            border: 1px solid rgba(255, 255, 255, 0.4);
            backdrop-filter: blur(6px);
            font-size: 13.5px;
            font-weight: 600;
        }

        .splash-module-title {
            font-size: 28px;
            font-family: "Orbitron", sans-serif;
            text-align: center;
            margin: 10px 0 10px;
            line-height: 40px;
        }

        .splash-module-desc {
            font-size: 14.5px;
            text-align: center;
        }

        @keyframes splashCardUp {
            from {
                opacity: 0;
                transform: translateY(18px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes splashBotFloat {

            0%,
            100% {
                transform: translateY(0);
            }

            50% {
                transform: translateY(-6px);
            }
        }

        .splash-bot-icon i {
            font-size: 30px;
            color: #fff;
        }

        .splash-greet {
            font-size: 21px;
            font-weight: 700;
            color: var(--text-bright);
            margin-bottom: 16px;
        }

        .splash-greet span {
            color: var(--neon-cyan);
        }

        .splash-bubble {
            background: #fff;
            border: 1px solid var(--panel-border);
            border-radius: 16px;
            padding: 16px 20px;
            box-shadow: 0 8px 24px rgba(0, 50, 100, 0.08);
            margin-bottom: 26px;
        }

        .splash-bubble p {
            font-size: 14px;
            line-height: 1.6;
            color: var(--text-dim);
        }

        .splash-btn {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            color: #fff;
            font-size: 13.5px;
            font-weight: 700;
            padding: 7px 26px;
            border-radius: 99px;
            transition: transform .18s ease, box-shadow .18s ease;
            margin: 1rem 0 0;
        }

        .splash-btn.state-continue {
            background: linear-gradient(135deg, #ffb347, #ff7a00);
        }

        .splash-btn.state-review,
        .splash-btn.state-start {
            background-color: var(--neon-cyan);
        }

        .splash-btn:hover {
            transform: translateY(-2px);
        }

        .splash-btn i {
            font-size: 12px;
            transition: transform .18s ease;
        }

        .splash-btn:hover i {
            transform: translateX(3px);
        }

        .lessons-shell {
            display: block;
            height: 100vh;
            height: 100dvh;
            overflow-y: auto;
            overflow-x: hidden;
        }

        .lessons-shell.shell-visible {
            opacity: 1;
            transition: opacity .4s ease;
        }

        .lessons-shell.shell-visible .lessons-sidebar {
            animation: sidebarSlideIn .55s cubic-bezier(.2, .8, .2, 1) backwards;
        }

        .lessons-shell.shell-visible .lessons-main {
            animation: mainFadeUp .55s cubic-bezier(.2, .8, .2, 1) .12s backwards;
        }

        @keyframes sidebarSlideIn {
            from {
                opacity: 0;
                transform: translateX(-26px);
            }

            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        @keyframes mainFadeUp {
            from {
                opacity: 0;
                transform: translateY(18px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .no-js .module-splash {
            display: none;
        }

        .no-js .lessons-shell {
            opacity: 1;
        }

        .skip-splash .module-splash {
            display: none !important;
        }

        .skip-splash .lessons-shell {
            opacity: 1 !important;
        }

        .lessons-shell.view-list .lessons-main {
            display: none;
        }

        .lessons-shell.view-lesson .lessons-sidebar {
            display: none;
        }

        .topbar-back-list {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            font-size: 13px;
            font-weight: 600;
            color: var(--text-muted, var(--text-dim));
            padding: 7px 14px;
            border-radius: 8px;
            border: 1.5px solid var(--panel-border);
            background: var(--page-card, #fff);
            transition: border-color .15s ease, color .15s ease, transform .15s ease;
        }

        .topbar-back-list svg {
            width: 12px;
            height: 12px;
        }

        .topbar-back-list:hover {
            border-color: var(--neon-cyan);
            color: var(--neon-cyan);
            transform: translateX(-2px);
        }

        .lessons-shell {
            display: block;
            height: 100vh;
            height: 100dvh;
            overflow-y: auto;
            overflow-x: hidden;
        }

        .lessons-main {
            display: flex;
            flex-direction: column;
            margin: 0;
            padding: 0;
            position: relative;
        }

        .speech-bubble {
            position: absolute;
            left: -315px;
            top: 60px;
            width: 300px;
            background-color: var(--bg-main);
            color: var(--text-bright);
            font-family: var(--font-body);
            border: 1px solid var(--border);
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.06), 0 1px 2px rgba(0, 0, 0, 0.04);
            line-height: 1.4;
            padding: 16px 19px;
            border-radius: 14px;
        }

        .speech-bubble strong {
            display: block;
            color: var(--neon-cyan);
            font-family: "Orbitron", sans-serif;
            font-weight: 700;
            margin-bottom: 2px;
            font-size: 14.5px;
        }

        .speech-bubble p {
            margin: 0;
            font-size: 13.5px;
            color: var(--text-dim);
            line-height: 22px;
        }

        .speech-bubble p .typing-cursor {
            display: inline-block;
            width: 2px;
            height: 14px;
            background: var(--neon-cyan);
            margin-left: 2px;
            vertical-align: middle;
            animation: cursorBlink 0.8s step-end infinite;
        }

        .speech-bubble::after {
            content: '';
            position: absolute;
            right: -6px;
            top: 20px;
            width: 12px;
            height: 12px;
            background: #fff;
            transform: rotate(-45deg);
        }

        .speech-bubble.bubble-3::after {
            right: -6px;
            top: 42.5px;
            transform: rotate(-45deg);
        }

        .lessons-sidebar {
            width: 100%;
            min-height: auto;
            border-right: none;
            display: flex;
            flex-direction: column;
            z-index: 10;
            position: relative;
        }

        .lessons-sidebar::-webkit-scrollbar {
            width: 3px;
        }

        .lessons-sidebar::-webkit-scrollbar-thumb {
            background: var(--border-dim);
            border-radius: 3px;
        }

        .bubble-quiz {
            position: absolute;
            left: 260px;
            top: 3px;
            width: 350px;
            background-color: var(--bg-main);
            color: var(--text-bright);
            font-family: var(--font-body);
            border: 1px solid var(--border);
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.06), 0 1px 2px rgba(0, 0, 0, 0.04);
            line-height: 1.4;
            padding: 16px 19px;
            border-radius: 14px;
            z-index: 1;
        }

        .bubble-quiz strong {
            display: block;
            color: var(--neon-cyan);
            font-family: "Orbitron", sans-serif;
            font-weight: 700;
            margin-bottom: 2px;
            font-size: 14.5px;
        }

        .bubble-quiz p {
            margin: 0;
            font-size: 13.5px;
            color: var(--text-dim);
            line-height: 22px;
        }

        .bubble-quiz p .typing-cursor {
            display: inline-block;
            width: 2px;
            height: 14px;
            background: var(--neon-cyan);
            margin-left: 2px;
            vertical-align: middle;
            animation: cursorBlink 0.8s step-end infinite;
        }

        .bubble-quiz::after {
            content: '';
            position: absolute;
            left: -6px;
            top: 20px;
            width: 12px;
            height: 12px;
            background: #fff;
            border: 1px solid var(--border);
            transform: rotate(-45deg);
            z-index: -1;
            display: none;
        }

        .ov-hero {
            padding: 34px 30px;
            color: #fff;
            background-color: var(--neon-cyan);
            display: flex;
            justify-content: space-between;
        }

        .ov-hero::before {
            content: '';
            position: absolute;
            inset: 0;
            background: repeating-linear-gradient(120deg, rgba(255, 255, 255, 0.05) 0 2px, transparent 2px 26px);
            pointer-events: none;
        }

        .ov-hero .ov-text {
            width: 650px;
        }

        .ov-hero .ov-image {
            position: relative;
        }

        .bubble-1 {
            top: -10px;
        }

        .bubble-2 {
            top: 20px;
        }

        .ov-hero-back {
            position: relative;
            z-index: 1;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            color: rgba(255, 255, 255, 0.85);
            font-size: 13px;
            font-weight: 600;
            font-family: inherit;
            margin-bottom: 15px;
            cursor: pointer;
            transition: transform .15s ease, color .15s ease;
        }

        .ov-hero-back:hover {
            transform: translateX(-3px);
            color: #fff;
        }

        .ov-hero-top .ov-hero-sub {
            margin: 0 0 10px;
        }

        .ov-hero-top .ov-hero-parent {
            position: relative;
            z-index: 1;
            display: flex;
            align-items: center;
            gap: 16px;
            margin-bottom: 15px;
        }

        .ov-hero-top .ov-parent-lesson {
            position: relative;
            z-index: 1;
            display: flex;
            align-items: center;
            gap: 16px;
            margin-bottom: 15px;
        }

        .ov-hero-icon {
            width: 54px;
            height: 54px;
            border-radius: 15px;
            background: rgba(255, 255, 255, 0.18);
            border: 1px solid rgba(255, 255, 255, 0.3);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            flex-shrink: 0;
        }

        .ov-hero-tag {
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .1em;
            text-transform: uppercase;
            color: rgba(255, 255, 255, 0.72);
            margin-bottom: 5px;
        }

        .ov-hero-title {
            font-size: 28px;
            font-weight: 700;
            font-family: "Orbitron", sans-serif;
            line-height: 1.25;
        }

        .ov-hero-sub {
            position: relative;
            z-index: 1;
            font-size: 14.5px;
            color: rgba(255, 255, 255, 0.8);
            margin-bottom: 16px;
            line-height: 25px;
        }

        .ov-hero-track {
            position: relative;
            z-index: 1;
            height: 15px;
            border-radius: 99px;
            background: rgba(255, 255, 255, 0.22);
            overflow: hidden;
            max-width: 900px;
        }

        .ov-hero-fill {
            height: 100%;
            border-radius: 99px;
            background: #fff;
            transition: width .6s ease;
        }

        .lesson-hero {
            position: relative;
            padding: 34px 30px;
            display: block;
            border-bottom: 1px solid #CADFF5;
        }

        .lesson-hero .lesson-hero-text {
            width: 600px;
        }

        .lesson-hero .ov-hero-back {
            margin-bottom: 14px;
        }

        .lesson-hero .ov-hero-tag {
            margin-bottom: 4px;
        }

        .lesson-hero .ov-hero-title {
            font-size: 28px;
        }

        .lesson-hero .ov-hero-sub {
            margin-bottom: 0;
        }

        .lesson-hero .robot-page {
            position: absolute;
            right: 3%;
            top: 100px;
        }

        .lesson-hero .robot-page .bubble-3 {
            top: -14px;
        }

        .sb-brand-mark {
            width: 34px;
            height: 34px;
            border-radius: 9px;
            background: linear-gradient(135deg, var(--green-neon), var(--blue-elec));
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 0 16px rgba(0, 255, 136, 0.35);
            flex-shrink: 0;
        }

        .sb-brand-mark svg {
            width: 17px;
            height: 17px;
        }

        .sb-brand-text .name {
            font-weight: 700;
            font-size: 14.5px;
            color: var(--text-white);
        }

        .sb-brand-text .name span {
            color: var(--green-neon);
        }

        .sb-brand-text .sub {
            font-size: 10px;
            color: var(--text-muted);
            margin-top: 1px;
        }

        .sb-progress-block {
            position: relative;
            padding: 0px 16px 14px;
            border-bottom: 1px solid var(--border);
        }

        .sb-progress-block h5 {
            color: var(--text-bright);
            font-size: 14.5px;
            line-height: 20px;
            font-weight: 600;
            margin: 0 0 15px;
        }

        .sb-progress-label {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            margin-bottom: 7px;
        }

        .sb-progress-label .pl-title {
            font-size: 11.5px;
            letter-spacing: 1.4px;
            text-transform: uppercase;
            color: var(--text-muted);
        }

        .sb-progress-label .pl-pct {
            font-size: 11.5px;
            font-weight: 700;
            color: var(--green-neon);
        }

        .sb-bar-track {
            height: 15px;
            background: rgba(0, 119, 204, 0.08);
            border-radius: 3px;
            overflow: hidden;
        }

        .sb-bar-fill {
            height: 100%;
            background-color: var(--neon-cyan);
            border-radius: 3px;
            box-shadow: 0 0 8px rgba(0, 255, 136, 0.4);
            transition: width .6s ease;
        }

        .sb-lesson-list {
            position: relative;
            z-index: 1;
            margin: 0px 180px;
            padding: 28px 20px 35px;
        }

        .sb-nav-group-label {
            font-size: 10.5px;
            letter-spacing: 1.6px;
            text-transform: uppercase;
            color: var(--text-muted);
            padding: 14px 8px 5px;
            opacity: 0.65;
        }

        .sb-nav-item {
            display: flex;
            align-items: center;
            gap: 16px;
            padding: 18px 20px;
            border-radius: 16px;
            margin-bottom: 18px;
            cursor: pointer;
            background: var(--panel-bg);
            border: 1px solid var(--panel-border);
            transition: transform .18s ease, box-shadow .18s ease, border-color .18s ease, background .18s ease;
            position: relative;
            text-decoration: none;
            color: inherit;
            opacity: 0;
            transform: translateX(-18px);
            animation: sbItemIn .5s cubic-bezier(.2, .8, .2, 1) forwards;
        }

        @keyframes sbItemIn {
            from {
                opacity: 0;
                transform: translateX(-18px);
            }

            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        .sb-nav-item:hover {
            transform: translateX(3px) translateY(-1px);
            border-color: rgba(0, 119, 204, 0.35);
            box-shadow: 0 8px 20px rgba(0, 90, 180, 0.12);
            background: #ffffff;
        }

        .sb-nav-item.active {
            background: linear-gradient(135deg, rgba(0, 119, 204, 0.09), rgba(85, 51, 204, 0.05));
            border-color: var(--neon-cyan);
            box-shadow: 0 6px 18px rgba(0, 119, 204, 0.16);
        }

        .sb-nav-item.sb-nav-done .sb-nav-title {
            color: var(--text-bright);
        }

        .sb-nav-chevron {
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--text-muted);
            opacity: .45;
            transition: transform .18s ease, opacity .18s ease, color .18s ease;
        }

        .sb-nav-chevron svg {
            width: 20px;
            height: 20px;
        }

        .sb-nav-item:hover .sb-nav-chevron {
            opacity: 1;
            transform: translateX(3px);
            color: var(--neon-cyan);
        }

        .sb-nav-item.active .sb-nav-chevron {
            opacity: 1;
            color: var(--neon-cyan);
        }

        .sb-nav-done-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            font-size: 9.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .04em;
            color: #0a8f4f;
            background: rgba(0, 168, 89, 0.12);
            border: 1px solid rgba(0, 168, 89, 0.28);
            padding: 1px 7px;
            border-radius: 99px;
            margin-left: 7px;
            vertical-align: middle;
        }

        .sb-nav-icon {
            width: 42px;
            height: 42px;
            flex-shrink: 0;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .sb-nav-icon svg {
            width: 16px;
            height: 16px;
        }

        .sb-nav-icon .fa {
            font-size: 16px;
        }

        .icon-type-lesson {
            background: rgba(0, 119, 204, 0.08);
            color: var(--neon-cyan);
        }

        .icon-type-lesson.done {
            background-color: var(--neon-cyan);
            color: var(--deep-navy);
        }

        .icon-type-lesson.active-dot {
            background-color: var(--neon-cyan);
            color: var(--deep-navy);
        }

        .icon-type-video {
            background: rgba(255, 107, 0, 0.12);
            color: var(--orange-warn);
        }

        .icon-type-flash {
            background: rgba(0, 153, 204, 0.12);
            color: var(--blue-mid);
        }

        .icon-type-image {
            background: rgba(255, 215, 0, 0.12);
            color: #b38a00;
        }

        .icon-type-activity {
            background: rgba(155, 93, 229, 0.12);
            color: var(--purple-chip);
        }

        .icon-type-activity.done {
            background: rgba(0, 137, 74, 0.18);
            color: var(--green-mid);
        }

        .icon-type-quiz {
            background: rgba(0, 153, 204, 0.12);
            color: var(--blue-mid);
        }

        .icon-type-quiz.done {
            background: rgba(0, 137, 74, 0.18);
            color: var(--green-mid);
        }

        .sb-nav-info {
            flex: 1;
            min-width: 0;
        }

        .sb-nav-title {
            font-size: 15.5px;
            font-weight: 600;
            color: var(--text-dim);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            line-height: 1.3;
        }

        .sb-nav-item.active .sb-nav-title {
            color: var(--text-bright);
            font-weight: 600;
        }

        .sb-nav-meta {
            font-size: 11.5px;
            color: var(--text-muted);
            opacity: 0.6;
            margin-top: 3px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .sb-nav-check {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(0, 137, 74, 0.15);
            color: var(--green-mid);
        }

        .sb-nav-check-done {
            background: rgba(0, 137, 74, 0.22);
            color: var(--green-neon);
            display: none;
        }

        .sb-footer {
            position: relative;
            z-index: 1;
            margin-top: auto;
            padding: 12px;
            border-top: 1px solid var(--border-dim);
            flex-shrink: 0;
            display: none;
        }

        .sb-user {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 9px 11px;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid var(--border-dim);
        }

        .sb-avatar {
            width: 30px;
            height: 30px;
            border-radius: 8px;
            background: linear-gradient(135deg, var(--green-mid), var(--blue-mid));
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 11px;
            color: var(--bg-darkest);
            flex-shrink: 0;
        }

        .sb-user-name {
            font-size: 12px;
            font-weight: 600;
            color: var(--text-bright);
        }

        .sb-user-id {
            font-size: 9.5px;
            color: var(--text-muted);
            margin-top: 1px;
        }

        .lesson-bottom-nav {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-top: 40px;
            padding-top: 24px;
            border-top: 1px solid var(--panel-border);
        }

        .lesson-bottom-nav .topbar-nav-btn {
            padding: 10px 22px;
        }

        .lessons-topbar {
            background: var(--page-card, #fff);
            border-bottom: 1px solid var(--page-border, var(--panel-border));
            padding: 0 32px;
            height: 60px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 5;
            box-shadow: 0 1px 6px rgba(0, 0, 0, 0.05);
        }

        .topbar-left {
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .back-btn {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            font-size: 13px;
            font-weight: 600;
            color: var(--text-muted, var(--text-dim));
            border-radius: 8px;
            transition: background .15s, transform .15s;
        }

        .back-btn .fa {
            font-size: 10px;
        }

        .back-btn:hover {
            transform: translateX(-2px);
        }

        .back-btn svg {
            width: 13px;
            height: 13px;
        }

        .topbar-breadcrumb {
            display: none;
            align-items: center;
            gap: 7px;
            font-size: 12.5px;
            color: var(--page-muted, var(--text-dim));
        }

        .topbar-breadcrumb .sep {
            opacity: 0.4;
        }

        .topbar-breadcrumb .current {
            color: var(--page-text, var(--text-bright));
            font-weight: 600;
        }

        .topbar-right {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .bell-wrap {
            position: relative;
            width: 36px;
            height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 9px;
            background: var(--page-card, #fff);
            border: 1px solid var(--page-border, var(--panel-border));
        }

        .bell-wrap svg {
            width: 16px;
            height: 16px;
            color: var(--page-muted, var(--text-dim));
        }

        .bell-dot {
            position: absolute;
            top: 8px;
            right: 8px;
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: var(--red-led, var(--danger-red));
            box-shadow: 0 0 5px var(--red-led, var(--danger-red));
        }

        .top-avatar {
            width: 36px;
            height: 36px;
            border-radius: 9px;
            background: linear-gradient(135deg, var(--green-mid, var(--neon-cyan)), var(--blue-mid, var(--neon-blue)));
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 12.5px;
            color: var(--bg-darkest, #fff);
        }

        .topbar-nav-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 18px;
            border-radius: 9px;
            font-size: 14.5px;
            font-weight: 700;
            cursor: pointer;
            transition: transform .18s, box-shadow .18s;
            text-decoration: none;
        }

        .btn-prev-top {
            background: var(--page-surface, #fff);
            border: 1.5px solid var(--panel-border);
            color: var(--text-dim);
        }

        .btn-prev-top:hover {
            background: var(--page-border, var(--panel-border));
        }

        .btn-next-top {
            background-color: var(--neon-cyan);
            border: none;
            color: #fff;
        }

        /* .btn-next-top:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 16px rgba(0, 137, 74, 0.3);
        } */

        .btn-completed-top {
            background: var(--page-surface, #fff);
            border: 1.5px solid var(--neon-cyan);
            color: var(--neon-cyan);
            cursor: default;
            opacity: 0.85;
        }

        .module-hero {
            margin: 24px 28px 0;
            border-radius: 16px;
            overflow: hidden;
            background: var(--page-card, #fff);
            border: 1px solid var(--page-border, var(--panel-border));
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.06);
        }

        .module-hero-banner {
            height: 8px;
            background: linear-gradient(90deg, var(--green-dark, var(--neon-blue)), var(--green-neon, var(--neon-cyan)), var(--blue-elec, var(--electric-purple)));
        }

        .module-hero-body {
            padding: 22px 26px;
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 20px;
            flex-wrap: wrap;
        }

        .module-hero-left {
            flex: 1;
            min-width: 0;
        }

        .module-hero-tag {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .08em;
            color: var(--green-dark, var(--neon-cyan));
            background: rgba(0, 137, 74, 0.08);
            border: 1px solid rgba(0, 137, 74, 0.2);
            padding: 4px 12px;
            border-radius: 99px;
            margin-bottom: 10px;
        }

        .module-hero-tag svg {
            width: 11px;
            height: 11px;
        }

        .module-hero-title {
            font-size: 22px;
            font-weight: 700;
            color: var(--page-text, var(--text-bright));
            line-height: 1.3;
            margin-bottom: 6px;
        }

        .module-hero-desc {
            font-size: 13.5px;
            color: var(--page-muted, var(--text-dim));
            line-height: 1.6;
            margin: 0;
        }

        .module-hero-right {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 8px;
            flex-shrink: 0;
        }

        .hero-stat {
            display: flex;
            align-items: center;
            gap: 7px;
            font-size: 12.5px;
            color: var(--page-muted, var(--text-dim));
            background: var(--page-surface, #fff);
            border: 1px solid var(--page-border, var(--panel-border));
            border-radius: 99px;
            padding: 6px 16px;
        }

        .hero-stat svg {
            width: 13px;
            height: 13px;
            color: var(--green-dark, var(--neon-cyan));
        }

        .hero-stat-num {
            font-weight: 700;
            color: var(--page-text, var(--text-bright));
        }

        .lessons-content-wrap {
            padding: 55px 28px 35px;
            margin: 0 150px;
        }

        .lesson-title-row {
            display: flex;
            flex-direction: column;
            align-items: start;
            gap: 15px;
            margin-bottom: 15px;
        }

        .lesson-num-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 11.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .06em;
            padding: 5px 12px;
            border-radius: 99px;
            background: rgba(0, 119, 204, 0.08);
            border: 1px solid var(--panel-border);
            color: var(--neon-cyan);
            white-space: nowrap;
        }

        .lesson-main-title {
            font-size: 23px;
            font-weight: 700;
            color: var(--page-text, var(--text-bright));
            line-height: 1.3;
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }

        .lesson-status-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .04em;
            padding: 4px 12px;
            border-radius: 99px;
        }

        .lesson-status-pill.is-done {
            color: #0a8f4f;
            background: rgba(0, 168, 89, 0.12);
            border: 1px solid rgba(0, 168, 89, 0.28);
        }

        .lesson-status-pill.is-pending {
            color: var(--accent-gold);
            background: rgba(204, 119, 0, 0.1);
            border: 1px solid rgba(204, 119, 0, 0.25);
        }

        /* .ls-section {
            margin-bottom: 28px;
        } */

        .ls-section h4 {
            font-size: 18px;
            font-weight: 600;
        }

        .ls-section-head {
            display: none;
            align-items: center;
            gap: 9px;
            margin-bottom: 25px;
        }

        .ls-section-icon {
            width: 32px;
            height: 32px;
            border-radius: 9px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .ls-section-icon svg {
            width: 15px;
            height: 15px;
        }

        .icon-lesson {
            background: rgba(0, 137, 74, 0.12);
            color: var(--green-dark, var(--neon-cyan));
        }

        .icon-video {
            background: rgba(255, 107, 0, 0.12);
            color: var(--orange-warn, #ff6b00);
        }

        .icon-image {
            background: rgba(255, 215, 0, 0.12);
            color: #996600;
        }

        .icon-flash {
            background: rgba(0, 153, 204, 0.12);
            color: var(--blue-mid, var(--neon-cyan));
        }

        .icon-activity {
            background: rgba(155, 93, 229, 0.12);
            color: var(--purple-chip, var(--electric-purple));
        }

        .icon-quiz {
            background: rgba(0, 207, 255, 0.12);
            color: var(--blue-mid, var(--neon-cyan));
        }

        .ls-section-title {
            font-size: 13.5px;
            font-weight: 700;
            color: var(--page-text, var(--text-bright));
        }

        .ls-section-divider {
            flex: 1;
            height: 1px;
            background: var(--border, var(--panel-border));
        }

        .ls-section-count {
            font-size: 10px;
            color: var(--page-muted, var(--text-dim));
            background: var(--page-surface, #fff);
            border: 1px solid var(--page-border, var(--panel-border));
            padding: 2px 8px;
            border-radius: 99px;
        }

        .lesson-text-card {
            font-size: 14.5px;
            line-height: 1.85;
            color: var(--page-text, var(--text-bright));
            overflow-wrap: break-word;
            word-wrap: break-word;
            word-break: break-word;
            max-width: 100%;
            margin: 0 0 20px;
        }

        .lesson-text-card-title {
            font-size: 18px;
            font-weight: 700;
            color: var(--text-bright);
            margin: 0 0 10px;
        }

        .lesson-text-card p {
            margin: 0 0 10px;
        }

        .video-card {
            background: var(--page-card, #fff);
            border: 1px solid var(--page-border, var(--panel-border));
            border-radius: 14px;
            overflow: hidden;
            /* margin: 20px 0 20px; */
            margin: 1rem 0 20px;
            box-shadow: 0 1px 6px rgba(0, 0, 0, 0.05);
            transition: box-shadow .2s, transform .2s;
        }

        .video-card:hover {
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.09);
            transform: translateY(-2px);
        }

        .video-card-banner {
            height: 5px;
            background: linear-gradient(90deg, var(--orange-warn, #ff6b00), #FFAA44);
        }

        .video-card iframe {
            width: 100%;
            height: 350px;
            display: block;
            border: none;
        }

        .video-type-icon {
            width: 30px;
            height: 30px;
            border-radius: 8px;
            background: rgba(255, 107, 0, 0.10);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--orange-warn, #ff6b00);
            flex-shrink: 0;
        }

        .video-type-icon svg {
            width: 14px;
            height: 14px;
        }

        .video-card-title {
            font-size: 23px;
            color: var(--text-bright);
            font-weight: 700;
        }

        .img-grid {
            display: grid;
            width: 100%;
            /* grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); */
            gap: 14px;
            margin-top: 1rem;
            margin-bottom: 20px;
        }

        .img-grid.img-grid-2 {
            grid-template-columns: repeat(2, 1fr);
        }

        .img-grid.img-grid-1 {
            /* grid-template-columns: minmax(0, 480px) !important; */
            width: 100%;
            /* height: 301px; */
        }

        /* NEW — override .img-item's own 320px cap so single/pair images
   can actually use the wider grid track above */
        .img-grid-1 .img-item {
            /* max-width: 480px !important; */
            width: 100%;
            height: 400px;
            /* height: 301px; */
        }

        .img-grid-2 .img-item {
            /* max-width: 300px !important; */
            width: 100%;
        }

        .img-item img {
            width: 100%;
            height: 100%;
            display: block;
            object-fit: cover;
        }

        .img-item:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 26px rgba(0, 0, 0, 0.10);
            border-color: var(--page-border2, var(--panel-border));
        }

        .img-item-desc {
            font-size: 14.5px;
            color: var(--text-dim);
            margin: 0 0 16px;
            display: none;
        }

        .fc-grid {
            display: grid;
            /* grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); */
            grid-template-columns: repeat(4, 1fr);
            gap: 14px;
            margin: 20px 0 0;
        }

        .fc-item {
            height: 150px;
            perspective: 1000px;
            cursor: pointer;
        }

        .fc-inner {
            position: relative;
            width: 100%;
            height: 100%;
            transform-style: preserve-3d;
            transition: transform .45s cubic-bezier(.4, 0, .2, 1);
            border-radius: 12px;
        }

        .fc-item.flipped .fc-inner {
            transform: rotateY(180deg);
        }

        .fc-front,
        .fc-back {
            position: absolute;
            inset: 0;
            backface-visibility: hidden;
            border-radius: 12px;
            padding: 16px 18px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            border: 1.5px solid;
        }

        .fc-front {
            background: linear-gradient(135deg, #f0fdf4, #e8fbf0);
            border-color: #bbf7d0;
        }

        .fc-back {
            background: linear-gradient(135deg, #f5f3ff, #ede9fe);
            border-color: #ddd6fe;
            transform: rotateY(180deg);
        }

        .fc-label {
            font-size: 9px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .12em;
            display: block;
            margin-bottom: 8px;
            opacity: .55;
        }

        .fc-front .fc-label {
            color: #065f46;
        }

        .fc-back .fc-label {
            color: #5b21b6;
        }

        .fc-text {
            font-size: 11.5px;
            font-weight: 600;
            line-height: 1.45;
            display: block;
        }

        .fc-front .fc-text {
            color: #065f46;
        }

        .fc-back .fc-text {
            color: #4c1d95;
        }

        .fc-hint {
            font-size: 10px;
            color: #aaa;
            margin-top: 8px;
            display: block;
        }

        .callout-idea {
            border-radius: 12px;
            padding: 15px 18px;
            margin: 16px 0;
            display: flex;
            gap: 12px;
            align-items: flex-start;
        }

        .callout-idea.info {
            background: rgba(0, 153, 204, 0.07);
            border: 1px solid rgba(0, 153, 204, 0.2);
        }

        .callout.warning {
            background: rgba(255, 107, 0, 0.07);
            border: 1px solid rgba(255, 107, 0, 0.2);
        }

        .callout.success {
            background: rgba(0, 137, 74, 0.07);
            border: 1px solid rgba(0, 137, 74, 0.2);
        }

        .callout-idea .callout-icon {
            width: 30px;
            height: 30px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .callout .callout-icon {
            display: none;
        }

        .callout-idea.info .callout-icon {
            background: rgba(0, 153, 204, 0.15);
            color: var(--blue-mid, var(--neon-cyan));
        }

        .callout-idea.warning .callout-icon {
            background: rgba(255, 107, 0, 0.15);
            color: var(--orange-warn, #ff6b00);
        }

        .callout-idea.success .callout-icon {
            background: rgba(0, 137, 74, 0.15);
            color: var(--green-dark, var(--neon-cyan));
        }

        .callout-idea .callout-icon svg {
            width: 15px;
            height: 15px;
        }

        .callout-body .cb-title {
            font-size: 23px;
            font-weight: 700;
            margin: 10px 0 0;
        }

        .callout.info .cb-title {
            color: var(--text-bright);
        }

        .callout.warning .cb-title {
            color: var(--orange-warn, #ff6b00);
        }

        .callout.success .cb-title {
            color: var(--green-dark, var(--neon-cyan));
        }

        .callout-body p {
            font-size: 14.5px;
            color: var(--text-bright);
            margin: 0;
        }

        .activity-block {
            margin-bottom: 24px;
        }

        .activity-hero-card {
            margin-bottom: 16px;
            position: relative;
            overflow: hidden;
        }

        .activity-hero-card::before {
            content: "";
            position: absolute;
            inset: 0;
            background-image: linear-gradient(rgba(255, 255, 255, 0.06) 1px, transparent 1px), linear-gradient(90deg, rgba(255, 255, 255, 0.06) 1px, transparent 1px);
            background-size: 22px 22px;
        }

        .act-hero-tag {
            display: inline-block;
            align-items: center;
            gap: 6px;
            font-size: 11.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .06em;
            padding: 5px 12px;
            border-radius: 99px;
            background: rgba(0, 119, 204, 0.08);
            border: 1px solid var(--panel-border);
            color: var(--neon-cyan);
            white-space: nowrap;
        }

        .act-hero-title {
            position: relative;
            z-index: 1;
            font-size: 23px;
            font-weight: 700;
            color: var(--text-bright);
            margin: 10px 0 0;
        }

        .act-hero-desc {
            position: relative;
            z-index: 1;
            font-size: 14.5px;
            color: var(--text-bright);
            line-height: 1.55;
            /* margin-bottom: 12px; */
        }

        .act-meta-pills {
            position: relative;
            z-index: 1;
            display: none;
            gap: 7px;
            flex-wrap: wrap;
        }

        .meta-pill {
            font-size: 11px;
            font-weight: 600;
            padding: 4px 11px;
            border-radius: 99px;
        }

        .pill-white {
            background: rgba(255, 255, 255, 0.18);
            color: #fff;
        }

        .pill-green {
            background: rgba(0, 137, 74, 0.12);
            color: var(--green-dark, var(--neon-cyan));
            border: 1px solid rgba(0, 137, 74, 0.22);
        }

        .pill-orange {
            background: rgba(255, 107, 0, 0.10);
            color: var(--orange-warn, #ff6b00);
            border: 1px solid rgba(255, 107, 0, 0.22);
        }

        .pill-purple {
            background: rgba(155, 93, 229, 0.10);
            color: var(--purple-chip, var(--electric-purple));
            border: 1px solid rgba(155, 93, 229, 0.22);
        }

        .submitted-notice {
            display: flex;
            align-items: center;
            gap: 12px;
            background: rgba(0, 137, 74, 0.07);
            border: 1px solid rgba(0, 137, 74, 0.25);
            border-radius: 12px;
            padding: 16px 20px;
            margin-bottom: 16px;
        }

        .submitted-check {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            background: rgba(0, 137, 74, 0.12);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--green-dark, var(--neon-cyan));
            flex-shrink: 0;
        }

        .submitted-check svg {
            width: 18px;
            height: 18px;
        }

        .submitted-notice-text .sn-title {
            font-weight: 700;
            font-size: 13.5px;
            margin-bottom: 2px;
            color: var(--green-dark, var(--neon-cyan));
        }

        .submitted-notice-text .sn-sub {
            font-size: 12px;
            color: var(--page-muted, var(--text-dim));
        }

        .question-card {
            /* background: var(--page-card, #fff); */
            /* border: 1px solid var(--page-border, var(--panel-border)); */
            color: var(--text-light);
            background: var(--panel);
            border: 1px solid var(--panel-edge);
            border-radius: 12px;
            padding: 18px 20px;
            margin-bottom: 12px;
            box-shadow: 0 1px 4px rgba(0, 0, 0, 0.04);
            transition: box-shadow .2s;
        }

        .question-card:hover {
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.08);
        }

        .q-num-label {
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .07em;
            /* color: var(--neon-cyan); */
            color: #ffffff;
            margin-bottom: 7px;
        }

        .q-text {
            font-size: 14.5px;
            font-weight: 600;
            /* color: var(--page-text, var(--text-bright)); */
            color: #ffffff;
            line-height: 1.5;
            margin-bottom: 14px;
        }

        .mc-choice {
            display: flex;
            align-items: center;
            gap: 11px;
            padding: 11px 14px;
            border-radius: 9px;
            border: 1.5px solid var(--page-border, var(--panel-border));
            cursor: pointer;
            font-size: 13.5px;
            color: var(--page-text, var(--text-bright));
            margin-bottom: 8px;
            transition: border-color .18s, background .18s;
            user-select: none;
        }

        .mc-choice:hover {
            border-color: var(--purple-chip, var(--electric-purple));
            background: rgba(155, 93, 229, 0.05);
        }

        .mc-choice.selected {
            border-color: var(--purple-chip, var(--electric-purple));
            background: rgba(155, 93, 229, 0.08);
            color: #4c1d95;
        }

        .mc-letter {
            width: 26px;
            height: 26px;
            border-radius: 7px;
            background: var(--page-surface, #fff);
            border: 1px solid var(--page-border, var(--panel-border));
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 11.5px;
            color: var(--page-muted, var(--text-dim));
            flex-shrink: 0;
            transition: background .18s, color .18s;
        }

        .mc-choice.selected .mc-letter {
            background: var(--purple-chip, var(--electric-purple));
            color: #fff;
            border-color: var(--purple-chip, var(--electric-purple));
        }

        .review-choice {
            display: flex;
            align-items: center;
            gap: 11px;
            padding: 11px 14px;
            border-radius: 28px;
            /* border-width: 2px; */
            border: 2px solid var(--page-border, var(--panel-border));
            font-size: 13.5px;
            /* color: var(--page-text, var(--text-bright)); */
            /* color: #ffffff; */
            /* color: #ff4d6d; */
            margin-bottom: 8px;
            pointer-events: none;
        }

        .activity-answer {
            width: 100%;
            background: var(--page-card, #fff);
            border: 1.5px solid var(--page-border, var(--panel-border));
            border-radius: 9px;
            padding: 12px 14px;
            font-size: 14px;
            resize: vertical;
            min-height: 90px;
            color: var(--page-text, var(--text-bright));
            outline: none;
            transition: border-color .2s, box-shadow .2s;
            box-sizing: border-box;
        }

        .activity-answer:focus {
            border-color: var(--neon-cyan);
            box-shadow: 0 0 0 3px rgba(0, 119, 204, 0.12);
        }

        .quiz-hero-inner {
            position: relative;
            z-index: 1;
            margin: 0 0 30px;
        }

        .quiz-hero-tag {
            display: inline-block;
            align-items: center;
            gap: 6px;
            font-size: 11.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .06em;
            padding: 5px 12px;
            border-radius: 99px;
            background: rgba(0, 119, 204, 0.08);
            border: 1px solid var(--panel-border);
            color: var(--neon-cyan);
            white-space: nowrap;
        }

        .flash-hero-tag {
            display: inline-block;
            align-items: center;
            gap: 6px;
            font-size: 11.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .06em;
            padding: 5px 12px;
            border-radius: 99px;
            background: rgba(0, 119, 204, 0.08);
            border: 1px solid var(--panel-border);
            color: var(--neon-cyan);
            white-space: nowrap;
        }

        .quiz-hero-title {
            font-size: 23px;
            font-weight: 700;
            color: var(--text-bright);
            margin: 10px 0 0;
        }

        .quiz-hero-desc {
            font-size: 14.5px;
            color: var(--text-bright);
            margin: 0;
        }

        .quiz-stats-strip {
            display: none;
            gap: 18px;
            flex-wrap: wrap;
        }

        .quiz-stat {
            text-align: center;
        }

        .quiz-stat .qs-val {
            font-size: 20px;
            font-weight: 700;
            color: #fff;
        }

        .quiz-stat .qs-lbl {
            font-size: 10.5px;
            color: rgba(255, 255, 255, 0.55);
            margin-top: 2px;
        }

        .q-card {
            background: var(--page-card, #fff);
            border: 1px solid var(--page-border, var(--panel-border));
            border-radius: 12px;
            padding: 18px 20px;
            margin-bottom: 12px;
            box-shadow: 0 1px 4px rgba(0, 0, 0, 0.04);
        }

        .q-number {
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .07em;
            color: var(--blue-mid, var(--neon-cyan));
            margin-bottom: 7px;
        }

        .q-question {
            font-size: 14.5px;
            font-weight: 600;
            color: var(--page-text, var(--text-bright));
            line-height: 1.5;
            margin-bottom: 14px;
        }

        .q-choice {
            display: flex;
            align-items: center;
            gap: 11px;
            padding: 11px 14px;
            border-radius: 9px;
            border: 1.5px solid var(--page-border, var(--panel-border));
            cursor: pointer;
            font-size: 13.5px;
            color: var(--page-text, var(--text-bright));
            margin-bottom: 8px;
            transition: border-color .18s, background .18s;
            user-select: none;
        }

        .q-choice:hover {
            border-color: var(--blue-mid, var(--neon-cyan));
            background: rgba(0, 153, 204, 0.05);
        }

        .q-choice.selected {
            border-color: var(--blue-mid, var(--neon-cyan));
            background: rgba(0, 153, 204, 0.08);
        }

        .q-choice.selected .choice-letter {
            background: var(--blue-mid, var(--neon-cyan));
            color: #fff;
            border-color: var(--blue-mid, var(--neon-cyan));
        }

        .choice-letter {
            width: 26px;
            height: 26px;
            border-radius: 7px;
            background: var(--page-surface, #fff);
            border: 1px solid var(--page-border, var(--panel-border));
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 11.5px;
            color: var(--page-muted, var(--text-dim));
            flex-shrink: 0;
            transition: background .18s, color .18s;
        }

        .quiz-nav-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            margin-top: 18px;
            background: var(--page-card, #fff);
            border: 1px solid var(--page-border, var(--panel-border));
            border-radius: 12px;
            padding: 14px 18px;
        }

        .quiz-status {
            font-size: 14.5px;
            color: var(--page-muted, var(--text-dim));
            display: none;
        }

        .quiz-nav-btns {
            display: flex;
            gap: 8px;
            align-items: center;
        }

        .btn-qnav-prev {
            padding: 9px 18px;
            border-radius: 9px;
            background: var(--panel);
            border: 1px solid var(--panel-edge);
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.06), 0 1px 2px rgba(0, 0, 0, 0.04);
            color: var(--text-dim);
            font-size: 14.5px;
            font-weight: 600;
            transition: border-color .18s;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .btn-qnav-prev:hover {
            border-color: var(--blue-mid, var(--neon-cyan));
            color: var(--blue-mid, var(--neon-cyan));
        }

        .btn-qnav-next {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .btn-qnav-next,
        .btn-submit-quiz {
            padding: 9px 20px;
            border-radius: 9px;
            color: #04121c;
            letter-spacing: .04em;
            background: linear-gradient(90deg, var(--neon-light), var(--neon-green));
            box-shadow: 0 8px 24px rgba(51, 230, 255, .35);
            font-size: 14.5px;
            font-weight: 700;
            transition: transform .18s, box-shadow .18s;
            font-family: "Orbitron", sans-serif;
            text-transform: uppercase;
        }

        .btn-qnav-next:hover,
        .btn-submit-quiz:hover {
            transform: translateY(-1px);
        }

        .btn-qnav-next:disabled {
            opacity: .4;
            box-shadow: 0 8px 24px rgba(51, 230, 255, .35);
            cursor: not-allowed;
        }

        .page-indicator {
            font-size: 12.5px;
            color: var(--page-muted, var(--text-dim));
            display: none;
        }

        .lock-notice {
            display: none;
            align-items: center;
            gap: 9px;
            background: rgba(255, 107, 0, 0.07);
            border: 1px solid rgba(255, 107, 0, 0.25);
            border-radius: 10px;
            padding: 11px 16px;
            font-size: 13px;
            color: var(--orange-warn, #ff6b00);
            position: sticky;
            top: 0;
            z-index: 4;
            margin: 0 0 16px 0;
            border-radius: 0;
        }

        .lock-notice svg {
            width: 15px;
            height: 15px;
            flex-shrink: 0;
        }

        .db-lightbox {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(5, 13, 20, 0.9);
            z-index: 9999;
            align-items: center;
            justify-content: center;
            backdrop-filter: blur(6px);
        }

        .db-lightbox.open {
            display: flex;
        }

        .db-lightbox img {
            max-width: 90vw;
            max-height: 88vh;
            border-radius: 14px;
            box-shadow: 0 32px 80px rgba(0, 0, 0, 0.6);
        }

        .db-lightbox-close {
            position: absolute;
            top: 22px;
            right: 28px;
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: #fff;
            font-size: 18px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background .15s;
        }

        .db-lightbox-close:hover {
            background: rgba(255, 255, 255, 0.2);
        }

        .empty-state {
            text-align: center;
            padding: 80px 40px;
            color: var(--page-muted, var(--text-dim));
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-height: 300px;
        }

        .empty-state svg {
            width: 42px;
            height: 42px;
            margin-bottom: 14px;
            opacity: 0.35;
            display: block;
        }

        .empty-state p {
            font-size: 14px;
        }


        @media (max-width: 600px) {
            .lessons-topbar {
                padding: 0 16px;
            }

            .lessons-content-wrap {
                padding: 16px 16px 60px;
            }

            .module-hero {
                margin: 16px 16px 0;
            }

            .img-grid {
                grid-template-columns: 1fr 1fr;
            }

            .splash-card {
                max-width: 320px;
            }
        }

        .img-grid-header {
            margin-top: 1.5rem;
        }

        .img-grid-header .img-grid-title {
            font-size: 18px;
            font-weight: 700;
            color: var(--text-bright);
            margin: 0 0 4px;
            width: 100%;
            max-width: 1000px;
        }

        .img-grid-header .img-grid-meta {
            font-size: 13.5px;
            color: var(--text-dim);
            display: none;
        }

        :root {
            --qz-card-bg: #2b1b3d;
            --qz-blue: #3a6ea5;
            --qz-teal: #1f9e8f;
            --qz-orange: #e8a13c;
            --qz-pink: #d9506e;
        }

        .content-quiz-cta {
            display: flex;
            justify-content: start;
            margin: 10px 0 26px;
            position: relative;
        }

        .content-quiz-cta img {
            width: 240px;
            height: 260px;
        }

        .btn-take-quiz {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            color: #fff;
            font-size: 13.5px;
            font-weight: 700;
            padding: 8px 18px;
            border-radius: 99px;
            background-color: var(--neon-cyan);
            transition: transform .18s ease, box-shadow .18s ease;
        }

        .bubble-quiz .btn-take-quiz {
            opacity: 0;
            transform: translateY(6px);
            pointer-events: none;
            max-height: 0;
            margin-top: 0;
            overflow: hidden;
            transition: opacity .3s ease, transform .3s ease, max-height .3s ease, margin-top .3s ease;
        }

        .bubble-quiz .btn-take-quiz.btn-visible {
            opacity: 1;
            transform: translateY(0);
            pointer-events: auto;
            max-height: 40px;
            margin-top: 7px;
        }

        .btn-take-quiz:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 24px rgba(0, 119, 204, 0.3);
        }

        .btn-take-quiz:active,
        .btn-quiz-continue:active {
            transform: scale(.94);
        }

        .btn-take-quiz i {
            font-size: 12px;
        }

        .bubble-quiz .btn-quiz-continue {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            width: 100%;
            gap: 5px;
            color: var(--neon-cyan);
            font-size: 13.5px;
            font-weight: 700;
            text-decoration: underline;
            text-underline-offset: 3px;
            padding: 0;
            border-radius: 0;
            background: none;
            border: none;
            opacity: 0;
            transform: translateY(6px);
            pointer-events: none;
            max-height: 0;
            margin-top: 0;
            overflow: hidden;
            transition: opacity .3s ease, transform .3s ease, max-height .3s ease, margin-top .3s ease, color .18s ease;
        }

        .bubble-quiz .btn-quiz-continue.btn-visible {
            opacity: 1;
            transform: translateY(0);
            pointer-events: auto;
            max-height: 40px;
            margin-top: 7px;
        }

        .bubble-quiz .btn-quiz-continue:hover {
            color: var(--neon-blue);
        }

        .bubble-quiz .btn-quiz-continue i {
            font-size: 12.5px;
        }

        .bb-skip-typing {
            display: none;
            margin-top: 6px;
            font-size: 12.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .05em;
            color: var(--text-dim);
            opacity: 0.55;
            cursor: pointer;
            transition: opacity .15s ease, color .15s ease;
            justify-content: end;
        }

        .bb-skip-typing:hover {
            opacity: 1;
            color: var(--neon-cyan);
        }

        .qz-stage {
            margin: 0 auto;
        }

        .qz-counter {
            text-align: center;
            /* font-size: 12.5px; */
            /* font-size: 21px; */
            font-weight: 700;
            /* text-transform: uppercase; */
            letter-spacing: .06em;
            color: var(--text-dim);
            margin-bottom: 10px;
            position: relative;
        }

        .qz-counter h5 {
            position: absolute;
            top: 20px;
            left: 20px;
            font-weight: 600;
            font-size: 13px;
            text-transform: uppercase;
            color: var(--text-dim);
        }

        .qz-counter .arrange-category-text {
            letter-spacing: 0;
            font-size: 21px;
        }

        .qz-progress-track {
            height: 20px;
            border-radius: 99px;
            background: rgba(51, 230, 255, 0.12);
            overflow: hidden;
            margin-bottom: 24px;
        }

        .qz-progress-fill {
            height: 100%;
            border-radius: 99px;
            background-color: var(--arcade-cyan);
            transition: width .35s ease;
        }

        .qz-card {
            background: linear-gradient(160deg, var(--panel), #0a1230);
            border: 1px solid var(--panel-edge);
            border-radius: 20px;
            padding: 46px 36px;
            min-height: 170px;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            position: relative;
            margin-bottom: 22px;
        }

        .qz-card::before {
            content: "";
            position: absolute;
            top: -2px;
            left: -2px;
            right: -2px;
            bottom: -2px;
            border-radius: 18px;
            padding: 2px;
            background: linear-gradient(120deg, var(--neon-cyan), transparent 30%, transparent 70%, var(--neon-pink));
            -webkit-mask: linear-gradient(#000 0 0) content-box, linear-gradient(#000 0 0);
            -webkit-mask-composite: xor;
            mask-composite: exclude;
            opacity: .6;
            pointer-events: none;
        }

        .qz-question-text {
            color: #fff;
            font-size: 21px;
            font-weight: 700;
            line-height: 1.45;
        }

        .qz-zoom-icon {
            position: absolute;
            right: 20px;
            bottom: 16px;
            width: 34px;
            height: 34px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.14);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
        }

        .qz-zoom-icon svg {
            width: 15px;
            height: 15px;
        }

        .qz-choices {
            display: flex;
            flex-direction: column;
            gap: 14px;
        }

        .qz-choice-btn {
            display: flex;
            align-items: center;
            padding: 20px 22px;
            border-radius: 14px;
            /* color: var(--text-dim);
            border: 1px solid var(--border); */
            font-size: 15.5px;
            font-weight: 600;
            cursor: pointer;
            border: 1px solid transparent;
            transition: transform .15s ease, box-shadow .15s ease, filter .15s ease;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.06), 0 1px 2px rgba(0, 0, 0, 0.04);
            /* background-color: #ffffff; */
            color: var(--text-light);
            background: var(--panel);
            border: 1px solid var(--panel-edge);
            justify-content: space-between;
        }

        .qz-choice-btn.qz-review-choice {
            cursor: default;
            pointer-events: none;
        }

        .qz-choice-btn.qz-correct {
            /* border-color: #22c55e;
            background: rgba(34, 197, 94, 0.08);
            color: #15803d; */
            border: 2px solid var(--neon-green);
            background: rgba(57, 255, 158, .10);
            color: var(--neon-green);
        }

        .qz-choice-btn.qz-correct .qz-choice-letter {
            border: 2px solid var(--neon-green);
            background: rgba(57, 255, 158, .10);
            color: var(--neon-green);
        }

        .qz-choice-btn.qz-wrong {
            /* background: rgba(239, 68, 68, 0.08);
            color: #b91c1c; */
            border: 2px solid #ff4d6d;
            background: rgba(255, 77, 109, .10);
            color: #ff4d6d;
        }

        .qz-choice-btn.qz-wrong .qz-choice-letter {
            border: 2px solid #ff4d6d;
            color: #ff4d6d;
        }

        .qz-choice-btn:hover {
            transform: translateY(-2px);
            filter: brightness(1.06);
        }

        .qz-choice-btn.selected {
            background: rgba(0, 119, 204, 0.08);
            color: var(--neon-cyan);
        }

        .qz-choice-btn[data-color="0"] {
            /* border: 1px solid var(--border); */
        }

        .qz-choice-btn[data-color="1"] {
            /* border: 1px solid var(--border); */
        }

        .qz-choice-btn[data-color="2"] {
            /* border: 1px solid var(--border); */
        }

        .qz-choice-btn[data-color="3"] {
            /* border: 1px solid var(--border); */
        }

        .qz-choice-inner {
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .qz-choice-letter {
            width: 34px;
            height: 34px;
            min-width: 34px;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid var(--panel-edge, var(--border));
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 13px;
            color: var(--text-dim);
            flex-shrink: 0;
            transition: background .18s ease, color .18s ease, border-color .18s ease;
        }

        .qz-choice-btn.selected .qz-choice-letter {
            background-color: var(--neon-cyan);
            color: #fff;
            border-color: var(--neon-cyan);
        }

        .qz-choice-btn.qz-correct .qz-choice-letter {
            /* background-color: #22c55e; */
            /* color: #fff; */
            /* color: #22c55e; */
            /* border-color: #22c55e; */
            border: 2px solid var(--neon-green);
            color: var(--neon-green);
        }

        /* .qz-choice-btn.qz-wrong .qz-choice-letter {
            background-color: #ef4444;
            color: #fff;
            border-color: #ef4444;
        } */

        .qz-overlay.open .qz-choice-letter {
            /* background: rgba(255, 255, 255, 0.04);
            border-color: var(--panel-edge);
            color: var(--text-light); */
        }

        .qz-overlay .qz-choice-letter {
            background: rgba(255, 255, 255, 0.04);
            border-color: var(--panel-edge);
            color: var(--text-light);
        }

        .qz-overlay.open .qz-choice-btn.selected .qz-choice-letter {
            background-color: var(--arcade-cyan);
            color: var(--bg-deep);
            border-color: var(--arcade-cyan);
        }

        .qz-overlay {
            display: none;
            position: fixed;
            inset: 0;
            z-index: 99998;
            background: #ffffff;
            overflow-y: auto;
            padding: 30px 24px 30px;
            opacity: 0;
        }

        .qz-overlay.open {
            display: flex;
            flex-direction: row-reverse;
            /* BonBon (first in HTML) ends up on the right */
            align-items: flex-start;
            justify-content: center;
            gap: 50px;
            padding: 40px 60px;
            animation: qzOverlayIn .42s cubic-bezier(.2, .8, .2, 1) forwards;
            background: radial-gradient(circle at 15% 10%, rgba(51, 230, 255, 0.10), transparent 40%), radial-gradient(circle at 85% 90%, rgba(255, 46, 151, 0.10), transparent 40%), linear-gradient(180deg, var(--bg-deep) 0%, var(--bg-mid) 100%);
        }

        .BonBon-parent {
            position: sticky;
            top: 40px;
            flex-shrink: 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            width: 260px;
            /* margin-top: -100px; */
            align-self: flex-start;
            /* no longer stretches to match tall content — stays a fixed size */
            height: auto;
            max-height: 340px;
        }


        .bonbon-pole-wrap {
            order: 3;
            flex: 0 0 auto;
            /* fixed length instead of growing to fill all leftover space */
            width: 100%;
            height: 90px;
            display: flex;
            flex-direction: column;
            align-items: center;
            margin-top: 10px;
            margin-left: 20px;
        }

        .bonbon-pole {
            /* width: 14px; */
            width: 100%;
            height: 100%;
            /* position: absolute; */
            /* back to a real pole width, not 100% */
            /* flex: 1 1 auto; */
            /* grows to fill 100% of the wrap's height on its own */
            align-self: stretch;
            /* keep this — makes sure it fills top-to-bottom, not just centered */
            border-radius: 99px;
            background: linear-gradient(180deg, rgba(51, 230, 255, .55), rgba(51, 230, 255, .12));
            border: 1.5px solid rgba(51, 230, 255, .5);
            box-shadow: inset 0 0 10px rgba(51, 230, 255, .25), 0 0 14px rgba(51, 230, 255, .15);
        }

        .bonbon-spring-wrap {
            order: 3;
            height: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 3px;
            margin-top: -6px;
            animation: bonbonSpringSquash 2.4s ease-in-out infinite;
            transform-origin: top center;
        }

        .bonbon-spring-wrap span {
            display: block;
            width: 70px;
            height: 8px;
            border-radius: 50%;
            background: linear-gradient(180deg, rgba(51, 230, 255, .5), rgba(51, 230, 255, .15));
            border: 1.5px solid rgba(51, 230, 255, .5);
        }

        .bonbon-spring-wrap span:nth-child(2) {
            width: 58px;
        }

        .bonbon-spring-wrap span:nth-child(3) {
            width: 46px;
        }

        /* @keyframes bonbonSpringSquash {

            0%,
            100% {
                transform: scaleY(1);
            }

            50% {
                transform: scaleY(0.5);
            }
        } */

        .BonBon-parent img {
            width: 200px;
            height: auto;
            pointer-events: none;
            order: 2;
            /* image now comes after the bubble */
            animation: bonbonSpring 2.4s ease-in-out infinite;
        }

        /* 
        @keyframes bonbonSpring {

            0%,
            100% {
                transform: translateY(0) scale(1);
            }

            50% {
                transform: translateY(-14px) scale(1.03);
            }
        } */

        .speech-bubble.drop-drag {
            position: relative;
            left: auto;
            right: auto;
            top: auto;
            width: 100%;
            order: 1;
            /* bubble renders first, on top */
            margin-top: 0;
            /* margin-bottom: 16px; */
            margin-bottom: 30px;
            /* space now goes below instead of above */
            pointer-events: auto;
        }

        /* Flip the little arrow to point DOWN toward the robot, since the bubble is now above it */
        .speech-bubble.drop-drag::after {
            right: auto;
            left: 50%;
            top: auto;
            bottom: -6px;
            transform: translateX(-50%) rotate(45deg);
        }

        /* @keyframes bonbonSpring {

            0%,
            100% {
                transform: translateY(0) scale(1);
            }

            50% {
                transform: translateY(-14px) scale(1.03);
            }
        } */

        .qz-overlay #section-quizzes,
        .qz-overlay #section-activity-stage {
            max-width: 700px;
            width: 100%;
            margin: 0;
        }

        .qz-overlay #drop-drag {
            max-width: 800px;
            width: 100%;
            /* margin: 0 auto; */
        }

        /* #ddOverlay {
            position: relative;
        } */

        /* .speech-bubble.drop-drag {
            position: absolute;
            left: auto;
            top: auto;
            width: 100%;
            margin-top: 16px;
            pointer-events: auto;
        } */

        /* .BonBon-parent {
            position: absolute;
            left: 40px;
            top: 50%;
            transform: translateY(-50%);
            display: flex;
            flex-direction: column;
            align-items: center;
            width: 260px;
            z-index: 2;
            pointer-events: none;
        }

        .BonBon-parent img {
            width: 200px;
            height: auto;
            pointer-events: none;
        }

        .speech-bubble.drop-drag {
            position: relative;
            left: auto;
            top: auto;
            width: 100%;
            margin-top: 16px;
            pointer-events: auto;
        }

        .speech-bubble.drop-drag::after {
            right: auto;
            left: 50%;
            top: -6px;
            transform: translateX(-50%) rotate(45deg);
        } */

        .qz-overlay.open::before {
            content: "";
            position: fixed;
            inset: 0;
            background-image: linear-gradient(rgba(51, 230, 255, 0.05) 1px, transparent 1px), linear-gradient(90deg, rgba(51, 230, 255, 0.05) 1px, transparent 1px);
            background-size: 36px 36px;
            mask-image: radial-gradient(circle at 50% 40%, black 10%, transparent 75%);
            pointer-events: none;
            z-index: 0;
        }

        .qz-overlay.qz-closing {
            animation: qzOverlayOut .28s ease forwards;
        }

        @keyframes qzOverlayIn {
            from {
                opacity: 0;
                transform: translateY(28px) scale(.97);
            }

            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        @keyframes qzOverlayOut {
            from {
                opacity: 1;
                transform: translateY(0) scale(1);
            }

            to {
                opacity: 0;
                transform: translateY(20px) scale(.97);
            }
        }

        .qz-overlay #section-quizzes {
            max-width: 800px;
            margin: 0 auto;
        }

        /* .dd-nav-back {
            max-width: 800px;
            margin: 0 auto;
        }

        .dd-footer {
            max-width: 800px;
            margin: 0 auto;
        }

        .dd-parent-header {
            max-width: 800px;
            margin: 0 auto;
        } */

        /* .qz-overlay #drop-drag{
            max-width: 800px;
            margin: 0 auto;
        } */

        .qz-overlay.open #section-quizzes {
            animation: qzContentUp .45s cubic-bezier(.2, .8, .2, 1) .05s both;
        }

        @keyframes qzContentUp {
            from {
                opacity: 0;
                transform: translateY(16px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .btn-exit-quiz {
            display: inline-flex;
            gap: 7px;
            font-size: 14px;
            font-weight: 600;
            background: var(--panel);
            border: 1px solid var(--panel-edge);
            color: var(--neon-cyan);
            width: 40px;
            height: 40px;
            border-radius: 10px;
            justify-content: center;
            align-items: center;
            margin-bottom: 20px;
            transition: border-color .15s ease, color .15s ease, transform .15s ease;
        }

        .btn-exit-quiz:hover {
            border-color: var(--neon-cyan);
            color: var(--neon-cyan);
            transform: translateX(-2px);
        }

        .qz-nav-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-top: 26px;
        }

        .qz-results {
            max-width: 800px;
            margin: 40px auto 0;
        }

        .qz-results h2 {
            font-size: 21px;
            text-align: center;
            font-weight: 600;
        }

        .qz-result-card {
            background-color: #ffffff;
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 20px 22px;
            margin: 25px 0 16px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.06), 0 1px 2px rgba(0, 0, 0, 0.04);
        }

        .qz-result-label {
            font-size: 15px;
            font-weight: 700;
            color: var(--text-bright);
            margin-bottom: 14px;
        }

        .qz-accuracy-row {
            position: relative;
        }

        .qz-accuracy-track {
            height: 22px;
            border-radius: 99px;
            background: rgba(51, 230, 255, 0.12);
            overflow: hidden;
        }

        .qz-accuracy-fill {
            height: 100%;
            border-radius: 99px;
            background-color: var(--arcade-cyan);
            transition: width .8s ease;
        }

        .qz-accuracy-pct {
            position: absolute;
            top: 50%;
            right: -6px;
            transform: translateY(-50%);
            font-size: 12.5px;
            font-weight: 700;
            color: var(--neon-cyan);
            background: #fff;
            border: 1px solid var(--border);
            padding: 3px 10px;
            border-radius: 99px;
        }

        .qz-result-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 8px;
        }

        .qz-result-count {
            font-size: 12px;
            color: var(--text-dim);
        }

        .qz-stat-pills {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .qz-stat-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 12.5px;
            font-weight: 700;
            padding: 6px 14px;
            border-radius: 99px;
        }

        .qz-stat-pill.pill-correct {
            border: 2px solid var(--neon-green);
            background: rgba(57, 255, 158, .10);
            color: var(--neon-green);
        }

        .qz-stat-pill.pill-incorrect {
            border: 2px solid #ff4d6d;
            background: rgba(255, 77, 109, .10);
            color: #ff4d6d;
        }

        .qz-results-actions {
            display: flex;
            justify-content: end;
            margin-top: 20px;
        }

        .qz-nav-row #qzPrevBtn {
            display: inline-flex;
        }

        .btn-qnav-prev .fa {
            font-size: 13.5px;
        }

        .qz-nav-row #qzNextBtn {
            margin-left: auto;
        }

        .btn-qnav-next .fa {
            font-size: 13.5px;
        }

        .qz-overlay.open .btn-exit-quiz {
            /* color: var(--arcade-cyan); */
            color: #3B2A1A;
            position: relative;
            z-index: 1;
        }

        .qz-overlay.open .qz-counter {
            /* color: var(--arcade-cyan); */
            color: #ffffff;
            /* font-size: 21px; */
            /* font-size: 15.5px; */
            position: relative;
            z-index: 1;
        }

        .qz-overlay.open .qz-stage,
        .qz-overlay.open .qz-results {
            position: relative;
            z-index: 1;
        }

        /* .qz-overlay.open .qz-choice-btn {
            color: var(--text-light);
            background: var(--panel);
            border: 1px solid var(--panel-edge);
        } */

        .qz-overlay.open .qz-choice-btn.selected {
            background: rgba(51, 230, 255, 0.12);
            color: var(--arcade-cyan);
            border-color: var(--arcade-cyan);
        }

        .qz-overlay.open .btn-qnav-prev {
            color: #d8e6f5;
            background: var(--panel);
            border: 1px solid var(--panel-edge);
            font-family: "Orbitron", sans-serif;
            text-transform: uppercase;
        }

        #qzResultsBackBtn {
            color: #04121c;
            letter-spacing: .04em;
            background: linear-gradient(90deg, var(--neon-light), var(--neon-green));
            box-shadow: 0 8px 24px rgba(51, 230, 255, .35);
        }

        .qz-overlay.open .quiz-status {
            color: #d8e6f5;
        }

        .qz-overlay.open .qz-result-card {
            background-color: rgba(255, 255, 255, 0.05);
            border-color: rgba(51, 230, 255, 0.2);
        }

        .qz-overlay.open .qz-result-label,
        .qz-overlay.open .qz-results h2 {
            color: #ffffff;
        }

        .qz-overlay.open .qz-result-count {
            color: #d8e6f5;
        }

        .qz-overlay.open .qz-accuracy-pct {
            background: rgba(255, 255, 255, 0.08);
            color: var(--arcade-cyan);
            border-color: rgba(51, 230, 255, 0.3);
        }

        .qz-activity-textarea {
            width: 100%;
            /* max-width: 560px; */
            min-height: 150px;
            /* margin: 0 auto; */
            display: block;
            border-radius: 12px;
            padding: 14px 16px;
            font-size: 14.5px;
            resize: vertical;
            border: 1.5px solid var(--page-border, var(--panel-border));
            background: var(--page-card, #fff);
            color: var(--page-text, var(--text-bright));
            outline: none;
            transition: border-color .2s, box-shadow .2s;
        }

        .qz-activity-textarea:focus {
            border-color: var(--neon-cyan);
            box-shadow: 0 0 0 3px rgba(0, 119, 204, 0.12);
        }

        .qz-overlay.open .qz-activity-textarea {
            background: var(--panel);
            border-color: var(--panel-edge);
            color: var(--text-light);
        }

        .qz-overlay.open .qz-activity-textarea:focus {
            border-color: var(--arcade-cyan);
            box-shadow: 0 0 0 3px rgba(51, 230, 255, 0.15);
        }

        .qz-overlay.open #section-activity-stage {
            max-width: 800px;
            margin: 0 auto;
        }

        /* ============ GAME-STYLE DRAG & DROP ============ */
        .dd-board {
            /* max-width: 1000px; */
            /* margin: 0 auto; */
            position: relative;
        }

        .dd-hud {
            display: none;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 18px;
            flex-wrap: wrap;
        }

        .dd-hud-title {
            display: flex;
            align-items: center;
            gap: 10px;
            font-family: "Orbitron", sans-serif;
            font-size: 15px;
            font-weight: 700;
            color: var(--text-light);
            letter-spacing: .03em;
        }

        .dd-hud-title i {
            color: var(--arcade-cyan);
            font-size: 18px;
        }

        .dd-hud-stats {
            display: flex;
            gap: 10px;
        }

        .dd-hud-pill {
            display: flex;
            align-items: center;
            gap: 6px;
            padding: 6px 14px;
            border-radius: 99px;
            font-size: 12.5px;
            font-weight: 700;
            font-family: "Orbitron", sans-serif;
        }

        .dd-hud-pill.streak {
            background: rgba(255, 170, 0, 0.12);
            border: 1.5px solid rgba(255, 170, 0, 0.35);
            color: #ffb020;
        }

        .dd-hud-pill.score {
            background: rgba(57, 255, 158, 0.1);
            border: 1.5px solid rgba(57, 255, 158, 0.3);
            color: var(--neon-green);
        }

        .dd-board-header {
            margin-bottom: 20px;
        }

        .dd-puzzle-board {
            display: flex;
            justify-content: space-between;
            flex-direction: row-reverse;
            /* align-items: center */
            /* flex-direction: column; */
            gap: 28px;
            max-width: 800px;
            margin: 40px auto 0;
        }

        .dd-target-row,
        .dd-item-row {
            /* display: grid; */
            /* grid-template-columns: repeat(5, max-content); */
            display: flex;
            flex-direction: column;
            justify-content: center;
            width: 100%;
            gap: 16px;
        }

        .dd-target-row h5,
        .dd-item-row h5 {
            font-size: 16px;
            margin: 0;
            color: #ffffff;
            font-weight: 600;
        }

        .dd-item-row {
            /* max-width: 800px; */
            /* margin: 0 auto; */
        }

        .dd-target-card {
            /* width: 150px; */
            width: 100%;
            display: flex;
            flex-direction: column;
            align-items: stretch;
            transition: transform .15s ease;
        }

        .dd-target-card.drag-over {
            transform: scale(1.03);
        }

        .dd-target-visual {
            height: 100px;
            border-radius: 14px 14px 0 0;
            background: var(--panel);
            border: 1.5px solid var(--panel-edge);
            border-bottom: none;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }

        .dd-target-visual img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .dd-target-visual i {
            font-size: 32px;
            color: var(--arcade-cyan);
        }

        .dd-card-label {
            text-align: left;
            font-size: 15.5px;
            font-weight: 700;
            /* color: var(--text-light); */
            /* color: #3B2A1A; */
            /* color: #75603F; */
            color: #3B2A1A;
            padding: 0;
            border-bottom: none;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .dd-socket {
            min-height: 64px;
            /* border: 1.5px dashed var(--panel-edge); */
            /* border-radius: 0 0 14px 14px; */
            border-radius: 14px;
            /* background: rgba(255, 255, 255, 0.015); */
            background-color: #ffe8c2;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 6px;
            transition: border-color .18s ease, background .18s ease;
        }

        .dd-target-card.drag-over .dd-socket {
            border-color: #6b4423;
            background: rgba(219, 160, 95, 0.22);
        }

        .dd-socket-slot {
            width: 100%;
            display: flex;
            /* flex-wrap: wrap; */
            gap: 6px;
            justify-content: center;
            border: 2px dashed #8a5a33;
        }

        .dd-socket-slot:empty::before {
            content: attr(data-placeholder);
            font-size: 14.5px;
            font-style: italic;
            color: var(--text-dim);
            opacity: 0.55;
        }

        .dd-target-card.solved .dd-target-visual,
        .dd-target-card.solved .dd-socket {
            border-color: var(--neon-green);
        }

        .dd-target-card.solved .dd-target-label {
            color: var(--neon-green);
        }

        .dd-target-card.zone-shake {
            animation: ddZoneShake .4s ease;
        }

        @keyframes ddZoneShake {

            0%,
            100% {
                transform: translateX(0);
            }

            25% {
                transform: translateX(-6px);
            }

            50% {
                transform: translateX(6px);
            }

            75% {
                transform: translateX(-4px);
            }
        }

        .dd-card {
            width: 100%;
            /* max-width: 250px; */
            max-width: 253px;
            /* max-width: calc(100% / 3); */
            height: 64px;
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px 14px;
            background: #dba05f;
            border: 2.5px solid #3B2A1A;
            border-radius: 14px;
            box-shadow: 0 4px 0 #a06b31, 0 6px 12px rgba(0, 0, 0, .25);
            cursor: grab;
            transition: transform .15s ease, box-shadow .15s ease;
            user-select: none;
        }

        .dd-card-placeholder {
            /* width: 140px; */
            width: 100%;
            /* max-width: 320px; */
            max-width: 250px;
            /* height: 130px; */
            height: 82px;
            border: 2.5px dashed #dba05f;
            background: rgba(219, 160, 95, 0.12);
            box-shadow: inset 0 3px 10px rgba(0, 0, 0, .35);
            border-radius: 14px;
            flex-shrink: 0;
        }

        .dd-card.selected {
            border-color: #3B2A1A;
            box-shadow: 0 0 0 3px rgba(138, 90, 51, .45), 0 6px 0 #a06b31, 0 8px 16px rgba(0, 0, 0, .25);
            transform: translateY(-2px);
        }

        .dd-target-card.selectable-target {
            cursor: pointer;
        }

        .dd-card:active {
            cursor: grabbing;
        }

        .dd-card:hover {
            border-color: #3B2A1A;
            box-shadow: 0 6px 0 #a06b31, 0 8px 16px rgba(0, 0, 0, .25);
            transform: translateY(-2px);
        }

        .dd-card.dragging {
            opacity: .25;
        }

        .dd-card.locked {
            cursor: default;
            border-color: var(--arcade-cyan);
            /* width: 100px; */
            width: 100%;
        }

        .dd-card.locked:hover {
            transform: none;
        }

        .dd-card.shake-wrong {
            animation: ddShakeWrong .45s ease;
            border-color: #ff4d6d !important;
        }

        @keyframes ddShakeWrong {

            0%,
            100% {
                transform: translateX(0);
            }

            20% {
                transform: translateX(-8px);
            }

            40% {
                transform: translateX(7px);
            }

            60% {
                transform: translateX(-5px);
            }

            80% {
                transform: translateX(3px);
            }
        }

        .dd-card-visual {
            width: 44px;
            height: 44px;
            flex-shrink: 0;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px dashed #3B2A1A;
            background: rgba(255, 255, 255, .18);
        }

        .dd-card-visual img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .dd-card-visual i {
            font-size: 20px;
            /* color: var(--arcade-cyan); */
            color: #3B2A1A;
        }

        .dd-card-subtitle {
            text-align: left;
            font-size: 11.5px;
            color: var(--text-dim);
            opacity: .65;
            padding: 0;
            line-height: 1.3;
        }

        .dd-card-text {
            display: flex;
            flex-direction: column;
            min-width: 0;
        }

        .dd-card.locked,
        .dd-card.locked .dd-card-visual i,
        .dd-card.locked .dd-card-label {
            border-color: #3B2A1A;
            color: #3B2A1A;
        }

        .dd-item-row[data-role="bank"] .dd-card .dd-card-label {
            white-space: normal;
            line-height: 1.25;
        }

        .dd-card.dd-wrong {
            border-color: #ff4d6d !important;
        }

        .dd-card.dd-wrong .dd-card-visual i,
        .dd-card.dd-wrong .dd-card-label {
            color: #ff4d6d;
        }

        .dd-target-card.dd-wrong-zone .dd-socket {
            border-color: #ff4d6d;
        }

        .dd-question-card {
            background: linear-gradient(160deg, var(--panel), #0a1230);
            border: 1px solid var(--panel-edge);
            border-radius: 20px;
            padding: 46px 36px;
            min-height: 170px;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            position: relative;
            margin-bottom: 22px;
        }

        .dd-question-text {
            color: #fff;
            font-size: 21px;
            font-weight: 600;
            line-height: 1.5;
        }

        .dd-results {
            max-width: 800px;
            /* margin: 20px auto 0; */
        }

        .dd-results h2 {
            font-size: 21px;
            color: #ffffff;
            font-weight: 600;
            text-align: center;
        }

        .dd-review-list {
            margin-top: 16px;
        }

        .dd-review-list .arr-item {
            height: 78px;
        }

        .dd-review-section {
            width: 100%;
            max-width: 800px;
            /* margin: 0 auto; */
        }

        .dd-card.placed {
            border-color: #3B2A1A;
            width: 100%;
        }

        .dd-card.placed:hover {
            box-shadow: 0 6px 16px rgba(51, 230, 255, .25);
        }

        .dd-card-remove {
            position: absolute;
            top: -6px;
            right: -6px;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            background: #ff4d6d;
            color: #fff;
            font-size: 13px;
            line-height: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid var(--panel);
            cursor: pointer;
            z-index: 2;
            display: none;
        }

        .dd-card-remove:hover {
            background: #e0334f;
        }

        .dd-target-card.has-items .dd-target-visual {
            border-color: var(--arcade-cyan);
            background: rgba(51, 230, 255, 0.12);
            border-style: solid;
            box-shadow: 0 0 0 2px rgba(51, 230, 255, 0.25) inset;
        }

        .dd-target-card.has-items .dd-socket {
            /* border-style: solid; */
            border-width: 2px;
            /* border-color: var(--arcade-cyan); */
            /* border-color: #8a5a33; */
            border-style: dashed;
            border-color: #6b4423;
            ;
            /* background: rgba(51, 230, 255, 0.14); */
            /* box-shadow: 0 0 14px rgba(51, 230, 255, 0.25); */
            transition: background .18s ease, border-color .18s ease, box-shadow .18s ease;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .dd-target-card.has-items .dd-target-label {
            color: var(--arcade-cyan);
        }

        .dd-target-card .dd-socket .dd-target-label {
            /* width: 140px; */
            width: 50%;
            font-size: 14.5px;
            margin-left: 10px;
            color: #3B2A1A;
            /* color: #ffffff; */
            /* color: #3B2A1A; */
            font-weight: 600;
        }

        .arr-list {
            display: flex;
            flex-direction: column;
            gap: 0;
            width: 100%;
            margin: 20px 0 0;
        }

        .arr-row {
            display: flex;
            align-items: stretch;
            gap: 14px;
            cursor: grab;
            transition: none;
            /* background: var(--panel); */
        }

        .arr-row.arr-drop-pulse .arr-item {
            animation: arrDropPulse .45s ease;
        }

        @keyframes arrDropPulse {
            0% {
                border-color: var(--arcade-cyan);
                box-shadow: 0 0 0 0 rgba(51, 230, 255, .5);
                transform: scale(1.03);
            }

            100% {
                border-color: var(--panel-edge);
                box-shadow: 0 0 0 10px rgba(51, 230, 255, 0);
                transform: scale(1);
            }
        }

        .arr-row.arr-drop-target {
            position: relative;
        }

        .arr-row.arr-drop-target::before {
            content: '';
            position: absolute;
            left: 48px;
            right: 0;
            top: -7px;
            height: 3px;
            border-radius: 3px;
            background-color: var(--arcade-cyan);
            box-shadow: 0 0 8px rgba(51, 230, 255, .6);
        }

        .arr-row:active {
            cursor: grabbing;
        }

        .arr-row.dragging {
            opacity: .3;
        }

        .arr-timeline-col {
            position: relative;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            width: 34px;
            flex-shrink: 0;
        }

        .arr-circle-num {
            position: relative;
            z-index: 999;
            width: 40px;
            height: 40px;
            min-width: 34px;
            border-radius: 50%;
            background: var(--panel);
            border: 1.5px solid var(--panel-edge);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 14px;
            color: var(--text-light);
        }

        .arr-list.arr-locked .arr-row {
            cursor: default;
        }

        .arr-list.arr-locked .arr-item {
            cursor: default;
            opacity: .85;
        }

        .arr-list.arr-locked .arr-item-grip {
            opacity: .2;
        }

        .arr-list.arr-locked .arr-item-controls {
            opacity: .35;
        }

        .arr-connector-line {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translateX(-50%);
            width: 2px;
            height: calc(50% + 12px);
            background: var(--panel-edge);
            z-index: 0;
        }

        .arr-list.arr-locked .arr-circle-num {
            border-color: var(--arcade-cyan);
            background: var(--panel);
            /* solid instead of translucent */
            color: var(--arcade-cyan);
            box-shadow: 0 0 8px rgba(51, 230, 255, .3);
            z-index: 999;
        }

        .arr-list.arr-locked .arr-item {
            border-color: var(--arcade-cyan);
            box-shadow: 0 0 8px rgba(51, 230, 255, .3);
        }

        .arr-list.arr-locked .arr-item .arr-item-text {
            color: var(--arcade-cyan);
        }

        .arr-list.arr-locked .arr-item .arr-item-grip {
            color: var(--arcade-cyan);
        }

        .arr-list.arr-locked .arr-connector-line {
            background-color: var(--arcade-cyan);
            box-shadow: 0 0 6px rgba(51, 230, 255, .35);
        }

        .arr-item {
            flex: 1;
            display: flex;
            align-items: center;
            gap: 14px;
            color: var(--text-light);
            background: var(--panel);
            border: 1px solid var(--panel-edge);
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.06), 0 1px 2px rgba(0, 0, 0, 0.04);
            border-radius: 14px;
            padding: 14px 16px;
            margin-bottom: 12px;
            transition: transform .15s ease, box-shadow .15s ease, border-color .15s ease;
        }

        .arr-row:hover .arr-item {
            border-color: var(--arcade-cyan);
            box-shadow: 0 6px 16px rgba(51, 230, 255, .15);
        }

        .arr-item-grip {
            color: var(--text-dim);
            opacity: .5;
            flex-shrink: 0;
        }

        .arr-item-text {
            flex: 1;
            font-size: 15.5px;
            font-weight: 600;
            color: var(--text-light);
        }

        .arr-item-controls {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .arr-item-btn {
            width: 26px;
            height: 22px;
            border-radius: 6px;
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid var(--panel-edge);
            color: var(--text-light);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            cursor: pointer;
            transition: background .15s ease, color .15s ease;
        }

        .arr-item-btn:hover {
            background: var(--arcade-cyan);
            color: #04121c;
        }

        .arr-item-btn:disabled {
            opacity: .3;
            cursor: not-allowed;
        }

        .arr-item-btn:disabled:hover {
            background: rgba(255, 255, 255, 0.06);
            color: var(--text-light);
        }

        #arr-section {
            width: 100%;
            max-width: 800px;
        }

        #cp-section {
            width: 100%;
            max-width: 800px;
        }

        .arr-counter {
            /* text-align: center;
            margin-bottom: 18px; */
            background: linear-gradient(160deg, var(--panel), #0a1230);
            border: 1px solid var(--panel-edge);
            border-radius: 20px;
            padding: 46px 36px;
            min-height: 170px;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            position: relative;
            margin-bottom: 22px;
            font-size: 21px;
        }

        #dd-section {
            width: 100%;
            max-width: 800px;
        }

        .arr-category-badge {
            /* display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 11.5px;  
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .05em;
            padding: 6px 14px;
            border-radius: 99px;
            background: rgba(51, 230, 255, 0.12);
            border: 1px solid rgba(51, 230, 255, 0.35);
            color: var(--arcade-cyan); */
            color: #ffffff;
            font-size: 17px;
            font-weight: 600;
            /* margin-bottom: 14px; */
        }

        #arr-review-section {
            width: 100%;
            max-width: 800px;
        }

        #cp-review {
            width: 100%;
            max-width: 800px;
        }

        .dd-ghost {
            border: 2px dashed #8a5a33;
            background: rgba(219, 160, 95, 0.28);
            border-radius: 14px;
        }

        @keyframes ddGhostPulse {

            0%,
            100% {
                opacity: .45;
            }

            50% {
                opacity: 1;
            }
        }

        .dd-target-card.dd-just-filled .dd-socket {
            animation: ddFillPulse .5s ease;
        }

        @keyframes ddFillPulse {
            0% {
                box-shadow: 0 0 0 0 rgba(138, 90, 51, .55);
            }

            100% {
                box-shadow: 0 0 0 14px rgba(138, 90, 51, 0);
            }
        }

        .cp-board {
            position: relative;
            margin: 22px 0 0;
        }

        .cp-columns {
            position: relative;
            display: flex;
            justify-content: space-between;
            gap: 90px;
            max-width: 800px;
            margin: 30px auto 0;
        }

        .cp-lines-svg {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: 1;
            overflow: visible;
        }

        .cp-column {
            position: relative;
            z-index: 2;
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        .cp-column h5 {
            font-size: 16px;
            color: #ffffff;
            font-weight: 600;
            margin: 0 0 6px;
        }

        .cp-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 16px 18px;
            border-radius: 14px;
            background: var(--panel);
            width: 100%;
            max-width: 300px;
            border: 1.5px solid var(--panel-edge);
            color: var(--text-light);
            font-size: 14.5px;
            font-weight: 600;
            transition: transform .15s ease, border-color .15s ease, box-shadow .15s ease;
            user-select: none;
        }

        .cp-column[data-role="right"] .cp-item {
            margin-left: auto;
        }

        .cp-item .cp-dot {
            width: 16px;
            height: 16px;
            border-radius: 50%;
            border: 2px solid var(--panel-edge);
            background: var(--panel);
            flex-shrink: 0;
            cursor: grab;
            transition: background .15s ease, border-color .15s ease, transform .15s ease;
        }

        .cp-item .cp-dot:active {
            cursor: grabbing;
        }

        .cp-item.cp-dragging-from .cp-dot,
        .cp-item.cp-linked .cp-dot {
            transform: scale(1.15);
        }

        .cp-item.cp-review-correct {
            border-color: var(--neon-green);
            background: rgba(57, 255, 158, .08);
        }

        .cp-item.cp-review-wrong {
            border-color: #ff4d6d;
            background: rgba(255, 77, 109, .08);
        }

        .cp-list.cp-locked .cp-dot {
            cursor: default;
            opacity: .6;
        }

        .cp-item.cp-confirmed {
            border-color: var(--arcade-cyan);
            color: var(--arcade-cyan);
        }

        /* ============ DRAG & DROP — CARDS ON TOP, BOX BELOW ============ */
        .dd-puzzle-board {
            display: flex;
            flex-direction: column;
            gap: 30px;
            max-width: 800px;
            margin: 10px auto 0;
        }

        /* Top row: the 3 cards side by side */
        .dd-item-row[data-role="bank"] {
            display: flex;
            flex-direction: row;
            flex-wrap: wrap;
            justify-content: center;
            align-items: center;
            gap: 18px;
            min-height: 80px;
        }

        .dd-item-row[data-role="bank"] .dd-card,
        .dd-item-row[data-role="bank"] .dd-card-placeholder {
            /* flex: 0 0 220px; */
            /* width: 220px; */
            /* max-width: 220px; */
            width: 100%;
            /* height: 64px; */
            height: 80px;
        }

        /* The big box */
        .dd-drop-box {
            /* background: linear-gradient(160deg, var(--panel), #0a1230); */
            /* border: 1px solid var(--panel-edge); */
            border-radius: 20px;
            /* padding: 70px 22px 26px; */
            /* padding: 90px 22px 90px; */
            padding: 0 22px;
            height: 311px;
            display: flex;
            justify-content: center;
            align-items: center;
            /* box-shadow: 0 10px 30px rgba(0, 0, 0, .25); */
            /* background: var(--note-bg, #fff6e5); */
            background: #f7f0dc;
            /* border: 10px solid #8a5a33; */
            border: none;
            box-shadow: 0 14px 34px rgba(0, 0, 0, .35), inset 0 0 0 1px rgba(59, 42, 26, .08);
            /* color: #3b2a1a; */
            /* box-shadow: 0 6px 12px rgba(0, 0, 0, .22); */
            margin: 20px 0 0;
        }

        /* Drop slots side by side inside the box */
        .dd-drop-box .dd-target-row {
            display: grid;
            /* minmax(0, 1fr) = every category box is EXACTLY the same width,
               no matter how long the dropped item's name is */
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 16px;
            width: 100%;
        }

        .dd-drop-box .dd-target-card,
        .dd-drop-box .dd-socket,
        .dd-drop-box .dd-socket-slot {
            min-width: 0;
        }

        .dd-target-card .dd-socket,
        .dd-target-card.has-items .dd-socket {
            flex-direction: column;
            align-items: stretch;
            justify-content: flex-start;
            gap: 10px;
            /* min-height: 130px; */
            min-height: 160px;
            padding: 12px;
            border-radius: 14px;
        }

        .dd-target-card .dd-socket {
            background: transparent;
            border: 2.5px dashed #8a6d4a;
            border-radius: 6px;
            min-height: 160px;
            box-shadow: none;
        }

        .dd-target-card .dd-socket .dd-target-label {
            width: 100%;
            margin: 0;
            text-align: center;
            font-size: 13.5px;
            font-weight: 700;
            /* color: #d8e6f5; */
            color: #3B2A1A;
            white-space: normal;
        }

        .dd-socket-slot {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        /* A card that's been dropped fills its slot */
        .dd-socket-slot .dd-card {
            width: 100%;
            max-width: 90%;
            height: auto;
            min-height: 70px;
            min-width: 0;
        }

        /* Long names wrap inside the dropped card (full name shown, card grows
           taller) instead of stretching the box or being cut to "Keybo..." */
        .dd-socket-slot .dd-card .dd-card-text {
            flex: 1;
            min-width: 0;
        }

        .dd-socket-slot .dd-card .dd-card-label {
            white-space: normal;
            overflow-wrap: anywhere;
            word-break: break-word;
            text-overflow: clip;
            line-height: 1.25;
            overflow: visible;
        }

        .dd-socket-slot .dd-card {
            padding-top: 10px;
            padding-bottom: 10px;
        }

        .dd-socket-slot .dd-ghost {
            width: 100%;
            height: 70px;
        }

        .dd-nav-row {
            max-width: 800px;
            margin: 30px auto 0;
        }

        @media (max-width: 760px) {
            .dd-drop-box .dd-target-row {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 480px) {
            .dd-drop-box .dd-target-row {
                grid-template-columns: minmax(0, 1fr);
            }

            .dd-item-row[data-role="bank"] .dd-card,
            .dd-item-row[data-role="bank"] .dd-card-placeholder {
                flex: 1 1 100%;
                width: 100%;
                max-width: 100%;
            }
        }

        .dd-page-indicator {
            color: #ffffff;
            font-size: 14.5px;
            font-weight: 600;
            display: none;
        }

        /* ============ CONNECT THE DOTS — CORKBOARD STYLE ============ */
        .cp-board {
            background:
                radial-gradient(rgba(0, 0, 0, .10) 1px, transparent 1.6px) 0 0 / 14px 14px,
                #c48c56;
            border: 10px solid #8a5a33;
            /* background: linear-gradient(160deg, var(--panel), #0a1230); */
            /* border: 1px solid var(--panel-edge); */
            border-radius: 18px;
            padding: 24px 26px 26px;
            box-shadow: inset 0 0 40px rgba(0, 0, 0, .25), 0 12px 30px rgba(0, 0, 0, .35);
            /* box-shadow: 0 10px 30px rgba(0, 0, 0, .25); */
        }

        .cp-board-title {
            max-width: 560px;
            margin: 0 auto 10px;
            padding: 10px 20px;
            text-align: center;
            border-radius: 12px;
            background: rgba(255, 255, 255, .35);
            color: #3b2414;
            font-family: "Caveat", "Comic Sans MS", cursive;
            font-size: 24px;
            font-weight: 700;
        }

        .cp-columns {
            gap: 90px;
            margin: 30px auto 0;
        }

        .cp-column {
            gap: 26px;
        }

        /* The sticky notes */
        .cp-item {
            position: relative;
            max-width: none;
            min-height: 70px;
            padding: 22px 20px 18px;
            border: none;
            border-radius: 6px;
            background: var(--note-bg, #fff6e5);
            color: #3b2a1a;
            /* color: #ffffff; */
            /* border: 1.5px solid var(--panel-edge); */
            font-size: 16px;
            font-weight: 700;
            box-shadow: 0 6px 12px rgba(0, 0, 0, .22);
            transform: rotate(var(--note-tilt, 0deg));
            user-select: none;
        }

        .cp-column[data-role="right"] .cp-item {
            margin-left: 0;
            justify-content: flex-start;
            gap: 14px;
        }

        /* Tape strip on top of each note */
        .cp-item .cp-tape {
            position: absolute;
            top: -10px;
            left: 50%;
            width: 72px;
            height: 22px;
            transform: translateX(-50%) rotate(-2deg);
            background: rgba(255, 255, 255, .5);
            border: 1px solid rgba(255, 255, 255, .7);
            pointer-events: none;
        }

        /* White push-pins */
        .cp-item .cp-dot {
            width: 26px;
            height: 26px;
            border: none;
            border-radius: 50%;
            background: radial-gradient(circle at 35% 30%, #ffffff, #d9d9d9 55%, #9a9a9a);
            box-shadow: 0 3px 6px rgba(0, 0, 0, .35);
            cursor: grab;
        }

        .cp-item.cp-linked .cp-dot,
        .cp-item.cp-dragging-from .cp-dot {
            transform: scale(1.15);
        }

        /* After "Ready" */
        .cp-item.cp-confirmed {
            outline: 3px solid var(--arcade-cyan);
            outline-offset: 2px;
            color: #3b2a1a;
        }

        /* Buttons sit on the corkboard */
        .cp-board .qz-nav-row {
            margin-top: 28px;
        }

        .cp-board .btn-qnav-prev {
            color: #d8e6f5;
            font-family: "Orbitron", sans-serif;
            text-transform: uppercase;
        }

        /* No scaling on hover, so the drop box doesn't jitter under the cursor */
        .dd-target-card.drag-over {
            transform: none;
        }

        /* Original card stays visible as a "slot" while its copy is dragged */
        .dd-card.dragging {
            opacity: .35;
        }

        /* ============ DRAG & DROP — WOODEN GAME BUTTONS ============ */

        /* Back arrow */
        .dd-stage-section .btn-exit-quiz,
        .dd-review-section .btn-exit-quiz {
            width: 48px;
            height: 48px;
            border-radius: 14px;
            background: #dba05f;
            border: 2.5px solid #3B2A1A;
            color: #3B2A1A;
            font-size: 16px;
            box-shadow: 0 4px 0 #a06b31, 0 6px 12px rgba(0, 0, 0, .25);
            transition: transform .12s ease, box-shadow .12s ease, background .12s ease;
        }

        .dd-stage-section .btn-exit-quiz:hover,
        .dd-review-section .btn-exit-quiz:hover {
            background: #e8b073;
            color: #3B2A1A;
            border-color: #3B2A1A;
            transform: translateY(-2px);
            box-shadow: 0 6px 0 #a06b31, 0 8px 16px rgba(0, 0, 0, .25);
        }

        .dd-stage-section .btn-exit-quiz:active,
        .dd-review-section .btn-exit-quiz:active {
            transform: translateY(3px);
            box-shadow: 0 1px 0 #a06b31, 0 2px 4px rgba(0, 0, 0, .25);
        }

        /* Prev / Next / Finish (shared base) */
        .dd-nav-row .btn-qnav-prev,
        .dd-nav-row .btn-qnav-next {
            padding: 11px 26px;
            border-radius: 14px;
            border: 2.5px solid #3B2A1A;
            color: #3B2A1A;
            font-family: "Orbitron", sans-serif;
            font-size: 14px;
            font-weight: 800;
            letter-spacing: .06em;
            text-transform: uppercase;
            transition: transform .12s ease, box-shadow .12s ease, background .12s ease;
        }

        /* Prev + Next = wood */
        .dd-nav-row .btn-qnav-prev,
        .dd-nav-row .dd-next-btn {
            background: #dba05f;
            box-shadow: 0 4px 0 #a06b31, 0 6px 12px rgba(0, 0, 0, .25);
        }

        .dd-nav-row .btn-qnav-prev:hover,
        .dd-nav-row .dd-next-btn:hover {
            background: #e8b073;
            color: #3B2A1A;
            transform: translateY(-2px);
            box-shadow: 0 6px 0 #a06b31, 0 8px 16px rgba(0, 0, 0, .25);
        }

        /* Finish = green so it stands out as the final action */
        .dd-nav-row .dd-finish-btn {
            background: #7be495;
            box-shadow: 0 4px 0 #3f9e5a, 0 6px 12px rgba(0, 0, 0, .25);
        }

        .dd-nav-row .dd-finish-btn:hover {
            background: #93f0aa;
            transform: translateY(-2px);
            box-shadow: 0 6px 0 #3f9e5a, 0 8px 16px rgba(0, 0, 0, .25);
        }

        /* Pressed */
        .dd-nav-row .btn-qnav-prev:active,
        .dd-nav-row .btn-qnav-next:active {
            transform: translateY(3px);
            box-shadow: 0 1px 0 rgba(0, 0, 0, .35);
        }

        /* Disabled / locked (Next before the page is filled, Finish before all done) */
        .dd-nav-row .btn-qnav-next:disabled,
        .dd-nav-row .btn-qnav-next.is-locked {
            background: #b9a58a;
            border-color: #6b5a44;
            color: #6b5a44;
            opacity: .7;
            cursor: not-allowed;
            transform: none;
            box-shadow: 0 2px 0 #8c7a62;
        }

        .dd-nav-row .btn-qnav-next i,
        .dd-nav-row .btn-qnav-prev i {
            font-size: 13px;
        }

        /* ============ BONBON WOODEN PODIUM ============ */

        /* Robot stands ON the podium (feet overlap the top surface) */
        .BonBon-parent img {
            position: relative;
            z-index: 3;
            filter: drop-shadow(0 10px 8px rgba(0, 0, 0, .35));
        }

        .bonbon-pole-wrap {
            position: relative;
            width: 100%;
            height: 96px;
            margin: -26px 0 0;
            /* pulls the podium up under the robot's feet, also removes the old 20px offset */
            z-index: 1;
        }

        /* Soft floor shadow under the podium */
        .bonbon-pole-wrap::after {
            content: "";
            position: absolute;
            left: 6%;
            right: 6%;
            bottom: -16px;
            height: 20px;
            background: radial-gradient(ellipse at center, rgba(0, 0, 0, .5), transparent 70%);
            pointer-events: none;
        }

        /* Reset the old cyan pill */
        .bonbon-pole {
            position: relative;
            width: 100%;
            height: 100%;
            background: none;
            border: none;
            border-radius: 0;
            box-shadow: none;
        }

        /* Podium top (the ellipse the robot stands on) */
        .bonbon-pole::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 50px;
            border-radius: 50%;
            background: radial-gradient(ellipse at 50% 35%, #f3c58c, #dba05f 70%);
            border: 2.5px solid #3B2A1A;
            z-index: 2;
        }

        /* Podium body */
        .bonbon-pole::after {
            content: "";
            position: absolute;
            top: 25px;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(90deg, #a06b31 0%, #dba05f 45%, #b57a3a 100%);
            border: 2.5px solid #3B2A1A;
            border-top: none;
            border-radius: 0 0 50% 50% / 0 0 24px 24px;
            box-shadow: 0 12px 22px rgba(0, 0, 0, .45);
            z-index: 1;
        }

        /* ============ FIX: PREV BUTTON STAYS NAVY ============ */
        .qz-overlay.open .dd-nav-row .btn-qnav-prev {
            background: #dba05f;
            color: #3B2A1A;
            border: 2.5px solid #3B2A1A;
            box-shadow: 0 4px 0 #a06b31, 0 6px 12px rgba(0, 0, 0, .25);
        }

        .qz-overlay.open .dd-nav-row .btn-qnav-prev:hover {
            background: #e8b073;
            color: #3B2A1A;
            transform: translateY(-2px);
            box-shadow: 0 6px 0 #a06b31, 0 8px 16px rgba(0, 0, 0, .25);
        }

        .qz-overlay.open .dd-nav-row .btn-qnav-prev:active {
            transform: translateY(3px);
            box-shadow: 0 1px 0 rgba(0, 0, 0, .35);
        }

        /* ============ CONNECT THE DOTS — SAME LOOK AS DRAG & DROP ============ */

        /* Back arrow (wood) */
        .cp-stage-section .btn-exit-quiz,
        .cp-review-section .btn-exit-quiz {
            width: 48px;
            height: 48px;
            border-radius: 14px;
            background: #dba05f;
            border: 2.5px solid #3B2A1A;
            color: #3B2A1A;
            font-size: 16px;
            box-shadow: 0 4px 0 #a06b31, 0 6px 12px rgba(0, 0, 0, .25);
            transition: transform .12s ease, box-shadow .12s ease, background .12s ease;
        }

        .cp-stage-section .btn-exit-quiz:hover,
        .cp-review-section .btn-exit-quiz:hover {
            background: #e8b073;
            color: #3B2A1A;
            border-color: #3B2A1A;
            transform: translateY(-2px);
            box-shadow: 0 6px 0 #a06b31, 0 8px 16px rgba(0, 0, 0, .25);
        }

        .cp-stage-section .btn-exit-quiz:active,
        .cp-review-section .btn-exit-quiz:active {
            transform: translateY(3px);
            box-shadow: 0 1px 0 #a06b31, 0 2px 4px rgba(0, 0, 0, .25);
        }

        /* Title → wooden plaque */
        .cp-stage-section .cp-board-title {
            max-width: none;
            margin: 10px 0 22px;
            padding: 14px 20px;
            background: #dba05f;
            border: 2.5px solid #3B2A1A;
            border-radius: 14px;
            box-shadow: 0 4px 0 #a06b31, 0 6px 12px rgba(0, 0, 0, .25);
            color: #3B2A1A;
            font-family: "Orbitron", sans-serif;
            font-size: 15px;
            font-weight: 800;
            letter-spacing: .04em;
            text-transform: uppercase;
        }

        /* Board → cream paper (same as the drag & drop box) */
        .cp-stage-section .cp-board {
            background: #f7f0dc;
            border: none;
            border-radius: 20px;
            padding: 30px 28px;
            box-shadow: 0 14px 34px rgba(0, 0, 0, .35), inset 0 0 0 1px rgba(59, 42, 26, .08);
        }

        /* Cards → wooden buttons (same as drag & drop cards) */
        .cp-stage-section .cp-item {
            min-height: 70px;
            padding: 16px 18px;
            background: #dba05f;
            border: 2.5px solid #3B2A1A;
            border-radius: 14px;
            box-shadow: 0 4px 0 #a06b31, 0 6px 12px rgba(0, 0, 0, .25);
            color: #3B2A1A;
            font-size: 15.5px;
            font-weight: 700;
            transform: none;
        }

        .cp-stage-section .cp-item:hover {
            box-shadow: 0 6px 0 #a06b31, 0 8px 16px rgba(0, 0, 0, .25);
        }

        .cp-stage-section .cp-item .cp-tape {
            display: none;
        }

        /* Dots → cream circle with dashed border (like the card icon box) */
        .cp-stage-section .cp-item .cp-dot {
            width: 24px;
            height: 24px;
            border-radius: 50%;
            background: #f7f0dc;
            border: 2.5px dashed #3B2A1A;
            box-shadow: none;
        }

        .cp-stage-section .cp-item.cp-linked .cp-dot {
            border-style: solid;
        }

        /* After "Ready" */
        .cp-stage-section .cp-item.cp-confirmed {
            outline: none;
            color: #3B2A1A;
            box-shadow: 0 0 0 3px rgba(138, 90, 51, .45), 0 4px 0 #a06b31, 0 6px 12px rgba(0, 0, 0, .25);
        }

        /* Edit / Ready / Finish → wooden game buttons */
        .cp-stage-section .qz-nav-row {
            margin-top: 26px;
        }

        .qz-overlay.open .cp-stage-section .qz-nav-row .btn-qnav-prev,
        .cp-stage-section .qz-nav-row .btn-qnav-next {
            padding: 11px 26px;
            border-radius: 14px;
            border: 2.5px solid #3B2A1A;
            color: #3B2A1A;
            font-family: "Orbitron", sans-serif;
            font-size: 14px;
            font-weight: 800;
            letter-spacing: .06em;
            text-transform: uppercase;
            transition: transform .12s ease, box-shadow .12s ease, background .12s ease;
        }

        /* Edit + Ready = wood */
        .qz-overlay.open .cp-stage-section .qz-nav-row .btn-qnav-prev,
        .cp-stage-section .qz-nav-row .cp-ready-btn {
            background: #dba05f;
            box-shadow: 0 4px 0 #a06b31, 0 6px 12px rgba(0, 0, 0, .25);
        }

        .qz-overlay.open .cp-stage-section .qz-nav-row .btn-qnav-prev:hover,
        .cp-stage-section .qz-nav-row .cp-ready-btn:hover {
            background: #e8b073;
            color: #3B2A1A;
            transform: translateY(-2px);
            box-shadow: 0 6px 0 #a06b31, 0 8px 16px rgba(0, 0, 0, .25);
        }

        /* Finish = green */
        .cp-stage-section .qz-nav-row .cp-finish-btn {
            background: #7be495;
            box-shadow: 0 4px 0 #3f9e5a, 0 6px 12px rgba(0, 0, 0, .25);
        }

        .cp-stage-section .qz-nav-row .cp-finish-btn:hover {
            background: #93f0aa;
            transform: translateY(-2px);
            box-shadow: 0 6px 0 #3f9e5a, 0 8px 16px rgba(0, 0, 0, .25);
        }

        /* Pressed */
        .qz-overlay.open .cp-stage-section .qz-nav-row .btn-qnav-prev:active,
        .cp-stage-section .qz-nav-row .btn-qnav-next:active {
            transform: translateY(3px);
            box-shadow: 0 1px 0 rgba(0, 0, 0, .35);
        }

        /* Disabled */
        .cp-stage-section .qz-nav-row .btn-qnav-next:disabled {
            background: #b9a58a;
            border-color: #6b5a44;
            color: #6b5a44;
            opacity: .7;
            cursor: not-allowed;
            transform: none;
            box-shadow: 0 2px 0 #8c7a62;
        }

        /* ============ ARRANGE THE STEPS — SAME LOOK AS DRAG & DROP ============ */

        /* Back arrow (wood) */
        .arr-stage-section .btn-exit-quiz,
        .arr-review-section .btn-exit-quiz {
            width: 48px;
            height: 48px;
            border-radius: 14px;
            background: #dba05f;
            border: 2.5px solid #3B2A1A;
            color: #3B2A1A;
            font-size: 16px;
            box-shadow: 0 4px 0 #a06b31, 0 6px 12px rgba(0, 0, 0, .25);
            transition: transform .12s ease, box-shadow .12s ease, background .12s ease;
        }

        .arr-stage-section .btn-exit-quiz:hover,
        .arr-review-section .btn-exit-quiz:hover {
            background: #e8b073;
            color: #3B2A1A;
            border-color: #3B2A1A;
            transform: translateY(-2px);
            box-shadow: 0 6px 0 #a06b31, 0 8px 16px rgba(0, 0, 0, .25);
        }

        .arr-stage-section .btn-exit-quiz:active,
        .arr-review-section .btn-exit-quiz:active {
            transform: translateY(3px);
            box-shadow: 0 1px 0 #a06b31, 0 2px 4px rgba(0, 0, 0, .25);
        }

        /* Category header → wooden plaque */
        .qz-overlay.open .arr-stage-section .arr-counter {
            min-height: auto;
            padding: 20px 24px;
            /* margin-bottom: 22px; */
            margin: 10px 0 22px;
            flex-direction: column;
            gap: 6px;
            background: #dba05f;
            border: 2.5px solid #3B2A1A;
            border-radius: 14px;
            box-shadow: 0 4px 0 #a06b31, 0 6px 12px rgba(0, 0, 0, .25);
            color: #3B2A1A;
        }

        .arr-stage-section .arr-counter h5 {
            position: static;
            margin: 0;
            color: #6b4423;
            font-size: 12px;
            font-weight: 800;
            letter-spacing: .12em;
        }

        .arr-stage-section .arrange-category-text {
            color: #3B2A1A;
            font-family: "Orbitron", sans-serif;
            font-size: 20px;
            font-weight: 800;
        }

        /* Step list → cream paper (same as the drag & drop box) */
        .arr-stage-section .arr-list {
            background: #f7f0dc;
            border-radius: 20px;
            padding: 26px 24px 12px;
            box-shadow: 0 14px 34px rgba(0, 0, 0, .35), inset 0 0 0 1px rgba(59, 42, 26, .08);
        }

        /* Step cards → wooden buttons */
        .arr-stage-section .arr-item {
            background: #dba05f;
            border: 2.5px solid #3B2A1A;
            border-radius: 14px;
            box-shadow: 0 4px 0 #a06b31, 0 6px 12px rgba(0, 0, 0, .25);
            margin-bottom: 16px;
        }

        .arr-stage-section .arr-row:hover .arr-item {
            border-color: #3B2A1A;
            box-shadow: 0 6px 0 #a06b31, 0 8px 16px rgba(0, 0, 0, .25);
        }

        .arr-stage-section .arr-item-text {
            color: #3B2A1A;
            font-weight: 700;
        }

        .arr-stage-section .arr-item-grip {
            color: #3B2A1A;
            opacity: .6;
        }

        /* Up / down arrows */
        .arr-stage-section .arr-item-btn {
            width: 28px;
            height: 24px;
            background: #f7f0dc;
            border: 2px solid #3B2A1A;
            color: #3B2A1A;
        }

        .arr-stage-section .arr-item-btn:hover {
            background: #3B2A1A;
            color: #f7f0dc;
        }

        .arr-stage-section .arr-item-btn:disabled {
            opacity: .35;
        }

        .arr-stage-section .arr-item-btn:disabled:hover {
            background: #f7f0dc;
            color: #3B2A1A;
        }

        /* Number circles + timeline line */
        .arr-stage-section .arr-circle-num {
            background: #f7f0dc;
            border: 2.5px solid #3B2A1A;
            color: #3B2A1A;
            font-weight: 800;
        }

        .arr-stage-section .arr-connector-line {
            width: 3px;
            height: calc(50% + 16px);
            background: #8a6d4a;
        }

        /* Drop line while dragging */
        .arr-stage-section .arr-row.arr-drop-target::before {
            background: #6b4423;
            box-shadow: none;
        }

        /* Little bounce after a drop (brown instead of cyan) */
        .arr-stage-section .arr-row.arr-drop-pulse .arr-item {
            animation: arrDropPulseWood .45s ease;
        }

        @keyframes arrDropPulseWood {
            0% {
                transform: scale(1.03);
                box-shadow: 0 0 0 0 rgba(138, 90, 51, .6), 0 4px 0 #a06b31;
            }

            100% {
                transform: scale(1);
                box-shadow: 0 0 0 12px rgba(138, 90, 51, 0), 0 4px 0 #a06b31;
            }
        }

        /* After "Ready" (locked) */
        .arr-stage-section .arr-list.arr-locked .arr-item {
            opacity: 1;
            background: #e8b073;
            border-color: #3B2A1A;
            box-shadow: 0 0 0 3px rgba(138, 90, 51, .45), 0 4px 0 #a06b31, 0 6px 12px rgba(0, 0, 0, .25);
        }

        .arr-stage-section .arr-list.arr-locked .arr-item-text {
            color: #3B2A1A;
        }

        .arr-stage-section .arr-list.arr-locked .arr-item-grip {
            color: #3B2A1A;
            opacity: .25;
        }

        .arr-stage-section .arr-list.arr-locked .arr-circle-num {
            background: #7be495;
            border-color: #3B2A1A;
            color: #3B2A1A;
            box-shadow: none;
        }

        .arr-stage-section .arr-list.arr-locked .arr-connector-line {
            background: #3f9e5a;
            box-shadow: none;
        }

        /* Edit / Ready / Finish → wooden game buttons */
        .arr-stage-section .qz-nav-row {
            margin-top: 26px;
        }

        .qz-overlay.open .arr-stage-section .qz-nav-row .btn-qnav-prev,
        .arr-stage-section .qz-nav-row .btn-qnav-next {
            padding: 11px 26px;
            border-radius: 14px;
            border: 2.5px solid #3B2A1A;
            color: #3B2A1A;
            font-family: "Orbitron", sans-serif;
            font-size: 14px;
            font-weight: 800;
            letter-spacing: .06em;
            text-transform: uppercase;
            transition: transform .12s ease, box-shadow .12s ease, background .12s ease;
        }

        /* Edit + Ready = wood */
        .qz-overlay.open .arr-stage-section .qz-nav-row .btn-qnav-prev,
        .arr-stage-section .qz-nav-row .arr-ready-btn {
            background: #dba05f;
            box-shadow: 0 4px 0 #a06b31, 0 6px 12px rgba(0, 0, 0, .25);
        }

        .qz-overlay.open .arr-stage-section .qz-nav-row .btn-qnav-prev:hover,
        .arr-stage-section .qz-nav-row .arr-ready-btn:hover {
            background: #e8b073;
            color: #3B2A1A;
            transform: translateY(-2px);
            box-shadow: 0 6px 0 #a06b31, 0 8px 16px rgba(0, 0, 0, .25);
        }

        /* Finish = green */
        .arr-stage-section .qz-nav-row .arr-finish-btn {
            background: #7be495;
            box-shadow: 0 4px 0 #3f9e5a, 0 6px 12px rgba(0, 0, 0, .25);
        }

        .arr-stage-section .qz-nav-row .arr-finish-btn:hover {
            background: #93f0aa;
            transform: translateY(-2px);
            box-shadow: 0 6px 0 #3f9e5a, 0 8px 16px rgba(0, 0, 0, .25);
        }

        /* Pressed */
        .qz-overlay.open .arr-stage-section .qz-nav-row .btn-qnav-prev:active,
        .arr-stage-section .qz-nav-row .btn-qnav-next:active {
            transform: translateY(3px);
            box-shadow: 0 1px 0 rgba(0, 0, 0, .35);
        }

        /* Disabled */
        .arr-stage-section .qz-nav-row .btn-qnav-next:disabled {
            background: #b9a58a;
            border-color: #6b5a44;
            color: #6b5a44;
            opacity: .7;
            cursor: not-allowed;
            transform: none;
            box-shadow: 0 2px 0 #8c7a62;
        }

        /* ============ ARRANGE THE STEPS — RESULTS PAGE (WOOD STYLE) ============ */

        /* Title → wooden plaque */
        .arr-stage-section .dd-results h2,
        .arr-review-section .dd-results h2 {
            margin: 10px 0 0;
            padding: 16px 20px;
            background: #dba05f;
            border: 2.5px solid #3B2A1A;
            border-radius: 14px;
            box-shadow: 0 4px 0 #a06b31, 0 6px 12px rgba(0, 0, 0, .25);
            color: #3B2A1A;
            font-family: "Orbitron", sans-serif;
            font-size: 18px;
            font-weight: 800;
            letter-spacing: .04em;
            text-transform: uppercase;
        }

        /* Accuracy / Stats cards → cream paper */
        .qz-overlay.open .arr-stage-section .qz-result-card,
        .qz-overlay.open .arr-review-section .qz-result-card {
            margin: 22px 0 16px;
            background: #f7f0dc;
            border: 2.5px solid #3B2A1A;
            border-radius: 16px;
            box-shadow: 0 4px 0 #a06b31, 0 10px 24px rgba(0, 0, 0, .3);
        }

        .qz-overlay.open .arr-stage-section .qz-result-label,
        .qz-overlay.open .arr-review-section .qz-result-label {
            color: #3B2A1A;
            font-weight: 800;
        }

        .qz-overlay.open .arr-stage-section .qz-result-count,
        .qz-overlay.open .arr-review-section .qz-result-count {
            color: #6b4423;
            font-weight: 700;
        }

        .arr-stage-section .qz-accuracy-track,
        .arr-review-section .qz-accuracy-track {
            height: 24px;
            background: #e8d9b8;
            border: 2px solid #3B2A1A;
        }

        .arr-stage-section .qz-accuracy-fill,
        .arr-review-section .qz-accuracy-fill {
            background: #7be495;
        }

        .qz-overlay.open .arr-stage-section .qz-accuracy-pct,
        .qz-overlay.open .arr-review-section .qz-accuracy-pct {
            background: #dba05f;
            border: 2px solid #3B2A1A;
            color: #3B2A1A;
            font-weight: 800;
        }

        /* Correct / Incorrect pills */
        .arr-stage-section .qz-stat-pill.pill-correct,
        .arr-review-section .qz-stat-pill.pill-correct {
            background: #7be495;
            border: 2px solid #3B2A1A;
            color: #1f4d2c;
        }

        .arr-stage-section .qz-stat-pill.pill-incorrect,
        .arr-review-section .qz-stat-pill.pill-incorrect {
            background: #ff9b8f;
            border: 2px solid #3B2A1A;
            color: #5a1111;
        }

        /* Step list → cream paper panel */
        .arr-stage-section .dd-results .dd-review-list,
        .arr-review-section .dd-results .dd-review-list {
            margin-top: 18px;
            padding: 24px 24px 12px;
            background: #f7f0dc;
            border-radius: 20px;
            box-shadow: 0 14px 34px rgba(0, 0, 0, .35), inset 0 0 0 1px rgba(59, 42, 26, .08);
        }

        /* Step rows (base) */
        .arr-stage-section .dd-review-list .arr-item,
        .arr-review-section .dd-review-list .arr-item {
            height: auto;
            min-height: 64px;
            margin-bottom: 12px;
            background: #fffaf0;
            border-width: 2.5px;
            border-style: solid;
            border-radius: 14px;
            cursor: default;
        }

        /* ✓ Correct step */
        .arr-stage-section .dd-review-list .arr-item[style*="neon-green"],
        .arr-review-section .dd-review-list .arr-item[style*="neon-green"] {
            background: #dcf7e3;
            border-color: #3f9e5a !important;
            box-shadow: 0 4px 0 #3f9e5a;
            margin: 0 0 16px;
        }

        .arr-stage-section .dd-review-list .arr-item[style*="neon-green"]::after,
        .arr-review-section .dd-review-list .arr-item[style*="neon-green"]::after {
            content: "✓";
            margin-left: auto;
            color: #3f9e5a;
            font-size: 20px;
            font-weight: 900;
        }

        .arr-stage-section .dd-review-list .arr-item-text[style*="neon-green"],
        .arr-review-section .dd-review-list .arr-item-text[style*="neon-green"] {
            color: #1f5c33 !important;
            font-weight: 700;
        }

        /* ✗ Wrong step */
        .arr-stage-section .dd-review-list .arr-item[style*="ff4d6d"],
        .arr-review-section .dd-review-list .arr-item[style*="ff4d6d"] {
            background: #ffe1dd;
            border-color: #c0392b !important;
            box-shadow: 0 4px 0 #c0392b;
        }

        .arr-stage-section .dd-review-list .arr-item[style*="ff4d6d"]::after,
        .arr-review-section .dd-review-list .arr-item[style*="ff4d6d"]::after {
            content: "✗";
            margin-left: auto;
            color: #c0392b;
            font-size: 20px;
            font-weight: 900;
        }

        .arr-stage-section .dd-review-list .arr-item-text[style*="ff4d6d"],
        .arr-review-section .dd-review-list .arr-item-text[style*="ff4d6d"] {
            color: #8e1b12 !important;
            font-weight: 700;
        }

        /* Number circles */
        .arr-stage-section .dd-review-list .arr-circle-num,
        .arr-review-section .dd-review-list .arr-circle-num {
            border-width: 2.5px;
            font-weight: 800;
        }

        .arr-stage-section .dd-review-list .arr-circle-num[style*="neon-green"],
        .arr-review-section .dd-review-list .arr-circle-num[style*="neon-green"] {
            background: #7be495;
            border-color: #3B2A1A !important;
            color: #1f4d2c !important;
        }

        .arr-stage-section .dd-review-list .arr-circle-num[style*="ff4d6d"],
        .arr-review-section .dd-review-list .arr-circle-num[style*="ff4d6d"] {
            background: #ff9b8f;
            border-color: #3B2A1A !important;
            color: #5a1111 !important;
        }

        /* Timeline line */
        .arr-stage-section .dd-review-list .arr-connector-line,
        .arr-review-section .dd-review-list .arr-connector-line {
            width: 3px;
            background: #8a6d4a;
        }

        /* "Belongs at position X, not Y." → small red tag */
        .arr-stage-section .dd-review-list>div:not(.arr-row),
        .arr-review-section .dd-review-list>div:not(.arr-row) {
            display: inline-block;
            margin: -2px 0 16px 48px !important;
            padding: 5px 12px;
            background: #ffe1dd;
            border: 2px dashed #c0392b;
            border-radius: 10px;
            color: #8e1b12 !important;
            font-size: 12.5px !important;
            font-weight: 700 !important;
        }

        /* ---------- Back arrow (wood) ---------- */
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .qz-overlay :is(#section-quizzes, #section-activity-stage) .btn-exit-quiz {
            width: 48px;
            height: 48px;
            border-radius: 14px;
            background: #dba05f;
            border: 2.5px solid #3B2A1A;
            color: #3B2A1A;
            font-size: 16px;
            box-shadow: 0 4px 0 #a06b31, 0 6px 12px rgba(0, 0, 0, .25);
            transition: transform .12s ease, box-shadow .12s ease, background .12s ease;
        }

        .qz-overlay :is(#section-quizzes, #section-activity-stage) .btn-exit-quiz:hover {
            background: #e8b073;
            color: #3B2A1A;
            border-color: #3B2A1A;
            transform: translateY(-2px);
            box-shadow: 0 6px 0 #a06b31, 0 8px 16px rgba(0, 0, 0, .25);
        }

        .qz-overlay :is(#section-quizzes, #section-activity-stage) .btn-exit-quiz:active {
            transform: translateY(3px);
            box-shadow: 0 1px 0 #a06b31, 0 2px 4px rgba(0, 0, 0, .25);
        }

        /* ---------- "Question 1 of 5" → wooden plaque ---------- */
        .qz-overlay :is(#section-quizzes, #section-activity-stage) .qz-counter {
            margin: 10px 0 18px;
            padding: 14px 20px;
            background: #dba05f;
            border: 2.5px solid #3B2A1A;
            border-radius: 14px;
            box-shadow: 0 4px 0 #a06b31, 0 6px 12px rgba(0, 0, 0, .25);
            color: #3B2A1A;
            font-family: "Orbitron", sans-serif;
            font-size: 15px;
            font-weight: 800;
            letter-spacing: .06em;
            text-transform: uppercase;
        }

        /* ---------- Progress bar ---------- */
        .qz-overlay :is(#section-quizzes, #section-activity-stage) .qz-progress-track {
            height: 24px;
            margin-bottom: 24px;
            background: #e8d9b8;
            border: 2.5px solid #3B2A1A;
            border-radius: 99px;
            box-shadow: inset 0 3px 6px rgba(0, 0, 0, .18);
        }

        .qz-overlay :is(#section-quizzes, #section-activity-stage) .qz-progress-fill {
            background: #7be495;
            border-radius: 99px;
            box-shadow: inset 0 -4px 0 rgba(0, 0, 0, .12);
        }

        /* ---------- Question card → cream paper ---------- */
        .qz-overlay :is(#section-quizzes, #section-activity-stage) .qz-card {
            background: #f7f0dc;
            border: none;
            border-radius: 20px;
            box-shadow: 0 14px 34px rgba(0, 0, 0, .35), inset 0 0 0 1px rgba(59, 42, 26, .08);
        }

        .qz-overlay :is(#section-quizzes, #section-activity-stage) .qz-card::before {
            display: none;
        }

        .qz-overlay :is(#section-quizzes, #section-activity-stage) .qz-question-text {
            color: #3B2A1A;
            font-weight: 800;
        }

        /* ---------- Choices → wooden buttons ---------- */
        .qz-overlay :is(#section-quizzes, #section-activity-stage) .qz-choices {
            gap: 18px;
        }

        .qz-overlay :is(#section-quizzes, #section-activity-stage) .qz-choice-btn {
            background: #dba05f;
            border: 2.5px solid #3B2A1A;
            border-radius: 14px;
            color: #3B2A1A;
            font-weight: 700;
            box-shadow: 0 4px 0 #a06b31, 0 6px 12px rgba(0, 0, 0, .25);
            filter: none;
            transition: transform .12s ease, box-shadow .12s ease, background .12s ease;
        }

        .qz-overlay :is(#section-quizzes, #section-activity-stage) .qz-choice-btn:hover {
            background: #e8b073;
            transform: translateY(-2px);
            box-shadow: 0 6px 0 #a06b31, 0 8px 16px rgba(0, 0, 0, .25);
        }

        .qz-overlay :is(#section-quizzes, #section-activity-stage) .qz-choice-btn:active {
            transform: translateY(3px);
            box-shadow: 0 1px 0 #a06b31, 0 2px 4px rgba(0, 0, 0, .25);
        }

        /* Letter badge (same dashed box as the drag & drop card icon) */
        .qz-overlay :is(#section-quizzes, #section-activity-stage) .qz-choice-letter {
            background: rgba(255, 255, 255, .18);
            border: 2px dashed #3B2A1A;
            color: #3B2A1A;
            font-weight: 800;
        }

        /* Selected */
        .qz-overlay :is(#section-quizzes, #section-activity-stage) .qz-choice-btn.selected {
            background: #e8b073;
            color: #3B2A1A;
            border-color: #3B2A1A;
            box-shadow: 0 0 0 3px rgba(138, 90, 51, .45), 0 4px 0 #a06b31, 0 6px 12px rgba(0, 0, 0, .25);
        }

        .qz-overlay :is(#section-quizzes, #section-activity-stage) .qz-choice-btn.selected .qz-choice-letter {
            background: #3B2A1A;
            border: 2px solid #3B2A1A;
            color: #f7f0dc;
        }

        /* Correct */
        .qz-overlay :is(#section-quizzes, #section-activity-stage) .qz-choice-btn.qz-correct {
            background: #7be495;
            border: 2.5px solid #3B2A1A;
            color: #1f4d2c;
            box-shadow: 0 4px 0 #3f9e5a, 0 6px 12px rgba(0, 0, 0, .25);
        }

        .qz-overlay :is(#section-quizzes, #section-activity-stage) .qz-choice-btn.qz-correct .qz-choice-letter {
            background: rgba(255, 255, 255, .45);
            border: 2px solid #3B2A1A;
            color: #1f4d2c;
        }

        /* Wrong */
        .qz-overlay :is(#section-quizzes, #section-activity-stage) .qz-choice-btn.qz-wrong {
            background: #ff9b8f;
            border: 2.5px solid #3B2A1A;
            color: #5a1111;
            box-shadow: 0 4px 0 #c0392b, 0 6px 12px rgba(0, 0, 0, .25);
        }

        .qz-overlay :is(#section-quizzes, #section-activity-stage) .qz-choice-btn.qz-wrong .qz-choice-letter {
            background: rgba(255, 255, 255, .45);
            border: 2px solid #3B2A1A;
            color: #5a1111;
        }

        /* ✓ / ✗ icons */
        .qz-overlay :is(#section-quizzes, #section-activity-stage) .qz-choice-btn svg {
            width: 20px;
            height: 20px;
            stroke-width: 3;
        }

        /* Review: dim the choices that were neither correct nor picked */
        .qz-overlay #section-quizzes .qz-review-choice:not(.qz-correct):not(.qz-wrong) {
            opacity: .6;
            box-shadow: 0 2px 0 #a06b31;
        }

        /* ---------- Prev / Next / Back buttons → wooden game buttons ---------- */
        .qz-overlay :is(#section-quizzes, #section-activity-stage) .btn-qnav-prev,
        .qz-overlay :is(#section-quizzes, #section-activity-stage) .btn-qnav-next {
            padding: 11px 26px;
            background: #dba05f;
            border: 2.5px solid #3B2A1A;
            border-radius: 14px;
            color: #3B2A1A;
            font-family: "Orbitron", sans-serif;
            font-size: 14px;
            font-weight: 800;
            letter-spacing: .06em;
            text-transform: uppercase;
            box-shadow: 0 4px 0 #a06b31, 0 6px 12px rgba(0, 0, 0, .25);
            transition: transform .12s ease, box-shadow .12s ease, background .12s ease;
        }

        .qz-overlay :is(#section-quizzes, #section-activity-stage) .btn-qnav-prev:hover,
        .qz-overlay :is(#section-quizzes, #section-activity-stage) .btn-qnav-next:hover {
            background: #e8b073;
            color: #3B2A1A;
            transform: translateY(-2px);
            box-shadow: 0 6px 0 #a06b31, 0 8px 16px rgba(0, 0, 0, .25);
        }

        .qz-overlay :is(#section-quizzes, #section-activity-stage) .btn-qnav-prev:active,
        .qz-overlay :is(#section-quizzes, #section-activity-stage) .btn-qnav-next:active {
            transform: translateY(3px);
            box-shadow: 0 1px 0 rgba(0, 0, 0, .35);
        }

        /* Optional: add class "is-finish" to the Next button on the last question for a green Finish */
        .qz-overlay :is(#section-quizzes, #section-activity-stage) .btn-qnav-next.is-finish:not(:disabled) {
            background: #7be495;
            box-shadow: 0 4px 0 #3f9e5a, 0 6px 12px rgba(0, 0, 0, .25);
        }

        .qz-overlay :is(#section-quizzes, #section-activity-stage) .btn-qnav-next.is-finish:hover:not(:disabled) {
            background: #93f0aa;
            box-shadow: 0 6px 0 #3f9e5a, 0 8px 16px rgba(0, 0, 0, .25);
        }

        /* Disabled (Next before an answer is picked) */
        .qz-overlay :is(#section-quizzes, #section-activity-stage) .btn-qnav-next:disabled {
            background: #b9a58a;
            border-color: #6b5a44;
            color: #6b5a44;
            opacity: .7;
            cursor: not-allowed;
            transform: none;
            box-shadow: 0 2px 0 #8c7a62;
        }

        /* ---------- RESULTS PAGE (quiz results + review results) ---------- */
        .qz-overlay #section-quizzes .qz-results {
            margin: 10px 0 0;
        }

        /* Title → wooden plaque */
        .qz-overlay #section-quizzes .qz-results h2 {
            margin: 10px 0 0;
            padding: 16px 20px;
            background: #dba05f;
            border: 2.5px solid #3B2A1A;
            border-radius: 14px;
            box-shadow: 0 4px 0 #a06b31, 0 6px 12px rgba(0, 0, 0, .25);
            color: #3B2A1A;
            font-family: "Orbitron", sans-serif;
            font-size: 18px;
            font-weight: 800;
            letter-spacing: .04em;
            text-transform: uppercase;
        }

        /* Accuracy / stats cards → cream paper */
        .qz-overlay #section-quizzes .qz-result-card {
            margin: 22px 0 16px;
            background: #f7f0dc;
            border: 2.5px solid #3B2A1A;
            border-radius: 16px;
            box-shadow: 0 4px 0 #a06b31, 0 10px 24px rgba(0, 0, 0, .3);
        }

        .qz-overlay #section-quizzes .qz-result-label {
            color: #3B2A1A;
            font-weight: 800;
        }

        .qz-overlay #section-quizzes .qz-result-count {
            color: #6b4423;
            font-weight: 700;
        }

        .qz-overlay #section-quizzes .qz-accuracy-track {
            height: 24px;
            background: #e8d9b8;
            border: 2px solid #3B2A1A;
        }

        .qz-overlay #section-quizzes .qz-accuracy-fill {
            background: #7be495;
        }

        .qz-overlay #section-quizzes .qz-accuracy-pct {
            background: #dba05f;
            border: 2px solid #3B2A1A;
            color: #3B2A1A;
            font-weight: 800;
        }

        /* Correct / Incorrect pills */
        .qz-overlay #section-quizzes .qz-stat-pill.pill-correct {
            background: #7be495;
            border: 2px solid #3B2A1A;
            color: #1f4d2c;
        }

        .qz-overlay #section-quizzes .qz-stat-pill.pill-incorrect {
            background: #ff9b8f;
            border: 2px solid #3B2A1A;
            color: #5a1111;
        }

        /* ---------- Activity written answer (textarea) → cream paper ---------- */
        .qz-overlay #section-activity-stage .qz-activity-textarea {
            background: #f7f0dc;
            border: 2.5px solid #3B2A1A;
            border-radius: 14px;
            color: #3B2A1A;
            font-weight: 600;
            box-shadow: inset 0 3px 8px rgba(0, 0, 0, .12), 0 4px 0 #a06b31;
        }

        .qz-overlay #section-activity-stage .qz-activity-textarea::placeholder {
            color: #8a6d4a;
            font-style: italic;
        }

        .qz-overlay #section-activity-stage .qz-activity-textarea:focus {
            border-color: #3B2A1A;
            box-shadow: 0 0 0 3px rgba(138, 90, 51, .45), inset 0 3px 8px rgba(0, 0, 0, .12), 0 4px 0 #a06b31;
        }

        .btn-qz-menu {
            /* position: fixed;
            top: 40px;
            right: 40px;
            z-index: 100000; */
            width: 48px;
            height: 48px;
            border-radius: 14px;
            background: #dba05f;
            border: 2.5px solid #3B2A1A;
            color: #3B2A1A;
            font-size: 18px;
            box-shadow: 0 4px 0 #a06b31, 0 6px 12px rgba(0, 0, 0, .25);
            display: flex;
            align-items: center;
            justify-content: center;
            transition: transform .12s ease, box-shadow .12s ease, background .12s ease;
        }

        .btn-qz-menu:hover {
            background: #e8b073;
            transform: translateY(-2px);
            box-shadow: 0 6px 0 #a06b31, 0 8px 16px rgba(0, 0, 0, .25);
        }

        .btn-qz-menu:active {
            transform: translateY(3px);
            box-shadow: 0 1px 0 #a06b31, 0 2px 4px rgba(0, 0, 0, .25);
        }

        .qz-side-panel-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(5, 13, 20, .55);
            z-index: 100001;
            opacity: 0;
            pointer-events: none;
            transition: opacity .25s ease;
        }

        .qz-side-panel-backdrop.open {
            opacity: 1;
            pointer-events: auto;
        }

        .qz-side-panel {
            position: fixed;
            top: 0;
            right: 0;
            bottom: 0;
            width: 340px;
            max-width: 88vw;
            background: #f7f0dc;
            border-left: 3px solid #3B2A1A;
            box-shadow: -10px 0 30px rgba(0, 0, 0, .4);
            z-index: 100002;
            transform: translateX(100%);
            transition: transform .3s cubic-bezier(.2, .8, .2, 1);
            display: flex;
            flex-direction: column;
            padding: 24px 20px;
            overflow-y: auto;
        }

        .qz-side-panel.open {
            transform: translateX(0);
        }

        .qz-side-panel-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 8px;
        }

        .qz-side-panel-header span {
            font-family: "Orbitron", sans-serif;
            font-size: 15px;
            font-weight: 800;
            letter-spacing: .04em;
            text-transform: uppercase;
            color: #3B2A1A;
        }

        .qz-side-panel-close {
            width: 34px;
            height: 34px;
            border-radius: 10px;
            background: #dba05f;
            border: 2px solid #3B2A1A;
            color: #3B2A1A;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background .12s ease;
        }

        .qz-side-panel-close:hover {
            background: #e8b073;
        }

        .qz-side-panel-sub {
            font-size: 11.5px;
            color: #6b4423;
            font-weight: 700;
            margin-bottom: 16px;
        }

        .qz-side-panel-legend {
            display: flex;
            gap: 14px;
            flex-wrap: wrap;
            margin-bottom: 18px;
            font-size: 11px;
            color: #6b4423;
            font-weight: 700;
        }

        .qz-side-panel-legend span {
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .qz-side-panel-legend .dot {
            width: 11px;
            height: 11px;
            border-radius: 50%;
            display: inline-block;
        }

        .qz-side-panel-legend .dot.correct {
            background: #7be495;
            border: 2px solid #3f9e5a;
        }

        .qz-side-panel-legend .dot.wrong {
            background: #ff9b8f;
            border: 2px solid #c0392b;
        }

        .qz-side-panel-legend .dot.answered {
            background: #dba05f;
            border: 2px solid #3B2A1A;
        }

        .qz-side-panel-legend .dot.unanswered {
            background: #f7f0dc;
            border: 2px dashed #8a6d4a;
        }

        .qz-side-panel-grid {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 10px;
        }

        .qz-menu-num {
            aspect-ratio: 1;
            border-radius: 10px;
            background: #f7f0dc;
            border: 2px dashed #8a6d4a;
            color: #6b4423;
            font-weight: 800;
            font-size: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: transform .12s ease, background .12s ease, border-color .12s ease;
        }

        .qz-menu-num:hover {
            transform: translateY(-2px);
        }

        .qz-menu-num.qz-menu-answered {
            background: #dba05f;
            border: 2px solid #3B2A1A;
            color: #3B2A1A;
        }

        .qz-menu-num.qz-menu-current {
            box-shadow: 0 0 0 3px rgba(51, 230, 255, .65);
        }

        .qz-menu-num.qz-menu-correct {
            background: #7be495;
            border: 2px solid #3f9e5a;
            color: #1f4d2c;
        }

        .qz-menu-num.qz-menu-wrong {
            background: #ff9b8f;
            border: 2px solid #c0392b;
            color: #5a1111;
        }

        /* ============ CONNECT THE DOTS — RESULTS PAGE (WOOD STYLE) ============ */

        /* Title → wooden plaque */
        .cp-stage-section .dd-results h2,
        .cp-review-section .dd-results h2 {
            margin: 10px 0 0;
            padding: 16px 20px;
            background: #dba05f;
            border: 2.5px solid #3B2A1A;
            border-radius: 14px;
            box-shadow: 0 4px 0 #a06b31, 0 6px 12px rgba(0, 0, 0, .25);
            color: #3B2A1A;
            font-family: "Orbitron", sans-serif;
            font-size: 18px;
            font-weight: 800;
            letter-spacing: .04em;
            text-transform: uppercase;
            text-align: center;
        }

        /* Accuracy / Stats cards → cream paper */
        .qz-overlay.open .cp-stage-section .qz-result-card,
        .qz-overlay.open .cp-review-section .qz-result-card {
            margin: 22px 0 16px;
            background: #f7f0dc;
            border: 2.5px solid #3B2A1A;
            border-radius: 16px;
            box-shadow: 0 4px 0 #a06b31, 0 10px 24px rgba(0, 0, 0, .3);
        }

        .qz-overlay.open .cp-stage-section .qz-result-label,
        .qz-overlay.open .cp-review-section .qz-result-label {
            color: #3B2A1A;
            font-weight: 800;
        }

        .qz-overlay.open .cp-stage-section .qz-result-count,
        .qz-overlay.open .cp-review-section .qz-result-count {
            color: #6b4423;
            font-weight: 700;
        }

        .cp-stage-section .qz-accuracy-track,
        .cp-review-section .qz-accuracy-track {
            height: 24px;
            background: #e8d9b8;
            border: 2px solid #3B2A1A;
        }

        .cp-stage-section .qz-accuracy-fill,
        .cp-review-section .qz-accuracy-fill {
            background: #7be495;
        }

        .qz-overlay.open .cp-stage-section .qz-accuracy-pct,
        .qz-overlay.open .cp-review-section .qz-accuracy-pct {
            background: #dba05f;
            border: 2px solid #3B2A1A;
            color: #3B2A1A;
            font-weight: 800;
        }

        .cp-stage-section .qz-stat-pill.pill-correct,
        .cp-review-section .qz-stat-pill.pill-correct {
            background: #7be495;
            border: 2px solid #3B2A1A;
            color: #1f4d2c;
        }

        .cp-stage-section .qz-stat-pill.pill-incorrect,
        .cp-review-section .qz-stat-pill.pill-incorrect {
            background: #ff9b8f;
            border: 2px solid #3B2A1A;
            color: #5a1111;
        }

        /* Item review list → cream panel */
        .cp-stage-section .dd-results .dd-review-list,
        .cp-review-section .dd-results .dd-review-list {
            margin-top: 18px;
            padding: 24px 24px 12px;
            background: #f7f0dc;
            border-radius: 20px;
            box-shadow: 0 14px 34px rgba(0, 0, 0, .35), inset 0 0 0 1px rgba(59, 42, 26, .08);
        }

        .cp-stage-section .dd-results .question-card,
        .cp-review-section .dd-results .question-card {
            background: #fffaf0;
            border: 2.5px solid #3B2A1A;
            box-shadow: 0 4px 0 #a06b31;
            border-radius: 14px;
        }

        .cp-stage-section .dd-results .q-num-label,
        .cp-review-section .dd-results .q-num-label {
            color: #6b4423;
        }

        .cp-stage-section .dd-results .q-text,
        .cp-review-section .dd-results .q-text {
            color: #3B2A1A;
        }

        .cp-stage-section .dd-results .review-choice,
        .cp-review-section .dd-results .review-choice {
            border-radius: 12px;
            font-weight: 700;
        }

        /* ============ CONNECT THE DOTS — TIMELINE REVIEW ROWS (SAME AS ARRANGE STEPS) ============ */

        .cp-stage-section .dd-review-list .arr-item,
        .cp-review-section .dd-review-list .arr-item {
            height: auto;
            min-height: 64px;
            margin-bottom: 12px;
            background: #fffaf0;
            border-width: 2.5px;
            border-style: solid;
            border-radius: 14px;
            cursor: default;
        }

        /* ✓ Correct pair */
        .cp-stage-section .dd-review-list .arr-item[style*="neon-green"],
        .cp-review-section .dd-review-list .arr-item[style*="neon-green"] {
            background: #dcf7e3;
            border-color: #3f9e5a !important;
            box-shadow: 0 4px 0 #3f9e5a;
            margin: 0 0 16px;
        }

        .cp-stage-section .dd-review-list .arr-item[style*="neon-green"]::after,
        .cp-review-section .dd-review-list .arr-item[style*="neon-green"]::after {
            content: "✓";
            margin-left: auto;
            color: #3f9e5a;
            font-size: 20px;
            font-weight: 900;
        }

        .cp-stage-section .dd-review-list .arr-item-text[style*="neon-green"],
        .cp-review-section .dd-review-list .arr-item-text[style*="neon-green"] {
            color: #1f5c33 !important;
            font-weight: 700;
        }

        /* ✗ Wrong pair */
        .cp-stage-section .dd-review-list .arr-item[style*="ff4d6d"],
        .cp-review-section .dd-review-list .arr-item[style*="ff4d6d"] {
            background: #ffe1dd;
            border-color: #c0392b !important;
            box-shadow: 0 4px 0 #c0392b;
        }

        .cp-stage-section .dd-review-list .arr-item[style*="ff4d6d"]::after,
        .cp-review-section .dd-review-list .arr-item[style*="ff4d6d"]::after {
            content: "✗";
            margin-left: auto;
            color: #c0392b;
            font-size: 20px;
            font-weight: 900;
        }

        .cp-stage-section .dd-review-list .arr-item-text[style*="ff4d6d"],
        .cp-review-section .dd-review-list .arr-item-text[style*="ff4d6d"] {
            color: #8e1b12 !important;
            font-weight: 700;
        }

        /* Number circles */
        .cp-stage-section .dd-review-list .arr-circle-num,
        .cp-review-section .dd-review-list .arr-circle-num {
            border-width: 2.5px;
            font-weight: 800;
        }

        .cp-stage-section .dd-review-list .arr-circle-num[style*="neon-green"],
        .cp-review-section .dd-review-list .arr-circle-num[style*="neon-green"] {
            background: #7be495;
            border-color: #3B2A1A !important;
            color: #1f4d2c !important;
        }

        .cp-stage-section .dd-review-list .arr-circle-num[style*="ff4d6d"],
        .cp-review-section .dd-review-list .arr-circle-num[style*="ff4d6d"] {
            background: #ff9b8f;
            border-color: #3B2A1A !important;
            color: #5a1111 !important;
        }

        /* Timeline line */
        .cp-stage-section .dd-review-list .arr-connector-line,
        .cp-review-section .dd-review-list .arr-connector-line {
            width: 3px;
            background: #8a6d4a;
        }

        /* "Correct match: X" note */
        .cp-stage-section .dd-review-list>div:not(.arr-item),
        .cp-review-section .dd-review-list>div:not(.arr-item) {
            display: inline-block;
            margin: -2px 0 16px 0 !important;
            padding: 5px 12px;
            background: #ffe1dd;
            border: 2px dashed #c0392b;
            border-radius: 10px;
            color: #8e1b12 !important;
            font-size: 12.5px !important;
            font-weight: 700 !important;
        }

        /* ============ DRAG & DROP — RESULTS PAGE (WOOD STYLE) ============ */

        /* Title → wooden plaque */
        .dd-stage-section .dd-results h2,
        .dd-review-section .dd-results h2 {
            margin: 10px 0 0;
            padding: 16px 20px;
            background: #dba05f;
            border: 2.5px solid #3B2A1A;
            border-radius: 14px;
            box-shadow: 0 4px 0 #a06b31, 0 6px 12px rgba(0, 0, 0, .25);
            color: #3B2A1A;
            font-family: "Orbitron", sans-serif;
            font-size: 18px;
            font-weight: 800;
            letter-spacing: .04em;
            text-transform: uppercase;
            text-align: center;
        }

        /* Accuracy / Stats cards → cream paper */
        .qz-overlay.open .dd-stage-section .qz-result-card,
        .qz-overlay.open .dd-review-section .qz-result-card {
            margin: 22px 0 16px;
            background: #f7f0dc;
            border: 2.5px solid #3B2A1A;
            border-radius: 16px;
            box-shadow: 0 4px 0 #a06b31, 0 10px 24px rgba(0, 0, 0, .3);
        }

        .qz-overlay.open .dd-stage-section .qz-result-label,
        .qz-overlay.open .dd-review-section .qz-result-label {
            color: #3B2A1A;
            font-weight: 800;
        }

        .qz-overlay.open .dd-stage-section .qz-result-count,
        .qz-overlay.open .dd-review-section .qz-result-count {
            color: #6b4423;
            font-weight: 700;
        }

        .dd-stage-section .qz-accuracy-track,
        .dd-review-section .qz-accuracy-track {
            height: 24px;
            background: #e8d9b8;
            border: 2px solid #3B2A1A;
        }

        .dd-stage-section .qz-accuracy-fill,
        .dd-review-section .qz-accuracy-fill {
            background: #7be495;
        }

        .qz-overlay.open .dd-stage-section .qz-accuracy-pct,
        .qz-overlay.open .dd-review-section .qz-accuracy-pct {
            background: #dba05f;
            border: 2px solid #3B2A1A;
            color: #3B2A1A;
            font-weight: 800;
        }

        /* Correct / Incorrect pills */
        .dd-stage-section .qz-stat-pill.pill-correct,
        .dd-review-section .qz-stat-pill.pill-correct {
            background: #7be495;
            border: 2px solid #3B2A1A;
            color: #1f4d2c;
        }

        .dd-stage-section .qz-stat-pill.pill-incorrect,
        .dd-review-section .qz-stat-pill.pill-incorrect {
            background: #ff9b8f;
            border: 2px solid #3B2A1A;
            color: #5a1111;
        }

        /* Item list → cream panel */
        .dd-stage-section .dd-results .dd-review-list,
        .dd-review-section .dd-results .dd-review-list {
            margin-top: 18px;
            padding: 24px 24px 12px;
            background: #f7f0dc;
            border-radius: 20px;
            box-shadow: 0 14px 34px rgba(0, 0, 0, .35), inset 0 0 0 1px rgba(59, 42, 26, .08);
        }

        /* Result rows */
        .dd-results .dd-review-list .arr-item.dd-res-item {
            height: auto;
            min-height: 64px;
            margin-bottom: 12px;
            border: 2.5px solid;
            border-radius: 14px;
            cursor: default;
        }

        .dd-results .dd-review-list .arr-item.dd-res-item::after {
            margin-left: auto;
            font-size: 20px;
            font-weight: 900;
        }

        /* ✓ Correct */
        .dd-results .dd-review-list .arr-item.dd-res-correct {
            background: #dcf7e3;
            border-color: #3f9e5a;
            box-shadow: 0 4px 0 #3f9e5a;
            margin-bottom: 16px;
        }

        .dd-results .dd-review-list .arr-item.dd-res-correct::after {
            content: "✓";
            color: #3f9e5a;
        }

        .dd-results .dd-review-list .dd-res-correct .arr-item-text {
            color: #1f5c33;
            font-weight: 700;
        }

        /* ✗ Wrong */
        .dd-results .dd-review-list .arr-item.dd-res-wrong {
            background: #ffe1dd;
            border-color: #c0392b;
            box-shadow: 0 4px 0 #c0392b;
        }

        .dd-results .dd-review-list .arr-item.dd-res-wrong::after {
            content: "✗";
            color: #c0392b;
        }

        .dd-results .dd-review-list .dd-res-wrong .arr-item-text {
            color: #8e1b12;
            font-weight: 700;
        }

        /* Optional subtitle under the item name */
        .dd-results .dd-review-list .dd-res-sub {
            display: block;
            font-size: 12px;
            font-weight: 600;
            opacity: .7;
            margin-top: 2px;
        }

        /* "Correct category: X" → small red tag */
        .dd-results .dd-review-list .dd-res-note {
            display: inline-block;
            margin: -2px 0 16px 0;
            padding: 5px 12px;
            background: #ffe1dd;
            border: 2px dashed #c0392b;
            border-radius: 10px;
            color: #8e1b12;
            font-size: 12.5px;
            font-weight: 700;
        }

        /* ============ BONBON RESULT POP ============ */
        .BonBon-parent.bonbon-result-pop img {
            animation: bonbonResultPop .55s cubic-bezier(.2, .8, .2, 1);
        }

        @keyframes bonbonResultPop {
            0% {
                transform: scale(.6) translateY(20px);
                opacity: 0;
            }

            60% {
                transform: scale(1.08) translateY(-4px);
                opacity: 1;
            }

            100% {
                transform: scale(1) translateY(0);
                opacity: 1;
            }
        }

        .fconf-overlay {
            position: fixed;
            inset: 0;
            z-index: 100005;
            background: rgba(10, 14, 40, .6);
            backdrop-filter: blur(2px);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 16px;
            opacity: 0;
            transition: opacity .2s ease;
        }

        .fconf-overlay.show {
            opacity: 1;
        }

        .fconf-box {
            width: 100%;
            max-width: 420px;
            background: #f7f0dc;
            border: 3px solid #3B2A1A;
            border-radius: 22px;
            box-shadow: 0 8px 0 #a06b31, 0 24px 60px rgba(0, 0, 0, .45);
            padding: 22px 22px 20px;
            text-align: center;
            transform: translateY(12px) scale(.96);
            transition: transform .25s cubic-bezier(.2, .8, .2, 1);
        }

        .fconf-overlay.show .fconf-box {
            transform: none;
        }

        .fconf-bot {
            width: 110px;
            height: auto;
            margin: -70px auto 6px;
            display: block;
            filter: drop-shadow(0 10px 10px rgba(0, 0, 0, .35));
        }

        .fconf-chip {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #dba05f;
            border: 2px solid #3B2A1A;
            color: #3B2A1A;
            font-size: 12px;
            font-weight: 800;
            letter-spacing: .5px;
            text-transform: uppercase;
            padding: 4px 12px;
            border-radius: 30px;
        }

        .fconf-title {
            margin: 12px 0 6px;
            font-family: "Orbitron", sans-serif;
            font-size: 20px;
            font-weight: 800;
            color: #3B2A1A;
        }

        .fconf-msg {
            margin: 0 0 12px;
            font-size: 14.5px;
            font-weight: 600;
            color: #5a4330;
            line-height: 1.5;
        }

        .fconf-stat {
            display: inline-block;
            margin-bottom: 16px;
            padding: 6px 14px;
            border-radius: 99px;
            background: #fffaf0;
            border: 2px dashed #8a6d4a;
            color: #3B2A1A;
            font-size: 13px;
            font-weight: 800;
        }

        .fconf-stat.warn {
            background: #ffe1dd;
            border-color: #c0392b;
            color: #8e1b12;
        }

        .fconf-actions {
            display: flex;
            gap: 12px;
        }

        .fconf-btn {
            flex: 1;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 11px 16px;
            border-radius: 14px;
            border: 2.5px solid #3B2A1A;
            color: #3B2A1A;
            font-family: "Orbitron", sans-serif;
            font-size: 13.5px;
            font-weight: 800;
            letter-spacing: .05em;
            text-transform: uppercase;
            cursor: pointer;
            transition: transform .12s ease, box-shadow .12s ease, background .12s ease;
        }

        .fconf-btn.no {
            background: #dba05f;
            box-shadow: 0 4px 0 #a06b31;
        }

        .fconf-btn.no:hover {
            background: #e8b073;
        }

        .fconf-btn.yes {
            background: #7be495;
            box-shadow: 0 4px 0 #3f9e5a;
        }

        .fconf-btn.yes:hover {
            background: #93f0aa;
        }

        .fconf-btn:active {
            transform: translateY(3px);
            box-shadow: 0 1px 0 rgba(0, 0, 0, .35);
        }

        @media (max-width: 420px) {
            .fconf-actions {
                flex-direction: column-reverse;
            }
        }

        /* =====================================================
   RESPONSIVE — lessons, splash, quiz & games
   (keep this as the LAST <style> on the page)
===================================================== */

        /* ---------- media keeps its shape ---------- */
        .video-card iframe {
            height: auto;
            aspect-ratio: 16 / 9;
        }

        .lesson-text-card img,
        .lesson-text-card table {
            max-width: 100%;
        }

        .lesson-text-card table {
            display: block;
            overflow-x: auto;
        }

        /* ================= ≤ 1200px ================= */
        @media (max-width: 1200px) {
            .lessons-content-wrap {
                margin: 0 40px;
                padding: 40px 24px 35px;
            }

            .fc-grid {
                grid-template-columns: repeat(3, 1fr);
            }
        }

        /* ================= ≤ 1100px ================= */
        @media (max-width: 1100px) {

            /* FIX: the game screen was centered vertically. When the content is
           taller than the phone, the TOP (back button, title) was pushed
           above the screen where you can't scroll to it. Start at the top. */
            .qz-overlay.open {
                justify-content: flex-start;
                overflow-x: hidden;
            }
        }

        /* ================= "How to play" boxes (≤ 920px) ================= */
        @media (max-width: 920px) {

            .arrtut-overlay,
            .ddtut-overlay,
            .cptut-overlay {
                align-items: center;
                overflow-x: hidden;
                padding: 16px 14px 24px;
            }

            /* FIX: BonBon's bubble had a 2rem left margin that pushed the
           "How to play" box off the right side of the screen */
            .tutbot {
                margin-left: 0;
                width: 100%;
                max-width: 600px;
            }

            .arrtut-box,
            .ddtut-box,
            .cptut-box {
                width: 100%;
            }
        }

        /* ================= ≤ 600px (phones) ================= */
        @media (max-width: 600px) {

            /* Room at the top only when the timer / music button is showing */
            .qz-overlay.open {
                padding: 20px 14px 40px;
            }

            .qz-overlay.open.has-topbar {
                padding-top: 74px;
            }

            /* Timer + music button scroll WITH the game instead of floating
           over the cards (moved into the game screen by the script below) */
            .gtimer.is-docked {
                position: absolute;
                top: 16px;
            }

            #gameMusicBtn.is-docked {
                position: absolute !important;
                top: 14px !important;
                right: 14px !important;
            }

            /* Back arrow + menu button row: always visible, never squeezed */
            .qz-overlay .section-header,
            .qz-overlay .dd-nav-back {
                display: flex;
                align-items: center;
                justify-content: space-between;
                margin-bottom: 4px;
            }

            .qz-overlay .btn-exit-quiz {
                flex-shrink: 0;
                margin-bottom: 12px;
            }

            /* ---- QUIZ: tidy spacing ---- */
            .qz-overlay :is(#section-quizzes, #section-activity-stage) .qz-counter {
                margin: 0 0 14px;
            }

            .qz-overlay :is(#section-quizzes, #section-activity-stage) .qz-progress-track {
                height: 18px;
                margin-bottom: 18px;
            }

            .qz-overlay :is(#section-quizzes, #section-activity-stage) .qz-choices {
                gap: 12px;
            }

            .qz-choice-btn {
                min-height: 58px;
            }

            /* ---- ARRANGE THE STEPS ---- */
            .qz-overlay.open .arr-stage-section .arr-counter {
                margin: 0 0 16px;
            }

            .arr-stage-section .arr-item {
                min-height: 72px;
                margin-bottom: 12px;
            }

            .arr-stage-section .arr-item-controls {
                flex-shrink: 0;
            }

            /* FIX: "Belongs at position X" note sat ON TOP of the number line.
           Push it to the right of the line (circle 30px + gap 8px). */
            .arr-stage-section .dd-review-list>div:not(.arr-row),
            .arr-review-section .dd-review-list>div:not(.arr-row) {
                display: block;
                width: fit-content;
                max-width: calc(100% - 38px);
                margin: -4px 0 14px 38px !important;
            }

            .arr-stage-section .dd-review-list .arr-item,
            .arr-review-section .dd-review-list .arr-item {
                min-height: 64px;
            }

            /* ---- CONNECT THE DOTS: every card the SAME height ---- */
            .cp-stage-section .cp-board-title {
                margin: 0 0 16px;
            }

            .cp-stage-section .cp-columns {
                gap: 22px;
            }

            .cp-stage-section .cp-column {
                gap: 14px;
            }

            .cp-stage-section .cp-item {
                height: 92px;
                min-height: 92px;
                padding: 8px 10px;
                align-items: center;
                overflow: hidden;
                font-size: 12.5px;
                line-height: 1.3;
            }

            .cp-stage-section .cp-item .cp-dot {
                flex-shrink: 0;
            }

            /* ---- DRAG & DROP ---- */
            .dd-item-row[data-role="bank"] .dd-card,
            .dd-item-row[data-role="bank"] .dd-card-placeholder {
                height: 68px;
            }

            .dd-socket-slot .dd-card {
                min-height: 64px;
            }

            /* ---- nav buttons at the bottom: never wrap onto two lines ---- */
            .qz-nav-row .btn-qnav-prev,
            .qz-nav-row .btn-qnav-next {
                white-space: nowrap;
            }
        }

        /* ================= ≤ 380px (small phones) ================= */
        @media (max-width: 380px) {
            .cp-stage-section .cp-item {
                height: 100px;
                min-height: 100px;
                font-size: 11.5px;
            }

            .cp-stage-section .cp-columns {
                gap: 14px;
            }
        }

        /* =====================================================
   RESPONSIVE — lessons, splash, quiz & games
   (keep this as the LAST part of the <style> in <head>)
===================================================== */

        /* ---------- media keeps its shape ---------- */
        .video-card iframe {
            height: auto;
            aspect-ratio: 16 / 9;
        }

        .lesson-text-card img,
        .lesson-text-card table {
            max-width: 100%;
        }

        .lesson-text-card table {
            display: block;
            overflow-x: auto;
        }

        /* ================= ≤ 1200px ================= */
        @media (max-width: 1200px) {
            .lessons-content-wrap {
                margin: 0 40px;
                padding: 40px 24px 35px;
            }

            .fc-grid {
                grid-template-columns: repeat(3, 1fr);
            }
        }

        /* ================= ≤ 1100px  (game / quiz screens) ================= */
        @media (max-width: 1100px) {

            /* BonBon doesn't fit beside the game anymore → hide it */
            .qz-overlay .BonBon-parent {
                display: none !important;
            }

            /* Game starts at the TOP (not centered) so the back button
               is never pushed above the screen */
            .qz-overlay.open {
                flex-direction: column;
                align-items: stretch;
                justify-content: flex-start;
                gap: 0;
                padding: 24px 20px 40px;
                overflow-x: hidden;
            }

            .qz-overlay #section-quizzes,
            .qz-overlay #section-activity-stage,
            .qz-overlay.open #section-activity-stage,
            #dd-section,
            #arr-section,
            #cp-section,
            #arr-review-section,
            #cp-review,
            .dd-review-section {
                max-width: 760px;
                width: 100%;
                margin: 0 auto;
            }
        }

        /* ================= ≤ 920px  ("How to play" boxes) ================= */
        @media (max-width: 920px) {

            /* BonBon's bubble had a 2rem left margin that pushed the
               "How to play" box off the screen */
            .arrtut-overlay .tutbot,
            .ddtut-overlay .tutbot,
            .cptut-overlay .tutbot {
                margin-left: 0;
                width: 100%;
                max-width: 600px;
            }

            .arrtut-overlay,
            .ddtut-overlay,
            .cptut-overlay {
                overflow-x: hidden;
            }

            .arrtut-box,
            .ddtut-box,
            .cptut-box {
                width: 100%;
            }
        }

        /* ================= ≤ 900px  (tablets) ================= */
        @media (max-width: 900px) {

            .img-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .ov-hero {
                padding: 22px 20px 26px;
            }

            .sb-lesson-list {
                padding: 20px 16px 50px;
            }

            .ls-open-btn {
                display: inline-flex;
                position: static;
                /* no longer fixed: it takes up its own space */
                align-items: center;
                gap: 8px;
                padding: 9px 16px;
                margin: 0 0 18px;
                /* space between the button and the lesson badge/title */
                border-radius: 99px;
                background: var(--neon-cyan);
                color: #fff;
                font-size: 13.5px;
                font-weight: 700;
                /* box-shadow: 0 6px 16px rgba(0, 119, 204, 0.3); */
                cursor: pointer;
            }

            /* room so the pinned button doesn't cover the lesson title */
            .lessons-content-wrap {
                padding-top: 72px;
            }


            /* ---- splash: bubble above the robot, centered ---- */
            .splash-card {
                margin: 0;
                max-width: 92vw;
                padding: 0 16px;
            }

            .module-splash .speech-bubble.bubble-1 {
                position: relative;
                left: auto;
                top: auto;
                width: 100%;
                max-width: 360px;
                order: -1;
                margin-bottom: 22px;
                text-align: left;
            }

            .module-splash .speech-bubble.bubble-1::after {
                right: auto;
                left: 50%;
                top: auto;
                bottom: -6px;
                transform: translateX(-50%) rotate(45deg);
            }

            .splash-bot-icon img {
                width: 180px;
                height: auto;
            }

            .back-module {
                left: 18px;
                top: 18px;
            }

            /* ---- lesson content ---- */
            .lessons-content-wrap {
                margin: 0;
                padding: 24px 20px 40px;
            }

            .lesson-main-title,
            .video-card-title,
            .act-hero-title,
            .quiz-hero-title,
            .callout-body .cb-title {
                font-size: 20px;
            }

            .lesson-text-card-title,
            .img-grid-header .img-grid-title {
                font-size: 16.5px;
            }

            .img-grid-1 .img-item {
                height: auto;
                max-height: 360px;
            }

            .fc-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            /* ---- BonBon prompt before quiz / games: robot small, bubble beside ---- */
            .content-quiz-cta {
                display: flex;
                align-items: flex-end;
                gap: 12px;
            }

            .content-quiz-cta img {
                width: 120px;
                height: auto;
                flex-shrink: 0;
            }

            .content-quiz-cta .bubble-quiz {
                position: relative;
                left: auto;
                top: auto;
                width: auto;
                flex: 1;
                min-width: 0;
                margin-bottom: 20px;
            }

            /* ---- lesson bottom nav ---- */
            .lesson-bottom-nav {
                flex-wrap: wrap;
                gap: 12px;
            }

            /* ---- game boards ---- */
            .dd-drop-box {
                height: auto;
                padding: 18px 14px;
            }

            .cp-columns {
                gap: 40px;
            }

            .cp-stage-section .cp-board {
                padding: 22px 16px;
            }
        }

        /* ================= ≤ 600px  (phones) ================= */
        @media (max-width: 600px) {

            /* ---- splash ---- */
            .splash-bot-icon img {
                width: 140px;
            }

            .module-splash .speech-bubble.bubble-1 {
                max-width: 100%;
                padding: 14px 16px;
            }

            /* ---- lesson content ---- */
            .lessons-content-wrap {
                padding: 24px 16px 40px;
            }

            .lesson-text-card {
                font-size: 14px;
                line-height: 1.75;
            }

            .lesson-main-title,
            .video-card-title,
            .act-hero-title,
            .quiz-hero-title,
            .callout-body .cb-title {
                font-size: 18px;
            }

            .img-grid.img-grid-2,
            .img-grid {
                grid-template-columns: 1fr !important;
            }

            .fc-item {
                height: 140px;
            }

            .fc-text {
                font-size: 12px;
            }

            /* ---- BonBon prompt: hide the robot, bubble full width ---- */
            .content-quiz-cta img {
                display: none;
            }

            .content-quiz-cta .bubble-quiz {
                margin-bottom: 0;
                padding: 14px 16px;
            }

            .bubble-quiz .btn-take-quiz.btn-visible {
                max-height: none;
                width: 100%;
                justify-content: center;
            }

            /* ---- lesson bottom nav: full-width buttons ---- */
            .lesson-bottom-nav {
                flex-direction: column;
                align-items: stretch;
            }

            .lesson-bottom-nav .ls-nav-group {
                display: flex;
                gap: 10px;
            }

            .lesson-bottom-nav .ls-nav-group>* {
                flex: 1;
                justify-content: center;
            }

            .lesson-bottom-nav .ls-pg-count {
                text-align: center;
                order: -1;
            }

            /* ---- game screen shell ---- */
            .qz-overlay.open {
                padding: 20px 14px 40px;
            }

            /* extra room at the top only when the timer / music button shows */
            .qz-overlay.open.has-topbar {
                padding-top: 74px;
            }

            /* timer + music button scroll WITH the game (moved in by the script) */
            .gtimer.is-docked {
                position: absolute;
                top: 16px;
            }

            #gameMusicBtn.is-docked {
                position: absolute !important;
                top: 14px !important;
                right: 14px !important;
            }

            /* back arrow + menu button row */
            .qz-overlay .section-header,
            .qz-overlay .dd-nav-back {
                display: flex;
                align-items: center;
                justify-content: space-between;
                margin-bottom: 4px;
            }

            .qz-overlay .btn-exit-quiz {
                flex-shrink: 0;
                margin-bottom: 12px;
            }

            /* ---- QUIZ ---- */
            .qz-overlay :is(#section-quizzes, #section-activity-stage) .qz-counter {
                font-size: 13px;
                padding: 12px 14px;
                margin: 0 0 14px;
            }

            .qz-overlay :is(#section-quizzes, #section-activity-stage) .qz-progress-track {
                height: 18px;
                margin-bottom: 18px;
            }

            .qz-card,
            .qz-overlay :is(#section-quizzes, #section-activity-stage) .qz-card {
                padding: 28px 18px;
                min-height: 120px;
            }

            .qz-question-text {
                font-size: 17px;
            }

            .qz-overlay :is(#section-quizzes, #section-activity-stage) .qz-choices {
                gap: 12px;
            }

            .qz-choice-btn {
                padding: 14px 14px;
                font-size: 14px;
                min-height: 58px;
            }

            .qz-choice-inner {
                gap: 10px;
                min-width: 0;
            }

            .qz-choice-text {
                overflow-wrap: anywhere;
            }

            .qz-choice-letter {
                width: 30px;
                height: 30px;
                min-width: 30px;
                font-size: 12px;
            }

            .qz-side-panel-grid {
                grid-template-columns: repeat(4, 1fr);
            }

            /* ---- shared nav buttons (quiz + all games) ---- */
            .qz-nav-row {
                gap: 10px;
                flex-wrap: wrap;
            }

            .qz-nav-row .btn-qnav-prev,
            .qz-nav-row .btn-qnav-next {
                white-space: nowrap;
            }

            .qz-overlay :is(#section-quizzes, #section-activity-stage) .btn-qnav-prev,
            .qz-overlay :is(#section-quizzes, #section-activity-stage) .btn-qnav-next,
            .dd-nav-row .btn-qnav-prev,
            .dd-nav-row .btn-qnav-next,
            .qz-overlay.open .cp-stage-section .qz-nav-row .btn-qnav-prev,
            .cp-stage-section .qz-nav-row .btn-qnav-next,
            .qz-overlay.open .arr-stage-section .qz-nav-row .btn-qnav-prev,
            .arr-stage-section .qz-nav-row .btn-qnav-next {
                padding: 10px 16px;
                font-size: 12px;
                letter-spacing: .03em;
            }

            /* ---- results pages ---- */
            .qz-overlay #section-quizzes .qz-results h2,
            .dd-stage-section .dd-results h2,
            .dd-review-section .dd-results h2,
            .arr-stage-section .dd-results h2,
            .arr-review-section .dd-results h2,
            .cp-stage-section .dd-results h2,
            .cp-review-section .dd-results h2 {
                font-size: 15px;
                padding: 12px 14px;
            }

            .qz-result-card {
                padding: 16px 14px;
            }

            .qz-accuracy-pct {
                right: 4px;
            }

            .dd-results .dd-review-list,
            .arr-stage-section .dd-results .dd-review-list,
            .arr-review-section .dd-results .dd-review-list,
            .cp-stage-section .dd-results .dd-review-list,
            .cp-review-section .dd-results .dd-review-list,
            .dd-stage-section .dd-results .dd-review-list,
            .dd-review-section .dd-results .dd-review-list {
                padding: 16px 12px 6px;
            }

            /* "Belongs at position X" note: to the RIGHT of the number line */
            .arr-stage-section .dd-review-list>div:not(.arr-row),
            .arr-review-section .dd-review-list>div:not(.arr-row) {
                display: block;
                width: fit-content;
                max-width: calc(100% - 38px);
                margin: -4px 0 14px 38px !important;
            }

            .arr-stage-section .dd-review-list .arr-item,
            .arr-review-section .dd-review-list .arr-item {
                min-height: 64px;
            }

            /* ---- DRAG & DROP ---- */
            .dd-puzzle-board {
                gap: 18px;
            }

            .dd-item-row[data-role="bank"] {
                gap: 10px;
            }

            .dd-item-row[data-role="bank"] .dd-card,
            .dd-item-row[data-role="bank"] .dd-card-placeholder {
                flex: 1 1 100%;
                max-width: 100%;
                height: 68px;
            }

            .dd-card-visual {
                width: 36px;
                height: 36px;
            }

            .dd-card-visual i {
                font-size: 16px;
            }

            .dd-card-label {
                font-size: 14px;
            }

            .dd-drop-box {
                padding: 14px 10px;
                margin-top: 8px;
            }

            .dd-target-card .dd-socket,
            .dd-target-card.has-items .dd-socket {
                min-height: 110px;
                padding: 10px;
            }

            .dd-socket-slot .dd-card {
                min-height: 64px;
            }

            /* ---- ARRANGE THE STEPS ---- */
            .qz-overlay.open .arr-stage-section .arr-counter {
                padding: 14px 16px;
                margin: 0 0 16px;
            }

            .arr-stage-section .arrange-category-text {
                font-size: 16px;
            }

            .arr-stage-section .arr-list {
                padding: 16px 12px 6px;
            }

            .arr-row {
                gap: 8px;
            }

            .arr-timeline-col {
                width: 30px;
            }

            .arr-circle-num {
                width: 30px;
                height: 30px;
                min-width: 30px;
                font-size: 12.5px;
            }

            .arr-item {
                padding: 12px 10px;
                gap: 8px;
            }

            .arr-stage-section .arr-item {
                min-height: 72px;
                margin-bottom: 12px;
            }

            .arr-stage-section .arr-item-controls {
                flex-shrink: 0;
            }

            .arr-item-text {
                font-size: 13.5px;
                overflow-wrap: anywhere;
            }

            .arr-row.arr-drop-target::before {
                left: 38px;
            }

            /* ---- CONNECT THE DOTS: every card the SAME height ---- */
            .cp-stage-section .cp-board-title {
                font-size: 12.5px;
                padding: 12px 14px;
                margin: 0 0 16px;
            }

            .cp-stage-section .cp-board {
                padding: 16px 10px;
            }

            .cp-columns,
            .cp-stage-section .cp-columns {
                gap: 22px;
                margin-top: 10px;
            }

            .cp-column,
            .cp-stage-section .cp-column {
                gap: 14px;
            }

            .cp-stage-section .cp-item {
                height: 92px;
                min-height: 92px;
                padding: 8px 10px;
                gap: 8px;
                align-items: center;
                overflow: hidden;
                overflow-wrap: anywhere;
                font-size: 12.5px;
                line-height: 1.3;
            }

            .cp-stage-section .cp-item .cp-dot {
                width: 20px;
                height: 20px;
                flex-shrink: 0;
            }

            /* ---- back / menu buttons ---- */
            .qz-overlay :is(#section-quizzes, #section-activity-stage) .btn-exit-quiz,
            .dd-stage-section .btn-exit-quiz,
            .dd-review-section .btn-exit-quiz,
            .arr-stage-section .btn-exit-quiz,
            .arr-review-section .btn-exit-quiz,
            .cp-stage-section .btn-exit-quiz,
            .cp-review-section .btn-exit-quiz,
            .btn-qz-menu {
                width: 42px;
                height: 42px;
                font-size: 14px;
            }

            /* ---- timer + music button size ---- */
            .gtimer {
                top: 14px;
                padding: 7px 14px;
                font-size: 14px;
            }

            #gameMusicBtn {
                top: 14px !important;
                right: 14px !important;
                width: 40px !important;
                height: 40px !important;
                font-size: 15px !important;
            }

            /* ---- "How to play" tutorials: keep BonBon's message, drop the robot image ---- */
            .tutbot-img {
                display: none;
            }

            .tutbot {
                max-width: 100%;
            }

            .tutbot-bubble {
                margin-bottom: 4px;
                padding: 12px 16px;
            }

            .tutbot-bubble::after {
                display: none;
            }

            .arrtut-box,
            .ddtut-box,
            .cptut-box {
                padding: 16px 14px 14px;
            }

            .arrtut-stage,
            .arrtut-demo-actions {
                padding-left: 40px;
            }

            .ddtut-bank,
            .ddtut-board {
                gap: 6px;
            }

            .ddtut-board {
                padding: 8px;
            }

            .ddtut-target {
                padding: 6px 4px;
            }

            /* ---- "Are you sure?" pop-up ---- */
            .fconf-box {
                padding: 18px 16px 16px;
            }

            .fconf-title {
                font-size: 17px;
            }
        }

        /* ================= ≤ 380px  (small phones) ================= */
        @media (max-width: 380px) {
            .fc-grid {
                grid-template-columns: 1fr;
            }

            .cp-columns,
            .cp-stage-section .cp-columns {
                gap: 14px;
            }

            .cp-stage-section .cp-item {
                height: 100px;
                min-height: 100px;
                font-size: 11.5px;
                padding: 8px;
            }

            .qz-question-text {
                font-size: 15.5px;
            }
        }

        .btn-take-quiz.btn-retry {
            background: transparent;
            color: var(--neon-cyan);
            border: 1.5px solid var(--neon-cyan);
        }

        .attempts-note {
            font-size: 12.5px;
            color: var(--text-dim);
            margin: 6px 0 0 !important;
        }

        /* Remove the blue line at the top of the lesson sidebar */
        .ls-side {
            border-top: none !important;
        }

        .ls-side::before,
        .ls-side::after {
            display: none !important;
        }

        .ls-side> :first-child {
            border-top: none !important;
        }

        .the-selector-you-found {
            display: none !important;
        }

        .btn-locked-top {
            background: #f1f5f9;
            border: 1.5px solid #e2e8f0;
            color: #94a3b8;
            cursor: not-allowed;
            user-select: none;
        }
    </style>


    <script>
        /* On phones, move the timer + music button INTO the open game screen so
           they scroll with it (instead of floating over the cards).
           On bigger screens they stay where they were. */
        (function () {
            var MQ = window.matchMedia('(max-width: 600px)');

            function setCls(el, cls, on) {
                if (el && el.classList.contains(cls) !== on) el.classList.toggle(cls, on);
            }

            function items() {
                return [document.getElementById('gameMusicBtn'), document.querySelector('.gtimer')]
                    .filter(Boolean);
            }

            function sync() {
                var ov = document.querySelector('.qz-overlay.open');
                var dock = !!(ov && MQ.matches);
                var list = items();

                list.forEach(function (el) {
                    var home = dock ? ov : document.body;
                    if (el.parentNode !== home) home.appendChild(el);
                    setCls(el, 'is-docked', dock);
                });

                document.querySelectorAll('.qz-overlay').forEach(function (o) {
                    var showing = dock && o === ov && list.some(function (el) {
                        return el.classList.contains('show');
                    });
                    setCls(o, 'has-topbar', showing);
                });
            }

            function init() {
                var mo = new MutationObserver(sync);
                document.querySelectorAll('.qz-overlay').forEach(function (o) {
                    mo.observe(o, { attributes: true, attributeFilter: ['class'] });
                });
                items().forEach(function (el) {
                    mo.observe(el, { attributes: true, attributeFilter: ['class'] });
                });

                if (MQ.addEventListener) MQ.addEventListener('change', sync);
                else if (MQ.addListener) MQ.addListener(sync);

                sync();
            }

            // run after the timer + music scripts have added their buttons
            if (document.readyState === 'complete') {
                init();
            } else {
                window.addEventListener('load', init);
            }
        })();
    </script>
</head>

<body>
    <script>
        function onDomReady(fn) {
            if (document.readyState === 'interactive' || document.readyState === 'complete') {
                fn();
            } else {
                document.addEventListener('DOMContentLoaded', fn);
            }
        }
    </script>

    <script>
        (function () {
            var moduleId = <?= (int) ($moduleId ?? 0) ?>;
            var lessonId = <?= (int) ($lessonId ?? 0) ?>;
            var splashKey = 'splash_dismissed_module_' + moduleId;
            var quizKey = 'quiz_open_lesson_' + lessonId;
            var activityKey = 'activity_open_lesson_' + lessonId; // NEW
            var dragdropKey = 'dragdrop_open_lesson_' + lessonId; // NEW

            var dismissed = sessionStorage.getItem(splashKey);
            var quizWasOpen = sessionStorage.getItem(quizKey) === '1';
            var activityWasOpen = sessionStorage.getItem(activityKey) === '1'; // NEW
            var dragdropWasOpen = !!sessionStorage.getItem(dragdropKey); // NEW

            var navType = 'navigate';
            try {
                var navEntries = performance.getEntriesByType('navigation');
                if (navEntries && navEntries.length) {
                    navType = navEntries[0].type;
                } else if (performance.navigation) {
                    navType = performance.navigation.type === 1 ? 'reload' : 'navigate';
                }
            } catch (e) { }

            var cameFromWithinLessons = document.referrer.indexOf('url=subject_lessons') !== -1;

            var shouldSkip = quizWasOpen || activityWasOpen || dragdropWasOpen ||
                (dismissed && (navType === 'reload' || navType === 'back_forward' || cameFromWithinLessons));

            if (shouldSkip) {
                document.documentElement.classList.add('skip-splash');
                if (quizWasOpen || activityWasOpen || dragdropWasOpen) sessionStorage.setItem(splashKey, '1');
            } else {
                sessionStorage.removeItem(splashKey);
            }
        })();
    </script>

    <?php

    $progressPct = $totalLessons > 0 ? round(($completedCount / $totalLessons) * 100) : 0;

    $sbTotalSegments = 5;
    $sbFilledSegments = (int) round(($progressPct / 100) * $sbTotalSegments);
    $sbIsFinished = ($progressPct >= 100);

    if ($progressPct >= 100) {
        $moduleState = 'review';
        $splashBtnLabel = 'Module Review';
        $splashMsg = "You've completed this module. Feel free to review any lesson, anytime.";
    } elseif ($progressPct > 0 || !empty($isModuleStarted)) {
        $moduleState = 'continue';
        $splashBtnLabel = 'Continue Learning';
        $splashMsg = $progressPct > 0
            ? "You're {$progressPct}% through this module — keep up the great progress."
            : "Let's pick up where you left off.";
    } else {
        $moduleState = 'start';
        $splashBtnLabel = 'Start Now';
        $splashMsg = "You haven't started this module yet. Let's dive in!";
    }

    $splashFirstName = 'Student';
    if (!empty($studentName)) {
        $nameParts = explode(' ', trim($studentName));
        $splashFirstName = $nameParts[0];
    }

    $bonbonLessonMessage = "Welcome! I'm your learning assistant, ready to guide you through your journey!";

    $quizAlreadyDone = false;
    if (!empty($quizData)) {
        $quizAlreadyDone = true;
        foreach ($quizData as $qzData) {
            if (!$qzData['result']) {
                $quizAlreadyDone = false;
                break;
            }
        }
    }

    $bonbonGreetName = (!empty($splashFirstName) && $splashFirstName !== 'Student') ? ", {$splashFirstName}" : "";

    $bonbonDragDropGreeting = "Hi{$bonbonGreetName}! I'm BonBon, your matching buddy. Let's see if you can drag each item into the right category!";
    $bonbonDragDropMessage = "Drag each item's card and drop it into the category it belongs to. Tap \"Take the Activity\" below when you're ready.";

    if ($quizAlreadyDone) {
        $bonbonQuizGreeting = "Hi{$bonbonGreetName}! I'm BonBon, your quiz buddy. You've already completed this quiz — nice work!";
        $bonbonQuizMessage = "Want a refresher? Reviewing your answers is a great way to lock in what you've learned. Tap \"Review the Quiz\" below whenever you're ready.";
    } else {
        $bonbonQuizGreeting = "Hi{$bonbonGreetName}! I'm BonBon, your quiz buddy. Quick reminder — there's a short quiz ahead so you can check how well you understood this lesson.";
        $bonbonQuizMessage = "Take your time and answer honestly — it's the best way to see what's clicking and what could use another look. Tap \"Take the Quiz\" below when you're ready.";
    }

    // ADD THE TWO NEW LINES RIGHT HERE:
    $bonbonActivityGreeting = "Hi{$bonbonGreetName}! I'm BonBon, your activity buddy. Time to put what you've learned into practice!";
    $bonbonActivityMessage = "Answer each question one at a time — tap \"Take the Activity\" below when you're ready.";

    if (!empty($lesson)) {
        $bonbonCleanTitle = preg_replace('/^Lesson\s*\d+\s*:\s*/i', '', $lesson['title']);
        $bonbonIsDone = $lessonCompletion[$lessonId] ?? false;

        if ($bonbonIsDone) {
            $bonbonLessonMessage = "Nice work — you've already completed \"{$bonbonCleanTitle}\"! Feel free to review it anytime.";
        } elseif (!empty($lesson['topic'])) {
            $bonbonLessonMessage = "Let's dive into \"{$bonbonCleanTitle}\" — today we're covering {$lesson['topic']}!";
        } else {
            $bonbonLessonMessage = "Let's dive into \"{$bonbonCleanTitle}\"! I'll be right here if you need a hand.";
        }
    }
    ?>

    <div class="module-splash" id="moduleSplash">
        <div class="back-module">
            <a href="/learning_management/public/?url=modules&subject=css">
                <i class="fa fa-arrow-left"></i>
            </a>
        </div>
        <div class="splash-module-meta">
            <span class="splash-module-position">
                <i class="fa fa-book-open"></i>

                Module
                <?= $modulePosition ?> of
                <?= $moduleTotal ?>
            </span>
            <h2 class="splash-module-title">
                <?= htmlspecialchars($module['title'] ?? '') ?>
            </h2>
            <?php if (!empty($module['description'])): ?>
                <p class="splash-module-desc">
                    <?= nl2br(htmlspecialchars($module['description'])) ?>
                </p>
            <?php endif; ?>
        </div>
        <div class="splash-card">

            <div class="splash-bot-icon">
                <img src="../images/robot-lesson1.png" alt="">
            </div>
            <div class="speech-bubble bubble-1">
                <strong>BonBon</strong>
                <p id="bonbonMessage"></p>
            </div>
        </div>
    </div>

    <div class="lessons-shell" id="lessonsShell">

        <?php include("../components/offcanvas.php"); ?>

        <!-- <aside class="lessons-sidebar">

            <div class="ov-hero">
                <div class="ov-text">
                    <a class="ov-hero-back"
                        href="/learning_management/public/?url=modules&subject=<?= urlencode($subject) ?>">
                        <i class="fa fa-arrow-left"></i>
                        Back to Modules
                    </a>
                    <div class="ov-hero-top">
                        <div class="ov-hero-parent">
                            <div class="ov-hero-icon">
                                <i class="fa fa-book-open"></i>
                            </div>
                            <div>
                                <div class="ov-hero-tag">
                                    <?= htmlspecialchars($module['subject_name'] ?? $subject) ?>
                                </div>
                                <div class="ov-hero-title">
                                    <?= htmlspecialchars($module['title'] ?? '') ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="ov-hero-sub">
                        <?= $completedCount ?> of
                        <?= $totalLessons ?> lessons completed
                    </div>
                    <div class="ov-hero-track">
                        <div class="ov-hero-fill" style="width:<?= $progressPct ?>%"></div>
                    </div>
                </div>
                <div class="ov-image">
                    <div class="speech-bubble bubble-2">
                        <strong>BonBon</strong>

                        <p id="bonbonMessage2"></p>

                    </div>
                    <img src="../images/robot-ai9.png" alt="">
                </div>
            </div>

            <div class="sb-lesson-list">

                <div class="sb-nav-group-label">Lessons</div>
                <?php foreach ($lessons as $i => $l):
                    $isActive = ($l['id'] == $lessonId);
                    $isDone = $lessonCompletion[$l['id']] ?? false;
                    $rawTitle = preg_replace('/^Lesson\s*\d+\s*:\s*/i', '', $l['title']);
                    $dotClass = $isActive ? 'active-dot' : ($isDone ? 'done' : 'pending');
                    $itemClass = $isActive ? 'active' : '';
                    ?>
                    <a class="sb-nav-item <?= $itemClass ?><?= $isDone ? ' sb-nav-done' : '' ?>"
                        href="<?= lUrl($subject, $moduleId, $l['id']) ?>" style="animation-delay: <?= $i * 0.06 ?>s;">
                        <div class="sb-nav-icon icon-type-lesson <?= $dotClass ?>">
                            <?php if ($isDone): ?>
                                <i class="fa fa-check"></i>
                            <?php else: ?>
                                <i class="fa fa-book-open"></i>
                            <?php endif; ?>
                        </div>
                        <div class="sb-nav-info">
                            <div class="sb-nav-title">
                                Lesson <?= $i + 1 ?>: <?= htmlspecialchars($rawTitle) ?>
                                <?php if ($isDone): ?>
                                    <span class="sb-nav-done-badge"><i class="fa fa-check"></i> Done</span>
                                <?php endif; ?>
                            </div>
                            <div class="sb-nav-meta"><?= $isDone ? 'Completed' : 'Not started' ?></div>
                        </div>
                        <span class="sb-nav-chevron">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3">
                                <path d="M9 6l6 6-6 6" />
                            </svg>
                        </span>
                    </a>
                <?php endforeach; ?>



            </div>

            <div class="sb-footer">
                <div class="sb-user">
                    <div class="sb-avatar">
                        <?php
                        $initials = 'MA';
                        if (!empty($studentName)) {
                            $parts = explode(' ', trim($studentName));
                            $initials = strtoupper(substr($parts[0], 0, 1) . (isset($parts[1]) ? substr($parts[1], 0, 1) : ''));
                        }
                        echo htmlspecialchars($initials);
                        ?>
                    </div>
                    <div>
                        <div class="sb-user-name"><?= htmlspecialchars($studentName ?? 'Student') ?></div>
                        <div class="sb-user-id">LRN: <?= htmlspecialchars($studentLrn ?? $studentId) ?></div>
                    </div>
                </div>
            </div>
        </aside> -->

        <?php include("../components/lesson_sidebar.php"); ?>

        <div class="lessons-main">

            <div class="lessons-content-wrap">

                <?php if (!$lesson): ?>
                    <div class="empty-state">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                            <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z" />
                            <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z" />
                        </svg>
                        <p><?= !empty($lockedLessons) && count($lockedLessons) === count($lessons)
                            ? 'All lessons in this module are locked for now. Please check back later.'
                            : 'Choose a lesson from the sidebar to get started.' ?></p>
                    </div>

                <?php else:
                    $cleanTitle = preg_replace('/^Lesson\s*\d+\s*:\s*/i', '', $lesson['title']);
                    $isCurrentLessonDone = $lessonCompletion[$lessonId] ?? false;

                    $firstQzDoneEarly = true;
                    $quizDurationMinutes = 0;
                    $allQzQuestions = [];
                    $grandTotal = 0;
                    $firstQz = null;
                    $totalPages = 1;

                    if (!empty($quizData)) {
                        foreach ($quizData as $qzData) {
                            if (!$qzData['result']) {
                                $firstQzDoneEarly = false;
                                $quizDurationMinutes = 0;
                                foreach ($quizData as $qzD) {
                                    if (!$qzD['result']) {
                                        $quizDurationMinutes += (int) ($qzD['quiz']['duration_minutes'] ?? 0);
                                    }
                                }
                            }
                        }
                        foreach ($quizData as $qzId => $data) {
                            foreach ($data['questions'] as $q) {
                                $allQzQuestions[] = [
                                    'q' => $q,
                                    'qzId' => (int) $qzId,
                                    'passing_score' => (int) $data['quiz']['passing_score'],
                                    'result' => $data['result'],
                                    'quiz' => $data['quiz'],
                                ];
                            }
                        }
                        $grandTotal = count($allQzQuestions);
                        $firstData = reset($quizData);
                        $firstQz = $firstData['quiz'];
                        $questionsPerPage = 5;
                        $totalPages = $grandTotal > 0 ? (int) ceil($grandTotal / $questionsPerPage) : 1;
                    }

                    $firstQzDone = $firstQzDoneEarly;

                    // Precompute a flat list of NOT-YET-SUBMITTED activity
                    // questions across all activities in this lesson, so
                    // they can be answered one-at-a-time in the same
                    // fullscreen stage style as the quiz.
                    $pendingActivityQuestions = [];
                    $anyPendingActivity = false;
                    if (!empty($activityData)) {
                        foreach ($activityData as $pendActId => $pendData) {
                            if ($pendData['submission'] === null) {
                                $anyPendingActivity = true;
                                foreach ($pendData['questions'] as $pq) {
                                    $pendingActivityQuestions[] = [
                                        'q' => $pq,
                                        'actId' => (int) $pendActId,
                                        'activity' => $pendData['activity'],
                                    ];
                                }
                            }
                        }
                    }
                    $actGrandTotal = count($pendingActivityQuestions);
                    ?>

                    <div class="lesson-body" id="lessonBody">

                        <label for="lsSideToggle" class="ls-open-btn"><i class="fa fa-bars"></i> Lessons</label>

                        <div class="lesson-title-row">
                            <span class="lesson-num-badge">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="11"
                                    height="11">
                                    <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z" />
                                    <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z" />
                                </svg>
                                Lesson <?= $currentIndex ?>
                            </span>
                            <h3 class="lesson-main-title" id="lesson-title">
                                <?= htmlspecialchars($lesson['topic']) ?>
                            </h3>
                        </div>

                        <?php if (!empty($contentBlocks)): ?>
                            <div class="ls-section" id="section-content">

                                <?php $inImgGrid = false; ?>
                                <?php
                                $imgGroupSize = [];
                                $runStart = null;
                                $runCount = 0;
                                foreach ($contentBlocks as $idx => $block) {
                                    if ($block['type'] === 'image') {
                                        if ($runStart === null) {
                                            $runStart = $idx;
                                        }
                                        $runCount++;
                                    } else {
                                        if ($runStart !== null) {
                                            $imgGroupSize[$runStart] = $runCount;
                                        }
                                        $runStart = null;
                                        $runCount = 0;
                                    }
                                }
                                if ($runStart !== null) {
                                    $imgGroupSize[$runStart] = $runCount;
                                }
                                ?>
                                <?php foreach ($contentBlocks as $idx => $block): ?>

                                    <?php if ($block['type'] === 'text' && (trim($block['title'] ?? '') !== '' || trim($block['body'] ?? '') !== '')):
                                        if ($inImgGrid) {
                                            echo '</div></div>';
                                            $inImgGrid = false;
                                        }
                                        ?>
                                        <div class="lesson-text-card ls-page" id="block-<?= (int) $block['id'] ?>">
                                            <?php if (trim($block['title'] ?? '') !== ''): ?>
                                                <h4 class="lesson-text-card-title"><?= htmlspecialchars($block['title']) ?></h4>
                                            <?php endif; ?>
                                            <div class="lesson-text-card">
                                                <?php if (trim($block['body'] ?? '') !== ''): ?>
                                                    <?= $block['body'] ?>
                                                <?php endif; ?>
                                            </div>

                                            <?php if (!empty($block['key_idea'])): ?>
                                                <div class="callout-idea info d-flex align-items-center">
                                                    <div class="callout-icon">
                                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                            <circle cx="12" cy="12" r="10" />
                                                            <path d="M12 16v-4M12 8h.01" />
                                                        </svg>
                                                    </div>
                                                    <div class="callout-body">
                                                        <p class="m-0"><strong>Key idea:</strong>
                                                            <?= nl2br(htmlspecialchars($block['key_idea'])) ?>
                                                        </p>
                                                    </div>
                                                </div>
                                            <?php endif; ?>
                                        </div>

                                    <?php elseif ($block['type'] === 'image'):
                                        if (!$inImgGrid) {
                                            $groupTitle = trim($block['title'] ?? '');
                                            $groupSize = $imgGroupSize[$idx] ?? 1;

                                            $gridClass = 'img-grid';
                                            $gridStyle = '';
                                            if ($groupSize === 1) {
                                                $gridClass .= ' img-grid-1';
                                                $gridStyle = '';
                                            } elseif ($groupSize === 2) {
                                                $gridClass .= ' img-grid-2';
                                                $gridStyle = ' style="grid-template-columns:repeat(2, 1fr);"';
                                            }

                                            echo '<div class="img-grid-wrap ls-page" id="block-' . (int) $block['id'] . '">';
                                            if ($groupTitle !== '') {
                                                echo '<div class="img-grid-header">';
                                                echo '<h3 class="img-grid-title">' . htmlspecialchars($groupTitle) . '</h3>';
                                                echo '<div class="img-grid-meta">Reference gallery</div>';
                                                echo '</div>';
                                            }
                                            echo '<div class="' . $gridClass . '"' . $gridStyle . '>';
                                            $inImgGrid = true;
                                        }
                                        ?>
                                        <div class="img-item" onclick="dbLightbox('<?= htmlspecialchars($block['file_path']) ?>')">
                                            <img src="<?= htmlspecialchars($block['file_path']) ?>"
                                                alt="<?= htmlspecialchars($block['title'] ?? '') ?>" loading="lazy">
                                        </div>

                                    <?php elseif ($block['type'] === 'video' && !empty($block['file_path'])):
                                        if ($inImgGrid) {
                                            echo '</div></div>';
                                            $inImgGrid = false;
                                        }
                                        $embedUrl = youtubeEmbed($block['file_path']);
                                        if (!empty($embedUrl)): ?>
                                            <div class="ls-page" id="block-<?= (int) $block['id'] ?>">
                                                <?php if (!empty($block['title'])): ?>
                                                    <div class="video-card-info">
                                                        <span class="video-card-title">
                                                            <?= htmlspecialchars($block['title']) ?>
                                                        </span>
                                                    </div>
                                                <?php endif; ?>
                                                <div class="video-card">
                                                    <div class="video-card-banner"></div>
                                                    <iframe src="<?= htmlspecialchars($embedUrl) ?>" allowfullscreen loading="lazy"
                                                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture">
                                                    </iframe>
                                                </div>
                                            </div>
                                        <?php endif;
                                    endif; ?>

                                <?php endforeach; ?>

                                <?php if ($inImgGrid) {
                                    echo '</div></div>';
                                    $inImgGrid = false;
                                } ?>

                                <?php if (!empty($quizData)): ?>
                                    <div class="ls-page ls-page-quiz">
                                        <div class="quiz-hero-card">
                                            <div class="quiz-hero-inner">
                                                <div class="quiz-hero-tag">
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                                        width="11" height="11">
                                                        <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z" />
                                                        <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z" />
                                                    </svg>
                                                    Quiz
                                                </div>
                                                <div class="quiz-hero-title"><?= htmlspecialchars($firstQz['title']) ?></div>
                                                <?php if (!empty($firstQz['instructions'])): ?>
                                                    <div class="quiz-hero-desc"><?= htmlspecialchars($firstQz['instructions']) ?></div>
                                                <?php endif; ?>
                                                <?php if (!$quizAlreadyDone && $quizDurationMinutes > 0): ?>
                                                    <div class="time-limit-pill"><i class="fa fa-clock"></i>
                                                        <?= $quizDurationMinutes ?> min time limit
                                                    </div>
                                                <?php endif; ?>
                                                <?= $quizAlreadyDone ? '' : attemptPill($firstData['attempts'] ?? null) ?>
                                                <div class="quiz-stats-strip">
                                                    <div class="quiz-stat">
                                                        <div class="qs-val"><?= $grandTotal ?></div>
                                                        <div class="qs-lbl">Questions</div>
                                                    </div>
                                                    <div class="quiz-stat">
                                                        <div class="qs-val"><?= (int) $firstQz['passing_score'] ?></div>
                                                        <div class="qs-lbl">Passing Score</div>
                                                    </div>
                                                    <div class="quiz-stat">
                                                        <div class="qs-val"><?= $totalPages ?></div>
                                                        <div class="qs-lbl">Pages</div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="content-quiz-cta" id="quizCta">
                                            <img src="../images/robot-ai5.png" alt="">
                                            <div class="speech-bubble bubble-quiz">
                                                <strong>BonBon</strong>
                                                <div id="bonbonQuizGreetingStage" <?= $quizAlreadyDone ? ' style="display:none;"' : '' ?>>
                                                    <p id="bonbonMessage-quiz-greeting"></p>
                                                    <span class="bb-skip-typing" id="skipGreetingTyping"
                                                        onclick="skipBonbonGreeting()">Skip »</span>
                                                    <button type="button" class="btn-quiz-continue" id="btnQuizContinue">
                                                        Continue
                                                    </button>
                                                </div>
                                                <div id="bonbonQuizMessageStage" <?= $quizAlreadyDone ? '' : ' style="display:none;"' ?>>
                                                    <p id="bonbonMessage-quiz"></p>
                                                    <span class="bb-skip-typing" id="skipQuizMsgTyping"
                                                        onclick="skipBonbonQuizMsg()">Skip »</span>
                                                    <button type="button" class="btn-take-quiz" onclick="openQuizStage()">
                                                        <i class="fa fa-bolt"></i>
                                                        <?= (isset($firstQzDoneEarly) && $firstQzDoneEarly) ? 'Review the Quiz' : 'Take the Quiz' ?>
                                                    </button>
                                                    <?= $quizAlreadyDone ? retryUi($quizRetry, 'quiz') : '' ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div><!-- /ls-page quiz -->
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <?php
                        if (!empty($flashcards)): ?>
                            <div class="ls-section ls-page" id="section-flashcards">
                                <div class="ls-section-head">
                                    <div class="ls-section-icon icon-flash">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <rect x="2" y="5" width="20" height="14" rx="2" />
                                            <path d="M2 10h20" />
                                        </svg>
                                    </div>
                                    <span class="ls-section-title">Flashcards</span>
                                    <div class="ls-section-divider"></div>
                                    <span class="ls-section-count"><?= count($flashcards) ?> cards</span>
                                </div>
                                <div class="callout info">
                                    <div class="callout-icon">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <circle cx="12" cy="12" r="10" />
                                            <path d="M12 16v-4M12 8h.01" />
                                        </svg>
                                    </div>
                                    <div class="callout-body">
                                        <div class="flash-hero-tag">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                                width="11" height="11">
                                                <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z" />
                                                <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z" />
                                            </svg>
                                            Flashcards
                                        </div>
                                        <div class="cb-title">How to Use Flashcards</div>
                                        <p>Click any card to flip it and reveal the answer. Click again to go back to the
                                            question.
                                        </p>
                                    </div>
                                </div>
                                <div class="fc-grid">
                                    <?php foreach ($flashcards as $fc): ?>
                                        <div class="fc-item" onclick="this.classList.toggle('flipped')">
                                            <div class="fc-inner">
                                                <div class="fc-front">
                                                    <span class="fc-label">Question</span>
                                                    <span class="fc-text"><?= htmlspecialchars($fc['card_front']) ?></span>
                                                    <span class="fc-hint">Tap to reveal →</span>
                                                </div>
                                                <div class="fc-back">
                                                    <span class="fc-label">Answer</span>
                                                    <span class="fc-text"><?= htmlspecialchars($fc['card_back']) ?></span>
                                                    <span class="fc-hint">← Tap to go back</span>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                        <?php endif; ?>



                        <?php if (!empty($activityData)): ?>
                            <div class="ls-section ls-page" id="section-activities">
                                <div class="ls-section-head">
                                    <div class="ls-section-icon icon-activity">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7" />
                                            <path d="M18.5 2.5a2.12 2.12 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z" />
                                        </svg>
                                    </div>
                                    <span class="ls-section-title">Activities</span>
                                    <div class="ls-section-divider"></div>
                                    <span class="ls-section-count"><?= count($activityData) ?></span>
                                </div>

                                <?php foreach ($activityData as $actId => $data):
                                    $act = $data['activity'];
                                    $questions = $data['questions'];
                                    $isSubmitted = ($data['submission'] !== null);
                                    if (!$isSubmitted)
                                        continue; // handled by the activity stage below
                                    ?>
                                    <div class="activity-block">
                                        <div class="activity-hero-card">
                                            <div class="act-hero-tag">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                                    width="11" height="11">
                                                    <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z" />
                                                    <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z" />
                                                </svg>
                                                Hands-On Activity
                                            </div>
                                            <div class="act-hero-title"><?= htmlspecialchars($act['title']) ?></div>
                                            <?php if (!empty($act['instructions'])): ?>
                                                <div class="act-hero-desc">
                                                    <?= nl2br(htmlspecialchars($act['instructions'])) ?>
                                                </div>
                                            <?php endif; ?>
                                            <div class="act-meta-pills">
                                                <span class="meta-pill pill-white"><?= count($questions) ?> Questions</span>
                                                <span class="meta-pill pill-white">⭐ <?= (int) $act['total_points'] ?>
                                                    pts</span>
                                                <span class="meta-pill pill-white">✓ Submitted</span>
                                            </div>
                                        </div>

                                        <div class="submitted-notice">
                                            <div class="submitted-check">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                                                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
                                                    <path d="M22 4L12 14.01l-3-3" />
                                                </svg>
                                            </div>
                                            <div class="submitted-notice-text">
                                                <div class="sn-title">Activity Submitted</div>
                                                <div class="sn-sub">You have already completed this activity. Review your
                                                    answers
                                                    below.
                                                </div>
                                            </div>
                                        </div>

                                        <?php foreach ($questions as $qi => $q): ?>
                                            <div class="question-card">
                                                <div class="q-num-label">Question <?= $qi + 1 ?></div>
                                                <div class="q-text"><?= htmlspecialchars($q['question']) ?></div>
                                                <?php if ($q['question_type'] === 'multiple_choice'):
                                                    $ltrs = ['A', 'B', 'C', 'D'];
                                                    $ch = ['a' => $q['choice_a'], 'b' => $q['choice_b'], 'c' => $q['choice_c'], 'd' => $q['choice_d']];
                                                    $li = 0;
                                                    foreach ($ch as $key => $val):
                                                        if ($val === null)
                                                            continue;
                                                        $isCorrect = strtolower($key) === strtolower($q['correct_ans'] ?? '');
                                                        ?>
                                                        <div class="review-choice"
                                                            style="<?= $isCorrect ? 'border-color:#22c55e;background:rgba(34,197,94,0.06);' : '' ?>">
                                                            <span class="mc-letter"
                                                                style="<?= $isCorrect ? 'background:#22c55e;color:#fff;border-color:#22c55e;' : '' ?>"><?= $ltrs[$li++] ?></span>
                                                            <?= htmlspecialchars($val) ?>
                                                            <?php if ($isCorrect): ?>
                                                                <svg viewBox="0 0 24 24" fill="none" stroke="#22c55e" stroke-width="2.5" width="14"
                                                                    height="14" style="margin-left:auto">
                                                                    <path d="M20 6L9 17l-5-5" />
                                                                </svg>
                                                            <?php endif; ?>
                                                        </div>
                                                    <?php endforeach; ?>
                                                <?php else: ?>
                                                    <div
                                                        style="background:var(--page-surface);border:1.5px solid var(--page-border);border-radius:9px;padding:12px 14px;font-size:13.5px;color:var(--page-muted);font-style:italic;">
                                                        Essay question — written response recorded
                                                    </div>
                                                    <?php if (!empty($q['model_answer'])): ?>
                                                        <div class="callout success" style="margin-top:8px;">
                                                            <div class="callout-icon">
                                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                                    <path
                                                                        d="M9 18h6M10 22h4M12 2a7 7 0 0 1 7 7c0 2.38-1.19 4.47-3 5.74V17H8v-2.26C6.19 13.47 5 11.38 5 9a7 7 0 0 1 7-7z" />
                                                                </svg>
                                                            </div>
                                                            <div class="callout-body">
                                                                <div class="cb-title">Model Answer</div>
                                                                <p><?= nl2br(htmlspecialchars($q['model_answer'])) ?></p>
                                                            </div>
                                                        </div>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                            </div>
                                        <?php endforeach; ?>

                                    </div><!-- /activity-block -->
                                <?php endforeach; ?>

                                <?php if ($anyPendingActivity): ?>
                                    <div class="activity-hero-card">
                                        <div class="act-hero-tag">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="11"
                                                height="11">
                                                <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z" />
                                                <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z" />
                                            </svg>
                                            Hands-On Activity
                                        </div>
                                        <div class="act-hero-title">Ready to practice?</div>
                                        <div class="act-hero-desc"><?= $actGrandTotal ?>
                                            question<?= $actGrandTotal === 1 ? '' : 's' ?> waiting for you below.</div>
                                    </div>

                                    <div class="content-quiz-cta" id="activityCta">
                                        <img src="../images/robot-ai5.png" alt="">
                                        <div class="speech-bubble bubble-quiz">
                                            <strong>BonBon</strong>
                                            <div id="bonbonActivityGreetingStage">
                                                <p id="bonbonMessage-activity-greeting"></p>
                                                <span class="bb-skip-typing" id="skipActivityGreetingTyping"
                                                    onclick="skipBonbonActivityGreeting()">Skip »</span>
                                                <button type="button" class="btn-quiz-continue" id="btnActivityContinue">
                                                    Continue
                                                </button>
                                            </div>
                                            <div id="bonbonActivityMessageStage" style="display:none;">
                                                <p id="bonbonMessage-activity"></p>
                                                <span class="bb-skip-typing" id="skipActivityMsgTyping"
                                                    onclick="skipBonbonActivityMsg()">Skip »</span>
                                                <button type="button" class="btn-take-quiz" onclick="openActivityStage()">
                                                    <i class="fa fa-pencil"></i>
                                                    Take the Activity
                                                </button>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="ls-section" id="section-activity-stage" style="display:none;">
                                        <button type="button" class="btn-exit-quiz" onclick="closeActivityStage()">
                                            <i class="fa fa-arrow-left"></i>
                                        </button>
                                        <div class="qz-stage" id="actStage">
                                            <div class="qz-counter" id="actCounter">Question 1 of <?= $actGrandTotal ?></div>
                                            <div class="qz-progress-track">
                                                <div class="qz-progress-fill" id="actProgressFill"
                                                    style="width: <?= $actGrandTotal ? round(100 / $actGrandTotal) : 0 ?>%">
                                                </div>
                                            </div>

                                            <?php foreach ($pendingActivityQuestions as $qi => $item):
                                                $pq = $item['q'];
                                                $pActId = $item['actId'];
                                                $isMc = ($pq['question_type'] === 'multiple_choice');
                                                $pch = ['a' => $pq['choice_a'], 'b' => $pq['choice_b'], 'c' => $pq['choice_c'], 'd' => $pq['choice_d']];
                                                ?>
                                                <div class="qz-question-block act-question-block" data-qi="<?= $qi ?>"
                                                    data-act-id="<?= $pActId ?>" style="<?= $qi > 0 ? 'display:none;' : '' ?>">
                                                    <div class="qz-card">
                                                        <div class="qz-question-text"><?= htmlspecialchars($pq['question']) ?></div>
                                                    </div>
                                                    <?php if ($isMc):
                                                        $pLtrs = ['A', 'B', 'C', 'D'];
                                                        $pci = 0;
                                                        ?>
                                                        <div class="qz-choices">
                                                            <?php foreach ($pch as $pkey => $pval):
                                                                if ($pval === null)
                                                                    continue;
                                                                ?>
                                                                <div class="qz-choice-btn" data-color="<?= $pci ?>"
                                                                    data-qid="<?= (int) $pq['id'] ?>" data-act-id="<?= $pActId ?>"
                                                                    data-key="<?= $pkey ?>" onclick="pickMC(this)">
                                                                    <span class="qz-choice-inner">
                                                                        <span class="qz-choice-letter"><?= $pLtrs[$pci] ?></span>
                                                                        <span class="qz-choice-text"><?= htmlspecialchars($pval) ?></span>
                                                                    </span>
                                                                </div>
                                                                <?php $pci++; endforeach; ?>
                                                        </div>
                                                    <?php else: ?>
                                                        <div class="qz-fill-blank">
                                                            <textarea class="activity-answer qz-activity-textarea"
                                                                data-qid="<?= (int) $pq['id'] ?>" data-act-id="<?= $pActId ?>"
                                                                placeholder="Type your answer here…" rows="4"></textarea>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            <?php endforeach; ?>

                                            <div class="qz-nav-row">
                                                <button class="btn-qnav-prev" id="actPrevBtn" style="visibility:hidden;"
                                                    onclick="actNav(-1)">
                                                    <i class="fa fa-chevron-left"></i>
                                                    Prev
                                                </button>
                                                <button class="btn-qnav-next" id="actNextBtn" onclick="actNav(1)" disabled>
                                                    Next
                                                    <i class="fa fa-chevron-right"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <?php
                        $pendingArrangeSteps = [];
                        foreach ($arrangeStepsData as $arTitle => $arInfo) {
                            if ($arInfo['submission'] === null)
                                $pendingArrangeSteps[$arTitle] = $arInfo;
                        }
                        ?>

                        <?php if (!empty($arrangeStepsData)): ?>
                            <div class="ls-section ls-page" id="section-arrangesteps">

                                <?php foreach ($arrangeStepsData as $arTitle => $arInfo):
                                    if ($arInfo['submission'] === null)
                                        continue;
                                    $arOrder = $arInfo['submission']['order'] ?? [];
                                    $arCorrectness = $arInfo['submission']['correctness'] ?? [];
                                    $arCorrectCount = 0;
                                    foreach ($arCorrectness as $v) {
                                        if ($v)
                                            $arCorrectCount++;
                                    }
                                    $arTotal = count($arInfo['steps']);
                                    $arAccuracy = $arTotal > 0 ? round(($arCorrectCount / $arTotal) * 100) : 0;
                                    $arIncorrect = $arTotal - $arCorrectCount;
                                    ?>
                                    <?= gameHeroCard(
                                        'Arrange the Steps',
                                        $arTitle,
                                        $arInfo['game'] ?? [],
                                        count($arInfo['steps']) . ' steps to arrange in the correct order.'
                                    ) ?>
                                    <div class="content-quiz-cta">
                                        <img src="../images/robot-ai5.png" alt="">
                                        <div class="speech-bubble bubble-quiz">
                                            <strong>BonBon</strong>
                                            <p>Nice work — you've already completed "<?= htmlspecialchars($arTitle) ?>"! Want to
                                                see how you did?</p>
                                            <button type="button" class="btn-take-quiz btn-visible"
                                                onclick="openArrangeReviewStage('<?= htmlspecialchars(addslashes($arTitle), ENT_QUOTES) ?>')">
                                                <i class="fa fa-list-check"></i> Review the Activity
                                            </button>
                                            <?= retryUi($arInfo['attempts'] ?? null, 'arrange', $arTitle) ?>
                                        </div>
                                    </div>

                                    <div class="ls-section arr-review-section" id="arr-review-section"
                                        data-game-title="<?= htmlspecialchars($arTitle) ?>" data-accuracy="<?= (int) $arAccuracy ?>"
                                        style="display:none;">
                                        <button type="button" class="btn-exit-quiz"
                                            onclick="closeArrangeReviewStage('<?= htmlspecialchars(addslashes($arTitle), ENT_QUOTES) ?>')">
                                            <i class="fa fa-arrow-left"></i>
                                        </button>
                                        <div class="dd-results" style="display:block;">
                                            <h2>Arrangement Results</h2>
                                            <div class="qz-result-card">
                                                <div class="qz-result-label">Accuracy</div>
                                                <div class="qz-accuracy-row">
                                                    <div class="qz-accuracy-track">
                                                        <div class="qz-accuracy-fill" style="width:<?= $arAccuracy ?>%"></div>
                                                    </div>
                                                    <span class="qz-accuracy-pct"><?= $arAccuracy ?>%</span>
                                                </div>
                                            </div>
                                            <div class="qz-result-card">
                                                <div class="qz-result-row">
                                                    <div class="qz-result-label">Performance Stats</div>
                                                    <span class="qz-result-count"><?= $arTotal ?> steps</span>
                                                </div>
                                                <div class="qz-stat-pills">
                                                    <span class="qz-stat-pill pill-correct"><i class="fa fa-check"></i>
                                                        <?= $arCorrectCount ?> Correct</span>
                                                    <span class="qz-stat-pill pill-incorrect"><i class="fa fa-times"></i>
                                                        <?= $arIncorrect ?> Incorrect</span>
                                                </div>
                                            </div>
                                            <div class="dd-review-list">
                                                <?php
                                                $arCorrectPositionByText = [];
                                                foreach (array_values($arInfo['steps']) as $arIdx => $arStepDef) {
                                                    $arCorrectPositionByText[$arStepDef['text']] = $arIdx + 1;
                                                }

                                                $arOrderCount = count($arOrder);
                                                foreach ($arOrder as $pos => $stepText):
                                                    $isCorrect = !empty($arCorrectness[$stepText]);
                                                    $arColor = $isCorrect ? 'var(--neon-green)' : '#ff4d6d';
                                                    $isLastRow = ($pos === $arOrderCount - 1);
                                                    ?>
                                                    <div class="arr-row" style="cursor:default;">
                                                        <div class="arr-timeline-col">
                                                            <div class="arr-circle-num"
                                                                style="border-color:<?= $arColor ?>;color:<?= $arColor ?>;">
                                                                <?= $pos + 1 ?>
                                                            </div>
                                                            <?php if (!$isLastRow): ?>
                                                                <div class="arr-connector-line"></div>
                                                            <?php endif; ?>
                                                        </div>
                                                        <div class="arr-item" style="border-color:<?= $arColor ?>;cursor:default;">
                                                            <span class="arr-item-text"
                                                                style="color:<?= $arColor ?>;"><?= htmlspecialchars($stepText) ?></span>
                                                        </div>
                                                    </div>
                                                    <?php if (!$isCorrect && isset($arCorrectPositionByText[$stepText])): ?>
                                                        <div style="font-size:12px;color:#ff4d6d;margin:-8px 0 12px 54px;font-weight:600;">
                                                            Belongs at position <?= $arCorrectPositionByText[$stepText] ?>, not
                                                            <?= $pos + 1 ?>.
                                                        </div>
                                                    <?php endif; ?>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>

                                <?php foreach ($pendingArrangeSteps as $arTitle => $arInfo): ?>
                                    <div class="activity-hero-card">
                                        <div class="act-hero-tag">Arrange the Steps</div>
                                        <div class="act-hero-title"><?= htmlspecialchars($arTitle) ?></div>
                                        <?php if (!empty($arInfo['game']['instructions'])): ?>
                                            <div class="act-hero-desc">
                                                <?= nl2br(htmlspecialchars($arInfo['game']['instructions'])) ?>
                                            </div>
                                        <?php else: ?>
                                            <div class="act-hero-desc"><?= count($arInfo['steps']) ?> steps to arrange in the
                                                correct order.</div>
                                        <?php endif; ?>
                                        <?php if (!empty($arInfo['game']['duration_minutes'])): ?>
                                            <div class="time-limit-pill"><i class="fa fa-clock"></i>
                                                <?= (int) $arInfo['game']['duration_minutes'] ?> min time limit
                                            </div>
                                            <?= attemptPill($arInfo['attempts'] ?? null) ?>
                                        <?php endif; ?>
                                    </div>

                                    <div class="content-quiz-cta">
                                        <img src="../images/robot-ai5.png" alt="">
                                        <div class="speech-bubble bubble-quiz">
                                            <strong>BonBon</strong>
                                            <div class="bonbon-arr-greeting-stage">
                                                <p class="bonbon-arr-greeting-text"
                                                    data-msg="<?= htmlspecialchars("Hi{$bonbonGreetName}! I'm BonBon, your ordering buddy. Let's see if you can put these steps in the right order!") ?>">
                                                </p>
                                                <span class="bb-skip-typing skip-arr-greeting">Skip »</span>
                                                <button type="button" class="btn-quiz-continue btn-arr-continue">Continue</button>
                                            </div>
                                            <div class="bonbon-arr-message-stage" style="display:none;">
                                                <p class="bonbon-arr-message-text"
                                                    data-msg="<?= htmlspecialchars('Drag each step\'s card into order, or use the up/down arrows to move a step. Tap "Start the Activity" below when you\'re ready.') ?>">
                                                </p>
                                                <span class="bb-skip-typing skip-arr-msg">Skip »</span>
                                                <button type="button" class="btn-take-quiz"
                                                    onclick="openArrangeStage('<?= htmlspecialchars(addslashes($arTitle), ENT_QUOTES) ?>')">
                                                    <i class="fa fa-arrows-up-down"></i> Start the Activity
                                                </button>
                                            </div>
                                        </div>
                                    </div>

                                    <?php
                                    $arStepsForJs = array_map(function ($s) {
                                        return ['text' => $s['text']];
                                    }, array_values($arInfo['steps']));
                                    $arShuffled = $arStepsForJs;
                                    shuffle($arShuffled);
                                    ?>
                                    <div class="ls-section arr-stage-section" id="arr-section"
                                        data-duration="<?= (int) ($arInfo['game']['duration_minutes'] ?? 0) ?>"
                                        data-game-title="<?= htmlspecialchars($arTitle) ?>" style="display:none;">
                                        <div class="dd-nav-back">
                                            <button type="button" class="btn-exit-quiz"
                                                onclick="closeArrangeStage('<?= htmlspecialchars(addslashes($arTitle), ENT_QUOTES) ?>')">
                                                <i class="fa fa-arrow-left"></i>
                                            </button>
                                        </div>

                                        <div class="arr-board" data-game-title="<?= htmlspecialchars($arTitle) ?>"
                                            data-steps='<?= htmlspecialchars(json_encode($arShuffled), ENT_QUOTES) ?>'
                                            data-correct-order='<?= htmlspecialchars(json_encode($arStepsForJs), ENT_QUOTES) ?>'>

                                            <!-- <div class="qz-counter arr-counter">Arrange all <?= count($arInfo['steps']) ?> steps
                                                    in order</div> -->

                                            <div class="qz-counter arr-counter">
                                                <h5>Category</h5>
                                                <div class="arrange-category-text">
                                                    <?= htmlspecialchars($arInfo['game']['category']) ?>
                                                </div>
                                            </div>

                                            <!-- <?php if (!empty($arInfo['game']['category'])): ?>
                                                    <div class="arr-category-badge">
                                                        <i class="fa fa-tag"></i> <?= htmlspecialchars($arInfo['game']['category']) ?>
                                                    </div>
                                                    <div class="arr-category-badge">
                                                        <?= htmlspecialchars($arInfo['game']['category']) ?>
                                                    </div>
                                                <?php endif; ?> -->

                                            <div class="arr-list" data-role="arr-list"></div>

                                            <div class="qz-nav-row">
                                                <button type="button" class="btn-qnav-prev arr-edit-btn" style="visibility:hidden;"
                                                    onclick="arrEdit('<?= htmlspecialchars(addslashes($arTitle), ENT_QUOTES) ?>')">
                                                    <i class="fa fa-pen"></i> Edit
                                                </button>
                                                <button type="button" class="btn-qnav-next arr-ready-btn"
                                                    onclick="arrReady('<?= htmlspecialchars(addslashes($arTitle), ENT_QUOTES) ?>')">
                                                    Ready <i class="fa fa-check"></i>
                                                </button>
                                                <button type="button" class="btn-qnav-next arr-finish-btn" style="display:none;"
                                                    onclick="arrSubmit('<?= htmlspecialchars(addslashes($arTitle), ENT_QUOTES) ?>')">
                                                    Finish <i class="fa fa-check"></i>
                                                </button>
                                            </div>
                                        </div>

                                        <div class="dd-results" style="display:none;">
                                            <h2>Arrangement Results</h2>
                                            <div class="qz-result-card">
                                                <div class="qz-result-label">Accuracy</div>
                                                <div class="qz-accuracy-row">
                                                    <div class="qz-accuracy-track">
                                                        <div class="qz-accuracy-fill" style="width:0%"></div>
                                                    </div>
                                                    <span class="qz-accuracy-pct">0%</span>
                                                </div>
                                            </div>
                                            <div class="qz-result-card">
                                                <div class="qz-result-row">
                                                    <div class="qz-result-label">Performance Stats</div>
                                                    <span class="qz-result-count">0 steps</span>
                                                </div>
                                                <div class="qz-stat-pills">
                                                    <span class="qz-stat-pill pill-correct"><i class="fa fa-check"></i> 0
                                                        Correct</span>
                                                    <span class="qz-stat-pill pill-incorrect"><i class="fa fa-times"></i> 0
                                                        Incorrect</span>
                                                </div>
                                            </div>
                                            <div class="dd-review-list"></div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <?php
                        $pendingConnectPairs = [];
                        foreach ($connectPairsData as $cpTitle => $cpInfo) {
                            if ($cpInfo['submission'] === null)
                                $pendingConnectPairs[$cpTitle] = $cpInfo;
                        }
                        ?>

                        <?php if (!empty($connectPairsData)): ?>
                            <div class="ls-section ls-page" id="section-connectpairs">

                                <?php foreach ($connectPairsData as $cpTitle => $cpInfo):
                                    if ($cpInfo['submission'] === null)
                                        continue;
                                    $cpAnswers = $cpInfo['submission']['answers'] ?? [];
                                    $cpCorrectness = $cpInfo['submission']['correctness'] ?? [];
                                    $cpTotal = count($cpInfo['pairs']);
                                    $cpCorrectCount = 0;
                                    foreach ($cpCorrectness as $v) {
                                        if ($v)
                                            $cpCorrectCount++;
                                    }
                                    $cpAccuracy = $cpTotal > 0 ? round(($cpCorrectCount / $cpTotal) * 100) : 0;
                                    $cpIncorrect = $cpTotal - $cpCorrectCount;
                                    ?>
                                    <?= gameHeroCard(
                                        'Connect the Dots',
                                        $cpTitle,
                                        $cpInfo['game'] ?? [],
                                        count($cpInfo['pairs']) . ' pairs to match correctly.'
                                    ) ?>
                                    <div class="content-quiz-cta">
                                        <img src="../images/robot-ai5.png" alt="">
                                        <div class="speech-bubble bubble-quiz">
                                            <strong>BonBon</strong>
                                            <p>Nice work — you've already completed "
                                                <?= htmlspecialchars($cpTitle) ?>"! Want to see how you did?
                                            </p>
                                            <button type="button" class="btn-take-quiz btn-visible"
                                                onclick="openConnectPairsReviewStage('<?= htmlspecialchars(addslashes($cpTitle), ENT_QUOTES) ?>')">
                                                <i class="fa fa-link"></i> Review the Activity
                                            </button>
                                            <?= retryUi($cpInfo['attempts'] ?? null, 'connect', $cpTitle) ?>
                                        </div>
                                    </div>

                                    <div class="ls-section cp-review-section" data-game-title="<?= htmlspecialchars($cpTitle) ?>"
                                        data-accuracy="<?= (int) $cpAccuracy ?>" id="cp-review" style="display:none;">
                                        <button type="button" class="btn-exit-quiz"
                                            onclick="closeConnectPairsReviewStage('<?= htmlspecialchars(addslashes($cpTitle), ENT_QUOTES) ?>')">
                                            <i class="fa fa-arrow-left"></i>
                                        </button>
                                        <div class="dd-results" style="display:block;">
                                            <h2>Matching Results</h2>
                                            <div class="qz-result-card">
                                                <div class="qz-result-label">Accuracy</div>
                                                <div class="qz-accuracy-row">
                                                    <div class="qz-accuracy-track">
                                                        <div class="qz-accuracy-fill" style="width:<?= $cpAccuracy ?>%"></div>
                                                    </div>
                                                    <span class="qz-accuracy-pct">
                                                        <?= $cpAccuracy ?>%
                                                    </span>
                                                </div>
                                            </div>
                                            <div class="qz-result-card">
                                                <div class="qz-result-row">
                                                    <div class="qz-result-label">Performance Stats</div>
                                                    <span class="qz-result-count">
                                                        <?= $cpTotal ?> pairs
                                                    </span>
                                                </div>
                                                <div class="qz-stat-pills">
                                                    <span class="qz-stat-pill pill-correct"><i class="fa fa-check"></i>
                                                        <?= $cpCorrectCount ?> Correct
                                                    </span>
                                                    <span class="qz-stat-pill pill-incorrect"><i class="fa fa-times"></i>
                                                        <?= $cpIncorrect ?> Incorrect
                                                    </span>
                                                </div>
                                            </div>
                                            <div class="dd-review-list">
                                                <?php foreach ($cpInfo['pairs'] as $p):
                                                    $given = $cpAnswers[$p['left']] ?? null;
                                                    $isCorrect = !empty($cpCorrectness[$p['left']]);
                                                    $cpColor = $isCorrect ? 'var(--neon-green)' : '#ff4d6d';
                                                    ?>
                                                    <div class="arr-item" style="border-color:<?= $cpColor ?>;cursor:default;">
                                                        <span class="arr-item-text" style="color:<?= $cpColor ?>;">
                                                            <?= htmlspecialchars($p['left']) ?> →
                                                            <?= htmlspecialchars($given !== null && $given !== '' ? $given : '—') ?>
                                                        </span>
                                                    </div>
                                                    <?php if (!$isCorrect): ?>
                                                        <div style="font-size:12px;color:#ff4d6d;margin:-8px 0 12px 4px;font-weight:600;">
                                                            Correct match: <?= htmlspecialchars($p['right']) ?>
                                                        </div>
                                                    <?php endif; ?>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>

                                <?php foreach ($pendingConnectPairs as $cpTitle => $cpInfo): ?>
                                    <div class="activity-hero-card">
                                        <div class="act-hero-tag">Connect the Dots</div>
                                        <div class="act-hero-title">
                                            <?= htmlspecialchars($cpTitle) ?>
                                        </div>
                                        <?php if (!empty($cpInfo['game']['instructions'])): ?>
                                            <div class="act-hero-desc">
                                                <?= nl2br(htmlspecialchars($cpInfo['game']['instructions'])) ?>
                                            </div>
                                        <?php else: ?>
                                            <div class="act-hero-desc">
                                                <?= count($cpInfo['pairs']) ?> pairs to match correctly.
                                            </div>
                                        <?php endif; ?>
                                        <?php if (!empty($cpInfo['game']['duration_minutes'])): ?>
                                            <div class="time-limit-pill"><i class="fa fa-clock"></i>
                                                <?= (int) $cpInfo['game']['duration_minutes'] ?> min time limit
                                            </div>
                                            <?= attemptPill($cpInfo['attempts'] ?? null) ?>
                                        <?php endif; ?>
                                    </div>

                                    <div class="content-quiz-cta">
                                        <img src="../images/robot-ai5.png" alt="">
                                        <div class="speech-bubble bubble-quiz">
                                            <strong>BonBon</strong>
                                            <div class="bonbon-cp-greeting-stage">
                                                <p class="bonbon-cp-greeting-text"
                                                    data-msg="<?= htmlspecialchars("Hi{$bonbonGreetName}! I'm BonBon, your matching buddy. Let's see if you can connect each item to its correct pair!") ?>">
                                                </p>
                                                <span class="bb-skip-typing skip-cp-greeting">Skip »</span>
                                                <button type="button" class="btn-quiz-continue btn-cp-continue">Continue</button>
                                            </div>
                                            <div class="bonbon-cp-message-stage" style="display:none;">
                                                <p class="bonbon-cp-message-text"
                                                    data-msg="<?= htmlspecialchars('Tap an item on the left, then tap its matching item on the right to connect them. Tap "Take the Activity" below when you\'re ready.') ?>">
                                                </p>
                                                <span class="bb-skip-typing skip-cp-msg">Skip »</span>
                                                <button type="button" class="btn-take-quiz"
                                                    onclick="openConnectPairsStage('<?= htmlspecialchars(addslashes($cpTitle), ENT_QUOTES) ?>')">
                                                    <i class="fa fa-link"></i> Take the Activity
                                                </button>
                                            </div>
                                        </div>
                                    </div>

                                    <?php
                                    $cpPairsForJs = array_map(fn($p) => ['left' => $p['left'], 'right' => $p['right']], $cpInfo['pairs']);
                                    $cpRightShuffled = array_column($cpPairsForJs, 'right');
                                    shuffle($cpRightShuffled);
                                    ?>
                                    <div class="ls-section cp-stage-section" id="cp-section"
                                        data-duration="<?= (int) ($cpInfo['game']['duration_minutes'] ?? 0) ?>"
                                        data-game-title="<?= htmlspecialchars($cpTitle) ?>" style="display:none;">
                                        <div class="dd-nav-back">
                                            <button type="button" class="btn-exit-quiz"
                                                onclick="closeConnectPairsStage('<?= htmlspecialchars(addslashes($cpTitle), ENT_QUOTES) ?>')">
                                                <i class="fa fa-arrow-left"></i>
                                            </button>
                                        </div>

                                        <div class="cp-board-title">Drag a pin to the pin on its matching note!</div>

                                        <div class="cp-board" data-game-title="<?= htmlspecialchars($cpTitle) ?>"
                                            data-pairs='<?= htmlspecialchars(json_encode($cpPairsForJs), ENT_QUOTES) ?>'
                                            data-right-shuffled='<?= htmlspecialchars(json_encode($cpRightShuffled), ENT_QUOTES) ?>'>

                                            <div class="cp-columns">
                                                <div class="cp-column" data-role="left"></div>
                                                <svg class="cp-lines-svg"></svg>
                                                <div class="cp-column" data-role="right"></div>
                                            </div>
                                        </div>

                                        <div class="qz-nav-row">
                                            <button type="button" class="btn-qnav-prev cp-edit-btn" style="visibility:hidden;"
                                                onclick="cpEdit('<?= htmlspecialchars(addslashes($cpTitle), ENT_QUOTES) ?>')">
                                                <i class="fa fa-pen"></i> Edit
                                            </button>
                                            <button type="button" class="btn-qnav-next cp-ready-btn" disabled style="display:none;"
                                                onclick="cpReady('<?= htmlspecialchars(addslashes($cpTitle), ENT_QUOTES) ?>')">
                                                Ready <i class="fa fa-check"></i>
                                            </button>
                                            <button type="button" class="btn-qnav-next cp-finish-btn" style="display:none;"
                                                onclick="cpSubmit('<?= htmlspecialchars(addslashes($cpTitle), ENT_QUOTES) ?>')">
                                                Finish <i class="fa fa-check"></i>
                                            </button>
                                        </div>

                                        <div class="dd-results" style="display:none;">
                                            <h2>Matching Results</h2>
                                            <div class="qz-result-card">
                                                <div class="qz-result-label">Accuracy</div>
                                                <div class="qz-accuracy-row">
                                                    <div class="qz-accuracy-track">
                                                        <div class="qz-accuracy-fill" style="width:0%"></div>
                                                    </div>
                                                    <span class="qz-accuracy-pct">0%</span>
                                                </div>
                                            </div>
                                            <div class="qz-result-card">
                                                <div class="qz-result-row">
                                                    <div class="qz-result-label">Performance Stats</div>
                                                    <span class="qz-result-count">0 pairs</span>
                                                </div>
                                                <div class="qz-stat-pills">
                                                    <span class="qz-stat-pill pill-correct"><i class="fa fa-check"></i> 0
                                                        Correct</span>
                                                    <span class="qz-stat-pill pill-incorrect"><i class="fa fa-times"></i> 0
                                                        Incorrect</span>
                                                </div>
                                            </div>
                                            <div class="dd-review-list"></div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                    </div><!-- /lesson-body -->

                    <?php
                    $pendingDragDrops = [];
                    foreach ($dragDropData as $ddTitle => $ddInfo) {
                        if ($ddInfo['submission'] === null)
                            $pendingDragDrops[$ddTitle] = $ddInfo;
                    }
                    ?>

                    <?php if (!empty($dragDropData)): ?>
                        <div class="ls-section ls-page" id="section-dragdrop">

                            <?php foreach ($dragDropData as $ddTitle => $ddInfo):
                                if ($ddInfo['submission'] === null)
                                    continue;
                                $ddAnswers = $ddInfo['submission']['answers'] ?? [];
                                $ddCorrectness = $ddInfo['submission']['correctness'] ?? [];
                                $ddTotal = count($ddInfo['items']);
                                $ddCorrectCount = 0;
                                foreach ($ddCorrectness as $v) {
                                    if ($v)
                                        $ddCorrectCount++;
                                }
                                $ddAccuracy = $ddTotal > 0 ? round(($ddCorrectCount / $ddTotal) * 100) : 0;
                                $ddIncorrect = $ddTotal - $ddCorrectCount;
                                ?>
                                <?= gameHeroCard(
                                    'Drag and Drop',
                                    $ddTitle,
                                    $ddInfo['game'] ?? [],
                                    count($ddInfo['items']) . ' items to sort into ' . count($ddInfo['categories'] ?? []) . ' categories.'
                                ) ?>
                                <div class="content-quiz-cta">
                                    <img src="../images/robot-ai5.png" alt="">
                                    <div class="speech-bubble bubble-quiz">
                                        <strong>BonBon</strong>
                                        <p>Nice work — you've already completed "
                                            <?= htmlspecialchars($ddTitle) ?>"! Want to see how you
                                            did?
                                        </p>
                                        <button type="button" class="btn-take-quiz btn-visible"
                                            onclick="openDragDropReviewStage('<?= htmlspecialchars(addslashes($ddTitle), ENT_QUOTES) ?>')">
                                            <i class="fa fa-shuffle"></i> Review the Activity
                                        </button>
                                        <?= retryUi($ddInfo['attempts'] ?? null, 'dragdrop', $ddTitle) ?>
                                    </div>
                                </div>

                                <div class="ls-section dd-review-section" data-game-title="<?= htmlspecialchars($ddTitle) ?>"
                                    data-accuracy="<?= (int) $ddAccuracy ?>" style="display:none;">
                                    <button type="button" class="btn-exit-quiz"
                                        onclick="closeDragDropReviewStage('<?= htmlspecialchars(addslashes($ddTitle), ENT_QUOTES) ?>')">
                                        <i class="fa fa-arrow-left"></i>
                                    </button>
                                    <div class="dd-results" style="display:block;">
                                        <h2>Matching Results</h2>
                                        <div class="qz-result-card">
                                            <div class="qz-result-label">Accuracy</div>
                                            <div class="qz-accuracy-row">
                                                <div class="qz-accuracy-track">
                                                    <div class="qz-accuracy-fill" style="width:<?= $ddAccuracy ?>%"></div>
                                                </div>
                                                <span class="qz-accuracy-pct">
                                                    <?= $ddAccuracy ?>%
                                                </span>
                                            </div>
                                        </div>
                                        <div class="qz-result-card">
                                            <div class="qz-result-row">
                                                <div class="qz-result-label">Performance Stats</div>
                                                <span class="qz-result-count">
                                                    <?= $ddTotal ?> items
                                                </span>
                                            </div>
                                            <div class="qz-stat-pills">
                                                <span class="qz-stat-pill pill-correct"><i class="fa fa-check"></i>
                                                    <?= $ddCorrectCount ?> Correct
                                                </span>
                                                <span class="qz-stat-pill pill-incorrect"><i class="fa fa-times"></i>
                                                    <?= $ddIncorrect ?> Incorrect
                                                </span>
                                            </div>
                                        </div>
                                        <div class="dd-review-list">
                                            <?php foreach ($ddInfo['items'] as $item):
                                                $given = $ddAnswers[$item['label']] ?? null;
                                                $isCorrect = !empty($ddCorrectness[$item['label']]);
                                                ?>
                                                <div class="arr-item dd-res-item <?= $isCorrect ? 'dd-res-correct' : 'dd-res-wrong' ?>">
                                                    <span class="arr-item-text">
                                                        <?= htmlspecialchars($item['label']) ?> →
                                                        <?= htmlspecialchars($given !== null && $given !== '' ? $given : '—') ?>
                                                        <?php if (!empty($item['subtitle'])): ?>
                                                            <span class="dd-res-sub"><?= htmlspecialchars($item['subtitle']) ?></span>
                                                        <?php endif; ?>
                                                    </span>
                                                </div>
                                                <?php if (!$isCorrect): ?>
                                                    <div class="dd-res-note">Correct category:
                                                        <?= htmlspecialchars($item['category']) ?>
                                                    </div>
                                                <?php endif; ?>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>

                            <?php foreach ($pendingDragDrops as $ddTitle => $ddInfo): ?>
                                <div class="activity-hero-card">
                                    <div class="act-hero-tag">Drag and Drop</div>
                                    <div class="act-hero-title">
                                        <?= htmlspecialchars($ddTitle) ?>
                                    </div>
                                    <?php if (!empty($ddInfo['game']['instructions'])): ?>
                                        <div class="act-hero-desc">
                                            <?= nl2br(htmlspecialchars($ddInfo['game']['instructions'])) ?>
                                        </div>
                                    <?php else: ?>
                                        <div class="act-hero-desc">
                                            <?= count($ddInfo['items']) ?> items to sort into
                                            <?= count($ddInfo['categories']) ?> categories.
                                        </div>
                                    <?php endif; ?>
                                    <?php if (!empty($ddInfo['game']['duration_minutes'])): ?>
                                        <div class="time-limit-pill"><i class="fa fa-clock"></i>
                                            <?= (int) $ddInfo['game']['duration_minutes'] ?> min time limit
                                        </div>
                                    <?php endif; ?>
                                    <?= attemptPill($ddInfo['attempts'] ?? null) ?>
                                </div>

                                <div class="content-quiz-cta">
                                    <img src="../images/robot-ai5.png" alt="">
                                    <div class="speech-bubble bubble-quiz">
                                        <strong>BonBon</strong>
                                        <div class="bonbon-dd-greeting-stage">
                                            <p class="bonbon-dd-greeting-text"
                                                data-msg="<?= htmlspecialchars($bonbonDragDropGreeting) ?>"></p>
                                            <span class="bb-skip-typing skip-dd-greeting">Skip »</span>
                                            <button type="button" class="btn-quiz-continue btn-dd-continue">Continue</button>
                                        </div>
                                        <div class="bonbon-dd-message-stage" style="display:none;">
                                            <p class="bonbon-dd-message-text"
                                                data-msg="<?= htmlspecialchars($bonbonDragDropMessage) ?>"></p>
                                            <span class="bb-skip-typing skip-dd-msg">Skip »</span>
                                            <button type="button" class="btn-take-quiz"
                                                onclick="openDragDropStage('<?= htmlspecialchars(addslashes($ddTitle), ENT_QUOTES) ?>')">
                                                <i class="fa fa-arrows-alt"></i> Take the Activity
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <?php
                                $ddCategoryHints = $ddInfo['category_hints'] ?? [];
                                $ddItemsForJs = array_map(function ($it) {
                                    return [
                                        'label' => $it['label'],
                                        'category' => $it['category'],
                                        'description' => $it['description'] ?? null,
                                    ];
                                }, $ddInfo['items']);
                                $ddShuffledItems = $ddItemsForJs;
                                shuffle($ddShuffledItems);
                                ?>
                                <div class="ls-section dd-stage-section" id="dd-section"
                                    data-duration="<?= (int) ($ddInfo['game']['duration_minutes'] ?? 0) ?>"
                                    data-game-title="<?= htmlspecialchars($ddTitle) ?>" style="display:none;">
                                    <div class="dd-nav-back">
                                        <button type="button" class="btn-exit-quiz"
                                            onclick="closeDragDropStage('<?= htmlspecialchars(addslashes($ddTitle), ENT_QUOTES) ?>')">
                                            <i class="fa fa-arrow-left"></i>
                                        </button>
                                    </div>

                                    <div class="dd-board" data-game-title="<?= htmlspecialchars($ddTitle) ?>"
                                        data-items='<?= htmlspecialchars(json_encode($ddShuffledItems), ENT_QUOTES) ?>'
                                        data-category-hints='<?= htmlspecialchars(json_encode($ddCategoryHints), ENT_QUOTES) ?>'>

                                        <!-- <div class="cp-board-title">Drag each note into the box it belongs to!</div> -->

                                        <div class="dd-puzzle-board">

                                            <!-- TOP: the 3 cards for the current page -->
                                            <div class="dd-item-row" data-role="bank">
                                                <?php foreach ($ddShuffledItems as $item): ?>
                                                    <div class="dd-card" draggable="true"
                                                        data-item="<?= htmlspecialchars($item['label']) ?>">
                                                        <div class="dd-card-visual">
                                                            <i class="fa <?= ddIconForLabel($item['label']) ?>"></i>
                                                        </div>
                                                        <div class="dd-card-text">
                                                            <div class="dd-card-label"><?= htmlspecialchars($item['label']) ?></div>
                                                        </div>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>

                                            <!-- BOTTOM: the big box with the drop slots -->
                                            <div class="dd-drop-box">
                                                <div class="dd-target-row">
                                                    <?php foreach ($ddInfo['categories'] as $cat): ?>
                                                        <div class="dd-target-card">
                                                            <div class="dd-socket" data-category="<?= htmlspecialchars($cat) ?>">
                                                                <div class="dd-target-label"><?= htmlspecialchars($cat) ?></div>
                                                                <div class="dd-socket-slot" data-placeholder="Drop here"></div>
                                                            </div>
                                                        </div>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>
                                        </div>

                                        <?php $ddJsTitle = htmlspecialchars(addslashes($ddTitle), ENT_QUOTES); ?>
                                        <div class="qz-nav-row dd-nav-row">
                                            <button type="button" class="btn-qnav-prev dd-prev-btn" style="visibility:hidden;"
                                                onclick="ddPageNav('<?= $ddJsTitle ?>', -1)">
                                                <i class="fa fa-chevron-left"></i> Prev
                                            </button>

                                            <span class="dd-page-indicator">Page 1 of
                                                <?= max(1, (int) ceil(count($ddInfo['items']) / 3)) ?></span>

                                            <button type="button" class="btn-qnav-next dd-next-btn is-locked"
                                                onclick="ddPageNav('<?= $ddJsTitle ?>', 1)">
                                                Next <i class="fa fa-chevron-right"></i>
                                            </button>

                                            <button type="button" class="btn-qnav-next dd-finish-btn" disabled style="display:none;"
                                                onclick="ddSubmit('<?= $ddJsTitle ?>')">
                                                Finish <i class="fa fa-check"></i>
                                            </button>
                                        </div>
                                    </div>

                                    <div class="dd-results" style="display:none;">
                                        <h2>Matching Results</h2>
                                        <div class="qz-result-card">
                                            <div class="qz-result-label">Accuracy</div>
                                            <div class="qz-accuracy-row">
                                                <div class="qz-accuracy-track">
                                                    <div class="qz-accuracy-fill" style="width:0%"></div>
                                                </div>
                                                <span class="qz-accuracy-pct">0%</span>
                                            </div>
                                        </div>
                                        <div class="qz-result-card">
                                            <div class="qz-result-row">
                                                <div class="qz-result-label">Performance Stats</div>
                                                <span class="qz-result-count">0 items</span>
                                            </div>
                                            <div class="qz-stat-pills">
                                                <span class="qz-stat-pill pill-correct"><i class="fa fa-check"></i> 0
                                                    Correct</span>
                                                <span class="qz-stat-pill pill-incorrect"><i class="fa fa-times"></i> 0
                                                    Incorrect</span>
                                            </div>
                                        </div>
                                        <div class="dd-review-list"></div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($quizData)): ?>
                        <?php
                        $allQzQuestions = [];
                        $firstQzDone = true;
                        foreach ($quizData as $qzId => $data) {
                            if (!$data['result'])
                                $firstQzDone = false;
                            foreach ($data['questions'] as $q) {
                                $allQzQuestions[] = [
                                    'q' => $q,
                                    'qzId' => (int) $qzId,
                                    'passing_score' => (int) $data['quiz']['passing_score'],
                                    'result' => $data['result'],
                                    'quiz' => $data['quiz'],
                                ];
                            }
                        }
                        $grandTotal = count($allQzQuestions);
                        $firstData = reset($quizData);
                        $firstQz = $firstData['quiz'];
                        $questionsPerPage = 5;
                        $totalPages = $grandTotal > 0 ? (int) ceil($grandTotal / $questionsPerPage) : 1;
                        ?>

                        <div class="ls-section" id="section-quizzes" style="display:none;"
                            data-duration="<?= $firstQzDone ? 0 : (int) $quizDurationMinutes ?>">
                            <div class="section-header">
                                <button type="button" class="btn-exit-quiz" onclick="closeQuizStage()">
                                    <i class="fa fa-arrow-left"></i>

                                </button>
                                <button type="button" class="btn-qz-menu" id="qzMenuBtn" onclick="toggleQzMenu()"
                                    title="All Questions" <?= $firstQzDone ? '' : 'style="display:none;"' ?>>
                                    <i class="fa fa-bars"></i>
                                </button>
                            </div>
                            <div class="ls-section-head">
                                <div class="ls-section-icon icon-quiz">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M9 11l3 3L22 4" />
                                        <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11" />
                                    </svg>
                                </div>
                                <span class="ls-section-title">Quiz</span>
                                <div class="ls-section-divider"></div>
                                <span class="ls-section-count"><?= $grandTotal ?> questions</span>
                            </div>

                            <?php if ($firstQzDone): ?>

                                <?php
                                $allQzReviewQuestions = [];
                                foreach ($quizData as $qzId => $data) {
                                    if (!$data['result'])
                                        continue;
                                    $studentAnswers = $data['result']['answers'] ?? [];
                                    foreach ($data['questions'] as $q) {
                                        $allQzReviewQuestions[] = [
                                            'q' => $q,
                                            'qzId' => (int) $qzId,
                                            'studentAnswer' => strtolower($studentAnswers[$q['id']] ?? ''),
                                        ];
                                    }
                                }
                                $reviewGrandTotal = count($allQzReviewQuestions);

                                $reviewCorrect = 0;
                                foreach ($allQzReviewQuestions as $reviewItem) {
                                    $reviewCorrectAns = strtolower($reviewItem['q']['correct_ans'] ?? '');
                                    if ($reviewItem['studentAnswer'] === $reviewCorrectAns) {
                                        $reviewCorrect++;
                                    }
                                }
                                $reviewIncorrect = $reviewGrandTotal - $reviewCorrect;
                                $reviewAccuracy = $reviewGrandTotal > 0 ? round(($reviewCorrect / $reviewGrandTotal) * 100) : 0;
                                ?>



                                <div class="qz-stage" id="qzReviewStage">
                                    <div class="qz-counter" id="qzReviewCounter">Question 1 of <?= $reviewGrandTotal ?></div>
                                    <div class="qz-progress-track">
                                        <div class="qz-progress-fill" id="qzReviewProgressFill"
                                            style="width: <?= $reviewGrandTotal ? round(100 / $reviewGrandTotal) : 0 ?>%"></div>
                                    </div>

                                    <?php foreach ($allQzReviewQuestions as $qi => $item):
                                        $q = $item['q'];
                                        $ch = ['a' => $q['choice_a'], 'b' => $q['choice_b'], 'c' => $q['choice_c'], 'd' => $q['choice_d']];
                                        $correctAns = strtolower($q['correct_ans']);
                                        $studentPicked = $item['studentAnswer'];
                                        ?>
                                        <div class="qz-question-block qz-review-block" data-qi="<?= $qi ?>"
                                            style="<?= $qi > 0 ? 'display:none;' : '' ?>">
                                            <div class="qz-card">
                                                <div class="qz-question-text"><?= htmlspecialchars($q['question']) ?></div>
                                            </div>
                                            <div class="qz-choices">
                                                <?php $ci = 0;
                                                $qzLetters = ['A', 'B', 'C', 'D'];
                                                foreach ($ch as $key => $val):
                                                    if ($val === null)
                                                        continue;
                                                    $isCorrect = ($key === $correctAns);
                                                    $isPicked = ($key === $studentPicked);
                                                    $isWrong = ($isPicked && !$isCorrect);
                                                    $stateClass = $isCorrect ? 'qz-correct' : ($isWrong ? 'qz-wrong' : '');
                                                    ?>
                                                    <div class="qz-choice-btn qz-review-choice <?= $stateClass ?>" data-color="<?= $ci ?>">
                                                        <span class="qz-choice-inner">
                                                            <span class="qz-choice-letter"><?= $qzLetters[$ci] ?></span>
                                                            <span class="qz-choice-text"><?= htmlspecialchars($val) ?></span>
                                                        </span>
                                                        <?php if ($isCorrect): ?>
                                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"
                                                                width="16" height="16">
                                                                <path d="M20 6L9 17l-5-5" />
                                                            </svg>
                                                        <?php elseif ($isWrong): ?>
                                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"
                                                                width="16" height="16">
                                                                <path d="M18 6L6 18M6 6l12 12" />
                                                            </svg>
                                                        <?php endif; ?>
                                                    </div>
                                                    <?php $ci++; endforeach; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>

                                    <div class="qz-nav-row">
                                        <button class="btn-qnav-prev" id="qzReviewPrevBtn" style="visibility:hidden;"
                                            onclick="qzReviewNav(-1)">
                                            <i class="fa fa-chevron-left"></i>
                                            Prev
                                        </button>
                                        <button class="btn-qnav-next" id="qzReviewNextBtn" onclick="qzReviewNav(1)">
                                            Next
                                            <i class="fa fa-chevron-right"></i>
                                        </button>
                                    </div>
                                </div>

                                <div class="qz-results" id="qzReviewResults" style="display:none;"
                                    data-correct="<?= (int) $reviewCorrect ?>" data-total="<?= (int) $reviewGrandTotal ?>">
                                    <h2>Quiz Results</h2>
                                    <div class="qz-result-card">
                                        <div class="qz-result-label">Accuracy</div>
                                        <div class="qz-accuracy-row">
                                            <div class="qz-accuracy-track">
                                                <div class="qz-accuracy-fill" style="width:<?= $reviewAccuracy ?>%"></div>
                                            </div>
                                            <span class="qz-accuracy-pct"><?= $reviewAccuracy ?>%</span>
                                        </div>
                                    </div>
                                    <div class="qz-result-card">
                                        <div class="qz-result-row">
                                            <div class="qz-result-label">Performance Stats</div>
                                            <span class="qz-result-count"><?= $reviewGrandTotal ?> questions</span>
                                        </div>
                                        <div class="qz-stat-pills">
                                            <span class="qz-stat-pill pill-correct">
                                                <i class="fa fa-check"></i> <?= $reviewCorrect ?> Correct
                                            </span>
                                            <span class="qz-stat-pill pill-incorrect">
                                                <i class="fa fa-times"></i> <?= $reviewIncorrect ?> Incorrect
                                            </span>
                                        </div>
                                    </div>
                                    <div class="qz-results-actions">
                                        <button type="button" class="btn-qnav-next" id="qzReviewResultsBackBtn">
                                            <i class="fa fa-arrow-left"></i> Back to Quiz Review
                                        </button>
                                    </div>
                                </div>

                            <?php else: ?>


                                <div class="qz-stage" id="qzStage">
                                    <div class="qz-counter" id="qzCounter">Question 1 of <?= $grandTotal ?></div>
                                    <div class="qz-progress-track">
                                        <div class="qz-progress-fill" id="qzProgressFill"
                                            style="width: <?= $grandTotal ? round(100 / $grandTotal) : 0 ?>%"></div>
                                    </div>

                                    <?php foreach ($allQzQuestions as $qi => $item):
                                        $q = $item['q'];
                                        $ch = ['a' => $q['choice_a'], 'b' => $q['choice_b'], 'c' => $q['choice_c'], 'd' => $q['choice_d']];
                                        ?>
                                        <div class="qz-question-block" data-qi="<?= $qi ?>" data-qzid="<?= $item['qzId'] ?>"
                                            style="<?= $qi > 0 ? 'display:none;' : '' ?>">
                                            <div class="qz-card">
                                                <div class="qz-question-text"><?= htmlspecialchars($q['question']) ?></div>
                                            </div>
                                            <div class="qz-choices">
                                                <?php $ci = 0;
                                                $qzLetters = ['A', 'B', 'C', 'D'];
                                                foreach ($ch as $key => $val):
                                                    if ($val === null)
                                                        continue;
                                                    ?>
                                                    <div class="qz-choice-btn" data-color="<?= $ci ?>" data-qid="<?= (int) $q['id'] ?>"
                                                        data-key="<?= $key ?>" data-qzid="<?= $item['qzId'] ?>"
                                                        data-correct="<?= ($key === strtolower($q['correct_ans'] ?? '')) ? '1' : '0' ?>"
                                                        onclick="qzPick(this)">
                                                        <span class="qz-choice-inner">
                                                            <span class="qz-choice-letter"><?= $qzLetters[$ci] ?></span>
                                                            <span class="qz-choice-text"><?= htmlspecialchars($val) ?></span>
                                                        </span>
                                                    </div>
                                                    <?php $ci++; endforeach; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>

                                    <div class="qz-nav-row">
                                        <button class="btn-qnav-prev" id="qzPrevBtn" style="visibility:hidden;" onclick="qzNav(-1)">
                                            <i class="fa fa-chevron-left"></i>
                                            Prev
                                        </button>
                                        <button class="btn-qnav-next" id="qzNextBtn" onclick="qzNav(1)" disabled>
                                            Next
                                            <i class="fa fa-chevron-right"></i>
                                        </button>
                                    </div>

                                    <div class="quiz-status" id="unified_status" style="text-align:center;margin-top:10px;">
                                        0 / <?= $grandTotal ?> answered</div>
                                </div>

                                <div class="qz-results" id="qzResults" style="display:none;">
                                    <h2>Quiz Results</h2>
                                    <div class="qz-result-card">
                                        <div class="qz-result-label">Accuracy</div>
                                        <div class="qz-accuracy-row">
                                            <div class="qz-accuracy-track">
                                                <div class="qz-accuracy-fill" id="qzAccuracyFill" style="width:0%"></div>
                                            </div>
                                            <span class="qz-accuracy-pct" id="qzAccuracyPct">0%</span>
                                        </div>
                                    </div>
                                    <div class="qz-result-card">
                                        <div class="qz-result-row">
                                            <div class="qz-result-label">Performance Stats</div>
                                            <span class="qz-result-count" id="qzResultCount">0 questions</span>
                                        </div>
                                        <div class="qz-stat-pills">
                                            <span class="qz-stat-pill pill-correct" id="qzPillCorrect">
                                                <i class="fa fa-check"></i> 0 Correct
                                            </span>
                                            <span class="qz-stat-pill pill-incorrect" id="qzPillIncorrect">
                                                <i class="fa fa-times"></i> 0 Incorrect
                                            </span>
                                        </div>
                                    </div>
                                    <div class="qz-results-actions qz-results-actions-split">
                                        <button type="button" class="btn-qnav-prev" id="qzResultsBackBtn">
                                            <i class="fa fa-arrow-left"></i> Back to Quiz Review
                                        </button>
                                        <!-- <button type="button" class="btn-qnav-next" id="qzResultsContinueBtn">
                                                Continue <i class="fa fa-arrow-right"></i>
                                            </button> -->
                                    </div>
                                </div>
                            <?php endif; ?>

                            <div class="qz-side-panel-backdrop" id="qzSidePanelBackdrop" onclick="closeQzMenu()"></div>
                            <div class="qz-side-panel" id="qzSidePanel">
                                <div class="qz-side-panel-header">
                                    <span>All Questions</span>
                                    <button type="button" class="qz-side-panel-close" onclick="closeQzMenu()">
                                        <i class="fa fa-times"></i>
                                    </button>
                                </div>
                                <div class="qz-side-panel-sub" id="qzSidePanelSub"></div>
                                <div class="qz-side-panel-legend" id="qzSidePanelLegend"></div>
                                <div class="qz-side-panel-grid" id="qzSidePanelGrid"></div>
                            </div>
                        </div>
                    <?php endif; ?>

                <?php endif; /* end $lesson check */ ?>

                <?php if ($lesson): ?>
                    <div class="lesson-bottom-nav">
                        <?php if ($prevLessonId): ?>
                            <a class="topbar-nav-btn btn-prev-top" href="<?= lUrl($subject, $moduleId, $prevLessonId) ?>"
                                id="prevBtn">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="20"
                                    height="20">
                                    <path d="M19 12H5M11 6l-6 6 6 6" />
                                </svg>
                                Prev
                            </a>
                        <?php else: ?>
                            <span></span>
                        <?php endif; ?>

                        <?php if ($nextLessonId): ?>
                            <a class="topbar-nav-btn btn-next-top" href="<?= lUrl($subject, $moduleId, $nextLessonId) ?>"
                                id="nextBtn">
                                Next <i class="fa fa-arrow-right"></i>
                            </a>
                        <?php elseif (!empty($nextLocked)): ?>
                            <span class="topbar-nav-btn btn-locked-top" id="nextBtn"
                                title="Your teacher hasn't unlocked the next lesson yet">
                                <i class="fa fa-lock"></i> Next lesson locked
                            </span>
                        <?php else: ?>
                            <?php $lastLessonDone = $isCurrentLessonDone ?? ($lessonCompletion[$lessonId] ?? false); ?>
                            <?php if ($lastLessonDone): ?>
                                <span class="topbar-nav-btn btn-completed-top" id="nextBtn">
                                    Completed
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="14"
                                        height="14">
                                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
                                        <path d="M22 4L12 14.01l-3-3" />
                                    </svg>
                                </span>
                            <?php else: ?>
                                <button class="topbar-nav-btn btn-next-top" id="nextBtn" type="button">
                                    Finish
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="14"
                                        height="14">
                                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
                                        <path d="M22 4L12 14.01l-3-3" />
                                    </svg>
                                </button>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

            </div><!-- /lessons-content-wrap -->

        </div><!-- /lessons-main -->
    </div><!-- /lessons-shell -->

    <div class="qz-overlay" id="qzOverlay">
        <div class="BonBon-parent" id="qzBonBon" style="display:none;">
            <img src="../images/robot-ai10.png" alt="" id="qzOverlayBot">
            <div class="bonbon-pole-wrap">
                <div class="bonbon-pole"></div>
            </div>
            <div class="speech-bubble drop-drag">
                <strong>BonBon</strong>
                <p id="qzOverlayMessage"></p>
            </div>
        </div>
    </div>

    <div class="qz-overlay" id="actOverlay">
        <!-- <div class="BonBon-parent">
                <img src="../images/robot-ai10.png" alt="">
                <div class="bonbon-pole-wrap">
                    <div class="bonbon-pole"></div>
                </div>
                <div class="speech-bubble drop-drag">
                    <strong>BonBon</strong>
                    <p id="actOverlayMessage">
                        <?= htmlspecialchars($bonbonActivityGreeting ?? "Let's put what you've learned into practice!") ?>
                    </p>
                </div>
            </div> -->
    </div>

    <div class="qz-overlay" id="ddOverlay">
        <div class="BonBon-parent">
            <img src="../images/robot-ai10.png" alt="">
            <div class="bonbon-pole-wrap">
                <div class="bonbon-pole"></div>
            </div>
            <div class="speech-bubble drop-drag">
                <strong>BonBon</strong>
                <p id="ddOverlayMessage">
                    <?= htmlspecialchars($bonbonDragDropGreeting ?? "Let's match these up!") ?>
                </p>
            </div>
        </div>
    </div>

    <div class="qz-overlay" id="arrOverlay">
        <div class="BonBon-parent" id="BonBonOverlay">
            <img src="../images/robot-ai10.png" alt="" id="arrOverlayBot">
            <div class="bonbon-pole-wrap">
                <div class="bonbon-pole"></div>
            </div>
            <div class="speech-bubble drop-drag">
                <strong>BonBon</strong>
                <p id="arrOverlayMessage">Let's put these in order!</p>
            </div>
        </div>
    </div>

    <div class="qz-overlay" id="cpOverlay">
        <div class="BonBon-parent">
            <img src="../images/robot-ai10.png" alt="">
            <div class="bonbon-pole-wrap">
                <div class="bonbon-pole"></div>
            </div>
            <div class="speech-bubble drop-drag">
                <strong>BonBon</strong>
                <p id="cpOverlayMessage">Let's connect these!</p>
            </div>
        </div>
    </div>

    <div class="db-lightbox" id="dbLightbox" onclick="dbLightboxClose()">
        <button class="db-lightbox-close" onclick="dbLightboxClose()">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="16" height="16">
                <path d="M18 6L6 18M6 6l12 12" />
            </svg>
        </button>
        <img id="dbLightboxImg" src="" alt="">
    </div>


    <noscript>
        <style>
            .module-splash {
                display: none;
            }

            .lessons-shell {
                opacity: 1;
            }

            .lessons-shell.shell-scroll-lock {
                overflow: hidden;
            }
        </style>
    </noscript>

    <script>
        function openQuizStage() {
            var quizSection = document.getElementById('section-quizzes');
            var overlay = document.getElementById('qzOverlay');
            if (!quizSection || !overlay) return;

            if (overlay.parentElement !== document.body) {
                document.body.appendChild(overlay);
            }

            if (!document.getElementById('qzHomeMarker')) {
                var marker = document.createElement('div');
                marker.id = 'qzHomeMarker';
                marker.style.display = 'none';
                quizSection.parentNode.insertBefore(marker, quizSection);
            }

            overlay.appendChild(quizSection);
            quizSection.style.display = 'block';
            overlay.classList.remove('qz-closing');
            overlay.classList.add('open');
            overlay.scrollTop = 0;

            document.body.dataset.prevOverflow = document.body.style.overflow || '';
            document.body.style.overflow = 'hidden';

            var shell = document.getElementById('lessonsShell');
            if (shell) shell.classList.add('shell-scroll-lock');

            if (typeof qzSyncBonBon === 'function') qzSyncBonBon();

            if (typeof adjustBonBonPosition === 'function') adjustBonBonPosition('#qzOverlay', 450);

            if (typeof LESSON_DATA !== 'undefined' && LESSON_DATA.lessonId) {
                sessionStorage.setItem('quiz_open_lesson_' + LESSON_DATA.lessonId, '1');
            }
        }

        (function () {
            if (typeof LESSON_DATA === 'undefined' || !LESSON_DATA.lessonId) return;
            var flagKey = 'quiz_open_lesson_' + LESSON_DATA.lessonId;

            if (sessionStorage.getItem(flagKey) === '1') {
                document.addEventListener('DOMContentLoaded', function () {
                    if (document.getElementById('section-quizzes')) {
                        openQuizStage();
                    }
                });
            }
        })();

        function closeQuizStage() {
            var quizSection = document.getElementById('section-quizzes');
            var overlay = document.getElementById('qzOverlay');
            var marker = document.getElementById('qzHomeMarker');
            if (!quizSection || !overlay) return;

            if (QUIZ_JUST_COMPLETED) {
                // Just finished — reload so the page re-renders from the server
                // with "Review the Quiz" instead of the stale "Take the Quiz" CTA.
                if (typeof LESSON_DATA !== 'undefined' && LESSON_DATA.lessonId) {
                    sessionStorage.removeItem('quiz_open_lesson_' + LESSON_DATA.lessonId);
                }
                window.location.reload();
                return;
            }

            overlay.classList.add('qz-closing');

            setTimeout(function () {
                if (marker && marker.parentNode) {
                    marker.parentNode.insertBefore(quizSection, marker);
                }

                if (typeof qzBonBonHide === 'function') qzBonBonHide();

                quizSection.style.display = 'none';
                overlay.classList.remove('open', 'qz-closing');

                document.body.style.overflow = document.body.dataset.prevOverflow || '';

                var shell = document.getElementById('lessonsShell');
                if (shell) shell.classList.remove('shell-scroll-lock');

                if (typeof LESSON_DATA !== 'undefined' && LESSON_DATA.lessonId) {
                    sessionStorage.removeItem('quiz_open_lesson_' + LESSON_DATA.lessonId);
                }
                scrollToSection('quizCta');
            }, 280);
        }
    </script>

    <script>
        function openActivityStage() {
            var stage = document.getElementById('section-activity-stage');
            var overlay = document.getElementById('actOverlay');
            if (!stage || !overlay) return;

            if (overlay.parentElement !== document.body) {
                document.body.appendChild(overlay);
            }

            if (!document.getElementById('actHomeMarker')) {
                var marker = document.createElement('div');
                marker.id = 'actHomeMarker';
                marker.style.display = 'none';
                stage.parentNode.insertBefore(marker, stage);
            }

            overlay.appendChild(stage);
            stage.style.display = 'block';
            overlay.classList.remove('qz-closing');
            overlay.classList.add('open');
            overlay.scrollTop = 0;

            document.body.dataset.prevOverflow = document.body.style.overflow || '';
            document.body.style.overflow = 'hidden';

            var shell = document.getElementById('lessonsShell');
            if (shell) shell.classList.add('shell-scroll-lock');

            if (typeof actUpdateNav === 'function') actUpdateNav();
            if (typeof adjustBonBonPosition === 'function') adjustBonBonPosition('#actOverlay', 450);

            // NEW: remember that the activity stage is open, so a reload can restore it
            if (typeof LESSON_DATA !== 'undefined' && LESSON_DATA.lessonId) {
                sessionStorage.setItem('activity_open_lesson_' + LESSON_DATA.lessonId, '1');
            }
        }

        function closeActivityStage() {
            var stage = document.getElementById('section-activity-stage');
            var overlay = document.getElementById('actOverlay');
            var marker = document.getElementById('actHomeMarker');
            if (!stage || !overlay) return;

            overlay.classList.add('qz-closing');

            setTimeout(function () {
                if (marker && marker.parentNode) {
                    marker.parentNode.insertBefore(stage, marker);
                }
                stage.style.display = 'none';
                overlay.classList.remove('open', 'qz-closing');

                document.body.style.overflow = document.body.dataset.prevOverflow || '';

                var shell = document.getElementById('lessonsShell');
                if (shell) shell.classList.remove('shell-scroll-lock');

                // NEW: clear the flag once the user actually leaves the stage
                if (typeof LESSON_DATA !== 'undefined' && LESSON_DATA.lessonId) {
                    sessionStorage.removeItem('activity_open_lesson_' + LESSON_DATA.lessonId);
                }

                scrollToSection('activityCta');
            }, 280);
        }
    </script>

    <script>
        function startBonbonBubble3Typewriter() {
            const el = document.getElementById('bonbonMessage3');
            if (!el || el.dataset.typed) return;
            el.dataset.typed = '1';

            const message = <?= json_encode($bonbonLessonMessage) ?>;
            const speed = 28;
            let i = 0;

            const cursor = document.createElement('span');
            cursor.className = 'typing-cursor';
            el.appendChild(cursor);

            function type() {
                if (i < message.length) {
                    cursor.insertAdjacentText('beforebegin', message.charAt(i));
                    i++;
                    setTimeout(type, speed);
                } else {
                    setTimeout(() => cursor.remove(), 1200);
                }
            }
            type();
        }

        onDomReady(startBonbonBubble3Typewriter);
    </script>

    <script>
        var _bbQuizGreetingFinish = null;
        var _bbQuizMsgFinish = null;

        function startBonbonQuizGreetingTypewriter() {
            const el = document.getElementById('bonbonMessage-quiz-greeting');
            if (!el || el.dataset.typed) return;
            el.dataset.typed = '1';

            const message = <?= json_encode($bonbonQuizGreeting ?? '') ?>;
            const speed = 28;
            let i = 0;
            let done = false;

            const cursor = document.createElement('span');
            cursor.className = 'typing-cursor';
            el.appendChild(cursor);

            const skipEl = document.getElementById('skipGreetingTyping');
            if (skipEl) skipEl.style.display = 'flex';

            function finish() {
                if (done) return;
                done = true;
                cursor.remove();
                el.textContent = message;
                if (skipEl) skipEl.style.display = 'none';
                const btn = document.getElementById('btnQuizContinue');
                if (btn) btn.classList.add('btn-visible');
            }
            _bbQuizGreetingFinish = finish;

            function type() {
                if (done) return;
                if (i < message.length) {
                    cursor.insertAdjacentText('beforebegin', message.charAt(i));
                    i++;
                    setTimeout(type, speed);
                } else {
                    setTimeout(finish, 200);
                }
            }
            type();
        }

        function skipBonbonGreeting() {
            if (_bbQuizGreetingFinish) _bbQuizGreetingFinish();
        }

        function typeQuizMessage() {
            const el = document.getElementById('bonbonMessage-quiz');
            if (!el || el.dataset.typed) return;
            el.dataset.typed = '1';

            const message = <?= json_encode($bonbonQuizMessage ?? '') ?>;
            const speed = 28;
            let i = 0;
            let done = false;

            const cursor = document.createElement('span');
            cursor.className = 'typing-cursor';
            el.appendChild(cursor);

            const skipEl = document.getElementById('skipQuizMsgTyping');
            if (skipEl) skipEl.style.display = 'flex';

            function finish() {
                if (done) return;
                done = true;
                cursor.remove();
                el.textContent = message;
                if (skipEl) skipEl.style.display = 'none';
                const btn = document.querySelector('#bonbonQuizMessageStage .btn-take-quiz');
                if (btn) btn.classList.add('btn-visible');
            }
            _bbQuizMsgFinish = finish;

            function type() {
                if (done) return;
                if (i < message.length) {
                    cursor.insertAdjacentText('beforebegin', message.charAt(i));
                    i++;
                    setTimeout(type, speed);
                } else {
                    setTimeout(finish, 200);
                }
            }
            type();
        }

        function skipBonbonQuizMsg() {
            if (_bbQuizMsgFinish) _bbQuizMsgFinish();
        }

        // Entry point kept so the existing call from the splash-exit handler
        // still works, and it also fires correctly on skip-splash reloads.
        function startBonbonQuizTypewriter() {
            <?php if ($quizAlreadyDone): ?>
                typeQuizMessage();
            <?php else: ?>
                startBonbonQuizGreetingTypewriter();
            <?php endif; ?>
        }

        onDomReady(function () {
            if (!document.getElementById('quizCta')) return;

            if (document.documentElement.classList.contains('skip-splash')) {
                startBonbonQuizTypewriter();
            }

            const continueBtn = document.getElementById('btnQuizContinue');
            if (continueBtn) {
                continueBtn.addEventListener('click', function () {
                    const greetingStage = document.getElementById('bonbonQuizGreetingStage');
                    const messageStage = document.getElementById('bonbonQuizMessageStage');
                    if (greetingStage) greetingStage.style.display = 'none';
                    if (messageStage) messageStage.style.display = 'block';
                    typeQuizMessage();
                });
            }
        });
    </script>

    <script>
        var _bbActGreetingFinish = null;
        var _bbActMsgFinish = null;

        function startBonbonActivityGreetingTypewriter() {
            const el = document.getElementById('bonbonMessage-activity-greeting');
            if (!el || el.dataset.typed) return;
            el.dataset.typed = '1';

            const message = <?= json_encode($bonbonActivityGreeting ?? '') ?>;
            const speed = 28;
            let i = 0;
            let done = false;

            const cursor = document.createElement('span');
            cursor.className = 'typing-cursor';
            el.appendChild(cursor);

            const skipEl = document.getElementById('skipActivityGreetingTyping');
            if (skipEl) skipEl.style.display = 'flex';

            function finish() {
                if (done) return;
                done = true;
                cursor.remove();
                el.textContent = message;
                if (skipEl) skipEl.style.display = 'none';
                const btn = document.getElementById('btnActivityContinue');
                if (btn) btn.classList.add('btn-visible');
            }
            _bbActGreetingFinish = finish;

            function type() {
                if (done) return;
                if (i < message.length) {
                    cursor.insertAdjacentText('beforebegin', message.charAt(i));
                    i++;
                    setTimeout(type, speed);
                } else {
                    setTimeout(finish, 200);
                }
            }
            type();
        }

        function skipBonbonActivityGreeting() {
            if (_bbActGreetingFinish) _bbActGreetingFinish();
        }

        function startBonbonActivityTypewriter() {
            const el = document.getElementById('bonbonMessage-activity');
            if (!el || el.dataset.typed) return;
            el.dataset.typed = '1';

            const message = <?= json_encode($bonbonActivityMessage ?? '') ?>;
            const speed = 28;
            let i = 0;
            let done = false;

            const cursor = document.createElement('span');
            cursor.className = 'typing-cursor';
            el.appendChild(cursor);

            const skipEl = document.getElementById('skipActivityMsgTyping');
            if (skipEl) skipEl.style.display = 'flex';

            function finish() {
                if (done) return;
                done = true;
                cursor.remove();
                el.textContent = message;
                if (skipEl) skipEl.style.display = 'none';
                const btn = document.querySelector('#bonbonActivityMessageStage .btn-take-quiz');
                if (btn) btn.classList.add('btn-visible');
            }
            _bbActMsgFinish = finish;

            function type() {
                if (done) return;
                if (i < message.length) {
                    cursor.insertAdjacentText('beforebegin', message.charAt(i));
                    i++;
                    setTimeout(type, speed);
                } else {
                    setTimeout(finish, 200);
                }
            }
            type();
        }

        function skipBonbonActivityMsg() {
            if (_bbActMsgFinish) _bbActMsgFinish();
        }

        onDomReady(function () {
            if (!document.getElementById('bonbonMessage-activity-greeting')) return;

            startBonbonActivityGreetingTypewriter();

            const continueBtn = document.getElementById('btnActivityContinue');
            if (continueBtn) {
                continueBtn.addEventListener('click', function () {
                    const greetingStage = document.getElementById('bonbonActivityGreetingStage');
                    const messageStage = document.getElementById('bonbonActivityMessageStage');
                    if (greetingStage) greetingStage.style.display = 'none';
                    if (messageStage) messageStage.style.display = 'block';
                    startBonbonActivityTypewriter();
                });
            }
        });
    </script>

    <script>
        function startBonbonBubble2Typewriter() {
            const el = document.getElementById('bonbonMessage2');
            if (!el || el.dataset.typed) return;
            el.dataset.typed = '1';

            const message = "Ready to learn something new? Every lesson is an opportunity to build your knowledge and improve your skills. Stay curious, complete the activities and quizzes.";
            const speed = 28;
            let i = 0;

            const cursor = document.createElement('span');
            cursor.className = 'typing-cursor';
            el.appendChild(cursor);

            function type() {
                if (i < message.length) {
                    cursor.insertAdjacentText('beforebegin', message.charAt(i));
                    i++;
                    setTimeout(type, speed);
                } else {
                    setTimeout(() => cursor.remove(), 1200);
                }
            }
            type();
        }

        onDomReady(startBonbonBubble2Typewriter);
    </script>

    <script>
        (function () {

            const el = document.getElementById("bonbonMessage");

            const message = <?= json_encode("Welcome back, $splashFirstName! $splashMsg") ?>;

            let i = 0;
            const speed = 30;

            function type() {

                if (i < message.length) {

                    el.textContent += message.charAt(i);
                    i++;

                    setTimeout(type, speed);

                } else {

                    el.insertAdjacentHTML("afterend", `
                    <div class="speech-bubble-progress">
                        <div class="sb-progress-row">
                            <span class="sbp-label">Progress</span>
                            <span class="sbp-pct" style="color:<?= $moduleState !== 'continue' ? 'var(--neon-cyan)' : '#ff7a00' ?>;"><?= $progressPct ?>%</span>
                        </div>
                        <div class="sbp-segments">
                            <?php for ($i = 1; $i <= $sbTotalSegments; $i++): ?>
                                <div class="sbp-segment<?= $i <= $sbFilledSegments ? ' filled' . ($sbIsFinished ? ' completed' : '') : '' ?>"></div>
                            <?php endfor; ?>
                        </div>
                    </div>

                    <button type="button"
                            class="splash-btn state-<?= htmlspecialchars($moduleState) ?>"
                            id="splashContinueBtn"
                            data-state="<?= htmlspecialchars($moduleState) ?>">
                        <span><?= htmlspecialchars($splashBtnLabel) ?></span>
                        <i class="fa fa-arrow-right"></i>
                    </button>
                    `);

                    requestAnimationFrame(function () {
                        var fill = document.getElementById('sbProgressFill');
                        if (!fill) return;
                        requestAnimationFrame(function () {
                            fill.style.width = "<?= $progressPct ?>%";
                        });
                    });

                }

            }

            if (!document.documentElement.classList.contains('skip-splash')) {
                type();
            }

        })();
    </script>

    <script>
        fetch('/learning_management/public/?url=mark_flashcards_viewed', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'lesson_id=' + <?= (int) $lessonId ?>
        });
    </script>

    <script>
        var LESSON_DATA = {
            lessonId: <?= (int) $lessonId ?>,
            moduleId: <?= (int) $moduleId ?>,
            subject: '<?= htmlspecialchars($subject) ?>',
            studentId: <?= (int) $studentId ?>,
            activities: <?= json_encode(array_values(array_map(function ($d) {
                return [
                    'id' => (int) $d['activity']['id'],
                    'required' => count($d['questions']),
                    'done' => ($d['submission'] !== null),
                    'questions' => array_map(function ($q) {
                        return [
                            'id' => (int) $q['id'],
                            'question' => $q['question'],
                            'question_type' => $q['question_type'],
                            'choice_a' => $q['choice_a'] ?? null,
                            'choice_b' => $q['choice_b'] ?? null,
                            'choice_c' => $q['choice_c'] ?? null,
                            'choice_d' => $q['choice_d'] ?? null,
                            'correct_ans' => $q['correct_ans'] ?? null,
                            'model_answer' => $q['model_answer'] ?? null,
                        ];
                    }, $d['questions']),
                ];
            }, $activityData))) ?>,

            quizzes: <?= json_encode(array_values(array_map(function ($d) {
                return [
                    'id' => (int) $d['quiz']['id'],
                    'required' => count($d['questions']),
                    'passing_score' => (int) $d['quiz']['passing_score'],
                    'done' => ($d['result'] !== null),
                    'prev' => !empty($d['has_previous']),
                ];
            }, $quizData))) ?>,
            dragdrops: <?= json_encode(array_map(function ($title, $d) {
                return [
                    'title' => $title,
                    'required' => count($d['items']),
                    'done' => ($d['submission'] !== null),
                    'prev' => !empty($d['has_previous']),
                ];
            }, array_keys($dragDropData), $dragDropData)) ?>,

            arrangesteps: <?= json_encode(array_map(function ($title, $d) {
                return [
                    'title' => $title,
                    'required' => count($d['steps']),
                    'done' => ($d['submission'] !== null),
                    'prev' => !empty($d['has_previous']),
                ];
            }, array_keys($arrangeStepsData), $arrangeStepsData)) ?>,

            connectpairs: <?= json_encode(array_map(function ($title, $d) {
                return [
                    'title' => $title,
                    'required' => count($d['pairs']),
                    'done' => ($d['submission'] !== null),
                    'prev' => !empty($d['has_previous']),
                ];
            }, array_keys($connectPairsData), $connectPairsData)) ?>

        };

        (function () {
            if (typeof LESSON_DATA === 'undefined' || !LESSON_DATA.lessonId) return;
            var flagKey = 'quiz_open_lesson_' + LESSON_DATA.lessonId;

            if (sessionStorage.getItem(flagKey) === '1') {
                document.addEventListener('DOMContentLoaded', function () {
                    if (document.getElementById('section-quizzes')) {
                        openQuizStage();
                    }
                });
            }
        })();

        // PASTE THE ACTIVITY IIFE HERE — this is the position that actually works
        (function () {
            if (typeof LESSON_DATA === 'undefined' || !LESSON_DATA.lessonId) return;
            var actFlagKey = 'activity_open_lesson_' + LESSON_DATA.lessonId;

            if (sessionStorage.getItem(actFlagKey) === '1') {
                document.addEventListener('DOMContentLoaded', function () {
                    if (document.getElementById('section-activity-stage')) {
                        openActivityStage();
                    }
                });
            }
        })();

        function scrollToSection(id) {
            var el = document.getElementById(id);
            if (!el) return;
            var main = document.getElementById('lessonsShell');
            if (main) {
                var offset = el.getBoundingClientRect().top - main.getBoundingClientRect().top + main.scrollTop - 16;
                main.scrollTo({ top: offset, behavior: 'smooth' });
            } else {
                el.scrollIntoView({ behavior: 'smooth' });
            }
        }
    </script>

    <script>
        (function () {
            var splash = document.getElementById('moduleSplash');
            var shell = document.getElementById('lessonsShell');

            if (!splash || !shell) return;

            splash.addEventListener('click', function (e) {
                var btn = e.target.closest('#splashContinueBtn');
                if (!btn) return;

                sessionStorage.setItem('splash_dismissed_module_<?= (int) $moduleId ?>', '1');

                splash.classList.add('splash-exit');
                setTimeout(function () {
                    splash.style.display = 'none';
                    shell.classList.add('shell-visible');
                    shell.classList.remove('shell-scroll-lock');
                    startBonbonBubble2Typewriter();
                    startBonbonBubble3Typewriter();
                    startBonbonQuizTypewriter();
                }, 460);
            });
        })();
    </script>

    <script>
        document.querySelectorAll('.dd-stage-section').forEach(function (section) {
            var wrap = section.previousElementSibling; // content-quiz-cta
            if (!wrap || !wrap.classList.contains('content-quiz-cta')) return;

            var greetEl = wrap.querySelector('.bonbon-dd-greeting-text');
            var msgEl = wrap.querySelector('.bonbon-dd-message-text');
            var greetStage = wrap.querySelector('.bonbon-dd-greeting-stage');
            var msgStage = wrap.querySelector('.bonbon-dd-message-stage');
            var continueBtn = wrap.querySelector('.btn-dd-continue');
            var skipGreet = wrap.querySelector('.skip-dd-greeting');
            var skipMsg = wrap.querySelector('.skip-dd-msg');

            function typeInto(el, text, onDone, skipEl) {
                if (el.dataset.typed) return;
                el.dataset.typed = '1';
                var i = 0, done = false;
                var cursor = document.createElement('span');
                cursor.className = 'typing-cursor';
                el.appendChild(cursor);
                if (skipEl) skipEl.style.display = 'flex';

                function finish() {
                    if (done) return;
                    done = true;
                    cursor.remove();
                    el.textContent = text;
                    if (skipEl) skipEl.style.display = 'none';
                    if (onDone) onDone();
                }
                if (skipEl) skipEl.onclick = finish;

                (function type() {
                    if (done) return;
                    if (i < text.length) { cursor.insertAdjacentText('beforebegin', text.charAt(i)); i++; setTimeout(type, 28); }
                    else setTimeout(finish, 200);
                })();
            }

            typeInto(greetEl, greetEl.dataset.msg || greetEl.textContent, function () {
                    if (continueBtn) continueBtn.classList.add('btn-visible');
        }, skipGreet);

        if (continueBtn) {
            continueBtn.addEventListener('click', function () {
                greetStage.style.display = 'none';
                msgStage.style.display = 'block';
                typeInto(msgEl, msgEl.dataset.msg || msgEl.textContent, function () {
                    var takeBtn = wrap.querySelector('.btn-take-quiz');
                    if (takeBtn) takeBtn.classList.add('btn-visible');
                }, skipMsg);
            });
        }
            });
    </script>

    <script>
        document.querySelectorAll('.arr-stage-section').forEach(function (section) {
            var wrap = section.previousElementSibling;
            if (!wrap || !wrap.classList.contains('content-quiz-cta')) return;

            var greetEl = wrap.querySelector('.bonbon-arr-greeting-text');
            var msgEl = wrap.querySelector('.bonbon-arr-message-text');
            var greetStage = wrap.querySelector('.bonbon-arr-greeting-stage');
            var msgStage = wrap.querySelector('.bonbon-arr-message-stage');
            var continueBtn = wrap.querySelector('.btn-arr-continue');
            var skipGreet = wrap.querySelector('.skip-arr-greeting');
            var skipMsg = wrap.querySelector('.skip-arr-msg');

            function typeInto(el, text, onDone, skipEl) {
                if (el.dataset.typed) return;
                el.dataset.typed = '1';
                var i = 0, done = false;
                var cursor = document.createElement('span');
                cursor.className = 'typing-cursor';
                el.appendChild(cursor);
                if (skipEl) skipEl.style.display = 'flex';

                function finish() {
                    if (done) return;
                    done = true;
                    cursor.remove();
                    el.textContent = text;
                    if (skipEl) skipEl.style.display = 'none';
                    if (onDone) onDone();
                }
                if (skipEl) skipEl.onclick = finish;

                (function type() {
                    if (done) return;
                    if (i < text.length) { cursor.insertAdjacentText('beforebegin', text.charAt(i)); i++; setTimeout(type, 28); }
                    else setTimeout(finish, 200);
                })();
            }

            typeInto(greetEl, greetEl.dataset.msg || greetEl.textContent, function () {
                if (continueBtn) continueBtn.classList.add('btn-visible');
            }, skipGreet);

            if (continueBtn) {
                continueBtn.addEventListener('click', function () {
                    greetStage.style.display = 'none';
                    msgStage.style.display = 'block';
                    typeInto(msgEl, msgEl.dataset.msg || msgEl.textContent, function () {
                        var takeBtn = wrap.querySelector('.btn-take-quiz');
                        if (takeBtn) takeBtn.classList.add('btn-visible');
                    }, skipMsg);
                });
            }
        });
    </script>



    <script>
        document.querySelectorAll('.cp-stage-section').forEach(function (section) {
            var wrap = section.previousElementSibling;
            if (!wrap || !wrap.classList.contains('content-quiz-cta')) return;

            var greetEl = wrap.querySelector('.bonbon-cp-greeting-text');
            var msgEl = wrap.querySelector('.bonbon-cp-message-text');
            var greetStage = wrap.querySelector('.bonbon-cp-greeting-stage');
            var msgStage = wrap.querySelector('.bonbon-cp-message-stage');
            var continueBtn = wrap.querySelector('.btn-cp-continue');
            var skipGreet = wrap.querySelector('.skip-cp-greeting');
            var skipMsg = wrap.querySelector('.skip-cp-msg');

            function typeInto(el, text, onDone, skipEl) {
                if (el.dataset.typed) return;
                el.dataset.typed = '1';
                var i = 0, done = false;
                var cursor = document.createElement('span');
                cursor.className = 'typing-cursor';
                el.appendChild(cursor);
                if (skipEl) skipEl.style.display = 'flex';

                function finish() {
                    if (done) return;
                    done = true;
                    cursor.remove();
                    el.textContent = text;
                    if (skipEl) skipEl.style.display = 'none';
                    if (onDone) onDone();
                }
                if (skipEl) skipEl.onclick = finish;

                (function type() {
                    if (done) return;
                    if (i < text.length) { cursor.insertAdjacentText('beforebegin', text.charAt(i)); i++; setTimeout(type, 28); }
                    else setTimeout(finish, 200);
                })();
            }

            typeInto(greetEl, greetEl.dataset.msg || greetEl.textContent, function () {
                if (continueBtn) continueBtn.classList.add('btn-visible');
            }, skipGreet);

            if (continueBtn) {
                continueBtn.addEventListener('click', function () {
                    greetStage.style.display = 'none';
                    msgStage.style.display = 'block';
                    typeInto(msgEl, msgEl.dataset.msg || msgEl.textContent, function () {
                        var takeBtn = wrap.querySelector('.btn-take-quiz');
                        if (takeBtn) takeBtn.classList.add('btn-visible');
                    }, skipMsg);
                });
            }
        });
    </script>

    <!-- <script>
        (function () {
            var moduleId = <?= (int) ($moduleId ?? 0) ?>;
            var viewKey = 'lessons_view_module_' + moduleId;
            var shell = document.getElementById('lessonsShell');
            var backBtns = document.querySelectorAll('.js-back-to-list');

            if (!shell) return;

            function applyView(view) {
                shell.classList.remove('view-list', 'view-lesson');
                shell.classList.add(view === 'lesson' ? 'view-lesson' : 'view-list');
                if (view === 'lesson') {
                    startBonbonBubble3Typewriter();
                }
            }

            var savedView = sessionStorage.getItem(viewKey) || 'list';
            applyView(savedView);

            document.querySelectorAll('.sb-nav-item').forEach(function (item) {
                item.addEventListener('click', function (e) {
                    sessionStorage.setItem(viewKey, 'lesson');
                    if (item.classList.contains('active')) {
                        e.preventDefault();
                        applyView('lesson');
                    }
                });
            });

            ['prevBtn', 'nextBtn'].forEach(function (id) {
                var el = document.getElementById(id);
                if (el && el.tagName === 'A') {
                    el.addEventListener('click', function () {
                        sessionStorage.setItem(viewKey, 'lesson');
                    });
                }
            });

            backBtns.forEach(function (backBtn) {
                backBtn.addEventListener('click', function () {
                    sessionStorage.setItem(viewKey, 'list');
                    applyView('list');
                });
            });
        })();
    </script> -->

    <?php $hasActiveQuiz = !empty($quizData) && isset($firstQzDone) && !$firstQzDone; ?>
    <?php if ($hasActiveQuiz): ?>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                var shell = document.getElementById('lessonsShell');
                var isSkip = document.documentElement.classList.contains('skip-splash');
                if (shell && !isSkip) {
                    shell.classList.add('shell-scroll-lock');
                }
            });
        </script>
    <?php endif; ?>

    <script src="../js_folder/lessons.js?v=<?= time() ?>"></script>
    <!-- BonBon robot + speech bubble shown beside every "How to play" box -->
    <script>var TUTBOT_IMG = '../images/robot-ai7.png';</script>
    <style>
        /* robot sits to the RIGHT of the How-to-play box, message above his head */
        .arrtut-overlay,
        .ddtut-overlay,
        .cptut-overlay {
            gap: 30px;
        }

        .tutbot {
            position: relative;
            margin-left: 2rem;
            order: 2;
            /* after the box = right side */
            flex-shrink: 0;
            width: 250px;
            display: flex;
            flex-direction: column;
            align-items: center;
            align-self: center;
        }

        .tutbot-bubble {
            position: relative;
            width: 100%;
            background: #ffffff;
            border: 3px solid #3B2A1A;
            border-radius: 18px;
            box-shadow: 0 5px 0 #a06b31, 0 14px 30px rgba(0, 0, 0, .35);
            padding: 14px 25px;
            margin-bottom: 40px;
            text-align: left;
        }

        /* little tail pointing down to his head */
        .tutbot-bubble::after {
            content: "";
            position: absolute;
            left: 50%;
            bottom: -13px;
            width: 20px;
            height: 20px;
            background: #ffffff;
            border-right: 3px solid #3B2A1A;
            border-bottom: 3px solid #3B2A1A;
            transform: translateX(-50%) rotate(45deg);
        }

        .tutbot-bubble strong {
            display: block;
            font-family: "Orbitron", sans-serif;
            font-size: 14px;
            color: #0077cc;
            margin-bottom: 4px;
        }

        .tutbot-text {
            margin: 0;
            min-height: 66px;
            font-size: 14px;
            font-weight: 500;
            line-height: 1.5;
            color: #3B2A1A;
        }

        /* FIX blinking: Bootstrap's ".fade:not(.show) { opacity: 0 }" was hiding the
               message every time it changed. Keep BonBon's message always visible. */
        .tutbot-bubble .tutbot-text,
        .tutbot-bubble .tutbot-text.fade,
        .tutbot-bubble .tutbot-text.fade:not(.show) {
            opacity: 1 !important;
            transition: none !important;
        }

        .tutbot-text.fade {
            animation: tutbotPop .35s ease;
        }

        @keyframes tutbotPop {
            from {
                opacity: 0;
                transform: translateY(4px);
            }

            to {
                opacity: 1;
                transform: none;
            }
        }

        .tutbot-img {
            width: 270px;
            height: auto;
            filter: drop-shadow(0 14px 18px rgba(0, 0, 0, .45));
            animation: tutbotFloat 2.6s ease-in-out infinite;
        }

        @keyframes tutbotFloat {

            0%,
            100% {
                transform: translateY(0);
            }

            50% {
                transform: translateY(-8px);
            }
        }

        /* small screens: robot + message go ABOVE the box, side by side */
        @media (max-width: 920px) {

            .arrtut-overlay,
            .ddtut-overlay,
            .cptut-overlay {
                flex-direction: column;
                justify-content: flex-start;
                overflow-y: auto;
                gap: 10px;
            }

            .arrtut-box,
            .ddtut-box,
            .cptut-box {
                max-height: none !important;
                flex-shrink: 0;
            }

            .tutbot {
                order: 0;
                /* small screens: above the box */
                width: 100%;
                max-width: 600px;
                flex-direction: row;
                /* message left, robot right */
                align-items: flex-end;
                gap: 6px;
            }

            .tutbot-bubble {
                margin-bottom: 30px;
            }

            /* tail points right, to the robot */
            .tutbot-bubble::after {
                left: auto;
                right: -13px;
                bottom: 18px;
                transform: rotate(-45deg);
            }

            .tutbot-img {
                width: 95px;
            }

            .tutbot-text {
                min-height: 0;
                font-size: 13px;
            }
        }
    </style>
    <!-- "How to play" hand tutorial for Arrange the Steps (kept inline so it can never 404; must stay AFTER lessons.js) -->
    <script>
        /* =========================================================
           ARRANGE THE STEPS — "how to play" hand tutorial
           ---------------------------------------------------------
           Must run AFTER lessons.js (it is placed inline in subject_lessons.php).
        
           When the student taps "Start the Activity", the Arrange the Steps page
           opens, and a "How to play" box pops up ON that page: a hand drags a
           sample card, taps an arrow, then taps Ready. "Continue" closes the box
           and the student plays. Sample cards only — never the real answers.
        ========================================================= */
        (function () {
            if (typeof window.openArrangeStage !== 'function') return;

            var realOpenArrangeStage = window.openArrangeStage;

            // Sample steps used only in the demo (not the real game)
            var DEMO_STEPS = {
                a: 'Plug in the power cable',
                b: 'Press the power button',
                c: 'Log in to your account'
            };
            var ROW_H = 68;          // card height (56) + gap (12)
            var runId = 0;           // cancels an old demo loop when replaying/closing

            /* ---------- open the game page first, then show the "How to play" box ON it ---------- */
            window.openArrangeStage = function (gameTitle) {
                var lessonId = (typeof LESSON_DATA !== 'undefined' && LESSON_DATA.lessonId) ? LESSON_DATA.lessonId : '';
                // After a page reload the game re-opens by itself.
                var reopening = lessonId && sessionStorage.getItem('arrange_open_lesson_' + lessonId) === gameTitle;
                // Remembers that the box is still open until "Continue" is clicked (survives reload)
                var pendingKey = 'arrange_tut_pending_' + lessonId + '_' + gameTitle;
                var pending = sessionStorage.getItem(pendingKey) === '1';

                var result = realOpenArrangeStage.apply(this, arguments);

                var state = (typeof ARR_STAGE !== 'undefined') ? ARR_STAGE[gameTitle] : null;
                // New start  -> show the box
                // Reload     -> show it again ONLY if Continue was never clicked
                if ((!reopening || pending) && !(state && state.locked)) {
                    sessionStorage.setItem(pendingKey, '1');
                    setTimeout(function () {
                        var ov = document.getElementById('arrOverlay');
                        if (ov && ov.classList.contains('open')) {
                            showTutorial(function () { sessionStorage.removeItem(pendingKey); });
                        }
                    }, 450); // let the Arrange the Steps page fade in first
                }
                return result;
            };

            // Leaving the game with the back arrow also closes the box
            if (typeof window.closeArrangeStage === 'function') {
                var realCloseArrangeStage = window.closeArrangeStage;
                window.closeArrangeStage = function () {
                    runId++;
                    var t = document.getElementById('arrTut');
                    if (t) t.remove();
                    return realCloseArrangeStage.apply(this, arguments);
                };
            }

            /* ---------- build the tutorial window ---------- */
            function showTutorial(onContinue) {
                injectStyles();

                var old = document.getElementById('arrTut');
                if (old) old.remove();

                var wrap = document.createElement('div');
                wrap.id = 'arrTut';
                wrap.className = 'arrtut-overlay';
                wrap.innerHTML =
                    '<div class="tutbot" aria-live="polite">' +
                    '  <div class="tutbot-bubble"><strong>BonBon</strong><p class="tutbot-text" id="arrTutCaption">Hi! Watch my hand — I\'ll show you how to play.</p></div>' +
                    '  <img class="tutbot-img" src="' + TUTBOT_IMG + '" alt="BonBon">' +
                    '</div>' +
                    '<div class="arrtut-box" role="dialog" aria-modal="true" aria-labelledby="arrTutTitle">' +
                    '  <div class="arrtut-head">' +
                    '    <span class="arrtut-chip"><i class="fa fa-hand-pointer"></i> How to play</span>' +
                    '    <h3 id="arrTutTitle">Arrange the Steps</h3>' +
                    '  </div>' +
                    '  <div class="arrtut-stage">' +
                    '    <div class="arrtut-nums">' +
                    '      <div class="arrtut-num">1</div><div class="arrtut-num">2</div><div class="arrtut-num">3</div>' +
                    '    </div>' +
                    '    <div class="arrtut-cards" id="arrTutCards"></div>' +
                    '    <div class="arrtut-hand" id="arrTutHand"><i class="fa fa-hand-pointer"></i></div>' +
                    '  </div>' +
                    '  <div class="arrtut-demo-actions">' +
                    '    <span class="arrtut-ready" id="arrTutReady">Ready <i class="fa fa-check"></i></span>' +
                    '  </div>' +
                    '  <div class="arrtut-dots" id="arrTutDots"><span></span><span></span><span></span></div>' +
                    '  <div class="arrtut-foot">' +
                    '    <button type="button" class="arrtut-btn-light" id="arrTutReplay" style="display: none;"><i class="fa fa-rotate-right"></i> Watch again</button>' +
                    '    <button type="button" class="arrtut-btn" id="arrTutContinue">Continue <i class="fa fa-arrow-right"></i></button>' +
                    '  </div>' +
                    '</div>';
                document.body.appendChild(wrap);

                var prevOverflow = document.body.style.overflow;
                document.body.style.overflow = 'hidden';
                requestAnimationFrame(function () { wrap.classList.add('show'); });

                function close(openGame) {
                    runId++; // stop the animation loop
                    wrap.classList.remove('show');
                    setTimeout(function () {
                        wrap.remove();
                        document.body.style.overflow = prevOverflow;
                        if (openGame) onContinue();
                    }, 200);
                }

                // The box closes ONLY with the Continue button.
                // Clicking outside it or pressing Esc does nothing.
                document.getElementById('arrTutContinue').addEventListener('click', function () { close(true); });
                document.getElementById('arrTutReplay').addEventListener('click', function () { playDemo(); });

                setTimeout(function () { document.getElementById('arrTutContinue').focus(); }, 50);
                playDemo();
            }

            /* ---------- the animation ---------- */
            function playDemo() {
                var myRun = ++runId;
                var cardsBox = document.getElementById('arrTutCards');
                var hand = document.getElementById('arrTutHand');
                var caption = document.getElementById('arrTutCaption');
                var readyBtn = document.getElementById('arrTutReady');
                var stage = cardsBox.parentElement;
                if (!cardsBox || !hand) return;

                // start shuffled: c, a, b  -> wrong order on purpose
                var order = ['c', 'b', 'a'];
                var cards = {};
                cardsBox.innerHTML = '';
                readyBtn.classList.remove('pressed', 'done');
                stage.classList.remove('locked');

                Object.keys(DEMO_STEPS).forEach(function (key) {
                    var el = document.createElement('div');
                    el.className = 'arrtut-card';
                    el.innerHTML =
                        '<span class="arrtut-grip"><i class="fa fa-grip-vertical"></i></span>' +
                        '<span class="arrtut-text"></span>' +
                        '<span class="arrtut-arrows">' +
                        '<span class="arrtut-arrow up"><i class="fa fa-chevron-up"></i></span>' +
                        '<span class="arrtut-arrow down"><i class="fa fa-chevron-down"></i></span>' +
                        '</span>';
                    el.querySelector('.arrtut-text').textContent = DEMO_STEPS[key];
                    cardsBox.appendChild(el);
                    cards[key] = el;
                });

                function layout(instant) {
                    order.forEach(function (key, i) {
                        var el = cards[key];
                        if (instant) el.style.transition = 'none';
                        el.style.transform = 'translateY(' + (i * ROW_H) + 'px)';
                        if (instant) { el.getBoundingClientRect(); el.style.transition = ''; }
                    });
                }

                // position of an element's center, relative to the stage
                function spot(el, dx, dy) {
                    var s = stage.getBoundingClientRect();
                    var r = el.getBoundingClientRect();
                    return { x: r.left - s.left + r.width / 2 + (dx || 0), y: r.top - s.top + r.height / 2 + (dy || 0) };
                }
                function moveHand(p, ms) {
                    hand.style.transitionDuration = (ms || 600) + 'ms';
                    hand.style.left = p.x + 'px';
                    hand.style.top = p.y + 'px';
                }
                function wait(ms) {
                    return new Promise(function (res, rej) {
                        setTimeout(function () { myRun === runId ? res() : rej('stopped'); }, ms);
                    });
                }
                function say(text, step) {
                    caption.classList.remove('fade');
                    void caption.offsetWidth;
                    caption.textContent = text;
                    caption.classList.add('fade');
                    var dots = document.querySelectorAll('#arrTutDots span');
                    dots.forEach(function (d, i) { d.classList.toggle('on', i === step); });
                }
                function press(on) { hand.classList.toggle('press', on); }

                layout(true);
                hand.style.transitionDuration = '0ms';
                hand.style.left = (stage.clientWidth - 30) + 'px';
                hand.style.top = (stage.clientHeight + 10) + 'px';
                hand.classList.remove('press');
                hand.style.opacity = '1';

                (async function () {
                    try {
                        while (true) {
                            // reset
                            order = ['c', 'b', 'a'];
                            layout(true);
                            readyBtn.classList.remove('pressed', 'done');
                            stage.classList.remove('locked');
                            Object.keys(cards).forEach(function (k) { cards[k].classList.remove('lifted', 'tapped'); });
                            await wait(500);

                            /* STEP 1 — drag */
                            say('1. Hold a card and drag it to where it belongs.', 0);
                            var grab = cards.a; // "Plug in the power cable" is at the bottom
                            moveHand(spot(grab.querySelector('.arrtut-grip'), 6, 8), 800);
                            await wait(900);
                            press(true);
                            grab.classList.add('lifted');
                            await wait(350);

                            order = ['a', 'c', 'b'];
                            layout(false); // cards slide
                            var s = stage.getBoundingClientRect();
                            var gripRect = grab.querySelector('.arrtut-grip').getBoundingClientRect();
                            var cardTopNow = grab.getBoundingClientRect().top - s.top;
                            var gripOffsetY = gripRect.top - s.top - cardTopNow + gripRect.height / 2;
                            moveHand({ x: parseFloat(hand.style.left), y: 0 * ROW_H + gripOffsetY + 8 }, 700);
                            await wait(800);
                            press(false);
                            grab.classList.remove('lifted');
                            await wait(700);

                            /* STEP 2 — arrows */
                            say('2. Or tap the up / down arrows to move a card one step.', 1);
                            var arrowCard = cards.c; // "Log in…" is 2nd, should be 3rd
                            var downArrow = arrowCard.querySelector('.arrtut-arrow.down');
                            moveHand(spot(downArrow, 4, 8), 800);
                            await wait(900);
                            press(true);
                            downArrow.classList.add('tap');
                            await wait(200);
                            order = ['a', 'b', 'c'];
                            layout(false);
                            await wait(250);
                            press(false);
                            downArrow.classList.remove('tap');
                            await wait(900);

                            /* STEP 3 — ready */
                            say('3. When the order looks right, tap Ready, then Finish to submit.', 2);
                            moveHand(spot(readyBtn, 6, 8), 800);
                            await wait(900);
                            press(true);
                            readyBtn.classList.add('pressed');
                            await wait(220);
                            press(false);
                            readyBtn.classList.remove('pressed');
                            readyBtn.classList.add('done');
                            stage.classList.add('locked');
                            await wait(1800);

                            say('Your turn! Tap Continue to start.', 3);
                            moveHand({ x: stage.clientWidth - 30, y: stage.clientHeight + 10 }, 700);
                            await wait(2200);
                        }
                    } catch (e) { /* stopped */ }
                })();
            }

            /* ---------- styles (only added once) ---------- */
            function injectStyles() {
                if (document.getElementById('arrTutStyles')) return;
                var css = document.createElement('style');
                css.id = 'arrTutStyles';
                css.textContent =
                    '.arrtut-overlay{position:fixed;inset:0;z-index:100000;backdrop-filter:blur(2px);background:rgba(10,14,40,.6);display:flex;align-items:center;justify-content:center;padding:16px;opacity:0;transition:opacity .2s ease}' +
                    '.arrtut-overlay.show{opacity:1}' +
                    '.arrtut-box{width:100%;max-width:560px;background:#f7f0dc;border:3px solid #3B2A1A;border-radius:22px;box-shadow:0 8px 0 #a06b31,0 24px 60px rgba(0,0,0,.45);padding:22px 22px 18px;transform:translateY(12px) scale(.97);transition:transform .25s cubic-bezier(.2,.8,.2,1);max-height:calc(100vh - 32px);overflow:auto}' +
                    '.arrtut-overlay.show .arrtut-box{transform:none}' +
                    '.arrtut-box *{box-sizing:border-box}' +
                    '.arrtut-head{text-align:center;margin-bottom:14px}' +
                    '.arrtut-chip{display:inline-flex;align-items:center;gap:6px;background:#dba05f;border:2px solid #3B2A1A;color:#3B2A1A;font-size:12px;font-weight:800;letter-spacing:.5px;text-transform:uppercase;padding:4px 12px;border-radius:30px}' +
                    '.arrtut-head h3{margin:10px 0 4px;font-family:"Orbitron",sans-serif;font-weight:700;font-size:22px;color:#3B2A1A}' +
                    '.arrtut-caption{margin:0;min-height:44px;font-size:14.5px;font-weight:600;color:#5a4330;line-height:1.45; display: none;}' +
                    '.arrtut-caption.fade{animation:arrtutFade .35s ease}' +
                    '@keyframes arrtutFade{from{opacity:0;transform:translateY(4px)}to{opacity:1;transform:none}}' +
                    '.arrtut-stage{position:relative;height:' + (ROW_H * 3 - 12) + 'px;margin:6px 0 0;padding-left:46px}' +
                    '.arrtut-nums{position:absolute;left:0;top:0;bottom:0;width:36px}' +
                    '.arrtut-num{position:absolute;left:0;width:34px;height:34px;border-radius:50%;background:#f7f0dc;border:2.5px solid #3B2A1A;color:#3B2A1A;font-weight:800;font-size:14px;display:flex;align-items:center;justify-content:center}' +
                    '.arrtut-num:nth-child(1){top:11px}.arrtut-num:nth-child(2){top:' + (11 + ROW_H) + 'px}.arrtut-num:nth-child(3){top:' + (11 + ROW_H * 2) + 'px}' +
                    '.arrtut-cards{position:relative;height:100%}' +
                    '.arrtut-card{position:absolute;left:0;right:0;top:0;height:56px;display:flex;align-items:center;gap:10px;padding:0 10px 0 12px;background:#dba05f;border:2.5px solid #3B2A1A;border-radius:14px;box-shadow:0 4px 0 #a06b31;transition:transform .7s cubic-bezier(.2,.8,.2,1),box-shadow .2s,scale .2s;will-change:transform}' +
                    '.arrtut-card.lifted{z-index:3;box-shadow:0 10px 0 #a06b31,0 16px 26px rgba(0,0,0,.3);scale:1.03}' +
                    '.arrtut-grip{color:#3B2A1A;opacity:.6;font-size:14px}' +
                    '.arrtut-text{flex:1;color:#3B2A1A;font-weight:700;font-size:14px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}' +
                    '.arrtut-arrows{display:flex;flex-direction:column;gap:3px}' +
                    '.arrtut-arrow{width:26px;height:20px;border:2px solid #3B2A1A;border-radius:6px;background:#f7f0dc;color:#3B2A1A;font-size:10px;display:flex;align-items:center;justify-content:center;transition:background .15s,color .15s}' +
                    '.arrtut-arrow.tap{background:#3B2A1A;color:#f7f0dc}' +
                    '.arrtut-stage.locked .arrtut-card{background:#c9e7c1;box-shadow:0 4px 0 #6fa865}' +
                    '.arrtut-stage.locked .arrtut-arrows{opacity:.35}' +
                    '.arrtut-hand{position:absolute;left:0;top:0;z-index:10;font-size:34px;color:#fff;pointer-events:none;transform:translate(-30%,-10%);filter:drop-shadow(0 0 0 #3B2A1A) drop-shadow(1.5px 0 0 #3B2A1A) drop-shadow(-1.5px 0 0 #3B2A1A) drop-shadow(0 1.5px 0 #3B2A1A) drop-shadow(0 -1.5px 0 #3B2A1A) drop-shadow(0 6px 8px rgba(0,0,0,.35));transition-property:left,top,transform;transition-timing-function:cubic-bezier(.45,.05,.25,1)}' +
                    '.arrtut-hand.press{transform:translate(-30%,-10%) scale(.82)}' +
                    '.arrtut-hand::after{content:"";position:absolute;left:4px;top:-2px;width:18px;height:18px;border-radius:50%;border:3px solid rgba(255,255,255,.9);opacity:0}' +
                    '.arrtut-hand.press::after{animation:arrtutRipple .5s ease-out}' +
                    '@keyframes arrtutRipple{from{opacity:1;transform:scale(.4)}to{opacity:0;transform:scale(1.8)}}' +
                    '.arrtut-demo-actions{display:flex;justify-content:flex-end;margin-top:17px;padding-left:46px}' +
                    '.arrtut-ready{display:inline-flex;align-items:center;gap:6px;background:#dba05f;border:2.5px solid #3B2A1A;color:#3B2A1A;font-weight:800;font-size:13.5px;padding:7px 18px;border-radius:12px;box-shadow:0 4px 0 #a06b31;transition:transform .12s,box-shadow .12s,background .2s}' +
                    '.arrtut-ready.pressed{transform:translateY(3px);box-shadow:0 1px 0 #a06b31}' +
                    '.arrtut-ready.done{background:#8fd18a}' +
                    '.arrtut-dots{display:flex;justify-content:center;gap:6px;margin:16px 0 4px}' +
                    '.arrtut-dots span{width:8px;height:8px;border-radius:50%;background:#d6c7a4;transition:width .2s,background .2s}' +
                    '.arrtut-dots span.on{width:22px;border-radius:6px;background:#3B2A1A}' +
                    '.arrtut-foot{display:flex; margin-top:12px}' +
                    '.arrtut-btn,.arrtut-btn-light{display: flex; justify-content: center; width: 100%; align-items:center;gap:8px;font-weight:800;font-size:14.5px;border-radius:14px;padding:10px 20px;cursor:pointer;border:2.5px solid #3B2A1A;transition:transform .12s,box-shadow .12s; text-align: center; margin-top: 0.8rem;}' +
                    '.arrtut-btn{background:#dba05f;color:#3B2A1A;box-shadow:0 4px 0 #a06b31}' +
                    '.arrtut-btn-light{background:#f7f0dc;color:#3B2A1A;box-shadow:0 4px 0 #d6c7a4}' +
                    '.arrtut-btn:active,.arrtut-btn-light:active{transform:translateY(3px);box-shadow:0 1px 0 #a06b31}' +
                    '@media (max-width:480px){.arrtut-text{font-size:12.5px}.arrtut-head h3{font-size:18px}.arrtut-foot{flex-direction:column-reverse}.arrtut-btn,.arrtut-btn-light{justify-content:center}}';
                document.head.appendChild(css);
            }
        })();

    </script>
    <!-- "How to play" hand tutorial for Drag & Drop (inline; must stay AFTER lessons.js) -->
    <script>
        /* =========================================================
           DRAG & DROP — "how to play" hand tutorial
           ---------------------------------------------------------
           When the student taps "Start the Activity", the Drag & Drop
           page opens and a "How to play" box pops up ON it: a hand drags
           sample cards into the matching boxes, then taps Next.
           The box closes ONLY with "Continue" (it comes back after a
           reload until Continue is clicked). Sample items only — never
           the real answers.
        ========================================================= */
        (function () {
            if (typeof window.openDragDropStage !== 'function') return;

            var realOpenDragDropStage = window.openDragDropStage;
            var runId = 0;

            // Sample items used only in the demo
            var DEMO_ITEMS = [
                { key: 'mouse', label: 'Mouse', icon: 'fa-computer-mouse', box: 0 },
                { key: 'speaker', label: 'Speaker', icon: 'fa-volume-high', box: 1 },
                { key: 'drive', label: 'Hard Drive', icon: 'fa-hard-drive', box: 2 }
            ];
            var DEMO_BOXES = ['Input Device', 'Output Device', 'Storage Device'];
            var BANK_ORDER = ['speaker', 'drive', 'mouse']; // shuffled on purpose

            /* ---------- open the game page first, then show the box ON it ---------- */
            window.openDragDropStage = function (gameTitle) {
                var lessonId = (typeof LESSON_DATA !== 'undefined' && LESSON_DATA.lessonId) ? LESSON_DATA.lessonId : '';
                var reopening = lessonId && sessionStorage.getItem('dragdrop_open_lesson_' + lessonId) === gameTitle;
                var pendingKey = 'dd_tut_pending_' + lessonId + '_' + gameTitle;
                var pending = sessionStorage.getItem(pendingKey) === '1';

                var result = realOpenDragDropStage.apply(this, arguments);

                var state = (typeof DD_STAGE !== 'undefined') ? DD_STAGE[gameTitle] : null;
                // New start -> show the box. Reload -> show again only if Continue was never clicked.
                if ((!reopening || pending) && !(state && state.justCompleted)) {
                    sessionStorage.setItem(pendingKey, '1');
                    setTimeout(function () {
                        var ov = document.getElementById('ddOverlay');
                        if (ov && ov.classList.contains('open')) {
                            showDdTutorial(function () { sessionStorage.removeItem(pendingKey); });
                        }
                    }, 450);
                }
                return result;
            };

            // Leaving the game with the back arrow also closes the box
            if (typeof window.closeDragDropStage === 'function') {
                var realCloseDragDropStage = window.closeDragDropStage;
                window.closeDragDropStage = function () {
                    runId++;
                    var t = document.getElementById('ddTut');
                    if (t) t.remove();
                    return realCloseDragDropStage.apply(this, arguments);
                };
            }

            /* ---------- the box ---------- */
            function showDdTutorial(onContinue) {
                injectDdStyles();
                var old = document.getElementById('ddTut');
                if (old) old.remove();

                var boxesHtml = DEMO_BOXES.map(function (name, i) {
                    return '<div class="ddtut-target"><div class="ddtut-target-label">' + name + '</div>' +
                        '<div class="ddtut-slot" data-box="' + i + '"><span>Drop here</span></div></div>';
                }).join('');

                var wrap = document.createElement('div');
                wrap.id = 'ddTut';
                wrap.className = 'ddtut-overlay';
                wrap.innerHTML =
                    '<div class="tutbot" aria-live="polite">' +
                    '  <div class="tutbot-bubble"><strong>BonBon</strong><p class="tutbot-text" id="ddTutCaption">Hi! Watch my hand — I\'ll show you how to play.</p></div>' +
                    '  <img class="tutbot-img" src="' + TUTBOT_IMG + '" alt="BonBon">' +
                    '</div>' +
                    '<div class="ddtut-box" role="dialog" aria-modal="true" aria-labelledby="ddTutTitle">' +
                    '  <div class="ddtut-head">' +
                    '    <span class="ddtut-chip"><i class="fa fa-hand-pointer"></i> How to play</span>' +
                    '    <h3 id="ddTutTitle">Drag &amp; Drop</h3>' +
                    '  </div>' +
                    '  <div class="ddtut-stage" id="ddTutStage">' +
                    '    <div class="ddtut-bank">' +
                    '      <div class="ddtut-bank-slot"></div><div class="ddtut-bank-slot"></div><div class="ddtut-bank-slot"></div>' +
                    '    </div>' +
                    '    <div class="ddtut-board">' + boxesHtml + '</div>' +
                    '    <div class="ddtut-hand" id="ddTutHand"><i class="fa fa-hand-pointer"></i></div>' +
                    '  </div>' +
                    '  <div class="ddtut-demo-actions">' +
                    '    <span class="ddtut-next" id="ddTutNext">Next <i class="fa fa-chevron-right"></i></span>' +
                    '  </div>' +
                    '  <div class="ddtut-dots" id="ddTutDots"><span></span><span></span><span></span><span></span></div>' +
                    '  <div class="ddtut-foot">' +
                    '    <button type="button" class="ddtut-btn" id="ddTutContinue">Continue <i class="fa fa-arrow-right"></i></button>' +
                    '  </div>' +
                    '</div>';
                document.body.appendChild(wrap);

                var prevOverflow = document.body.style.overflow;
                document.body.style.overflow = 'hidden';
                requestAnimationFrame(function () { wrap.classList.add('show'); });

                // Closes ONLY with Continue (outside clicks / Esc do nothing)
                document.getElementById('ddTutContinue').addEventListener('click', function () {
                    runId++;
                    wrap.classList.remove('show');
                    setTimeout(function () {
                        wrap.remove();
                        document.body.style.overflow = prevOverflow;
                        onContinue();
                    }, 200);
                });

                setTimeout(function () { document.getElementById('ddTutContinue').focus(); }, 50);
                playDdDemo();
            }

            /* ---------- the animation ---------- */
            function playDdDemo() {
                var myRun = ++runId;
                var stage = document.getElementById('ddTutStage');
                var hand = document.getElementById('ddTutHand');
                var caption = document.getElementById('ddTutCaption');
                var nextBtn = document.getElementById('ddTutNext');
                if (!stage || !hand) return;

                // build the item cards (absolutely positioned so they can fly into the boxes)
                stage.querySelectorAll('.ddtut-card').forEach(function (c) { c.remove(); });
                var cards = {};
                DEMO_ITEMS.forEach(function (it) {
                    var el = document.createElement('div');
                    el.className = 'ddtut-card';
                    el.innerHTML = '<span class="ddtut-card-icon"><i class="fa ' + it.icon + '"></i></span><span class="ddtut-card-label"></span>';
                    el.querySelector('.ddtut-card-label').textContent = it.label;
                    stage.appendChild(el);
                    cards[it.key] = el;
                });

                var bankSlots = stage.querySelectorAll('.ddtut-bank-slot');
                var dropSlots = stage.querySelectorAll('.ddtut-slot');

                function rel(el) {
                    var s = stage.getBoundingClientRect();
                    var r = el.getBoundingClientRect();
                    return { x: r.left - s.left, y: r.top - s.top, w: r.width, h: r.height };
                }
                function place(card, target, instant) {
                    var r = rel(target);
                    if (instant) card.style.transition = 'none';
                    card.style.left = r.x + 'px';
                    card.style.top = r.y + 'px';
                    card.style.width = r.w + 'px';
                    card.style.height = r.h + 'px';
                    if (instant) { card.getBoundingClientRect(); card.style.transition = ''; }
                }
                function resetAll() {
                    BANK_ORDER.forEach(function (key, i) {
                        var c = cards[key];
                        c.classList.remove('lifted', 'placed');
                        place(c, bankSlots[i], true);
                    });
                    dropSlots.forEach(function (d) { d.classList.remove('filled', 'hover'); });
                    nextBtn.classList.remove('pressed', 'unlocked');
                }
                function cardCenter(card) {
                    return { x: parseFloat(card.style.left) + 26, y: parseFloat(card.style.top) + parseFloat(card.style.height) / 2 + 6 };
                }
                function moveHand(p, ms) {
                    hand.style.transitionDuration = (ms || 600) + 'ms';
                    hand.style.left = p.x + 'px';
                    hand.style.top = p.y + 'px';
                }
                function wait(ms) {
                    return new Promise(function (res, rej) {
                        setTimeout(function () { myRun === runId ? res() : rej('stopped'); }, ms);
                    });
                }
                function say(text, step) {
                    caption.classList.remove('fade');
                    void caption.offsetWidth;
                    caption.textContent = text;
                    caption.classList.add('fade');
                    document.querySelectorAll('#ddTutDots span').forEach(function (d, i) { d.classList.toggle('on', i === step); });
                }
                function press(on) { hand.classList.toggle('press', on); }

                async function dragInto(key, ms) {
                    var card = cards[key];
                    var item = DEMO_ITEMS.filter(function (i) { return i.key === key; })[0];
                    var slot = dropSlots[item.box];
                    moveHand(cardCenter(card), ms || 800);
                    await wait((ms || 800) + 100);
                    press(true);
                    card.classList.add('lifted');
                    await wait(300);
                    slot.classList.add('hover');
                    place(card, slot, false);
                    var r = rel(slot);
                    moveHand({ x: r.x + 26, y: r.y + r.h / 2 + 6 }, 750);
                    await wait(800);
                    press(false);
                    card.classList.remove('lifted');
                    card.classList.add('placed');
                    slot.classList.remove('hover');
                    slot.classList.add('filled');
                    await wait(350);
                }

                // Drag a card that is already in a box BACK to its own spot in the item row
                async function dragBack(key, ms) {
                    var card = cards[key];
                    var item = DEMO_ITEMS.filter(function (i) { return i.key === key; })[0];
                    var slot = dropSlots[item.box];
                    var home = bankSlots[BANK_ORDER.indexOf(key)];
                    moveHand(cardCenter(card), ms || 800);
                    await wait((ms || 800) + 100);
                    press(true);
                    card.classList.remove('placed');
                    card.classList.add('lifted');
                    slot.classList.remove('filled');
                    await wait(300);
                    home.classList.add('hover');
                    place(card, home, false);
                    var r = rel(home);
                    moveHand({ x: r.x + 26, y: r.y + r.h / 2 + 6 }, 750);
                    await wait(800);
                    press(false);
                    card.classList.remove('lifted');
                    home.classList.remove('hover');
                    await wait(350);
                }

                hand.style.transitionDuration = '0ms';
                hand.style.left = (stage.clientWidth - 30) + 'px';
                hand.style.top = (stage.clientHeight + 30) + 'px';
                hand.classList.remove('press');

                (async function () {
                    try {
                        while (true) {
                            resetAll();
                            await wait(500);

                            /* STEP 1 */
                            say('1. Hold an item card and drag it into the box where it belongs.', 0);
                            await dragInto('mouse', 900);
                            await wait(500);

                            /* STEP 2 */
                            say('2. Do the same for every card until all the boxes are filled.', 1);
                            await dragInto('speaker', 700);
                            await dragInto('drive', 700);
                            nextBtn.classList.add('unlocked');
                            await wait(500);

                            /* STEP 3 — put a card back */
                            say('3. Changed your mind? Drag a card out of its box and back up to the item row.', 2);
                            await dragBack('speaker', 800);
                            nextBtn.classList.remove('unlocked');
                            await wait(900);
                            say('Then drag it into the right box again.', 2);
                            await dragInto('speaker', 700);
                            nextBtn.classList.add('unlocked');
                            await wait(500);

                            /* STEP 4 */
                            say('4. Tap Next for more items. On the last page, tap Finish to submit.', 3);
                            var nb = rel(nextBtn);
                            moveHand({ x: nb.x + nb.w / 2, y: nb.y + nb.h / 2 + 6 }, 800);
                            await wait(900);
                            press(true);
                            nextBtn.classList.add('pressed');
                            await wait(220);
                            press(false);
                            nextBtn.classList.remove('pressed');
                            await wait(1600);

                            say('Your turn! Tap Continue to start.', 4);
                            moveHand({ x: stage.clientWidth - 30, y: stage.clientHeight + 30 }, 700);
                            await wait(2200);
                        }
                    } catch (e) { /* stopped */ }
                })();
            }

            /* ---------- styles ---------- */
            function injectDdStyles() {
                if (document.getElementById('ddTutStyles')) return;
                var css = document.createElement('style');
                css.id = 'ddTutStyles';
                css.textContent =
                    '.ddtut-overlay{position:fixed;inset:0;z-index:100000;background:rgba(10,14,40,.6);backdrop-filter:blur(2px);display:flex;align-items:center;justify-content:center;padding:16px;opacity:0;transition:opacity .2s ease}' +
                    '.ddtut-overlay.show{opacity:1}' +
                    '.ddtut-box{width:100%;max-width:600px;background:#f7f0dc;border:3px solid #3B2A1A;border-radius:22px;box-shadow:0 8px 0 #a06b31,0 24px 60px rgba(0,0,0,.45);padding:22px 22px 18px;transform:translateY(12px) scale(.97);transition:transform .25s cubic-bezier(.2,.8,.2,1);max-height:calc(100vh - 32px);overflow:auto}' +
                    '.ddtut-overlay.show .ddtut-box{transform:none}' +
                    '.ddtut-box *{box-sizing:border-box}' +
                    '.ddtut-head{text-align:center;margin-bottom:14px}' +
                    '.ddtut-chip{display:inline-flex;align-items:center;gap:6px;background:#dba05f;border:2px solid #3B2A1A;color:#3B2A1A;font-size:12px;font-weight:800;letter-spacing:.5px;text-transform:uppercase;padding:4px 12px;border-radius:30px}' +
                    '.ddtut-head h3{margin:10px 0 4px;font-family:"Orbitron",sans-serif;font-weight:700;font-size:22px;color:#3B2A1A}' +
                    '.ddtut-caption{margin:0;min-height:44px;font-size:14.5px;font-weight:600;color:#5a4330;line-height:1.45; display: none;}' +
                    '.ddtut-caption.fade{animation:ddtutFade .35s ease}' +
                    '@keyframes ddtutFade{from{opacity:0;transform:translateY(4px)}to{opacity:1;transform:none}}' +
                    '.ddtut-stage{position:relative}' +
                    '.ddtut-bank{display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin-bottom:14px}' +
                    '.ddtut-bank-slot{height:52px;border-radius:12px;border:2px dashed rgba(59,42,26,.18)}' +
                    '.ddtut-board{display:grid;grid-template-columns:repeat(3,1fr);gap:10px;background:#fffaf0;border:2px solid rgba(59,42,26,.12);border-radius:16px;padding:12px}' +
                    '.ddtut-target{border:2px dashed #8a5a33;border-radius:12px;padding:8px;text-align:center}' +
                    '.ddtut-target-label{font-size:12.5px;font-weight:700;color:#3B2A1A;margin-bottom:6px}' +
                    '.ddtut-slot{height:52px;border:2px dashed #8a5a33;border-radius:10px;display:flex;align-items:center;justify-content:center;transition:background .2s,border-color .2s}' +
                    '.ddtut-slot span{font-size:12px;font-style:italic;color:#a08a6d}' +
                    '.ddtut-bank-slot{transition:background .2s,border-color .2s}.ddtut-bank-slot.hover{background:rgba(219,160,95,.25);border-color:#3B2A1A}' +
                    '.ddtut-slot.hover{background:rgba(219,160,95,.25);border-color:#3B2A1A}' +
                    '.ddtut-slot.filled span{visibility:hidden}' +
                    '.ddtut-card{position:absolute;left:0;top:0;display:flex;align-items:center;gap:8px;padding:0 10px;background:#dba05f;border:2.5px solid #3B2A1A;border-radius:12px;box-shadow:0 4px 0 #a06b31;z-index:2;' +
                    'transition:left .75s cubic-bezier(.45,.05,.25,1),top .75s cubic-bezier(.45,.05,.25,1),width .75s,height .75s,box-shadow .2s,scale .2s}' +
                    '.ddtut-card.lifted{z-index:5;scale:1.05;box-shadow:0 10px 0 #a06b31,0 16px 26px rgba(0,0,0,.3)}' +
                    '.ddtut-card.placed{background:#c9e7c1;box-shadow:0 3px 0 #6fa865}' +
                    '.ddtut-card-icon{width:30px;height:30px;flex-shrink:0;border:2px dashed #3B2A1A;border-radius:8px;display:flex;align-items:center;justify-content:center;color:#3B2A1A;font-size:13px}' +
                    '.ddtut-card-label{font-size:13px;font-weight:700;color:#3B2A1A;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}' +
                    '.ddtut-hand{position:absolute;left:0;top:0;z-index:10;font-size:34px;color:#fff;pointer-events:none;transform:translate(-30%,-10%);filter:drop-shadow(1.5px 0 0 #3B2A1A) drop-shadow(-1.5px 0 0 #3B2A1A) drop-shadow(0 1.5px 0 #3B2A1A) drop-shadow(0 -1.5px 0 #3B2A1A) drop-shadow(0 6px 8px rgba(0,0,0,.35));transition-property:left,top,transform;transition-timing-function:cubic-bezier(.45,.05,.25,1)}' +
                    '.ddtut-hand.press{transform:translate(-30%,-10%) scale(.82)}' +
                    '.ddtut-hand::after{content:"";position:absolute;left:4px;top:-2px;width:18px;height:18px;border-radius:50%;border:3px solid rgba(255,255,255,.9);opacity:0}' +
                    '.ddtut-hand.press::after{animation:ddtutRipple .5s ease-out}' +
                    '@keyframes ddtutRipple{from{opacity:1;transform:scale(.4)}to{opacity:0;transform:scale(1.8)}}' +
                    '.ddtut-demo-actions{display:flex;justify-content:flex-end;margin-top:14px}' +
                    '.ddtut-next{display:inline-flex;align-items:center;gap:6px;background:#cdbfa3;border:2.5px solid #3B2A1A;color:#3B2A1A;font-weight:800;font-size:13.5px;padding:7px 18px;border-radius:12px;box-shadow:0 4px 0 #a08a6d;opacity:.6;transition:transform .12s,box-shadow .12s,background .2s,opacity .2s}' +
                    '.ddtut-next.unlocked{background:#dba05f;box-shadow:0 4px 0 #a06b31;opacity:1}' +
                    '.ddtut-next.pressed{transform:translateY(3px);box-shadow:0 1px 0 #a06b31}' +
                    '.ddtut-dots{display:flex;justify-content:center;gap:6px;margin:16px 0 4px}' +
                    '.ddtut-dots span{width:8px;height:8px;border-radius:50%;background:#d6c7a4;transition:width .2s,background .2s}' +
                    '.ddtut-dots span.on{width:22px;border-radius:6px;background:#3B2A1A}' +
                    '.ddtut-foot{display:flex;margin-top:12px}' +
                    '.ddtut-btn{display:flex;justify-content:center;width:100%;align-items:center;gap:8px;font-weight:800;font-size:14.5px;border-radius:14px;padding:10px 20px;cursor:pointer;border:2.5px solid #3B2A1A;background:#dba05f;color:#3B2A1A;box-shadow:0 4px 0 #a06b31;margin-top:.8rem;transition:transform .12s,box-shadow .12s}' +
                    '.ddtut-btn:active{transform:translateY(3px);box-shadow:0 1px 0 #a06b31}' +
                    '@media (max-width:520px){.ddtut-card-icon{display:none}.ddtut-card-label{font-size:12px}.ddtut-target-label{font-size:11px}.ddtut-head h3{font-size:18px}}';
                document.head.appendChild(css);
            }
        })();
    </script>
    <!-- "How to play" hand tutorial for Connect the Dots (inline; must stay AFTER lessons.js) -->
    <script>
        /* =========================================================
           CONNECT THE DOTS — "how to play" hand tutorial
           ---------------------------------------------------------
           When the student taps "Start the Activity", the Connect the
           Dots page opens and a "How to play" box pops up ON it: a hand
           drags a line from a pin to the matching note, connects the
           rest, taps a note to undo a line, then taps Ready.
           The box closes ONLY with "Continue" (it comes back after a
           reload until Continue is clicked). Sample notes only.
        ========================================================= */
        (function () {
            if (typeof window.openConnectPairsStage !== 'function') return;

            var realOpenConnectPairsStage = window.openConnectPairsStage;
            var runId = 0;

            // Sample notes used only in the demo
            var LEFT = ['Keyboard', 'Monitor', 'Printer'];
            var RIGHT = ['Shows pictures on the screen', 'Prints on paper', 'Types letters and numbers']; // shuffled
            var MATCH = { 0: 2, 1: 0, 2: 1 }; // left index -> right index

            /* ---------- open the game page first, then show the box ON it ---------- */
            window.openConnectPairsStage = function (gameTitle) {
                var lessonId = (typeof LESSON_DATA !== 'undefined' && LESSON_DATA.lessonId) ? LESSON_DATA.lessonId : '';
                var reopening = lessonId && sessionStorage.getItem('connectpairs_open_lesson_' + lessonId) === gameTitle;
                var pendingKey = 'cp_tut_pending_' + lessonId + '_' + gameTitle;
                var pending = sessionStorage.getItem(pendingKey) === '1';

                var result = realOpenConnectPairsStage.apply(this, arguments);

                var state = (typeof CP_STAGE !== 'undefined') ? CP_STAGE[gameTitle] : null;
                // New start -> show the box. Reload -> show again only if Continue was never clicked.
                if ((!reopening || pending) && !(state && (state.locked || state.justCompleted))) {
                    sessionStorage.setItem(pendingKey, '1');
                    setTimeout(function () {
                        var ov = document.getElementById('cpOverlay');
                        if (ov && ov.classList.contains('open')) {
                            showCpTutorial(function () { sessionStorage.removeItem(pendingKey); });
                        }
                    }, 450);
                }
                return result;
            };

            // Leaving the game with the back arrow also closes the box
            if (typeof window.closeConnectPairsStage === 'function') {
                var realCloseConnectPairsStage = window.closeConnectPairsStage;
                window.closeConnectPairsStage = function () {
                    runId++;
                    var t = document.getElementById('cpTut');
                    if (t) t.remove();
                    return realCloseConnectPairsStage.apply(this, arguments);
                };
            }

            /* ---------- the box ---------- */
            function showCpTutorial(onContinue) {
                injectCpStyles();
                var old = document.getElementById('cpTut');
                if (old) old.remove();

                function note(text, side, i) {
                    var pin = '<span class="cptut-pin" data-side="' + side + '" data-i="' + i + '"></span>';
                    var label = '<span class="cptut-text">' + text + '</span>';
                    return '<div class="cptut-note" data-side="' + side + '" data-i="' + i + '">' +
                        (side === 'left' ? label + pin : pin + label) + '</div>';
                }

                var wrap = document.createElement('div');
                wrap.id = 'cpTut';
                wrap.className = 'cptut-overlay';
                wrap.innerHTML =
                    '<div class="tutbot" aria-live="polite">' +
                    '  <div class="tutbot-bubble"><strong>BonBon</strong><p class="tutbot-text" id="cpTutCaption">Hi! Watch my hand — I\'ll show you how to play.</p></div>' +
                    '  <img class="tutbot-img" src="' + TUTBOT_IMG + '" alt="BonBon">' +
                    '</div>' +
                    '<div class="cptut-box" role="dialog" aria-modal="true" aria-labelledby="cpTutTitle">' +
                    '  <div class="cptut-head">' +
                    '    <span class="cptut-chip"><i class="fa fa-hand-pointer"></i> How to play</span>' +
                    '    <h3 id="cpTutTitle">Connect the Dots</h3>' +
                    '  </div>' +
                    '  <div class="cptut-stage" id="cpTutStage">' +
                    '    <svg class="cptut-svg" id="cpTutSvg"></svg>' +
                    '    <div class="cptut-col">' + LEFT.map(function (t, i) { return note(t, 'left', i); }).join('') + '</div>' +
                    '    <div class="cptut-col">' + RIGHT.map(function (t, i) { return note(t, 'right', i); }).join('') + '</div>' +
                    '    <div class="cptut-hand" id="cpTutHand"><i class="fa fa-hand-pointer"></i></div>' +
                    '  </div>' +
                    '  <div class="cptut-demo-actions">' +
                    '    <span class="cptut-ready" id="cpTutReady">Ready <i class="fa fa-check"></i></span>' +
                    '  </div>' +
                    '  <div class="cptut-dots" id="cpTutDots"><span></span><span></span><span></span><span></span></div>' +
                    '  <div class="cptut-foot">' +
                    '    <button type="button" class="cptut-btn" id="cpTutContinue">Continue <i class="fa fa-arrow-right"></i></button>' +
                    '  </div>' +
                    '</div>';
                document.body.appendChild(wrap);

                var prevOverflow = document.body.style.overflow;
                document.body.style.overflow = 'hidden';
                requestAnimationFrame(function () { wrap.classList.add('show'); });

                // Closes ONLY with Continue (outside clicks / Esc do nothing)
                document.getElementById('cpTutContinue').addEventListener('click', function () {
                    runId++;
                    wrap.classList.remove('show');
                    setTimeout(function () {
                        wrap.remove();
                        document.body.style.overflow = prevOverflow;
                        onContinue();
                    }, 200);
                });

                setTimeout(function () { document.getElementById('cpTutContinue').focus(); }, 50);
                setTimeout(playCpDemo, 60);
            }

            /* ---------- the animation ---------- */
            function playCpDemo() {
                var myRun = ++runId;
                var stage = document.getElementById('cpTutStage');
                var svg = document.getElementById('cpTutSvg');
                var hand = document.getElementById('cpTutHand');
                var caption = document.getElementById('cpTutCaption');
                var readyBtn = document.getElementById('cpTutReady');
                if (!stage || !svg || !hand) return;

                var handPos = { x: stage.clientWidth - 20, y: stage.clientHeight + 30 };
                var lines = {}; // left index -> <line>

                function pinPos(side, i) {
                    var pin = stage.querySelector('.cptut-pin[data-side="' + side + '"][data-i="' + i + '"]');
                    var s = stage.getBoundingClientRect();
                    var r = pin.getBoundingClientRect();
                    return { x: r.left - s.left + r.width / 2, y: r.top - s.top + r.height / 2 };
                }
                function noteEl(side, i) {
                    return stage.querySelector('.cptut-note[data-side="' + side + '"][data-i="' + i + '"]');
                }
                function setHand(p) {
                    handPos = { x: p.x, y: p.y };
                    hand.style.left = p.x + 'px';
                    hand.style.top = p.y + 'px';
                }
                function wait(ms) {
                    return new Promise(function (res, rej) {
                        setTimeout(function () { myRun === runId ? res() : rej('stopped'); }, ms);
                    });
                }
                // smooth move of the hand (and anything following it) with requestAnimationFrame
                function glide(to, ms, onStep) {
                    var from = { x: handPos.x, y: handPos.y };
                    var start = null;
                    return new Promise(function (res, rej) {
                        function frame(t) {
                            if (myRun !== runId) { rej('stopped'); return; }
                            if (start === null) start = t;
                            var k = Math.min(1, (t - start) / ms);
                            var e = k < .5 ? 2 * k * k : 1 - Math.pow(-2 * k + 2, 2) / 2; // ease in-out
                            var p = { x: from.x + (to.x - from.x) * e, y: from.y + (to.y - from.y) * e };
                            setHand(p);
                            if (onStep) onStep(p);
                            if (k < 1) requestAnimationFrame(frame); else res();
                        }
                        requestAnimationFrame(frame);
                    });
                }
                function say(text, step) {
                    caption.classList.remove('fade');
                    void caption.offsetWidth;
                    caption.textContent = text;
                    caption.classList.add('fade');
                    document.querySelectorAll('#cpTutDots span').forEach(function (d, i) { d.classList.toggle('on', i === step); });
                }
                function press(on) { hand.classList.toggle('press', on); }
                function makeLine(a, dashed) {
                    var l = document.createElementNS('http://www.w3.org/2000/svg', 'line');
                    l.setAttribute('x1', a.x); l.setAttribute('y1', a.y);
                    l.setAttribute('x2', a.x); l.setAttribute('y2', a.y);
                    l.setAttribute('stroke', '#6b4423');
                    l.setAttribute('stroke-linecap', 'round');
                    l.setAttribute('stroke-width', dashed ? '3' : '4');
                    if (dashed) l.setAttribute('stroke-dasharray', '6 5');
                    svg.appendChild(l);
                    return l;
                }
                function resetAll() {
                    svg.innerHTML = '';
                    lines = {};
                    stage.querySelectorAll('.cptut-note').forEach(function (n) { n.classList.remove('linked', 'tapped'); });
                    stage.querySelectorAll('.cptut-pin').forEach(function (n) { n.classList.remove('active'); });
                    readyBtn.classList.remove('pressed', 'unlocked', 'done');
                }

                async function connect(li, speed) {
                    var ri = MATCH[li];
                    var a = pinPos('left', li);
                    var b = pinPos('right', ri);
                    await glide({ x: a.x + 4, y: a.y + 8 }, speed || 800);
                    await wait(100);
                    press(true);
                    stage.querySelector('.cptut-pin[data-side="left"][data-i="' + li + '"]').classList.add('active');
                    var line = makeLine(a, true);
                    await wait(200);
                    await glide({ x: b.x + 4, y: b.y + 8 }, 900, function (p) {
                        line.setAttribute('x2', p.x - 4);
                        line.setAttribute('y2', p.y - 8);
                    });
                    press(false);
                    // snap: solid line from pin to pin
                    line.setAttribute('x2', b.x); line.setAttribute('y2', b.y);
                    line.removeAttribute('stroke-dasharray');
                    line.setAttribute('stroke-width', '4');
                    stage.querySelector('.cptut-pin[data-side="right"][data-i="' + ri + '"]').classList.add('active');
                    noteEl('left', li).classList.add('linked');
                    noteEl('right', ri).classList.add('linked');
                    lines[li] = line;
                    await wait(300);
                }

                function readyPos() {
                    var s = stage.getBoundingClientRect();
                    var r = readyBtn.getBoundingClientRect();
                    return { x: r.left - s.left + r.width / 2, y: r.top - s.top + r.height / 2 + 6 };
                }

                setHand(handPos);
                hand.classList.remove('press');

                (async function () {
                    try {
                        while (true) {
                            resetAll();
                            await wait(500);

                            /* STEP 1 */
                            say('1. Press a pin and drag a line to the pin of its matching note.', 0);
                            await connect(0, 900);
                            await wait(500);

                            /* STEP 2 */
                            say('2. Connect every note the same way.', 1);
                            await connect(1, 700);
                            await connect(2, 700);
                            readyBtn.classList.add('unlocked');
                            await wait(500);

                            /* STEP 3 — undo */
                            say('3. Made a mistake? Tap a linked note to remove its line, then draw it again.', 2);
                            var n = noteEl('left', 2);
                            var nr = n.getBoundingClientRect(), s = stage.getBoundingClientRect();
                            await glide({ x: nr.left - s.left + 50, y: nr.top - s.top + nr.height / 2 + 6 }, 800);
                            press(true);
                            n.classList.add('tapped');
                            await wait(200);
                            press(false);
                            n.classList.remove('tapped');
                            if (lines[2]) { lines[2].remove(); delete lines[2]; }
                            n.classList.remove('linked');
                            noteEl('right', MATCH[2]).classList.remove('linked');
                            stage.querySelector('.cptut-pin[data-side="left"][data-i="2"]').classList.remove('active');
                            stage.querySelector('.cptut-pin[data-side="right"][data-i="' + MATCH[2] + '"]').classList.remove('active');
                            readyBtn.classList.remove('unlocked');
                            await wait(700);
                            await connect(2, 600);
                            readyBtn.classList.add('unlocked');
                            await wait(400);

                            /* STEP 4 — Ready */
                            say('4. When all lines are done, tap Ready — then Finish to submit.', 3);
                            await glide(readyPos(), 800);
                            press(true);
                            readyBtn.classList.add('pressed');
                            await wait(220);
                            press(false);
                            readyBtn.classList.remove('pressed');
                            readyBtn.classList.add('done');
                            await wait(1600);

                            say('Your turn! Tap Continue to start.', 4);
                            await glide({ x: stage.clientWidth - 20, y: stage.clientHeight + 30 }, 700);
                            await wait(2200);
                        }
                    } catch (e) { /* stopped */ }
                })();
            }

            /* ---------- styles ---------- */
            function injectCpStyles() {
                if (document.getElementById('cpTutStyles')) return;
                var css = document.createElement('style');
                css.id = 'cpTutStyles';
                css.textContent =
                    '.cptut-overlay{position:fixed;inset:0;z-index:100000;background:rgba(10,14,40,.6);backdrop-filter:blur(2px);display:flex;align-items:center;justify-content:center;padding:16px;opacity:0;transition:opacity .2s ease}' +
                    '.cptut-overlay.show{opacity:1}' +
                    '.cptut-box{width:100%;max-width:600px;background:#f7f0dc;border:3px solid #3B2A1A;border-radius:22px;box-shadow:0 8px 0 #a06b31,0 24px 60px rgba(0,0,0,.45);padding:22px 22px 18px;transform:translateY(12px) scale(.97);transition:transform .25s cubic-bezier(.2,.8,.2,1);max-height:calc(100vh - 32px);overflow:auto}' +
                    '.cptut-overlay.show .cptut-box{transform:none}' +
                    '.cptut-box *{box-sizing:border-box}' +
                    '.cptut-head{text-align:center;margin-bottom:14px}' +
                    '.cptut-chip{display:inline-flex;align-items:center;gap:6px;background:#dba05f;border:2px solid #3B2A1A;color:#3B2A1A;font-size:12px;font-weight:800;letter-spacing:.5px;text-transform:uppercase;padding:4px 12px;border-radius:30px}' +
                    '.cptut-head h3{margin:10px 0 4px;font-family:"Orbitron",sans-serif;font-weight:700;font-size:22px;color:#3B2A1A}' +
                    '.cptut-caption{margin:0;min-height:44px;font-size:14.5px;font-weight:600;color:#5a4330;line-height:1.45; display: none;}' +
                    '.cptut-caption.fade{animation:cptutFade .35s ease}' +
                    '@keyframes cptutFade{from{opacity:0;transform:translateY(4px)}to{opacity:1;transform:none}}' +
                    '.cptut-stage{position:relative;display:grid;grid-template-columns:1fr 1fr;gap:56px;background:#fffaf0;border:2px solid rgba(59,42,26,.12);border-radius:16px;padding:14px}' +
                    '.cptut-svg{position:absolute;inset:0;width:100%;height:100%;z-index:1;pointer-events:none;overflow:visible}' +
                    '.cptut-col{display:flex;flex-direction:column;gap:10px}' +
                    '.cptut-note{display:flex;align-items:center;gap:10px;height:52px;padding:0 12px;background:#dba05f;border:2.5px solid #3B2A1A;border-radius:12px;box-shadow:0 4px 0 #a06b31;transition:background .2s,box-shadow .2s,transform .12s}' +
                    '.cptut-note[data-side="left"]{justify-content:space-between}' +
                    '.cptut-note.linked{background:#c9e7c1;box-shadow:0 4px 0 #6fa865}' +
                    '.cptut-note.tapped{transform:translateY(3px);box-shadow:0 1px 0 #a06b31}' +
                    '.cptut-text{font-size:12.5px;font-weight:700;color:#3B2A1A;line-height:1.25}' +
                    '.cptut-pin{position:relative;z-index:2;flex-shrink:0;width:22px;height:22px;border-radius:50%;background:#fff6e5;border:2.5px dashed #3B2A1A;transition:background .2s,border-style .2s}' +
                    '.cptut-pin.active{background:#6b4423;border-style:solid}' +
                    '.cptut-hand{position:absolute;left:0;top:0;z-index:10;font-size:34px;color:#fff;pointer-events:none;transform:translate(-30%,-10%);filter:drop-shadow(1.5px 0 0 #3B2A1A) drop-shadow(-1.5px 0 0 #3B2A1A) drop-shadow(0 1.5px 0 #3B2A1A) drop-shadow(0 -1.5px 0 #3B2A1A) drop-shadow(0 6px 8px rgba(0,0,0,.35));transition:transform .15s}' +
                    '.cptut-hand.press{transform:translate(-30%,-10%) scale(.82)}' +
                    '.cptut-hand::after{content:"";position:absolute;left:4px;top:-2px;width:18px;height:18px;border-radius:50%;border:3px solid rgba(255,255,255,.9);opacity:0}' +
                    '.cptut-hand.press::after{animation:cptutRipple .5s ease-out}' +
                    '@keyframes cptutRipple{from{opacity:1;transform:scale(.4)}to{opacity:0;transform:scale(1.8)}}' +
                    '.cptut-demo-actions{display:flex;justify-content:flex-end;margin-top:14px}' +
                    '.cptut-ready{display:inline-flex;align-items:center;gap:6px;background:#cdbfa3;border:2.5px solid #3B2A1A;color:#3B2A1A;font-weight:800;font-size:13.5px;padding:7px 18px;border-radius:12px;box-shadow:0 4px 0 #a08a6d;opacity:.6;transition:transform .12s,box-shadow .12s,background .2s,opacity .2s}' +
                    '.cptut-ready.unlocked{background:#dba05f;box-shadow:0 4px 0 #a06b31;opacity:1}' +
                    '.cptut-ready.pressed{transform:translateY(3px);box-shadow:0 1px 0 #a06b31}' +
                    '.cptut-ready.done{background:#8fd18a}' +
                    '.cptut-dots{display:flex;justify-content:center;gap:6px;margin:16px 0 4px}' +
                    '.cptut-dots span{width:8px;height:8px;border-radius:50%;background:#d6c7a4;transition:width .2s,background .2s}' +
                    '.cptut-dots span.on{width:22px;border-radius:6px;background:#3B2A1A}' +
                    '.cptut-foot{display:flex;margin-top:12px}' +
                    '.cptut-btn{display:flex;justify-content:center;width:100%;align-items:center;gap:8px;font-weight:800;font-size:14.5px;border-radius:14px;padding:10px 20px;cursor:pointer;border:2.5px solid #3B2A1A;background:#dba05f;color:#3B2A1A;box-shadow:0 4px 0 #a06b31;margin-top:.8rem;transition:transform .12s,box-shadow .12s}' +
                    '.cptut-btn:active{transform:translateY(3px);box-shadow:0 1px 0 #a06b31}' +
                    '@media (max-width:520px){.cptut-stage{gap:34px;padding:10px}.cptut-text{font-size:11px}.cptut-note{height:56px;padding:0 8px}.cptut-head h3{font-size:18px}}';
                document.head.appendChild(css);
            }
        })();
    </script>
    <script defer src="../bootstrap_folder/js/bootstrap.bundle.min.js"></script>

    <!-- TIME LIMIT for Quiz / Drag & Drop / Arrange the Steps / Connect the Dots
     (must stay AFTER lessons.js + tutorials and BEFORE the "Are you sure?" script) -->
    <style>
        .time-limit-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin-top: 10px;
            font-size: 12px;
            font-weight: 700;
            padding: 4px 12px;
            border-radius: 99px;
            color: #a35a00;
            background: rgba(255, 170, 0, .12);
            border: 1px solid rgba(255, 170, 0, .35);
        }

        .gtimer {
            position: fixed;
            top: 18px;
            left: 50%;
            transform: translateX(-50%);
            z-index: 99999;
            display: none;
            align-items: center;
            gap: 9px;
            padding: 9px 20px;
            border-radius: 14px;
            background: #dba05f;
            border: 2.5px solid #3B2A1A;
            color: #3B2A1A;
            box-shadow: 0 4px 0 #a06b31, 0 6px 12px rgba(0, 0, 0, .25);
            font-family: "Orbitron", sans-serif;
            font-weight: 800;
            font-size: 17px;
            letter-spacing: .06em;
        }

        .gtimer.show {
            display: inline-flex;
        }

        .gtimer.warn {
            background: #ffc46b;
        }

        .gtimer.danger {
            background: #ff9b8f;
            color: #5a1111;
            box-shadow: 0 4px 0 #c0392b, 0 6px 12px rgba(0, 0, 0, .25);
            animation: gtPulse 1s ease-in-out infinite;
        }

        @keyframes gtPulse {
            50% {
                transform: translateX(-50%) scale(1.08);
            }
        }

        .gt-timesup {
            position: fixed;
            inset: 0;
            z-index: 100004;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(10, 14, 40, .65);
            backdrop-filter: blur(2px);
        }

        .gt-timesup-box {
            background: #f7f0dc;
            border: 3px solid #3B2A1A;
            border-radius: 22px;
            padding: 26px 34px;
            text-align: center;
            box-shadow: 0 8px 0 #a06b31, 0 24px 60px rgba(0, 0, 0, .45);
            animation: gtPop .35s cubic-bezier(.2, .8, .2, 1);
        }

        .gt-timesup-box i {
            font-size: 38px;
            color: #c0392b;
        }

        .gt-timesup-box h3 {
            margin: 10px 0 6px;
            font-family: "Orbitron", sans-serif;
            font-weight: 800;
            color: #3B2A1A;
        }

        .gt-timesup-box p {
            margin: 0;
            font-weight: 600;
            color: #5a4330;
        }

        @keyframes gtPop {
            from {
                transform: scale(.8);
                opacity: 0;
            }

            to {
                transform: none;
                opacity: 1;
            }
        }
    </style>
    <script>
        (function () {
            var KINDS = {
                quiz: { open: 'openQuizStage', close: 'closeQuizStage', submit: 'finishQuiz', results: 'renderQuizResultsUI', overlay: 'qzOverlay', tut: null, sel: null },
                dd: { open: 'openDragDropStage', close: 'closeDragDropStage', submit: 'ddSubmit', results: 'ddShowResults', overlay: 'ddOverlay', tut: 'ddTut', sel: '.dd-stage-section' },
                arr: { open: 'openArrangeStage', close: 'closeArrangeStage', submit: 'arrSubmit', results: 'arrShowResults', overlay: 'arrOverlay', tut: 'arrTut', sel: '.arr-stage-section' },
                cp: { open: 'openConnectPairsStage', close: 'closeConnectPairsStage', submit: 'cpSubmit', results: 'cpShowResults', overlay: 'cpOverlay', tut: 'cpTut', sel: '.cp-stage-section' }
            };

            // The REAL submit functions (before the "Are you sure?" pop-up wraps them)
            var realSubmit = {};
            Object.keys(KINDS).forEach(function (k) { realSubmit[k] = window[KINDS[k].submit]; });

            var active = null; // { kind, title, key, deadline, tick, firing }

            var pill = document.createElement('div');
            pill.className = 'gtimer';
            pill.innerHTML = '<i class="fa fa-clock"></i><span>00:00</span>';
            var pillText = pill.querySelector('span');

            var timesUp = document.createElement('div');
            timesUp.className = 'gt-timesup';
            timesUp.innerHTML = '<div class="gt-timesup-box"><i class="fa fa-hourglass-end"></i>' +
                '<h3>Time\'s up!</h3><p>Submitting your answers&hellip;</p></div>';

            onDomReady(function () { document.body.appendChild(pill); });

            function storeKey(kind, title) {
                var L = (typeof LESSON_DATA !== 'undefined') ? LESSON_DATA : {};
                return 'gtimer_' + (L.studentId || 0) + '_' + (L.lessonId || 0) + '_' + kind + '_' + (title || '');
            }
            function getDeadline(k) { try { return parseInt(localStorage.getItem(k), 10) || 0; } catch (e) { return 0; } }
            function setDeadline(k, v) { try { localStorage.setItem(k, String(v)); } catch (e) { } }
            function clearDeadline(k) { try { localStorage.removeItem(k); } catch (e) { } }

            function findSection(kind, title) {
                if (kind === 'quiz') return document.getElementById('section-quizzes');
                return document.querySelector(KINDS[kind].sel + '[data-game-title="' + CSS.escape(title) + '"]');
            }
            function isOpen(kind) {
                var ov = document.getElementById(KINDS[kind].overlay);
                return !!(ov && ov.classList.contains('open'));
            }
            function fmt(ms) {
                var s = Math.max(0, Math.ceil(ms / 1000)), m = Math.floor(s / 60);
                s = s % 60;
                return (m < 10 ? '0' : '') + m + ':' + (s < 10 ? '0' : '') + s;
            }

            function stopTick() {
                if (active && active.tick) clearInterval(active.tick);
                active = null;
                pill.classList.remove('show', 'warn', 'danger');
            }

            function paint() {
                if (!active) return;
                var left = active.deadline - Date.now();
                pillText.textContent = fmt(left);
                pill.classList.toggle('warn', left <= 60000 && left > 10000);
                pill.classList.toggle('danger', left <= 10000);
                if (left <= 0) timeUp();
            }

            function run(kind, title, key, deadline) {
                stopTick();
                active = { kind: kind, title: title, key: key, deadline: deadline };
                pill.classList.add('show');
                paint();
                if (active && !active.firing) active.tick = setInterval(paint, 250);
            }

            function start(kind, title) {
                var sec = findSection(kind, title);
                var mins = sec ? (parseInt(sec.dataset.duration, 10) || 0) : 0;
                if (!mins) return;                                            // no time limit set
                if (kind === 'quiz' && (!document.getElementById('qzStage') || QUIZ_JUST_COMPLETED)) return;

                var key = storeKey(kind, title);
                var saved = getDeadline(key);
                if (saved) { run(kind, title, key, saved); return; }          // already started → keep counting

                // First time: start only after the "How to play" box is closed
                var tutId = KINDS[kind].tut, checks = 0;
                (function wait() {
                    if (!isOpen(kind)) return;
                    if (tutId && (document.getElementById(tutId) || checks < 3)) {
                        checks++;
                        setTimeout(wait, 300);
                        return;
                    }
                    var d = Date.now() + mins * 60000;
                    setDeadline(key, d);
                    run(kind, title, key, d);
                })();
            }

            function timeUp() {
                var a = active;
                if (!a || a.firing) return;
                a.firing = true;
                clearInterval(a.tick);
                pillText.textContent = '00:00';

                // close anything in the way (confirm pop-up, tutorial, quiz menu)
                document.querySelectorAll('.fconf-overlay, #ddTut, #arrTut, #cpTut').forEach(function (n) { n.remove(); });
                if (typeof closeQzMenu === 'function') closeQzMenu();
                document.body.appendChild(timesUp);

                setTimeout(function () {
                    try {
                        if (a.kind === 'quiz') {
                            if (!QUIZ_JUST_COMPLETED) realSubmit.quiz();
                        } else if (a.kind === 'arr') {
                            var st = (typeof ARR_STAGE !== 'undefined') ? ARR_STAGE[a.title] : null;
                            if (st) { st.locked = true; arrApplyLockState(a.title); }
                            realSubmit.arr(a.title);
                        } else {
                            realSubmit[a.kind](a.title);
                        }
                    } catch (e) { console.error('[timer] auto-submit failed', e); }
                    setTimeout(function () { timesUp.remove(); }, 8000); // safety: never leave it stuck
                }, 1500);
            }

            Object.keys(KINDS).forEach(function (kind) {
                var cfg = KINDS[kind];

                var origOpen = window[cfg.open];
                if (typeof origOpen === 'function') {
                    window[cfg.open] = function () {
                        var r = origOpen.apply(this, arguments);
                        var title = kind === 'quiz' ? '' : arguments[0];
                        setTimeout(function () { if (isOpen(kind)) start(kind, title); }, 50);
                        return r;
                    };
                }

                // Leaving with the back arrow: stop the clock AND forget the deadline,
                // so the next start begins a fresh countdown.
                var origClose = window[cfg.close];
                if (typeof origClose === 'function') {
                    window[cfg.close] = function () {
                        var title = kind === 'quiz' ? '' : arguments[0];
                        if (!(active && active.firing)) {            // not an auto-submit
                            clearDeadline(storeKey(kind, title));
                            if (active && active.kind === kind) stopTick();
                        }
                        return origClose.apply(this, arguments);
                    };
                }

                // Results shown = finished → stop and forget the timer
                var origResults = window[cfg.results];
                if (typeof origResults === 'function') {
                    window[cfg.results] = function () {
                        var title = kind === 'quiz' ? '' : arguments[0];
                        clearDeadline(storeKey(kind, title));
                        if (active && active.kind === kind) stopTick();
                        timesUp.remove();
                        return origResults.apply(this, arguments);
                    };
                }
            });
        })();
    </script>

    <script>
        (function () {
            var isOpen = false;

            function esc(s) {
                var d = document.createElement('div');
                d.textContent = String(s == null ? '' : s);
                return d.innerHTML;
            }

            /* ---------- the pop-up ---------- */
            function askConfirm(opts, onYes) {
                if (isOpen) return;
                isOpen = true;

                var wrap = document.createElement('div');
                wrap.className = 'fconf-overlay';
                wrap.setAttribute('role', 'dialog');
                wrap.setAttribute('aria-modal', 'true');
                wrap.innerHTML =
                    '<div class="fconf-box">' +
                    '  <img class="fconf-bot" src="../images/robot-ai10.png" alt="BonBon">' +
                    '  <span class="fconf-chip"><i class="fa fa-circle-question"></i> ' + esc(opts.chip || 'Before you finish') + '</span>' +
                    '  <div class="fconf-title">Are you sure?</div>' +
                    '  <p class="fconf-msg">' + esc(opts.message) + '</p>' +
                    (opts.stat ? '<div class="fconf-stat' + (opts.warn ? ' warn' : '') + '">' + esc(opts.stat) + '</div>' : '') +
                    '  <div class="fconf-actions">' +
                    '    <button type="button" class="fconf-btn no"><i class="fa fa-arrow-left"></i> Not yet</button>' +
                    '    <button type="button" class="fconf-btn yes">Yes, submit <i class="fa fa-check"></i></button>' +
                    '  </div>' +
                    '</div>';
                document.body.appendChild(wrap);
                requestAnimationFrame(function () { wrap.classList.add('show'); });

                function close(confirmed) {
                    document.removeEventListener('keydown', onKey, true);
                    wrap.classList.remove('show');
                    setTimeout(function () {
                        wrap.remove();
                        isOpen = false;
                        if (confirmed) onYes();
                    }, 180);
                }

                function onKey(e) {
                    if (e.key === 'Escape') {
                        e.stopPropagation();
                        close(false);
                    }
                }

                document.addEventListener('keydown', onKey, true);
                wrap.querySelector('.fconf-btn.no').addEventListener('click', function () { close(false); });
                wrap.querySelector('.fconf-btn.yes').addEventListener('click', function () { close(true); });
                setTimeout(function () { wrap.querySelector('.fconf-btn.yes').focus(); }, 50);
            }

            /* ---------- put the pop-up in front of a submit function ---------- */
            function guard(fnName, buildOpts) {
                var real = window[fnName];
                if (typeof real !== 'function') return;
                window[fnName] = function () {
                    var self = this, args = arguments, opts;
                    try {
                        opts = buildOpts.apply(null, args) || {};
                    } catch (e) {
                        opts = { message: 'Once you submit, you can no longer change your answers.' };
                    }
                    askConfirm(opts, function () { real.apply(self, args); });
                };
            }

            /* ---------- QUIZ ---------- */
            guard('finishQuiz', function () {
                var total = (typeof UNIFIED_QZ !== 'undefined') ? UNIFIED_QZ.total : 0;
                var answered = (typeof UNIFIED_QZ !== 'undefined') ? Object.keys(UNIFIED_QZ.ans).length : 0;
                var missing = total - answered;
                return {
                    chip: 'Quiz',
                    message: missing > 0
                        ? 'You still have unanswered questions. Unanswered questions will be marked wrong. Submit anyway?'
                        : 'Once you submit the quiz, you can no longer change your answers.',
                    stat: answered + ' of ' + total + ' answered',
                    warn: missing > 0
                };
            });

            /* ---------- DRAG & DROP ---------- */
            guard('ddSubmit', function (title) {
                var s = (typeof DD_STAGE !== 'undefined') ? DD_STAGE[title] : null;
                var total = s ? s.items.length : 0;
                var placed = s ? Object.keys(s.answers).length : 0;
                return {
                    chip: 'Drag & Drop',
                    message: 'Did you double-check where you put every card? Once you submit, you can no longer move them.',
                    stat: placed + ' of ' + total + ' items placed',
                    warn: placed < total
                };
            });

            /* ---------- ARRANGE THE STEPS ---------- */
            guard('arrSubmit', function (title) {
                var s = (typeof ARR_STAGE !== 'undefined') ? ARR_STAGE[title] : null;
                var total = s ? s.order.length : 0;
                return {
                    chip: 'Arrange the Steps',
                    message: 'Is this the correct order? Once you submit, you can no longer rearrange the steps.',
                    stat: total + ' step' + (total === 1 ? '' : 's') + ' arranged'
                };
            });

            /* ---------- CONNECT THE DOTS ---------- */
            guard('cpSubmit', function (title) {
                var s = (typeof CP_STAGE !== 'undefined') ? CP_STAGE[title] : null;
                var total = s ? s.pairs.length : 0;
                var matched = s ? Object.keys(s.answers).length : 0;
                return {
                    chip: 'Connect the Dots',
                    message: 'Are all your lines connected to the right notes? Once you submit, you can no longer change them.',
                    stat: matched + ' of ' + total + ' pairs connected',
                    warn: matched < total
                };
            });
        })();
    </script>
    <!-- Looping background music for the games (inline; must stay AFTER lessons.js and the tutorials) -->
    <script>
        /* =========================================================
           GAME BACKGROUND MUSIC
           ---------------------------------------------------------
           Plays audio_folder/game_background (mp3, or the mp4 as a
           backup) on a LOOP while any game is open:
             Drag & Drop, Arrange the Steps, Connect the Dots.
           Starts on "Start / Take the Activity", stops when the game
           is closed. A small speaker button mutes / unmutes it.
        ========================================================= */
        (function () {
            var MUSIC_MP3 = '../audio_folder/game_background.mp3';
            var MUSIC_MP4 = '../audio_folder/game_background.mp4';
            var VOLUME = 0.35;
            var GAMES = [
                { open: 'openDragDropStage', close: 'closeDragDropStage', results: 'ddShowResults', overlay: 'ddOverlay' },
                { open: 'openArrangeStage', close: 'closeArrangeStage', results: 'arrShowResults', overlay: 'arrOverlay' },
                { open: 'openConnectPairsStage', close: 'closeConnectPairsStage', results: 'cpShowResults', overlay: 'cpOverlay' }
            ];

            var audio = document.createElement('audio');
            audio.id = 'gameBgMusic';
            audio.loop = true;              // starts again from the beginning when it ends
            audio.preload = 'auto';
            audio.volume = VOLUME;
            audio.innerHTML =
                '<source src="' + MUSIC_MP3 + '" type="audio/mpeg">' +
                '<source src="' + MUSIC_MP4 + '" type="video/mp4">';
            // backup for browsers that ignore "loop"
            audio.addEventListener('ended', function () {
                audio.currentTime = 0;
                if (wantPlaying && !muted) audio.play().catch(function () { });
            });

            var wantPlaying = false;
            var muted = false;
            try { muted = localStorage.getItem('game_music_muted') === '1'; } catch (e) { }

            /* ---------- mute button ---------- */
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.id = 'gameMusicBtn';
            btn.setAttribute('aria-label', 'Mute / unmute music');
            btn.addEventListener('click', function () {
                muted = !muted;
                try { localStorage.setItem('game_music_muted', muted ? '1' : '0'); } catch (e) { }
                if (muted) audio.pause(); else tryPlay();
                paintBtn();
            });
            function paintBtn() {
                btn.innerHTML = muted
                    ? '<i class="fa fa-volume-xmark"></i>'
                    : '<i class="fa fa-volume-high"></i>';
                btn.title = muted ? 'Music off — tap to turn on' : 'Music on — tap to turn off';
                btn.classList.toggle('is-muted', muted);
            }

            var css = document.createElement('style');
            css.textContent =
                '#gameMusicBtn{position:fixed;top:18px;right:30px;z-index:99999;width:46px;height:46px;border-radius:14px;' +
                'display:none;align-items:center;justify-content:center;font-size:18px;cursor:pointer;' +
                'background:#dba05f;color:#3B2A1A;border:2.5px solid #3B2A1A;box-shadow:0 4px 0 #a06b31;transition:transform .12s,box-shadow .12s}' +
                '#gameMusicBtn.show{display:flex}' +
                '#gameMusicBtn:active{transform:translateY(3px);box-shadow:0 1px 0 #a06b31}' +
                '#gameMusicBtn.is-muted{background:#cdbfa3;box-shadow:0 4px 0 #a08a6d}';

            document.addEventListener('DOMContentLoaded', function () {
                document.head.appendChild(css);
                document.body.appendChild(audio);
                document.body.appendChild(btn);
                paintBtn();
            });

            /* ---------- play / stop ---------- */
            function tryPlay() {
                if (muted || !wantPlaying) return;
                var p = audio.play();
                if (p && p.catch) {
                    p.catch(function () {
                        // Browser blocked it (e.g. game re-opened after a page reload).
                        // Start on the student's first tap / key press instead.
                        var resume = function () {
                            document.removeEventListener('pointerdown', resume, true);
                            document.removeEventListener('keydown', resume, true);
                            if (wantPlaying && !muted) audio.play().catch(function () { });
                        };
                        document.addEventListener('pointerdown', resume, true);
                        document.addEventListener('keydown', resume, true);
                    });
                }
            }

            function startMusic() {
                if (!wantPlaying) audio.currentTime = 0; // new game -> from the start
                wantPlaying = true;
                btn.classList.add('show');
                tryPlay();
            }

            function stopMusic() {
                wantPlaying = false;
                audio.pause();
                audio.currentTime = 0;
                btn.classList.remove('show');
            }

            function anyGameOpen() {
                return GAMES.some(function (g) {
                    var ov = document.getElementById(g.overlay);
                    return ov && ov.classList.contains('open');
                });
            }

            /* ---------- hook into the three games ---------- */
            GAMES.forEach(function (g) {
                var realOpen = window[g.open];
                var realClose = window[g.close];

                if (typeof realOpen === 'function') {
                    window[g.open] = function () {
                        var r = realOpen.apply(this, arguments);
                        var ov = document.getElementById(g.overlay);
                        if (ov && ov.classList.contains('open')) startMusic();
                        return r;
                    };
                }
                // Results screen (after Finish) -> music OFF and speaker button hidden
                var realResults = window[g.results];
                if (typeof realResults === 'function') {
                    window[g.results] = function () {
                        stopMusic();
                        return realResults.apply(this, arguments);
                    };
                }

                if (typeof realClose === 'function') {
                    window[g.close] = function () {
                        var r = realClose.apply(this, arguments);
                        // the game fades out first; stop once no game is open anymore
                        setTimeout(function () { if (!anyGameOpen()) stopMusic(); }, 350);
                        return r;
                    };
                }
            });

            // Pause while the browser tab is hidden, continue when back
            document.addEventListener('visibilitychange', function () {
                if (document.hidden) audio.pause();
                else tryPlay();
            });
        })();
    </script>

    <script>
        (function () {
            var PAGES = [];
            var cur = -1;
            var main, pgPrev, pgNext, pgCount, lessonPrev, lessonNext;

            function resetScroll() {
                var lm = document.querySelector('.lessons-main');
                if (lm) lm.scrollTop = 0;
                if (main) main.scrollTop = 0;
                window.scrollTo(0, 0);
                document.documentElement.scrollTop = 0;
                document.body.scrollTop = 0;
            }

            var sideToggle = document.getElementById('lsSideToggle');
            if (sideToggle) sideToggle.addEventListener('change', function () {
                if (!sideToggle.checked) resetScroll();
            });

            function storeKey() {
                var id = (typeof LESSON_DATA !== 'undefined' && LESSON_DATA.lessonId) ? LESSON_DATA.lessonId : 0;
                return 'ls_part_lesson_' + id;
            }

            // The .ls-page that holds an anchor id (the anchor can be the page itself or inside it)
            function pageOf(anchor) {
                var el = anchor ? document.getElementById(anchor) : null;
                if (!el) return null;
                return el.classList.contains('ls-page') ? el : el.closest('.ls-page');
            }

            function sideLinks() {
                return Array.prototype.slice.call(
                    document.querySelectorAll('.ls-lesson.is-active a.ls-part[data-anchor]')
                );
            }

            // Name used in the address bar (#...) so a reload comes back to the same part
            function anchorFor(page) {
                var link = sideLinks().filter(function (a) { return pageOf(a.dataset.anchor) === page; })[0];
                return link ? link.dataset.anchor : (page.id || '');
            }

            // Stop a YouTube video when its part is hidden
            function stopVideos(page) {
                if (!page) return;
                page.querySelectorAll('iframe').forEach(function (f) {
                    var src = f.getAttribute('src');
                    if (src) f.setAttribute('src', src);
                });
            }

            /* ---------- Part progress (saved in this browser) ----------
               A reading part (text, images, video, flashcards) counts as done
               once the student moves past it with Next / the sidebar.
               Quiz, activity and games stay done only when submitted. */
            function sid() {
                return (typeof LESSON_DATA !== 'undefined' && LESSON_DATA.studentId) ? LESSON_DATA.studentId : 0;
            }
            function viewedKey(lessonId) { return 'ls_viewed_' + sid() + '_' + lessonId; }
            function lastKey() { return 'ls_last_' + sid() + '_' + (LESSON_DATA ? LESSON_DATA.lessonId : 0); }

            function getViewed(lessonId) {
                try { return JSON.parse(localStorage.getItem(viewedKey(lessonId)) || '[]'); } catch (e) { return []; }
            }
            function addViewed(lessonId, anchor) {
                if (!anchor) return;
                var list = getViewed(lessonId);
                if (list.indexOf(anchor) === -1) {
                    list.push(anchor);
                    try { localStorage.setItem(viewedKey(lessonId), JSON.stringify(list)); } catch (e) { }
                }
            }
            function isReadingAnchor(anchor) {
                return /^block-/.test(anchor) || anchor === 'section-flashcards';
            }
            function markPageViewed(page) {
                if (!page || typeof LESSON_DATA === 'undefined') return;
                // every sidebar item that points into this part
                sideLinks().forEach(function (a) {
                    if (pageOf(a.dataset.anchor) === page && isReadingAnchor(a.dataset.anchor)) {
                        addViewed(LESSON_DATA.lessonId, a.dataset.anchor);
                    }
                });
            }

            // Repaint dots + "x/y done" for every lesson in the sidebar
            function refreshSidebarProgress() {
                document.querySelectorAll('.ls-side .ls-lesson').forEach(function (det) {
                    var links = Array.prototype.slice.call(det.querySelectorAll('a.ls-part:not(.ls-part-open)'));
                    if (!links.length) return;

                    var lessonId = null;
                    if (det.classList.contains('is-active')) {
                        lessonId = LESSON_DATA.lessonId;
                    } else {
                        var m = (links[0].getAttribute('href') || '').match(/[?&]lesson=(\d+)/);
                        if (m) lessonId = parseInt(m[1], 10);
                    }
                    if (!lessonId) return;
                    var viewed = getViewed(lessonId);

                    var done = 0;
                    links.forEach(function (a) {
                        var anchor = a.dataset.anchor || (a.getAttribute('href') || '').split('#')[1] || '';
                        var dot = a.querySelector('.ls-part-status');
                        if (!dot) return;
                        if (isReadingAnchor(anchor) && viewed.indexOf(anchor) !== -1) {
                            dot.classList.add('done');
                            dot.classList.remove('current');
                        }
                        if (dot.classList.contains('done')) done++;
                    });

                    var meta = det.querySelector('.ls-lesson-meta');
                    if (meta) {
                        var pct = Math.round(done / links.length * 100);
                        meta.innerHTML = '<span class="ls-mini-track"><span style="width:' + pct + '%"></span></span> '
                            + done + '/' + links.length + ' done';
                    }
                });
            }

            function show(i, scrollTop) {
                if (!PAGES.length) return;
                i = Math.max(0, Math.min(PAGES.length - 1, i));
                if (cur !== -1 && cur !== i) stopVideos(PAGES[cur]);
                if (cur !== -1 && i > cur) {
                    // moving forward: everything up to the part we leave is read
                    for (var k = 0; k <= cur && k < i; k++) markPageViewed(PAGES[k]);
                    refreshSidebarProgress();
                }
                cur = i;

                PAGES.forEach(function (p, k) { p.classList.toggle('is-shown', k === i); });

                // Lesson badge + topic title only on the first part
                var titleRow = document.querySelector('.lesson-title-row');
                if (titleRow) titleRow.style.display = (i === 0) ? '' : 'none';
                var page = PAGES[i];

                // Highlight the matching item(s) in the sidebar
                sideLinks().forEach(function (a) {
                    a.classList.toggle('is-reading', pageOf(a.dataset.anchor) === page);
                });

                // Bottom buttons
                var first = (i === 0);
                var last = (i === PAGES.length - 1);
                if (pgPrev) pgPrev.style.display = first ? 'none' : '';
                if (pgNext) pgNext.style.display = last ? 'none' : '';
                if (lessonPrev) lessonPrev.style.display = first ? '' : 'none';
                if (lessonNext) lessonNext.style.display = last ? '' : 'none';
                if (pgCount) pgCount.textContent = 'Part ' + (i + 1) + ' of ' + PAGES.length;

                // Remember where we are
                try { sessionStorage.setItem(storeKey(), String(i)); } catch (e) { }
                var lastA = anchorFor(page);
                try { if (lastA) localStorage.setItem(lastKey(), lastA); } catch (e) { }
                var a = anchorFor(page);
                if (a) history.replaceState(null, '', '#' + a);

                if (scrollTop) resetScroll();
            }

            function buildNav() {
                var nav = document.querySelector('.lesson-bottom-nav');
                if (!nav) return;

                var kids = Array.prototype.slice.call(nav.children); // [Prev lesson or <span>, Next lesson / Finish]
                lessonPrev = kids[0] || null;
                lessonNext = kids[1] || null;

                pgPrev = document.createElement('button');
                pgPrev.type = 'button';
                pgPrev.className = 'ls-pg-btn ls-pg-prev';
                pgPrev.innerHTML = '<i class="fa fa-arrow-left"></i> Previous';
                pgPrev.addEventListener('click', function () { show(cur - 1, true); });

                pgNext = document.createElement('button');
                pgNext.type = 'button';
                pgNext.className = 'ls-pg-btn ls-pg-next';
                pgNext.innerHTML = 'Next <i class="fa fa-arrow-right"></i>';
                pgNext.addEventListener('click', function () { show(cur + 1, true); });

                pgCount = document.createElement('span');
                pgCount.className = 'ls-pg-count';

                var left = document.createElement('div');
                left.className = 'ls-nav-group';
                left.appendChild(pgPrev);
                if (lessonPrev) left.appendChild(lessonPrev);

                var right = document.createElement('div');
                right.className = 'ls-nav-group';
                right.appendChild(pgNext);
                if (lessonNext) right.appendChild(lessonNext);

                nav.appendChild(left);
                nav.appendChild(pgCount);
                nav.appendChild(right);
            }

            // Sidebar: clicking a part of the open lesson shows that part
            document.addEventListener('click', function (e) {
                var link = e.target.closest('.ls-side a.ls-part[data-anchor]');
                if (!link || !PAGES.length) return;
                var page = pageOf(link.dataset.anchor);
                if (!page) return;
                e.preventDefault();
                show(PAGES.indexOf(page), true);
                var t = document.getElementById('lsSideToggle');
                if (t) t.checked = false; // close the drawer on phones
            });

            document.addEventListener('DOMContentLoaded', function () {
                var wrap = document.querySelector('.lessons-content-wrap');
                if (!wrap) return;

                PAGES = Array.prototype.slice.call(wrap.querySelectorAll('.ls-page'));
                if (!PAGES.length) return;

                main = document.getElementById('lessonsShell');
                wrap.classList.add('ls-paged');
                buildNav();

                // Keep the open lesson visible in the sidebar list
                var scroller = document.getElementById('lsSideScroll');
                var active = scroller && scroller.querySelector('.ls-lesson.is-active');
                if (scroller && active) {
                    var offset = active.getBoundingClientRect().top
                        - scroller.getBoundingClientRect().top
                        + scroller.scrollTop;
                    scroller.scrollTop = Math.max(0, offset - 70);
                }

                // Only one highlighted item: the part on screen
                document.querySelectorAll('.ls-part.is-current').forEach(function (a) {
                    a.classList.remove('is-current');
                });

                // Start on: the part in the address bar → the last part viewed → the first part
                var start = 0;
                var hashPage = pageOf(decodeURIComponent((location.hash || '').slice(1)));
                if (hashPage) {
                    start = PAGES.indexOf(hashPage);
                } else {
                    // resume where the student stopped last time (kept between visits)
                    var lastPage = null;
                    try { lastPage = pageOf(localStorage.getItem(lastKey())); } catch (e) { }
                    if (lastPage) {
                        start = PAGES.indexOf(lastPage);
                    } else {
                        var saved = parseInt(sessionStorage.getItem(storeKey()), 10);
                        if (!isNaN(saved)) start = saved;
                    }
                }
                refreshSidebarProgress();
                show(start, true);

                // Chrome jumps to the #fragment after load, so reset the scroll again once it's done
                if ('scrollRestoration' in history) history.scrollRestoration = 'manual';
                window.addEventListener('load', function () {
                    resetScroll();
                    setTimeout(resetScroll, 150);
                });
            });
        })();
    </script>
    <script defer src="../bootstrap_folder/js/bootstrap.bundle.min.js"></script>
</body>


</html>