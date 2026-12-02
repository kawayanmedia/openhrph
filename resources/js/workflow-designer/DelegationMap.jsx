import { useMemo, useState, useEffect } from 'react';
import { Background, BackgroundVariant, Controls, Handle, MarkerType, Position, ReactFlow, ReactFlowProvider } from '@xyflow/react';

const UserNode = ({ data }) => (
    <div
        className={`w-[190px] rounded-xl border bg-white px-3 py-2 text-left text-sm shadow-sm dark:bg-navy-900 ${
            data.focus ? 'border-teal-500 ring-2 ring-teal-500/30' : 'border-slate-200 dark:border-navy-700'
        }`}
    >
        <Handle type="target" position={Position.Left} className="!h-2.5 !w-2.5 !border-2 !border-white !bg-teal-600 dark:!border-navy-900" />
        <span className="block truncate font-semibold text-navy-900 dark:text-white">{data.name}</span>
        <Handle type="source" position={Position.Right} className="!h-2.5 !w-2.5 !border-2 !border-white !bg-teal-600 dark:!border-navy-900" />
    </div>
);

const nodeTypes = { user: UserNode };

const layoutUsers = (users, delegations) => {
    const incoming = new Set(delegations.map((item) => item.delegatee_id));
    const layer = new Map();
    const queue = users.filter((user) => !incoming.has(user.id)).map((user) => user.id);

    queue.forEach((id) => layer.set(id, 0));

    for (let guard = 0; queue.length && guard < 2000; guard += 1) {
        const id = queue.shift();

        delegations
            .filter((item) => item.delegator_id === id)
            .forEach((item) => {
                const candidate = (layer.get(id) ?? 0) + 1;

                if (candidate > (layer.get(item.delegatee_id) ?? -1) && candidate <= users.length) {
                    layer.set(item.delegatee_id, candidate);
                    queue.push(item.delegatee_id);
                }
            });
    }

    const rows = new Map();

    return users.map((user) => {
        const column = layer.get(user.id) ?? 0;
        const row = rows.get(column) ?? 0;
        rows.set(column, row + 1);

        return { user, position: { x: column * 460, y: row * 100 } };
    });
};

const DelegationCanvas = ({ users, delegations, focus }) => {
    const [mode, setMode] = useState(document.documentElement.classList.contains('dark') ? 'dark' : 'light');

    useEffect(() => {
        const observer = new MutationObserver(() =>
            setMode(document.documentElement.classList.contains('dark') ? 'dark' : 'light'),
        );
        observer.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });

        return () => observer.disconnect();
    }, []);

    const { nodes, edges } = useMemo(
        () => ({
            nodes: layoutUsers(users, delegations).map(({ user, position }) => ({
                id: `user-${user.id}`,
                type: 'user',
                position,
                draggable: true,
                data: { name: user.name, focus: user.id === focus?.delegator_id || user.id === focus?.delegatee_id },
            })),
            edges: delegations.map((item) => ({
                id: `delegation-${item.id}`,
                source: `user-${item.delegator_id}`,
                target: `user-${item.delegatee_id}`,
                type: 'smoothstep',
                animated: item.current,
                label: `${item.starts_at} → ${item.ends_at}${item.current ? '' : ' (not in effect)'}`,
                markerEnd: { type: MarkerType.ArrowClosed },
                labelStyle: { fontSize: 11 },
                labelBgPadding: [6, 3],
                labelBgBorderRadius: 4,
                style: item.id === focus?.id ? { strokeWidth: 2.5 } : { opacity: 0.7 },
            })),
        }),
        [users, delegations, focus],
    );

    return (
        <div className="h-[420px] overflow-hidden rounded-xl border border-slate-200 dark:border-navy-700">
            <ReactFlow
                nodes={nodes}
                edges={edges}
                nodeTypes={nodeTypes}
                nodesConnectable={false}
                elementsSelectable={false}
                colorMode={mode}
                fitView
                fitViewOptions={{ padding: 0.25 }}
                minZoom={0.3}
            >
                <Background variant={BackgroundVariant.Dots} gap={18} />
                <Controls showInteractive={false} />
            </ReactFlow>
        </div>
    );
};

export const DelegationMap = (props) => (
    <ReactFlowProvider>
        <DelegationCanvas {...props} />
    </ReactFlowProvider>
);
