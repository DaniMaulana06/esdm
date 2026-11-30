import type { LucideIcon } from 'lucide-vue-next';

export interface Auth {
    user: User;
}

export interface BreadcrumbItem {
    title: string;
    href: string;
}

export interface NavItem {
    title: string;
    href: string;
    icon?: LucideIcon;
    isActive?: boolean;
}

export interface SharedData {
    name: string;
    quote: { message: string; author: string };
    auth: Auth;
    notifications: AppNotification[];
    unreadNotificationsCount: number;
    ziggy: {
        location: string;
        url: string;
        port: null | number;
        defaults: Record<string, unknown>;
        routes: Record<string, string>;
    };
    [key: string]: unknown;
}

export interface AppNotification {
    id: string;
    title: string;
    message: string;
    catatan_dinas: string | null;
    url: string | null;
    type: string | null;
    status: string | null;
    read_at: string | null;
    created_at: string;
}

export interface User {
    id: number;
    name: string;
    email: string;
    role: string;
    bku_id: number | null;
    avatar?: string;
    email_verified_at: string | null;
    created_at: string;
    updated_at: string;
    bku?: string | null;
}

export type BreadcrumbItemType = BreadcrumbItem;
