<template>

    <Alert variant="destructive">
        <AlertCircle class="size-4" />
        <AlertTitle>{{ title }}</AlertTitle>
        <AlertDescription>
            <ul class="list-inside list-disc text-sm">
                <li v-for="(error, index) in uniqueErrors" :key="index">
                    {{ error }}
                </li>
            </ul>
        </AlertDescription>
    </Alert>

</template>

<script lang="ts">
import { defineComponent as _defineComponent } from 'vue'
import { AlertCircle } from '@lucide/vue';
import { computed } from 'vue';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';

type Props = {
    errors: string[];
    title?: string;
};


export default /*@__PURE__*/_defineComponent({
  props: {
    errors: { type: Array, required: true },
    title: { type: String, required: false, default: 'Something went wrong.' }
  },
  setup(__props: any, { expose: __expose }) {
  __expose();

const props = __props;

const uniqueErrors = computed(() => Array.from(new Set(props.errors)));

const __returned__ = { props, uniqueErrors, get AlertCircle() { return AlertCircle }, get Alert() { return Alert }, get AlertDescription() { return AlertDescription }, get AlertTitle() { return AlertTitle } }
Object.defineProperty(__returned__, '__isScriptSetup', { enumerable: false, value: true })
return __returned__
}

})
</script>
