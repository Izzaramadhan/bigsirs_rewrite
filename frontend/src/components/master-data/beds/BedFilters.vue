<script setup>
import { onMounted, ref, watch } from 'vue'
import { RefreshCw } from 'lucide-vue-next'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseSearchInput from '@/components/ui/BaseSearchInput.vue'
import { useDebouncedRef } from '@/composables/core/useDebouncedRef'
import { useRoomOptions } from '@/composables/useRoomOptions'

const props = defineProps({
  search: {
    type: String,
    default: '',
  },
  roomId: {
    type: [Number, String, null],
    default: null,
  },
  loading: {
    type: Boolean,
    default: false,
  },
})

const emit = defineEmits(['update:search', 'update:roomId', 'refresh'])

const term = ref(props.search)
const debouncedTerm = useDebouncedRef(term, 400)
const { options: roomOptions, loading: loadingRooms, load: loadRooms } = useRoomOptions()
let skipNextRoomReload = false

onMounted(() => {
  loadRooms()
})

watch(
  () => props.search,
  (val) => {
    const normalized = val || ''
    if (term.value !== normalized) {
      skipNextRoomReload = true
      term.value = normalized
    }
  },
)

watch(debouncedTerm, (value) => {
  if (skipNextRoomReload) {
    skipNextRoomReload = false
    return
  }
  emit('update:search', value.trim())
})

function handleRoomChange(event) {
  const val = event.target.value
  emit('update:roomId', val ? Number(val) : null)
}
</script>

<template>
  <div class="flex flex-wrap items-center justify-between gap-3">
    <BaseSearchInput
      v-model="term"
      label="Cari bed"
      placeholder="Cari nama bed, kamar, bangsal, atau kelas…"
    />
    <div class="flex flex-wrap items-center gap-2">
      <select
        aria-label="Filter Kamar"
        class="h-9 max-w-64 rounded-lg border border-line bg-surface px-3 text-sm text-fg focus:border-brand focus:outline-none disabled:opacity-60"
        :value="roomId || ''"
        :disabled="loading || loadingRooms"
        @change="handleRoomChange"
      >
        <option value="">Semua Kamar</option>
        <option v-for="room in roomOptions" :key="room.id" :value="room.id">
          {{ room.name }}
        </option>
      </select>

      <BaseButton
        variant="secondary"
        size="icon"
        aria-label="Muat ulang data"
        title="Muat ulang data"
        :disabled="loading"
        @click="emit('refresh')"
      >
        <RefreshCw class="size-4" :class="{ 'animate-spin': loading }" aria-hidden="true" />
      </BaseButton>
    </div>
  </div>
</template>
