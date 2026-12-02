import { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import {
    Background,
    BackgroundVariant,
    Controls,
    MarkerType,
    MiniMap,
    ReactFlow,
    ReactFlowProvider,
    useEdgesState,
    useNodesState,
    useReactFlow,
} from '@xyflow/react';
import {
    ELSE_HANDLE,
    END_ID,
    NEXT_HANDLE,
    START_ID,
    autoLayout,
    branchHandleId,
    branchSummary,
    deserialize,
    findIssues,
    isStep,
    nextUid,
    serialize,
    uniqueKey,
    wouldCreateCycle,
} from './graph';
import { DesignerContext, nodeTypes } from './nodes.jsx';
import { Inspector } from './Inspector.jsx';

const useColorMode = () => {
    const read = () => (document.documentElement.classList.contains('dark') ? 'dark' : 'light');
    const [mode, setMode] = useState(read);

    useEffect(() => {
        const observer = new MutationObserver(() => setMode(read()));
        observer.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });

        return () => observer.disconnect();
    }, []);

    return mode;
};

const toolbarButton =
    'rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-700 shadow-sm hover:bg-slate-50 disabled:opacity-50 dark:border-navy-700 dark:bg-navy-900 dark:text-slate-200 dark:hover:bg-navy-800';

const edgeLabel = (node, handle) => {
    if (handle === ELSE_HANDLE) {
        return 'Otherwise';
    }

    const branch = node?.data?.branches?.find((item) => branchHandleId(item) === handle);

    return branch ? branchSummary(branch) : undefined;
};

