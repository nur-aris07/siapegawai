// F5 presentation only: reuse the existing controls and listeners, never duplicate IDs or requests.
const heading = document.querySelector('.f5-task-heading');
const exam = document.querySelector('#member-exam, #demo-exam, #qq-exam');
if (heading && exam) {
    const narrow = window.matchMedia('(max-width: 760px)');
    const navigatorPanel = exam.querySelector('.f5-task-navigator');
    const details = navigatorPanel?.querySelector('[data-f5-navigator]');
    const pane = exam.querySelector('.member-exam-pane, .exam-pane');
    const status = exam.querySelector('.f5-task-status');
    const originalStatusParent = status?.parentElement;
    const originalStatusNext = status?.nextSibling;
    const originalNavParent = navigatorPanel?.parentElement;
    const originalNavNext = navigatorPanel?.nextSibling;
    function stickyFit() {
        heading.classList.toggle('f5-compact-sticky', narrow.matches && window.innerHeight >= 660 && heading.getBoundingClientRect().height <= Math.min(156, window.innerHeight * .24));
    }
    function reflow() {
        const focused = document.activeElement;
        const inMovedControl = navigatorPanel?.contains(focused) || status?.contains(focused);
        if (narrow.matches) {
            if (navigatorPanel && pane) pane.before(navigatorPanel);
            if (details) details.open = Boolean(inMovedControl && navigatorPanel?.contains(focused));
            if (status) heading.append(status);
        } else {
            if (navigatorPanel && originalNavParent) originalNavParent.insertBefore(navigatorPanel, originalNavNext);
            if (details) details.open = true;
            if (status && originalStatusParent) originalStatusParent.insertBefore(status, originalStatusNext);
        }
        if (inMovedControl && focused instanceof HTMLElement) focused.focus({preventScroll:true});
        stickyFit();
    }
    function focusQuestion() {
        const target = document.querySelector('[data-member-question]:not([hidden]) h2, [data-question]:not([hidden]) h2');
        if (!target) return;
        target.focus({preventScroll:true});
        const rect = target.getBoundingClientRect();
        const top = heading.classList.contains('f5-compact-sticky') ? Math.max(0, heading.getBoundingClientRect().bottom) : 0;
        if (rect.top < top + 8 || rect.bottom > window.innerHeight) {
            window.scrollBy({top:rect.top-top-12,behavior:'instant'});
        }
    }
    narrow.addEventListener('change', reflow);
    window.addEventListener('resize', stickyFit, {passive:true});
    if (typeof ResizeObserver === 'function') new ResizeObserver(stickyFit).observe(heading);
    // Existing target listeners run before this delegated listener. No change/submit/timer hooks.
    document.addEventListener('click', event => {
        if (!narrow.matches || !(event.target instanceof Element)) return;
        const button = event.target.closest('[data-member-nav], [data-nav-question], #member-prev, #member-next, #demo-prev, #demo-next');
        if (!button) return;
        if (button.matches('[data-member-nav], [data-nav-question]') && details) details.open = false;
        focusQuestion();
    });
    details?.addEventListener('keydown', event => {
        if (narrow.matches && event.key === 'Escape' && details.open) {
            details.open = false;
            details.querySelector('summary')?.focus();
            event.preventDefault();
        }
    });
    reflow();
}
