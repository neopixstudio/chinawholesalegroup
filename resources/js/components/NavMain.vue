<template>

    <SidebarGroup class="px-2 py-0">
        <SidebarGroupLabel>Platform</SidebarGroupLabel>
        <SidebarMenu>
            <SidebarMenuItem v-for="item in items" :key="item.title">
                <SidebarMenuButton
                    as-child
                    :is-active="isCurrentUrl(item.href)"
                    :tooltip="item.title"
                >
                    <Link :href="item.href">
                        <component :is="item.icon" />
                        <span>{{ item.title }}</span>
                    </Link>
                </SidebarMenuButton>
            </SidebarMenuItem>
        </SidebarMenu>
    </SidebarGroup>

</template>

<script lang="ts">
import { defineComponent as _defineComponent } from 'vue'
import { Link } from '@inertiajs/vue3';
import {
    SidebarGroup,
    SidebarGroupLabel,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import type { NavItem } from '@/types';


export default /*@__PURE__*/_defineComponent({
  props: {
    items: { type: Array, required: true }
  },
  setup(__props: any, { expose: __expose }) {
  __expose();



const { isCurrentUrl } = useCurrentUrl();

const __returned__ = { isCurrentUrl, get Link() { return Link }, get SidebarGroup() { return SidebarGroup }, get SidebarGroupLabel() { return SidebarGroupLabel }, get SidebarMenu() { return SidebarMenu }, get SidebarMenuButton() { return SidebarMenuButton }, get SidebarMenuItem() { return SidebarMenuItem } }
Object.defineProperty(__returned__, '__isScriptSetup', { enumerable: false, value: true })
return __returned__
}

})
</script>
