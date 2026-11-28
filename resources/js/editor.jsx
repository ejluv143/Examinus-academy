import { useEffect, useRef, useState } from 'react';
import { createRoot } from 'react-dom/client';
import { BlockNoteView } from '@blocknote/mantine';
import { useCreateBlockNote } from '@blocknote/react';
import '@blocknote/mantine/style.css';

/** The page is dark when <html> has the `dark` class (set by the Dimmer switcher). */
function useTheme() {
    const read = () => (document.documentElement.classList.contains('dark') ? 'dark' : 'light');
    const [theme, setTheme] = useState(read);
    useEffect(() => {
        const observer = new MutationObserver(() => setTheme(read()));
        observer.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
        return () => observer.disconnect();
    }, []);
    return theme;
}

/** One BlockNote editor. The text goes in and out as Markdown, so it is stored and shown as plain text. */
function Editor({ value, editable, onChange, placeholder, forceTheme }) {
    const editor = useCreateBlockNote({
        trailingBlock: false,
        dictionary: undefined,
        placeholders: { default: placeholder, emptyDocument: placeholder },
    });
    const emitted = useRef(null);
    const autoTheme = useTheme();
    const theme = forceTheme || autoTheme;

    // Put new text from outside (first load, or a reset) into the editor; ignore echoes of its own changes.
    useEffect(() => {
        if (value === emitted.current) return;
        let cancelled = false;
        (async () => {
            const blocks = value ? await editor.tryParseMarkdownToBlocks(value) : [];
            if (cancelled) return;
            emitted.current = value;
            editor.replaceBlocks(editor.document, blocks.length ? blocks : [{ type: 'paragraph' }]);
        })();
        return () => { cancelled = true; };
    }, [value, editor]);

    return (
        <BlockNoteView
            editor={editor}
            editable={editable}
            theme={theme}
            onChange={async () => {
                const markdown = (await editor.blocksToMarkdownLossy(editor.document)).trim();
                // Putting text in from outside also fires onChange; that echo must not overwrite what the page already has.
                if (markdown === emitted.current) return;
                emitted.current = markdown;
                onChange(markdown);
            }}
        />
    );
}

/**
 * Mounts an editor on `el`. Returns `{ update({ value, editable }), destroy() }`.
 * Loaded on demand (see app.js), so pages without an editor never download React or BlockNote.
 */
export function mount(el, { value = '', editable = true, onChange = () => {}, placeholder = 'Write here…', forceTheme = null } = {}) {
    const root = createRoot(el);
    const state = { value, editable };
    const render = () => root.render(<Editor value={state.value} editable={state.editable} onChange={onChange} placeholder={placeholder} forceTheme={forceTheme} />);
    render();

    return {
        update(next) { Object.assign(state, next); render(); },
        destroy() { root.unmount(); },
    };
}
