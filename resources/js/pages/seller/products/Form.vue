<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ImagePlus, X } from '@lucide/vue';
import { computed } from 'vue';
import RichTextEditor from '@/components/admin/resource/RichTextEditor.vue';
import FormField from '@/components/panel/FormField.vue';
import PageHeader from '@/components/panel/PageHeader.vue';
import { fieldClass } from '@/components/panel/fieldClass';

type Category = { id: number; name: string; sub_categories: { id: number; name: string }[] };
const props = defineProps<{ product: any | null; categories: Category[] }>();

const form = useForm({
    title: props.product?.title ?? '',
    category_id: props.product?.category_id ?? '',
    sub_category_id: props.product?.sub_category_id ?? '',
    base_price: props.product?.base_price ?? '',
    original_price: props.product?.original_price ?? '',
    stock: props.product?.stock ?? 0,
    weight: props.product?.weight ?? '',
    short_description: props.product?.short_description ?? '',
    description: props.product?.description ?? '',
    images: [] as File[],
    removed_image_ids: [] as number[],
    _method: props.product ? 'put' : 'post',
});

const subCategories = computed(() => props.categories.find((c) => c.id === Number(form.category_id))?.sub_categories ?? []);
const currentImages = computed(() => (props.product?.images ?? []).filter((image: any) => !form.removed_image_ids.includes(image.id)));
const previews = computed(() => form.images.map((file) => URL.createObjectURL(file)));

const addImages = (event: Event) => {
    const files = Array.from((event.target as HTMLInputElement).files ?? []);
    form.images = [...form.images, ...files].slice(0, 10);
    (event.target as HTMLInputElement).value = '';
};
const dropNew = (index: number) => form.images.splice(index, 1);
const dropCurrent = (id: number) => form.removed_image_ids.push(id);

const imageError = computed(() => form.errors.images ?? Object.entries(form.errors).find(([key]) => key.startsWith('images.'))?.[1]);

const submit = () => form
    .transform((data) => ({ ...data, sub_category_id: data.sub_category_id || null, original_price: data.original_price || null, weight: data.weight || null }))
    .post(props.product ? `/seller/products/${props.product.id}` : '/seller/products', { forceFormData: true });
</script>

<template>
    <Head :title="product ? 'Edit product' : 'Add product'" />
    <PageHeader :title="product ? 'Edit product' : 'Add product'" subtitle="Saving sends the product to an admin for review. It is hidden from the shop until approved.">
        <Link href="/seller/products" class="px-4 py-2 rounded-lg border border-gray-200 bg-white text-sm font-semibold text-gray-700">Back to products</Link>
    </PageHeader>

    <div v-if="product?.review_status === 'rejected'" class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
        This product was rejected. {{ product.review_note }} Edit it and save to send it for review again.
    </div>

    <form class="grid lg:grid-cols-3 gap-6" @submit.prevent="submit">
        <div class="lg:col-span-2 space-y-5 bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
            <FormField label="Title" :error="form.errors.title" required>
                <input v-model="form.title" type="text" :class="fieldClass(form.errors.title)" required />
            </FormField>
            <FormField label="Short description" :error="form.errors.short_description" hint="One or two lines shown near the price.">
                <textarea v-model="form.short_description" rows="2" :class="fieldClass(form.errors.short_description)" />
            </FormField>
            <div>
                <span class="block text-xs font-bold text-gray-800 mb-1.5">Description</span>
                <RichTextEditor v-model="form.description" />
                <span v-if="form.errors.description" class="block text-red-500 text-xs mt-1">{{ form.errors.description }}</span>
            </div>
            <div>
                <span class="block text-xs font-bold text-gray-800 mb-1.5"><span class="text-red-500">*</span> Photos</span>
                <div class="flex flex-wrap gap-3">
                    <div v-for="image in currentImages" :key="image.id" class="relative">
                        <img :src="image.url" alt="" class="w-24 h-24 rounded-lg object-cover border border-gray-200" />
                        <span v-if="image.is_primary" class="absolute bottom-1 left-1 text-[10px] bg-teal-600 text-white px-1.5 rounded">Main</span>
                        <button type="button" class="absolute -top-2 -right-2 bg-white border border-gray-200 rounded-full p-0.5" aria-label="Remove photo" @click="dropCurrent(image.id)"><X :size="14" /></button>
                    </div>
                    <div v-for="(src, index) in previews" :key="src" class="relative">
                        <img :src="src" alt="" class="w-24 h-24 rounded-lg object-cover border border-teal-300" />
                        <button type="button" class="absolute -top-2 -right-2 bg-white border border-gray-200 rounded-full p-0.5" aria-label="Remove photo" @click="dropNew(index)"><X :size="14" /></button>
                    </div>
                    <label class="w-24 h-24 rounded-lg border-2 border-dashed border-gray-300 flex flex-col items-center justify-center text-gray-400 hover:border-teal-500 hover:text-teal-600 cursor-pointer text-xs">
                        <ImagePlus :size="22" /> Add
                        <input type="file" accept="image/*" multiple class="hidden" @change="addImages" />
                    </label>
                </div>
                <span v-if="imageError" class="block text-red-500 text-xs mt-1">{{ imageError }}</span>
            </div>
        </div>

        <div class="space-y-5 bg-white rounded-2xl border border-gray-100 shadow-sm p-6 h-fit">
            <FormField label="Category" :error="form.errors.category_id" required>
                <select v-model="form.category_id" :class="fieldClass(form.errors.category_id)" required @change="form.sub_category_id = ''">
                    <option value="" disabled>Choose a category</option>
                    <option v-for="category in categories" :key="category.id" :value="category.id">{{ category.name }}</option>
                </select>
            </FormField>
            <FormField v-if="subCategories.length" label="Sub-category" :error="form.errors.sub_category_id">
                <select v-model="form.sub_category_id" :class="fieldClass(form.errors.sub_category_id)">
                    <option value="">None</option>
                    <option v-for="sub in subCategories" :key="sub.id" :value="sub.id">{{ sub.name }}</option>
                </select>
            </FormField>
            <FormField label="Price (৳)" :error="form.errors.base_price" required>
                <input v-model="form.base_price" type="number" min="0" step="0.01" :class="fieldClass(form.errors.base_price)" required />
            </FormField>
            <FormField label="Original price (৳)" :error="form.errors.original_price" hint="Optional. Shown crossed out when higher than the price.">
                <input v-model="form.original_price" type="number" min="0" step="0.01" :class="fieldClass(form.errors.original_price)" />
            </FormField>
            <FormField label="Stock" :error="form.errors.stock" required>
                <input v-model="form.stock" type="number" min="0" :class="fieldClass(form.errors.stock)" :disabled="product?.has_variants" required />
            </FormField>
            <FormField label="Weight (kg)" :error="form.errors.weight">
                <input v-model="form.weight" type="number" min="0" step="0.01" :class="fieldClass(form.errors.weight)" />
            </FormField>
            <button type="submit" :disabled="form.processing" class="w-full py-3 rounded-lg bg-teal-600 hover:bg-teal-700 text-white font-bold text-sm disabled:opacity-60 cursor-pointer">
                {{ product ? 'Save and send for review' : 'Submit for review' }}
            </button>
        </div>
    </form>
</template>
