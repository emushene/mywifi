document.querySelectorAll('[data-mobile-menu] a').forEach((link) => {
    link.addEventListener('click', () => {
        const menu = link.closest('details');

        if (menu) {
            menu.removeAttribute('open');
        }
    });
});

document.addEventListener('click', (event) => {
    if (!(event.target instanceof Element)) {
        return;
    }

    document.querySelectorAll('[data-mobile-menu][open]').forEach((menu) => {
        if (!menu.contains(event.target)) {
            menu.removeAttribute('open');
        }
    });
});

document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') {
        return;
    }

    document.querySelectorAll('[data-mobile-menu][open]').forEach((menu) => {
        menu.removeAttribute('open');

        const summary = menu.querySelector('summary');
        if (summary instanceof HTMLElement) {
            summary.focus();
        }
    });
});

const pricingCalculator = document.querySelector('[data-pricing-calculator]');

if (pricingCalculator) {
    const routerInput = pricingCalculator.querySelector('[data-pricing-routers]');
    const pppoeInput = pricingCalculator.querySelector('[data-pricing-pppoe]');
    const staticIpInput = pricingCalculator.querySelector('[data-pricing-static]');
    const baseOutput = pricingCalculator.querySelector('[data-pricing-base]');
    const addOnsOutput = pricingCalculator.querySelector('[data-pricing-addons]');
    const totalOutput = pricingCalculator.querySelector('[data-pricing-total]');

    if (routerInput && pppoeInput && staticIpInput && baseOutput && addOnsOutput && totalOutput) {
        const formatKes = (amount) => `KES ${new Intl.NumberFormat('en-KE', {
            maximumFractionDigits: 0,
        }).format(amount)}`;

        const countValue = (input) => {
            const value = Number.parseInt(input.value, 10);

            return Number.isFinite(value) ? Math.max(0, value) : 0;
        };

        const updatePricing = () => {
            const routerCount = Math.max(1, countValue(routerInput));
            const routerPrice = routerCount === 1
                ? 250
                : routerCount === 2
                    ? 400
                    : routerCount === 3
                        ? 600
                        : routerCount === 4
                            ? 700
                            : 1000;
            const addOnPrice = (countValue(pppoeInput) * 15) + (countValue(staticIpInput) * 25);

            baseOutput.textContent = formatKes(routerPrice);
            addOnsOutput.textContent = formatKes(addOnPrice);
            totalOutput.textContent = formatKes(routerPrice + addOnPrice);
        };

        [routerInput, pppoeInput, staticIpInput].forEach((input) => {
            input.addEventListener('input', updatePricing);
            input.addEventListener('change', updatePricing);
        });

        updatePricing();
    }
}

document.addEventListener('click', async (event) => {
    const target = event.target instanceof Element ? event.target : null;
    if (!target) {
        return;
    }

    const copyBtn = target.closest('[data-copy-text]');
    if (copyBtn instanceof HTMLElement) {
        const text = copyBtn.getAttribute('data-copy-text') || '';
        if (!text) {
            return;
        }

        try {
            await navigator.clipboard.writeText(text);
            const original = copyBtn.dataset.originalText || copyBtn.textContent || 'Copy';
            copyBtn.dataset.originalText = original;
            copyBtn.textContent = 'Copied!';
            setTimeout(() => {
                copyBtn.textContent = original;
            }, 1500);
        } catch {
            // Clipboard unavailable in restricted webview.
        }
        return;
    }

    const confirmTrigger = target.closest('[data-inline-confirm]');
    if (confirmTrigger instanceof HTMLElement) {
        const form = confirmTrigger.closest('form');
        const box = form?.querySelector('[data-confirm-box]');
        if (box instanceof HTMLElement) {
            confirmTrigger.classList.add('hidden');
            box.classList.remove('hidden');
        }
        return;
    }

    const cancelTrigger = target.closest('[data-confirm-cancel]');
    if (cancelTrigger instanceof HTMLElement) {
        const form = cancelTrigger.closest('form');
        const trigger = form?.querySelector('[data-inline-confirm]');
        const box = form?.querySelector('[data-confirm-box]');
        if (trigger instanceof HTMLElement && box instanceof HTMLElement) {
            box.classList.add('hidden');
            trigger.classList.remove('hidden');
        }
    }
});
