const detailPanel = document.getElementById('detail-panel');
const nodeCards = document.querySelectorAll('[data-node-card]');
const viewport = document.querySelector('[data-workspace-viewport]');
const stage = document.querySelector('[data-workspace-stage]');
const zoomInButton = document.querySelector('[data-zoom-in]');
const zoomOutButton = document.querySelector('[data-zoom-out]');
const zoomResetButton = document.querySelector('[data-zoom-reset]');

if (detailPanel && nodeCards.length > 0) {
    const detailKind = detailPanel.querySelector('[data-detail-kind]');
    const detailTitle = detailPanel.querySelector('[data-detail-title]');
    const detailBadge = detailPanel.querySelector('[data-detail-badge]');
    const detailSummary = detailPanel.querySelector('[data-detail-summary]');
    const detailFields = detailPanel.querySelector('[data-detail-fields]');

    const renderDetail = (node) => {
        if (detailKind) {
            detailKind.textContent = (node.kind || 'object').toUpperCase();
        }

        if (detailTitle) {
            detailTitle.textContent = node.title || 'unknown';
        }

        if (detailBadge) {
            detailBadge.textContent = node.badge || 'n/a';
            detailBadge.className = `detail-status is-${node.tone || 'stopped'}`;
        }

        if (detailSummary) {
            detailSummary.textContent = node.summary || '';
        }

        if (detailFields) {
            detailFields.innerHTML = '';

            (node.fields || []).forEach((field) => {
                const row = document.createElement('div');
                const term = document.createElement('dt');
                const description = document.createElement('dd');

                term.textContent = field.label || '';
                description.textContent = field.value || 'なし';
                row.append(term, description);
                detailFields.appendChild(row);
            });
        }
    };

    nodeCards.forEach((card) => {
        card.addEventListener('click', () => {
            const node = JSON.parse(card.dataset.node || '{}');

            nodeCards.forEach((item) => item.classList.remove('is-selected'));
            card.classList.add('is-selected');
            renderDetail(node);
        });
    });
}

if (viewport && stage) {
    const state = {
        scale: 1,
        x: 0,
        y: 0,
        dragging: false,
        pointerId: null,
        originX: 0,
        originY: 0,
    };

    const clamp = (value, min, max) => Math.min(Math.max(value, min), max);

    const applyTransform = () => {
        stage.style.transform = `translate(${state.x}px, ${state.y}px) scale(${state.scale})`;

        if (zoomResetButton) {
            zoomResetButton.textContent = `${Math.round(state.scale * 100)}%`;
        }
    };

    const updateZoom = (delta) => {
        state.scale = clamp(state.scale + delta, 0.65, 1.5);
        applyTransform();
    };

    viewport.addEventListener('pointerdown', (event) => {
        if (event.target.closest('[data-node-card]')) {
            return;
        }

        state.dragging = true;
        state.pointerId = event.pointerId;
        state.originX = event.clientX - state.x;
        state.originY = event.clientY - state.y;
        viewport.classList.add('is-dragging');
        viewport.setPointerCapture(event.pointerId);
    });

    viewport.addEventListener('pointermove', (event) => {
        if (!state.dragging || state.pointerId !== event.pointerId) {
            return;
        }

        state.x = event.clientX - state.originX;
        state.y = event.clientY - state.originY;
        applyTransform();
    });

    const endDrag = (event) => {
        if (state.pointerId !== event.pointerId) {
            return;
        }

        state.dragging = false;
        state.pointerId = null;
        viewport.classList.remove('is-dragging');
    };

    viewport.addEventListener('pointerup', endDrag);
    viewport.addEventListener('pointercancel', endDrag);
    viewport.addEventListener('wheel', (event) => {
        event.preventDefault();
        updateZoom(event.deltaY < 0 ? 0.08 : -0.08);
    }, { passive: false });

    zoomInButton?.addEventListener('click', () => updateZoom(0.1));
    zoomOutButton?.addEventListener('click', () => updateZoom(-0.1));
    zoomResetButton?.addEventListener('click', () => {
        state.scale = 1;
        state.x = 0;
        state.y = 0;
        applyTransform();
    });

    applyTransform();
}
