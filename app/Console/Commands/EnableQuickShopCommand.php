<?php

namespace App\Console\Commands;

use App\Models\Product;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class EnableQuickShopCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'products:enable-quick-shop
        {--dry-run : Preview changes without updating the database}
        {--active-only : Only update active products}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Enable the "Quick Shop" modal button on all products (regardless of options/variants).';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $dryRun     = (bool) $this->option('dry-run');
        $activeOnly = (bool) $this->option('active-only');

        $query = Product::query()->select(['id', 'quick_shop_active']);

        if ($activeOnly) {
            $query->where('active', 1);
        }

        $totalScanned   = 0;
        $alreadyEnabled = 0;
        $toEnableIds    = [];

        $query->chunkById(500, function ($products) use (&$totalScanned, &$alreadyEnabled, &$toEnableIds) {
            foreach ($products as $product) {
                $totalScanned++;

                if ($product->quick_shop_active) {
                    $alreadyEnabled++;
                    continue;
                }

                $toEnableIds[] = $product->id;
            }
        });

        $enabledCount = count($toEnableIds);

        if (!$dryRun && $enabledCount > 0) {
            foreach (array_chunk($toEnableIds, 500) as $chunk) {
                DB::table('products')
                    ->whereIn('id', $chunk)
                    ->update([
                        'quick_shop_active' => 1,
                        'updated_at'        => now(),
                    ]);
            }
        }

        if ($dryRun) {
            $this->warn('DRY RUN — no database changes were made.');
        }

        $this->table(
            ['Metric', 'Count'],
            [
                ['Total products scanned', $totalScanned],
                ['Already enabled (unchanged)', $alreadyEnabled],
                [$dryRun ? 'Would enable Quick Shop' : 'Enabled Quick Shop', $enabledCount],
            ]
        );

        $this->info($dryRun
            ? "Dry run complete: {$enabledCount} product(s) would have Quick Shop enabled."
            : "Done: enabled Quick Shop on {$enabledCount} product(s)."
        );

        return self::SUCCESS;
    }
}
