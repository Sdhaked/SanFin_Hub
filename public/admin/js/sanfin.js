document.addEventListener('DOMContentLoaded', () => {
    const body = document.body;
    document.querySelectorAll('[data-sidebar-toggle]').forEach((button) => {
        button.addEventListener('click', () => body.classList.toggle('sf-menu-open'));
    });
    document.querySelectorAll('[data-sidebar-close], .sf-mobile-backdrop').forEach((element) => {
        element.addEventListener('click', () => body.classList.remove('sf-menu-open'));
    });

    document.querySelectorAll('[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!window.confirm(form.dataset.confirm || 'Are you sure?')) event.preventDefault();
        });
    });

    document.querySelectorAll('[data-entity-dependent]').forEach((dependentSelect) => {
        const entitySelect = dependentSelect.closest('form')?.querySelector('[data-entity-select]');
        if (!entitySelect) return;

        const filterOptions = (resetInvalid = false) => {
            const entityId = entitySelect.value;

            Array.from(dependentSelect.options).forEach((option) => {
                const optionEntityId = option.dataset.entity;
                const matches = !optionEntityId || !entityId || optionEntityId === entityId;
                option.hidden = !matches;
                option.disabled = !matches;
            });

            const selectedOption = dependentSelect.selectedOptions[0];
            if (resetInvalid && selectedOption?.dataset.entity && selectedOption.dataset.entity !== entityId) {
                dependentSelect.value = '';
            }
        };

        entitySelect.addEventListener('change', () => filterOptions(true));
        filterOptions();
    });

    const sourceSelect = document.querySelector('[data-item-select]');
    const qtyInput = document.querySelector('[data-quantity]');
    const rateInput = document.querySelector('[data-unit-price]');
    const totalOutput = document.querySelector('[data-line-total]');
    const updateLineTotal = () => {
        if (!totalOutput || !qtyInput || !rateInput) return;
        const total = (Number(qtyInput.value) || 0) * (Number(rateInput.value) || 0);
        totalOutput.textContent = new Intl.NumberFormat('en-IE', { style: 'currency', currency: 'EUR' }).format(total);
    };
    sourceSelect?.addEventListener('change', () => {
        const option = sourceSelect.selectedOptions[0];
        if (option?.dataset.rate) rateInput.value = option.dataset.rate;
        updateLineTotal();
    });
    qtyInput?.addEventListener('input', updateLineTotal);
    rateInput?.addEventListener('input', updateLineTotal);
    updateLineTotal();

    document.querySelectorAll('[data-autohide]').forEach((alert) => {
        window.setTimeout(() => bootstrap.Alert.getOrCreateInstance(alert).close(), 5000);
    });
});
