import { ToneBadge } from '@/components/tone-badge';

export function ActiveBadge({ isActive }: { isActive: boolean }) {
    return <ToneBadge tone={isActive ? 'success' : 'neutral'}>{isActive ? 'Ativo' : 'Inativo'}</ToneBadge>;
}
