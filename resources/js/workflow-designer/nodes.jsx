import { createContext, memo, useContext, useEffect, useRef } from 'react';
import { Handle, Position, useUpdateNodeInternals } from '@xyflow/react';
import { ELSE_HANDLE, NEXT_HANDLE, ASSIGNEE_TYPES, branchHandleId, branchSummary } from './graph';

export const DesignerContext = createContext({ options: {}, readOnly: false });

export const assigneeLabel = (assignee, options) => {
    const match = (options?.[assignee.type] ?? []).find((option) => String(option.value) === String(assignee.value));
    const typeLabel = ASSIGNEE_TYPES.find((type) => type.value === assignee.type)?.label ?? assignee.type;

    return `${typeLabel}: ${match?.label ?? (assignee.label || assignee.value || '—')}`;
};

const handleClass = '!h-3 !w-3 !border-2 !border-white !bg-teal-600 dark:!border-navy-900';

const frame = (selected, tone) =>
    `w-[260px] rounded-xl border bg-white text-left shadow-sm dark:bg-navy-900 ${
        selected
            ? 'border-teal-500 ring-2 ring-teal-500/30'
            : tone === 'condition'
                ? 'border-amber-300 dark:border-amber-500/40'
                : 'border-slate-200 dark:border-navy-700'
    }`;

const ApprovalNode = ({ data, selected }) => {
    const { options } = useContext(DesignerContext);

    return (
        <div className={frame(selected, 'approval')}>
            <Handle type="target" position={Position.Top} className={handleClass} />
            <div className="flex items-center justify-between gap-2 rounded-t-xl border-b border-slate-100 bg-teal-50 px-3 py-2 dark:border-navy-800 dark:bg-teal-500/10">
                <span className="truncate text-sm font-semibold text-navy-900 dark:text-white">{data.name || data.key}</span>
                <span className="shrink-0 rounded-full bg-teal-600 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-white">
                    Approval
                </span>
            </div>
            <div className="space-y-1.5 px-3 py-2.5 text-xs text-slate-600 dark:text-slate-300">
                <div className="flex flex-wrap gap-1.5">
                    <span className="rounded bg-slate-100 px-1.5 py-0.5 dark:bg-navy-800">
                        {data.mode === 'any' ? 'Any one approves' : 'All must approve'}
                    </span>
                    {data.dueDays !== '' && data.dueDays != null && (
                        <span className="rounded bg-slate-100 px-1.5 py-0.5 dark:bg-navy-800">Due in {data.dueDays}d</span>
                    )}
                </div>
                {data.assignees.length === 0 ? (
                    <p className="text-rose-600 dark:text-rose-400">No assignees</p>
                ) : (
                    <ul className="space-y-0.5">
                        {data.assignees.slice(0, 4).map((assignee, index) => (
                            <li key={index} className="truncate">{assigneeLabel(assignee, options)}</li>
                        ))}
                        {data.assignees.length > 4 && <li>+{data.assignees.length - 4} more</li>}
                    </ul>
                )}
            </div>
            <Handle id={NEXT_HANDLE} type="source" position={Position.Bottom} className={handleClass} />
        </div>
    );
};

const ConditionNode = ({ id, data, selected }) => {
    const updateNodeInternals = useUpdateNodeInternals();
    const signature = data.branches.map((branch) => branch.id).join('|');

    const mounted = useRef(false);

    // Handles are measured on mount; only re-measure when rules are added or removed.
    useEffect(() => {
        if (mounted.current) {
            updateNodeInternals(id);
        }

        mounted.current = true;
    }, [id, signature, updateNodeInternals]);

    return (
        <div className={frame(selected, 'condition')}>
            <Handle type="target" position={Position.Top} className={handleClass} />
            <div className="flex items-center justify-between gap-2 rounded-t-xl border-b border-amber-100 bg-amber-50 px-3 py-2 dark:border-navy-800 dark:bg-amber-500/10">
                <span className="truncate text-sm font-semibold text-navy-900 dark:text-white">{data.name || data.key}</span>
                <span className="shrink-0 rounded-full bg-amber-500 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-white">
                    Condition
                </span>
            </div>
            <ul className="text-xs text-slate-600 dark:text-slate-300">
                {data.branches.map((branch) => (
                    <li key={branch.id} className="relative border-b border-slate-100 px-3 py-2 pr-5 dark:border-navy-800">
                        <span className="block truncate" title={branchSummary(branch)}>
                            <span className="font-medium text-amber-700 dark:text-amber-400">If</span> {branchSummary(branch)}
                        </span>
                        <Handle
                            id={branchHandleId(branch)}
                            type="source"
                            position={Position.Right}
                            className="!h-3 !w-3 !border-2 !border-white !bg-amber-500 dark:!border-navy-900"
                        />
                    </li>
                ))}
                <li className="relative px-3 py-2 pr-5 text-slate-500 dark:text-slate-400">
                    Otherwise
                    <Handle id={ELSE_HANDLE} type="source" position={Position.Bottom} className={handleClass} />
                </li>
            </ul>
        </div>
    );
};

const TerminalNode = ({ label, tone, source, target }) => (
    <div
        className={`flex h-10 w-20 items-center justify-center rounded-full text-xs font-semibold uppercase tracking-wide text-white shadow-sm ${tone}`}
    >
        {target && <Handle type="target" position={Position.Top} className={handleClass} />}
        {label}
        {source && <Handle id={NEXT_HANDLE} type="source" position={Position.Bottom} className={handleClass} />}
    </div>
);

const StartNode = () => <TerminalNode label="Start" tone="bg-navy-800 dark:bg-slate-600" source />;
const EndNode = () => <TerminalNode label="End" tone="bg-emerald-600" target />;

export const nodeTypes = {
    approval: memo(ApprovalNode),
    condition: memo(ConditionNode),
    start: memo(StartNode),
    end: memo(EndNode),
};
