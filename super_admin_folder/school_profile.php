<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>School Profile</title>
    <link rel="stylesheet" href="../css_folder/school_profile.css">
    <link rel="stylesheet" href="../css_folder/components.css">
    <link rel="stylesheet" href="../bootstrap_folder/css/bootstrap.min.css">
    <link rel="stylesheet" href="../font-awesome-icon/css/all.min.css">
</head>

<body>

    <?php
    // Shows a saved YouTube ID as a normal link the admin can paste over
    function sp_video_url($id)
    {
        return $id !== '' ? 'https://www.youtube.com/watch?v=' . $id : '';
    }

    // Image picker: preview is the card banner; the hidden input keeps the
    // current image when no new file is chosen.
    function sp_image_field(string $fileName, string $hiddenName, string $current): string
    {
        $hidden = $hiddenName !== ''
            ? '<input type="hidden" name="' . htmlspecialchars($hiddenName) . '" value="' . htmlspecialchars($current) . '">'
            : '';
        return '
        <div class="sp-field">
            <label>Image</label>
            <div class="sp-upload-row">
                <label class="sp-upload-btn">
                    <i class="fa fa-upload"></i> ' . ($current !== '' ? 'Change image' : 'Upload image') . '
                    <input type="file" class="sp-file-input" name="' . htmlspecialchars($fileName) . '"
                        accept=".jpg,.jpeg,.png,.gif,.webp,image/*" hidden>
                </label>
                <span class="sp-upload-name">' . ($current !== '' ? htmlspecialchars(basename($current)) : 'No image yet') . '</span>
            </div>
            <div class="sp-upload-hint">JPG, PNG, GIF or WebP · max 5MB</div>
            ' . $hidden . '
        </div>';
    }

    $lc = $landingContent ?? [];
    ?>

    <div class="container-fluid p-0">

        <?php include("../super_admin_folder/sidebar.php") ?>

        <div class="rightbar">
            <main class="main">

                <div class="main-header">
                    <div class="main-text-header">
                        <h2>School Profile</h2>
                        <p>The school's official identity, shown on reports and the landing page</p>
                    </div>
                </div>

                <div class="main-body">

                    <form method="POST" action="/learning_management/public/?url=save_school_profile"
                        id="school-profile-form" enctype="multipart/form-data">

                        <div class="sp-save-bar">
                            <button type="submit" class="sp-save-btn">
                                <i class="fa fa-save me-1"></i> Save Changes
                            </button>
                        </div>

                        <div class="sp-card sp-tabbed-card">

                            <div class="sp-tabs" role="tablist">
                                <button type="button" class="sp-tab active" data-tab="info">
                                    <i class="fa fa-school"></i> School Information
                                </button>
                                <button type="button" class="sp-tab" data-tab="academic">
                                    <i class="fa fa-graduation-cap"></i> Academic Setup
                                </button>
                                <button type="button" class="sp-tab" data-tab="videos">
                                    <i class="fa fa-circle-play"></i> Strands in Action
                                </button>
                                <button type="button" class="sp-tab" data-tab="related">
                                    <i class="fa fa-diagram-project"></i> Related Strands
                                </button>
                                <button type="button" class="sp-tab" data-tab="why">
                                    <i class="fa fa-lightbulb"></i> Why It Matters
                                </button>
                                <button type="button" class="sp-tab" data-tab="compare">
                                    <i class="fa fa-table-columns"></i> Compare Tracks
                                </button>
                            </div>

                            <!-- ═════════════ SCHOOL INFORMATION ═════════════ -->
                            <div class="sp-tab-panel" data-panel="info">
                                <div class="sp-panel-header">
                                    <h3>School Information</h3>
                                    <p>Basic identity details used across reports and the public site</p>
                                </div>
                                <div class="sp-grid-2">
                                    <div class="sp-field">
                                        <label>School Name</label>
                                        <input type="text" name="school_name" class="form-control"
                                            value="<?= htmlspecialchars($profile['school_name'] ?? '') ?>" required>
                                    </div>
                                    <div class="sp-field">
                                        <label>DepEd School ID</label>
                                        <input type="text" name="deped_school_id" class="form-control"
                                            placeholder="e.g. 305432"
                                            value="<?= htmlspecialchars($profile['deped_school_id'] ?? '') ?>">
                                    </div>
                                    <div class="sp-field">
                                        <label>Region / Division</label>
                                        <input type="text" name="region_division" class="form-control"
                                            placeholder="e.g. Region IV-A · Division of Dasmariñas / Cavite"
                                            value="<?= htmlspecialchars($profile['region_division'] ?? '') ?>">
                                    </div>
                                    <div class="sp-field">
                                        <label>Principal / School Head</label>
                                        <input type="text" name="principal_name" class="form-control"
                                            placeholder="Full name"
                                            value="<?= htmlspecialchars($profile['principal_name'] ?? '') ?>">
                                    </div>
                                    <div class="sp-field">
                                        <label>Address</label>
                                        <input type="text" name="address" class="form-control"
                                            value="<?= htmlspecialchars($profile['address'] ?? '') ?>">
                                    </div>
                                    <div class="sp-field">
                                        <label>Contact Number</label>
                                        <input type="text" name="contact_number" class="form-control"
                                            placeholder="e.g. 0917 000 0000"
                                            value="<?= htmlspecialchars($profile['contact_number'] ?? '') ?>">
                                    </div>
                                </div>
                            </div>

                            <!-- ═════════════ ACADEMIC SETUP ═════════════ -->
                            <div class="sp-tab-panel d-none" data-panel="academic">
                                <div class="sp-panel-header">
                                    <h3>Academic Setup</h3>
                                    <p>School year, grade levels, and which strands are offered (shown in "Compare
                                        Tracks" on the landing page)</p>
                                </div>

                                <?php
                                $latestEnd = !empty($academicYears) ? $academicYears[0]['end_date'] : null;   // list is newest first
                                $sugStart = $latestEnd ? date('Y-m-d', strtotime($latestEnd . ' +1 day')) : date('Y') . '-06-01';
                                $sugEnd = date('Y-m-d', strtotime($sugStart . ' +1 year -1 day'));
                                ?>
                                <div class="sp-grid-2" style="margin: 1.75rem 0;">
                                    <div class="sp-field">
                                        <label>Grade Levels Offered</label>
                                        <input type="text" name="grade_levels_offered" class="form-control"
                                            placeholder="e.g. Grade 11, Grade 12"
                                            value="<?= htmlspecialchars($profile['grade_levels_offered'] ?? '') ?>">
                                    </div>
                                </div>

                                <label class="sp-subsection-label">School Years</label>
                                <p class="text-muted small" style="margin-bottom:.75rem;">
                                    Pick the <strong>active</strong> school year. Sections stay the same every year.
                                    Each new year
                                    only brings a new batch of students, and past years keep their own records.
                                </p>

                                <div class="sp-year-list">
                                    <?php if (empty($academicYears)): ?>
                                        <p class="text-muted small mb-2">No school years yet. Add one below.</p>
                                    <?php endif; ?>
                                    <?php foreach ($academicYears as $ay): ?>
                                        <label class="sp-year-row <?= !empty($ay['is_current']) ? 'is-active' : '' ?>">
                                            <input type="radio" name="active_academic_year" value="<?= (int) $ay['id'] ?>"
                                                <?= !empty($ay['is_current']) ? 'checked' : '' ?>>
                                            <span class="sp-year-label">SY <?= htmlspecialchars($ay['label']) ?></span>
                                            <span class="sp-year-dates">
                                                <?= date('M j, Y', strtotime($ay['start_date'])) ?> –
                                                <?= date('M j, Y', strtotime($ay['end_date'])) ?>
                                            </span>
                                            <?php if (!empty($ay['is_current'])): ?>
                                                <span class="sp-year-badge">Active</span>
                                            <?php endif; ?>
                                        </label>
                                    <?php endforeach; ?>
                                </div>

                                <div id="newYears"></div>
                                <button type="button" class="sp-add-btn" onclick="addSchoolYear()">
                                    <i class="fa fa-plus"></i> Add School Year
                                </button>

                                <label class="sp-subsection-label">"Explore Every Strand" Section Text</label>
                                <div class="sp-grid-2" style="margin: 1.75rem 0;">
                                    <div class="sp-field">
                                        <label>Small Label</label>
                                        <input type="text" class="form-control" name="landing[strands_eyebrow]"
                                            value="<?= htmlspecialchars($lc['strands_eyebrow'] ?? '') ?>">
                                    </div>
                                    <div class="sp-field">
                                        <label>Title</label>
                                        <input type="text" class="form-control" name="landing[strands_heading]"
                                            value="<?= htmlspecialchars($lc['strands_heading'] ?? '') ?>">
                                    </div>
                                    <div class="sp-field" style="grid-column: 1 / -1;">
                                        <label>Description</label>
                                        <textarea class="form-control" rows="3"
                                            name="landing[strands_intro]"><?= htmlspecialchars($lc['strands_intro'] ?? '') ?></textarea>
                                    </div>
                                </div>

                                <label class="sp-subsection-label">Strands Offered</label>
                                <div class="sp-card-grid" id="strandsWrap">
                                    <?php foreach (($strandSettings ?? []) as $strand):
                                        $sid = (int) $strand['id'];
                                        $track = trim($strand['track'] ?? '');
                                        $trackClass = stripos($track, 'tvl') !== false ? 'sp-badge-tvl' : 'sp-badge-academic';
                                        $img = $strand['image_url'] ?? '';
                                        ?>
                                        <div class="sp-strand-card sp-media-card" data-id="<?= $sid ?>">
                                            <div class="sp-card-preview">
                                                <img src="<?= htmlspecialchars($img) ?>" alt="" <?= $img === '' ? 'style="visibility:hidden"' : '' ?>
                                                    onerror="this.style.visibility='hidden'">
                                            </div>
                                            <div class="sp-strand-card-top">
                                                <div>
                                                    <div class="sp-strand-name">
                                                        <?= htmlspecialchars($strand['strand_code'] . ' — ' . $strand['strand_name']) ?>
                                                    </div>
                                                    <?php if ($track !== ''): ?>
                                                        <span
                                                            class="sp-badge <?= $trackClass ?>"><?= htmlspecialchars($track) ?></span>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="sp-card-actions">
                                                    <label class="sp-toggle" title="Offered">
                                                        <input type="checkbox" name="strands_offered[]" value="<?= $sid ?>"
                                                            <?= (int) $strand['is_offered'] === 1 ? 'checked' : '' ?>>
                                                        <span class="sp-toggle-slider"></span>
                                                    </label>
                                                    <button type="button" class="sp-remove-btn" title="Remove strand"
                                                        onclick="removeCard(this, 'strand_delete[]', 'Remove this strand? It will also disappear from the landing page.')">
                                                        <i class="fa fa-trash"></i>
                                                    </button>
                                                </div>
                                            </div> <!-- end of .sp-strand-card-top -->

                                            <?php
                                            $trackOptions = ['Academic Track', 'TVL Track', 'Sports Track', 'Arts & Design Track'];
                                            if ($track !== '' && !in_array($track, $trackOptions, true)) {
                                                $trackOptions[] = $track;   // keep an unusual saved value selectable
                                            }
                                            ?>
                                            <div class="sp-grid-2">
                                                <div class="sp-field">
                                                    <label>Strand Code</label>
                                                    <input type="text" class="form-control" name="strand_code[<?= $sid ?>]"
                                                        value="<?= htmlspecialchars($strand['strand_code'] ?? '') ?>">
                                                </div>
                                                <div class="sp-field">
                                                    <label>Track</label>
                                                    <select class="form-control" name="strand_track[<?= $sid ?>]">
                                                        <?php foreach ($trackOptions as $opt): ?>
                                                            <option value="<?= htmlspecialchars($opt) ?>" <?= $opt === $track ? 'selected' : '' ?>>
                                                                <?= htmlspecialchars($opt) ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="sp-field">
                                                <label>Strand Name</label>
                                                <input type="text" class="form-control" name="strand_name[<?= $sid ?>]"
                                                    value="<?= htmlspecialchars($strand['strand_name'] ?? '') ?>">
                                            </div>

                                            <div class="sp-field">
                                                <label>Description (shown on landing page)</label>
                                                <textarea name="strand_description[<?= $sid ?>]" class="form-control"
                                                    rows="3"><?= htmlspecialchars($strand['short_description'] ?? '') ?></textarea>
                                            </div>
                                            <?= sp_image_field("strand_image_file[$sid]", "strand_image[$sid]", $img) ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <?php if (empty($strandSettings)): ?>
                                    <p class="text-muted mb-0" id="noStrandsMsg">No strands configured yet.</p>
                                <?php endif; ?>

                                <div id="strandDeleted"></div>
                                <button type="button" class="sp-add-btn" onclick="addStrand()">
                                    <i class="fa fa-plus"></i> Add Strand
                                </button>
                            </div>

                            <!-- ═════════════ STRANDS IN ACTION VIDEOS ═════════════ -->
                            <div class="sp-tab-panel d-none" data-panel="videos">
                                <div class="sp-panel-header">
                                    <h3>Strands in Action Videos</h3>
                                    <p>Video highlights on the landing page — paste any YouTube link</p>
                                </div>

                                <div class="sp-grid-2" style="margin: 1.75rem 0;">
                                    <div class="sp-field">
                                        <label>Small Label</label>
                                        <input type="text" class="form-control" name="landing[video_eyebrow]"
                                            value="<?= htmlspecialchars($lc['video_eyebrow'] ?? '') ?>">
                                    </div>
                                    <div class="sp-field">
                                        <label>Title</label>
                                        <input type="text" class="form-control" name="landing[video_heading]"
                                            value="<?= htmlspecialchars($lc['video_heading'] ?? '') ?>">
                                    </div>
                                    <div class="sp-field" style="grid-column: 1 / -1;">
                                        <label>Description</label>
                                        <textarea class="form-control" rows="3"
                                            name="landing[video_intro]"><?= htmlspecialchars($lc['video_intro'] ?? '') ?></textarea>
                                    </div>
                                </div>
                                <!-- <div class="sp-field" style="margin-bottom: 1.25rem;">
                                    <label>Show this section on the landing page</label>
                                    <label class="sp-toggle" title="Show / hide Compare Tracks">
                                        <input type="hidden" name="landing[compare_visible]" value="0">
                                        <input type="checkbox" name="landing[compare_visible]" value="1"
                                            <?= ($lc['compare_visible'] ?? '1') === '1' ? 'checked' : '' ?>>
                                        <span class="sp-toggle-slider"></span>
                                    </label>
                                </div> -->
                                <div class="sp-card-grid" id="videosWrap">
                                    <?php foreach (($landingVideos ?? []) as $vi => $video):
                                        $vid = (int) $video['id'];
                                        $ytId = $video['youtube_video_id'] ?? '';
                                        ?>
                                        <div class="sp-strand-card sp-media-card sp-video-card" data-id="<?= $vid ?>">
                                            <div class="sp-card-preview">
                                                <img src="<?= $ytId !== '' ? 'https://img.youtube.com/vi/' . htmlspecialchars($ytId) . '/mqdefault.jpg' : '' ?>"
                                                    alt="" <?= $ytId === '' ? 'style="visibility:hidden"' : '' ?>>
                                            </div>
                                            <div class="sp-strand-card-top">
                                                <div class="sp-video-title-row">
                                                    <span class="sp-video-number"><?= $vi + 1 ?></span>
                                                    <span class="sp-strand-name">Video #<?= $vi + 1 ?></span>
                                                </div>
                                                <div class="sp-card-actions">
                                                    <label class="sp-toggle" title="Show on landing page">
                                                        <input type="checkbox" name="video_active[<?= $vid ?>]" value="1"
                                                            <?= (int) $video['is_active'] === 1 ? 'checked' : '' ?>>
                                                        <span class="sp-toggle-slider"></span>
                                                    </label>
                                                    <button type="button" class="sp-remove-btn" title="Remove video"
                                                        onclick="removeCard(this, 'video_delete[]', 'Remove this video from the landing page?')">
                                                        <i class="fa fa-trash"></i>
                                                    </button>
                                                </div>
                                            </div>
                                            <div class="sp-field">
                                                <label>Title</label>
                                                <input type="text" name="video_title[<?= $vid ?>]" class="form-control"
                                                    value="<?= htmlspecialchars($video['title']) ?>">
                                            </div>
                                            <div class="sp-field">
                                                <label>YouTube URL</label>
                                                <input type="url" name="video_url[<?= $vid ?>]"
                                                    class="form-control sp-yt-input"
                                                    placeholder="https://www.youtube.com/watch?v=..."
                                                    value="<?= htmlspecialchars(sp_video_url($ytId)) ?>">
                                            </div>
                                            <div class="sp-grid-2">
                                                <div class="sp-field">
                                                    <label>Category Label</label>
                                                    <input type="text" name="video_category[<?= $vid ?>]"
                                                        class="form-control" placeholder="e.g. Academic Track"
                                                        value="<?= htmlspecialchars($video['category_label'] ?? '') ?>">
                                                </div>
                                                <div class="sp-field">
                                                    <label>Duration Label</label>
                                                    <input type="text" name="video_duration[<?= $vid ?>]"
                                                        class="form-control" placeholder="e.g. 14 min"
                                                        value="<?= htmlspecialchars($video['duration_label'] ?? '') ?>">
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>


                                <div id="videoDeleted"></div>
                                <button type="button" class="sp-add-btn" onclick="addVideo()">
                                    <i class="fa fa-plus"></i> Add Video
                                </button>
                            </div>

                            <!-- ═════════════ RELATED STRANDS ═════════════ -->
                            <div class="sp-tab-panel d-none" data-panel="related">
                                <div class="sp-panel-header">
                                    <h3>Related Strands</h3>
                                    <p>The recommendation cards below the hero on the landing page</p>
                                </div>

                                <div class="sp-card-grid sp-grid-3" id="relatedWrap">
                                    <?php foreach (($relatedStrands ?? []) as $i => $rs):
                                        $rid = (int) $rs['id'];
                                        $img = $rs['image_url'] ?? '';
                                        ?>
                                        <div class="sp-strand-card sp-media-card sp-related-card" data-id="<?= $rid ?>">
                                            <div class="sp-card-preview">
                                                <img src="<?= htmlspecialchars($img) ?>" alt="" <?= $img === '' ? 'style="visibility:hidden"' : '' ?>
                                                    onerror="this.style.visibility='hidden'">
                                            </div>
                                            <div class="sp-strand-card-top">
                                                <div class="sp-video-title-row">
                                                    <span class="sp-video-number"><?= $i + 1 ?></span>
                                                    <span class="sp-strand-name">Card #<?= $i + 1 ?></span>
                                                </div>
                                                <button type="button" class="sp-remove-btn" title="Remove card"
                                                    onclick="removeCard(this, 'related_delete[]', 'Remove this card from the landing page?')">
                                                    <i class="fa fa-trash"></i>
                                                </button>
                                            </div>
                                            <div class="sp-grid-2">
                                                <div class="sp-field">
                                                    <label>Strand Code</label>
                                                    <input type="text" class="form-control"
                                                        name="related[<?= $rid ?>][strand_code]" placeholder="e.g. ICT"
                                                        value="<?= htmlspecialchars($rs['strand_code'] ?? '') ?>">
                                                </div>
                                                <div class="sp-field">
                                                    <label>Tag</label>
                                                    <input type="text" class="form-control"
                                                        name="related[<?= $rid ?>][category_label]"
                                                        placeholder="e.g. TVL · ICT"
                                                        value="<?= htmlspecialchars($rs['category_label'] ?? '') ?>">
                                                </div>
                                            </div>
                                            <div class="sp-field">
                                                <label>Title</label>
                                                <input type="text" class="form-control"
                                                    name="related[<?= $rid ?>][strand_name]"
                                                    placeholder="e.g. Information & Communications Technology"
                                                    value="<?= htmlspecialchars($rs['strand_name'] ?? '') ?>">
                                            </div>
                                            <div class="sp-field">
                                                <label>Description</label>
                                                <textarea class="form-control" rows="3"
                                                    name="related[<?= $rid ?>][related_blurb]"><?= htmlspecialchars($rs['related_blurb'] ?? '') ?></textarea>
                                            </div>
                                            <?= sp_image_field("related_image_file[$rid]", "related[$rid][image_url]", $img) ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>

                                <div id="relatedDeleted"></div>
                                <button type="button" class="sp-add-btn" onclick="addRelated()">
                                    <i class="fa fa-plus"></i> Add Card
                                </button>
                            </div>

                            <!-- ═════════════ WHY IT MATTERS ═════════════ -->
                            <div class="sp-tab-panel d-none" data-panel="why">
                                <div class="sp-panel-header">
                                    <h3>Why It Matters</h3>
                                    <p>The intro section with the video and the track tags on the landing page</p>
                                </div>

                                <div class="sp-grid-2">
                                    <div class="sp-field">
                                        <label>Small Label</label>
                                        <input type="text" class="form-control" name="landing[why_eyebrow]"
                                            value="<?= htmlspecialchars($lc['why_eyebrow'] ?? '') ?>">
                                    </div>
                                    <div class="sp-field">
                                        <label>Heading <span class="sp-label-hint">(second box is shown
                                                bold)</span></label>
                                        <input type="text" class="form-control" name="landing[why_heading]"
                                            placeholder="Your Strand Shapes"
                                            value="<?= htmlspecialchars($lc['why_heading'] ?? '') ?>">
                                        <!-- <div class="sp-grid-2 sp-grid-tight">
                                            <input type="text" class="form-control" name="landing[why_heading]"
                                                placeholder="Your Strand Shapes"
                                                value="<?= htmlspecialchars($lc['why_heading'] ?? '') ?>">
                                        </div> -->
                                    </div>
                                    <div class="sp-field">
                                        <label>Paragraph 1</label>
                                        <textarea class="form-control" rows="5"
                                            name="landing[why_paragraph_1]"><?= htmlspecialchars($lc['why_paragraph_1'] ?? '') ?></textarea>
                                    </div>
                                    <div class="sp-field">
                                        <label>Paragraph 2</label>
                                        <textarea class="form-control" rows="5"
                                            name="landing[why_paragraph_2]"><?= htmlspecialchars($lc['why_paragraph_2'] ?? '') ?></textarea>
                                    </div>
                                    <?php
                                    $tagList = array_values(array_filter(array_map('trim', explode(',', $lc['why_tags'] ?? ''))));
                                    ?>
                                    <div class="sp-field">
                                        <label>Tags <span class="sp-label-hint">(shown as boxes on the landing
                                                page)</span></label>
                                        <div id="whyTagsWrap"
                                            style="display:flex; flex-wrap:wrap; gap:.5rem; margin-bottom:.6rem;">
                                            <?php foreach ($tagList as $tag): ?>
                                                <div class="why-tag-item"
                                                    style="display:flex; gap:.25rem; align-items:center;">
                                                    <input type="text" class="form-control why-tag-input"
                                                        style="width:190px;" value="<?= htmlspecialchars($tag) ?>">
                                                    <button type="button" class="sp-remove-btn" title="Remove tag"
                                                        onclick="this.parentElement.remove(); syncWhyTags();">
                                                        <i class="fa fa-xmark"></i>
                                                    </button>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                        <button type="button" class="sp-add-btn" onclick="addWhyTag()">
                                            <i class="fa fa-plus"></i> Add Tag
                                        </button>
                                        <input type="hidden" name="landing[why_tags]" id="whyTagsHidden"
                                            value="<?= htmlspecialchars(implode(', ', $tagList)) ?>">
                                    </div>
                                    <div class="sp-field">
                                        <label>YouTube URL</label>
                                        <input type="url" class="form-control sp-yt-input" name="landing[why_video_id]"
                                            placeholder="https://www.youtube.com/watch?v=..."
                                            value="<?= htmlspecialchars($lc['why_video_id'] ?? '') ?>">
                                    </div>
                                </div>

                                <?php
                                $whyId = SuperAdmin::extractYoutubeId($lc['why_video_id'] ?? '');
                                ?>
                                <div class="sp-why-video sp-media-card">
                                    <div class="sp-card-preview">
                                        <img src="<?= $whyId !== '' ? 'https://img.youtube.com/vi/' . htmlspecialchars($whyId) . '/mqdefault.jpg' : '' ?>"
                                            alt="" <?= $whyId === '' ? 'style="visibility:hidden"' : '' ?>>
                                    </div>
                                </div>
                            </div>

                            <!-- ═════════════ COMPARE TRACKS ═════════════ -->
                            <div class="sp-tab-panel d-none" data-panel="compare">
                                <div class="sp-panel-header">
                                    <h3>Compare Tracks</h3>
                                    <p>The heading above the Academic / TVL / Sports &amp; Arts tabs. The strand cards
                                        inside the tabs come from <a href="#"
                                            onclick="openTab('academic');return false;">Academic
                                            Setup</a> (description + image).</p>
                                </div>
                                <div class="sp-field" style="margin-bottom: 1.25rem;">
                                    <label>Show Compare Tracks on the landing page</label>
                                    <label class="sp-toggle" title="Show / hide Compare Tracks">
                                        <input type="hidden" name="landing[compare_visible]" value="0">
                                        <input type="checkbox" name="landing[compare_visible]" value="1"
                                            <?= ($lc['compare_visible'] ?? '1') === '1' ? 'checked' : '' ?>>
                                        <span class="sp-toggle-slider"></span>
                                    </label>
                                </div>
                                <div class="sp-grid-2">
                                    <div class="sp-field">
                                        <label>Small Label</label>
                                        <input type="text" class="form-control" name="landing[compare_eyebrow]"
                                            value="<?= htmlspecialchars($lc['compare_eyebrow'] ?? '') ?>">
                                    </div>
                                    <div class="sp-field">
                                        <label>Heading</label>
                                        <input type="text" class="form-control" name="landing[compare_heading]"
                                            value="<?= htmlspecialchars($lc['compare_heading'] ?? '') ?>">
                                    </div>
                                </div>
                                <div class="sp-field" style="margin-top:1rem;">
                                    <label>Intro Text</label>
                                    <textarea class="form-control" rows="3"
                                        name="landing[compare_intro]"><?= htmlspecialchars($lc['compare_intro'] ?? '') ?></textarea>
                                </div>
                            </div>

                        </div>

                    </form>

                </div><!-- /main-body -->

            </main>
        </div>
    </div>

    <!-- Template for the image picker used by "Add ..." cards -->
    <template id="imageFieldTpl">
        <?= sp_image_field('__FILE__', '', '') ?>
    </template>

    <script>
        function showToast(type, message) {
            const container = document.getElementById('toast-container');
            const isError = type === 'error';
            const toast = document.createElement('div');
            toast.className = 'toast-notif' + (isError ? ' toast-error' : '');
            toast.innerHTML = `
            <div class="toast-icon">
                <i class="fa ${isError ? 'fa-times-circle' : 'fa-check-circle'}"></i>
            </div>
            <div class="toast-body-text">
                <p class="toast-title">${isError ? 'Error' : 'Success'}</p>
                <p class="toast-msg">${escHtml(message)}</p>
            </div>
            <button class="toast-close" onclick="dismissToast(this.parentElement)">
                <i class="fa fa-times"></i>
            </button>
        `;
            container.appendChild(toast);
            setTimeout(() => dismissToast(toast), 3500);
        }

        function dismissToast(toast) {
            if (!toast || toast.classList.contains('toast-hiding')) return;
            toast.classList.add('toast-hiding');
            setTimeout(() => toast.remove(), 300);
        }

        function escHtml(str) {
            const d = document.createElement('div');
            d.textContent = str;
            return d.innerHTML;
        }

        // ── helpers ──
        function imageField(fileName) {
            return document.getElementById('imageFieldTpl').innerHTML.replace('__FILE__', fileName);
        }

        function youtubeId(url) {
            const m = (url || '').trim().match(/(?:youtu\.be\/|[?&]v=|\/embed\/|\/shorts\/|\/live\/)([A-Za-z0-9_-]{11})/);
            if (m) return m[1];
            return /^[A-Za-z0-9_-]{11}$/.test((url || '').trim()) ? url.trim() : '';
        }

        function renumber(wrapId, label) {
            document.querySelectorAll('#' + wrapId + ' > .sp-strand-card').forEach((card, i) => {
                const num = card.querySelector('.sp-video-number');
                const name = card.querySelector('.sp-video-title-row .sp-strand-name');
                if (num) num.textContent = i + 1;
                if (name) name.textContent = label + ' #' + (i + 1);
            });
        }

        // Remove a card. Saved cards are marked for deletion (applied on Save Changes);
        // new unsaved cards are just removed.
        function removeCard(btn, deleteName, message) {
            const card = btn.closest('.sp-strand-card');
            const id = card.dataset.id;
            if (id) {
                if (!confirm(message)) return;
                const holder = card.parentElement.parentElement.querySelector('[id$="Deleted"]');
                const hidden = document.createElement('input');
                hidden.type = 'hidden';
                hidden.name = deleteName;
                hidden.value = id;
                holder.appendChild(hidden);
            }
            const wrap = card.parentElement;
            card.remove();
            if (wrap.id === 'videosWrap') renumber('videosWrap', 'Video');
            if (wrap.id === 'relatedWrap') renumber('relatedWrap', 'Card');
        }

        // ── Academic Setup: add strand ──
        let newStrandCount = 0;
        function addStrand() {
            const i = newStrandCount++;
            const card = document.createElement('div');
            card.className = 'sp-strand-card sp-media-card sp-new-card';
            card.innerHTML = `
                <div class="sp-card-preview"><img src="" alt="" style="visibility:hidden"></div>
                <div class="sp-strand-card-top">
                    <div class="sp-strand-name">New Strand</div>
                    <div class="sp-card-actions">
                        <label class="sp-toggle" title="Offered">
                            <input type="checkbox" name="new_strand[${i}][is_offered]" value="1" checked>
                            <span class="sp-toggle-slider"></span>
                        </label>
                        <button type="button" class="sp-remove-btn" title="Remove" onclick="removeCard(this)">
                            <i class="fa fa-trash"></i>
                        </button>
                    </div>
                </div>
                <div class="sp-grid-2">
                    <div class="sp-field"><label>Strand Code *</label>
                        <input type="text" class="form-control" name="new_strand[${i}][strand_code]" placeholder="e.g. ICT"></div>
                    <div class="sp-field"><label>Track *</label>
                        <select class="form-control" name="new_strand[${i}][track]">
                            <option value="Academic Track">Academic Track</option>
                            <option value="TVL Track">TVL Track</option>
                            <option value="Sports Track">Sports Track</option>
                            <option value="Arts & Design Track">Arts &amp; Design Track</option>
                        </select></div>
                </div>
                <div class="sp-field"><label>Strand Name *</label>
                    <input type="text" class="form-control" name="new_strand[${i}][strand_name]" placeholder="e.g. Information & Communications Technology"></div>
                <div class="sp-field"><label>Category Label</label>
                    <input type="text" class="form-control" name="new_strand[${i}][category_label]" placeholder="e.g. TVL · ICT">
                            </div>   <!-- end of .sp-strand-card-top -->

            <?php
            $trackOptions = ['Academic Track', 'TVL Track', 'Sports Track', 'Arts & Design Track'];
            if ($track !== '' && !in_array($track, $trackOptions, true)) {
                $trackOptions[] = $track;   // keep an unusual saved value selectable
            }
            ?>
            <div class="sp-grid-2">
                <div class="sp-field">
                    <label>Strand Code</label>
                    <input type="text" class="form-control" name="strand_code[<?= $sid ?>]"
                        value="<?= htmlspecialchars($strand['strand_code'] ?? '') ?>">
                </div>
                <div class="sp-field">
                    <label>Track</label>
                    <select class="form-control" name="strand_track[<?= $sid ?>]">
                        <?php foreach ($trackOptions as $opt): ?>
                            <option value="<?= htmlspecialchars($opt) ?>" <?= $opt === $track ? 'selected' : '' ?>>
                                <?= htmlspecialchars($opt) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="sp-field">
                <label>Strand Name</label>
                <input type="text" class="form-control" name="strand_name[<?= $sid ?>]"
                    value="<?= htmlspecialchars($strand['strand_name'] ?? '') ?>">
            </div>

            <div class="sp-field">
                <label>Description (shown on landing page)</label>
                    <textarea class="form-control" rows="3" name="new_strand[${i}][short_description]"></textarea></div>
                ${imageField('new_strand_image_file[' + i + ']')}`;
            document.getElementById('strandsWrap').appendChild(card);
            const msg = document.getElementById('noStrandsMsg');
            if (msg) msg.remove();
            card.querySelector('input[type=text]').focus();
        }

        // ── Strands in Action: add video ──
        let newVideoCount = 0;
        function addVideo() {
            const i = newVideoCount++;
            const card = document.createElement('div');
            card.className = 'sp-strand-card sp-media-card sp-video-card sp-new-card';
            card.innerHTML = `
                <div class="sp-card-preview"><img src="" alt="" style="visibility:hidden"></div>
                <div class="sp-strand-card-top">
                    <div class="sp-video-title-row">
                        <span class="sp-video-number"></span>
                        <span class="sp-strand-name"></span>
                    </div>
                    <div class="sp-card-actions">
                        <label class="sp-toggle" title="Show on landing page">
                            <input type="checkbox" name="new_video[${i}][active]" value="1" checked>
                            <span class="sp-toggle-slider"></span>
                        </label>
                        <button type="button" class="sp-remove-btn" title="Remove" onclick="removeCard(this)">
                            <i class="fa fa-trash"></i>
                        </button>
                    </div>
                </div>
                <div class="sp-field"><label>Title *</label>
                    <input type="text" class="form-control" name="new_video[${i}][title]" placeholder="e.g. A Day in STEM Class"></div>
                <div class="sp-field"><label>YouTube URL *</label>
                    <input type="url" class="form-control sp-yt-input" name="new_video[${i}][url]" placeholder="https://www.youtube.com/watch?v=..."></div>
                <div class="sp-grid-2">
                    <div class="sp-field"><label>Category Label</label>
                        <input type="text" class="form-control" name="new_video[${i}][category]" placeholder="e.g. Academic Track"></div>
                    <div class="sp-field"><label>Duration Label</label>
                        <input type="text" class="form-control" name="new_video[${i}][duration]" placeholder="e.g. 14 min"></div>
                </div>`;
            document.getElementById('videosWrap').appendChild(card);
            renumber('videosWrap', 'Video');
            card.querySelector('input[type=text]').focus();
        }

        // ── Related Strands: add card ──
        let newRelatedCount = 0;
        function addRelated() {
            const key = 'new_' + (newRelatedCount++);
            const card = document.createElement('div');
            card.className = 'sp-strand-card sp-media-card sp-related-card sp-new-card';
            card.innerHTML = `
                <div class="sp-card-preview"><img src="" alt="" style="visibility:hidden"></div>
                <div class="sp-strand-card-top">
                    <div class="sp-video-title-row">
                        <span class="sp-video-number"></span>
                        <span class="sp-strand-name"></span>
                    </div>
                    <button type="button" class="sp-remove-btn" title="Remove card" onclick="removeCard(this)">
                        <i class="fa fa-trash"></i>
                    </button>
                </div>
                <div class="sp-grid-2">
                    <div class="sp-field"><label>Strand Code</label>
                        <input type="text" class="form-control" name="related[${key}][strand_code]" placeholder="e.g. ICT"></div>
                    <div class="sp-field"><label>Tag</label>
                        <input type="text" class="form-control" name="related[${key}][category_label]" placeholder="e.g. TVL · ICT"></div>
                </div>
                <div class="sp-field"><label>Title *</label>
                    <input type="text" class="form-control" name="related[${key}][strand_name]" placeholder="e.g. Information & Communications Technology"></div>
                <div class="sp-field"><label>Description</label>
                    <textarea class="form-control" rows="3" name="related[${key}][related_blurb]"></textarea></div>
                ${imageField('related_image_file[' + key + ']')}`;
            document.getElementById('relatedWrap').appendChild(card);
            renumber('relatedWrap', 'Card');
        }

        // ── Live previews: chosen image file / pasted YouTube link ──
        document.addEventListener('change', function (e) {
            if (!e.target.classList.contains('sp-file-input')) return;
            const file = e.target.files[0];
            const field = e.target.closest('.sp-field');
            const nameEl = field.querySelector('.sp-upload-name');
            const img = e.target.closest('.sp-media-card').querySelector('.sp-card-preview img');
            if (!file) return;
            if (file.size > 5 * 1024 * 1024) {
                showToast('error', 'Image is too large. Maximum size is 5MB.');
                e.target.value = '';
                return;
            }
            nameEl.textContent = file.name;
            const reader = new FileReader();
            reader.onload = ev => { img.src = ev.target.result; img.style.visibility = 'visible'; };
            reader.readAsDataURL(file);
        });

        document.addEventListener('input', function (e) {
            if (!e.target.classList.contains('sp-yt-input')) return;
            const card = e.target.closest('.sp-media-card') || document.querySelector('.sp-why-video');
            const img = card ? card.querySelector('.sp-card-preview img') : null;
            const id = youtubeId(e.target.value);
            e.target.classList.toggle('is-invalid', e.target.value.trim() !== '' && id === '');
            if (!img) return;
            img.style.visibility = id ? 'visible' : 'hidden';
            if (id) img.src = 'https://img.youtube.com/vi/' + id + '/mqdefault.jpg';
        });

        // ── Why It Matters: editable tags ──
        function syncWhyTags() {
            const tags = [...document.querySelectorAll('.why-tag-input')]
                .map(i => i.value.replace(/,/g, ' ').trim())   // commas would split a tag in two
                .filter(v => v !== '');
            document.getElementById('whyTagsHidden').value = tags.join(', ');
        }

        function addWhyTag() {
            const item = document.createElement('div');
            item.className = 'why-tag-item';
            item.style.cssText = 'display:flex; gap:.25rem; align-items:center;';
            item.innerHTML = `
        <input type="text" class="form-control why-tag-input" style="width:190px;" placeholder="New tag">
        <button type="button" class="sp-remove-btn" title="Remove tag"
            onclick="this.parentElement.remove(); syncWhyTags();">
            <i class="fa fa-xmark"></i>
        </button>`;
            document.getElementById('whyTagsWrap').appendChild(item);
            item.querySelector('input').focus();
        }

        document.addEventListener('input', e => {
            if (e.target.classList.contains('why-tag-input')) syncWhyTags();
        });
        document.getElementById('school-profile-form').addEventListener('submit', syncWhyTags);

        // ── Tabs (remembers the last tab after saving) ──
        function openTab(target) {
            document.querySelectorAll('.sp-tab').forEach(t => t.classList.toggle('active', t.dataset.tab === target));
            document.querySelectorAll('.sp-tab-panel').forEach(panel => {
                panel.classList.toggle('d-none', panel.dataset.panel !== target);
            });
            try { sessionStorage.setItem('sp_active_tab', target); } catch (err) { }
        }

        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('.sp-tab').forEach(tab => {
                tab.addEventListener('click', function () { openTab(this.dataset.tab); });
            });
            let saved = null;
            try { saved = sessionStorage.getItem('sp_active_tab'); } catch (err) { }
            if (saved && document.querySelector('.sp-tab[data-tab="' + saved + '"]')) openTab(saved);
        });
    </script>

    <div id="toast-container"></div>

    <?php
    $flash = $_SESSION['flash'] ?? null;
    $currentPage = $_GET['url'] ?? '';
    if ($flash && $flash['page'] === $currentPage):
        unset($_SESSION['flash']);
        ?>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                showToast(<?= json_encode($flash['type']) ?>, <?= json_encode($flash['message']) ?>);
            });
        </script>
    <?php elseif ($flash && $flash['page'] !== $currentPage): ?>
        <?php unset($_SESSION['flash']); ?>
    <?php endif; ?>

    <script>
        // ── School years: add a new one (saved with "Save Changes") ──
        const SUGGEST_START = <?= json_encode($sugStart ?? '') ?>;
        const SUGGEST_END = <?= json_encode($sugEnd ?? '') ?>;
        let newYearCount = 0;
        function addSchoolYear() {
            const i = newYearCount++;
            const row = document.createElement('div');
            row.className = 'sp-year-new';
            row.innerHTML = `
        <div class="sp-field"><label>Start date</label>
            <input type="date" class="form-control" name="new_year[${i}][start_date]" value="${SUGGEST_START}"></div>
        <div class="sp-field"><label>End date</label>
            <input type="date" class="form-control" name="new_year[${i}][end_date]" value="${SUGGEST_END}"></div>
        <label class="sp-year-make-active">
            <input type="checkbox" name="new_year[${i}][make_active]" value="1"> Make this the active year
        </label>
        <button type="button" class="sp-remove-btn" title="Remove" onclick="this.closest('.sp-year-new').remove()">
            <i class="fa fa-trash"></i>
        </button>`;
            document.getElementById('newYears').appendChild(row);
        }
    </script>

    <script defer src="../bootstrap_folder/js/bootstrap.bundle.min.js"></script>
</body>

</html>