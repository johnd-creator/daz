import { type Component } from 'vue';

// eslint-disable-next-line @typescript-eslint/no-explicit-any
const component: Component = (await import('./heading.vue')).default;

export { component as Heading };
export default component;
