<script setup>
import { computed, reactive, ref, watch } from 'vue'
import MasterDataFormModal from '@/components/master-data/shared/MasterDataFormModal.vue'
import { useRegionOptions } from '@/composables/useRegionOptions'

const props = defineProps({
  isOpen: { type: Boolean, required: true },
  title: { type: String, required: true },
  record: { type: Object, default: null },
  parentLabel: { type: String, required: true },
  parentKey: { type: String, required: true },
  parentOptions: { type: Array, required: true },
  loadingParents: { type: Boolean, default: false },
  parentError: { type: String, default: '' },
  parentGroup: { type: Object, default: null },
  groupOptions: { type: Array, default: () => [] },
  loadingGroups: { type: Boolean, default: false },
  groupError: { type: String, default: '' },
  loadOptions: { type: Function, default: null },
  submitting: { type: Boolean, default: false },
  errors: { type: Object, default: () => ({}) },
  submitError: { type: String, default: '' },
})

const emit = defineEmits(['close', 'submit', 'retry-parents', 'retry-groups'])
const form = reactive({ parent_id: '', name: '', code: '' })
const groupId = ref('')
const {
  options: scopedOptions, loading: loadingScopedParents, error: scopedParentError,
  load: loadScopedParents, reset: resetScopedParents,
} = useRegionOptions((id) => props.loadOptions(id), props.parentLabel)

const parentField = computed(() => props.parentKey + '_id')
const originalParent = computed(() => props.record?.[parentField.value])
const originalGroup = computed(() => props.parentGroup && props.record?.[props.parentGroup.key + '_id'])
const groupOptions = computed(() => {
  const id = originalGroup.value
  if (!id || props.groupOptions.some((option) => option.id === id)) return props.groupOptions

  const name = props.record[props.parentGroup.key + '_name'] || (props.parentGroup.label + ' ' + id)
  return [...props.groupOptions, { id, name }]
})

const availableOptions = computed(() => {
  const options = props.parentGroup ? scopedOptions.value : props.parentOptions
  const parentId = originalParent.value
  if (props.parentGroup && groupId.value !== (originalGroup.value ?? '')) return options
  if (!parentId || options.some(({ id }) => id === parentId)) {
    return options
  }

  return [
    ...options,
    { id: parentId, name: props.record[props.parentKey + '_name'] || (props.parentLabel + ' ' + parentId) },
  ]
})

const parentsLoading = computed(() => props.parentGroup ? loadingScopedParents.value : props.loadingParents)
const parentsError = computed(() => props.parentGroup ? scopedParentError.value : props.parentError)
const canKeepExistingParent = computed(() => Boolean(originalParent.value && !groupId.value
  && !originalGroup.value && form.parent_id === originalParent.value))
const needsGroup = computed(() => Boolean(props.parentGroup && !groupId.value))
const submitDisabled = computed(() => parentsLoading.value || !form.parent_id
  || (needsGroup.value && !canKeepExistingParent.value))

function changeGroup() {
  form.parent_id = ''
  resetScopedParents()
  if (groupId.value) loadScopedParents(groupId.value)
}

function retryParents() {
  if (props.parentGroup) {
    loadScopedParents(groupId.value)
  } else {
    emit('retry-parents')
  }
}

watch(() => props.isOpen, (open) => {
  resetScopedParents()
  if (!open) return
  groupId.value = originalGroup.value ?? ''
  form.parent_id = originalParent.value ?? ''
  form.name = props.record?.name ?? ''
  form.code = props.record?.code ?? ''
  if (groupId.value) loadScopedParents(groupId.value)
}, { immediate: true })

const submit = () => {
  if (props.submitting || submitDisabled.value) return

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
    :is-submit-disabled="submitDisabled"
    size="sm"
    @close="emit('close')"
    @submit="submit"
  >
    <p v-if="submitError" role="alert" class="field-error">{{ submitError }}</p>

    <div v-if="parentGroup" class="form-group">
      <label for="region-group" class="form-label">
        {{ parentGroup.label }} <span v-if="!canKeepExistingParent" class="required-mark">*</span>
      </label>
      <select
        id="region-group"
        v-model="groupId"
        class="form-select"
        :disabled="loadingGroups || submitting"
        :required="!canKeepExistingParent"
        aria-describedby="region-group-feedback"
        @change="changeGroup"
      >
        <option value="" disabled>Pilih {{ parentGroup.label }}</option>
        <option v-for="option in groupOptions" :key="option.id" :value="option.id">{{ option.name }}</option>
      </select>
      <div id="region-group-feedback" aria-live="polite">
        <p v-if="loadingGroups" class="field-hint">Memuat {{ parentGroup.label.toLowerCase() }}...</p>
        <p v-else-if="groupError" class="field-error">
          {{ groupError }}
          <button type="button" class="btn-outline" @click="emit('retry-groups')">Coba Lagi</button>
        </p>
        <p v-else-if="!groupOptions.length" class="field-hint">Belum ada {{ parentGroup.label.toLowerCase() }} aktif.</p>
      </div>
    </div>

    <div class="form-group">
      <label for="region-parent" class="form-label">{{ parentLabel }} <span class="required-mark">*</span></label>
      <select
        id="region-parent"
        v-model="form.parent_id"
        class="form-select"
        :disabled="parentsLoading || submitting || needsGroup"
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
        <p v-if="needsGroup" class="field-hint">
          Pilih {{ parentGroup.label.toLowerCase() }} untuk menentukan {{ parentLabel.toLowerCase() }}.
        </p>
        <p v-else-if="parentsLoading" class="field-hint">Memuat {{ parentLabel.toLowerCase() }}...</p>
        <p v-else-if="parentsError" class="field-error">
          {{ parentsError }}
          <button type="button" class="btn-outline" @click="retryParents">Coba Lagi</button>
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
