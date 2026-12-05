<script setup>
import { computed, reactive, watch } from 'vue'
import MasterDataFormModal from '@/components/master-data/shared/MasterDataFormModal.vue'

const props = defineProps({
  isOpen: { type: Boolean, required: true },
  title: { type: String, required: true },
  record: { type: Object, default: null },
  parentLabel: { type: String, required: true },
  parentKey: { type: String, required: true },
  parentOptions: { type: Array, required: true },
  loadingParents: { type: Boolean, default: false },
  parentError: { type: String, default: '' },
  submitting: { type: Boolean, default: false },
  errors: { type: Object, default: () => ({}) },
  submitError: { type: String, default: '' },
})

const emit = defineEmits(['close', 'submit', 'retry-parents'])
const form = reactive({ parent_id: '', name: '', code: '' })

const parentField = computed(() => props.parentKey + '_id')
const availableOptions = computed(() => {
  const parentId = props.record?.[parentField.value]
  if (!parentId || props.parentOptions.some(({ id }) => id === parentId)) {
    return props.parentOptions
  }

  return [
    ...props.parentOptions,
    { id: parentId, name: props.record[props.parentKey + '_name'] || (props.parentLabel + ' ' + parentId) },
  ]
})

watch(() => props.isOpen, (open) => {
  if (!open) return
  form.parent_id = props.record?.[parentField.value] ?? ''
  form.name = props.record?.name ?? ''
  form.code = props.record?.code ?? ''
}, { immediate: true })

const submit = () => {
  if (props.submitting || props.loadingParents || !form.parent_id) return

  emit('submit', {
    [parentField.value]: form.parent_id,
    name: form.name.trim(),
    code: form.code.trim() || null,
  })
}
</script>

<template>
  <MasterDataFormModal
    :is-open="isOpen"
    :title="(record ? 'Edit ' : 'Tambah ') + title"
    :is-submitting="submitting"
    :is-submit-disabled="loadingParents || !form.parent_id"
    size="sm"
    @close="emit('close')"
    @submit="submit"
  >
    <p v-if="submitError" role="alert" class="field-error">{{ submitError }}</p>

    <div class="form-group">
      <label for="region-parent" class="form-label">{{ parentLabel }} <span class="required-mark">*</span></label>
      <select
        id="region-parent"
        v-model="form.parent_id"
        class="form-select"
        :disabled="loadingParents || submitting"
        :aria-invalid="Boolean(errors[parentField])"
        aria-describedby="region-parent-feedback"
        required
      >
        <option value="" disabled>Pilih {{ parentLabel }}</option>
        <option v-for="option in availableOptions" :key="option.id" :value="option.id">
          {{ option.name }}
        </option>
      </select>
      <div id="region-parent-feedback" aria-live="polite">
        <p v-if="errors[parentField]" class="field-error">{{ errors[parentField][0] }}</p>
        <p v-if="loadingParents" class="field-hint">Memuat {{ parentLabel.toLowerCase() }}...</p>
        <p v-else-if="parentError" class="field-error">
          {{ parentError }}
          <button type="button" class="btn-outline" @click="emit('retry-parents')">Coba Lagi</button>
        </p>
        <p v-else-if="!availableOptions.length" class="field-hint">
          Belum ada {{ parentLabel.toLowerCase() }} aktif.
        </p>
      </div>
    </div>

    <div class="form-group">
      <label for="region-name" class="form-label">Nama {{ title }} <span class="required-mark">*</span></label>
      <input
        id="region-name"
        v-model="form.name"
        class="form-input"
        maxlength="255"
        :disabled="submitting"
        :aria-invalid="Boolean(errors.name)"
        :aria-describedby="errors.name ? 'region-name-feedback' : undefined"
        required
      />
      <p v-if="errors.name" id="region-name-feedback" class="field-error">{{ errors.name[0] }}</p>
    </div>

    <div class="form-group">
      <label for="region-code" class="form-label">Kode {{ title }} <span class="text-muted">(opsional)</span></label>
      <input
        id="region-code"
        v-model="form.code"
        class="form-input"
        maxlength="50"
        :disabled="submitting"
        :aria-invalid="Boolean(errors.code)"
        :aria-describedby="errors.code ? 'region-code-feedback' : undefined"
      />
      <p v-if="errors.code" id="region-code-feedback" class="field-error">{{ errors.code[0] }}</p>
    </div>
  </MasterDataFormModal>
</template>

<style scoped>
.field-hint,
.field-error {
  margin: 0.4rem 0 0;
  font-size: 0.875rem;
}

.field-hint { color: var(--color-text-secondary); }
.field-error { color: var(--color-danger); }
[aria-invalid="true"] { border-color: var(--color-danger); }
</style>
