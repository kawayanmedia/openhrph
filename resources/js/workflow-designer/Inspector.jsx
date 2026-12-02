import { ASSIGNEE_TYPES, OPERATORS, VALUELESS_OPERATORS, nextUid } from './graph';

const label = 'mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400';
const input = 'ui-input w-full';
const select = 'ui-select w-full';
const ghostButton =
    'rounded-lg border border-slate-200 px-2 py-1 text-xs font-medium text-slate-600 hover:bg-slate-50 dark:border-navy-700 dark:text-slate-300 dark:hover:bg-navy-800';

const Field = ({ title, children }) => (
    <div>
        <span className={label}>{title}</span>
        {children}
    </div>
);

const AssigneeRow = ({ assignee, options, onChange, onRemove }) => {
    const choices = options?.[assignee.type] ?? [];
    const known = choices.some((choice) => String(choice.value) === String(assignee.value));

    const change = (patch) => onChange({ ...assignee, ...patch });

    return (
        <li className="space-y-1.5 rounded-lg border border-slate-200 p-2 dark:border-navy-700">
            <div className="flex gap-1.5">
                <select
                    className={select}
                    value={assignee.type}
                    aria-label="Assignee type"
                    onChange={(event) => change({ type: event.target.value, value: '', label: '' })}
                >
                    {ASSIGNEE_TYPES.map((type) => (
                        <option key={type.value} value={type.value}>
                            {type.label}
                        </option>
                    ))}
                </select>
                <button type="button" className={ghostButton} onClick={onRemove} aria-label="Remove assignee">
                    ✕
                </button>
            </div>
            {choices.length > 0 ? (
                <select
                    className={select}
                    value={assignee.value}
                    aria-label="Assignee"
                    onChange={(event) => {
                        const choice = choices.find((item) => String(item.value) === event.target.value);
                        change({ value: event.target.value, label: choice?.label ?? '' });
                    }}
                >
                    <option value="">Select…</option>
                    {!known && assignee.value !== '' && <option value={assignee.value}>{assignee.label || assignee.value}</option>}
                    {choices.map((choice) => (
                        <option key={choice.value} value={choice.value}>
                            {choice.label}
                        </option>
                    ))}
                </select>
            ) : (
                <input
                    className={input}
                    value={assignee.value}
                    aria-label="Assignee value"
                    placeholder="Name or ID"
                    onChange={(event) => change({ value: event.target.value, label: event.target.value })}
                />
            )}
        </li>
    );
};

const ApprovalInspector = ({ node, options, onChange }) => {
    const { data } = node;
    const setAssignee = (index, assignee) =>
        onChange({ assignees: data.assignees.map((item, position) => (position === index ? assignee : item)) });

    return (
        <>
            <Field title="Step name">
                <input className={input} value={data.name} onChange={(event) => onChange({ name: event.target.value })} />
            </Field>

            <div className="grid grid-cols-2 gap-2">
                <Field title="Approval mode">
                    <select className={select} value={data.mode} onChange={(event) => onChange({ mode: event.target.value })}>
                        <option value="all">All must approve</option>
                        <option value="any">Any one approves</option>
                    </select>
                </Field>
                <Field title="Due (days)">
                    <input
                        className={input}
                        type="number"
                        min="0"
                        value={data.dueDays}
                        onChange={(event) => onChange({ dueDays: event.target.value })}
                    />
                </Field>
            </div>

            <Field title="Assignees">
                <ul className="space-y-2">
                    {data.assignees.map((assignee, index) => (
                        <AssigneeRow
                            key={index}
                            assignee={assignee}
                            options={options}
                            onChange={(next) => setAssignee(index, next)}
                            onRemove={() => onChange({ assignees: data.assignees.filter((_, position) => position !== index) })}
                        />
                    ))}
                </ul>
                <button
                    type="button"
                    className={`${ghostButton} mt-2`}
                    onClick={() => onChange({ assignees: [...data.assignees, { type: 'group', value: '', label: '' }] })}
                >
                    + Add assignee
                </button>
            </Field>
        </>
    );
};

