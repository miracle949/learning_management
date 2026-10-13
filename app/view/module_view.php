<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Module View</title>
    <link rel="stylesheet" href="../css_folder/components.css">
    <link rel="stylesheet" href="../css_folder/subjects.css">
    <link rel="stylesheet" href="../bootstrap_folder/css/bootstrap.min.css">
    <link rel="stylesheet" href="../font-awesome-icon/css/all.min.css">
    <style>
        /* .av-desc-card {
            padding: 8px 0;
        } */

        .av-desc-card p {
            font-size: 14.5px;
            color: var(--text-dim);
        }

        .mv-back-link {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 13.5px;
            font-weight: 500;
            /* color: var(--text-dim); */
            color: #ffffff;
            font-weight: 600;
            text-decoration: none;
            margin-bottom: 1.5rem;
            padding: 10px 20px;
            border-radius: 10px;
            background-color: var(--neon-cyan);
        }

        .mv-back-link .fa {
            font-size: 11px;
        }

        /* .mv-back-link .fa {
            font-size: 9px;
        } */

        /* .mv-back-link:hover {
            text-decoration: underline;
        } */

        .mv-header-icon {
            width: 54px;
            height: 54px;
            /* min-width: 52px; */
            border-radius: 10px;
            /* border-radius: 50%; */
            /* background: #e8f5ee; */
            /* background-color: var(--neon-cyan); */
            background-color: #ffffff;
            border: 1px solid var(--border);
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.06), 0 1px 2px rgba(0, 0, 0, 0.04);
            display: flex;
            align-items: center;
            justify-content: center;
            /* color: var(--green); */
            /* color: #ffffff; */
            color: var(--neon-cyan);
            font-size: 22px;
        }

        .mv-header-info small {
            font-size: 12px;
            /* color: #aaa; */
            /* color: var(--text-dim); */
            /* color: var(--neon-cyan); */
            color: #ffffff;
            /* color: #1a1a1a; */
            font-weight: 500;
            display: block;
            margin-bottom: 6px;
            text-transform: uppercase;
            letter-spacing: 1.5px;
        }

        .mv-header-info h2 {
            font-size: 24px;
            font-weight: 800;
            font-family: "Orbitron", sans-serif;
            /* color: #1a1a1a; */
            color: #ffffff;
            /* margin: 0 0 6px; */
            margin: 0;
        }

        .mv-header-info p {
            font-size: 14px;
            /* color: #555; */
            /* color: #1a1a1a; */
            color: #444444;
            /* margin: 0 0 2px; */
            border-left: 4px solid var(--green);
            /* padding-left: 14px; */
        }

        /* .mv-header-info p::before{
            content: '';
            position: absolute;
            left: 0;
            bottom: 0;
            top: 0;
            height: 100%;
            width: ;
        } */

        .mv-date {
            font-size: 13.5px;
            /* color: #aaa; */
            /* color: #1a1a1a; */
            color: #ffffff;
            margin-top: 6px;
            display: block;
            /* text-transform: uppercase; */
        }

        .mv-attachments-card h5 {
            font-size: 15px;
            font-weight: 800;
            color: #1a1a1a;
            /* margin-bottom: 1.2rem; */
            margin: 0 0 16px;
            font-family: "Orbitron", sans-serif;
        }

        .mv-attachments-grid {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .mv-att-card {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 12px 16px;
            /* background: #eef1fb; */
            background-color: var(--panel-alt);
            border: 1px solid var(--border);
            border-radius: 12px;
            cursor: pointer;
            transition: background .18s, transform .18s;
            /* max-width: 420px; */
            max-width: 350px;
        }

        .mv-att-card:hover {
            /* background: #e2e7fb; */
            background-color: var(--panel-alt);
            transform: translateY(-1px);
        }

        .mv-att-icon {
            width: 42px;
            height: 42px;
            min-width: 42px;
            border-radius: 10px;
            background: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
        }

        .mv-att-icon.pdf {
            color: #dc2626;
        }

        .mv-att-icon.image {
            color: #16a34a;
        }

        .mv-att-icon.video {
            color: #2563eb;
        }

        .mv-att-icon.powerpoint {
            color: #d95700;
        }

        .mv-att-icon.word {
            color: #2b579a;
        }

        .mv-att-icon.other {
            color: #555;
        }

        .mv-att-info {
            display: flex;
            flex-direction: column;
            gap: 2px;
            overflow: hidden;
        }

        .mv-att-name {
            font-size: 13px;
            font-weight: 700;
            color: #1a1a1a;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .mv-att-meta {
            font-size: 12px;
            color: #8a8fa3;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .mv-att-card:hover .mv-att-icon {
            opacity: .85;
            transform: translateY(-2px);
        }

        .mv-att-icon {
            /* width: 140px;
            height: 110px; */
            width: 38px;
            height: 38px;
            border-radius: 12px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 8px;
            font-size: 32px;
            transition: opacity .18s, transform .18s;
        }

        .mv-att-icon.pdf {
            /* background: #b0b0b0; */
            background-color: #ffffff;
            color: var(--neon-cyan);
        }

        .mv-att-icon .fa {
            font-size: 17px;
        }

        .mv-att-icon.image {
            background: #e8f5ee;
            color: var(--green);
        }

        .mv-att-icon.video {
            background: #1a1a2e;
            color: #fff;
        }

        .mv-att-icon.powerpoint {
            background: #d95700;
            color: #fff;
        }

        .mv-att-icon.word {
            background: #2b579a;
            color: #fff;
        }

        .mv-att-icon.other {
            background: #f5f6fa;
            color: #555;
        }

        .mv-att-icon span {
            font-size: 13px;
            font-weight: 800;
            letter-spacing: 1px;
        }

        .mv-att-label {
            font-size: 12px;
            color: #555;
            text-align: center;
        }

        .mv-att-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            font-size: 11px;
            font-weight: 700;
            padding: 3px 10px;
            border-radius: 20px;
        }

        .mv-att-badge.pdf {
            background: #fee2e2;
            color: #dc2626;
        }

        .mv-att-badge.image {
            background: #dcfce7;
            color: #16a34a;
        }

        .mv-att-badge.video {
            background: #dbeafe;
            color: #2563eb;
        }

        .mv-att-badge.powerpoint {
            background: #fff0e6;
            color: #d95700;
        }

        .mv-att-badge.word {
            background: #e6f0ff;
            color: #2563eb;
        }

        .mv-not-found {
            text-align: center;
            padding: 60px 20px;
            color: #aaa;
        }

        .mv-not-found i {
            font-size: 48px;
            display: block;
            margin-bottom: 14px;
        }

        /* ── PDF MODAL ── */
        .pdf-modal-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.75);
            z-index: 9999;
            align-items: center;
            justify-content: center;
            animation: fadeIn .2s ease;
        }

        .pdf-modal-overlay.open {
            display: flex;
        }

        .pdf-modal {
            background: #1a1a1a;
            border-radius: 14px;
            overflow: hidden;
            width: 90vw;
            max-width: 1000px;
            height: 90vh;
            display: flex;
            flex-direction: column;
            box-shadow: 0 24px 80px rgba(0, 0, 0, 0.5);
            animation: slideUp .25s ease;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
            }

            to {
                opacity: 1;
            }
        }

        .pdf-modal-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 14px 20px;
            background: #2d2d2d;
            flex-shrink: 0;
        }

        .pdf-modal-header-left {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .pdf-modal-header-left i {
            color: #dc2626;
            font-size: 20px;
        }

        .pdf-modal-title {
            font-size: 14px;
            font-weight: 700;
            color: #ffffff;
            margin: 0;
        }

        .pdf-modal-header-right {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .pdf-modal-btn {
            background: rgba(255, 255, 255, 0.1);
            border: none;
            border-radius: 8px;
            color: #fff;
            padding: 7px 14px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 6px;
            transition: background .18s;
            text-decoration: none;
        }

        .pdf-modal-btn:hover {
            background: rgba(255, 255, 255, 0.2);
            color: #fff;
        }

        .pdf-modal-close {
            background: rgba(255, 255, 255, 0.1);
            border: none;
            border-radius: 8px;
            color: #fff;
            width: 34px;
            height: 34px;
            font-size: 16px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background .18s;
        }

        .pdf-modal-close:hover {
            background: #dc2626;
        }

        .pdf-modal-body {
            flex: 1;
            overflow: hidden;
        }

        .pdf-modal-iframe {
            width: 100%;
            height: 100%;
            border: none;
            display: block;
        }

        .rightbar {
            /* padding: 1.8rem 1.4rem 1.8rem 1.4rem; */
            padding: 1.8rem;
        }

        @media only screen and (max-width: 580px) {
            .container-fluid .rightbar h2 {
                /* margin-top: 1.5rem; */
                margin: 0 0 6px;
            }

            .container-fluid .rightbar h2 {
                margin-top: 0;
            }
        }
    </style>
</head>

<body>
    <div class="container-fluid p-0">
        <?php include("../components/offcanvas.php"); ?>
        <?php include("../components/sidebar.php"); ?>

        <div class="rightbar">
            <div class="mv-page">

                <?php
                // $module      — from StudentsController::module_view()
                // $attachments — from StudentsController::module_view()
                // $subjectSlug — from StudentsController::module_view()
                ?>

                <?php if (!$module): ?>
                    <a href="/learning_management/public/?url=subjects&subject=<?= htmlspecialchars($subjectSlug) ?>"
                        class="mv-back-link">
                        <i class="fa fa-arrow-left"></i> Back to Subject
                    </a>
                    <div class="mv-not-found">
                        <i class="fa fa-folder-open"></i>
                        <p>Module not found.</p>
                    </div>

                <?php else: ?>

                    <div class="navbar-bread">
                        <div class="burger-notification">
                            <?php include("../components/burder-button.php"); ?>
                        </div>
                        <div class="bread-crambs">
                            Dashboard <i class="fa fa-chevron-right"></i>
                            My Subject
                            <i class="fa fa-chevron-right"></i>
                            Stream
                            <i class="fa fa-chevron-right"></i>
                            <b><?= htmlspecialchars($module['title']) ?></b>
                        </div>

                        <div class="notification">
                            <?php include("../components/navbar.php"); ?>
                        </div>
                    </div>

                    <a href="/learning_management/public/?url=subjects&subject=<?= htmlspecialchars($module['subject_code']) ?>"
                        class="mv-back-link">
                        <!-- <i class="fa fa-arrow-left"></i> Back to <?= htmlspecialchars($module['subject_name']) ?> -->
                        <i class="fa fa-chevron-left"></i>
                        Back to Stream

                    </a>

                    <div class="mv-header-card">
                        <div class="mv-parent-icon">
                            <div class="mv-header-icon">
                                <i class="fa fa-layer-group"></i>
                            </div>
                            <div class="mv-header-info">
                                <small>New Material</small>
                                <h2><?= htmlspecialchars($module['title']) ?></h2>
                                <span class="mv-date">Date Received:
                                    <?= date('M j', strtotime($module['posted_at'])) ?></span>
                            </div>
                        </div>

                        <hr>
                        <!-- <div class="mv-border"></div> -->

                        <div class="av-desc-card">
                            <p>
                                <?= htmlspecialchars($module['description']) ?>
                            </p>
                        </div>

                        <?php
                        function formatFileSize($bytes)
                        {
                            if ($bytes >= 1073741824)
                                return number_format($bytes / 1073741824, 1) . ' GB';
                            if ($bytes >= 1048576)
                                return number_format($bytes / 1048576, 1) . ' MB';
                            if ($bytes >= 1024)
                                return number_format($bytes / 1024, 1) . ' KB';
                            return $bytes . ' B';
                        }
                        ?>
                        <div class="mv-attachments-card">
                            <h5>Attached Files</h5>
                            <?php if (empty($attachments)): ?>
                                <p style="color:#aaa;font-size:13px;padding-bottom:1rem;">No attachments yet.</p>
                            <?php else: ?>
                                <div class="mv-attachments-grid">
                                    <?php foreach ($attachments as $att):
                                        $type = $att['file_type'] ?? 'other';
                                        $iconMap = [
                                            'pdf' => 'fa-file-pdf',
                                            'image' => 'fa-image',
                                            'video' => 'fa-film',
                                            'powerpoint' => 'fa-file-powerpoint',
                                            'word' => 'fa-file-word',
                                            'other' => 'fa-file',
                                        ];
                                        $icon = $iconMap[$type] ?? 'fa-file';

                                        // Optional metadata — only shown if present in $att
                                        $sizeText = isset($att['file_size']) ? formatFileSize($att['file_size']) : null;
                                        $sharedBy = $att['uploaded_by_name'] ?? null;
                                        $metaParts = array_filter([$sizeText, $sharedBy ? "Shared by {$sharedBy}" : null]);
                                        $metaText = implode(' · ', $metaParts);
                                        ?>
                                        <div class="mv-att-card" onclick="openModal(
                '<?= htmlspecialchars($att['file_path']) ?>',
                '<?= htmlspecialchars($att['file_name']) ?>',
                '<?= $type ?>'
            )">
                                            <div class="mv-att-icon <?= $type ?>">
                                                <i class="fa <?= $icon ?>"></i>
                                            </div>
                                            <div class="mv-att-info">
                                                <span class="mv-att-name"><?= htmlspecialchars($att['file_name']) ?></span>
                                                <?php if ($metaText): ?>
                                                    <span class="mv-att-meta"><?= htmlspecialchars($metaText) ?></span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                <?php endif; ?>

            </div>
        </div>
    </div>

    <!-- ── PDF MODAL ── -->
    <div class="pdf-modal-overlay" id="pdfModalOverlay" onclick="handleOverlayClick(event)">
        <div class="pdf-modal">

            <!-- Modal Header -->
            <div class="pdf-modal-header">
                <div class="pdf-modal-header-left">
                    <i class="fa fa-file-pdf"></i>
                    <p class="pdf-modal-title" id="pdfModalTitle">Loading...</p>
                </div>
                <div class="pdf-modal-header-right">
                    <!-- Download button -->
                    <a class="pdf-modal-btn" id="pdfDownloadBtn" href="#" download target="_blank">
                        <i class="fa fa-download"></i> Download
                    </a>
                    <!-- Close button -->
                    <button class="pdf-modal-close" onclick="closeModal()">
                        <i class="fa fa-times"></i>
                    </button>
                </div>
            </div>

            <!-- Modal Body — PDF iframe -->
            <div class="pdf-modal-body">
                <iframe class="pdf-modal-iframe" id="pdfModalIframe" src=""></iframe>
            </div>

        </div>
    </div>

    <script defer src="../bootstrap_folder/js/bootstrap.bundle.min.js"></script>
    <script>
        function openModal(url, name, type) {
            const overlay = document.getElementById('pdfModalOverlay');
            const iframe = document.getElementById('pdfModalIframe');
            const title = document.getElementById('pdfModalTitle');
            const download = document.getElementById('pdfDownloadBtn');

            // Fix: build full path just like assignment_view.php does
            const fullPath = url.startsWith('/') ? url : '/learning_management/' + url;

            title.textContent = name;
            download.href = fullPath;
            download.setAttribute('download', name);

            if (type === 'word' || type === 'powerpoint') {
                iframe.src = 'https://docs.google.com/gview?url='
                    + encodeURIComponent(window.location.origin + fullPath)
                    + '&embedded=true';
            } else {
                iframe.src = fullPath; // was just `url` before — that was the bug
            }

            overlay.classList.add('open');
            document.body.style.overflow = 'hidden';
        }

        // function openModal(url, name, type) {
        //     const overlay = document.getElementById('pdfModalOverlay');
        //     const iframe = document.getElementById('pdfModalIframe');
        //     const title = document.getElementById('pdfModalTitle');
        //     const download = document.getElementById('pdfDownloadBtn');
        //     const icon = document.getElementById('pdfModalIcon');

        //     // Build the full server path.
        //     // If the stored path already starts with '/' treat it as absolute,
        //     // otherwise prefix with /learning_management/
        //     const fullPath = url.startsWith('/') ? url : '/learning_management/' + url;

        //     title.textContent = name;
        //     download.href = fullPath;
        //     download.setAttribute('download', name);

        //     icon.className = type === 'word' ? 'fa fa-file-word'
        //         : (type === 'pdf' ? 'fa fa-file-pdf'
        //             : 'fa fa-file');
        //     icon.style.color = type === 'word' ? '#2b579a' : '#dc2626';

        //     iframe.src = (type === 'word' || type === 'powerpoint')
        //         ? 'https://docs.google.com/gview?url=' + encodeURIComponent(window.location.origin + fullPath) + '&embedded=true'
        //         : fullPath;

        //     overlay.classList.add('open');
        //     document.body.style.overflow = 'hidden';
        // }

        function closeModal() {
            const overlay = document.getElementById('pdfModalOverlay');
            const iframe = document.getElementById('pdfModalIframe');
            overlay.classList.remove('open');
            iframe.src = ''; // stop loading
            document.body.style.overflow = ''; // restore scroll
        }

        // Close modal when clicking the dark overlay (outside the modal box)
        function handleOverlayClick(e) {
            if (e.target === document.getElementById('pdfModalOverlay')) {
                closeModal();
            }
        }

        // Close modal with Escape key
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') closeModal();
        });
    </script>
</body>

</html>