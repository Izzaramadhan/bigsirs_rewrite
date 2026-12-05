<?php

namespace App\Actions\MasterData\ActivityType;

use App\Exceptions\BusinessRuleException;
use App\Models\MasterData\ActivityType;
use Illuminate\Support\Facades\DB;

final class DeleteActivityType
{
    public function __construct(private readonly ActivityTypeReferences $references) {}

    public function handle(ActivityType $activityType): void
    {
        DB::transaction(function () use ($activityType): void {
            $locked = ActivityType::query()->lockForUpdate()->findOrFail($activityType->id);

            if ($this->references->hasChildren($locked->id)) {
                throw new BusinessRuleException('Jenis kegiatan masih memiliki sub-kegiatan aktif.');
            }

            if ($this->references->inUse($locked->id)) {
                throw new BusinessRuleException('Jenis kegiatan masih digunakan pada grup radiologi atau data kegiatan neonatal.');
            }

            $locked->update(['status' => false]);
            $locked->delete();
        }, 5);
    }
}
