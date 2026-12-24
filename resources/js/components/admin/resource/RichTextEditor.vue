<template>
  <div class="rounded-lg border border-gray-200 focus-within:border-teal-500 overflow-hidden">
    <div class="flex flex-wrap items-center gap-0.5 border-b border-gray-100 bg-gray-50 px-2 py-1.5">
      <button v-for="tool in tools" :key="tool.label" type="button" :title="tool.label" :disabled="sourceMode"
        @mousedown.prevent="tool.run()"
        class="h-8 min-w-8 px-1.5 rounded flex items-center justify-center text-gray-600 hover:bg-gray-200 disabled:opacity-30 disabled:hover:bg-transparent">
        <component :is="tool.icon" :size="16" />
      </button>
      <button type="button" @click="toggleSource" title="Edit HTML"
        class="ml-auto h-8 px-2 rounded flex items-center gap-1 text-xs font-medium text-gray-600 hover:bg-gray-200"
        :class="{ 'bg-gray-200': sourceMode }">
        <Code :size="15" /> HTML
      </button>
    </div>

    <textarea v-if="sourceMode" :value="modelValue" @input="$emit('update:modelValue', $event.target.value)" rows="14"
      class="block w-full !rounded-none !border-0 !ring-0 font-mono text-xs"></textarea>
    <div v-show="!sourceMode" ref="editor" contenteditable="true" @input="sync" @paste="pastePlain"
      class="page-content min-h-[16rem] max-h-[28rem] overflow-y-auto px-4 py-3 text-sm outline-none"></div>
  </div>
</template>

<script>
import {
  Heading2, Heading3, Bold, Italic, Underline, List, ListOrdered, Quote, Link, Unlink, Minus, RemoveFormatting, Code,
} from '@lucide/vue';

/**
 * A small dependency-free rich text editor built on contenteditable.
 * The server sanitizes the HTML it produces (App\Support\HtmlSanitizer).
 */
export default {
  name: 'RichTextEditor',
  components: { Code },
  props: {
    modelValue: { type: String, default: '' },
  },
  emits: ['update:modelValue'],
  data() {
    return { sourceMode: false, lastEmitted: null };
  },
  computed: {
    tools() {
      const exec = (command, value = null) => () => this.exec(command, value);
      return [
        { label: 'Heading', icon: Heading2, run: exec('formatBlock', 'h2') },
        { label: 'Subheading', icon: Heading3, run: exec('formatBlock', 'h3') },
        { label: 'Bold', icon: Bold, run: exec('bold') },
        { label: 'Italic', icon: Italic, run: exec('italic') },
        { label: 'Underline', icon: Underline, run: exec('underline') },
        { label: 'Bulleted list', icon: List, run: exec('insertUnorderedList') },
        { label: 'Numbered list', icon: ListOrdered, run: exec('insertOrderedList') },
        { label: 'Quote', icon: Quote, run: exec('formatBlock', 'blockquote') },
        { label: 'Link', icon: Link, run: () => this.addLink() },
        { label: 'Remove link', icon: Unlink, run: exec('unlink') },
        { label: 'Divider', icon: Minus, run: exec('insertHorizontalRule') },
        { label: 'Clear formatting', icon: RemoveFormatting, run: () => { this.exec('removeFormat'); this.exec('formatBlock', 'p'); } },
      ];
    },
  },
  watch: {
    modelValue(value) {
      // Only overwrite the editor for outside changes, so the caret isn't reset while typing.
      if (value !== this.lastEmitted) this.render();
    },
  },
  mounted() {
    document.execCommand('defaultParagraphSeparator', false, 'p');
    this.render();
  },
  methods: {
    render() {
      this.$refs.editor.innerHTML = this.modelValue || '<p><br></p>';
    },
    sync() {
      const html = this.$refs.editor.innerHTML;
      this.lastEmitted = html === '<p><br></p>' ? '' : html;
      this.$emit('update:modelValue', this.lastEmitted);
    },
    exec(command, value = null) {
      this.$refs.editor.focus();
      document.execCommand(command, false, value);
      this.sync();
    },
    addLink() {
      const url = prompt('Link address (https://…, /page/…, mailto:…)');
      if (url) this.exec('createLink', url.trim());
    },
    pastePlain(event) {
      // Paste as plain text so formatting from Word or web pages doesn't come along.
      event.preventDefault();
      document.execCommand('insertText', false, event.clipboardData.getData('text/plain'));
    },
    toggleSource() {
      if (this.sourceMode) {
        this.sourceMode = false;
        this.$nextTick(() => { this.lastEmitted = null; this.render(); });
      } else {
        this.sourceMode = true;
      }
    },
  },
};
</script>
