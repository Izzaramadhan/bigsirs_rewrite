<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue'
import { ChevronDown, Search, X } from 'lucide-vue-next'
import { fieldControlClass } from '@/components/ui/fieldControlClass'

const props = defineProps({
  id: {
    type: String,
    default: '',
  },
  modelValue: {
    type: [String, Number],
    default: '',
  },
  options: {
    type: Array,
    default: () => [],
  },
  placeholder: {
    type: String,
    default: 'Pilih...',
  },
  searchPlaceholder: {
    type: String,
    default: 'Ketik untuk mencari...',
  },
  emptyText: {
    type: String,
    default: 'Tidak ada data ditemukan.',
  },
  label: {
    type: String,
    default: 'Pilihan',
  },
  disabled: {
    type: Boolean,
    default: false,
  },
  clearable: {
    type: Boolean,
    default: false,
  },
  invalid: {
    type: Boolean,
    default: false,
  },
  wrapLabel: {
    type: Boolean,
    default: false,
  },
  portal: {
    type: Boolean,
    default: false,
  },
})

const emit = defineEmits(['update:modelValue'])

const isOpen = ref(false)
const searchQuery = ref('')
const rootRef = ref(null)
const triggerRef = ref(null)
const searchInputRef = ref(null)
const listboxRef = ref(null)
const portalStyle = ref({})

const normalizedOptions = computed(() =>
  (Array.isArray(props.options) ? props.options : []).map((opt) =>
    typeof opt === 'string'
      ? { value: opt, label: opt }
      : {
          value: String(opt?.id ?? opt?.value ?? ''),
          label: String(opt?.label ?? opt?.name ?? ''),
          sublabel: String(opt?.sublabel ?? opt?.specialization ?? opt?.license ?? ''),
        },
  ),
)

const selectedOption = computed(() => {
  const val = String(props.modelValue ?? '')
  if (!val) return null
  return normalizedOptions.value.find((opt) => opt.value === val) || { value: val, label: val, sublabel: '' }
})

const filteredOptions = computed(() => {
  const q = searchQuery.value.trim().toLowerCase()
  if (!q) return normalizedOptions.value
  return normalizedOptions.value.filter(
    (opt) =>
      opt.label.toLowerCase().includes(q) ||
      opt.value.toLowerCase().includes(q) ||
      opt.sublabel.toLowerCase().includes(q),
  )
})

function updatePortalPosition() {
  if (!props.portal || !triggerRef.value) return
  const rect = triggerRef.value.getBoundingClientRect()
  const viewportHeight = window.innerHeight || 768
  const spaceBelow = viewportHeight - rect.bottom
  const openUpwards = spaceBelow < 220 && rect.top > spaceBelow

  portalStyle.value = {
    left: `${Math.max(8, rect.left)}px`,
    width: `${Math.max(200, rect.width)}px`,
    ...(openUpwards
      ? { bottom: `${Math.max(8, viewportHeight - rect.top + 6)}px` }
      : { top: `${Math.max(8, rect.bottom + 6)}px` }),
  }
}

function closeDropdown({ restoreFocus = false } = {}) {
  isOpen.value = false
  searchQuery.value = ''
  if (restoreFocus) {
    nextTick(() => triggerRef.value?.focus?.())
  }
}

function toggleDropdown() {
  if (props.disabled) return
  if (isOpen.value) {
    closeDropdown()
    return
  }
  updatePortalPosition()
  isOpen.value = true
  nextTick(() => searchInputRef.value?.focus?.())
}

function focusTrigger() {
  triggerRef.value?.focus?.()
}

defineExpose({ focusTrigger })

function selectOption(opt) {
  if (props.disabled) return
  emit('update:modelValue', opt.value)
  closeDropdown({ restoreFocus: true })
}

function clearSelection() {
  if (props.disabled) return
  emit('update:modelValue', '')
  closeDropdown({ restoreFocus: true })
}

function handleDocumentClick(event) {
  if (!isOpen.value) return
  const inRoot = rootRef.value && rootRef.value.contains(event.target)
  const inListbox = listboxRef.value && listboxRef.value.contains(event.target)
  if (!inRoot && !inListbox) {
    closeDropdown()
  }
}

function handleKeydown(event) {
  if (event.key === 'Escape' && isOpen.value) {
    event.preventDefault()
    event.stopPropagation()
    closeDropdown({ restoreFocus: true })
  }
}

onMounted(() => {
  document.addEventListener('click', handleDocumentClick)
  if (props.portal) {
    window.addEventListener('resize', updatePortalPosition)
    window.addEventListener('scroll', updatePortalPosition, true)
  }
})

onBeforeUnmount(() => {
  document.removeEventListener('click', handleDocumentClick)
  window.removeEventListener('resize', updatePortalPosition)
  window.removeEventListener('scroll', updatePortalPosition, true)
})
</script>

