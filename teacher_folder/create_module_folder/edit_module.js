/* ============================================================
   EDIT MODULE (TEACHER)
   ------------------------------------------------------------
   Loads AFTER create_module.js and reuses its builders
   (addLesson, buildBlockElement, addQuizQuestion, ...), so the
   edit modal looks and behaves exactly like the create modal.

   Flow:
   1. Teacher clicks "Edit module" (⋮ menu or pencil button).
   2. We fetch ?url=get_module_for_edit&module_id=X (JSON).
   3. The modal is rebuilt with every lesson and block prefilled.
   4. Submit posts to ?url=update_module using the same field
      shape as the create form, with module index fixed at 0:
        module_title[0], lesson_id[0][les], lesson_title[0][les],
        blocks[0][les][block][...], block_image[0][les][block][img]
      plus existing image paths so untouched images are kept.

   Only lessons the teacher actually changed are marked
   "dirty" and rebuilt on the server. Untouched lessons keep
   their content rows (and the student answers linked to them).
============================================================ */

const EDIT_LOAD_URL = '/learning_management/public/?url=get_module_for_edit&module_id=';

/* ------------------------------------------------------------
   Make create_module.js's renumberAll() also rename the edit
   form, so every add / remove / move keeps names in sync.
------------------------------------------------------------ */
(function patchRenumber() {
    const original = window.renumberAll;
    window.renumberAll = function () {
        if (typeof original === 'function') original();
        renumberEditForm();
    };
})();

/* ============================================================
   CARD MENU (⋮) + EDIT BUTTONS
============================================================ */
function closeAllCardMenus() {
    document.querySelectorAll('.card-menu-wrap.open').forEach(wrap => {
        wrap.classList.remove('open');
        const t = wrap.querySelector('.card-menu-toggle');
        if (t) t.setAttribute('aria-expanded', 'false');
    });
}

document.addEventListener('click', function (e) {
    const toggle = e.target.closest('.card-menu-toggle');
    if (toggle) {
        const wrap = toggle.closest('.card-menu-wrap');
        const willOpen = !wrap.classList.contains('open');
        closeAllCardMenus();
        if (willOpen) {
            wrap.classList.add('open');
            toggle.setAttribute('aria-expanded', 'true');
        }
        return;
    }

    const editBtn = e.target.closest('.btn-edit-module');
    if (editBtn) {
        e.preventDefault();
        closeAllCardMenus();
        openEditModule(editBtn.dataset.moduleId);
        return;
    }

    if (!e.target.closest('.card-menu')) closeAllCardMenus();
});

document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') closeAllCardMenus();
});

/* ============================================================
   OPEN / LOAD
============================================================ */
function setEditSaveDisabled(disabled) {
    const btn = document.getElementById('saveEditModuleBtn');
    if (btn) btn.disabled = disabled;
}

function showEditState(kind, message) {
    const body = document.getElementById('editModuleBody');
    const icon = kind === 'error' ? 'fa-triangle-exclamation' : 'fa-spinner fa-spin';
    body.innerHTML = `
    <div class="edit-state ${kind}">
      <i class="fa ${icon}"></i>
      <p style="margin:0;"></p>
    </div>`;
    body.querySelector('p').textContent = message;
}

async function openEditModule(moduleId) {
    const modalEl = document.getElementById('editModuleModal');
    if (!modalEl || !moduleId) return;

    showEditState('loading', 'Loading module…');
    setEditSaveDisabled(true);
    bootstrap.Modal.getOrCreateInstance(modalEl).show();

    try {
        const res = await fetch(EDIT_LOAD_URL + encodeURIComponent(moduleId), { credentials: 'same-origin' });
        const json = await res.json();
        if (!json.success) throw new Error(json.message || 'Could not load this module.');
        renderEditForm(json.module);
        setEditSaveDisabled(false);
    } catch (err) {
        showEditState('error', err.message || 'Could not load this module. Please try again.');
    }
}

