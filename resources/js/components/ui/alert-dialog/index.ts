// Re-export Dialog components as AlertDialog components
export {
    Dialog as AlertDialog,
    DialogTrigger as AlertDialogTrigger,
    DialogContent as AlertDialogContent,
    DialogHeader as AlertDialogHeader,
    DialogFooter as AlertDialogFooter,
    DialogTitle as AlertDialogTitle,
    DialogDescription as AlertDialogDescription,
    DialogClose as AlertDialogClose,
} from '../dialog';

// AlertDialogAction and AlertDialogCancel are typically Button components
// We'll import Button and re-export it with aliases
import { Button } from '../button';
export { Button as AlertDialogAction };
export { Button as AlertDialogCancel };
