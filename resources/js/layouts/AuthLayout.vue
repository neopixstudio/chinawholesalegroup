<template>

    <AuthSimpleLayout :title="title" :description="description">
        <slot />
    </AuthSimpleLayout>

</template>

<script lang="ts">
import { defineComponent as _defineComponent } from 'vue'
import AuthSimpleLayout from '@/layouts/auth/AuthSimpleLayout.vue';


export default /*@__PURE__*/_defineComponent({
  props: {
    title: { type: String, required: false, default: '' },
    description: { type: String, required: false, default: '' }
  },
  setup(__props: any, { expose: __expose }) {
  __expose();



const __returned__ = { AuthSimpleLayout }
Object.defineProperty(__returned__, '__isScriptSetup', { enumerable: false, value: true })
return __returned__
}

})
</script>
