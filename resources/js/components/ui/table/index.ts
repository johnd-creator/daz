import { type Component } from 'vue';

// eslint-disable-next-line @typescript-eslint/no-explicit-any
const Table: Component = (await import('./Table.vue')).default;
// eslint-disable-next-line @typescript-eslint/no-explicit-any
const TableHeader: Component = (await import('./TableHeader.vue')).default;
// eslint-disable-next-line @typescript-eslint/no-explicit-any
const TableBody: Component = (await import('./TableBody.vue')).default;
// eslint-disable-next-line @typescript-eslint/no-explicit-any
const TableFooter: Component = (await import('./TableFooter.vue')).default;
// eslint-disable-next-line @typescript-eslint/no-explicit-any
const TableRow: Component = (await import('./TableRow.vue')).default;
// eslint-disable-next-line @typescript-eslint/no-explicit-any
const TableHead: Component = (await import('./TableHead.vue')).default;
// eslint-disable-next-line @typescript-eslint/no-explicit-any
const TableCell: Component = (await import('./TableCell.vue')).default;
// eslint-disable-next-line @typescript-eslint/no-explicit-any
const TableCaption: Component = (await import('./TableCaption.vue')).default;

export {
    Table,
    TableHeader,
    TableBody,
    TableFooter,
    TableRow,
    TableHead,
    TableCell,
    TableCaption,
};
