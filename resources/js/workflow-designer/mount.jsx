import { createRoot } from 'react-dom/client';
import '@xyflow/react/dist/style.css';
import { WorkflowDesigner } from './Designer.jsx';
import { DelegationMap } from './DelegationMap.jsx';
import { parseConfiguration } from './graph';

const mount = (element, node) => {
    const root = createRoot(element);
    root.render(node);

    return { unmount: () => root.unmount() };
};

export const mountDesigner = (element, { configuration, options = {}, readOnly = false, onChange }) =>
    mount(
        element,
        <WorkflowDesigner
            configuration={parseConfiguration(configuration)}
            options={options}
            readOnly={readOnly}
            onChange={onChange}
        />,
    );

export const mountDelegationMap = (element, { users = [], delegations = [], focus = null }) =>
    mount(element, <DelegationMap users={users} delegations={delegations} focus={focus} />);
