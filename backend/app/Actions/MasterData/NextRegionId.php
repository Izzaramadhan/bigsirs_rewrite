<?php

namespace App\Actions\MasterData;

use App\Exceptions\BusinessRuleException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class NextRegionId
{
    /** @param Builder<covariant Model> $query Query harus mencakup baris terarsip. */
    public function handle(Builder $query, int $maxId, string $label): string
    {
        // Kunci rentang primary key agar request paralel tidak memakai ID yang sama.
        $ids = $query->orderBy('id')->lockForUpdate()->pluck('id');
        $max = 0;
        foreach ($ids as $id) {
            if (ctype_digit((string) $id)) {
                $max = max($max, (int) $id);
            }
        }

        if ($max >= $maxId) {
            throw new BusinessRuleException("Ruang ID {$label} telah habis.");
        }

        return (string) ($max + 1);
    }
}
