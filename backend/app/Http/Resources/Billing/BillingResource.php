<?php

namespace App\Http\Resources\Billing;

use App\Actions\Billing\BillingReconciler;
use App\Models\Admission\Visit;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class BillingResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var Visit $visit */
        $visit = $this->resource;

        return app(BillingReconciler::class)->reconcile($visit, includeItems: false);
    }
}
