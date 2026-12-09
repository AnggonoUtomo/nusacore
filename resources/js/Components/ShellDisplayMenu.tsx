import { usePage } from '@inertiajs/react';
import { Check, ChevronDown, Moon, Sun } from 'lucide-react';
import { Popover, RadioGroup } from 'radix-ui';
import type { FoundationPageProps, UiPreferences } from '../Types';
import { PopoverContent } from './ui/overlays';

export default function ShellDisplayMenu({ preferences, saving, update }: { preferences: UiPreferences; saving: boolean; update: (change: Partial<UiPreferences>) => void }) {
    const { ui } = usePage<FoundationPageProps>().props;
    return <><button className="icon-button theme-toggle" aria-label={preferences.theme === 'dark' ? 'Gunakan tema terang' : 'Gunakan tema gelap'} onClick={() => update({ theme: preferences.theme === 'dark' ? 'light' : 'dark' })}>{preferences.theme === 'dark' ? <Sun size={19} /> : <Moon size={19} />}</button><Popover.Root><Popover.Trigger asChild><button className="accent-trigger" aria-label="Atur tampilan"><span className="accent-trigger-swatch" /><span className="accent-trigger-label">{ui.accents[preferences.accent]}</span><ChevronDown size={12} /></button></Popover.Trigger>
        <PopoverContent align="end" className="appearance-popover" aria-label="Pengaturan tampilan">
            <div className="popover-heading"><h2>Warna aksen</h2><p>Pilihan Anda tersimpan untuk akun ini.</p></div>
            <fieldset className="accent-fieldset"><legend>Warna aksen</legend><RadioGroup.Root aria-label="Warna aksen" className="accent-options" value={preferences.accent} onValueChange={accent => update({ accent })}>
                {Object.entries(ui.accents).map(([key, label]) => <RadioGroup.Item key={key} value={key} aria-label={label} data-accent-choice={key} data-selected={preferences.accent === key}><span className="accent-swatch" data-accent={key}>{preferences.accent === key && <Check size={13} strokeWidth={3} />}</span><span>{label}</span></RadioGroup.Item>)}
            </RadioGroup.Root></fieldset>
            <p className="appearance-status" role="status">{saving ? 'Menyimpan pilihan…' : 'Perubahan diterapkan ke seluruh ruang kerja.'}</p>
        </PopoverContent>
    </Popover.Root></>;
}
