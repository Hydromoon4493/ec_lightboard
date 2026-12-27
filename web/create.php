<?php
    //require __DIR__ . '/includes/auth/require_login.php';
    include 'includes/layout/navbar.php';
?>

<link rel="stylesheet" href="includes/css/style.css?v=2">
<link rel="stylesheet" href="includes/css/create.css?v=8">

<main class="bodyDefult create-page">
    <h1>Create a Picture for the Lightboard!</h1>
    <p>Pick a color, then click or drag across the board to paint.</p>

    <div class="create-layout">

        <!-- Board -->
        <div class="create-card board-card">
            <div class="board-grid" id="lights" aria-label="Lightboard canvas"></div>
        </div>

        <!-- Tools -->
        <aside class="create-card tools-card">

            <section>
                <h2>Colors</h2>

                <div class="palette" id="palette">
                    <?php
                        $colors = [
                            '#ff0000', '#ff8000', '#ffbf00', '#ffff00', '#80ff00',
                            '#00ff00', '#00ff80', '#00ffff', '#0080ff', '#0000ff',
                            '#8000ff', '#bf00ff', '#ff00ff', '#ff0080', '#ff80c0',
                            '#804000', '#808080', '#c0c0c0', '#ffe0c0', '#ffffff',
                        ];

                        foreach ($colors as $c):
                    ?>
                        <button
                            type="button"
                            class="swatch"
                            data-color="<?= htmlspecialchars($c, ENT_QUOTES, 'UTF-8') ?>"
                            style="background-color: <?= htmlspecialchars($c, ENT_QUOTES, 'UTF-8') ?>"
                            aria-label="Color <?= htmlspecialchars($c, ENT_QUOTES, 'UTF-8') ?>">
                        </button>
                    <?php endforeach; ?>
                </div>

                <label class="custom-color">
                    Edit selected color
                    <input type="color" id="colorPicker" value="#ff0000">
                </label>
            </section>

            <section>
                <h2>Tools</h2>

                <div class="tool-buttons">
                    <div class="bg-status">
                        Current background
                        <span class="bg-status__value">
                            <span class="bg-status__swatch" id="bgSwatch"></span>
                            <span id="bgLabel">Off</span>
                        </span>
                    </div>

                    <div class="tool-row">
                        <div class="brush-field" id="brushField">
                            <button type="button" class="tool-button brush-button" id="brushBtn"
                                    aria-label="Brush size: 1 wide" aria-expanded="false" aria-controls="brushMenu">
                                Brush Size
                                <span class="brush-dot" style="--size: 1"></span>
                                <span class="brush-arrow" aria-hidden="true"></span>
                            </button>

                            <div class="brush-menu" id="brushMenu" hidden>
                                <?php foreach ([1, 2, 3, 5, 8, 12] as $size): ?>
                                    <button type="button" class="brush-option" data-size="<?= $size ?>"
                                            aria-label="<?= $size ?> wide"
                                            aria-pressed="<?= $size === 1 ? 'true' : 'false' ?>">
                                        <span class="brush-dot" style="--size: <?= $size ?>"></span>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <button type="button" class="tool-button" id="bgBtn">
                            Set Background
                        </button>

                        <button type="button" class="tool-button" id="eraserBtn">
                            Eraser
                        </button>

                        <button type="button" class="tool-button" id="clearBtn">
                            Clear Board
                        </button>
                    </div>
                </div>
            </section>

            <section class="save-section">
                <h2>Save</h2>

                <div class="tool-buttons">
                    <label class="name-field">
                        Display Name
                        <input
                            type="text"
                            id="displayName"
                            maxlength="45"
                            placeholder="Enter a display name">
                    </label>

                    <button
                        type="button"
                        class="tool-button tool-button--primary"
                        id="saveBtn">
                        Save and Upload Image
                    </button>

                    <div class="save-message" id="saveMessage" hidden></div>
                </div>
            </section>

        </aside>
    </div>
</main>