const Canvas = ({ configuration, options, readOnly, onChange }) => {
    const initial = useMemo(() => deserialize(configuration), []); // eslint-disable-line react-hooks/exhaustive-deps
    const [nodes, setNodes, onNodesChange] = useNodesState(initial.nodes);
    const [edges, setEdges, onEdgesChange] = useEdgesState(initial.edges);
    const { fitView } = useReactFlow();
    const colorMode = useColorMode();
    const mirrored = useRef(false);

    useEffect(() => {
        if (readOnly) {
            return undefined;
        }

        // The first pass only mirrors the stored value; don't dirty the form for it.
        if (!mirrored.current) {
            mirrored.current = true;

            return undefined;
        }

        const timer = window.setTimeout(() => onChange?.(serialize(nodes, edges)), 150);

        return () => window.clearTimeout(timer);
    }, [nodes, edges]); // eslint-disable-line react-hooks/exhaustive-deps

    useEffect(() => {
        const timer = window.setTimeout(() => fitView({ padding: 0.2 }), 120);

        return () => window.clearTimeout(timer);
    }, []); // eslint-disable-line react-hooks/exhaustive-deps

    const issues = useMemo(() => findIssues(nodes, edges), [nodes, edges]);
    const selected = nodes.find((node) => node.selected && isStep(node)) ?? null;
    const context = useMemo(() => ({ options, readOnly }), [options, readOnly]);
    const displayEdges = useMemo(
        () =>
            edges.map((edge) => ({
                ...edge,
                markerEnd: { type: MarkerType.ArrowClosed },
                labelBgPadding: [6, 3],
                labelBgBorderRadius: 4,
                labelStyle: { fontSize: 11 },
            })),
        [edges],
    );

    const onConnect = useCallback(
        (connection) => {
            const handle = connection.sourceHandle ?? NEXT_HANDLE;
            const source = nodes.find((node) => node.id === connection.source);

            setEdges((current) => [
                ...current.filter((edge) => !(edge.source === connection.source && (edge.sourceHandle ?? NEXT_HANDLE) === handle)),
                {
                    id: `${connection.source}:${handle}`,
                    type: 'smoothstep',
                    source: connection.source,
                    sourceHandle: handle,
                    target: connection.target,
                    label: edgeLabel(source, handle),
                },
            ]);
        },
        [nodes, setEdges],
    );

    const isValidConnection = useCallback(
        (connection) =>
            connection.target !== START_ID &&
            connection.source !== END_ID &&
            !wouldCreateCycle(
                edges.filter((edge) => !(edge.source === connection.source && edge.sourceHandle === connection.sourceHandle)),
                connection.source,
                connection.target,
            ),
        [edges],
    );

    const updateNodeData = (id, patch) => {
        const updated = nodes.map((node) => (node.id === id ? { ...node, data: { ...node.data, ...patch } } : node));
        const node = updated.find((item) => item.id === id);

        setNodes(updated);

        if (node?.type === 'condition') {
            const handles = new Set([ELSE_HANDLE, ...node.data.branches.map(branchHandleId)]);

            setEdges((current) =>
                current
                    .filter((edge) => edge.source !== id || handles.has(edge.sourceHandle))
                    .map((edge) => (edge.source === id ? { ...edge, label: edgeLabel(node, edge.sourceHandle) } : edge)),
            );
        }
    };

    const addNode = (type) => {
        const steps = nodes.filter(isStep);
        const bottom = steps.length ? Math.max(...steps.map((node) => node.position.y)) : -170;
        const key = uniqueKey(nodes, type);
        const data =
            type === 'condition'
                ? {
                      key,
                      name: 'Condition',
                      hasPosition: true,
                      branches: [{ id: nextUid(), field: 'subject.', operator: '=', value: '', next: null }],
                  }
                : { key, name: 'New approval', mode: 'all', dueDays: '', assignees: [], hasPosition: true };

        setNodes([
            ...nodes.map((node) => ({ ...node, selected: false })),
            { id: `node-${key}`, type, position: { x: 0, y: bottom + 170 }, data, selected: true },
        ]);
    };

    const removeSelected = () => {
        if (!selected) {
            return;
        }

        setNodes(nodes.filter((node) => node.id !== selected.id));
        setEdges((current) => current.filter((edge) => edge.source !== selected.id && edge.target !== selected.id));
    };

    const layout = () => {
        setNodes(autoLayout(nodes, edges));
        window.requestAnimationFrame(() => fitView({ padding: 0.2, duration: 250 }));
    };

    return (
        <DesignerContext.Provider value={context}>
            <div className="flex flex-col gap-3 lg:flex-row">
                <div className="min-w-0 flex-1">
                    {!readOnly && (
                        <div className="mb-2 flex flex-wrap gap-2">
                            <button type="button" className={toolbarButton} onClick={() => addNode('approval')}>
                                + Approval step
                            </button>
                            <button type="button" className={toolbarButton} onClick={() => addNode('condition')}>
                                + Condition
                            </button>
                            <button type="button" className={toolbarButton} onClick={layout}>
                                Auto layout
                            </button>
                            <button type="button" className={toolbarButton} disabled={!selected} onClick={removeSelected}>
                                Delete selected
                            </button>
                        </div>
                    )}
                    <div className="h-[600px] overflow-hidden rounded-xl border border-slate-200 dark:border-navy-700">
                        <ReactFlow
                            nodes={nodes}
                            edges={displayEdges}
                            nodeTypes={nodeTypes}
                            onNodesChange={onNodesChange}
                            onEdgesChange={onEdgesChange}
                            onConnect={onConnect}
                            isValidConnection={isValidConnection}
                            nodesDraggable={!readOnly}
                            nodesConnectable={!readOnly}
                            elementsSelectable={!readOnly}
                            deleteKeyCode={readOnly ? null : ['Backspace', 'Delete']}
                            colorMode={colorMode}
                            minZoom={0.2}
                            fitView
                            fitViewOptions={{ padding: 0.2 }}
                        >
                            <Background variant={BackgroundVariant.Dots} gap={18} />
                            <Controls showInteractive={false} />
                            <MiniMap pannable zoomable className="!hidden sm:!block" />
                        </ReactFlow>
                    </div>
                </div>
                {!readOnly && (
                    <aside className="w-full shrink-0 space-y-3 lg:w-80">
                        {selected ? (
                            <Inspector node={selected} options={options} onChange={(patch) => updateNodeData(selected.id, patch)} />
                        ) : (
                            <div className="rounded-xl border border-dashed border-slate-300 p-4 text-sm text-slate-500 dark:border-navy-700 dark:text-slate-400">
                                Select a step to edit it. Drag from a node’s handle to another node to connect steps; a
                                step with no outgoing connection ends the workflow.
                            </div>
                        )}

                        {issues.length > 0 && (
                            <div className="rounded-xl border border-amber-300 bg-amber-50 p-3 text-xs text-amber-900 dark:border-amber-500/40 dark:bg-amber-500/10 dark:text-amber-200">
                                <p className="mb-1 font-semibold">Fix before saving</p>
                                <ul className="list-disc space-y-0.5 pl-4">
                                    {issues.map((issue) => (
                                        <li key={issue}>{issue}</li>
                                    ))}
                                </ul>
                            </div>
                        )}
                    </aside>
                )}
            </div>
        </DesignerContext.Provider>
    );
};

export const WorkflowDesigner = (props) => (
    <ReactFlowProvider>
        <Canvas {...props} />
    </ReactFlowProvider>
);
