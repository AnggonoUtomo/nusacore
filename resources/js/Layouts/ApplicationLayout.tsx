import { Link, useForm, usePage } from '@inertiajs/react';
import { ChevronDown, ChevronRight, LogOut, Menu, PanelLeftClose, PanelLeftOpen, ShieldCheck, X } from 'lucide-react';
import { Collapsible, Dialog, DropdownMenu, Tooltip } from 'radix-ui';
import { useEffect, useState, type ReactNode } from 'react';
import { Toaster } from 'sonner';
import { useRoute } from 'ziggy-js';
import WorkspaceIcon from '../Components/WorkspaceIcon';
import ImpersonationBanner from '../Components/ImpersonationBanner';
import NusaAvatar from '../Components/NusaAvatar';
import ShellDisplayMenu from '../Components/ShellDisplayMenu';
import ShellNotifications from '../Components/ShellNotifications';
import WorkspaceTools from '../Components/WorkspaceTools';
import WorkspaceCommandsProvider from '../Components/WorkspaceCommandsProvider';
import NusaPermissionGuard from '../Components/NusaPermissionGuard';
import { allowsPermissions } from '../Support/Permissions';
import type { WorkspaceCommand } from '../Support/WorkspaceCommands';
import { useUiPreferences } from '../Components/UiPreferencesProvider';
import { MenuContent, ShellTooltip } from '../Components/ui/overlays';
import type { FoundationPageProps } from '../Types';