/* ============================================================
   RENDER
============================================================ */
function renderEditForm(mod) {
    const body = document.getElementById('editModuleBody');
    body.innerHTML = `
    <input type="hidden" name="module_id">

    <div class="edit-notice">
      <i class="fa fa-circle-info" style="margin-top:2px;"></i>
      <span>Nothing is saved until you click <strong>Save changes</strong>.
      If you change a lesson's content, student answers already given for the quizzes and games in that lesson may be reset.</span>
    </div>

    <div class="card-parent-box module-item active edit-module-item">
      <span class="edit-module-number"></span><br>

      <label style="margin: 0 0 0.3rem;">Module Title *</label>
      <input type="text" class="module-title-input form-control" placeholder="Enter module title">
      <div class="invalid-feedback">Please enter a module title.</div>

      <label style="margin: 1rem 0 0.3rem;">Module Description</label>
      <textarea class="module-description-input form-control" placeholder="Brief description of this module"></textarea>

      <button type="button" class="btn-add-lesson" onclick="addLesson(this)">
        <i class="fa fa-plus"></i> Add Lesson
      </button>

      <div class="lessons-wrap"></div>
    </div>`;

    body.querySelector('input[name="module_id"]').value = mod.id;
    const numberEl = body.querySelector('.edit-module-number');
    if (mod.number) numberEl.textContent = 'Module ' + mod.number;
    else numberEl.remove();

    body.querySelector('.module-title-input').value = mod.title || '';
    body.querySelector('.module-description-input').value = mod.description || '';

    const addLessonBtn = body.querySelector('.btn-add-lesson');
    const lessonsWrap = body.querySelector('.lessons-wrap');

    (mod.lessons || []).forEach(lesson => {
        addLesson(addLessonBtn);
        const lessonEl = lessonsWrap.lastElementChild;
        lessonEl.dataset.lessonId = lesson.id;
        lessonEl.dataset.dirty = '0';
        lessonEl.querySelector('.lesson-title-input').value = lesson.title || '';
        lessonEl.querySelector('.lesson-topic-input').value = lesson.topic || '';

        lessonEl.querySelector('.lesson-visible-input').checked = Number(lesson.is_visible) !== 0;
        syncLessonLock(lessonEl); 

        const blockList = lessonEl.querySelector('.block-list');
        (lesson.blocks || []).forEach(b => {
            if (!BLOCK_META[b.type]) return; // unknown/legacy type — skip
            const el = buildBlockElement(b.type);
            blockList.appendChild(el);
            fillBlock(el, b);
        });
        ensureInsertRows(blockList);
    });

    // open only the first lesson so the modal isn't a wall of fields
    lessonsWrap.querySelectorAll(':scope > .lesson-item').forEach((l, i) => {
        l.classList.toggle('collapsed', i !== 0);
    });

    renumberAll();
}

/* ---------- block fillers ---------- */
function setBlockField(el, field, value) {
    const input = el.querySelector(`.block-fields > [data-field="${field}"]`);
    if (input) input.value = value ?? '';
}

function setRowFields(row, attr, values) {
    Object.keys(values).forEach(key => {
        const input = row.querySelector(`[${attr}="${key}"]`);
        if (input) input.value = values[key] ?? '';
    });
}

function addButtonAfter(el, wrapSelector) {
    const wrap = el.querySelector(wrapSelector);
    return wrap ? wrap.nextElementSibling : null;
}

function hiddenXInput(xfield, value) {
    const input = document.createElement('input');
    input.type = 'hidden';
    input.dataset.xfield = xfield;
    input.value = value || '';
    return input;
}

// show an already-uploaded image in an upload slot; removing the
// preview clears the hidden "keep this image" inputs too
function showExistingPreview(row, src, hiddenInputs) {
    const uploadBox = row.querySelector('.image-upload-box');
    const preview = row.querySelector('.image-preview');
    if (!uploadBox || !preview) return;
    preview.querySelector('.preview-img').src = src;
    uploadBox.style.display = 'none';
    preview.style.display = 'flex';
    preview.querySelector('.remove-preview-btn').addEventListener('click', () => {
        hiddenInputs.forEach(i => { i.value = ''; });
    });
}

