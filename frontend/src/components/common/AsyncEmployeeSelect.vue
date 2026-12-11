<script setup>
import { nextTick, ref, watch, onMounted, onBeforeUnmount } from 'vue'
import LookupService from '@/services/lookup.service'

const props = defineProps({
  modelValue: {
    type: [Array, String, Number],
    default: () => []
  },
  placeholder: {
    type: String,
    default: 'Cari pegawai...'
  },
  error: {
    type: Boolean,
    default: false
  },
  multiple: {
    type: Boolean,
    default: true
  }
})

const emit = defineEmits(['update:modelValue', 'change'])

const isOpen = ref(false)
const searchQuery = ref('')
const options = ref([])
const loading = ref(false)
const lookupError = ref('')
const selectedOptions = ref([])
const currentPage = ref(1)
const lastPage = ref(1)
const knownOptionsMap = new Map()
let latestFetchId = 0

const dropdownRef = ref(null)
const triggerRef = ref(null)
const searchInputRef = ref(null)

const rememberOptions = (list) => {
  for (const opt of list) {
    if (opt && opt.id !== undefined && opt.id !== null) {
      knownOptionsMap.set(opt.id, opt)
    }
  }
}

const formatOptionLabel = (item) => {
  const roleOrCode = item.profession || item.code
  return roleOrCode ? `${item.name || ''} — ${roleOrCode}` : (item.name || 'Pegawai')
}

const fetchOptions = async (query = '', page = 1, append = false) => {
  if (append && loading.value) return
  const requestId = ++latestFetchId
  loading.value = true
  lookupError.value = ''
  try {
    const response = await LookupService.getEmployees({
      search: query,
      is_active: true,
      page,
      per_page: 50
    })
    if (requestId !== latestFetchId) return

    const list = response.data
      ? (Array.isArray(response.data) ? response.data : (response.data.data || response.data))
      : (response.data || response)
    const normalized = Array.isArray(list) ? list : []
    rememberOptions(normalized)

    if (append) {
      const existingIds = new Set(options.value.map(o => o.id))
      options.value = [...options.value, ...normalized.filter(o => !existingIds.has(o.id))]
    } else {
      options.value = normalized
    }

    currentPage.value = response.meta?.current_page ?? 1
    lastPage.value = response.meta?.last_page ?? 1
  } catch (err) {
    if (requestId !== latestFetchId) return
    lookupError.value = 'Gagal memuat pegawai.'
    console.error('Failed to fetch employees', err)
  } finally {
    if (requestId === latestFetchId) {
      loading.value = false
    }
  }
}

const onOptionsScroll = (e) => {
  const { scrollTop, scrollHeight, clientHeight } = e.target
  if (scrollTop + clientHeight >= scrollHeight - 10) {
    if (currentPage.value < lastPage.value && !loading.value) {
      fetchOptions(searchQuery.value, currentPage.value + 1, true)
    }
  }
}

let debounceTimer = null
const handleSearch = (e) => {
  searchQuery.value = e.target.value
  isOpen.value = true

  clearTimeout(debounceTimer)
  debounceTimer = setTimeout(() => {
    fetchOptions(searchQuery.value, 1, false)
  }, 300)
}

const toggleDropdown = async () => {
  isOpen.value = !isOpen.value
  if (isOpen.value && options.value.length === 0) {
    fetchOptions(searchQuery.value, 1, false)
  }
  if (isOpen.value) {
    await nextTick()
    searchInputRef.value?.focus()
  }
}

const closeWithKeyboard = () => {
  if (!isOpen.value) return
  isOpen.value = false
  triggerRef.value?.focus()
}

const selectOption = (option) => {
  rememberOptions([option])
  if (props.multiple) {
    const index = selectedOptions.value.findIndex(item => item.id === option.id)
    if (index === -1) {
      selectedOptions.value.push(option)
    } else {
      selectedOptions.value.splice(index, 1)
    }
    const ids = selectedOptions.value.map(item => item.id)
    emit('update:modelValue', ids)
    emit('change', selectedOptions.value)
  } else {
    selectedOptions.value = [option]
    emit('update:modelValue', option.id)
    emit('change', option)
    isOpen.value = false
  }
  searchQuery.value = ''
}

