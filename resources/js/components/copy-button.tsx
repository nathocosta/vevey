import { Button } from '@/components/ui/button';
import { Copy } from 'lucide-react';
import { toast } from 'sonner';

export function CopyButton({ text, label }: { text: string; label: string }) {
    const copy = async () => {
        try {
            await navigator.clipboard.writeText(text);
            toast.success('Copiado');
        } catch {
            toast.error('O navegador não deixou copiar');
        }
    };

    return (
        <Button variant="ghost" size="icon-xs" aria-label={label} onClick={() => void copy()}>
            <Copy />
        </Button>
    );
}
