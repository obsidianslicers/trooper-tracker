// The +/- on an accordion card's header follows its section. Delegated (Bootstrap's collapse
// events bubble), so cards added later and sections opened from script flip it too.
function setIcon(collapseEl, open) {
    const icon = collapseEl.closest('.card')?.querySelector('.collapse-icon');
    if (!icon) return;
    icon.classList.toggle('fa-minus', open);
    icon.classList.toggle('fa-plus', !open);
}

document.addEventListener('show.bs.collapse', (event) => setIcon(event.target, true));
document.addEventListener('hide.bs.collapse', (event) => setIcon(event.target, false));

// An accordion card's title (components/accordion-card.blade.php) is a role="button" span, so
// Enter and Space don't click it by themselves.
document.addEventListener('keydown', (event) => {
    if (event.key !== 'Enter' && event.key !== ' ') return;
    const toggle = event.target instanceof Element && event.target.closest('.accordion-card-toggle');
    if (!toggle) return;
    event.preventDefault();
    toggle.click();
});
