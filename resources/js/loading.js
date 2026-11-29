/**
 * Loading feedback while the server (and its database) answers.
 *  - A thin bar at the top, for every page change, form submit and GraphQL request.
 *  - After a short wait, a skeleton over the page content, so a slow query never looks like a frozen page.
 *  - A spinner on the button that was pressed, which also stops a double submit.
 * Livewire forms (wire:submit) and wire:navigate links have their own handling and are left alone.
 */
const SKELETON_DELAY = 350;    // ms. Fast pages never flash a skeleton.
const SAFETY_TIMEOUT = 12000;  // ms. A click that turns into a download never unloads the page, so give up.
const NO_LOADER = /\/(download|file|files|export)(\/|$|\?)/i;

let pending = 0;
let bar = null;
let skeletonTimer = null;
let safetyTimer = null;
let trickle = null;
let width = 0;

function ensureBar() {
    bar ??= document.getElementById('page-loader');
    return bar;
}

function setWidth(w) {
    width = w;
    const el = ensureBar();
    if (el) el.style.transform = `scaleX(${w / 100})`;
}

function showSkeleton(on) {
    const sk = document.getElementById('page-skeleton');
    if (!sk) return;
    sk.classList.toggle('hidden', !on);
    document.getElementById('app-main')?.setAttribute('aria-busy', on ? 'true' : 'false');
}

export function start({ skeleton = false } = {}) {
    pending++;
    const el = ensureBar();
    if (!el) return;
    if (pending === 1) {
        el.style.opacity = '1';
        setWidth(8);
        clearInterval(trickle);
        trickle = setInterval(() => setWidth(width + (90 - width) * 0.08), 200);   // creeps towards 90%, never arrives by itself
    }
    if (skeleton) {
        clearTimeout(skeletonTimer);
        skeletonTimer = setTimeout(() => showSkeleton(true), SKELETON_DELAY);
        clearTimeout(safetyTimer);
        safetyTimer = setTimeout(reset, SAFETY_TIMEOUT);
    }
}

export function done() {
    pending = Math.max(0, pending - 1);
    if (pending > 0) return;
    clearInterval(trickle);
    const el = ensureBar();
    if (el) {
        setWidth(100);
        setTimeout(() => { el.style.opacity = '0'; setTimeout(() => setWidth(0), 250); }, 200);
    }
}

export function reset() {
    pending = 0;
    clearTimeout(skeletonTimer);
    clearTimeout(safetyTimer);
    clearInterval(trickle);
    showSkeleton(false);
    const el = ensureBar();
    if (el) { el.style.opacity = '0'; setWidth(0); }
    document.querySelectorAll('[data-submitting]').forEach(unbusy);
}

function busy(button) {
    button.dataset.submitting = '1';
    button.setAttribute('aria-busy', 'true');
    button.dataset.label = button.innerHTML;
    button.innerHTML = '<span class="inline-block h-4 w-4 animate-spin rounded-full border-2 border-current border-t-transparent align-[-3px]" aria-hidden="true"></span><span class="ml-2">Working…</span>';
    setTimeout(() => (button.disabled = true), 0);   // after the browser has read the button's own value
}

function unbusy(button) {
    if (button.dataset.label !== undefined) button.innerHTML = button.dataset.label;
    delete button.dataset.submitting;
    delete button.dataset.label;
    button.removeAttribute('aria-busy');
    button.disabled = false;
}

function isPlainInternalLink(a, e) {
    if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return false;
    if (a.hasAttribute('download') || a.hasAttribute('wire:navigate') || a.hasAttribute('data-no-loader')) return false;
    if (a.target && a.target !== '_self') return false;
    const url = new URL(a.href, location.href);
    if (url.origin !== location.origin || url.protocol.startsWith('mailto')) return false;
    if (url.pathname === location.pathname && url.search === location.search) return false;   // in-page anchor or same page
    return !NO_LOADER.test(url.pathname + url.search);
}

document.addEventListener('click', (e) => {
    const a = e.target.closest?.('a[href]');
    if (a && isPlainInternalLink(a, e)) start({ skeleton: true });
});

document.addEventListener('submit', (e) => {
    const form = e.target;
    if (e.defaultPrevented || form.hasAttribute('wire:submit') || form.hasAttribute('data-no-loader') || form.target === '_blank') return;
    if (NO_LOADER.test(new URL(form.action || location.href, location.href).pathname)) return;
    start({ skeleton: false });
    clearTimeout(safetyTimer);
    safetyTimer = setTimeout(reset, SAFETY_TIMEOUT);
    const submitter = e.submitter ?? form.querySelector('button[type="submit"], button:not([type])');
    if (submitter && !submitter.hasAttribute('data-no-spinner')) busy(submitter);
});

// Coming back with the browser's back button can restore the page as it was left, loader and all.
window.addEventListener('pageshow', (e) => { if (e.persisted) reset(); });

window.academyLoading = { start, done, reset };
