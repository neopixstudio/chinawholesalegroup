<template>

    <SidebarMenu>
        <SidebarMenuItem>
            <DropdownMenu>
                <DropdownMenuTrigger as-child>
                    <SidebarMenuButton
                        size="lg"
                        class="data-[state=open]:bg-sidebar-accent data-[state=open]:text-sidebar-accent-foreground"
                        data-test="sidebar-menu-button"
                    >
                        <UserInfo :user="user" />
                        <ChevronsUpDown class="ml-auto size-4" />
                    </SidebarMenuButton>
                </DropdownMenuTrigger>
                <DropdownMenuContent
                    class="w-(--reka-dropdown-menu-trigger-width) min-w-56 rounded-lg"
                    :side="
                        isMobile
                            ? 'bottom'
                            : state === 'collapsed'
                              ? 'left'
                              : 'bottom'
                    "
                    align="end"
                    :side-offset="4"
                >
                    <UserMenuContent :user="user" />
                </DropdownMenuContent>
            </DropdownMenu>
        </SidebarMenuItem>
    </SidebarMenu>

</template>

<script lang="ts">
import { defineComponent as _defineComponent } from 'vue'
import { usePage } from '@inertiajs/vue3';
import { ChevronsUpDown } from '@lucide/vue';
import { computed } from 'vue';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    useSidebar,
} from '@/components/ui/sidebar';
import UserInfo from '@/components/UserInfo.vue';
import UserMenuContent from '@/components/UserMenuContent.vue';


export default /*@__PURE__*/_defineComponent({
  setup(__props, { expose: __expose }) {
  __expose();

const page = usePage();
const user = computed(() => page.props.auth.user);
const { isMobile, state } = useSidebar();

const __returned__ = { page, user, isMobile, state, get ChevronsUpDown() { return ChevronsUpDown }, get DropdownMenu() { return DropdownMenu }, get DropdownMenuContent() { return DropdownMenuContent }, get DropdownMenuTrigger() { return DropdownMenuTrigger }, get SidebarMenu() { return SidebarMenu }, get SidebarMenuButton() { return SidebarMenuButton }, get SidebarMenuItem() { return SidebarMenuItem }, UserInfo, UserMenuContent }
Object.defineProperty(__returned__, '__isScriptSetup', { enumerable: false, value: true })
return __returned__
}

})
</script>
