import { type Component } from 'vue';

// eslint-disable-next-line @typescript-eslint/no-explicit-any
const component: Component = (await import('./textarea.vue')).default;

export { component as Textarea };
export default component;
