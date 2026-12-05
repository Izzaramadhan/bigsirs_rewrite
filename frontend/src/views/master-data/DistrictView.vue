<script setup>
import RegionReferencePage from '@/components/master-data/shared/RegionReferencePage.vue'
import lookupService from '@/services/lookup.service'
</script>

<template>
  <RegionReferencePage
    title="Kecamatan"
    subtitle="Kelola data kecamatan berdasarkan kabupaten/kota."
    resource="districts"
    parent-label="Kabupaten/Kota"
    parent-key="regency"
    :load-options="() => lookupService.getRegencies()"
  />
</template>