<script>
    const COLS = 48;
    const ROWS = 48;

    const lights  = document.getElementById('lights');
    const palette = document.getElementById('palette');
    const picker  = document.getElementById('colorPicker');
    const eraser  = document.getElementById('eraserBtn');

    const brushField = document.getElementById('brushField');
    const brushBtn   = document.getElementById('brushBtn');
    const brushMenu  = document.getElementById('brushMenu');

    let brushSize = 1;
    let currColor = null;
    let selectedSwatch = null;
    let painting = false;
    let bgColor = null;

    const bgSwatch = document.getElementById('bgSwatch');
    const bgLabel  = document.getElementById('bgLabel');

    // Build the 48 x 48 board.
    lights.style.setProperty('--cols', COLS);

    for (let i = 0; i < COLS * ROWS; i++) {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.tabIndex = -1;
        lights.appendChild(btn);
    }

    const cells = [...lights.children];

    // Paint a circle of cells around the pointer, sized by the brush.
    // The eraser uses this too. Anything past the board edge is skipped.
    function paint(cell) {
        if (!cell || cell.parentElement !== lights) return;

        const size   = brushSize;
        const index  = cells.indexOf(cell);
        const offset = Math.floor((size - 1) / 2);
        const top    = Math.floor(index / COLS) - offset;
        const left   = index % COLS - offset;
        const center = (size - 1) / 2;
        const radius = size / 2 - 0.1;   // the 0.1 keeps the 3-wide brush from being a full square

        for (let row = Math.max(top, 0); row < Math.min(top + size, ROWS); row++) {
            for (let col = Math.max(left, 0); col < Math.min(left + size, COLS); col++) {
                if (Math.hypot(row - top - center, col - left - center) <= radius) {
                    paintCell(cells[row * COLS + col]);
                }
            }
        }
    }

    // Paint one board cell using the currently selected color.
    function paintCell(cell) {
        cell.style.backgroundColor = currColor ?? '';

        if (currColor) {
            cell.dataset.color = currColor;
        } else {
            delete cell.dataset.color;
        }
    }

    // Click and drag painting.
    lights.addEventListener('pointerdown', (e) => {
        e.preventDefault();

        painting = true;
        paint(e.target.closest('button'));
    });

    lights.addEventListener('pointermove', (e) => {
        if (!painting) return;

        paint(
            document.elementFromPoint(e.clientX, e.clientY)?.closest('button')
        );
    });

    document.addEventListener('pointerup', () => {
        painting = false;
    });

    document.addEventListener('pointercancel', () => {
        painting = false;
    });

    lights.addEventListener('dragstart', (e) => {
        e.preventDefault();
    });

    // Brush size dropdown.
    function toggleBrushMenu(open) {
        brushMenu.hidden = !open;
        brushBtn.setAttribute('aria-expanded', open);
    }

    brushBtn.addEventListener('click', () => toggleBrushMenu(brushMenu.hidden));

    brushMenu.addEventListener('click', (e) => {
        const option = e.target.closest('.brush-option');
        if (!option) return;

        brushSize = Number(option.dataset.size);

        for (const other of brushMenu.children) {
            other.setAttribute('aria-pressed', other === option);
        }

        brushBtn.querySelector('.brush-dot').style.setProperty('--size', brushSize);
        brushBtn.setAttribute('aria-label', 'Brush size: ' + option.getAttribute('aria-label'));

        toggleBrushMenu(false);
        brushBtn.focus();
    });

    // Close the menu on an outside click or Escape.
    document.addEventListener('pointerdown', (e) => {
        if (!brushField.contains(e.target)) toggleBrushMenu(false);
    });

    brushField.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !brushMenu.hidden) {
            toggleBrushMenu(false);
            brushBtn.focus();
        }
    });

    // Select a palette color.
    function selectSwatch(swatch) {
        if (!swatch) return;

        selectedSwatch?.classList.remove('is-selected');
        eraser.classList.remove('is-selected');

        selectedSwatch = swatch;
        swatch.classList.add('is-selected');

        currColor = swatch.dataset.color;
        picker.value = currColor;
    }

    palette.addEventListener('click', (e) => {
        const swatch = e.target.closest('.swatch');

        if (swatch) {
            selectSwatch(swatch);
        }
    });

    // Custom color picker edits the selected swatch.
    picker.addEventListener('input', () => {
        if (!selectedSwatch) {
            selectSwatch(palette.querySelector('.swatch'));
        }

        selectedSwatch.dataset.color = picker.value;
        selectedSwatch.style.backgroundColor = picker.value;
        currColor = picker.value;
    });

    // Eraser tool.
    eraser.addEventListener('click', () => {
        selectedSwatch?.classList.remove('is-selected');

        selectedSwatch = null;
        eraser.classList.add('is-selected');
        currColor = null;
    });

    // Set the board background.
    function setBackground(color) {
        bgColor = color;

        if (color) {
            lights.style.setProperty('--board-bg', color);
        } else {
            lights.style.removeProperty('--board-bg');
        }

        bgSwatch.style.backgroundColor = color ?? '';
        bgLabel.textContent = color ? color.toUpperCase() : 'Off';
    }

    document.getElementById('bgBtn').addEventListener('click', () => {
        setBackground(currColor);
    });

    // Clear the board.
    document.getElementById('clearBtn').addEventListener('click', () => {
        if (!confirm('Clear the whole board?')) return;

        for (const cell of lights.children) {
            cell.style.backgroundColor = '';
            delete cell.dataset.color;
        }

        setBackground(null);
    });

    // Save elements.
    const saveBtn   = document.getElementById('saveBtn');
    const nameInput = document.getElementById('displayName');
    const saveMsg   = document.getElementById('saveMessage');

    function showMessage(message, type) {
        saveMsg.textContent = message;
        saveMsg.className = 'save-message ' + type;
        saveMsg.hidden = false;
    }

    // Convert the board into a 48 x 48 PNG.
    function boardToPng() {
        const canvas = document.createElement('canvas');

        canvas.width = COLS;
        canvas.height = ROWS;

        const ctx = canvas.getContext('2d');

        ctx.fillStyle = bgColor ?? '#000000';
        ctx.fillRect(0, 0, COLS, ROWS);

        [...lights.children].forEach((cell, i) => {
            if (!cell.dataset.color) return;

            ctx.fillStyle = cell.dataset.color;

            ctx.fillRect(
                i % COLS,
                Math.floor(i / COLS),
                1,
                1
            );
        });

        return new Promise(resolve => {
            canvas.toBlob(resolve, 'image/png');
        });
    }

    const saveErrors = {
        error: 'There was a problem saving the display.',
        too_large: 'The image is too large.',
        invalid: 'The image could not be read.'
    };

    // Upload the PNG to the custom display handler.
    saveBtn.addEventListener('click', async () => {
        const name = nameInput.value.trim();

        if (!name) {
            showMessage('Please enter a display name.', 'error');
            nameInput.focus();
            return;
        }

        saveBtn.disabled = true;
        saveBtn.textContent = 'Saving...';

        try {
            const png = await boardToPng();

            if (!png) {
                throw new Error('Could not create PNG.');
            }

            const form = new FormData();

            form.append('name', name);
            form.append('image', png, 'creation.png');

            const res = await fetch(
                'includes/lightboard/displays/custom_upload_db.php',
                {
                    method: 'POST',
                    body: form
                }
            );

            const status = new URL(res.url).searchParams.get('upload');

            if (status === 'success') {
                showMessage(
                    `"${name}" saved! You can find it under Custom Displays.`,
                    'success'
                );

                nameInput.value = '';
            } else {
                showMessage(
                    saveErrors[status] ?? 'Could not save. Are you logged in?',
                    'error'
                );
            }

        } catch (err) {
            console.error('Lightboard save error:', err);
            showMessage('Could not reach the server.', 'error');

        } finally {
            saveBtn.disabled = false;
            saveBtn.textContent = 'Upload Image';
        }
    });

    // Keep the board column sized to the tools card.
    const layout = document.querySelector('.create-layout');
    const toolsCard = document.querySelector('.tools-card');

    const resizeObserver = new ResizeObserver(() => {
        layout.style.setProperty(
            '--board-col',
            toolsCard.offsetHeight + 'px'
        );
    });

    resizeObserver.observe(toolsCard);

    // Start with the first color selected.
    selectSwatch(palette.querySelector('.swatch'));
</script>

<?php
    include 'includes/layout/footer.php';
?>
