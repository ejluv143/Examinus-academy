// The document reader on the review pages: PDF.js with its page viewer, so a 200-page manuscript scrolls smoothly
// (only the pages near the screen are drawn) and the app knows which page is showing.
// It talks to the page through window events so the Alpine state on the page stays the single source of truth:
//   out: pdf-started, pdf-progress {loaded,total}, pdf-ready {pages}, pdf-failed, pdf-page {page}, pdf-zoom {percent},
//        pdf-chapters {items: [{title, page, level}], source: 'bookmarks'|'headings'},
//        pdf-find {current, total, pending}, pdf-open-search,
//        pdf-selection {page, quote, rects} (rects are [x, y, width, height] as 0..1 fractions of the page), pdf-comment-click {id}
//   in:  pdf-cmd {cmd: 'page'|'zoomIn'|'zoomOut'|'fit'|'reveal'|'pending'|'find'|'findClear'|'margin', page, id, anchor, query, back}
//        ('margin' places the comment cards of [data-pdf-margin] again, e.g. after it is shown or a card is chosen.)
import * as pdfjs from 'pdfjs-dist/build/pdf.mjs';
import { EventBus, PDFFindController, PDFLinkService, PDFViewer } from 'pdfjs-dist/web/pdf_viewer.mjs';
import 'pdfjs-dist/web/pdf_viewer.css';
import workerUrl from 'pdfjs-dist/build/pdf.worker.min.mjs?url';

pdfjs.GlobalWorkerOptions.workerSrc = workerUrl;

const emit = (name, detail = {}) => window.dispatchEvent(new CustomEvent(name, { detail }));

const draw = (layer, rects, { id = null, resolved = false, pending = false } = {}) => {
    rects.forEach(([x, y, w, h], i) => {
        const box = document.createElement('div');
        Object.assign(box.style, {
            position: 'absolute', left: x * 100 + '%', top: y * 100 + '%', width: w * 100 + '%', height: h * 100 + '%',
            background: pending ? 'rgba(37,99,235,.12)' : resolved ? 'rgba(34,197,94,.25)' : 'rgba(250,204,21,.4)',
            outline: pending ? '2px dashed #2563eb' : 'none', mixBlendMode: 'multiply', pointerEvents: 'none',
        });
        if (id !== null) box.dataset.commentId = id;
        layer.appendChild(box);

        // A small clickable marker at the start of the highlight opens the comment in the list.
        if (id !== null && i === 0) {
            const dot = document.createElement('button');
            dot.type = 'button';
            dot.title = 'Show this comment';
            Object.assign(dot.style, {
                position: 'absolute', left: 'calc(' + x * 100 + '% - 18px)', top: y * 100 + '%', width: '16px', height: '16px', borderRadius: '9999px',
                background: resolved ? '#16a34a' : '#eab308', border: '2px solid #fff', boxShadow: '0 1px 3px rgba(0,0,0,.4)', cursor: 'pointer', pointerEvents: 'auto', padding: '0',
            });
            dot.addEventListener('click', () => emit('pdf-comment-click', { id }));
            layer.appendChild(dot);
        }
    });
};

