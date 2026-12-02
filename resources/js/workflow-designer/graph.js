export const START_ID = '__start';
export const END_ID = '__end';
export const ELSE_HANDLE = 'else';
export const NEXT_HANDLE = 'next';

export const OPERATORS = [
    { value: '=', label: 'equals' },
    { value: '!=', label: 'does not equal' },
    { value: '>', label: 'is greater than' },
    { value: '>=', label: 'is at least' },
    { value: '<', label: 'is less than' },
    { value: '<=', label: 'is at most' },
    { value: 'in', label: 'is one of' },
    { value: 'not_in', label: 'is not one of' },
    { value: 'empty', label: 'is empty' },
    { value: 'not_empty', label: 'is not empty' },
];

export const VALUELESS_OPERATORS = ['empty', 'not_empty'];

export const ASSIGNEE_TYPES = [
    { value: 'user', label: 'User' },
    { value: 'role', label: 'Role' },
    { value: 'group', label: 'Group' },
    { value: 'unit', label: 'Organization unit' },
    { value: 'employee', label: 'Employee' },
];

const NODE_WIDTH = 260;
const H_GAP = 90;
const V_GAP = 170;

let uid = 0;
export const nextUid = () => `${Date.now().toString(36)}${(uid++).toString(36)}`;

export const operatorLabel = (operator) => OPERATORS.find((item) => item.value === operator)?.label ?? operator;

export const branchSummary = (branch) => {
    const field = branch.field || 'field';

    if (VALUELESS_OPERATORS.includes(branch.operator)) {
        return `${field} ${operatorLabel(branch.operator)}`;
    }

    return `${field} ${operatorLabel(branch.operator)} ${branch.value === '' || branch.value == null ? '…' : branch.value}`;
};

export const branchHandleId = (branch) => `branch-${branch.id}`;

export const isStep = (node) => node.type === 'approval' || node.type === 'condition';

export const parseConfiguration = (value) => {
    if (value && typeof value === 'object') {
        return value;
    }

    if (typeof value === 'string' && value.trim() !== '') {
        try {
            return JSON.parse(value);
        } catch (error) {
            return { steps: [] };
        }
    }

    return { steps: [] };
};

export const uniqueKey = (nodes, prefix) => {
    const used = new Set(nodes.map((node) => node.data?.key));
    let index = nodes.filter((node) => node.type === prefix).length + 1;

    while (used.has(`${prefix}_${index}`)) {
        index += 1;
    }

    return `${prefix}_${index}`;
};

const listToText = (value) => (Array.isArray(value) ? value.join(', ') : (value ?? ''));

const edgeBase = { type: 'smoothstep' };

/**
 * Turn the stored JSON configuration into React Flow nodes and edges.
 */
export const deserialize = (configuration) => {
    const steps = Array.isArray(configuration?.steps) ? configuration.steps : [];
    const nodes = [];
    const edges = [];
    const idByKey = new Map();

    steps.forEach((step, index) => {
        idByKey.set(String(step.key ?? `step_${index + 1}`), `node-${step.key ?? `step_${index + 1}`}`);
    });

    const resolveTarget = (target) => (target ? (idByKey.get(String(target)) ?? END_ID) : END_ID);

    const addEdge = (source, sourceHandle, target, label) => {
        edges.push({ ...edgeBase, id: `${source}:${sourceHandle}`, source, sourceHandle, target, label });
    };

    steps.forEach((step, index) => {
        const key = String(step.key ?? `step_${index + 1}`);
        const id = idByKey.get(key);
        const following = steps[index + 1];
        const next = Object.prototype.hasOwnProperty.call(step, 'next')
            ? step.next
            : (following ? (following.key ?? `step_${index + 2}`) : null);

        const position = step.position && Number.isFinite(Number(step.position.x)) && Number.isFinite(Number(step.position.y))
            ? { x: Number(step.position.x), y: Number(step.position.y) }
            : null;

        if (step.type === 'condition') {
            const branches = (step.branches ?? []).map((branch) => ({
                id: nextUid(),
                field: branch.field ?? '',
                operator: branch.operator ?? '=',
                value: listToText(branch.value),
                next: branch.next ?? null,
            }));

            nodes.push({
                id,
                type: 'condition',
                position: position ?? { x: 0, y: 0 },
                data: { key, name: step.name ?? key, branches, hasPosition: position !== null },
            });

            branches.forEach((branch) => addEdge(id, branchHandleId(branch), resolveTarget(branch.next), branchSummary(branch)));
            addEdge(id, ELSE_HANDLE, resolveTarget(next), 'Otherwise');

            return;
        }

        nodes.push({
            id,
            type: 'approval',
            position: position ?? { x: 0, y: 0 },
            data: {
                key,
                name: step.name ?? key,
                mode: step.mode === 'any' ? 'any' : 'all',
                dueDays: step.due_days ?? '',
                assignees: (step.assignees ?? []).map((assignee) => ({
                    type: assignee.type ?? 'user',
                    value: assignee.value ?? assignee.id ?? '',
                    label: assignee.label ?? '',
                })),
                hasPosition: position !== null,
            },
        });

        addEdge(id, NEXT_HANDLE, resolveTarget(next));
    });

    nodes.push({ id: START_ID, type: 'start', position: { x: 0, y: 0 }, data: {}, deletable: false });
    nodes.push({ id: END_ID, type: 'end', position: { x: 0, y: 0 }, data: {}, deletable: false });

    const first = nodes.find(isStep);

    if (first) {
        addEdge(START_ID, NEXT_HANDLE, first.id);
    }

    const needsLayout = nodes.some((node) => isStep(node) && node.data.hasPosition === false);

    return { nodes: needsLayout ? autoLayout(nodes, edges) : placeTerminals(nodes), edges };
};