const removeOption = (index) => {
  selectedOptions.value.splice(index, 1)
  const ids = selectedOptions.value.map(item => item.id)
  emit('update:modelValue', ids)
  emit('change', selectedOptions.value)
}

const isSelected = (option) => {
  return selectedOptions.value.some(item => item.id === option.id)
}

const handleClickOutside = (e) => {
  if (dropdownRef.value && !dropdownRef.value.contains(e.target)) {
    isOpen.value = false
  }
}

onMounted(() => {
  document.addEventListener('click', handleClickOutside)
})

onBeforeUnmount(() => {
  document.removeEventListener('click', handleClickOutside)
  clearTimeout(debounceTimer)
})

watch(() => props.modelValue, async (newVal) => {
  if (!newVal || (Array.isArray(newVal) && newVal.length === 0)) {
    selectedOptions.value = []
    return
  }

  const targetIds = props.multiple ? newVal : [newVal]
  const missingIds = targetIds.filter(id => !knownOptionsMap.has(id))

  if (missingIds.length > 0) {
    try {
      const response = await LookupService.getEmployees({
        ids: missingIds.join(','),
        is_active: true,
        per_page: 50
      })
      const fetched = response.data
        ? (Array.isArray(response.data) ? response.data : (response.data.data || response.data))
        : []
      if (Array.isArray(fetched)) {
        rememberOptions(fetched)
      }
    } catch (err) {
      console.error('Failed to hydrate selected employees', err)
    }
  }

  if (props.multiple) {
    selectedOptions.value = targetIds
      .map(id => knownOptionsMap.get(id))
      .filter(Boolean)
  } else {
    const opt = knownOptionsMap.get(newVal)
    selectedOptions.value = opt ? [opt] : []
  }
}, { immediate: true })

// Expose setOptions to allow parent to set initial selected data (for Edit form)
const setInitialOptions = (initialData) => {
  if (Array.isArray(initialData)) {
    rememberOptions(initialData)
    selectedOptions.value = initialData
  } else if (initialData) {
    rememberOptions([initialData])
    selectedOptions.value = [initialData]
  }
}

defineExpose({ setInitialOptions })
</script>

<template>
  <div class="custom-select" ref="dropdownRef" :class="{ 'has-error': error }" @keydown.esc.stop="closeWithKeyboard">
    <!-- Selected Items Container (Multiple) -->
    <div 
      v-if="multiple"
      class="selected-tags" 
      @click.self="toggleDropdown"
    >
      <span 
        v-for="(item, index) in selectedOptions" 
        :key="item.id"
        class="tag"
        @click.stop
      >
        {{ formatOptionLabel(item) }}
        <button class="tag-remove" type="button" @click="removeOption(index)">×</button>
      </span>
      <button
        ref="triggerRef"
        class="tags-trigger"
        type="button"
        :aria-expanded="isOpen"
        @click="toggleDropdown"
      >
        {{ selectedOptions.length ? 'Tambah pilihan' : placeholder }}
      </button>
    </div>

    <!-- Single Select Box -->
    <button
      v-else
      ref="triggerRef"
      type="button"
      class="select-box"
      :aria-expanded="isOpen"
      @click="toggleDropdown"
    >
      <span v-if="selectedOptions.length === 0" class="placeholder">
        {{ placeholder }}
      </span>
      <span v-else class="selected-text">
        {{ formatOptionLabel(selectedOptions[0]) }}
      </span>
      <svg class="chevron" :class="{ 'chevron-up': isOpen }" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <polyline points="6 9 12 15 18 9"></polyline>
      </svg>
    </button>

    <!-- Dropdown Menu -->
    <div v-show="isOpen" class="dropdown-menu">
      <div class="search-container">
        <input autocomplete="off" 
          ref="searchInputRef"
          type="text" 
          class="search-input" 
          v-model="searchQuery"
          @input="handleSearch"
          placeholder="Ketik untuk mencari..."
          @click.stop
        >
      </div>

      <div class="options-list" @scroll="onOptionsScroll">
        <div v-if="loading && options.length === 0" class="loading-state">
          Memuat...
        </div>
        <div v-else-if="lookupError" class="empty-state" role="alert">
          {{ lookupError }}
          <button type="button" @click="fetchOptions(searchQuery)">Coba lagi</button>
        </div>
        <div v-else-if="options.length === 0" class="empty-state" role="status">
          Tidak ada pegawai aktif yang cocok.
        </div>
        <template v-else>
          <button
            v-for="option in options" 
            :key="option.id"
            type="button"
            class="option-item"
            :class="{ 'selected': isSelected(option) }"
            :aria-pressed="isSelected(option)"
            @click.stop="selectOption(option)"
          >
            <span class="option-content">
              <span class="option-name">{{ [option.code, option.name, option.profession].filter(Boolean).join(' — ') }}</span>
            </span>
            <span v-if="isSelected(option) && multiple" class="check-icon" aria-hidden="true">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="20 6 9 17 4 12"></polyline>
              </svg>
            </span>
          </button>
        </template>
      </div>
    </div>
  </div>
