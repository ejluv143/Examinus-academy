import mermaid from 'mermaid';

let ready = false;
let counter = 0;

function setup() {
    // 'strict' keeps Mermaid from running scripts or HTML that a student puts in a label.
    mermaid.initialize({
        startOnLoad: false,
        securityLevel: 'strict',
        theme: document.documentElement.classList.contains('dark') ? 'dark' : 'default',
        fontFamily: 'Inter, sans-serif',
    });
    ready = true;
}

/** Draw Mermaid text. Resolves with the SVG string; rejects with a short readable message. */
export async function render(source) {
    if (!ready) setup();
    try {
        await mermaid.parse(source);
        const { svg } = await mermaid.render('mmd-' + ++counter, source);
        return svg;
    } catch (e) {
        document.getElementById('dmmd-' + counter)?.remove();
        const message = String(e?.message ?? e).split('\n').slice(0, 3).join(' ');
        throw new Error(message.slice(0, 240) || 'This diagram has a syntax error.');
    }
}