const handleRank = (node, handle) => {
    if (node.type !== 'condition') {
        return 0;
    }

    const index = node.data.branches.findIndex((branch) => branchHandleId(branch) === handle);

    return index === -1 ? node.data.branches.length : index;
};

/**
 * Order steps by walking the graph from the first step so the server's
 * "first step starts the workflow" rule matches what the canvas shows.
 */
const orderedSteps = (nodes, edges) => {
    const steps = nodes.filter(isStep);
    const byId = new Map(steps.map((node) => [node.id, node]));
    const startEdge = edges.find((edge) => edge.source === START_ID);
    const order = [];
    const seen = new Set();
    const queue = startEdge && byId.has(startEdge.target) ? [startEdge.target] : [];

    while (queue.length) {
        const id = queue.shift();

        if (seen.has(id) || !byId.has(id)) {
            continue;
        }

        seen.add(id);
        const node = byId.get(id);
        order.push(node);

        edges
            .filter((edge) => edge.source === id)
            .sort((a, b) => handleRank(node, a.sourceHandle) - handleRank(node, b.sourceHandle))
            .forEach((edge) => queue.push(edge.target));
    }

    steps.forEach((node) => {
        if (!seen.has(node.id)) {
            order.push(node);
        }
    });

    return order;
};

const targetKey = (edge, nodes) => {
    if (!edge || edge.target === END_ID) {
        return null;
    }

    return nodes.find((node) => node.id === edge.target)?.data?.key ?? null;
};

const splitList = (value) =>
    String(value ?? '')
        .split(',')
        .map((item) => item.trim())
        .filter((item) => item !== '');

const roundPosition = (position) => ({ x: Math.round(position.x), y: Math.round(position.y) });

/**
 * Turn the canvas back into the JSON configuration stored on the definition.
 */
export const serialize = (nodes, edges) => ({
    steps: orderedSteps(nodes, edges).map((node) => {
        const edgeFor = (handle) => edges.find((edge) => edge.source === node.id && edge.sourceHandle === handle);

        if (node.type === 'condition') {
            return {
                key: node.data.key,
                name: node.data.name,
                type: 'condition',
                branches: node.data.branches.map((branch) => ({
                    field: branch.field,
                    operator: branch.operator,
                    value: VALUELESS_OPERATORS.includes(branch.operator)
                        ? null
                        : ['in', 'not_in'].includes(branch.operator)
                            ? splitList(branch.value)
                            : branch.value,
                    next: targetKey(edgeFor(branchHandleId(branch)), nodes),
                })),
                next: targetKey(edgeFor(ELSE_HANDLE), nodes),
                position: roundPosition(node.position),
            };
        }

        return {
            key: node.data.key,
            name: node.data.name,
            type: 'approval',
            mode: node.data.mode,
            due_days: node.data.dueDays === '' || node.data.dueDays == null ? null : Number(node.data.dueDays),
            assignees: node.data.assignees.map((assignee) => ({
                type: assignee.type,
                value: ['user', 'unit', 'employee'].includes(assignee.type) && assignee.value !== ''
                    ? Number(assignee.value)
                    : assignee.value,
                label: assignee.label || null,
            })),
            next: targetKey(edgeFor(NEXT_HANDLE), nodes),
            position: roundPosition(node.position),
        };
    }),
});

/**
 * Problems the server would reject, surfaced while editing.
 */