async function mount(host) {
    host.dataset.state = 'started';
    emit('pdf-started');

    const eventBus = new EventBus();
    const linkService = new PDFLinkService({ eventBus });
    const findController = new PDFFindController({ linkService, eventBus });
    const viewer = new PDFViewer({
        container: host,
        viewer: host.querySelector('.pdfViewer'),
        eventBus,
        linkService,
        findController,
        textLayerMode: 1,
    });
    linkService.setViewer(viewer);

    const start = Math.max(1, parseInt(host.dataset.page, 10) || 1);

    // Comments that point at a spot get a highlight (and a small marker to click) drawn over their page.
    const comments = JSON.parse(host.dataset.comments || '[]');
    let pending = null;

    const paint = (pageNumber) => {
        const pageDiv = viewer.getPageView(pageNumber - 1)?.div;
        if (!pageDiv) return;
        let layer = pageDiv.querySelector(':scope > .exa-hl');
        if (!layer) {
            layer = document.createElement('div');
            layer.className = 'exa-hl';
            Object.assign(layer.style, { position: 'absolute', inset: '0', pointerEvents: 'none', zIndex: '5' });
            pageDiv.appendChild(layer);
        }
        layer.replaceChildren();
        for (const c of comments) {
            if (c.page === pageNumber && c.anchor) draw(layer, c.anchor.rects, { id: c.id, resolved: c.resolved });
        }
        if (pending && pending.page === pageNumber) draw(layer, pending.rects, { pending: true });
    };
    const repaintAll = () => {
        for (let i = 0; i < viewer.pagesCount; i++) if (viewer.getPageView(i)?.div?.querySelector('.exa-hl')) paint(i + 1);
    };
    eventBus.on('pagerendered', (e) => paint(e.pageNumber));

    eventBus.on('pagesinit', () => {
        viewer.currentScaleValue = 'page-width';
        if (start > 1 && start <= viewer.pagesCount) viewer.currentPageNumber = start;
        host.dataset.state = 'ready';
        host.dataset.pages = viewer.pagesCount;
        emit('pdf-ready', { pages: viewer.pagesCount });
        emit('pdf-page', { page: viewer.currentPageNumber });
    });
    // Comments in the margin, as in a word processor: each card sits level with the spot it is about and scrolls with
    // the paper. The chosen card sits exactly level; the others move down (after it) or up (before it) so none overlap.
    const margin = host.parentElement.querySelector('[data-pdf-margin]');
    const layer = margin?.querySelector('[data-pdf-margin-layer]');
    let placing = 0;
    const placeCards = () => {
        if (!layer || !margin.offsetParent || !viewer.pagesCount) return;
        layer.style.height = host.scrollHeight + 'px';
        layer.style.transform = `translateY(${-host.scrollTop}px)`;
        const hostTop = host.getBoundingClientRect().top - host.scrollTop;
        const cards = [...layer.querySelectorAll('[data-card]')]
            .map((el) => {
                const page = viewer.getPageView(Number(el.dataset.page) - 1)?.div;
                if (!page) return null;
                const id = Number(el.dataset.card);
                const at = comments.find((c) => c.id === id)?.anchor?.rects?.[0]?.[1] ?? 0;
                const box = page.getBoundingClientRect();
                return { el, id, h: el.offsetHeight, want: box.top - hostTop + at * box.height };
            })
            .filter(Boolean)
            .sort((a, b) => a.want - b.want || a.id - b.id);
        if (!cards.length) return;
        const gap = 8;
        const chosen = Math.max(0, cards.findIndex((c) => c.id === Number(margin.dataset.active)));
        cards[chosen].y = cards[chosen].want;
        for (let i = chosen + 1; i < cards.length; i++) cards[i].y = Math.max(cards[i].want, cards[i - 1].y + cards[i - 1].h + gap);
        for (let i = chosen - 1; i >= 0; i--) cards[i].y = Math.min(cards[i].want, cards[i + 1].y - cards[i].h - gap);
        // Never above the top of the paper: then push everything down from there instead.
        if (cards[0].y < 0) {
            cards[0].y = 0;
            for (let i = 1; i < cards.length; i++) cards[i].y = Math.max(cards[i].y, cards[i - 1].y + cards[i - 1].h + gap);
        }
        for (const c of cards) c.el.style.transform = `translateY(${Math.round(c.y)}px)`;
    };
    const placeSoon = () => {
        cancelAnimationFrame(placing);
        placing = requestAnimationFrame(placeCards);
    };
    if (layer) {
        host.addEventListener('scroll', () => (layer.style.transform = `translateY(${-host.scrollTop}px)`), { passive: true });
        // A card grows when it is chosen or a reply box opens.
        const cardSizes = new ResizeObserver(placeSoon);
        layer.querySelectorAll('[data-card]').forEach((el) => cardSizes.observe(el));
        eventBus.on('pagesinit', placeSoon);
        eventBus.on('scalechanging', placeSoon);
    }

    // Opening or closing the contents or the margin, or resizing the window, changes the reader's width: keep "Fit width" fitting.
    let resizing = 0;
    new ResizeObserver(() => {
        cancelAnimationFrame(resizing);
        resizing = requestAnimationFrame(() => {
            if (viewer.pagesCount && host.clientWidth && ['page-width', 'page-fit', 'auto'].includes(viewer.currentScaleValue)) viewer.currentScaleValue = viewer.currentScaleValue;
            placeSoon();
        });
    }).observe(host);
    eventBus.on('pagechanging', (e) => emit('pdf-page', { page: e.pageNumber }));
    eventBus.on('scalechanging', (e) => emit('pdf-zoom', { percent: Math.round(e.scale * 100) }));

    const reportFind = (e) => emit('pdf-find', { current: e.matchesCount?.current ?? 0, total: e.matchesCount?.total ?? 0, pending: e.state === 3 });
    eventBus.on('updatefindmatchescount', (e) => reportFind(e));
    eventBus.on('updatefindcontrolstate', (e) => reportFind(e));
    host.addEventListener('keydown', (e) => {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'f') {
            e.preventDefault();
            emit('pdf-open-search');
        }
    });

    window.addEventListener('pdf-cmd', (e) => {
        const { cmd, page } = e.detail || {};
        if (cmd === 'page' && page >= 1 && page <= viewer.pagesCount) viewer.currentPageNumber = page;
        else if (cmd === 'zoomIn') viewer.increaseScale();
        else if (cmd === 'zoomOut') viewer.decreaseScale();
        else if (cmd === 'fit') viewer.currentScaleValue = 'page-width';
        else if (cmd === 'reveal') reveal(e.detail.id);
        else if (cmd === 'margin') placeSoon();
        else if (cmd === 'find') {
            const { query, back, again } = e.detail;
            // The same word again steps to the next match; a new word starts a new search.
            eventBus.dispatch('find', { source: host, type: again ? 'again' : '', query, caseSensitive: false, entireWord: false, highlightAll: true, findPrevious: !!back, matchDiacritics: false });
        } else if (cmd === 'findClear') eventBus.dispatch('findbarclose', { source: host });
        else if (cmd === 'pending') {
            const had = pending?.page;
            pending = e.detail.anchor ? { page: e.detail.anchor.page, rects: e.detail.anchor.rects } : null;
            [had, pending?.page].filter(Boolean).forEach(paint);
        }
    });

    const reveal = (id) => {
        const c = comments.find((x) => x.id === id);
        if (!c) return;
        viewer.currentPageNumber = c.page;
        // The page is drawn a moment after the jump; then bring the highlight to the middle and flash it.
        setTimeout(() => {
            const mark = host.querySelector('[data-comment-id="' + id + '"]');
            mark?.scrollIntoView({ block: 'center', behavior: 'smooth' });
            mark?.animate([{ outline: '3px solid #2563eb' }, { outline: '3px solid transparent' }], { duration: 1400 });
        }, 500);
    };

    // Selecting text starts a comment: work out which page it is on and where, as fractions of the page.
    const capture = () => {
        const sel = window.getSelection();
        if (!sel || sel.isCollapsed || !sel.rangeCount) return;
        const range = sel.getRangeAt(0);
        const startEl = range.startContainer.nodeType === 1 ? range.startContainer : range.startContainer.parentElement;
        const pageDiv = startEl?.closest('.page');
        if (!pageDiv || !host.contains(pageDiv)) return;

        const box = pageDiv.getBoundingClientRect();
        const left = box.left + pageDiv.clientLeft;
        const top = box.top + pageDiv.clientTop;
        const w = pageDiv.clientWidth;
        const h = pageDiv.clientHeight;
        const clamp = (n) => Math.min(1, Math.max(0, n));

        const rects = [...range.getClientRects()]
            .filter((r) => r.width > 1 && r.height > 1 && r.left + r.width / 2 >= left && r.left + r.width / 2 <= left + w && r.top + r.height / 2 >= top && r.top + r.height / 2 <= top + h)
            .map((r) => {
                const x = clamp((r.left - left) / w);
                const y = clamp((r.top - top) / h);
                return [x, y, Math.min(clamp((r.right - left) / w) - x, 1 - x), Math.min(clamp((r.bottom - top) / h) - y, 1 - y)];
            })
            .filter((r) => r[2] > 0 && r[3] > 0)
            .sort((a, b) => a[1] - b[1] || a[0] - b[0]);

        // One box per line of text: the text layer gives many small, overlapping boxes.
        const lines = [];
        for (const r of rects) {
            const last = lines[lines.length - 1];
            if (last && Math.abs(last[1] - r[1]) < 0.004 && Math.abs(last[3] - r[3]) < 0.004 && r[0] <= last[0] + last[2] + 0.015) {
                last[2] = Math.max(last[0] + last[2], r[0] + r[2]) - last[0];
            } else lines.push([...r]);
        }

        const quote = sel.toString().replace(/\s+/g, ' ').trim().slice(0, 500);
        if (!quote || !lines.length) return;

        sel.removeAllRanges();
        emit('pdf-selection', { page: Number(pageDiv.dataset.pageNumber), quote, rects: lines.slice(0, 40).map((r) => r.map((n) => Math.round(n * 100000) / 100000)) });
    };
    host.addEventListener('mouseup', () => setTimeout(capture, 0));
    host.addEventListener('keyup', (e) => e.shiftKey && capture());

    const task = pdfjs.getDocument({ url: host.dataset.url });
    task.onProgress = ({ loaded, total }) => emit('pdf-progress', { loaded, total });
    const doc = await task.promise;

    viewer.setDocument(doc);
    linkService.setDocument(doc, null);

    host.__reader = { viewer, eventBus, doc };

    findChapters(doc).then((found) => found.items.length && emit('pdf-chapters', found)).catch((error) => console.warn('No chapter list', error));
}

