// Only on ordinary member pages; no controls added to an active assessment.
const backToTop = document.querySelector('[data-sg-back-to-top]');
if (backToTop) {
    const target = document.querySelector('#main');
    let queued = false;
    const update = () => {
        queued = false;
        const visible = window.scrollY >= Math.max(400, window.innerHeight * .65);
        // Never hide a focused control on a manual upward scroll.
        backToTop.hidden = !visible && document.activeElement !== backToTop;
    };
    const schedule = () => { if (!queued) { queued = true; requestAnimationFrame(update); } };
    window.addEventListener('scroll', schedule, { passive: true });
    window.addEventListener('resize', schedule);
    window.addEventListener('pageshow', schedule);
    backToTop.addEventListener('blur', schedule);
    backToTop.addEventListener('click', () => {
        target?.focus({ preventScroll: true });
        window.scrollTo({ top: 0, behavior: 'instant' });
        schedule();
    });
    update();
}