const ConditionInspector = ({ node, onChange }) => {
    const { data } = node;
    const setBranch = (id, patch) =>
        onChange({ branches: data.branches.map((branch) => (branch.id === id ? { ...branch, ...patch } : branch)) });

    return (
        <>
            <Field title="Condition name">
                <input className={input} value={data.name} onChange={(event) => onChange({ name: event.target.value })} />
            </Field>

            <Field title="Rules (first match wins)">
                <ul className="space-y-2">
                    {data.branches.map((branch) => {
                        const [source, ...rest] = branch.field.split('.');
                        const key = rest.join('.');
                        const sourceName = source === 'metadata' ? 'metadata' : 'subject';
                        const setField = (nextSource, nextKey) => setBranch(branch.id, { field: `${nextSource}.${nextKey}` });

                        return (
                            <li key={branch.id} className="space-y-1.5 rounded-lg border border-slate-200 p-2 dark:border-navy-700">
                                <div className="flex gap-1.5">
                                    <select
                                        className={select}
                                        value={sourceName}
                                        aria-label="Value source"
                                        onChange={(event) => setField(event.target.value, key)}
                                    >
                                        <option value="subject">Request attribute</option>
                                        <option value="metadata">Metadata</option>
                                    </select>
                                    <button
                                        type="button"
                                        className={ghostButton}
                                        aria-label="Remove rule"
                                        onClick={() => onChange({ branches: data.branches.filter((item) => item.id !== branch.id) })}
                                    >
                                        ✕
                                    </button>
                                </div>
                                <input
                                    className={input}
                                    value={key}
                                    placeholder="e.g. amount"
                                    aria-label="Attribute or key"
                                    onChange={(event) => setField(sourceName, event.target.value.trim())}
                                />
                                <select
                                    className={select}
                                    value={branch.operator}
                                    aria-label="Operator"
                                    onChange={(event) => setBranch(branch.id, { operator: event.target.value })}
                                >
                                    {OPERATORS.map((operator) => (
                                        <option key={operator.value} value={operator.value}>
                                            {operator.label}
                                        </option>
                                    ))}
                                </select>
                                {!VALUELESS_OPERATORS.includes(branch.operator) && (
                                    <input
                                        className={input}
                                        value={branch.value}
                                        aria-label="Value"
                                        placeholder={['in', 'not_in'].includes(branch.operator) ? 'Comma-separated values' : 'Value'}
                                        onChange={(event) => setBranch(branch.id, { value: event.target.value })}
                                    />
                                )}
                            </li>
                        );
                    })}
                </ul>
                <button
                    type="button"
                    className={`${ghostButton} mt-2`}
                    onClick={() =>
                        onChange({
                            branches: [...data.branches, { id: nextUid(), field: 'subject.', operator: '=', value: '', next: null }],
                        })
                    }
                >
                    + Add rule
                </button>
            </Field>

            <p className="text-xs text-slate-500 dark:text-slate-400">
                Each rule has its own output. The “Otherwise” output is used when no rule matches.
            </p>
        </>
    );
};

export const Inspector = ({ node, options, onChange }) => (
    <div className="space-y-3 rounded-xl border border-slate-200 bg-white p-4 dark:border-navy-700 dark:bg-navy-900">
        <div className="flex items-center justify-between">
            <h3 className="text-sm font-semibold text-navy-900 dark:text-white">
                {node.type === 'condition' ? 'Condition' : 'Approval step'}
            </h3>
            <code className="text-[10px] text-slate-400">{node.data.key}</code>
        </div>
        {node.type === 'condition' ? (
            <ConditionInspector node={node} onChange={onChange} />
        ) : (
            <ApprovalInspector node={node} options={options} onChange={onChange} />
        )}
    </div>
);
