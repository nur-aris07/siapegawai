// QQ participant runtime: async server-rendered state. Never trust the browser for scoring, deadlines or quota.
const examRoot = document.getElementById('qq-exam');
if (examRoot) {
    const feedbackMinimumMs = 5000;
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
    const countdown = document.getElementById('qq-countdown');
    const headingProgress = document.getElementById('qq-heading-progress');
    const takeUrl = window.location.pathname;
    let root = examRoot;
    let timer = null;
    let pending = false;
    let retryAfter = 0;
    let serverOffset = 0;

    const serverNow = () => Date.now() - serverOffset;
    const recalibrate = () => { serverOffset = Date.now() - Number(root.dataset.serverNowMs); };
    const requestState = async (url, fields = null) => {
        const controller = new AbortController();
        const deadline = setTimeout(() => controller.abort(), 15000);
        try {
            const body = new FormData();
            if (fields !== null) for (const [name, value] of Object.entries(fields)) body.append(name, value);
            const response = await fetch(url, {
                method: fields === null ? 'GET' : 'POST',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                credentials: 'same-origin', cache: 'no-store',
                ...(fields === null ? {} : { body }), signal: controller.signal,
            });
            if (!response.ok) throw new Error(`Server belum menerima permintaan (${response.status}).`);
            if (!response.headers.get('content-type')?.includes('application/json')) {
                throw new Error('Sesi perlu diperbarui.');
            }
            return await response.json();
        } finally { clearTimeout(deadline); }
    };

    const renderState = (data, focus = true) => {
        if (data.phase === 'finished' && data.redirect) {
            window.location.assign(data.redirect); // Only leave the exam when all questions are done.
            return;
        }
        if (!['question', 'feedback'].includes(data.phase) || typeof data.html !== 'string') {
            throw new Error('Status quiz dari server tidak valid.');
        }
        // The trusted Blade fragment escapes all published question, option and explanation text.
        // DOMParser + replaceWith avoids inserting unescaped text via innerHTML.
        const parsed = new DOMParser().parseFromString(data.html, 'text/html');
        const nextRoot = parsed.getElementById('qq-exam');
        if (!nextRoot || nextRoot.dataset.phase !== data.phase) {
            throw new Error('Tampilan quiz dari server tidak valid.');
        }
        if (timer !== null) clearInterval(timer);
        root.replaceWith(document.importNode(nextRoot, true));
        root = document.getElementById('qq-exam');
        pending = false;
        retryAfter = 0;
        headingProgress.textContent = `Soal ${data.index} dari ${data.total} · ${data.seconds_per_question} detik/soal`;
        recalibrate();
        bindPhase();
        if (focus) {
            const target = root.querySelector(data.phase === 'feedback' ? '#qq-feedback-heading' : '#qq-question-title');
            target?.focus({ preventScroll: true });
            if (window.matchMedia('(max-width: 760px)').matches && target) {
                const strip = document.querySelector('.f5-task-heading.f5-compact-sticky');
                const top = Math.max(0, strip?.getBoundingClientRect().bottom ?? 0);
                const rect = target.getBoundingClientRect();
                if (rect.top < top + 8 || rect.bottom > window.innerHeight) window.scrollBy({top:rect.top-top-12,behavior:'instant'});
            } else if (data.phase === 'question') root.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    };

    const recover = async (error, status) => {
        try {
            const data = await requestState(takeUrl);
            renderState(data, false);
            const current = document.getElementById(root.dataset.phase === 'feedback' ? 'qq-feedback-status' : 'qq-save-status');
            if (current) current.textContent = 'Status disinkronkan kembali dengan server.';
        } catch {
            pending = false;
            retryAfter = Date.now() + 3000;
            const retry = document.getElementById('qq-answer-submit') ?? document.getElementById('qq-next-button');
            if (retry) {
                retry.hidden = false;
                retry.disabled = true;
                setTimeout(() => { if (retry.isConnected) retry.disabled = false; }, 3000);
            }
            root.querySelectorAll('input[name="answer"]').forEach(input => { input.disabled = false; });
            if (status?.isConnected) status.textContent = `${error.message} Periksa koneksi lalu coba kembali, atau muat ulang untuk memulihkan sesi.`;
            else {
                const help = root.querySelector('[role="status"]');
                if (help) help.textContent = `${error.message} Periksa koneksi lalu coba kembali atau muat ulang.`;
            }
        }
    };

    const submitState = async (url, fields, status) => {
        if (pending || Date.now() < retryAfter) return;
        pending = true;
        status.textContent = fields.item_id ? 'Menyimpan dan mengunci jawaban…' : 'Memuat soal berikutnya…';
        try {
            const data = await requestState(url, fields);
            renderState(data);
        } catch (error) { await recover(error, status); }
    };

    const bindPhase = () => {
        const phase = root.dataset.phase;
        if (phase === 'question') {
            const form = root.querySelector('#qq-answer-form');
            const choices = [...form.querySelectorAll('input[name="answer"]')];
            const button = form.querySelector('#qq-answer-submit');
            const status = form.querySelector('#qq-save-status');
            button.hidden = true; // Without JS, the ordinary POST button remains available.
            const send = (choice) => {
                if (pending || Date.now() < retryAfter) return;
                choices.forEach(input => { input.disabled = true; });
                button.disabled = true;
                submitState(root.dataset.answerUrl, {
                    item_id: form.querySelector('[name="item_id"]').value,
                    answer: choice,
                }, status);
            };
            form.addEventListener('submit', event => {
                event.preventDefault();
                const selected = form.querySelector('input[name="answer"]:checked');
                if (selected) send(selected.value);
            });
            choices.forEach(input => input.addEventListener('change', () => {
                if (input.checked) send(input.value);
            }));
            const tick = () => {
                const left = Math.ceil((Number(root.dataset.expiresMs) - serverNow()) / 1000);
                countdown.textContent = left > 0 ? `${left} detik` : 'Waktu habis';
                if (left <= 0 && !pending && Date.now() >= retryAfter) send('');
            };
            tick();
            timer = setInterval(tick, 200);
        } else if (phase === 'feedback') {
            const form = root.querySelector('#qq-next-form');
            const button = form.querySelector('#qq-next-button');
            const status = form.querySelector('#qq-feedback-status');
            let shownMs = 0;
            let lastVisible = document.hidden ? null : performance.now();
            button.disabled = true;
            const advance = () => {
                button.disabled = true;
                submitState(root.dataset.nextUrl, {}, status);
            };
            const tick = () => {
                const now = performance.now();
                if (lastVisible !== null) shownMs += Math.max(0, now - lastVisible);
                lastVisible = document.hidden ? null : now;
                const visibleLeft = Math.max(0, feedbackMinimumMs - shownMs);
                const serverLeft = Math.max(0, Number(root.dataset.feedbackUntilMs) - serverNow());
                const left = Math.max(visibleLeft, serverLeft);
                countdown.textContent = left > 0 ? `${Math.ceil(left / 1000)} detik` : 'Siap';
                if (!document.hidden && left <= 0 && !pending && Date.now() >= retryAfter) {
                    button.disabled = false;
                    advance();
                }
            };
            form.addEventListener('submit', event => {
                event.preventDefault();
                if (!pending && !button.disabled && Date.now() >= retryAfter) advance();
            });
            tick();
            timer = setInterval(tick, 200);
        }
    };

    recalibrate();
    bindPhase();
}

// F2 review: progressive enhancement of the existing same-origin links and POST forms.
// The server remains authoritative; failed writes are synchronized, never automatically replayed.
const reviewApp = document.getElementById('qq-review-app');
if (reviewApp) {
    let content = reviewApp.querySelector('#qq-review-content');
    const attempt = content.dataset.attempt;
    const allowedPaths = [content.dataset.resultUrl, content.dataset.reviewUrl].map(url => new URL(url).pathname);
    let activeRequest = null;
    let deferredPop = false;
    let retry = null;
    const currentUrl = () => new URL(location.href);
    const reviewUrl = () => {
        const url = new URL(content.dataset.reviewUrl);
        url.searchParams.set('filter', content.dataset.filter);
        return url;
    };
    const isReviewUrl = url => url.origin === location.origin && allowedPaths.includes(url.pathname);
    const setStatus = (message, busy = false, canRetry = false) => {
        content.querySelector('[data-review-message]').textContent = message;
        content.querySelector('.qq-review-spinner').hidden = !busy;
        content.querySelector('[data-review-retry]').hidden = !canRetry;
    };
    const setBusy = (busy) => {
        content.querySelector('.qq-review-list')?.setAttribute('aria-busy', String(busy));
        content.querySelectorAll('.qq-review-mark button').forEach(button => { button.disabled = busy; });
    };
    const anchorFor = (form) => {
        const card = form?.closest('.qq-review-card');
        return card ? {id: card.id, top: card.getBoundingClientRect().top} : null;
    };
    const request = async (url, {form = null, historyMode = 'push', focusFilter = null, anchor = null} = {}) => {
        url = new URL(url, location.href);
        if (url.origin !== location.origin || (!form && !isReviewUrl(url))) return;
        if (activeRequest?.mutation || (form && activeRequest)) return;
        activeRequest?.controller.abort();
        const token = {controller: new AbortController(), mutation: Boolean(form)};
        activeRequest = token;
        const timer = setTimeout(() => token.controller.abort(), 15000);
        const previousButton = form?.querySelector('button[type="submit"]');
        const originalLabel = previousButton?.textContent;
        const markStatus = form?.closest('.qq-review-mark')?.querySelector('.qq-review-mark-status');
        const data = form ? new FormData(form) : null;
        if (previousButton) previousButton.textContent = 'Menyimpan…';
        if (markStatus) markStatus.textContent = 'Menyimpan status…';
        setBusy(true);
        setStatus(form ? 'Menyimpan perubahan…' : 'Memuat jawaban…', true);
        retry = null;
        try {
            const response = await fetch(url, {
                method: form ? 'POST' : 'GET',
                headers: {'X-QQ-Review': 'fragment', 'Accept': 'text/html'},
                credentials: 'same-origin', cache: 'no-store', signal: token.controller.signal,
                ...(data ? {body: data} : {}),
            });
            if (!response.ok) throw new Error('REVIEW_HTTP');
            const finalUrl = new URL(response.url);
            if (!isReviewUrl(finalUrl) || !response.headers.get('content-type')?.includes('text/html')) throw new Error('REVIEW_SESSION');
            const parsed = new DOMParser().parseFromString(await response.text(), 'text/html');
            const next = parsed.getElementById('qq-review-content');
            if (!next || next.dataset.attempt !== attempt || parsed.querySelector('#qq-review-app') ||
                !['perlu', 'salah', 'waktu_habis', 'ditinjau', 'semua'].includes(next.dataset.filter)) throw new Error('REVIEW_FRAGMENT');
            if (activeRequest !== token) return;
            // Trusted, escaped server Blade fragment, not arbitrary client-supplied HTML.
            const topicsOpen = content.querySelector('.qq-review-more-topics')?.open ?? false;
            content.replaceWith(document.importNode(next, true));
            content = reviewApp.querySelector('#qq-review-content');
            const topics = content.querySelector('.qq-review-more-topics');
            if (topics) topics.open = topicsOpen;
            if (!deferredPop && historyMode !== 'none') {
                finalUrl.hash = '';
                if (finalUrl.href !== location.href) history[historyMode === 'replace' ? 'replaceState' : 'pushState'](null, '', finalUrl);
            }
            setStatus(content.dataset.message || (form ? 'Status ulasan diperbarui.' : 'Jawaban diperbarui.'));
            if (anchor) {
                const card = document.getElementById(anchor.id);
                if (card) {
                    window.scrollBy({top: card.getBoundingClientRect().top - anchor.top, behavior: 'instant'});
                    (card.querySelector('.qq-review-mark button') ?? card).focus({preventScroll:true});
                } else {
                    const heading = content.querySelector('#qq-review-list-heading');
                    heading?.focus({preventScroll:true});
                    heading?.scrollIntoView({block:'start', behavior:'instant'});
                }
            } else if (focusFilter) {
                content.querySelector('.qq-review-filter.is-active')?.focus({preventScroll:true});
            }
        } catch {
            if (activeRequest !== token) return;
            if (previousButton?.isConnected) previousButton.textContent = originalLabel;
            if (markStatus?.isConnected) markStatus.textContent = 'Status belum terkonfirmasi. Periksa koneksi dan sinkronkan sebelum melanjutkan.';
            // A response can be lost after a successful POST; use a GET for recovery.
            retry = {url: form ? reviewUrl() : url, options: {historyMode: form ? 'replace' : historyMode, focusFilter, anchor}};
            setStatus(form ? 'Status simpan belum terkonfirmasi. Sinkronkan untuk memeriksa hasil.' : 'Jawaban belum berhasil dimuat. Periksa koneksi dan coba lagi.', false, true);
            if (form && markStatus?.isConnected) {
                const recover = document.createElement('button');
                recover.type = 'button';
                recover.className = 'button button-outline';
                recover.dataset.reviewRetry = '';
                recover.textContent = 'Sinkronkan';
                markStatus.parentElement.querySelector('button[data-review-retry]')?.remove();
                markStatus.after(recover);
            }
        } finally {
            clearTimeout(timer);
            if (activeRequest === token) {
                activeRequest = null;
                setBusy(false);
                // Back/forward while a write is running must not lose the user's navigation.
                if (deferredPop) {
                    deferredPop = false;
                    const target = currentUrl();
                    if (isReviewUrl(target)) void request(target, {historyMode:'none'});
                }
            }
        }
    };
    reviewApp.addEventListener('click', event => {
        const recovery = event.target.closest('button[data-review-retry]');
        if (recovery && retry && !activeRequest) {
            const next = retry;
            void request(next.url, next.options);
            return;
        }
        const link = event.target.closest('a[data-review-filter]');
        if (!link || event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        if (activeRequest?.mutation) return;
        void request(link.href, {focusFilter: link.dataset.reviewFilter});
    });
    reviewApp.addEventListener('submit', event => {
        const form = event.target.closest('.qq-review-mark form');
        if (!form) return;
        event.preventDefault();
        if (activeRequest) return;
        if (retry?.options.anchor) { const next = retry; void request(next.url, next.options); return; }
        void request(form.action, {form, historyMode:'replace', anchor:anchorFor(form)});
    });
    window.addEventListener('popstate', () => {
        const target = currentUrl();
        if (!isReviewUrl(target)) return;
        if (activeRequest?.mutation) { deferredPop = true; return; }
        void request(target, {historyMode:'none'});
    });
}
