/**
 * Alpine bridges for the React Flow workflow tools.
 *
 * React and React Flow are loaded on demand so pages without a diagram don't
 * download them. The Livewire form keeps the JSON string as the source of
 * truth; the designer writes to it without a network round-trip and the value
 * travels with the next form submit.
 */
const registerWorkflowDesigner = () => {
    window.Alpine.data('workflowDesigner', ({ model = null, configuration = null, options = {}, readOnly = false } = {}) => ({
        handle: null,

        async init() {
            const { mountDesigner } = await import('./mount.jsx');

            if (!this.$refs.canvas) {
                return;
            }

            this.handle = mountDesigner(this.$refs.canvas, {
                configuration: model ? this.$wire.$get(model) : configuration,
                options,
                readOnly,
                onChange: (value) => {
                    if (model) {
                        this.$wire.$set(model, JSON.stringify(value, null, 2), false);
                    }
                },
            });
        },

        destroy() {
            this.handle?.unmount();
            this.handle = null;
        },
    }));

    window.Alpine.data('delegationMap', ({ users = [], delegations = [], focus = null } = {}) => ({
        handle: null,

        async init() {
            const { mountDelegationMap } = await import('./mount.jsx');

            if (this.$refs.canvas) {
                this.handle = mountDelegationMap(this.$refs.canvas, { users, delegations, focus });
            }
        },

        destroy() {
            this.handle?.unmount();
            this.handle = null;
        },
    }));
};

if (window.Alpine) {
    registerWorkflowDesigner();
} else {
    document.addEventListener('alpine:init', registerWorkflowDesigner, { once: true });
}