<template>
  <div ref="rootRef" class="relative w-full" @keydown="handleKeydown">
    <div class="relative flex items-center">
      <button
        :id="id || undefined"
        ref="triggerRef"
        type="button"
        role="combobox"
        :aria-label="label"
        :aria-expanded="isOpen ? 'true' : 'false'"
        :aria-invalid="invalid || undefined"
        :disabled="disabled"
        :class="[
          fieldControlClass({ invalid }),
          'flex items-center justify-between gap-2 text-left',
          wrapLabel ? 'h-auto min-h-10 py-2' : '',
          clearable && selectedOption && !disabled ? 'pr-14' : 'pr-9',
        ]"
        @click="toggleDropdown"
      >
        <span
          class="min-w-0"
          :class="[
            wrapLabel ? 'whitespace-normal break-words leading-snug' : 'truncate',
            selectedOption ? 'text-fg' : 'text-fg-muted',
          ]"
        >
          {{ selectedOption ? selectedOption.label : placeholder }}
        </span>
      </button>

      <div class="pointer-events-none absolute right-3 flex items-center gap-1 text-fg-muted">
        <button
          v-if="clearable && selectedOption && !disabled"
          type="button"
          class="pointer-events-auto inline-flex size-5 cursor-pointer items-center justify-center rounded border-0 bg-transparent p-0 text-fg-muted hover:bg-canvas hover:text-fg"
          :aria-label="`Kosongkan ${label}`"
          @click.stop="clearSelection"
        >
          <X class="size-3.5" aria-hidden="true" />
        </button>
        <ChevronDown
          class="size-4 transition-transform"
          :class="{ 'rotate-180': isOpen }"
          aria-hidden="true"
        />
      </div>
    </div>

    <Teleport v-if="portal" to="body">
      <div
        v-if="isOpen && !disabled"
        ref="listboxRef"
        data-modal-portal-focus
        role="listbox"
        :aria-label="`Daftar ${label}`"
        class="fixed z-60 rounded-xl border border-line bg-surface p-2 shadow-xl"
        :style="portalStyle"
        @keydown="handleKeydown"
      >
        <div class="relative mb-2">
          <Search
            class="pointer-events-none absolute top-1/2 left-3 size-3.5 -translate-y-1/2 text-fg-muted"
            aria-hidden="true"
          />
          <input
            ref="searchInputRef"
            v-model="searchQuery"
            type="text"
            autocomplete="off"
            :placeholder="searchPlaceholder"
            :aria-label="`Cari ${label}`"
            :class="[fieldControlClass({ withIcon: true }), 'py-1.5 text-xs']"
          />
        </div>

        <div class="max-h-52 overflow-y-auto">
          <p v-if="filteredOptions.length === 0" class="px-2.5 py-3 text-center text-xs text-fg-muted">
            {{ emptyText }}
          </p>
          <button
            v-for="opt in filteredOptions"
            :key="opt.value"
            type="button"
            role="option"
            :aria-selected="selectedOption?.value === opt.value ? 'true' : 'false'"
            class="flex w-full cursor-pointer flex-col rounded-lg border-0 px-2.5 py-2 text-left text-xs transition-colors"
            :class="
              selectedOption?.value === opt.value
                ? 'bg-primary-subtle font-semibold text-primary-strong'
                : 'bg-transparent text-fg hover:bg-canvas'
            "
            @click="selectOption(opt)"
          >
            <span>{{ opt.label }}</span>
            <span v-if="opt.sublabel" class="mt-0.5 text-[11px] font-normal text-fg-muted">
              {{ opt.sublabel }}
            </span>
          </button>
        </div>
      </div>
    </Teleport>

    <div
      v-else-if="isOpen && !disabled"
      ref="listboxRef"
      role="listbox"
      :aria-label="`Daftar ${label}`"
      class="absolute z-40 mt-1.5 w-full rounded-xl border border-line bg-surface p-2 shadow-lg"
    >
      <div class="relative mb-2">
        <Search
          class="pointer-events-none absolute top-1/2 left-3 size-3.5 -translate-y-1/2 text-fg-muted"
          aria-hidden="true"
        />
        <input
          ref="searchInputRef"
          v-model="searchQuery"
          type="text"
          autocomplete="off"
          :placeholder="searchPlaceholder"
          :aria-label="`Cari ${label}`"
          :class="[fieldControlClass({ withIcon: true }), 'py-1.5 text-xs']"
        />
      </div>

      <div class="max-h-52 overflow-y-auto">
        <p v-if="filteredOptions.length === 0" class="px-2.5 py-3 text-center text-xs text-fg-muted">
          {{ emptyText }}
        </p>
        <button
          v-for="opt in filteredOptions"
          :key="opt.value"
          type="button"
          role="option"
          :aria-selected="selectedOption?.value === opt.value ? 'true' : 'false'"
          class="flex w-full cursor-pointer flex-col rounded-lg border-0 px-2.5 py-2 text-left text-xs transition-colors"
          :class="
            selectedOption?.value === opt.value
              ? 'bg-primary-subtle font-semibold text-primary-strong'
              : 'bg-transparent text-fg hover:bg-canvas'
          "
          @click="selectOption(opt)"
        >
          <span>{{ opt.label }}</span>
          <span v-if="opt.sublabel" class="mt-0.5 text-[11px] font-normal text-fg-muted">
            {{ opt.sublabel }}
          </span>
        </button>
      </div>
    </div>
  </div>
</template>