</template>

<style scoped>
.custom-select {
  position: relative;
  width: 100%;
}

.tags-trigger {
  flex: 1;
  padding: 0;
  border: 0;
  background: none;
  color: var(--color-text-secondary);
  font: inherit;
  text-align: left;
  cursor: pointer;
}

.select-box, .option-item {
  width: 100%;
  text-align: left;
  font: inherit;
}

button.option-item {
  border: 0;
  background: white;
}

.select-box, .selected-tags {
  min-height: 42px;
  padding: 0.5rem 0.75rem;
  border: 1px solid var(--color-border);
  border-radius: 8px;
  background: #ffffff;
  cursor: pointer;
  display: flex;
  align-items: center;
  transition: all 0.2s;
}

.selected-tags {
  flex-wrap: wrap;
  gap: 0.5rem;
}

.has-error .select-box, .has-error .selected-tags {
  border-color: var(--color-danger);
}

.placeholder {
  color: var(--color-text-secondary);
  font-size: 0.9rem;
}

.selected-text {
  color: var(--color-text-navy);
  font-size: 0.9rem;
  font-weight: 500;
  flex: 1;
}

.tag {
  background: var(--color-primary-light);
  color: var(--color-primary);
  padding: 0.2rem 0.5rem;
  border-radius: 4px;
  font-size: 0.85rem;
  font-weight: 500;
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
}

.tag-remove {
  background: none;
  border: none;
  color: var(--color-primary);
  cursor: pointer;
  font-size: 1.1rem;
  line-height: 1;
  padding: 0;
  display: flex;
  align-items: center;
}

.tag-remove:hover {
  color: var(--color-danger);
}

.chevron {
  width: 16px;
  height: 16px;
  color: var(--color-text-secondary);
  transition: transform 0.2s;
  margin-left: auto;
}

.chevron-up {
  transform: rotate(180deg);
}

.dropdown-menu {
  position: absolute;
  top: calc(100% + 4px);
  left: 0;
  right: 0;
  background: #ffffff;
  border: 1px solid var(--color-border);
  border-radius: 8px;
  box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
  z-index: 50;
  overflow: hidden;
}

.search-container {
  padding: 0.75rem;
  border-bottom: 1px solid var(--color-border-soft);
  background: #f8fafc;
}

.search-input {
  width: 100%;
  padding: 0.5rem 0.75rem;
  border: 1px solid var(--color-border);
  border-radius: 6px;
  font-size: 0.9rem;
  outline: none;
}

.search-input:focus {
  border-color: var(--color-primary);
}

.options-list {
  max-height: 240px;
  overflow-y: auto;
}

.loading-state, .empty-state {
  padding: 1rem;
  text-align: center;
  color: var(--color-text-secondary);
  font-size: 0.9rem;
}

.option-item {
  padding: 0.75rem 1rem;
  display: flex;
  justify-content: space-between;
  align-items: center;
  cursor: pointer;
  transition: background 0.2s;
  border-bottom: 1px solid var(--color-border-soft);
}

.option-item:last-child {
  border-bottom: none;
}

.option-item:hover {
  background: #f8fafc;
}

.option-item.selected {
  background: var(--color-primary-light);
}

.option-content {
  display: flex;
  flex-direction: column;
}

.option-name {
  font-weight: 500;
  color: var(--color-text-navy);
  font-size: 0.9rem;
}

.option-sub {
  font-size: 0.75rem;
  color: var(--color-text-secondary);
  margin-top: 2px;
}

.check-icon {
  color: var(--color-primary);
  width: 18px;
  height: 18px;
}
</style>
