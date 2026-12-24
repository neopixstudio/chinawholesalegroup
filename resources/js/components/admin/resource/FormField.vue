<template>
  <div :class="field.wide ? 'sm:col-span-2' : ''">
    <label v-if="field.type !== 'boolean'" class="block text-sm font-medium text-gray-700 mb-1">
      {{ field.label }} <span v-if="field.required" class="text-red-500">*</span>
    </label>

    <textarea v-if="field.type === 'textarea'" :value="modelValue" @input="emit($event.target.value)" rows="3"
      class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm outline-none focus:border-teal-500"></textarea>

    <RichTextEditor v-else-if="field.type === 'richtext'" :model-value="modelValue || ''" @update:model-value="emit" />

    <select v-else-if="field.type === 'select'" :value="modelValue ?? ''" @change="emitSelect($event)"
      class="w-full h-10 px-3 rounded-lg border border-gray-200 text-sm outline-none focus:border-teal-500 bg-white">
      <option value="">{{ field.required ? 'Select…' : 'None' }}</option>
      <option v-for="opt in field.options" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
    </select>

    <label v-else-if="field.type === 'boolean'" class="flex items-center gap-2 cursor-pointer h-10 sm:mt-6">
      <input type="checkbox" :checked="!!modelValue" @change="emit($event.target.checked)" class="h-4 w-4 text-teal-600 rounded" />
      <span class="text-sm text-gray-700">{{ field.label }}</span>
    </label>

    <div v-else-if="field.type === 'color'" class="flex items-center gap-2">
      <input type="color" :value="modelValue || '#000000'" @input="emit($event.target.value)" class="h-10 w-12 rounded border border-gray-200 cursor-pointer" />
      <input type="text" :value="modelValue" @input="emit($event.target.value)" class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm outline-none focus:border-teal-500 bg-white" placeholder="#000000" />
    </div>

    <ImageInput v-else-if="field.type === 'image' || field.type === 'image_url'" :model-value="modelValue" @update:model-value="emit"
      :value-as="field.type === 'image_url' ? 'url' : 'path'" :title="`Choose ${field.label.toLowerCase()}`" />

    <!-- A File once chosen; otherwise the address of the saved one -->
    <div v-else-if="field.type === 'file'" class="flex flex-wrap items-center gap-3 text-sm">
      <a v-if="typeof modelValue === 'string'" :href="modelValue" target="_blank" rel="noopener" class="font-medium text-teal-600 hover:underline">View current file</a>
      <span v-else-if="modelValue" class="max-w-full truncate text-gray-700">{{ modelValue.name }}</span>
      <label class="cursor-pointer rounded-lg border border-gray-200 px-3 py-2 font-medium text-gray-700 transition hover:border-teal-500 hover:text-teal-600 focus-within:border-teal-500">
        {{ modelValue ? 'Replace' : 'Choose file' }}
        <input type="file" :accept="field.accept" class="sr-only" :aria-label="field.label" @change="pickFile" />
      </label>
      <button v-if="modelValue" type="button" @click="emit(null)" class="rounded-lg px-2 py-2 font-medium text-red-500 hover:bg-red-50">Remove</button>
    </div>

    <!-- Searchable checklist for relation ids -->
    <div v-else-if="field.type === 'multiselect'" class="rounded-lg border border-gray-200">
      <div class="flex items-center gap-2 border-b border-gray-100 px-3 py-2">
        <input v-model="filter" type="search" placeholder="Search…" class="w-full !border-0 !shadow-none !p-0 text-sm outline-none" />
        <span class="text-xs text-gray-400 whitespace-nowrap">{{ (modelValue || []).length }} selected</span>
      </div>
      <div class="max-h-48 overflow-y-auto py-1">
        <label v-for="opt in filteredOptions" :key="opt.value" class="flex items-center gap-2 px-3 py-1.5 text-sm hover:bg-gray-50 cursor-pointer">
          <input type="checkbox" :checked="(modelValue || []).includes(opt.value)" @change="toggle(opt.value)" class="h-4 w-4 text-teal-600 rounded" />
          <span class="truncate">{{ opt.label }}</span>
        </label>
        <p v-if="!filteredOptions.length" class="px-3 py-2 text-sm text-gray-400">No matches.</p>
      </div>
    </div>

    <!-- Rows of subfields stored as a list -->
    <div v-else-if="field.type === 'repeater'" class="space-y-2">
      <div v-for="(row, i) in modelValue || []" :key="i" class="flex items-start gap-2 rounded-lg border border-gray-100 bg-gray-50/60 p-2">
        <div class="grid flex-1 gap-2" :style="{ gridTemplateColumns: `repeat(${field.subfields.length}, minmax(0, 1fr))` }">
          <div v-for="sub in field.subfields" :key="sub.name">
            <select v-if="sub.type === 'select'" v-model="row[sub.name]" class="w-full h-9 px-2 rounded-lg border border-gray-200 text-sm bg-white outline-none focus:border-teal-500">
              <option :value="null">{{ sub.label }}…</option>
              <option v-for="opt in sub.options" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
            </select>
            <div v-else-if="sub.type === 'color'" class="flex items-center gap-1">
              <input type="color" v-model="row[sub.name]" class="h-9 w-10 shrink-0 rounded border border-gray-200 cursor-pointer" />
              <input type="text" v-model="row[sub.name]" :placeholder="sub.label" class="w-full rounded-lg border border-gray-200 px-3 py-1.5 text-sm outline-none focus:border-teal-500 bg-white" />
            </div>
            <input v-else :type="['number', 'money'].includes(sub.type) ? 'number' : 'text'" step="any" v-model="row[sub.name]" :placeholder="sub.label" class="w-full rounded-lg border border-gray-200 px-3 py-1.5 text-sm outline-none focus:border-teal-500 bg-white" />
          </div>
        </div>
        <button type="button" @click="removeRow(i)" class="p-2 text-red-500 hover:bg-red-50 rounded-lg" title="Remove"><Trash2 :size="16" /></button>
      </div>
      <button type="button" @click="addRow" class="flex items-center gap-1.5 text-sm font-medium text-teal-600 hover:text-teal-700">
        <Plus :size="16" /> Add {{ field.label.toLowerCase().replace(/s$/, '') }}
      </button>
    </div>

    <input v-else :type="inputType" :step="['number', 'money'].includes(field.type) ? 'any' : undefined" :value="modelValue" @input="emit($event.target.value)" class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm outline-none focus:border-teal-500 bg-white transition" />

    <p v-if="field.help" class="mt-1 text-xs text-gray-400">{{ field.help }}</p>
    <p v-if="error" class="mt-1 text-xs text-red-500">{{ error }}</p>
  </div>
