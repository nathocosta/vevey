<?php

declare(strict_types=1);

namespace Vevey\Inventory\Console\Commands;

use Illuminate\Console\Command;
use Vevey\Inventory\Support\StockLevelDrift;

/**
 * Recomputes the cached on hand from the ledger (ADR 2, `stock:rebuild`; decided
 * 2026-12-20 as a manual command only). Shows the drift and asks before writing; without a terminal it needs --force.
 * Fixes only stock_levels: no movement is written and past `balance_after` values stay as they were recorded.
 */
final class RebuildStockLevelsCommand extends Command
{
    protected $signature = 'stock:rebuild
        {--product= : Only this product id}
        {--dry-run : Show the drift without fixing it}
        {--force : Fix without asking for confirmation}';

    protected $description = 'Recompute the cached on hand of each product from the stock ledger';

    public function handle(StockLevelDrift $drift): int
    {
        $productOption = $this->option('product');
        $drifts = $drift->find(is_string($productOption) ? $productOption : null);

        if ($drifts === []) {
            $this->info('Nenhuma divergência entre o cache e o ledger.');

            return self::SUCCESS;
        }

        $this->table(
            ['Produto', 'on_hand', 'ledger'],
            array_map(static fn (array $balance): array => array_values($balance), $drifts),
        );

        if ($this->option('dry-run')) {
            return self::SUCCESS;
        }

        if (! $this->option('force')) {
            if (! $this->input->isInteractive()) {
                $this->error('Sem terminal para confirmar: use --force para recalcular.');

                return self::FAILURE;
            }

            if (! $this->confirm('Recalcular ' . count($drifts) . ' produto(s) a partir do ledger?')) {
                return self::FAILURE;
            }
        }

        foreach ($drifts as $balance) {
            $drift->rebuild($balance['product_id']);
        }

        $this->info(count($drifts) . ' produto(s) recalculado(s). Nenhum movimento gravado.');

        return self::SUCCESS;
    }
}
