import { DialogForm } from '@/components/form-dialog';
import { TextField } from '@/components/form-fields';
import { useForm } from '@inertiajs/react';
import reorderPoint from '@/wayfinder/routes/admin/stock-levels/reorder-point';

type Level = Vevey.PanelAdmin.Features.Inventory.StockLevels.Data.StockLevelRowData;

export function ReorderPointForm({ level, onDone }: { level: Level; onDone: () => void }) {
    const form = useForm({ reorder_point: level.reorderPoint === null ? '' : String(level.reorderPoint) });

    return (
        <DialogForm
            submitLabel="Salvar"
            processing={form.processing}
            onSubmit={() =>
                form.submit(reorderPoint.update(level.productId), { preserveScroll: true, onSuccess: onDone })
            }
        >
            <TextField
                label="Ponto de reposição"
                description="Quando o disponível chega neste número, a equipe é avisada. Em branco, ninguém é avisado."
                inputMode="numeric"
                autoComplete="off"
                value={form.data.reorder_point}
                onValueChange={(value) => form.setData('reorder_point', value.replace(/\D/g, ''))}
                error={form.errors.reorder_point}
            />
        </DialogForm>
    );
}
