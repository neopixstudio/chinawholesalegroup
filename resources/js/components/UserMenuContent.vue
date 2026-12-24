<template>

    <DropdownMenuLabel class="p-0 font-normal">
        <div class="flex items-center gap-2 px-1 py-1.5 text-left text-sm">
            <UserInfo :user="user" :show-email="true" />
        </div>
    </DropdownMenuLabel>
    <DropdownMenuSeparator />
    <DropdownMenuGroup>
        <DropdownMenuItem :as-child="true">
            <Link class="block w-full cursor-pointer" :href="edit()" prefetch>
                <Settings class="mr-2 h-4 w-4" />
                Settings
            </Link>
        </DropdownMenuItem>
    </DropdownMenuGroup>
    <DropdownMenuSeparator />
    <DropdownMenuItem :as-child="true">
        <Link
            class="block w-full cursor-pointer"
            :href="logout()"
            @click="handleLogout"
            as="button"
            data-test="logout-button"
        >
            <LogOut class="mr-2 h-4 w-4" />
            Log out
        </Link>
    </DropdownMenuItem>

</template>

<script lang="ts">
import { defineComponent as _defineComponent } from 'vue'
import { Link, router } from '@inertiajs/vue3';
import { LogOut, Settings } from '@lucide/vue';
import {
    DropdownMenuGroup,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
} from '@/components/ui/dropdown-menu';
import UserInfo from '@/components/UserInfo.vue';
import { logout } from '@/routes';
import { edit } from '@/routes/profile';
import type { User } from '@/types';

type Props = {
    user: User;
};


export default /*@__PURE__*/_defineComponent({
  props: {
    user: { type: null, required: true }
  },
  setup(__props: any, { expose: __expose }) {
  __expose();

const handleLogout = () => {
    router.flushAll();
};



const __returned__ = { handleLogout, get Link() { return Link }, get LogOut() { return LogOut }, get Settings() { return Settings }, get DropdownMenuGroup() { return DropdownMenuGroup }, get DropdownMenuItem() { return DropdownMenuItem }, get DropdownMenuLabel() { return DropdownMenuLabel }, get DropdownMenuSeparator() { return DropdownMenuSeparator }, UserInfo, get logout() { return logout }, get edit() { return edit } }
Object.defineProperty(__returned__, '__isScriptSetup', { enumerable: false, value: true })
return __returned__
}

})
</script>
