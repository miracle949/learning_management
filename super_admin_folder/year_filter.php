<?php
// Needs: $academicYears, $selectedYear, $ayPage (the ?url= slug of the current page)
$curLabel = $selectedYear['label'] ?? 'Select year';
$curIsCurrent = !empty($selectedYear['is_current']);
?>
<style>
    .ay-filter {
        display: flex;
        align-items: center;
        gap: 12px;
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, .06), 0 1px 2px rgba(0, 0, 0, .04);
        margin: 0;
    }

    .ay-filter:hover {
        border-color: var(--neon-cyan);
        box-shadow: 0 0 0 3px rgba(0, 119, 204, .10);
    }

    .ay-filter .ay-icon {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        background: rgba(0, 119, 204, .08);
        color: var(--neon-cyan);
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .ay-dd {
        position: relative;
        padding: 0;
        min-width: 230px;
    }

    .ay-dd-btn {
        display: flex;
        align-items: center;
        gap: 12px;
        width: 100%;
        background: transparent;
        border: none;
        padding: 8px 14px 8px 8px;
        cursor: pointer;
        text-align: left;
    }

    .ay-dd .ay-text {
        flex: 1;
        display: block;
    }

    .ay-dd .ay-text label {
        display: block;
        font-size: 11px;
        font-weight: 600;
        color: #6b7280;
        text-transform: uppercase;
        letter-spacing: .06em;
        margin: 0;
        cursor: pointer;
    }

    .ay-value {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 14px;
        font-weight: 700;
        color: #1a1a1a;
    }

    .ay-badge {
        font-style: normal;
        font-size: 10.5px;
        font-weight: 600;
        color: #16a34a;
        background: #e3f8ea;
        border-radius: 20px;
        padding: 1px 8px;
    }

    .ay-caret {
        font-size: 11px;
        color: var(--neon-cyan);
        transition: transform .2s;
    }

    .ay-dd.open .ay-caret {
        transform: rotate(180deg);
    }

    .ay-dd-menu {
        display: none;
        position: absolute;
        top: calc(100% + 8px);
        left: 0;
        right: 0;
        z-index: 50;
        list-style: none;
        margin: 0;
        padding: 6px;
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, .12);
    }

    .ay-dd.open .ay-dd-menu {
        display: block;
    }

    .ay-dd-menu a {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 10px 12px;
        border-radius: 10px;
        font-size: 14px;
        font-weight: 600;
        color: #374151;
        text-decoration: none;
    }

    .ay-dd-menu a span {
        flex: 1;
    }

    .ay-dd-menu a:hover {
        background: #f1f5f9;
    }

    .ay-dd-menu a.selected {
        background: rgba(0, 119, 204, .08);
        color: var(--neon-cyan);
    }

    .ay-dd-menu a .fa-check {
        font-size: 12px;
    }
</style>

<div class="ay-filter ay-dd" id="ayDd">
    <button type="button" class="ay-dd-btn" id="ayDdBtn">
        <span class="ay-icon"><i class="fa fa-calendar-alt"></i></span>
        <span class="ay-text">
            <label>School Year</label>
            <span class="ay-value">
                <?= htmlspecialchars($curLabel) ?>
                <?php if ($curIsCurrent): ?><em class="ay-badge">Current</em><?php endif; ?>
            </span>
        </span>
        <i class="fa fa-chevron-down ay-caret"></i>
    </button>

    <ul class="ay-dd-menu">
        <?php foreach ($academicYears as $ay):
            $isSel = $selectedYear && (int) $selectedYear['id'] === (int) $ay['id'];
            ?>
            <li>
                <a href="/learning_management/public/?url=<?= htmlspecialchars($ayPage) ?>&ay=<?= (int) $ay['id'] ?>"
                    class="<?= $isSel ? 'selected' : '' ?>">
                    <span><?= htmlspecialchars($ay['label']) ?></span>
                    <?php if (!empty($ay['is_current'])): ?><em class="ay-badge">Current</em><?php endif; ?>
                    <?php if ($isSel): ?><i class="fa fa-check"></i><?php endif; ?>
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