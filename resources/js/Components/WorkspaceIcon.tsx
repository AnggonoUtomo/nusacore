import { Boxes, Activity, Bell, BookOpen, Home, LogIn, KeyRound, ScrollText, Search, Settings2, ShieldCheck, Sparkles, UserRound, Users, UserRoundCog } from 'lucide-react';

const icons = { modules: Boxes, health: Activity, impersonation: UserRoundCog, audit: ScrollText, login: LogIn, settings: Settings2, home: Home, user: UserRound, users: Users, bell: Bell, key: KeyRound, search: Search, shield: ShieldCheck, guide: BookOpen, sparkles: Sparkles };
type Props = { kind: string; size?: 'small' | 'medium' | 'large'; className?: string };

// Pembungkus visual internal; identitas warna yang sama pada semua titik navigasi.
export default function WorkspaceIcon({ kind, size = 'medium', className = '' }: Props) {
    const resolved = Object.hasOwn(icons, kind) ? kind as keyof typeof icons : 'home';
    const Icon = icons[resolved];
    return <span className={`workspace-icon ${className}`} data-kind={resolved} data-size={size} aria-hidden="true"><Icon size={size === 'small' ? 17 : size === 'large' ? 24 : 20} /></span>;
}
