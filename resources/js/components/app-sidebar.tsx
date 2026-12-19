import { Link, usePage } from '@inertiajs/react';
import {
    CalendarClock,
    ClipboardList,
    Handshake,
    LayoutGrid,
    Megaphone,
    UsersRound,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard, form } from '@/routes';
import { edit as announcementEdit } from '@/routes/dashboard/announcement';
import { index as applicationsIndex } from '@/routes/dashboard/applications';
import { index as referralsIndex } from '@/routes/dashboard/referrals';
import { index as selectionsIndex } from '@/routes/dashboard/selections';
import type { NavItem } from '@/types';

const adminNavItems: NavItem[] = [
    {
        title: 'Ringkasan',
        href: dashboard(),
        icon: LayoutGrid,
    },
    {
        title: 'Pendaftar',
        href: applicationsIndex(),
        icon: UsersRound,
        matchChildren: true,
    },
    {
        title: 'Seleksi',
        href: selectionsIndex(),
        icon: CalendarClock,
    },
    {
        title: 'Referral',
        href: referralsIndex(),
        icon: Handshake,
    },
    {
        title: 'Pengumuman',
        href: announcementEdit(),
        icon: Megaphone,
    },
];

const participantNavItems: NavItem[] = [
    {
        title: 'Formulir Pendaftaran',
        href: form(),
        icon: ClipboardList,
    },
];

export function AppSidebar() {
    const { auth } = usePage().props;
    const isAdmin = auth.user.role === 'admin';
    const items = isAdmin ? adminNavItems : participantNavItems;

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link
                                href={isAdmin ? dashboard() : form()}
                                prefetch
                            >
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={items} />
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
