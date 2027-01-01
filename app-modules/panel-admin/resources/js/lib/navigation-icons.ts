import {
    ArrowLeftRight,
    Boxes,
    Calculator,
    FolderTree,
    House,
    Package,
    ShieldCheck,
    ShoppingBag,
    Tags,
    Users,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';

/** The server names the icon of each menu item; the drawings are here. */
export const NAVIGATION_ICONS: Record<string, LucideIcon> = {
    home: House,
    counter: Calculator,
    orders: ShoppingBag,
    products: Package,
    categories: FolderTree,
    attributes: Tags,
    customers: Users,
    stock: Boxes,
    movements: ArrowLeftRight,
    roles: ShieldCheck,
};
