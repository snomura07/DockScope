const detailPanel = document.getElementById('detail-panel');
const nodeCards = document.querySelectorAll('[data-node-card]');

if (detailPanel && nodeCards.length > 0) {
    const detailStatus = detailPanel.querySelector('[data-detail-status]');
    const fieldMap = ['name', 'shortId', 'image', 'ports', 'networks', 'volumes', 'relatedContainers'];

    const renderValue = (value) => {
        if (Array.isArray(value)) {
            return value.length > 0 ? value.join(', ') : 'なし';
        }

        return value || 'なし';
    };

    nodeCards.forEach((card) => {
        card.addEventListener('click', () => {
            const node = JSON.parse(card.dataset.node || '{}');

            nodeCards.forEach((item) => item.classList.remove('is-selected'));
            card.classList.add('is-selected');

            fieldMap.forEach((field) => {
                const target = detailPanel.querySelector(`[data-detail="${field}"]`);

                if (target) {
                    target.textContent = renderValue(node[field]);
                }
            });

            if (detailStatus) {
                detailStatus.textContent = node.status || 'unknown';
                detailStatus.classList.toggle('is-running', node.statusKey === 'running');
                detailStatus.classList.toggle('is-stopped', node.statusKey !== 'running');
            }
        });
    });
}
