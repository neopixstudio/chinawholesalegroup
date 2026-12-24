<template>

    <SidebarGroup
        :class="`group-data-[collapsible=icon]:p-0 ${$props.class || ''}`"
    >
        <SidebarGroupContent>
            <SidebarMenu>
                <SidebarMenuItem v-for="item in items" :key="item.title">
                    <SidebarMenuButton
                        class="text-neutral-600 hover:text-neutral-800 dark:text-neutral-300 dark:hover:text-neutral-100"
                        as-child
                    >
                        <a
                            :href="toUrl(item.href)"
                            target="_blank"
                            rel="noopener noreferrer"
                        >
                            <component :is="item.icon" />
                            <span>{{ item.title }}</span>
                        </a>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarGroupContent>
    </SidebarGroup>

</template>

<script lang="ts">
import { defineComponent as _defineComponent } from 'vue'
import {
    SidebarGroup,
    SidebarGroupContent,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { toUrl } from '@/lib/utils';
import type { NavItem } from '@/types';

type Props = {
    items: NavItem[];
    class?: string;
};


export default /*@__PURE__*/_defineComponent({
  props: {
    items: { type: Array, required: true },
    class: { type: String, required: false }
  },
  setup(__props: any, { expose: __expose }) {
  __expose();



const __returned__ = { get SidebarGroup() { return SidebarGroup }, get SidebarGroupContent() { return SidebarGroupContent }, get SidebarMenu() { return SidebarMenu }, get SidebarMenuButton() { return SidebarMenuButton }, get SidebarMenuItem() { return SidebarMenuItem }, get toUrl() { return toUrl } }
Object.defineProperty(__returned__, '__isScriptSetup', { enumerable: false, value: true })
return __returned__
}

})
</script>
