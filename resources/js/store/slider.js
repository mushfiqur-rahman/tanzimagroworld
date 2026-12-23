/**
 * Previous and next buttons for the scrolling rows. Touch screens simply swipe.
 * Buttons in data-slider-buttons hide while everything already fits.
 */
export function setUpSliders() {
    document.querySelectorAll('[data-slider]').forEach((box) => {
        const row = box.querySelector('.slider');
        const move = (direction) => {
            const end = row.scrollLeft + row.clientWidth >= row.scrollWidth - 4;
            const left = direction > 0 && end ? 0 : row.scrollLeft + direction * row.clientWidth;
            row.scrollTo({ left: direction < 0 && row.scrollLeft < 4 ? row.scrollWidth : left });
        };
        const buttons = box.querySelector('[data-slider-buttons]');
        if (buttons) {
            new ResizeObserver(() => buttons.classList.toggle('invisible', row.scrollWidth <= row.clientWidth + 4)).observe(row);
        }
        box.querySelectorAll('[data-move]').forEach((button) =>
            button.addEventListener('click', () => move(Number(button.dataset.move))),
        );
    });
}
