<template>

    <div class="relative">
        <Input
            ref="inputRef"
            :type="showPassword ? 'text' : 'password'"
            :class="cn('pr-10', props.class)"
            v-bind="$attrs"
        />
        <button
            type="button"
            @click="showPassword = !showPassword"
            :class="
                cn(
                    'absolute inset-y-0 right-0 flex items-center rounded-r-md px-3 text-muted-foreground hover:text-foreground focus-visible:ring-[3px] focus-visible:ring-ring focus-visible:outline-none',
                )
            "
            :aria-label="showPassword ? 'Hide password' : 'Show password'"
            :tabindex="-1"
        >
            <EyeOff v-if="showPassword" class="size-4" />
            <Eye v-else class="size-4" />
        </button>
    </div>

</template>

<script lang="ts">
import { defineComponent as _defineComponent } from 'vue'
import { Eye, EyeOff } from '@lucide/vue';
import { ref, useTemplateRef } from 'vue';
import type { HTMLAttributes } from 'vue';
import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';


export default /*@__PURE__*/_defineComponent({
  ...{ inheritAttrs: false },
  props: {
    class: { type: null, required: false }
  },
  setup(__props: any, { expose: __expose }) {



const props = __props;

const showPassword = ref(false);
const inputRef = useTemplateRef('inputRef');

__expose({
    $el: inputRef,
    focus: () => inputRef.value?.$el?.focus(),
});

const __returned__ = { props, showPassword, inputRef, get Eye() { return Eye }, get EyeOff() { return EyeOff }, get Input() { return Input }, get cn() { return cn } }
Object.defineProperty(__returned__, '__isScriptSetup', { enumerable: false, value: true })
return __returned__
}

})
</script>