export const findIssues = (nodes, edges) => {
    const steps = nodes.filter(isStep);

    if (steps.length === 0) {
        return ['Add at least one approval step.'];
    }

    const issues = [];

    if (!edges.some((edge) => edge.source === START_ID)) {
        issues.push('Connect the Start node to the first step.');
    }

    if (!steps.some((node) => node.type === 'approval')) {
        issues.push('A workflow needs at least one approval step.');
    }

    const reachable = new Set();
    const queue = edges.filter((edge) => edge.source === START_ID).map((edge) => edge.target);

    while (queue.length) {
        const id = queue.shift();

        if (reachable.has(id)) {
            continue;
        }

        reachable.add(id);
        edges.filter((edge) => edge.source === id).forEach((edge) => queue.push(edge.target));
    }

    steps.forEach((node) => {
        const name = node.data.name || node.data.key;

        if (!reachable.has(node.id)) {
            issues.push(`“${name}” is not connected to the Start node.`);
        }

        if (node.type === 'approval' && node.data.assignees.length === 0) {
            issues.push(`“${name}” needs at least one assignee.`);
        } else if (node.type === 'approval' && node.data.assignees.some((assignee) => assignee.value === '')) {
            issues.push(`“${name}” has an assignee without a value.`);
        }

        if (node.type === 'condition' && node.data.branches.length === 0) {
            issues.push(`“${name}” needs at least one rule.`);
        } else if (node.type === 'condition' && node.data.branches.some((branch) => !/^(subject|metadata)\.\S+$/.test(branch.field))) {
            issues.push(`“${name}” rules must test subject.<attribute> or metadata.<key>.`);
        }
    });

    return issues;
};

/**
 * Whether adding source -> target would create a loop.
 */
export const wouldCreateCycle = (edges, source, target) => {
    if (source === target) {
        return true;
    }

    const seen = new Set();
    const stack = [target];

    while (stack.length) {
        const id = stack.pop();

        if (id === source) {
            return true;
        }

        if (seen.has(id)) {
            continue;
        }

        seen.add(id);
        edges.filter((edge) => edge.source === id).forEach((edge) => stack.push(edge.target));
    }

    return false;
};

const placeTerminals = (nodes) => {
    const steps = nodes.filter(isStep);

    if (steps.length === 0) {
        return nodes.map((node) => (node.id === END_ID ? { ...node, position: { x: 90, y: V_GAP * 2 } } : node));
    }

    const top = Math.min(...steps.map((node) => node.position.y));
    const bottom = Math.max(...steps.map((node) => node.position.y));
    const x = steps[0].position.x + NODE_WIDTH / 2 - 40;

    return nodes.map((node) => {
        if (node.id === START_ID) {
            return { ...node, position: { x, y: top - 110 } };
        }

        if (node.id === END_ID) {
            return { ...node, position: { x, y: bottom + V_GAP + 40 } };
        }

        return node;
    });
};

/**
 * Simple layered top-to-bottom layout (longest path depth per node).
 */
export const autoLayout = (nodes, edges) => {
    const depth = new Map([[START_ID, 0]]);
    const queue = [START_ID];
    let guard = 0;

    while (queue.length && guard < 5000) {
        guard += 1;
        const id = queue.shift();

        edges
            .filter((edge) => edge.source === id)
            .forEach((edge) => {
                const candidate = (depth.get(id) ?? 0) + 1;

                if (candidate > (depth.get(edge.target) ?? -1) && candidate <= nodes.length + 1) {
                    depth.set(edge.target, candidate);
                    queue.push(edge.target);
                }
            });
    }

    const maxDepth = Math.max(0, ...[...depth].filter(([id]) => id !== END_ID).map(([, value]) => value));

    // End sits below everything else; disconnected nodes go to trailing layers.
    depth.set(END_ID, maxDepth + 1);
    let orphanLayer = maxDepth + 2;

    nodes.forEach((node) => {
        if (!depth.has(node.id)) {
            depth.set(node.id, orphanLayer);
            orphanLayer += 1;
        }
    });

    const layers = new Map();

    nodes.forEach((node) => {
        const layer = depth.get(node.id);
        layers.set(layer, [...(layers.get(layer) ?? []), node.id]);
    });

    return nodes.map((node) => {
        const siblings = layers.get(depth.get(node.id));
        const offset = (siblings.indexOf(node.id) - (siblings.length - 1) / 2) * (NODE_WIDTH + H_GAP);
        const narrow = node.type === 'start' || node.type === 'end';

        return {
            ...node,
            position: { x: Math.round(offset + (narrow ? (NODE_WIDTH - 80) / 2 : 0)), y: depth.get(node.id) * V_GAP },
            data: { ...node.data, hasPosition: true },
        };
    });
};
