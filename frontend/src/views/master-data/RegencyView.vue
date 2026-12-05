<script setup>
import RegionReferencePage from '@/components/master-data/shared/RegionReferencePage.vue'
import lookupService from '@/services/lookup.service'
</script>

<template>
  <RegionReferencePage
    title="Kabupaten/Kota"
    subtitle="Kelola data kabupaten dan kota berdasarkan provinsi."
    resource="regencies"
    parent-label="Provinsi"
    parent-key="province"
    :load-options="() => lookupService.getProvinces()"
  />
</template>