function fillBlock(el, b) {
    switch (b.type) {
        case 'text': {
            setBlockField(el, 'heading', b.heading);
            setBlockField(el, 'key_idea', b.key_idea);
            const clean = sanitizeRichText(b.text || '');
            el.querySelector('.rte-editor').innerHTML = clean;
            setBlockField(el, 'text', clean);
            break;
        }

        case 'image': {
            setBlockField(el, 'image_title', b.image_title);
            const wrap = el.querySelector('.image-items-wrap');
            const addBtn = el.querySelector('.btn-add-image');
            const images = b.images || [];
            if (images.length) {
                wrap.innerHTML = ''; // drop the empty slot buildBlockElement seeded
                images.forEach(img => {
                    addImageItem(addBtn);
                    const row = wrap.lastElementChild;
                    const pathInput = hiddenXInput('path', img.path);
                    const nameInput = hiddenXInput('name', img.name);
                    row.append(pathInput, nameInput);
                    showExistingPreview(row, img.path, [pathInput, nameInput]);
                });
            }
            break;
        }

        case 'video':
            setBlockField(el, 'video_title', b.video_title);
            setBlockField(el, 'video_url', b.video_url);
            break;

        case 'quiz': {
            setBlockField(el, 'quiz_title', b.quiz_title);
            setBlockField(el, 'quiz_instructions', b.quiz_instructions);
            if (b.quiz_passing_score) setBlockField(el, 'quiz_passing_score', b.quiz_passing_score);
            const addBtn = addButtonAfter(el, '.questions-wrap');
            (b.questions || []).forEach(q => {
                addQuizQuestion(addBtn);
                setRowFields(el.querySelector('.questions-wrap').lastElementChild, 'data-qfield', q);
            });
            setBlockField(el, 'duration_minutes', b.duration_minutes);
            updateQuizPassingInfo(el);
            break;
        }

        case 'activity': {
            setBlockField(el, 'activity_title', b.activity_title);
            setBlockField(el, 'activity_instructions', b.activity_instructions);
            setBlockField(el, 'activity_points', b.activity_points);
            const addBtn = addButtonAfter(el, '.questions-wrap');
            (b.questions || []).forEach(q => {
                addActivityQuestion(addBtn);
                const row = el.querySelector('.questions-wrap').lastElementChild;
                setRowFields(row, 'data-qfield', q);
                toggleActivityQuestionType(row.querySelector('[data-qfield="type"]'));
            });
            break;
        }

        case 'flashcard': {
            const addBtn = addButtonAfter(el, '.cards-wrap');
            (b.cards || []).forEach(c => {
                addFlashcard(addBtn);
                setRowFields(el.querySelector('.cards-wrap').lastElementChild, 'data-cfield', c);
            });
            break;
        }

        case 'drag_drop': {
            setBlockField(el, 'dragdrop_title', b.dragdrop_title);
            setBlockField(el, 'dragdrop_instructions', b.dragdrop_instructions);
            setBlockField(el, 'duration_minutes', b.duration_minutes);

            const catIdByLabel = {};
            const catBtn = addButtonAfter(el, '.categories-wrap');
            (b.categories || []).forEach(c => {
                addDragDropCategory(catBtn);
                const row = el.querySelector('.categories-wrap').lastElementChild;
                setRowFields(row, 'data-catfield', { label: c.label });
                catIdByLabel[c.label] = row.dataset.catId;
            });
            refreshDragDropItemSelects(el);

            const itemBtn = addButtonAfter(el, '.items-wrap');
            (b.items || []).forEach(item => {
                addDragDropItem(itemBtn);
                const row = el.querySelector('.items-wrap').lastElementChild;
                setRowFields(row, 'data-itemfield', { label: item.label, description: item.description });
                const select = row.querySelector('[data-itemfield="cat_id"]');
                if (catIdByLabel[item.category]) select.value = catIdByLabel[item.category];
            });
            break;
        }

        case 'arrange_steps': {
            setBlockField(el, 'arrange_title', b.arrange_title);
            setBlockField(el, 'arrange_category', b.arrange_category);
            setBlockField(el, 'arrange_instructions', b.arrange_instructions);
            setBlockField(el, 'duration_minutes', b.duration_minutes);
            const addBtn = addButtonAfter(el, '.steps-wrap');
            (b.steps || []).forEach(text => {
                addArrangeStep(addBtn);
                setRowFields(el.querySelector('.steps-wrap').lastElementChild, 'data-stepfield', { text });
            });
            break;
        }

        case 'connect_pairs': {
            setBlockField(el, 'connect_title', b.connect_title);
            setBlockField(el, 'connect_left_label', b.connect_left_label);
            setBlockField(el, 'connect_right_label', b.connect_right_label);
            setBlockField(el, 'connect_instructions', b.connect_instructions);
            setBlockField(el, 'duration_minutes', b.duration_minutes);
            const addBtn = addButtonAfter(el, '.pairs-wrap');
            (b.pairs || []).forEach(p => {
                addConnectPair(addBtn);
                setRowFields(el.querySelector('.pairs-wrap').lastElementChild, 'data-pairfield', {
                    left_text: p.left, right_text: p.right
                });
            });
            break;
        }
    }
    setBlockField(el, 'max_attempts', b.max_attempts);
}

