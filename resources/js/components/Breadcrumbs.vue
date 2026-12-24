<template>

    <Breadcrumb>
        <BreadcrumbList>
            <template v-for="(item, index) in breadcrumbs" :key="index">
                <BreadcrumbItem>
                    <template v-if="index === breadcrumbs.length - 1">
                        <BreadcrumbPage>{{ item.title }}</BreadcrumbPage>
                    </template>
                    <template v-else>
                        <BreadcrumbLink as-child>
                            <Link :href="item.href">{{ item.title }}</Link>
                        </BreadcrumbLink>
                    </template>
                </BreadcrumbItem>
                <BreadcrumbSeparator v-if="index !== breadcrumbs.length - 1" />
            </template>
        </BreadcrumbList>
    </Breadcrumb>

</template>

<script lang="ts">
import { defineComponent as _defineComponent } from 'vue'
import { Link } from '@inertiajs/vue3';
import {
    Breadcrumb,
    BreadcrumbItem,
    BreadcrumbLink,
    BreadcrumbList,
    BreadcrumbPage,
    BreadcrumbSeparator,
} from '@/components/ui/breadcrumb';
import type { BreadcrumbItem as BreadcrumbItemType } from '@/types';

type Props = {
    breadcrumbs: BreadcrumbItemType[];
};


export default /*@__PURE__*/_defineComponent({
  props: {
    breadcrumbs: { type: Array, required: true }
  },
  setup(__props: any, { expose: __expose }) {
  __expose();



const __returned__ = { get Link() { return Link }, get Breadcrumb() { return Breadcrumb }, get BreadcrumbItem() { return BreadcrumbItem }, get BreadcrumbLink() { return BreadcrumbLink }, get BreadcrumbList() { return BreadcrumbList }, get BreadcrumbPage() { return BreadcrumbPage }, get BreadcrumbSeparator() { return BreadcrumbSeparator } }
Object.defineProperty(__returned__, '__isScriptSetup', { enumerable: false, value: true })
return __returned__
}

})
</script>
