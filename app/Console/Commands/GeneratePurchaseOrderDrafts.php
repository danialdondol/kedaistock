<?php

namespace App\Console\Commands;

use App\Services\PurchaseOrderService;
use Illuminate\Console\Command;

class GeneratePurchaseOrderDrafts extends Command
{
    protected $signature = 'po:generate-drafts';

    protected $description = 'Create Draft purchase orders for everything that needs reordering';

    // Generate supplier drafts and print what happened
    public function handle(PurchaseOrderService $orders): int
    {
        $result = $orders->generateDrafts();

        if ($result['created'] === 0) {
            $this->info('Nothing needs ordering.');
        } else {
            $this->info("Created {$result['created']} draft purchase order(s).");
        }

        if ($result['without_supplier']->isNotEmpty()) {
            $this->warn($result['without_supplier']->count().' item(s) have no supplier: '.$result['without_supplier']->implode(', '));
        }

        return self::SUCCESS;
    }
}
