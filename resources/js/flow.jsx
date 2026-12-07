import { useCallback, useEffect, useRef, useState } from 'react';
import { createRoot } from 'react-dom/client';
import { Background, Controls, Handle, MarkerType, Position, ReactFlow, ReactFlowProvider, useReactFlow } from '@xyflow/react';
import '@xyflow/react/dist/style.css';

/** The shapes a student can draw. The server maps each one to its Mermaid shape. */
const SHAPES = {
    process: { label: 'Process', cls: 'rounded-md', text: 'Step' },
    decision: { label: 'Decision', cls: 'rotate-45', text: 'Question?' },
    terminator: { label: 'Start / End', cls: 'rounded-full', text: 'Start' },
    database: { label: 'Database', cls: 'rounded-[40%/18%]', text: 'Data' },
    io: { label: 'Input / Output', cls: '-skew-x-12', text: 'Input' },
};

const MAX_NODES = 60;

function useTheme() {
    const read = () => (document.documentElement.classList.contains('dark') ? 'dark' : 'light');
    const [theme, setTheme] = useState(read);
    useEffect(() => {
        const o = new MutationObserver(() => setTheme(read()));
        o.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
        return () => o.disconnect();
    }, []);
    return theme;
}

/** One box. Double-click to rename. Every side can start or end an arrow. */
function ShapeNode({ id, data, selected }) {
    const [editing, setEditing] = useState(false);
    const [text, setText] = useState(data.label);
    const shape = SHAPES[data.shape] ?? SHAPES.process;
    const finish = () => { setEditing(false); data.rename(id, text.trim() || data.label); };
    const diamond = data.shape === 'decision';

    return (
        <div className={'relative flex items-center justify-center ' + (diamond ? 'h-24 w-24' : 'h-14 w-40')}>
            <div className={'absolute inset-0 border-2 bg-white shadow-sm dark:bg-slate-800 ' + shape.cls + (selected ? ' border-indigo-500' : ' border-slate-400 dark:border-slate-500')} />
            <div className="relative z-10 max-w-[90%] text-center text-[13px] font-medium leading-tight text-slate-900 dark:text-slate-100" onDoubleClick={() => { setText(data.label); setEditing(true); }}>
                {editing ? (
                    <input autoFocus value={text} maxLength={120} onChange={(e) => setText(e.target.value)} onBlur={finish}
                        onKeyDown={(e) => { if (e.key === 'Enter') finish(); if (e.key === 'Escape') setEditing(false); }}
                        className="nodrag w-32 rounded border border-indigo-400 bg-white px-1 text-center text-[13px] text-slate-900 dark:!bg-slate-950 dark:!text-slate-100" />
                ) : data.label}
            </div>
            {[Position.Top, Position.Right, Position.Bottom, Position.Left].map((p) => (
                <Handle key={p} id={p} type="source" position={p} className="!h-2.5 !w-2.5 !border-indigo-500 !bg-indigo-400" />
            ))}
        </div>
    );
}

const nodeTypes = { shape: ShapeNode };

/** Add an arrow unless the same one already exists. */
function addEdge(c, edges) {
    const dup = edges.some((e) => e.source === c.source && e.target === c.target && (e.sourceHandle ?? null) === (c.sourceHandle ?? null) && (e.targetHandle ?? null) === (c.targetHandle ?? null));
    return dup ? edges : [...edges, c];
}
const arrow = { type: MarkerType.ArrowClosed };

const toFlow = (graph) => ({
    nodes: (graph?.nodes ?? []).map((n) => ({ id: n.id, type: 'shape', position: { x: n.x, y: n.y }, data: { label: n.label, shape: n.shape } })),
    edges: (graph?.edges ?? []).map((e) => ({ id: e.id, source: e.source, target: e.target, sourceHandle: e.sh ?? null, targetHandle: e.th ?? null, label: e.label || undefined, type: 'smoothstep', markerEnd: arrow })),
});

