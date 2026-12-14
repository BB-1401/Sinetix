/**
 * Sinetix Unified SeatMap Engine (BUILD-GUIDE.md §4)
 * Used across PL-06 (Customer), PT-07 (Walk-in Cashier), AD-06 (Preview), and AD-07A (Admin Real-Time).
 * Pure data-driven renderer: reads layout_json + seats status array.
 */

const STATUS_META = {
    AVAILABLE: {
        label: 'Tersedia',
        bg: '#282a31',
        border: '#434655',
        color: '#e2e2ec',
        icon: 'chair',
        selectable: true,
    },
    SELECTED: {
        label: 'Dipilih',
        bg: '#2563eb',
        border: '#b4c5ff',
        color: '#eeefff',
        icon: 'check',
        selectable: true,
    },
    HELD: {
        label: 'Ditahan',
        bg: 'rgba(255, 185, 95, 0.14)',
        border: '#ffb95f',
        color: '#ffb95f',
        icon: 'schedule',
        selectable: false,
    },
    BOOKED: {
        label: 'Terisi',
        bg: '#0c0e15',
        border: '#282a31',
        color: '#6b7085',
        icon: 'close',
        selectable: false,
    },
    UNAVAILABLE: {
        label: 'Tidak tersedia',
        bg: 'rgba(147, 0, 10, 0.42)',
        border: '#93000a',
        color: '#ffb4ab',
        icon: 'block',
        selectable: false,
    },
};

export class SinetixSeatMap {
    constructor(container, options = {}) {
        this.container = typeof container === 'string' ? document.querySelector(container) : container;
        this.options = {
            mode: options.mode || 'select', // 'select' | 'readonly' | 'preview' | 'editor'
            portal: options.portal || 'customer', // 'customer' | 'staff' | 'admin'
            maxSeats: options.maxSeats || 10,
            pollUrl: options.pollUrl || null,
            pollIntervalMs: options.pollIntervalMs || 4000,
            onSelectionChange: options.onSelectionChange || (() => {}),
            onSeatClick: options.onSeatClick || null,
            onDataUpdate: options.onDataUpdate || (() => {}),
            onToast: options.onToast || (() => {}),
        };

        this.layout = options.layout || null;
        this.seats = options.seats || [];
        this.selectedIds = new Set(options.initialSelectedIds || []);
        this.zoom = 1;
        this.pollTimer = null;
        this.isFirstRender = true;

        if (this.layout && this.seats.length > 0) {
            this.initZoom();
            this.render();
        }
        if (this.options.pollUrl) {
            this.fetchAndRender();
            this.startPolling();
        }
    }

    initZoom() {
        const isMobile = window.innerWidth < 768;
        const gridCols = this.layout?.gridCols || 12;
        if (isMobile && gridCols >= 18) {
            this.zoom = 1.15;
        } else {
            this.zoom = 1;
        }
    }

    setData(layout, seats) {
        this.layout = layout;
        this.seats = seats;

        // Drop selected seats that became HELD/BOOKED/UNAVAILABLE
        const seatById = new Map(seats.map((s) => [Number(s.id), s]));
        let conflictRemoved = [];
        for (const id of [...this.selectedIds]) {
            const seat = seatById.get(Number(id));
            if (!seat || seat.status !== 'AVAILABLE') {
                this.selectedIds.delete(id);
                if (seat) conflictRemoved.push(seat.label);
            }
        }
        if (conflictRemoved.length > 0) {
            this.options.onToast(`Kursi ${conflictRemoved.join(', ')} baru dipilih orang lain. Pilih kursi lain di denah.`);
            this.emitSelection();
        }

        this.render();
    }

