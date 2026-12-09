import { DropdownMenu, Popover, Tooltip } from 'radix-ui';
import type { ComponentProps, ReactNode } from 'react';

export function MenuContent(props: ComponentProps<typeof DropdownMenu.Content>) {
    return <DropdownMenu.Portal><DropdownMenu.Content sideOffset={10} collisionPadding={12} {...props} className={`shell-menu ${props.className ?? ''}`} /></DropdownMenu.Portal>;
}

export function PopoverContent(props: ComponentProps<typeof Popover.Content>) {
    return <Popover.Portal><Popover.Content sideOffset={12} collisionPadding={12} {...props} className={`shell-popover ${props.className ?? ''}`} /></Popover.Portal>;
}

export function ShellTooltip({ label, children }: { label: string; children: ReactNode }) {
    return <Tooltip.Root><Tooltip.Trigger asChild>{children}</Tooltip.Trigger><Tooltip.Portal><Tooltip.Content className="shell-tooltip" side="right" sideOffset={14} collisionPadding={12}>{label}<Tooltip.Arrow className="tooltip-arrow" /></Tooltip.Content></Tooltip.Portal></Tooltip.Root>;
}
