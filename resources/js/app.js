// Heavy widgets load on demand so ordinary pages stay light.
window.academyEditor = (el, options) => import('./editor.jsx').then((m) => m.mount(el, options));
window.academyDiagram = (source) => import('./mermaid.js').then((m) => m.render(source));
window.academyFlow = (el, options) => import('./flow.jsx').then((m) => m.mount(el, options));
window.academyCalendar = (el, options) => import('./calendar.js').then((m) => m.mount(el, options));

/**
 * The student screens read and write through the GraphQL endpoint (/graphql), signed in by the session cookie.
 * `gql(query, variables)` resolves with `data`; it rejects with an Error whose message is safe to show.
 * `gqlUpload(query, file)` sends one file as the `$f` variable (GraphQL multipart request spec).
 */
async function send(init) {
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

window.gql = (query, variables = {}) => send({ headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ query, variables }) });

window.gqlUpload = (query, file, variables = {}) => {
    const form = new FormData();
    form.append('operations', JSON.stringify({ query, variables: { ...variables, f: null } }));
    form.append('map', JSON.stringify({ 0: ['variables.f'] }));
    form.append('0', file);
    return send({ body: form });
};
