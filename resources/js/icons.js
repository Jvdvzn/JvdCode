import {
    ArrowDownRight,
    ArrowLeft,
    ArrowUpRight,
    Banknote,
    Boxes,
    Check,
    ChevronDown,
    ChevronLeft,
    ChevronRight,
    Clock,
    Copy,
    createIcons,
    ExternalLink,
    FolderTree,
    Glasses,
    Heart,
    History,
    Layers,
    LayoutDashboard,
    LayoutTemplate,
    Link as LinkIcon,
    LogOut,
    Mail,
    MapPin,
    Menu,
    MessageCircle,
    MessageSquare,
    Minus,
    Package,
    PanelRightClose,
    Pencil,
    Phone,
    Plus,
    Power,
    ScrollText,
    Search,
    SearchX,
    Send,
    Settings,
    ShieldCheck,
    ShoppingBag,
    Star,
    StarHalf,
    Tag,
    TicketPercent,
    Trash2,
    TrendingUp,
    Truck,
    User,
    Users,
    X,
} from 'lucide';

/**
 * Explicit icon set.
 *
 * Importing all of Lucide would add ~600 kB of JavaScript to every page; the
 * storefront only ever renders the icons listed in the Blade templates, so the
 * bundle ships exactly those.
 *
 * Keys must be PascalCase: `createIcons()` converts the `data-lucide` value
 * (`shopping-bag`) with `toPascalCase()` before looking it up (`ShoppingBag`).
 * Kebab-case keys silently render nothing.
 */
const icons = {
    ArrowDownRight,
    ArrowLeft,
    ArrowUpRight,
    Banknote,
    Boxes,
    Check,
    ChevronDown,
    ChevronLeft,
    ChevronRight,
    Clock,
    Copy,
    ExternalLink,
    FolderTree,
    Glasses,
    Heart,
    History,
    Layers,
    LayoutDashboard,
    LayoutTemplate,
    Link: LinkIcon,
    LogOut,
    Mail,
    MapPin,
    Menu,
    MessageCircle,
    MessageSquare,
    Minus,
    Package,
    PanelRightClose,
    Pencil,
    Phone,
    Plus,
    Power,
    ScrollText,
    Search,
    SearchX,
    Send,
    Settings,
    ShieldCheck,
    ShoppingBag,
    Star,
    StarHalf,
    Tag,
    TicketPercent,
    Trash2,
    TrendingUp,
    Truck,
    User,
    Users,
    X,
};

export function initIcons() {
    const render = () => createIcons({ icons, attrs: { 'stroke-width': 1.5 } });

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', render, { once: true });
    } else {
        render();
    }

    // Content injected by Alpine (the cart drawer) needs a re-render.
    document.addEventListener('alpine:initialized', render);
}