// The chapter list: the file's own bookmarks when it has them, otherwise the headings found by reading the pages.
async function findChapters(doc) {
    const bookmarks = await fromBookmarks(doc).catch(() => []);
    if (bookmarks.length) return { items: bookmarks, source: 'bookmarks' };

    return { items: await fromHeadings(doc), source: 'headings' };
}

async function fromBookmarks(doc) {
    const outline = await doc.getOutline();
    if (!outline) return [];

    const items = [];
    const walk = async (nodes, level) => {
        for (const node of nodes) {
            let dest = node.dest;
            if (typeof dest === 'string') dest = await doc.getDestination(dest);
            if (Array.isArray(dest) && dest[0] && node.title?.trim()) {
                const page = typeof dest[0] === 'object' ? (await doc.getPageIndex(dest[0])) + 1 : Number(dest[0]) + 1;
                items.push({ title: node.title.trim(), page, level });
            }
            // Only two levels: chapters and their sections. Deeper levels make the list too long to scan.
            if (level < 1 && node.items?.length) await walk(node.items, level + 1);
        }
    };
    await walk(outline, 0);

    return items;
}

const HEADING = /^(chapter\s+([0-9]+|[ivx]+)\b|abstract$|acknowledge?ments?$|table of contents$|list of (tables|figures)$|references$|bibliography$|appendi(x|ces)\b|curriculum vitae$)/i;

async function fromHeadings(doc) {
    const items = [];
    for (let n = 1; n <= doc.numPages; n++) {
        const page = await doc.getPage(n);
        const content = await page.getTextContent();
        // The first lines of a page, top to bottom: headings sit at the top.
        const lines = content.items.map((i) => i.str.trim()).filter(Boolean).slice(0, 4);
        const first = lines[0] || '';
        // A contents page lists "CHAPTER 1 ..... 12"; a real heading has no dot leader and no trailing page number.
        if (first.length > 90 || /\.{4,}|\s\d+$/.test(first) || ! HEADING.test(first)) continue;

        let title = first.toUpperCase();
        if (/^chapter\s+([0-9]+|[ivx]+)\.?$/i.test(first) && lines[1] && lines[1].length < 90) title = first.toUpperCase() + ': ' + lines[1];
        if (! items.some((i) => i.title === title)) items.push({ title, page: n, level: 0 });
        page.cleanup();
    }

    return items;
}

const host = document.querySelector('[data-pdf-reader]');
if (host) {
    mount(host).catch((error) => {
        console.error('PDF reader failed', error);
        host.dataset.state = 'failed';
        emit('pdf-failed');
    });
}
