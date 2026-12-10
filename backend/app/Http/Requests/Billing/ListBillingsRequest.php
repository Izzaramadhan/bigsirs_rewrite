<?php

namespace App\Http\Requests\Billing;

use App\Http\Requests\ListRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class ListBillingsRequest extends ListRequest
{
    protected function prepareForValidation(): void
    {
        $merge = [];

        if ($this->query('search') === null && $this->query('q') !== null) {
            $merge['search'] = $this->query('q');
        }

        if ($this->query('sort') === null && $this->query('sort_by') !== null) {
            $merge['sort'] = $this->query('sort_by');
        }

        if ($this->query('direction') === null && $this->query('sort_direction') !== null) {
            $merge['direction'] = $this->query('sort_direction');
        }

        if ($this->query('polyclinic_id') === null && $this->query('polyclinic') !== null) {
            $rawPolyclinic = trim((string) $this->query('polyclinic'));
            if ($rawPolyclinic !== '' && ! in_array(strtolower($rawPolyclinic), ['all', 'semua poliklinik'], true)) {
                if (ctype_digit($rawPolyclinic)) {
                    $merge['polyclinic_id'] = (int) $rawPolyclinic;
                } else {
                    $merge['polyclinic'] = $rawPolyclinic;
                }
            }
        }

        if ($this->query('guarantor_id') === null && $this->query('guarantor') !== null) {
            $rawGuarantor = trim((string) $this->query('guarantor'));
            if ($rawGuarantor !== '' && ! in_array(strtolower($rawGuarantor), ['all', 'semua jenis penjamin', 'semua penjamin'], true)) {
                if (ctype_digit($rawGuarantor)) {
                    $merge['guarantor_id'] = (int) $rawGuarantor;
                } else {
                    $merge['guarantor'] = $rawGuarantor;
                }
            }
        }

        if ($this->query('status') !== null) {
            $rawStatus = trim((string) $this->query('status'));
            if (in_array(strtolower($rawStatus), ['all', 'semua', 'semua status'], true)) {
                $merge['status'] = null;
            }
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    /** @return array<string, string> */
    protected function sorts(): array
    {
        return [
            'antrian' => 'trx_antrian.no_antrian',
            'queue_number' => 'trx_antrian.no_antrian',
            'waktu' => 'trx_admisi.waktu_admisi',
            'service_date' => 'trx_admisi.waktu_admisi',
            'nama' => 'master_person_index.nama',
            'patient_name' => 'master_person_index.nama',
            'klinik' => 'ref_poliklinik.nama',
            'polyclinic' => 'ref_poliklinik.nama',
            'exam_status' => 'trx_visit.status_dilayani',
            'pharmacy_status' => 'trx_visit.cek_farmasi',
            'payment_status' => 'trx_visit.cek_lunas_visit',
            'id' => 'trx_visit.id',
        ];
    }

    /** @return array{0: string, 1: 'asc'|'desc'} */
    protected function defaultSort(): array
    {
        return ['id', 'desc'];
    }

    /** @return array<int, string> */
    protected function searchColumns(): array
    {
        return [];
    }

    /** @return array<string, string|\Closure(Builder<covariant Model>, mixed): void> */
    protected function filters(): array
    {
        return [
            'search' => static function (Builder $query, mixed $value): void {
                $term = trim((string) $value);
                if ($term === '') {
                    return;
                }

                $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term);
                $like = '%'.$escaped.'%';
                $stripped = str_replace('-', '', $term);
                $strippedLike = $stripped !== ''
                    ? '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $stripped).'%'
                    : null;

                $query->where(static function (Builder $sub) use ($like, $strippedLike): void {
                    $sub->whereRaw("LOWER(master_person_index.nama) LIKE LOWER(?) ESCAPE '!'", [$like])
                        ->orWhereRaw("CAST(master_person_index.no_ktp AS CHAR) LIKE ? ESCAPE '!'", [$like])
                        ->orWhereRaw("LOWER(ref_pasien.no_rm) LIKE LOWER(?) ESCAPE '!'", [$like])
                        ->orWhereExists(static function ($exists) use ($like): void {
                            $exists->selectRaw('1')
                                ->from('trx_billing')
                                ->where('trx_billing.status', '=', '1')
                                ->whereNull('trx_billing.deleted_at')
                                ->where(static function ($link): void {
                                    $link->whereColumn('trx_billing.id_visit', 'trx_visit.id')
                                        ->orWhere(static function ($adm): void {
                                            $adm->whereNull('trx_billing.id_visit')
                                                ->whereColumn('trx_billing.id_admisi', 'trx_visit.id_admisi');
                                        });
                                })
                                ->whereRaw("LOWER(trx_billing.no_invoice) LIKE LOWER(?) ESCAPE '!'", [$like]);
                        });

                    if ($strippedLike !== null) {
                        $sub->orWhereRaw("LOWER(REPLACE(ref_pasien.no_rm, '-', '')) LIKE LOWER(?) ESCAPE '!'", [$strippedLike]);
                    }
                });
            },
            'polyclinic_id' => 'trx_visit.id_poliklinik',
            'polyclinic' => static function (Builder $query, mixed $value): void {
                $name = trim((string) $value);
                if ($name !== '') {
                    $query->whereRaw('LOWER(ref_poliklinik.nama) = LOWER(?)', [$name]);
                }
            },
            'guarantor_id' => 'trx_admisi.id_jenis_asuransi',
            'guarantor' => static function (Builder $query, mixed $value): void {
                $raw = strtolower(trim((string) $value));
                if ($raw === '') {
                    return;
                }
                if (str_contains($raw, 'bpjs')) {
                    $query->whereRaw("LOWER(COALESCE(ref_jenis_asuransi.jenis_asuransi, '')) LIKE '%bpjs%' OR LOWER(COALESCE(ref_jenis_asuransi.type, '')) LIKE '%bpjs%'");
                } elseif (str_contains($raw, 'inhealth')) {
                    $query->whereRaw("(LOWER(COALESCE(ref_jenis_asuransi.jenis_asuransi, '')) LIKE '%inhealth%' OR LOWER(COALESCE(ref_jenis_asuransi.type, '')) LIKE '%inhealth%')");
                } elseif (str_contains($raw, 'umum')) {
                    $query->where(static function (Builder $sub): void {
                        $sub->whereNull('trx_admisi.id_jenis_asuransi')
                            ->orWhereRaw("LOWER(COALESCE(ref_jenis_asuransi.jenis_asuransi, '')) LIKE '%umum%'")
                            ->orWhereRaw("LOWER(COALESCE(ref_jenis_asuransi.type, '')) LIKE '%umum%'");
                    });
                } elseif (str_contains($raw, 'asuransi')) {
                    $query->whereNotNull('trx_admisi.id_jenis_asuransi')
                        ->whereRaw("LOWER(COALESCE(ref_jenis_asuransi.jenis_asuransi, '')) NOT LIKE '%umum%'")
                        ->whereRaw("LOWER(COALESCE(ref_jenis_asuransi.jenis_asuransi, '')) NOT LIKE '%bpjs%'");
                } else {
                    $query->whereRaw('LOWER(ref_jenis_asuransi.jenis_asuransi) = LOWER(?)', [trim((string) $value)]);
                }
            },
            'status' => static function (Builder $query, mixed $value): void {
                $label = strtolower(trim((string) $value));
                $rawStatus = match ($label) {
                    'lunas', 'sudah bayar' => 'sudah bayar',
                    'dibayar sebagian', 'kurang bayar' => 'kurang bayar',
                    'menunggu verifikasi', 'menunggu bayar' => 'menunggu bayar',
                    'belum bayar', 'siap dibayar', 'belum lengkap' => 'belum bayar',
                    default => null,
                };
                if ($rawStatus === null) {
                    return;
                }
                $query->where(static function (Builder $sub) use ($rawStatus): void {
                    $sub->whereExists(static function ($exists) use ($rawStatus): void {
                        $exists->selectRaw('1')
                            ->from('trx_billing')
                            ->where('trx_billing.status', '=', '1')
                            ->whereNull('trx_billing.deleted_at')
                            ->where(static function ($link): void {
                                $link->whereColumn('trx_billing.id_visit', 'trx_visit.id')
                                    ->orWhere(static function ($adm): void {
                                        $adm->whereNull('trx_billing.id_visit')
                                            ->whereColumn('trx_billing.id_admisi', 'trx_visit.id_admisi');
                                    });
                            })
                            ->where('trx_billing.status_lunas', '=', $rawStatus);
                    })->orWhere(static function (Builder $fallback) use ($rawStatus): void {
                        $fallback->whereNotExists(static function ($noBilling): void {
                            $noBilling->selectRaw('1')
                                ->from('trx_billing')
                                ->where('trx_billing.status', '=', '1')
                                ->whereNull('trx_billing.deleted_at')
                                ->where(static function ($link): void {
                                    $link->whereColumn('trx_billing.id_visit', 'trx_visit.id')
                                        ->orWhere(static function ($adm): void {
                                            $adm->whereNull('trx_billing.id_visit')
                                                ->whereColumn('trx_billing.id_admisi', 'trx_visit.id_admisi');
                                        });
                                });
                        })->whereRaw("LOWER(COALESCE(trx_visit.cek_lunas_visit, 'belum bayar')) = ?", [$rawStatus]);
                    });
                });
            },
            'date_from' => static function (Builder $query, mixed $value): void {
                $query->whereRaw('DATE(COALESCE(trx_admisi.waktu_admisi, trx_visit.created_at)) >= ?', [(string) $value]);
            },
            'date_to' => static function (Builder $query, mixed $value): void {
                $query->whereRaw('DATE(COALESCE(trx_admisi.waktu_admisi, trx_visit.created_at)) <= ?', [(string) $value]);
            },
        ];
    }

    /** @return array<string, array<int, mixed>> */
    protected function filterRules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'polyclinic_id' => ['nullable', 'integer', 'min:1'],
            'polyclinic' => ['nullable', 'string', 'max:100'],
            'guarantor_id' => ['nullable', 'integer', 'min:1'],
            'guarantor' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', 'max:50'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
        ];
    }
}
