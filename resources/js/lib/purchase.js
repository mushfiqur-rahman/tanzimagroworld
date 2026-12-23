const taka = (amount) => `৳${Math.round(amount).toLocaleString('en-IN')}`;
const number = (input) => Number(input?.value) || 0;

/** Adds up a purchase while it is typed. The server works everything out again. */
export function setUpPurchase() {
    const form = document.querySelector('[data-purchase]');
    if (!form) return;

    const update = () => {
        let total = number(form.elements.other_cost);
        form.querySelectorAll('[data-row]').forEach((row) => {
            const line = number(row.querySelector('[data-line]'));
            const qty = number(row.querySelector('[data-qty]'));
            row.querySelector('[data-each]').textContent = line && qty ? `${taka(line / qty)} each` : '';
            total += line;
        });
        form.querySelector('[data-total]').textContent = taka(total);
        form.querySelector('[data-due]').textContent = taka(Math.max(0, total - number(form.elements.paid)));
    };
    form.addEventListener('input', update);
    // Runs after the click that removed a line.
    form.addEventListener('click', () => setTimeout(update));
    update();
}
