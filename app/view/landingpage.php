<?php
// ── Editable landing text (School Profile → "Landing Page Text" tab) ──
// Loaded here so the landing page controller doesn't need to change.
if (!isset($landingContent)) {
    require_once "../app/models/SuperAdmin.php";
    $landingContent = (new SuperAdmin())->getLandingContent();
}

// Accept either a plain YouTube ID or a full YouTube link.
$whyVideoId = trim($landingContent['why_video_id'] ?? '');
if (preg_match('~(?:youtu\.be/|[?&]v=|embed/|shorts/)([A-Za-z0-9_-]{11})~', $whyVideoId, $m)) {
    $whyVideoId = $m[1];
}
if ($whyVideoId === '') {
    $whyVideoId = 'ML_hMpuXTHk';
}

// Tags: comma-separated; colors follow the original pattern (cyan, cyan, purple, purple, gold, gold)
$whyTags = array_values(array_filter(array_map('trim', explode(',', $landingContent['why_tags'] ?? ''))));
$whyTagColors = ['tag-cyan', 'tag-cyan', 'tag-purple', 'tag-purple', 'tag-gold', 'tag-gold'];

// Sports & Arts tab: strands added under either of those tracks
$sportsArtsStrands = array_merge(
    $strandsByTrack['Sports Track'] ?? [],
    $strandsByTrack['Arts & Design Track'] ?? [],
    $strandsByTrack['Arts and Design Track'] ?? []
);

// ── Hide strand-based sections when no strand is switched ON ──
$academicStrands = $strandsByTrack['Academic Track'] ?? [];
$tvlStrands = $strandsByTrack['TVL Track'] ?? [];

$hasOfferedStrands = !empty($offeredStrands);
$hasTracks = !empty($academicStrands) || !empty($tvlStrands) || !empty($sportsArtsStrands);

// First tab that actually has strands (becomes the default open tab)
$firstTab = !empty($academicStrands) ? 'hardware'
    : (!empty($tvlStrands) ? 'software' : 'network');

// Compare Tracks shows only if the switch is ON and there are strands to show
$showTracks = $hasTracks && (($landingContent['compare_visible'] ?? '1') === '1');
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Landingpage</title>
    <link rel="stylesheet" href="../css_folder/landingpage.css">

    <!-- bootstrap link -->
    <link rel="stylesheet" href="../bootstrap_folder/css/bootstrap.min.css">

    <!-- font awesome cdn link -->
    <link rel="stylesheet" href="../font-awesome-icon/css/all.min.css">
</head>

