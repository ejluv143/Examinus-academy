import './password-strength.js';
import { start as loadingStart, done as loadingDone } from './loading.js';

// Logging out in one tab signs out every other open tab: the tab that logs out tells the rest over a BroadcastChannel.
// Only pages with the signed-in layout (they carry <meta name="academy-auth">) react; guest pages ignore it.
if ('BroadcastChannel' in window) {
    const authChannel = new BroadcastChannel('academy-auth');
    document.addEventListener('submit', (e) => {
        if (e.target.matches('form[action$="/logout"]')) authChannel.postMessage('logout');
    });
    authChannel.onmessage = (e) => {
        if (e.data === 'logout' && document.querySelector('meta[name="academy-auth"]')) window.location.assign('/');
    };
}

// Heavy widgets load on demand so ordinary pages stay light.
// Switching theme fades the colours: a class on <html> turns the transitions on for a third of a second.
new MutationObserver(() => {
    const root = document.documentElement;
    root.classList.add('theme-fade');
    clearTimeout(window.__themeFade);
    window.__themeFade = setTimeout(() => root.classList.remove('theme-fade'), 350);
}).observe(document.documentElement, { attributes: true, attributeFilter: ['data-theme'] });

window.academyEditor = (el, options) => import('./editor.jsx').then((m) => m.mount(el, options));
window.academyDiagram = (source) => import('./mermaid.js').then((m) => m.render(source));
window.academyFlow = (el, options) => import('./flow.jsx').then((m) => m.mount(el, options));
window.academyPick = (el) => import('./pickers.js').then((m) => m.searchable(el));
window.academyDate = (el) => import('./pickers.js').then((m) => m.datetime(el));
window.academyCalendar = (el, options) => import('./calendar.js').then((m) => m.mount(el, options));
window.academyTeamDrag = (el) => import('./calendar.js').then((m) => m.teamDrag(el));
window.academyMiniCalendar = (el, options) => import('./calendar.js').then((m) => m.mountMini(el, options));

/**
 * The student screens read and write through the GraphQL endpoint (/graphql), signed in by the session cookie.
 * `gql(query, variables)` resolves with `data`; it rejects with an Error whose message is safe to show.
 * `gqlUpload(query, file)` sends one file as the `$f` variable (GraphQL multipart request spec).
 */
async function send(init, quiet = false) {
    if (! quiet) loadingStart();   // background polling (the unread badges) must not flash the loading bar
    try {
        return await sendRequest(init);
    } finally {
        if (! quiet) loadingDone();
    }
}

async function sendRequest(init) {
    const token = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
    const res = await fetch('/graphql', {
        method: 'POST',
        credentials: 'same-origin',
        ...init,
        headers: { Accept: 'application/json', 'X-CSRF-TOKEN': token, ...(init.headers ?? {}) },
    });
    const body = await res.json().catch(() => ({}));
    if (body.errors?.length) {
        const first = body.errors[0];
        const detail = first.extensions?.validation ? Object.values(first.extensions.validation).flat().join(' ') : '';
        throw new Error(detail || first.message || 'Something went wrong. Try again.');
    }
    if (!res.ok) throw new Error(res.status === 419 ? 'Your session expired. Reload the page.' : 'Something went wrong. Try again.');
    return body.data;
}

window.gql = (query, variables = {}, { quiet = false } = {}) => send({ headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ query, variables }) }, quiet);

window.gqlUpload = (query, file, variables = {}) => {
    const form = new FormData();
    form.append('operations', JSON.stringify({ query, variables: { ...variables, f: null } }));
    form.append('map', JSON.stringify({ 0: ['variables.f'] }));
    form.append('0', file);
    return send({ body: form });
};
