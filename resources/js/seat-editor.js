/**
 * Sinetix Admin Studio Layout Editor (AD-06)
 * Uses SinetixSeatMap renderer for 100% visual parity with Customer & Staff portals (BR-23).
 */
import { SinetixSeatMap } from './seatmap.js';

window.initSeatEditor = function initSeatEditor(config) {
    const canvasEl = document.getElementById('seat-editor-canvas');
    const summaryEl = document.getElementById('seat-editor-summary');
    const errorEl = document.getElementById('seat-editor-errors');
    const saveBtn = document.getElementById('btn-save-layout');

    let layout = structuredClone(config.layout);
    let inactiveLabels = new Set(config.inactiveLabels || []);
    const ranges = config.ranges;
    const isLocked = Boolean(config.isLocked);
    let previewMode = 'edit'; // 'edit' | 'preview-desktop' | 'preview-mobile'

    function rowLabel(idx) {
        const letters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        return idx < 26 ? letters[idx] : letters[Math.floor(idx / 26) - 1] + letters[idx % 26];
    }

    function expandSeats() {
        const seats = [];
        let idCounter = 1;
        const zones = layout.zones || [];

        layout.rows.forEach((row, rIdx) => {
            const gridRow = rIdx + 1;
            const offset = Number(row.offset || 0);
            for (let n = 1; n <= Number(row.seats); n++) {
                const gridCol = offset + n;
                const label = `${row.label}${n}`;
                let zone = layout.template === 'PREMIERE' ? 'RECLINER' : 'STANDARD';
                for (const z of zones) {
                    if (row.label >= z.rowFrom && row.label <= z.rowTo && gridCol >= z.colFrom && gridCol <= z.colTo) {
                        zone = z.name;
                    }
                }
                const isInactive = inactiveLabels.has(label);
                seats.push({
                    id: idCounter++,
                    label,
                    row_label: row.label,
                    seat_number: n,
                    grid_row: gridRow,
                    grid_col: gridCol,
                    seat_shape: row.shape || 'SQUARE',
                    seat_zone: zone,
                    status: isInactive ? 'UNAVAILABLE' : 'AVAILABLE',
                });
            }
        });
        return seats;
    }

    function validateClient() {
        const errs = [];
        const rCount = layout.rows.length;
        if (rCount < ranges.min_rows || rCount > ranges.max_rows) {
            errs.push(`${layout.template} membutuhkan ${ranges.min_rows}–${ranges.max_rows} baris. Atur ulang jumlah baris.`);
        }
        for (const r of layout.rows) {
            if (r.seats < ranges.min_cols || r.seats > ranges.max_cols) {
                errs.push(`${layout.template} membutuhkan ${ranges.min_cols}–${ranges.max_cols} kursi per baris.`);
                break;
            }
        }
        const seats = expandSeats();
        const activeCount = seats.filter((s) => s.status === 'AVAILABLE').length;
        if (activeCount < 1) {
            errs.push('Studio harus memiliki minimal 1 kursi aktif.');
        }

        if (errorEl) {
            if (errs.length) {
                errorEl.innerHTML = errs.map((e) => `<p>• ${e}</p>`).join('');
                errorEl.classList.remove('hidden');
            } else {
                errorEl.innerHTML = '';
                errorEl.classList.add('hidden');
            }
        }
        if (saveBtn) {
            saveBtn.disabled = isLocked || errs.length > 0;
        }
        if (summaryEl) {
            summaryEl.textContent = `Total ${seats.length} kursi (${activeCount} aktif, ${seats.length - activeCount} nonaktif)`;
        }
        return errs;
    }

    const map = new SinetixSeatMap(canvasEl, {
        mode: isLocked ? 'readonly' : 'editor',
        portal: 'admin',
        layout,
        seats: expandSeats(),
        onSeatClick: (seat) => {
            if (isLocked || previewMode !== 'edit') return;
            if (inactiveLabels.has(seat.label)) {
                inactiveLabels.delete(seat.label);
            } else {
                inactiveLabels.add(seat.label);
            }
            rerender();
        },
    });

    function rerender() {
        validateClient();
        map.setData(layout, expandSeats());
    }

    // Bind property inputs
    const rowsInput = document.getElementById('prop-rows');
    const colsInput = document.getElementById('prop-cols');
    const aisleVInput = document.getElementById('prop-aisles-v');
    const aisleHInput = document.getElementById('prop-aisles-h');

    function rebuildUniformRows() {
        const numRows = Math.max(1, Number(rowsInput?.value || layout.rows.length));
        const numCols = Math.max(1, Number(colsInput?.value || layout.gridCols));
        const shape = layout.template === 'PREMIERE' ? 'RECLINER' : (layout.template === 'IMAX' ? 'STADIUM' : 'SQUARE');

        layout.gridCols = numCols;
        const newRows = [];
        for (let i = 0; i < numRows; i++) {
            let seats = numCols;
            let offset = 0;
            if (layout.template === 'IMAX') {
                if (i <= 2) seats = Math.max(ranges.min_cols, numCols - 6);
                else if (i <= 6) seats = Math.max(ranges.min_cols, numCols - 2);
                offset = Math.floor((numCols - seats) / 2);
            }
            newRows.push({ label: rowLabel(i), seats, offset, shape });
        }
        layout.rows = newRows;
        rerender();
    }

    if (rowsInput) rowsInput.addEventListener('change', rebuildUniformRows);
    if (colsInput) colsInput.addEventListener('change', rebuildUniformRows);
    if (aisleVInput) {
        aisleVInput.addEventListener('change', () => {
            layout.aislesV = aisleVInput.value
                .split(',')
                .map((v) => parseInt(v.trim(), 10))
                .filter((n) => !Number.isNaN(n) && n >= 1 && n < layout.gridCols);
            rerender();
        });
    }
    if (aisleHInput) {
        aisleHInput.addEventListener('change', () => {
            layout.aislesH = aisleHInput.value
                .split(',')
                .map((v) => parseInt(v.trim(), 10))
                .filter((n) => !Number.isNaN(n) && n >= 1 && n < layout.rows.length);
            rerender();
        });
    }

    // Reset to template
    document.getElementById('btn-reset-template')?.addEventListener('click', () => {
        if (isLocked) return;
        layout = structuredClone(config.defaultTemplate);
        inactiveLabels.clear();
        if (rowsInput) rowsInput.value = layout.rows.length;
        if (colsInput) colsInput.value = layout.gridCols;
        if (aisleVInput) aisleVInput.value = (layout.aislesV || []).join(', ');
        if (aisleHInput) aisleHInput.value = (layout.aislesH || []).join(', ');
        rerender();
    });

    // Mode toggles (Edit / Preview Desktop / Preview Mobile)
    document.querySelectorAll('[data-editor-mode]').forEach((btn) => {
        btn.addEventListener('click', () => {
            previewMode = btn.getAttribute('data-editor-mode');
            document.querySelectorAll('[data-editor-mode]').forEach((b) => {
                b.classList.remove('bg-primary-container', 'text-on-primary-container');
                b.classList.add('bg-surface-container-high', 'text-on-surface-variant');
            });
            btn.classList.add('bg-primary-container', 'text-on-primary-container');
            btn.classList.remove('bg-surface-container-high', 'text-on-surface-variant');

            if (previewMode === 'preview-mobile') {
                canvasEl.style.maxWidth = '390px';
                canvasEl.style.margin = '0 auto';
            } else {
                canvasEl.style.maxWidth = 'none';
                canvasEl.style.margin = '0';
            }
        });
    });

    // Save layout via PUT /admin/api/studios/{id}/layout
    saveBtn?.addEventListener('click', async () => {
        if (isLocked) return;
        const errs = validateClient();
        if (errs.length > 0) return;

        saveBtn.disabled = true;
        saveBtn.textContent = 'Menyimpan...';
        try {
            const res = await fetch(config.saveUrl, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': config.csrfToken,
                },
                body: JSON.stringify({
                    layout_json: layout,
                    inactive_labels: [...inactiveLabels],
                }),
            });
            const data = await res.json();
            if (!res.ok) {
                alert(data.message || 'Gagal menyimpan denah.');
            } else {
                window.location.reload();
            }
        } catch (err) {
            alert('Terjadi kesalahan jaringan saat menyimpan denah.');
        } finally {
            saveBtn.disabled = false;
            saveBtn.textContent = 'Simpan Denah';
        }
    });

    validateClient();
};
