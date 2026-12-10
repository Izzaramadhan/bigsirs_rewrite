<?php

namespace App\Http\Controllers\Api\V1\Billing;

use App\Actions\Billing\GetBillingDetail;
use App\Actions\Billing\ListBillings;
use App\Http\Requests\Billing\ListBillingsRequest;
use App\Http\Resources\Billing\BillingDetailResource;
use App\Http\Resources\Billing\BillingResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class BillingController
{
    public function index(ListBillingsRequest $request, ListBillings $list): AnonymousResourceCollection
    {
        return BillingResource::collection($list->handle($request))
            ->additional([
                'meta' => [
                    'read_only_mode' => true,
                    'payment_enabled' => false,
                ],
            ]);
    }

    public function show(int $visit, GetBillingDetail $detail): BillingDetailResource
    {
        return BillingDetailResource::make($detail->handle($visit));
    }
}
