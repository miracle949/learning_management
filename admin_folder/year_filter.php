<?php
// Expects: $academicYears, $selectedYear, $ayPage (the ?url= value of the current page)
$curLabel = $selectedYear['label'] ?? 'Select year';
$curIsCurrent = !empty($selectedYear['is_current']);
$extra = isset($_GET['active_tab']) ? '&active_tab=' . urlencode($_GET['active_tab']) : '';
?>
<style>
    .ay-dd {
        position: relative;
    }

    .ay-dd-btn {
        display: flex;
        align-items: center;
        gap: 12px;
        background: #fff;
        border: 1px solid var(--border);
        border-radius: 16px;
        padding: 10px 16px;
        cursor: pointer;
        text-align: left;
        box-shadow: 0 1px 3px rgba(0, 0, 0, .06);
    }

    .ay-icon {
        width: 40px;
        height: 40px;
        border-radius: 12px;
        background: rgba(0, 119, 204, .08);
        color: var(--neon-cyan);
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .ay-text {
        display: flex;
        flex-direction: column;
    }

    .ay-text label {
        font-size: 11px;
        font-weight: 600;
        letter-spacing: .06em;
        text-transform: uppercase;
        color: var(--text-dim);
        margin: 0;
        cursor: pointer;
    }

    .ay-value {
        font-size: 16px;
        font-weight: 700;
        color: #1a1a1a;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .ay-badge {
        font-style: normal;
        font-size: 11px;
        font-weight: 600;
        background: #dcfce7;
        color: #16a34a;
        border-radius: 20px;
        padding: 2px 10px;
    }

    .ay-caret {
        color: var(--neon-cyan);
        font-size: 12px;
        transition: transform .2s;
    }

    .ay-dd.open .ay-caret {
        transform: rotate(180deg);
    }

    .ay-dd-menu {
        display: none;
        position: absolute;
        right: 0;
        top: calc(100% + 8px);
        z-index: 50;
        min-width: 100%;
        margin: 0;
        padding: 6px;
        list-style: none;
        background: #fff;
        border: 1px solid var(--border);
        border-radius: 14px;
        box-shadow: 0 8px 24px rgba(0, 0, 0, .12);
    }

    .ay-dd.open .ay-dd-menu {
        display: block;
    }

    .ay-dd-menu a {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 10px 12px;
        border-radius: 10px;
        text-decoration: none;
        color: #1a1a1a;
        font-size: 14px;
        font-weight: 500;
        white-space: nowrap;
    }

    .ay-dd-menu a:hover,
    .ay-dd-menu a.selected {
        background: rgba(0, 119, 204, .08);
        color: var(--neon-cyan);
    }
</style>

<div class="ay-filter ay-dd" id="ayDd">
    <button type="button" class="ay-dd-btn" id="ayDdBtn">
        <span class="ay-icon"><i class="fa fa-calendar-alt"></i></span>
        <span class="ay-text">
            <label>School Year</label>
            <span class="ay-value">
                <?= htmlspecialchars($curLabel) ?>
                <?php if ($curIsCurrent): ?><em class="ay-badge">Current</em>
                <?php endif; ?>
            </span>
        </span>
        <i class="fa fa-chevron-down ay-caret"></i>
    </button>

    <ul class="ay-dd-menu">
        <?php foreach ($academicYears as $ay):
            $isSel = $selectedYear && (int) $selectedYear['id'] === (int) $ay['id'];
            ?>
            <li>
                <a href="/learning_management/public/?url=<?= htmlspecialchars($ayPage) ?>&ay=<?= (int) $ay['id'] ?><?= $extra ?>"
                    class="<?= $isSel ? 'selected' : '' ?>">
                    <span>
                        <?= htmlspecialchars($ay['label']) ?>
                    </span>
                    <?php if (!empty($ay['is_current'])): ?><em class="ay-badge">Current</em>
                    <?php endif; ?>
                    <?php if ($isSel): ?><i class="fa fa-check"></i>
                    <?php endif; ?>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
</div>

<script>
    (function () {
        const dd = document.getElementById('ayDd');
        document.getElementById('ayDdBtn').addEventListener('click', e => {
            e.stopPropagation();
            dd.classList.toggle('open');
        });
        document.addEventListener('click', () => dd.classList.remove('open'));
    })();
</script>