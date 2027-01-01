import { Badge } from '@/components/ui/badge';
import type { Option } from '@/lib/page';
import { cn } from 'cn';
import type { ReactNode } from 'react';

const TONES: Record<App.Enums.Tone, string> = {
    neutral: 'bg-muted text-muted-foreground',
    info: 'bg-info/12 text-info',
    primary: 'bg-primary/12 text-primary',
    success: 'bg-success/12 text-success',
    warning: 'bg-warning/15 text-warning',
    danger: 'bg-destructive/12 text-destructive',
};

export function ToneBadge({
    tone,
    className,
    children,
}: {
    tone: App.Enums.Tone;
    className?: string;
    children: ReactNode;
}) {
    return <Badge className={cn(TONES[tone], className)}>{children}</Badge>;
}

export function OptionBadge({ option }: { option: Option }) {
    return <ToneBadge tone={option.tone}>{option.label}</ToneBadge>;
}