    async fetchAndRender() {
        if (!this.options.pollUrl) return;
        try {
            const res = await fetch(this.options.pollUrl, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });
            if (!res.ok) throw new Error('Gagal memuat denah');
            const data = await res.json();
            this.setData(data.layout, data.seats);
            this.options.onDataUpdate(data);
        } catch (err) {
            // Silent retry on next poll
        }
    }

    startPolling() {
        this.stopPolling();
        this.pollTimer = setInterval(() => this.fetchAndRender(), this.options.pollIntervalMs);
    }

    stopPolling() {
        if (this.pollTimer) {
            clearInterval(this.pollTimer);
            this.pollTimer = null;
        }
    }

    getSelectedSeats() {
        const byId = new Map(this.seats.map((s) => [Number(s.id), s]));
        return [...this.selectedIds]
            .map((id) => byId.get(Number(id)))
            .filter(Boolean)
            .sort((a, b) => (a.grid_row - b.grid_row) || (a.grid_col - b.grid_col));
    }

    deselectSeat(seatId) {
        this.selectedIds.delete(Number(seatId));
        this.emitSelection();
        this.render();
    }

    clearSelection() {
        this.selectedIds.clear();
        this.emitSelection();
        this.render();
    }

    emitSelection() {
        this.options.onSelectionChange(this.getSelectedSeats());
    }

    getSeatMetrics() {
        const template = this.layout?.template || 'REGULAR';
        const isStaff = this.options.portal === 'staff';
        if (template === 'PREMIERE') {
            return { w: isStaff ? 56 : 52, h: isStaff ? 46 : 42, gapX: 10, gapY: 16, aisleW: 34, aisleH: 24 };
        }
        if (template === 'IMAX') {
            return { w: isStaff ? 32 : 28, h: isStaff ? 30 : 26, gapX: 4, gapY: 6, aisleW: 22, aisleH: 28 };
        }
        return { w: isStaff ? 40 : 36, h: isStaff ? 38 : 34, gapX: 6, gapY: 10, aisleW: 28, aisleH: 24 };
    }

    render() {
        if (!this.container || !this.layout) return;

        const layout = this.layout;
        const metrics = this.getSeatMetrics();
        const gridCols = layout.gridCols || 12;
        const aislesV = new Set((layout.aislesV || []).map(Number));
        const aislesH = new Set((layout.aislesH || []).map(Number));
        const showRightRowLabel = gridCols >= 16;

        // Group seats by grid_row
        const seatsByRowCol = new Map();
        for (const s of this.seats) {
            seatsByRowCol.set(`${s.grid_row}:${s.grid_col}`, s);
        }

        const totalRows = layout.rows.length;
        const screen = layout.screen || { shape: 'arc', widthPct: 70, heightScale: 1, label: 'LAYAR' };
        const screenHeight = Math.round(34 * (screen.heightScale || 1));

        let html = '';

        // Zoom controls for large maps or mobile
        if (this.options.mode !== 'preview' && gridCols >= 12) {
            html += `
                <div class="flex items-center justify-between gap-2 mb-3 text-xs text-on-surface-variant">
                    <div class="flex items-center gap-1.5">
                        <span class="px-2 py-0.5 rounded bg-surface-container-high border border-outline-variant text-on-surface font-medium">
                            ${layout.template === 'PREMIERE' ? 'Premiere' : (layout.template === 'IMAX' ? 'IMAX' : 'Reguler')}
                        </span>
                        <span class="tabular-nums">${this.seats.length} kursi</span>
                    </div>
                    <div class="flex items-center gap-1">
                        <button type="button" data-zoom="out" class="w-8 h-8 rounded-lg bg-surface-container-high border border-outline-variant hover:bg-surface-container-highest flex items-center justify-center" aria-label="Perkecil denah">
                            <span class="material-symbols-outlined text-base">remove</span>
                        </button>
                        <button type="button" data-zoom="reset" class="px-2.5 h-8 rounded-lg bg-surface-container-high border border-outline-variant hover:bg-surface-container-highest text-xs font-medium">
                            Lihat semua
                        </button>
                        <button type="button" data-zoom="in" class="w-8 h-8 rounded-lg bg-surface-container-high border border-outline-variant hover:bg-surface-container-highest flex items-center justify-center" aria-label="Perbesar denah">
                            <span class="material-symbols-outlined text-base">add</span>
                        </button>
                    </div>
                </div>
            `;
        }

        // Scrollable canvas well
        html += `<div class="bg-surface-container-lowest border border-outline-variant/50 rounded-xl p-4 sm:p-6 overflow-x-auto">`;
        html += `<div class="mx-auto flex flex-col items-center" style="width: max-content; transform: scale(${this.zoom}); transform-origin: top center; transition: transform 120ms ease;">`;

        // Curved cinema screen
        const strokeWidth = screen.thickBorder ? 5 : 3;
        const glowClass = this.isFirstRender ? 'cinema-screen-glow' : '';
        html += `
            <div class="mb-6 flex flex-col items-center w-full" style="width: ${screen.widthPct || 70}%; min-width: 240px;">
                <svg viewBox="0 0 400 ${screenHeight}" class="w-full overflow-visible ${glowClass}" style="height: ${screenHeight}px;">
                    <defs>
                        <linearGradient id="screenGrad-${layout.template}" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="#b4c5ff" stop-opacity="0.35"/>
                            <stop offset="100%" stop-color="#11131a" stop-opacity="0"/>
                        </linearGradient>
                    </defs>
                    <path d="M 10 ${screenHeight - 4} Q 200 4 390 ${screenHeight - 4} L 378 ${screenHeight + 10} Q 200 18 22 ${screenHeight + 10} Z" fill="url(#screenGrad-${layout.template})"/>
                    <path d="M 10 ${screenHeight - 4} Q 200 4 390 ${screenHeight - 4}" fill="none" stroke="#b4c5ff" stroke-width="${strokeWidth}" stroke-linecap="round"/>
                </svg>
                <span class="text-[11px] tracking-[0.25em] font-semibold text-primary mt-1">${screen.label || 'LAYAR'}</span>
            </div>
        `;

        // Seat rows
        html += `<div class="flex flex-col" style="gap: ${metrics.gapY}px;" role="grid" aria-label="Denah kursi studio">`;

        for (let r = 0; r < totalRows; r++) {
            const rowDef = layout.rows[r];
            const gridRow = r + 1;
            const rowLabel = rowDef.label;

            html += `<div class="flex items-center" role="row" style="gap: ${metrics.gapX}px;">`;
            html += `<div class="w-6 text-center text-xs font-semibold text-on-surface-variant tabular-nums shrink-0">${rowLabel}</div>`;

            for (let col = 1; col <= gridCols; col++) {
                const seat = seatsByRowCol.get(`${gridRow}:${col}`);
                if (!seat) {
                    html += `<div style="width: ${metrics.w}px; height: ${metrics.h}px;" class="shrink-0" aria-hidden="true"></div>`;
                } else {
                    const isSelected = this.selectedIds.has(Number(seat.id));
                    const effectiveStatus = isSelected ? 'SELECTED' : (seat.status || 'AVAILABLE');
                    const meta = STATUS_META[effectiveStatus] || STATUS_META.AVAILABLE;
                    const isPrime = seat.seat_zone === 'PRIME';
                    const isRecliner = seat.seat_shape === 'RECLINER';

                    const zoneText = isPrime ? ', zona Prime' : (isRecliner ? ', Recliner' : '');
                    const ariaLabel = `Kursi ${seat.label}${zoneText}, ${meta.label.toLowerCase()}`;

                    const shapeRadius = isRecliner ? '10px 10px 6px 6px' : (seat.seat_shape === 'STADIUM' ? '5px' : '7px');
                    const primeRing = isPrime ? 'box-shadow: inset 0 0 0 1.5px #ffb95f;' : '';
                    const reclinerArms = isRecliner
                        ? `<span class="absolute left-0.5 top-2 bottom-2 w-1 rounded-full bg-current opacity-25"></span><span class="absolute right-0.5 top-2 bottom-2 w-1 rounded-full bg-current opacity-25"></span>`
                        : '';

                    const clickable =
                        (this.options.mode === 'select' && (effectiveStatus === 'AVAILABLE' || effectiveStatus === 'SELECTED')) ||
                        this.options.mode === 'readonly' ||
                        this.options.mode === 'editor';

                    const content = effectiveStatus === 'AVAILABLE'
                        ? `<span class="tabular-nums font-semibold leading-none" style="font-size: ${metrics.w <= 30 ? '9px' : '11px'};">${seat.label}</span>`
                        : `<span class="material-symbols-outlined leading-none" style="font-size: ${metrics.w <= 30 ? '14px' : '17px'};">${meta.icon}</span>`;

                    html += `
                        <button
                            type="button"
                            data-seat-id="${seat.id}"
                            data-seat-label="${seat.label}"
                            data-grid-row="${gridRow}"
                            data-grid-col="${col}"
                            data-status="${effectiveStatus}"
                            role="gridcell"
                            aria-label="${ariaLabel}"
                            aria-pressed="${isSelected ? 'true' : 'false'}"
                            ${clickable ? '' : 'disabled'}
                            class="relative shrink-0 flex flex-col items-center justify-center transition-colors duration-100 ${clickable ? 'cursor-pointer hover:brightness-125' : 'cursor-not-allowed opacity-85'}"
                            style="width:${metrics.w}px;height:${metrics.h}px;border-radius:${shapeRadius};background:${meta.bg};border:1px solid ${meta.border};color:${meta.color};${primeRing}"
                            title="${ariaLabel}"
                        >
                            ${reclinerArms}
                            ${content}
                        </button>
                    `;
                }

                // Vertical aisle after this grid column
                if (aislesV.has(col)) {
                    html += `<div style="width: ${metrics.aisleW}px;" class="shrink-0" aria-hidden="true"></div>`;
                }
            }

            if (showRightRowLabel) {
                html += `<div class="w-6 text-center text-xs font-semibold text-on-surface-variant tabular-nums shrink-0">${rowLabel}</div>`;
            }

            html += `</div>`;

            // Horizontal cross aisle after this row
            if (aislesH.has(gridRow)) {
                html += `
                    <div class="w-full flex items-center gap-3 my-1" style="height: ${metrics.aisleH}px;" aria-hidden="true">
                        <div class="flex-1 border-t border-dashed border-outline-variant"></div>
                        <span class="text-[10px] tracking-[0.2em] uppercase text-on-surface-variant">Lorong</span>
                        <div class="flex-1 border-t border-dashed border-outline-variant"></div>
                    </div>
                `;
            }
        }

        html += `</div>`; // end grid

        // Zone note if PRIME or RECLINER exists
        if ((layout.zones || []).some((z) => z.name === 'PRIME')) {
            html += `
                <div class="mt-4 inline-flex items-center gap-2 px-3 py-1 rounded-full bg-surface-container border border-secondary/50 text-xs text-secondary">
                    <span class="w-3 h-3 rounded-sm border-2 border-secondary inline-block"></span>
                    <span>Zona Prime (Baris J–L, kolom tengah)</span>
                </div>
            `;
        } else if (layout.template === 'PREMIERE') {
            html += `
                <div class="mt-4 inline-flex items-center gap-2 px-3 py-1 rounded-full bg-surface-container border border-secondary/40 text-xs text-secondary">
                    <span class="material-symbols-outlined text-sm">weekend</span>
                    <span>Seluruh kursi Premiere dilengkapi Recliner Tunggal</span>
                </div>
            `;
        }

        html += `</div></div>`; // end inner & canvas

        // Five-state legend (mandatory per DESIGN.md & PRD v2.2)
        html += `
            <div class="mt-4 flex flex-wrap items-center justify-center gap-x-5 gap-y-2 text-xs text-on-surface-variant">
                ${['AVAILABLE', 'SELECTED', 'HELD', 'BOOKED', 'UNAVAILABLE']
                    .map((key) => {
                        const m = STATUS_META[key];
                        return `
                            <div class="flex items-center gap-1.5">
                                <span class="w-5 h-5 rounded flex items-center justify-center" style="background:${m.bg};border:1px solid ${m.border};color:${m.color};">
                                    <span class="material-symbols-outlined text-[13px]">${m.icon}</span>
                                </span>
                                <span>${m.label}</span>
                            </div>
                        `;
                    })
                    .join('')}
            </div>
        `;

        this.container.innerHTML = html;
        this.isFirstRender = false;
        this.bindEvents();
    }

    bindEvents() {
        this.container.querySelectorAll('[data-zoom]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const action = btn.getAttribute('data-zoom');
                if (action === 'in') this.zoom = Math.min(1.6, +(this.zoom + 0.15).toFixed(2));
                if (action === 'out') this.zoom = Math.max(0.65, +(this.zoom - 0.15).toFixed(2));
                if (action === 'reset') this.zoom = 1;
                this.render();
            });
        });

        const buttons = [...this.container.querySelectorAll('button[data-seat-id]')];
        buttons.forEach((btn) => {
            btn.addEventListener('click', () => this.handleSeatClick(btn));
            btn.addEventListener('keydown', (e) => this.handleKeyDown(e, btn, buttons));
        });
    }

    handleSeatClick(btn) {
        const seatId = Number(btn.getAttribute('data-seat-id'));
        const seat = this.seats.find((s) => Number(s.id) === seatId);
        if (!seat) return;

        if (this.options.onSeatClick) {
            this.options.onSeatClick(seat);
            if (this.options.mode !== 'select') return;
        }

        if (this.options.mode !== 'select') return;

        if (this.selectedIds.has(seatId)) {
            this.selectedIds.delete(seatId);
        } else {
            if (this.selectedIds.size >= this.options.maxSeats) {
                this.options.onToast(`Maksimal ${this.options.maxSeats} kursi per pemesanan.`);
                return;
            }
            this.selectedIds.add(seatId);
        }

        this.emitSelection();
        this.render();
    }

    handleKeyDown(e, currentBtn, allButtons) {
        const row = Number(currentBtn.getAttribute('data-grid-row'));
        const col = Number(currentBtn.getAttribute('data-grid-col'));
        let target = null;

        if (e.key === 'ArrowRight') {
            target = allButtons
                .filter((b) => Number(b.getAttribute('data-grid-row')) === row && Number(b.getAttribute('data-grid-col')) > col)
                .sort((a, b) => Number(a.getAttribute('data-grid-col')) - Number(b.getAttribute('data-grid-col')))[0];
        } else if (e.key === 'ArrowLeft') {
            target = allButtons
                .filter((b) => Number(b.getAttribute('data-grid-row')) === row && Number(b.getAttribute('data-grid-col')) < col)
                .sort((a, b) => Number(b.getAttribute('data-grid-col')) - Number(a.getAttribute('data-grid-col')))[0];
        } else if (e.key === 'ArrowDown') {
            const nextRows = allButtons.filter((b) => Number(b.getAttribute('data-grid-row')) > row);
            if (nextRows.length) {
                const minRow = Math.min(...nextRows.map((b) => Number(b.getAttribute('data-grid-row'))));
                target = nextRows
                    .filter((b) => Number(b.getAttribute('data-grid-row')) === minRow)
                    .sort((a, b) => Math.abs(Number(a.getAttribute('data-grid-col')) - col) - Math.abs(Number(b.getAttribute('data-grid-col')) - col))[0];
            }
        } else if (e.key === 'ArrowUp') {
            const prevRows = allButtons.filter((b) => Number(b.getAttribute('data-grid-row')) < row);
            if (prevRows.length) {
                const maxRow = Math.max(...prevRows.map((b) => Number(b.getAttribute('data-grid-row'))));
                target = prevRows
                    .filter((b) => Number(b.getAttribute('data-grid-row')) === maxRow)
                    .sort((a, b) => Math.abs(Number(a.getAttribute('data-grid-col')) - col) - Math.abs(Number(b.getAttribute('data-grid-col')) - col))[0];
            }
        }

        if (target) {
            e.preventDefault();
            target.focus();
        }
    }
}

window.SinetixSeatMap = SinetixSeatMap;