/* ---------- keep only simple formatting tags from saved HTML ---------- */
const RTE_ALLOWED_TAGS = ['B', 'STRONG', 'I', 'EM', 'U', 'S', 'STRIKE', 'UL', 'OL', 'LI', 'BR', 'P', 'DIV', 'SPAN'];
const RTE_DROP_TAGS = ['SCRIPT', 'STYLE', 'IFRAME', 'OBJECT', 'EMBED', 'LINK', 'META'];

function sanitizeRichText(html) {
    const doc = new DOMParser().parseFromString(`<div>${html}</div>`, 'text/html');
    const root = doc.body.firstElementChild;

    (function clean(node) {
        Array.from(node.childNodes).forEach(child => {
            if (child.nodeType === Node.ELEMENT_NODE) {
                if (RTE_DROP_TAGS.includes(child.tagName)) { child.remove(); return; }
                clean(child);
                if (!RTE_ALLOWED_TAGS.includes(child.tagName)) {
                    child.replaceWith(...child.childNodes); // keep the text, drop the tag
                    return;
                }
                Array.from(child.attributes).forEach(a => child.removeAttribute(a.name));
            } else if (child.nodeType !== Node.TEXT_NODE) {
                child.remove();
            }
        });
    })(root);

    return root.innerHTML;
}

/* ============================================================
   DIRTY TRACKING — only changed lessons get rebuilt
============================================================ */
function markLessonDirty(target) {
    if (target.closest('.lesson-visibility')) return;   // NEW
    const lessonEl = target.closest('#editModuleForm .lesson-item');
    if (lessonEl) lessonEl.dataset.dirty = '1';
}

document.addEventListener('input', e => markLessonDirty(e.target));
document.addEventListener('change', e => markLessonDirty(e.target));
document.addEventListener('click', e => {
    // any button inside a lesson's body (add/move/delete block, add question,
    // remove image, toolbar formatting...) changes the content
    const btn = e.target.closest('button');
    if (btn && btn.closest('#editModuleForm .lesson-collapse-body')) markLessonDirty(btn);
}, true);

/* ============================================================
   RENUMBER — names for the edit form (module index fixed at 0)
============================================================ */
function renumberEditForm() {
    const moduleEl = document.querySelector('#editModuleForm .edit-module-item');
    if (!moduleEl) return;

    moduleEl.querySelector('.module-title-input').name = 'module_title[0]';
    moduleEl.querySelector('.module-description-input').name = 'module_description[0]';

    moduleEl.querySelectorAll('.lessons-wrap > .lesson-item').forEach((lessonEl, lesIdx) => {
        lessonEl.querySelector('.lesson-index-label').textContent = `Lesson ${lesIdx + 1}`;
        lessonEl.querySelector('.lesson-title-input').name = `lesson_title[0][${lesIdx}]`;
        lessonEl.querySelector('.lesson-topic-input').name = `lesson_topic[0][${lesIdx}]`;

        const vis = lessonEl.querySelector('.lesson-visible-input');
        if (vis) vis.name = `lesson_visible[0][${lesIdx}]`;

        let idInput = lessonEl.querySelector(':scope > input.lesson-id-input');
        if (!idInput) {
            idInput = document.createElement('input');
            idInput.type = 'hidden';
            idInput.className = 'lesson-id-input';
            lessonEl.prepend(idInput);
        }
        idInput.value = lessonEl.dataset.lessonId || '';
        idInput.name = `lesson_id[0][${lesIdx}]`;

        let dirtyInput = lessonEl.querySelector(':scope > input.lesson-dirty-input');
        if (!dirtyInput) {
            dirtyInput = document.createElement('input');
            dirtyInput.type = 'hidden';
            dirtyInput.className = 'lesson-dirty-input';
            lessonEl.prepend(dirtyInput);
        }
        // new lessons (no id) are always saved in full
        dirtyInput.value = (!lessonEl.dataset.lessonId || lessonEl.dataset.dirty === '1') ? '1' : '0';
        dirtyInput.name = `lesson_dirty[0][${lesIdx}]`;

        lessonEl.querySelectorAll('.block-list > .block').forEach((blockEl, blockIdx) => {
            nameEditBlockFields(blockEl, lesIdx, blockIdx);
        });
    });
}