<body>

    <div class="container-fluid p-0">

        <div class="offcanvas offcanvas-start lp-offcanvas" tabindex="-1" id="offcanvasExample"
            aria-labelledby="offcanvasExampleLabel">

            <div class="lp-oc-header">
                <img src="../images/logo1.png" alt="">
                <h5 id="offcanvasExampleLabel">SHS Strand</h5>
                <button type="button" class="lp-oc-close" data-bs-dismiss="offcanvas" aria-label="Close">
                    <i class="fa fa-xmark"></i>
                </button>
            </div>

            <div class="lp-oc-body">
                <div class="lp-oc-list">
                    <a href="#home" class="lp-oc-item active">
                        <span class="lp-oc-icon"><i class="fa fa-house"></i></span>
                        <span class="lp-oc-text">Home</span>
                        <i class="fa fa-chevron-right lp-oc-chevron"></i>
                    </a>
                    <a href="#about" class="lp-oc-item">
                        <span class="lp-oc-icon"><i class="fa fa-circle-info"></i></span>
                        <span class="lp-oc-text">About</span>
                        <i class="fa fa-chevron-right lp-oc-chevron"></i>
                    </a>
                    <?php if ($hasOfferedStrands): ?>
                        <a href="#features" class="lp-oc-item">
                            <span class="lp-oc-icon"><i class="fa fa-graduation-cap"></i></span>
                            <span class="lp-oc-text">Strands</span>
                            <i class="fa fa-chevron-right lp-oc-chevron"></i>
                        </a>
                    <?php endif; ?>
                    <?php if ($showTracks): ?>
                        <a href="#components" class="lp-oc-item">
                            <span class="lp-oc-icon"><i class="fa fa-route"></i></span>
                            <span class="lp-oc-text">Tracks</span>
                            <i class="fa fa-chevron-right lp-oc-chevron"></i>
                        </a>
                    <?php endif; ?>
                    <a href="#games" class="lp-oc-item">
                        <span class="lp-oc-icon"><i class="fa fa-gamepad"></i></span>
                        <span class="lp-oc-text">Games</span>
                        <i class="fa fa-chevron-right lp-oc-chevron"></i>
                    </a>
                    <a href="#how-it-works" class="lp-oc-item">
                        <span class="lp-oc-icon"><i class="fa fa-list-check"></i></span>
                        <span class="lp-oc-text">How it Works</span>
                        <i class="fa fa-chevron-right lp-oc-chevron"></i>
                    </a>
                </div>
            </div>

            <div class="lp-oc-footer">
                <a href="/learning_management/public/?url=login" class="lp-oc-login">
                    <i class="fa fa-right-to-bracket"></i> Login
                </a>
            </div>
        </div>

        <nav>
            <div class="nav-logo">
                <!-- <img src="../images/login-logo2.jpg" alt=""> -->
                <!-- <img src="../images/ilearn-logo4.png" alt=""> -->
                <!-- <div class="logo-icon">
                    <i class="fa-solid fa-lightbulb"></i>
                </div>
                <div class="logo-text">
                    <p><b>i</b>Learn</p>
                </div> -->
                <!-- <img src="../images/iLearn-7.png" alt=""> -->
                <!-- <div class="img-border"></div> -->
                <img src="../images/logo1.png" alt="">
                <h3>SHS Strand</h3>
            </div>

            <div class="nav-list">
                <ul class="m-0 p-0">
                    <!-- <li>
                        <a href="#homepage">Home</a>
                    </li> -->
                    <li>
                        <a href="#home">Home</a>
                    </li>
                    <li>
                        <a href="#about">About</a>
                    </li>
                    <?php if ($hasOfferedStrands): ?>
                        <li><a href="#features">Strands</a></li>
                    <?php endif; ?>
                    <?php if ($showTracks): ?>
                        <li><a href="#components">Tracks</a></li>
                    <?php endif; ?>
                    <li>
                        <a href="#games">Games</a>
                    </li>
                    <li>
                        <a href="#how-it-works">How it Works</a>
                    </li>
                </ul>
            </div>

            <div class="nav-acc">
                <a href="/learning_management/public/?url=login">Get Started <i class="fa fa-arrow-right"></i></a>
            </div>

            <div class="nav-menu">
                <button type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasExample"
                    aria-controls="offcanvasExample"><i class="fa fa-bars"></i></button>
            </div>
        </nav>

        <div class="main-hero" id="home">
            <div class="hero">
                <div class="hero-text">
                    <div class="hero-content">
                        <div class="hero-eyebrow">Computer System Servicing</div>
                        <h1 class="hero-title">
                            Build the Skills That <b>Power Every Computer</b>
                        </h1>
                        <p class="hero-sub">
                            In this hands-on elective, you'll assemble PCs, set up networks, configure servers, and fix
                            problems. You'll build skills you can use every day.
                        </p>
                        <div class="hero-cta-row">
                            <a href="#about" class="btn-primary">Explore CSS Electives</a>
                            <a href="#modules" class="btn-secondary">View Modules</a>
                        </div>
                    </div>

                    <div class="hero-stats">
                        <div class="stat-item">
                            <div class="stat-number">8</div>
                            <div class="stat-label">Hands-on Skills</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-number">6</div>
                            <div class="stat-label">Modules</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-number">20</div>
                            <div class="stat-label">LMS Access</div>
                        </div>
                    </div>
                </div>
                <div class="hero-img">
                    <img src="../images/5.png" alt="">
                    <img src="../images/6.png" alt="">
                    <img src="../images/7.png" alt="">

                    <div class="hero-badge hero-badge-top">
                        <div class="hero-badge-icon"><i class="fa fa-star"></i></div>
                        <div class="hero-badge-text">
                            <div class="hero-badge-title">CSS Electives</div>
                            <div class="hero-badge-sub">Build Skills, Create Opportunities</div>
                        </div>
                    </div>

                    <div class="hero-badge hero-badge-bottom">
                        <div class="hero-badge-num">Practical Skills</div>
                        <div class="hero-badge-label">for Your Future</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- FLOATING STRAND CARDS -->
        <div class="strands-float-wrap">
            <div class="strands-grid">
                <?php foreach ($relatedStrands as $rs): ?>
                    <div class="strand-card">
                        <img class="strand-card-img" src="<?= htmlspecialchars($rs['image_url']) ?>"
                            alt="<?= htmlspecialchars($rs['strand_name']) ?>">
                        <div class="strand-card-body">
                            <div class="strand-card-eyebrow"><?= htmlspecialchars($rs['category_label']) ?></div>
                            <div class="strand-card-title"><?= htmlspecialchars($rs['strand_name']) ?></div>
                            <div class="strand-card-desc"><?= htmlspecialchars($rs['related_blurb']) ?></div>
                            <!-- <a href="#" class="strand-card-btn">View Strand →</a> -->
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="strands-spacer"></div>
        </div>

        <section class="section1" id="about">

            <div class="about-parent">
                <div class="about-text reveal">
                    <div class="section-icon">
                        <?= htmlspecialchars($landingContent['why_eyebrow']) ?>
                    </div>

                    <h2><?= htmlspecialchars($landingContent['why_heading']) ?>
                        <?php if (trim($landingContent['why_heading_bold'] ?? '') !== ''): ?>
                            <b><?= htmlspecialchars($landingContent['why_heading_bold']) ?></b>
                        <?php endif; ?>
                    </h2>

                    <p><?= nl2br(htmlspecialchars($landingContent['why_paragraph_1'])) ?>
                        <?php if (trim($landingContent['why_paragraph_2'] ?? '') !== ''): ?>
                            <br> <br>
                            <?= nl2br(htmlspecialchars($landingContent['why_paragraph_2'])) ?>
                        <?php endif; ?>
                    </p>

                    <?php if (!empty($whyTags)): ?>
                        <div class="tag-row">
                            <?php foreach ($whyTags as $ti => $tag): ?>
                                <div class="tag <?= $whyTagColors[$ti % count($whyTagColors)] ?>"><?= htmlspecialchars($tag) ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <div class="inside-parent">
                        <div class="inside">
                            <div class="inside-icon">
                                <i class="fa fa-check"></i>
                            </div>
                            <span>Assemble, disassemble, and troubleshoot computer hardware</span>
                        </div>

                        <div class="inside">
                            <div class="inside-icon">
                                <i class="fa fa-check"></i>
                            </div>
                            <span>Install and configure operating systems (Windows, Linux)</span>
                        </div>

                        <div class="inside">
                            <div class="inside-icon">
                                <i class="fa fa-check"></i>
                            </div>
                            <span>Set up and manage Local Area Networks (LAN/WAN)</span>
                        </div>

                        <div class="inside">
                            <div class="inside-icon">
                                <i class="fa fa-check"></i>
                            </div>
                            <span>Perform preventive maintenance and system diagnostics</span>
                        </div>

                        <div class="inside">
                            <div class="inside-icon">
                                <i class="fa fa-check"></i>
                            </div>
                            <span>Configure peripherals, drivers, and system software</span>
                        </div>

                        <div class="inside">
                            <div class="inside-icon">
                                <i class="fa fa-check"></i>
                            </div>
                            <span>Earn your TESDA National Certificate II (NC II)</span>
                        </div>
                    </div>
                </div>

                <div class="about-image reveal reveal-delay-2">
                    <iframe src="https://www.youtube.com/embed/<?= htmlspecialchars($whyVideoId) ?>"
                        title="YouTube video player" frameborder="0"
                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                        referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>
                </div>
            </div>


        </section>

        <div class="trust">
            <span class="trust-label reveal">Recognized by</span>
            <div class="trust-logos">
                <span class="reveal reveal-delay-1">DepEd</span>
                <span class="reveal reveal-delay-2">TESDA</span>
                <span class="reveal reveal-delay-3">CHED</span>
                <span class="reveal reveal-delay-4">EdTech PH</span>
                <span class="reveal reveal-delay-1">YoungMinds Award</span>
            </div>
        </div>

        <?php if ($hasOfferedStrands): ?>
            <section class="section2" id="features">
                <div class="learn-own-parents">

                    <div class="learn-text reveal">
                        <div class="student-icon">
                            <?= htmlspecialchars($landingContent['strands_eyebrow']) ?>
                        </div>
                        <h2><?= htmlspecialchars($landingContent['strands_heading']) ?></h2>
                        <p><?= nl2br(htmlspecialchars($landingContent['strands_intro'])) ?></p>
                    </div>

                    <div class="learn-body">
                        <?php foreach ($offeredStrands as $i => $strand): ?>
                            <div class="card-features reveal reveal-delay-<?= min(4, $i + 1) ?>">
                                <div class="card-features-header">
                                    <img class="module-img" src="<?= htmlspecialchars($strand['image_url']) ?>" alt="">
                                </div>
                                <div class="card-features-body">
                                    <div class="module-id"><?= htmlspecialchars($strand['track']) ?></div>
                                    <h5><?= htmlspecialchars($strand['strand_code'] . ' - ' . $strand['strand_name']) ?></h5>
                                    <p><?= htmlspecialchars($strand['short_description']) ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </section>
        <?php endif; ?>

        <!-- <section class="section4" id="skills-training">
            <div class="skills-training-parent">
                <div class="ready-parents reveal">
                    <div class="ready-icon">
                        Training Laboratory
                    </div>
                    <h2>Hands-On CSS Skills Lab</h2>

                    <p>Students actively exploring computer hardware components during a CSS classroom session, learning
                        to
                        identify parts such as the motherboard, RAM slots, expansion cards, and peripheral connectors
                        under
                        teacher guidance.
                    </p>
                </div>

                <div class="ready-body">
                    <div class="ready-card reveal reveal-delay-1">
                        <div class="image-ready">
                            <img src="../images/preparing-css.jpg" alt="">
                        </div>
                        <div class="image-text">
                            <h5>System Unit Assembly & Disassembly</h5>

                            <p>"Students actively participating in a CSS classroom session, exploring computer hardware
                                components and learning the fundamentals of system unit identification. Under the
                                guidance
                                of their teacher, they examine each part carefully — identifying the motherboard, RAM
                                slots,
                                expansion cards, and peripheral connectors. This foundational activity builds the
                                recognition skills needed before performing actual assembly and disassembly tasks in the
                                TESDA NC II assessment."</p>
                        </div>
                    </div>

                    <div class="ready-card reveal reveal-delay-2">
                        <div class="image-text">
                            <h5>Network Cable Crimping (RJ45)</h5>

                            <p>"Students practicing hands-on network cable crimping using RJ45 connectors and crimping
                                tools
                                — a core skill required in the TESDA NC II networking competency. Working in groups,
                                they
                                carefully arrange the eight copper wires following the T568B wiring standard before
                                inserting them into the RJ45 connector and applying pressure with the crimping tool.
                                Each
                                finished cable is then tested using a LAN tester to verify that all wire pairs are
                                correctly
                                connected and the cable is ready for use in a live network setup."</p>
                        </div>
                        <div class="image-ready">
                            <img src="../images/crimping-1.jpg" alt="">
                        </div>
                    </div>

                    <div class="ready-card reveal reveal-delay-3">
                        <div class="image-ready">
                            <img src="../images/demo-3.jpg" alt="">
                        </div>
                        <div class="image-text">
                            <h5>Supervised Hardware Installation</h5>

                            <p>"A student performs system unit assembly under close teacher supervision, practicing the
                                correct installation of internal components including the power supply unit,
                                motherboard,
                                and drive connections. The activity emphasizes proper handling techniques — such as
                                grounding yourself before touching components, using the correct screwdriver, and
                                following
                                the right sequence of installation. Mastering this task is essential for passing the
                                hardware assembly portion of the TESDA CSS NC II practical examination."</p>
                        </div>
                    </div>
                </div>
            </div>
        </section> -->


        <!-- TRACKS COMPARISON -->
        <?php if ($showTracks): ?>
            <section id="components">
                <div class="components-parent">
                    <div class="components-header">
                        <div class="section-label"><?= htmlspecialchars($landingContent['compare_eyebrow']) ?></div>
                        <div class="section-title"><?= htmlspecialchars($landingContent['compare_heading']) ?></div>
                        <p class="section-desc"><?= nl2br(htmlspecialchars($landingContent['compare_intro'])) ?></p>
                    </div>

                    <div class="tab-buttons">
                        <?php if (!empty($academicStrands)): ?>
                            <button class="tab-btn <?= $firstTab === 'hardware' ? 'active' : '' ?>"
                                onclick="switchTab('hardware', this)">Academic Track</button>
                        <?php endif; ?>
                        <?php if (!empty($tvlStrands)): ?>
                            <button class="tab-btn <?= $firstTab === 'software' ? 'active' : '' ?>"
                                onclick="switchTab('software', this)">TVL Track</button>
                        <?php endif; ?>
                        <?php if (!empty($sportsArtsStrands)): ?>
                            <button class="tab-btn <?= $firstTab === 'network' ? 'active' : '' ?>"
                                onclick="switchTab('network', this)">Sports &amp; Arts Tracks</button>
                        <?php endif; ?>
                    </div>

                    <!-- ACADEMIC TAB -->
                    <div class="tab-pane <?= $firstTab === 'hardware' ? 'active' : '' ?>" id="tab-hardware">
                        <div class="parts-grid">
                            <?php if (empty($strandsByTrack['Academic Track'])): ?>
                                <p class="text-muted">No strands currently offered under this track.</p>
                            <?php else: ?>
                                <?php foreach ($strandsByTrack['Academic Track'] as $strand): ?>
                                    <div class="part-card">
                                        <img class="part-img" src="<?= htmlspecialchars($strand['image_url']) ?>"
                                            alt="<?= htmlspecialchars($strand['strand_name']) ?>">
                                        <div class="part-name"><?= htmlspecialchars($strand['strand_code']) ?></div>
                                        <div class="part-desc"><?= htmlspecialchars($strand['short_description']) ?></div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- TVL TAB -->
                    <div class="tab-pane <?= $firstTab === 'software' ? 'active' : '' ?>" id="tab-software">
                        <div class="parts-grid">
                            <?php if (empty($strandsByTrack['TVL Track'])): ?>
                                <p class="text-muted">No strands currently offered under this track.</p>
                            <?php else: ?>
                                <?php foreach ($strandsByTrack['TVL Track'] as $strand): ?>
                                    <div class="part-card">
                                        <img class="part-img" src="<?= htmlspecialchars($strand['image_url']) ?>"
                                            alt="<?= htmlspecialchars($strand['strand_name']) ?>">
                                        <div class="part-name"><?= htmlspecialchars($strand['strand_code']) ?></div>
                                        <div class="part-desc"><?= htmlspecialchars($strand['short_description']) ?></div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- SPORTS & ARTS TAB -->
                    <div class="tab-pane <?= $firstTab === 'network' ? 'active' : '' ?>" id="tab-network">
                        <div class="parts-grid">
                            <?php if (empty($sportsArtsStrands)): ?>
                                <p class="text-muted">This school doesn't currently offer strands under this track.</p>
                            <?php else: ?>
                                <?php foreach ($sportsArtsStrands as $strand): ?>
                                    <div class="part-card">
                                        <img class="part-img" src="<?= htmlspecialchars($strand['image_url']) ?>"
                                            alt="<?= htmlspecialchars($strand['strand_name']) ?>">
                                        <div class="part-name"><?= htmlspecialchars($strand['strand_code']) ?></div>
                                        <div class="part-desc"><?= htmlspecialchars($strand['short_description']) ?></div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </section>
        <?php endif; ?>

        <!-- VIDEO SECTION -->
        <div class="video">
            <div class="video-section">
                <div class="inner">
                    <div class="video-header">
                        <div class="section-label"><?= htmlspecialchars($landingContent['video_eyebrow']) ?></div>
                        <div class="section-title"><?= htmlspecialchars($landingContent['video_heading']) ?></div>
                        <p class="section-desc"><?= nl2br(htmlspecialchars($landingContent['video_intro'])) ?></p>
                    </div>

                    <div class="video-grid">
                        <div class="video-embed">
                            <iframe id="mainVideo"
                                src="https://www.youtube.com/embed/<?= htmlspecialchars($landingVideos[0]['youtube_video_id'] ?? '') ?>"
                                title="<?= htmlspecialchars($landingVideos[0]['title'] ?? 'Strands in Action') ?>"
                                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                                allowfullscreen>
                            </iframe>
                        </div>

                        <div class="video-list">
                            <?php foreach ($landingVideos as $video): ?>
                                <div class="video-thumb"
                                    onclick="changeVideo('https://www.youtube.com/embed/<?= htmlspecialchars($video['youtube_video_id']) ?>')">
                                    <img src="https://img.youtube.com/vi/<?= htmlspecialchars($video['youtube_video_id']) ?>/mqdefault.jpg"
                                        alt="<?= htmlspecialchars($video['title']) ?>">
                                    <div>
                                        <div class="video-thumb-title"><?= htmlspecialchars($video['title']) ?></div>
                                        <div class="video-thumb-meta">
                                            <?= htmlspecialchars($video['category_label']) ?>
                                            <?= $video['duration_label'] ? ' · ' . htmlspecialchars($video['duration_label']) : '' ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="section5" id="games">
            <div class="stories-parent">

                <div class="play-head reveal">
                    <div class="play-tag">Learn by Playing</div>
                    <h2>Games That Make Practice Fun</h2>
                    <p>Lessons don't stop at reading. Try four kinds of interactive activities inside the LMS and see
                        right away if you got it right.</p>
                </div>

                <div class="play-grid">

                    <article class="play-card reveal reveal-delay-1">
                        <div class="play-pv" aria-hidden="true">
                            <div class="pq-bar"></div>
                            <div class="pq-opt"></div>
                            <div class="pq-opt on"></div>
                            <div class="pq-opt"></div>
                            <div class="pq-opt"></div>
                        </div>
                        <div class="play-body">
                            <h3>Quiz</h3>
                            <p>Pick the right answer about hardware, networks, and software. You get instant feedback so
                                you can review your mistakes.</p>
                        </div>
                    </article>

                    <article class="play-card reveal reveal-delay-2">
                        <div class="play-pv" aria-hidden="true">
                            <div class="pd-chips">
                                <span class="pd-chip">RAM</span>
                                <span class="pd-chip">CPU</span>
                                <span class="pd-chip drag">SSD</span>
                            </div>
                            <div class="pd-slots">
                                <div class="pd-slot ok">Memory slot</div>
                                <div class="pd-slot ok">Socket</div>
                                <div class="pd-slot">Drop here</div>
                                <div class="pd-slot">Drop here</div>
                            </div>
                        </div>
                        <div class="play-body">
                            <h3>Drag and Drop</h3>
                            <p>Drag each part to its correct place. Build a computer on screen before you touch the real
                                parts.</p>
                        </div>
                    </article>

                    <article class="play-card reveal reveal-delay-3">
                        <div class="play-pv" aria-hidden="true">
                            <svg class="pc-dots" viewBox="0 0 200 140">
                                <g stroke="#0066c2" stroke-width="3" stroke-linecap="round">
                                    <line x1="40" y1="25" x2="160" y2="55" />
                                    <line x1="40" y1="70" x2="160" y2="25" />
                                </g>
                                <line x1="40" y1="115" x2="160" y2="105" stroke="#e8890c" stroke-width="3"
                                    stroke-dasharray="6 6" stroke-linecap="round" />
                                <g fill="#fff" stroke="#0066c2" stroke-width="3">
                                    <circle cx="40" cy="25" r="9" />
                                    <circle cx="40" cy="70" r="9" />
                                    <circle cx="40" cy="115" r="9" />
                                    <circle cx="160" cy="25" r="9" />
                                    <circle cx="160" cy="55" r="9" />
                                    <circle cx="160" cy="105" r="9" />
                                </g>
                            </svg>
                        </div>
                        <div class="play-body">
                            <h3>Connect the Dots</h3>
                            <p>Match each term, port, or cable to its meaning by drawing a line between them.</p>
                        </div>
                    </article>

                    <article class="play-card reveal reveal-delay-4">
                        <div class="play-pv" aria-hidden="true">
                            <div class="pa-row">Turn off and unplug<i></i></div>
                            <div class="pa-row lift">Open the case<i></i></div>
                            <div class="pa-row">Install the RAM<i></i></div>
                            <div class="pa-row">Close and test<i></i></div>
                        </div>
                        <div class="play-body">
                            <h3>Arrange the Steps</h3>
                            <p>Put the steps of a task in the right order, like assembling a PC or making a LAN cable,
                                until the process feels natural.</p>
                        </div>
                    </article>

                </div>
            </div>
        </div>

        <section class="section3" id="how-it-works">
            <div class="how-it-works-parent">
                <div class="create-manage-parents reveal">
                    <div class="create-text">
                        <div class="teacher-icon">
                            How it Works
                        </div>
                        <h2>Start Learning in Simple Steps</h2>

                        <p>Start your learning journey in just a few simple steps. Access lessons, complete activities,
                            and
                            develop your CSS skills through interactive learning experiences.</p>
                    </div>
                </div>
                <div class="create-body">
                    <div class="row">
                        <div class="col-lg-4 col-md-12">
                            <div class="card reveal reveal-delay-1">
                                <div class="step-icon">
                                    <i class="fa fa-user"></i>
                                </div>

                                <h5>Access Your Account</h5>

                                <p>Login your account using LRN number and access your assigned classes and learning
                                    materials. Make sure your LRN and password are correct. If you're a first-time user,
                                    your teacher will provide your login credentials before your first session.</p>
                            </div>
                        </div>
                    </div>

                    <div class="row d-flex justify-content-end">
                        <div class="col-lg-4 col-md-12 d-flex justify-content-end">
                            <div class="card reveal reveal-delay-2">
                                <div class="step-icon">
                                    <i class="fa fa-book-open"></i>
                                </div>

                                <h5>Learn Through Modules</h5>

                                <p>Study CSS lessons, tutorials, and learning resources prepared by your teachers. Each
                                    module is structured to follow the TESDA CSS NC II curriculum — covering topics like
                                    hardware installation, OS setup, and network configuration in a clear, step-by-step
                                    format.</p>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-lg-4 col-md-12">
                            <div class="card reveal reveal-delay-3">
                                <div class="step-icon">
                                    <i class="fa fa-desktop"></i>
                                </div>

                                <h5>Practice with Simulations</h5>

                                <p>Develop practical skills through interactive CSS simulations and hands-on activities.
                                    Apply what you've learned in a virtual environment — assemble PC components,
                                    configure
                                    networks, and troubleshoot system errors without needing physical equipment.
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="row d-flex justify-content-end">
                        <div class="col-lg-4 col-md-12 d-flex justify-content-end">
                            <div class="card reveal reveal-delay-4">
                                <div class="step-icon">
                                    <i class="fa fa-clipboard-check"></i>
                                </div>

                                <h5>Complete Assessments</h5>

                                <p>Take quizzes and activities to test your understanding of CSS concepts. Assessments
                                    are
                                    available after each module. You'll receive instant feedback on your answers so you
                                    can
                                    review and improve before moving on to the next topic.</p>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-lg-4 col-md-12">
                            <div class="card reveal reveal-delay-1">
                                <div class="step-icon">
                                    <i class="fa fa-line-chart"></i>
                                </div>

                                <h5>Track Your Progress</h5>

                                <p>Monitor completed modules, assessment scores, and learning achievements. Your
                                    dashboard
                                    shows a full overview of your learning journey — see which lessons you've finished,
                                    your
                                    quiz scores, and how close you are to completing the full CSS program.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <div class="section6" id="cta-section">
            <h2 class="reveal">Are You Ready To Start Your Journey?</h2>
            <p class="reveal reveal-delay-1">Begin your path to becoming a skilled Computer System Servicing
                professional. Access interactive lessons,
                hands-on activities, and assessments designed to help you build confidence and succeed in your CSS
                studies.</p>

            <a href="/learning_management/public/?url=login" class="reveal reveal-delay-2">Start Now</a>
        </div>

        <footer>
            <div class="footer-parent">
                <div class="footer-logo">
                    <!-- <img src="../images/iLearn-8.png" alt=""> -->
                    <h3><?= htmlspecialchars($schoolProfile['school_name'] ?: 'SHS Strand') ?></h3>

                    <p>An interactive Computer System Servicing learning platform built to help senior high school
                        students
                        master TESDA NC II competencies.</p>
                </div>

                <div class="footer-platform">
                    <h5>Platform</h5>

                    <p>Features</p>
                    <p>Skills Training</p>
                    <p>How it Works</p>
                </div>

                <div class="footer-resources">
                    <h5>Resources</h5>

                    <p>About CSS</p>
                    <p>Student Stories</p>
                    <p>Get Started</p>
                </div>

                <div class="footer-connect">
                    <h5>Connect</h5>

                    <p>Support</p>
                    <p>Contact Teacher</p>
                    <p>FAQ</p>
                </div>
            </div>

            <div class="footer-bottom">© 2026 iLearn-CSS. Built for senior high school TVL-ICT students.</div>
        </footer>

        <div class="back-top" id="backTop">
            <i class="fa fa-arrow-up"></i>
        </div>
    </div>

    <!-- bootstrap link javascript -->
    <script defer src="../bootstrap_folder/js/bootstrap.bundle.min.js"></script>

    <script>
        // Scroll reveal
        const reveals = document.querySelectorAll('.reveal');
        const io = new IntersectionObserver((entries) => {
            entries.forEach(e => { if (e.isIntersecting) e.target.classList.add('visible'); });
        }, { threshold: 0.15 });
        reveals.forEach(r => io.observe(r));

        // Back to top
        const backTop = document.getElementById('backTop');
        window.addEventListener('scroll', () => {
            backTop.classList.toggle('show', window.scrollY > 600);
        });
        backTop.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));
    </script>

    <script>
        // ── TAB SWITCHER ──
        function switchTab(id, btn) {
            document.querySelectorAll('.tab-pane').forEach(p => p.classList.remove('active'));
            document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
            document.getElementById('tab-' + id).classList.add('active');
            btn.classList.add('active');
        }

        // ── VIDEO SWITCHER ──
        function changeVideo(src) {
            document.getElementById('mainVideo').src = src;
        }

        // ── SCROLL REVEAL ──
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                }
            });
        }, { threshold: 0.08 });

        document.querySelectorAll('.module-card, .part-card, .career-card, .panel, .about-grid').forEach(el => {
            el.style.opacity = '0';
            el.style.transform = 'translateY(24px)';
            el.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
            observer.observe(el);
        });

        // ── HERO TITLE FLICKER ──
        const line2 = document.querySelector('.hero-title');
        setTimeout(() => {
            let flickers = 0;
            const flicker = setInterval(() => {
                line2.style.opacity = line2.style.opacity === '0' ? '1' : '0';
                flickers++;
                if (flickers >= 6) {
                    clearInterval(flicker);
                    line2.style.opacity = '1';
                }
            }, 80);
        }, 800);
    </script>

    <script>
        (function () {
            var links = document.querySelectorAll('.lp-oc-item');
            var oc = document.getElementById('offcanvasExample');

            function setActive(id) {
                links.forEach(function (l) {
                    l.classList.toggle('active', l.getAttribute('href') === '#' + id);
                });
            }

            // Highlight the section currently on screen
            var ids = ['home', 'about', 'features', 'components', 'how-it-works', 'games'];

            function updateActive() {
                var current = 'home';
                var line = window.innerHeight * 0.35;
                ids.forEach(function (id) {
                    var el = document.getElementById(id);
                    if (el && el.getBoundingClientRect().top <= line) current = id;
                });
                setActive(current);
            }

            window.addEventListener('scroll', updateActive, { passive: true });
            updateActive();

            // Menu link click: close the offcanvas, then scroll
            links.forEach(function (link) {
                link.addEventListener('click', function (e) {
                    e.preventDefault();
                    var target = document.querySelector(this.getAttribute('href'));

                    oc.addEventListener('hidden.bs.offcanvas', function go() {
                        oc.removeEventListener('hidden.bs.offcanvas', go);
                        if (target) target.scrollIntoView({ behavior: 'smooth' });
                    });
                    bootstrap.Offcanvas.getOrCreateInstance(oc).hide();
                });
            });
        })();
    </script>
</body>

</html>