export default function ApplicationLayout({ children, title, commands }: { children: ReactNode; title: string; commands?: WorkspaceCommand[] }) {
    const { auth, ui, appName, ziggy } = usePage<FoundationPageProps>().props;
    const route = useRoute({ ...ziggy, location: new URL(ziggy.location) });
    const logout = useForm({});
    const [mobileOpen, setMobileOpen] = useState(false);
    const [systemOpen, setSystemOpen] = useState(true);
    const { preferences, saving, error: preferenceError, update, retry } = useUiPreferences();
    const [mounted, setMounted] = useState(false);
    const collapsed = preferences.sidebar_collapsed;
    useEffect(() => {
        if (ui.navigation.some(item => item.group === 'Sistem' && route().current(item.route.replace(/\.index$/, '.*')))) setSystemOpen(true);
    }, [ziggy.location]);
    useEffect(() => {
        document.documentElement.dataset.theme = preferences.theme;
        document.documentElement.dataset.accent = preferences.accent;
        setMounted(true);
    }, [preferences.theme, preferences.accent]);
    const toggleSidebar = () => update({ sidebar_collapsed: !collapsed });
    const navigation = (mobile = false) => <>
        <div className="sidebar-brand"><Link className="brand" href={route('dashboard')} aria-label={`Beranda ${appName}`} onClick={() => setMobileOpen(false)}><span className="brand-mark" aria-hidden="true">N</span><span className="sidebar-wordmark">{appName}<small>FONDASI APLIKASI ORGANISASI</small></span></Link>{mobile && <Dialog.Close asChild><button className="icon-button" aria-label="Tutup navigasi"><X size={19} /></button></Dialog.Close>}</div>
        <div className="sidebar-scroll">
            <nav aria-label={mobile ? 'Navigasi utama seluler' : 'Navigasi utama'}>{['Ruang kerja', 'Sistem', 'Akun'].map(group => {
                const items = ui.navigation.filter(item => item.group === group && allowsPermissions(auth.permissions, item));
                if (!items.length) return null;
                const links = items.map(item => {
                const active = route().current(item.route) || item.route === 'users.index' && !!route().current('users.*') || item.route === 'roles.index' && !!route().current('roles.*') || item.route === 'login-logs.index' && !!route().current('login-logs.*');
                const link = <Link href={route(item.route)} onClick={() => setMobileOpen(false)} className="sidebar-link" data-active={active} aria-current={active ? 'page' : undefined} aria-label={collapsed && !mobile ? item.label : undefined}><WorkspaceIcon kind={item.icon} size="small" className="navigation-icon" /><span className="sidebar-link-label">{item.label}</span>{item.route === 'notifications.index' && ui.notifications.unread_count > 0 && <span className="sidebar-notice-count">{ui.notifications.unread_count}</span>}</Link>;
                return collapsed && !mobile ? <ShellTooltip key={item.route} label={item.label}>{link}</ShellTooltip> : <div key={item.route}>{link}</div>;
                });
                return group === 'Sistem'
                    ? <Collapsible.Root className="navigation-group" key={group} open={collapsed && !mobile || systemOpen} onOpenChange={setSystemOpen}>
                        <Collapsible.Trigger className="navigation-group-label navigation-group-toggle" aria-label="Menu Sistem"><span>{group}</span><ChevronDown size={14} aria-hidden="true" /></Collapsible.Trigger>
                        <Collapsible.Content>{links}</Collapsible.Content>
                    </Collapsible.Root>
                    : <div className="navigation-group" key={group}><p className="navigation-group-label">{group}</p>{links}</div>;
            })}</nav>
        </div><div className="sidebar-bottom"><ShieldCheck size={17} /><div><strong>Akses yang terjaga</strong><span>Sesuai hak akun Anda</span></div></div>
    </>;
    return <WorkspaceCommandsProvider commands={commands}><Tooltip.Provider delayDuration={150}><div className="application-shell" data-collapsed={collapsed}>
        <a href="#main-content" className="skip-link">Langsung ke isi</a>
        <aside className="desktop-sidebar">{navigation()}</aside>
        <div className="workspace-body"><div className="workspace-header-stack"><ImpersonationBanner /><header className="workspace-topbar">
            <div className="topbar-leading"><button className="icon-button desktop-collapse" aria-label={collapsed ? 'Bentangkan bilah samping' : 'Lipat bilah samping'} aria-expanded={!collapsed} onClick={toggleSidebar}>{collapsed ? <PanelLeftOpen size={20} /> : <PanelLeftClose size={20} />}</button>
                <Dialog.Root open={mobileOpen} onOpenChange={setMobileOpen}><Dialog.Trigger asChild><button className="icon-button mobile-navigation-trigger" aria-label="Buka navigasi"><Menu size={21} /></button></Dialog.Trigger><Dialog.Portal><Dialog.Overlay className="mobile-sidebar-overlay" /><Dialog.Content className="mobile-sidebar"><Dialog.Title className="sr-only">Navigasi NusaCore</Dialog.Title><Dialog.Description className="sr-only">Pilih halaman ruang kerja atau akun Anda.</Dialog.Description>{navigation(true)}</Dialog.Content></Dialog.Portal></Dialog.Root>
                <nav className="topbar-breadcrumb" aria-label="Jejak navigasi"><Link href={route('dashboard')}>Ruang kerja</Link><ChevronRight size={13} /><span aria-current="page">{title}</span></nav>
            </div><div className="topbar-actions"><WorkspaceTools title={title} /><ShellNotifications /><ShellDisplayMenu preferences={preferences} saving={saving} update={update} /><span className="topbar-divider" />
                <DropdownMenu.Root><DropdownMenu.Trigger asChild><button className="account-menu-trigger" aria-label={`Menu akun ${auth.user?.name}`}><NusaAvatar name={auth.user?.name ?? 'Pengguna'} src={auth.user?.avatar_url ?? undefined} size="small" /><ChevronDown size={13} /></button></DropdownMenu.Trigger>
                    <MenuContent align="end" aria-label="Menu akun"><div className="account-menu-heading"><strong>{auth.user?.name}</strong><span>{auth.user?.email}</span></div><DropdownMenu.Separator className="menu-separator" /><DropdownMenu.Item asChild><Link className="shell-menu-item" href={route('profile.show')}><WorkspaceIcon kind="user" size="small" />Profil saya</Link></DropdownMenu.Item>{auth.canManageTokens && <NusaPermissionGuard permission="system.tokens.view"><DropdownMenu.Item asChild><Link className="shell-menu-item" href={route('tokens.index')}><WorkspaceIcon kind="key" size="small" />Token API</Link></DropdownMenu.Item></NusaPermissionGuard>}<DropdownMenu.Separator className="menu-separator" /><DropdownMenu.Item className="shell-menu-item danger-text" disabled={logout.processing} onSelect={() => logout.post(route('logout'))}><LogOut size={16} />{logout.processing ? 'Keluar…' : 'Keluar'}</DropdownMenu.Item></MenuContent>
                </DropdownMenu.Root>
            </div>
        </header></div><main id="main-content" className="workspace-main">{preferenceError && <div className="preference-error" role="alert"><span>{preferenceError}</span> <button type="button" className="text-button" onClick={retry}>Coba lagi</button></div>}{children}</main><footer className="workspace-footer"><span>{appName}</span><span>Satu organisasi. Ruang kerja bersama.</span></footer></div>
        {mounted && <Toaster theme={preferences.theme} position="bottom-right" closeButton containerAriaLabel="Pemberitahuan" toastOptions={{ className: 'nusa-toast', closeButtonAriaLabel: 'Tutup pemberitahuan' }} />}
    </div></Tooltip.Provider></WorkspaceCommandsProvider>;
}
