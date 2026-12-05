<script setup>
import RegionReferencePage from '@/components/master-data/shared/RegionReferencePage.vue'
import lookupService from '@/services/lookup.service'
</script>

<template>
  <RegionReferencePage
    title="Kelurahan"
    subtitle="Kelola data kelurahan berdasarkan kecamatan."
    resource="villages"
    parent-label="Kecamatan"
    parent-key="district"
    :load-options="(regencyId) => lookupService.getDistricts({ regency_id: regencyId })"
    :parent-group="{ key: 'regency', label: 'Kabupaten/Kota', loadOptions: () => lookupService.getRegencies() }"
  />
</template>