const toGraph = (nodes, edges, direction) => ({
    direction,
    nodes: nodes.map((n) => ({ id: n.id, shape: n.data.shape, label: n.data.label, x: Math.round(n.position.x), y: Math.round(n.position.y) })),
    edges: edges.map((e) => ({ id: e.id, source: e.source, target: e.target, sh: e.sourceHandle ?? null, th: e.targetHandle ?? null, label: typeof e.label === 'string' ? e.label : '' })),
});

function Flow({ graph, onChange }) {
    const theme = useTheme();
    const rf = useReactFlow();
    const pane = useRef(null);
    const initial = useRef(toFlow(graph)).current;
    const [nodes, setNodes] = useState(initial.nodes);
    const [edges, setEdges] = useState(initial.edges);
    const [direction, setDirection] = useState(graph?.direction === 'LR' ? 'LR' : 'TD');
    const [past, setPast] = useState([]);
    const [future, setFuture] = useState([]);
    const counter = useRef(Math.max(0, ...initial.nodes.map((n) => parseInt(n.id.replace(/\D/g, ''), 10) || 0)));
    const edgeCounter = useRef(initial.edges.length);

    const snapshot = useCallback((ns, es) => { setPast((p) => [...p.slice(-30), { nodes: ns, edges: es }]); setFuture([]); }, []);
    const emit = (ns, es, dir = direction) => onChange(toGraph(ns, es, dir));

    const rename = useCallback((id, label) => {
        setNodes((ns) => { snapshot(ns, edges); const next = ns.map((n) => (n.id === id ? { ...n, data: { ...n.data, label } } : n)); emit(next, edges); return next; });
    }, [edges, direction]);

    // Every node carries the rename callback so the box can edit itself.
    const view = nodes.map((n) => ({ ...n, data: { ...n.data, rename } }));
    const selectedEdge = edges.find((e) => e.selected);

    const add = (shape) => {
        if (nodes.length >= MAX_NODES) return;
        counter.current += 1;
        // Drop the new box in the middle of what the student can see, nudged so several do not stack.
        const box = pane.current?.getBoundingClientRect();
        const nudge = (counter.current % 5) * 24;
        const centre = box ? rf.screenToFlowPosition({ x: box.left + box.width / 2 + nudge, y: box.top + box.height / 2 + nudge }) : { x: 100, y: 100 };
        const n = { id: 'n' + counter.current, type: 'shape', position: { x: centre.x - 80, y: centre.y - 28 }, data: { label: SHAPES[shape].text, shape } };
        snapshot(nodes, edges);
        const next = [...nodes, n];
        setNodes(next); emit(next, edges);
    };

    const undo = () => { const last = past[past.length - 1]; if (!last) return; setFuture((f) => [{ nodes, edges }, ...f]); setPast(past.slice(0, -1)); setNodes(last.nodes); setEdges(last.edges); emit(last.nodes, last.edges); };
    const redo = () => { const nxt = future[0]; if (!nxt) return; setPast((p) => [...p, { nodes, edges }]); setFuture(future.slice(1)); setNodes(nxt.nodes); setEdges(nxt.edges); emit(nxt.nodes, nxt.edges); };

    // React Flow v13 hands over a changeset (move, select, measure, remove); toArray() lists it and applyTo() applies it.
    const onNodesChange = (changes) => {
        const list = changes.toArray();
        const removing = list.some((c) => c.type === 'remove');
        if (removing) snapshot(nodes, edges);
        const next = changes.applyTo(nodes);
        setNodes(next);
        if (removing || list.some((c) => c.type === 'position' && c.dragging === false)) emit(next, edges);
    };
    const onEdgesChange = (changes) => {
        const removing = changes.toArray().some((c) => c.type === 'remove');
        if (removing) snapshot(nodes, edges);
        const next = changes.applyTo(edges);
        setEdges(next);
        if (removing) emit(nodes, next);
    };
    const onConnect = (c) => {
        if (c.source === c.target) return;
        snapshot(nodes, edges);
        edgeCounter.current += 1;
        const next = addEdge({ ...c, id: 'e' + Date.now() + edgeCounter.current, type: 'smoothstep', markerEnd: arrow }, edges);
        setEdges(next); emit(nodes, next);
    };
    const labelEdge = (text) => {
        const next = edges.map((e) => (e.selected ? { ...e, label: text || undefined } : e));
        setEdges(next); emit(nodes, next);
    };
    const changeDirection = (d) => { setDirection(d); emit(nodes, edges, d); };

    const btn = 'rounded-md border border-slate-300 bg-white px-2 py-1 text-xs font-medium text-slate-800 hover:bg-slate-100 disabled:opacity-40 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100 dark:hover:bg-slate-700';

    return (
        <div className="flex flex-col gap-2">
            <div className="flex flex-wrap items-center gap-1.5">
                {Object.entries(SHAPES).map(([k, s]) => <button key={k} type="button" className={btn} onClick={() => add(k)} disabled={nodes.length >= MAX_NODES}>+ {s.label}</button>)}
                <span className="mx-1 h-4 w-px bg-slate-300 dark:bg-slate-600" />
                <button type="button" className={btn} onClick={undo} disabled={!past.length}>Undo</button>
                <button type="button" className={btn} onClick={redo} disabled={!future.length}>Redo</button>
                <label className="ml-auto flex items-center gap-1 text-xs text-slate-600 dark:text-slate-300">Reading direction
                    <select value={direction} onChange={(e) => changeDirection(e.target.value)} className="rounded-md border border-slate-300 bg-white px-1 py-0.5 text-xs text-slate-800 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100">
                        <option value="TD">Top to bottom</option><option value="LR">Left to right</option>
                    </select></label>
            </div>
            <div ref={pane} className="overflow-hidden rounded-xl ring-1 ring-slate-300 dark:ring-slate-600" style={{ height: 460 }}>
                <ReactFlow nodes={view} edges={edges} nodeTypes={nodeTypes} onNodesChange={onNodesChange} onEdgesChange={onEdgesChange} onConnect={onConnect}
                    connectionMode="loose" zoomOnDoubleClick={false} colorMode={theme} className={theme} style={{ background: theme === 'dark' ? '#0f172a' : '#f8fafc' }} fitView fitViewOptions={{ padding: 0.3, maxZoom: 1 }} deleteKeyCode={['Backspace', 'Delete']} proOptions={{ hideAttribution: true }}>
                    <Background gap={18} />
                    <Controls showInteractive={false} />
                </ReactFlow>
            </div>
            <div className="flex min-h-[1.75rem] flex-wrap items-center gap-2 text-xs text-slate-600 dark:text-slate-300">
                {selectedEdge ? (
                    <label className="flex items-center gap-1">Arrow label
                        <input value={typeof selectedEdge.label === 'string' ? selectedEdge.label : ''} maxLength={120} onChange={(e) => labelEdge(e.target.value)} placeholder="e.g. Yes"
                            className="rounded-md border border-slate-300 bg-white px-1.5 py-0.5 text-xs text-slate-900 dark:border-slate-600 dark:!bg-slate-800 dark:!text-slate-100" /></label>
                ) : <span>Drag the dots on a box to draw an arrow. Double-click a box to rename it. Click an arrow to label it. Press Delete to remove the selected item.</span>}
            </div>
        </div>
    );
}

/** Mounts the visual editor. Returns { update(graph), destroy() }. Loaded on demand (see app.js). */
export function mount(el, { graph = null, onChange = () => {} } = {}) {
    const root = createRoot(el);
    let key = 0;
    const render = (g) => root.render(<ReactFlowProvider key={key}><Flow graph={g} onChange={onChange} /></ReactFlowProvider>);
    render(graph);

    return {
        update(next) { key += 1; render(next); },
        destroy() { root.unmount(); },
    };
}