</template>

<script>
import { Plus, Trash2 } from '@lucide/vue';
import RichTextEditor from './RichTextEditor.vue';
import ImageInput from '../media/ImageInput.vue';

export default {
  name: 'FormField',
  components: { Plus, Trash2, RichTextEditor, ImageInput },
  props: {
    field: { type: Object, required: true },
    modelValue: { default: null },
    error: { type: String, default: null },
  },
  emits: ['update:modelValue'],
  data() {
    return { filter: '' };
  },
  computed: {
    inputType() {
      return { money: 'number', datetime: 'datetime-local' }[this.field.type] || this.field.type;
    },
    filteredOptions() {
      const q = this.filter.toLowerCase();
      return q ? this.field.options.filter(o => String(o.label).toLowerCase().includes(q)) : this.field.options;
    },
  },
  methods: {
    emit(value) {
      this.$emit('update:modelValue', value);
    },
    pickFile(event) {
      if (event.target.files[0]) this.emit(event.target.files[0]);
      event.target.value = ''; // so the same file can be picked again after Remove
    },
    emitSelect(event) {
      // Keep numeric ids numeric so they match option values.
      const opt = this.field.options.find(o => String(o.value) === event.target.value);
      this.emit(opt ? opt.value : null);
    },
    toggle(value) {
      const current = [...(this.modelValue || [])];
      const i = current.indexOf(value);
      i === -1 ? current.push(value) : current.splice(i, 1);
      this.emit(current);
    },
    addRow() {
      const row = Object.fromEntries(this.field.subfields.map(s => [s.name, null]));
      this.emit([...(this.modelValue || []), row]);
    },
    removeRow(i) {
      this.emit((this.modelValue || []).filter((_, idx) => idx !== i));
    },
  },
};
</script>
