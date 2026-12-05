<?php

namespace App\Console\Commands;

use App\Models\Product;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class EnableViewDetailsButtonCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'products:enable-view-details
        {--dry-run : Preview changes without updating the database}
        {--active-only : Only update active products}
        {--disable-with-options : Also disable the View Details button on products that have multiple options/attributes}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Enable the "View Details" card button on products that do not have multiple attributes/options assigned.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $dryRun             = (bool) $this->option('dry-run');
        $activeOnly         = (bool) $this->option('active-only');
        $disableWithOptions = (bool) $this->option('disable-with-options');

        $query = Product::query()->with(['variants', 'fields']);

        if ($activeOnly) {
            $query->where('active', 1);
        }

        $totalScanned      = 0;
        $eligibleCount     = 0;
        $alreadyEnabled    = 0;
        $skippedHasOptions = 0;
        $toEnableIds       = [];
        $toDisableIds      = [];

        $query->chunkById(200, function ($products) use (
            &$totalScanned,
            &$eligibleCount,
            &$alreadyEnabled,
            &$skippedHasOptions,
            &$toEnableIds,
            &$toDisableIds,
            $disableWithOptions
        ) {
            foreach ($products as $product) {
                $totalScanned++;

                if ($product->requiresOptions()) {
                    $skippedHasOptions++;
                    if ($disableWithOptions && $product->view_details_active) {
                        $toDisableIds[] = $product->id;
                    }
                    continue;
                }

                $eligibleCount++;

                if ($product->view_details_active) {
                    $alreadyEnabled++;
                    continue;
                }

                $toEnableIds[] = $product->id;
            }
        });

        $enabledCount  = count($toEnableIds);
        $disabledCount = count($toDisableIds);

        if (!$dryRun) {
            if ($enabledCount > 0) {
                foreach (array_chunk($toEnableIds, 500) as $chunk) {
                    DB::table('products')
                        ->whereIn('id', $chunk)
                        ->update([
                            'view_details_active' => 1,
                            'updated_at'          => now(),
                        ]);
                }
            }

            if ($disableWithOptions && $disabledCount > 0) {
                foreach (array_chunk($toDisableIds, 500) as $chunk) {
                    DB::table('products')
                        ->whereIn('id', $chunk)
                        ->update([
                            'view_details_active' => 0,
                            'updated_at'          => now(),
                        ]);
                }
            }
        }

        if ($dryRun) {
            $this->warn('DRY RUN — no database changes were made.');
        }

        $this->table(
            ['Metric', 'Count'],
            [
                ['Total products scanned', $totalScanned],
                ['Eligible (no multiple options/attributes)', $eligibleCount],
                ['Already enabled (unchanged)', $alreadyEnabled],
                ['Skipped (has multiple options/attributes)', $skippedHasOptions],
                [$dryRun ? 'Would enable View Details' : 'Enabled View Details', $enabledCount],
                ...($disableWithOptions ? [[$dryRun ? 'Would disable View Details' : 'Disabled View Details', $disabledCount]] : []),
            ]
        );

        $this->info($dryRun
            ? "Dry run complete: {$enabledCount} product(s) would have View Details enabled."
            : "Done: enabled View Details on {$enabledCount} product(s)."
        );

        return self::SUCCESS;
    }
}