function nameEditBlockFields(blockEl, lesIdx, blockIdx) {
    const prefix = `blocks[0][${lesIdx}][${blockIdx}]`;
    const body = blockEl.querySelector(':scope > .block-body');
    const type = blockEl.dataset.type;

    let typeInput = body.querySelector(':scope > input[data-field="__type"]');
    if (!typeInput) {
        typeInput = document.createElement('input');
        typeInput.type = 'hidden';
        typeInput.dataset.field = '__type';
        body.appendChild(typeInput);
    }
    typeInput.name = `${prefix}[type]`;
    typeInput.value = type;

    body.querySelectorAll(':scope > .block-fields > [data-field]').forEach(input => {
        input.name = `${prefix}[${input.dataset.field}]`;
    });

    blockEl.querySelectorAll('.question-row').forEach((row, i) => {
        row.querySelectorAll('[data-qfield]').forEach(input => {
            input.name = `${prefix}[questions][${i}][${input.dataset.qfield}]`;
        });
    });

    blockEl.querySelectorAll('.card-row').forEach((row, i) => {
        row.querySelectorAll('[data-cfield]').forEach(input => {
            input.name = `${prefix}[cards][${i}][${input.dataset.cfield}]`;
        });
    });

    if (type === 'image') {
        blockEl.querySelectorAll('.block-fields > .image-items-wrap > .image-item').forEach((row, i) => {
            const file = row.querySelector('[data-ifield="image_file"]');
            if (file) file.name = `block_image[0][${lesIdx}][${blockIdx}][${i}]`;
            row.querySelectorAll('[data-xfield]').forEach(input => {
                input.name = `${prefix}[existing_images][${i}][${input.dataset.xfield}]`;
            });
        });
    }

    blockEl.querySelectorAll('.category-row').forEach((row, i) => {
        let catIdInput = row.querySelector('input[data-catfield="cat_id"]');
        if (!catIdInput) {
            catIdInput = document.createElement('input');
            catIdInput.type = 'hidden';
            catIdInput.dataset.catfield = 'cat_id';
            row.appendChild(catIdInput);
        }
        catIdInput.value = row.dataset.catId;
        row.querySelectorAll('[data-catfield]').forEach(input => {
            input.name = `${prefix}[categories][${i}][${input.dataset.catfield}]`;
        });
    });

    blockEl.querySelectorAll('.item-row').forEach((row, i) => {
        row.querySelectorAll('[data-itemfield]').forEach(input => {
            input.name = `${prefix}[items][${i}][${input.dataset.itemfield}]`;
        });
    });

    blockEl.querySelectorAll('.step-row').forEach((row, i) => {
        const label = row.querySelector('.step-order-label');
        if (label) label.textContent = 'Step ' + (i + 1);
        row.querySelectorAll('[data-stepfield]').forEach(input => {
            input.name = `${prefix}[steps][${i}][${input.dataset.stepfield}]`;
        });
    });

    blockEl.querySelectorAll('.pair-row').forEach((row, i) => {
        const label = row.querySelector('.pair-order-label');
        if (label) label.textContent = 'Pair ' + (i + 1);
        row.querySelectorAll('[data-pairfield]').forEach(input => {
            input.name = `${prefix}[pairs][${i}][${input.dataset.pairfield}]`;
        });
    });
}

/* ============================================================
   SUBMIT / RESET
============================================================ */
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('editModuleForm');
    const modalEl = document.getElementById('editModuleModal');

    if (form) {
        form.addEventListener('submit', function (e) {
            const titleInput = form.querySelector('.module-title-input');
            if (!titleInput || !titleInput.value.trim()) {
                e.preventDefault();
                if (titleInput) {
                    titleInput.classList.add('is-invalid');
                    titleInput.focus();
                }
                return;
            }
            titleInput.classList.remove('is-invalid');

            // an existing lesson with a blank title gets deleted on save — confirm first
            const blankExisting = Array.from(form.querySelectorAll('.lesson-item[data-lesson-id]'))
                .filter(l => !l.querySelector('.lesson-title-input').value.trim());
            if (blankExisting.length &&
                !confirm(`${blankExisting.length} existing lesson(s) have no title and will be deleted. Continue?`)) {
                e.preventDefault();
                return;
            }

            renumberAll(); // final sync of every input name

            const btn = document.getElementById('saveEditModuleBtn');
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Saving…';
            }
        });
    }

    if (modalEl) {
        modalEl.addEventListener('hidden.bs.modal', function () {
            document.getElementById('editModuleBody').innerHTML = '';
            const btn = document.getElementById('saveEditModuleBtn');
            if (btn) {
                btn.disabled = true;
                btn.textContent = 'Save changes';
            }
        });
    }

    // clean ?updated=1 from the URL so a refresh doesn't re-show the toast
    const url = new URL(window.location.href);
    if (url.searchParams.has('updated')) {
        url.searchParams.delete('updated');
        window.history.replaceState({}, '', url);
    }
});