<?php

namespace App\Http\Controllers\Api\V1\Pharmacy;

use App\Actions\Pharmacy\ListPharmacies;
use App\Http\Requests\Pharmacy\ListPharmaciesRequest;
use App\Http\Resources\Pharmacy\PharmacyResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class PharmacyController
{
    public function index(ListPharmaciesRequest $request, ListPharmacies $list): AnonymousResourceCollection
    {
        return PharmacyResource::collection($list->handle($request));
    }
}
