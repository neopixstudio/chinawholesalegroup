<script>
import { Head, Link } from '@inertiajs/vue3';
import { Package, ArrowLeft, Save, Plus, Trash2, Image as ImageIcon } from '@lucide/vue';
import AdminLayout from '@/layouts/AdminLayout.vue';
import RichTextEditor from '@/components/admin/resource/RichTextEditor.vue';
import axios from 'axios';
import ImageInput from '@/components/admin/media/ImageInput.vue';
import MediaPicker from '@/components/admin/media/MediaPicker.vue';

export default {
  layout: AdminLayout,
  components: {
    Head, Link, RichTextEditor, ImageInput, MediaPicker,
    Package, ArrowLeft, Save, Plus, Trash2, ImageIcon
  },
  props: {
    productId: {
      type: [Number, String],
      default: null
    },
    errors: Object
  },
  data() {
    return {
      product: null,
      categories: [],
      sellers: [],
      isLoading: true,
      galleryPicker: false,
      form: {
        title: this.product ? this.product.title : '',
        category_id: this.product ? this.product.category_id : '',
        sub_category_id: this.product ? this.product.sub_category_id : '',
        short_description: this.product ? this.product.short_description : '',
        review_note: this.product ? this.product.review_note || '' : '',
        description: this.product ? this.product.description : '',
        base_price: this.product ? this.product.base_price : '',
        original_price: this.product ? this.product.original_price : '',
        cost_price: this.product ? this.product.cost_price : '',
        weight: this.product ? this.product.weight : '',
        stock: this.product ? this.product.stock : 0,
        status: 'active',
        is_retail: this.product ? this.product.is_retail : true,
        is_wholesale: this.product ? this.product.is_wholesale : true,
        wholesale_min_qty: this.product ? this.product.wholesale_min_qty || 1 : 1,
        retail_url: this.product ? this.product.retail_url || '' : '',
        wholesale_url: this.product ? this.product.wholesale_url || '' : '',
        local_delivery_time: this.product ? this.product.local_delivery_time || '' : '',
        air_delivery_time: this.product ? this.product.air_delivery_time || '' : '',
        sea_delivery_time: this.product ? this.product.sea_delivery_time || '' : '',
        attributes: this.product && this.product.attributes 
          ? this.product.attributes.map(attr => ({
              name: attr.name,
              values: Array.isArray(attr.values) ? attr.values.join(', ') : attr.values
            }))
          : [],
        variants: this.product && this.product.variants ? [...this.product.variants] : [],
        seller_ids: [],
        brand_id: '',
        hs_code_id: '',
        spec_table_id: '',
        spec_values: {},
        tag_ids: [],
        label_ids: [],
        collection_ids: [],
        option_ids: [],
        primary_image: null,
        primary_image_alt: '',
        gallery_images: [],
        image_alts: {},
        removed_image_ids: [],
        seo: { meta_title: '', meta_description: '', meta_keywords: '', focus_keyword: '', noindex: false }
      },
      brands: [],
      hsCodes: [],
      tags: [],
      labels: [],
      collections: [],
      options: [],
      specTables: [],
      isSubmitting: false
    }
  },
  computed: {
    deliveryTimeFields() {
      return [
        { key: 'local_delivery_time', label: 'Local (from a warehouse in your country)', placeholder: 'e.g. 2 - 3 days' },
        { key: 'air_delivery_time', label: 'By air', placeholder: 'Shop-wide time' },
        { key: 'sea_delivery_time', label: 'By sea', placeholder: 'Shop-wide time' },
      ];
    },
    isEdit() {
      return !!this.productId;
    },
    existingImages() {
      return (this.product?.images || []).filter(img => !this.form.removed_image_ids.includes(img.id));
    },
    /** Photos in the order the store shows them: the thumbnail, then the rest. */
    photoOrder() {
      const thumbnail = this.form.primary_image ? ['primary'] : this.existingImages.filter(img => img.is_primary).map(img => img.id);
      return [...thumbnail, ...this.existingImages.filter(img => !img.is_primary).map(img => img.id), ...this.form.gallery_images.map(img => img.path)];
    },
    errorList() {
      return Object.values(this.errors || {});
    },
    specTable() {
      return this.specTables.find(t => t.id === this.form.spec_table_id) || null;
    },
    pickLists() {
      return [
        { key: 'tag_ids', label: 'Tags', items: this.tags },
        { key: 'label_ids', label: 'Labels', items: this.labels },
        { key: 'collection_ids', label: 'Collections', items: this.collections },
      ];
    },
    availableSubCategories() {
      if (!this.form.category_id) return [];
      const category = this.categories.find(c => c.id === this.form.category_id);
      return category && category.sub_categories ? category.sub_categories : [];
    }
  },
  mounted() {
    this.fetchData();
  },
  methods: {
    async fetchData() {
      this.isLoading = true;
      try {
        const url = this.isEdit ? `/admin/products/${this.productId}/edit` : `/admin/products/create`;
        const response = await axios.get(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        
        this.categories = response.data.categories || [];
        this.sellers = response.data.sellers || [];
        ['brands', 'hsCodes', 'tags', 'labels', 'collections', 'options', 'specTables'].forEach(key => { this[key] = response.data[key] || []; });
        
        if (this.isEdit && response.data.product) {
          this.product = response.data.product;
          // Populate form
          const p = this.product;
          this.form = {
            title: p.title || '',
            category_id: p.category_id || '',
            sub_category_id: p.sub_category_id || '',
            short_description: p.short_description || '',
            review_note: p.review_note || '',
            description: p.description || '',
            base_price: p.base_price || '',
            original_price: p.original_price || '',
            cost_price: p.cost_price || '',
            weight: p.weight || '',
            stock: p.stock || 0,
            status: p.is_active ? 'active' : p.is_draft ? 'draft' : 'inactive',
            is_retail: p.is_retail !== undefined ? p.is_retail : true,
            is_wholesale: p.is_wholesale !== undefined ? p.is_wholesale : true,
            wholesale_min_qty: p.wholesale_min_qty || 1,
            retail_url: p.retail_url || '',
            wholesale_url: p.wholesale_url || '',
            local_delivery_time: p.local_delivery_time || '',
            air_delivery_time: p.air_delivery_time || '',
            sea_delivery_time: p.sea_delivery_time || '',
            attributes: p.attributes ? p.attributes.map(attr => ({
              name: attr.name,
              values: Array.isArray(attr.values) ? attr.values.join(', ') : attr.values
            })) : [],
            variants: p.variants ? [...p.variants] : [],
            seller_ids: p.sellers ? p.sellers.map(s => s.id) : [],
            brand_id: p.brand_id || '',
            hs_code_id: p.hs_code_id || '',
            spec_table_id: p.spec_table_id || '',
            spec_values: { ...(p.spec_values || {}) },
            tag_ids: (p.tags || []).map(t => t.id),
            label_ids: (p.labels || []).map(l => l.id),
            collection_ids: (p.collections || []).map(c => c.id),
            option_ids: (p.options || []).map(o => o.id),
            primary_image: null,
            primary_image_alt: '',
            gallery_images: [],
            image_alts: Object.fromEntries((p.images || []).map(img => [img.id, img.alt_text || ''])),
            removed_image_ids: [],
            seo: {
              meta_title: p.seo?.meta_title || '',
              meta_description: p.seo?.meta_description || '',
              meta_keywords: p.seo?.meta_keywords || '',
              focus_keyword: p.seo?.focus_keyword || '',
              noindex: !!p.seo?.noindex,
            }
          };
        }
      } catch (error) {
        console.error("Failed to fetch product data:", error);
      } finally {
        this.isLoading = false;
      }
    },
    addAttribute() {
      this.form.attributes.push({ name: '', values: '' });
    },
    removeAttribute(index) {
      this.form.attributes.splice(index, 1);
    },
    generateVariants() {
      if (this.form.attributes.length === 0) {
        alert('Please add at least one attribute to generate variants.');
        return;
      }
      
      const parsedAttributes = this.form.attributes.map(attr => ({
        name: attr.name,
        values: typeof attr.values === 'string' ? attr.values.split(',').map(v => v.trim()).filter(v => v) : attr.values
      })).filter(attr => attr.name && attr.values.length > 0);

      if (parsedAttributes.length === 0) {
        alert('Please fill out the attribute names and values.');
        return;
      }

      if (this.form.variants.length > 0) {
        if (!confirm('This will overwrite all existing variants. Are you sure?')) return;
      }

      const combinations = parsedAttributes.reduce((acc, curr) => {
        if (acc.length === 0) return curr.values.map(val => [val]);
        const newAcc = [];
        acc.forEach(existing => {
          curr.values.forEach(val => {
            newAcc.push([...existing, val]);
          });
        });
        return newAcc;
      }, []);

      this.form.variants = combinations.map(combo => ({
        sku: '',
        name: combo.join(' - '),
        price: this.form.base_price || 0,
        original_price: this.form.original_price || null,
        stock: 0
      }));
    },
    addVariant() {
      this.form.variants.push({
        sku: '',
        name: '',
        price: this.form.base_price || 0,
        original_price: this.form.original_price || null,
        stock: 0
      });
    },
    removeVariant(index) {
      this.form.variants.splice(index, 1);
    },
    /** The alt text the store uses when the field is left empty (Product::imageAlt). */
    autoAlt(key) {
      const position = this.photoOrder.indexOf(key) + 1;
      return (this.form.title || 'Product name') + (position > 1 ? ` - image ${position}` : '');
    },
    removeImage(image) {
      this.form.removed_image_ids.push(image.id);
    },
    undoRemovedImages() {
      this.form.removed_image_ids = [];
    },
    // Gallery picks from the media library, kept as [{ path, url }]
    addGalleryImages(items) {
      const picked = new Set(this.form.gallery_images.map(img => img.path));
      items.filter(item => !picked.has(item.path)).forEach(item => this.form.gallery_images.push({ path: item.path, url: item.url, alt: '' }));
    },
    removeGalleryImage(index) {
      this.form.gallery_images.splice(index, 1);
    },
    submit() {
      this.isSubmitting = true;
      const options = {
        forceFormData: true,
        preserveScroll: false,
        onError: () => window.scrollTo({ top: 0, behavior: 'smooth' }),
        onFinish: () => this.isSubmitting = false
      };

      const formData = new FormData();
      // Basic fields
      Object.keys(this.form).forEach(key => {
        if (key === 'variants') {
          this.form.variants.forEach((variant, index) => {
            if (variant.id) formData.append(`variants[${index}][id]`, variant.id);
            formData.append(`variants[${index}][name]`, variant.name);
            if (variant.sku) formData.append(`variants[${index}][sku]`, variant.sku);
            formData.append(`variants[${index}][price]`, variant.price);
            if (variant.original_price) formData.append(`variants[${index}][original_price]`, variant.original_price);
            formData.append(`variants[${index}][stock]`, variant.stock);
            if (variant.cost_price !== null && variant.cost_price !== undefined && variant.cost_price !== '') formData.append(`variants[${index}][cost_price]`, variant.cost_price);
          });
        } else if (key === 'attributes') {
          // Format attributes for JSON storage
          const parsedAttributes = this.form.attributes.map(attr => ({
            name: attr.name,
            values: typeof attr.values === 'string' ? attr.values.split(',').map(v => v.trim()).filter(v => v) : attr.values
          })).filter(attr => attr.name && attr.values.length > 0);
          
          parsedAttributes.forEach((attr, index) => {
            formData.append(`attributes[${index}][name]`, attr.name);
            attr.values.forEach((val, vIndex) => {
              formData.append(`attributes[${index}][values][${vIndex}]`, val);
            });
          });
        } else if (key === 'primary_image') {
          if (this.form.primary_image) {
            formData.append('primary_image', this.form.primary_image);
          }
        } else if (key === 'gallery_images') {
          this.form.gallery_images.forEach((img, index) => {
            formData.append(`gallery_images[${index}]`, img.path);
            formData.append(`gallery_image_alts[${index}]`, img.alt || '');
          });
        } else if (['seller_ids', 'tag_ids', 'label_ids', 'collection_ids', 'option_ids', 'removed_image_ids'].includes(key)) {
          this.form[key].forEach((id, index) => {
            formData.append(`${key}[${index}]`, id);
          });
        } else if (key === 'seo') {
          Object.entries(this.form.seo).forEach(([k, v]) => {
            formData.append(`seo[${k}]`, typeof v === 'boolean' ? (v ? '1' : '0') : (v ?? ''));
          });
        } else if (key === 'image_alts') {
          Object.entries(this.form.image_alts).forEach(([id, alt]) => formData.append(`image_alts[${id}]`, alt));
        } else if (key === 'spec_values') {
          Object.entries(this.form.spec_values).forEach(([id, value]) => {
            if (Array.isArray(value)) value.forEach(v => formData.append(`spec_values[${id}][]`, v));
            else if (value !== null && value !== '') formData.append(`spec_values[${id}]`, value);
          });
        } else if (key === 'retail_url' || key === 'wholesale_url') {
          // A buy link only counts while the product is on that website.
          const onChannel = key === 'retail_url' ? this.form.is_retail : this.form.is_wholesale;
          formData.append(key, onChannel ? (this.form[key] || '').trim() : '');
        } else if (typeof this.form[key] === 'boolean') {
          formData.append(key, this.form[key] ? '1' : '0');
        } else {
          formData.append(key, this.form[key] === null ? '' : this.form[key]);
        }
      });

      if (this.isEdit) {
        formData.append('_method', 'PUT');
        this.$inertia.post(`/admin/products/${this.product.slug}`, formData, options);
      } else {
        this.$inertia.post('/admin/products', formData, options);
      }
    }
  },
  watch: {
    'form.category_id'(value, old) {
      // Clear subcategory if the main category changes (not when the form first loads)
      if (old !== '' && old !== undefined) this.form.sub_category_id = '';
    },
    specTable(table) {
      // Checkbox attributes hold a list; start new attributes from their defaults.
      (table?.groups || []).flatMap(g => g.attributes).forEach(attr => {
        if (this.form.spec_values[attr.id] !== undefined) return;
        this.form.spec_values[attr.id] = attr.type === 'checkbox' ? [] : (attr.default_value || '');
      });
    }
  }
}
</script>

<template>
  <div>
    <Head :title="isEdit ? 'Edit Product' : 'Create Product'" />
    
    <div class="flex justify-between items-center mb-6">
      <div class="flex items-center gap-3">
        <Link 
          href="/admin/products" 
          class="p-2 rounded-lg hover:bg-gray-200 text-gray-500 transition"
        >
          <ArrowLeft :size="20" />
        </Link>
        <h1 class="text-2xl font-bold text-gray-800 flex items-center gap-2">
          <Package class="text-teal-600" />
          {{ isEdit ? 'Edit Product' : 'Create Product' }}
        </h1>
      </div>
    </div>

    <!-- Loading Skeleton -->
    <div v-if="isLoading" class="grid grid-cols-1 lg:grid-cols-3 gap-6 animate-pulse">
      <div class="lg:col-span-2 space-y-6">
        <div class="bg-white p-6 rounded-xl border border-gray-100 h-64"></div>
        <div class="bg-white p-6 rounded-xl border border-gray-100 h-48"></div>
        <div class="bg-white p-6 rounded-xl border border-gray-100 h-96"></div>
      </div>
      <div class="space-y-6">
        <div class="bg-white p-6 rounded-xl border border-gray-100 h-64"></div>
        <div class="bg-white p-6 rounded-xl border border-gray-100 h-48"></div>
      </div>
    </div>

    <div v-if="!isLoading && errorList.length" class="mb-6 bg-red-50 border border-red-200 text-red-700 rounded-xl p-4 text-sm">
      <p class="font-bold mb-1">The product was not saved. Please fix:</p>
      <ul class="list-disc pl-5 space-y-0.5">
        <li v-for="(message, i) in errorList" :key="i">{{ message }}</li>
      </ul>
    </div>

    <form v-else-if="!isLoading" @submit.prevent="submit" class="grid grid-cols-1 lg:grid-cols-3 gap-6">
      
      <!-- Main Content Column -->
      <div class="lg:col-span-2 flex flex-col gap-6">
        
        <!-- Basic Info -->
        <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
          <h2 class="text-lg font-bold text-gray-800 mb-4 border-b border-gray-100 pb-2">Basic Information</h2>
          
          <div class="space-y-4">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Product Title <span class="text-red-500">*</span></label>
              <input v-model="form.title" type="text" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-1 focus:ring-teal-500">
              <p v-if="errors.title" class="text-red-500 text-xs mt-1">{{ errors.title }}</p>
            </div>
            
            <div>
              <div class="flex items-center justify-between mb-1">
                <label class="block text-sm font-medium text-gray-700">Short Description</label>
                <span class="text-xs" :class="(form.short_description || '').length > 1000 ? 'text-red-500' : 'text-gray-400'">{{ (form.short_description || '').length }} / 1000</span>
              </div>
              <textarea v-model="form.short_description" rows="3" maxlength="1000" placeholder="A sentence or two shown next to the price." class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-1 focus:ring-teal-500"></textarea>
              <p v-if="errors.short_description" class="text-red-500 text-xs mt-1">{{ errors.short_description }}</p>
            </div>

            <div v-if="product && product.review_status" class="rounded-md border border-amber-200 bg-amber-50 p-3">
              <label class="block text-sm font-medium text-amber-900 mb-1">Note to the seller ({{ product.review_status === 'pending' ? 'waiting for review' : product.review_status }})</label>
              <textarea v-model="form.review_note" rows="2" maxlength="1000" placeholder="Shown to the seller, e.g. why the product was rejected." class="w-full px-3 py-2 border border-amber-200 rounded-md bg-white focus:outline-none focus:ring-1 focus:ring-teal-500"></textarea>
              <p class="text-xs text-amber-800 mt-1">Approve or reject it under Marketplace → Product reviews.</p>
              <p v-if="errors.review_note" class="text-red-500 text-xs mt-1">{{ errors.review_note }}</p>
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Long Description</label>
              <RichTextEditor v-model="form.description" />
              <p class="text-xs text-gray-400 mt-1">Shown in the Description tab on the product page.</p>
              <p v-if="errors.description" class="text-red-500 text-xs mt-1">{{ errors.description }}</p>
            </div>
          </div>
        </div>
        
        <!-- Media (Images) -->
        <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
          <h2 class="text-lg font-bold text-gray-800 mb-4 border-b border-gray-100 pb-2">Media</h2>
          
          <p class="-mt-1 mb-4 text-xs text-gray-500">Alt text describes a photo to search engines and screen readers. Leave it empty to use the text shown in grey, made from the product title.</p>
          <div class="space-y-6">
            <div v-if="isEdit && (product?.images || []).length">
              <label class="block text-sm font-medium text-gray-700 mb-2">Current photos</label>
              <div class="grid sm:grid-cols-2 gap-3">
                <div v-for="image in existingImages" :key="image.id" class="flex items-start gap-3">
                  <div class="relative w-24 shrink-0 aspect-square rounded-lg border border-gray-200 overflow-hidden bg-gray-50">
                    <img :src="image.image_url" alt="" class="w-full h-full object-cover">
                    <span v-if="image.is_primary" class="absolute bottom-1 left-1 text-[10px] font-bold bg-teal-600 text-white px-1.5 py-0.5 rounded">Thumbnail</span>
                    <button type="button" @click="removeImage(image)" title="Remove photo" class="absolute top-1 right-1 p-1 rounded-full bg-white/90 text-red-500 hover:text-red-700 shadow-sm">
                      <Trash2 :size="14" />
                    </button>
                  </div>
                  <div class="flex-1 min-w-0">
                    <label :for="`alt-${image.id}`" class="block text-xs font-medium text-gray-600 mb-1">Alt text</label>
                    <textarea :id="`alt-${image.id}`" v-model="form.image_alts[image.id]" rows="2" maxlength="255" :placeholder="autoAlt(image.id)" class="w-full border border-gray-300 rounded-lg px-3 py-1.5 text-sm outline-none focus:border-teal-500"></textarea>
                    <p v-if="errors[`image_alts.${image.id}`]" class="text-red-500 text-xs">{{ errors[`image_alts.${image.id}`] }}</p>
                  </div>
                </div>
              </div>
              <p v-if="form.removed_image_ids.length" class="text-xs text-amber-600 mt-2">
                {{ form.removed_image_ids.length }} photo(s) will be deleted when you save.
                <button type="button" @click="undoRemovedImages" class="underline ml-1">Undo</button>
              </p>
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">{{ isEdit ? 'Replace Primary Image (Thumbnail)' : 'Primary Image (Thumbnail)' }}</label>
              <ImageInput v-model="form.primary_image" title="Choose the product thumbnail" />
              <div v-if="form.primary_image" class="mt-3">
                <label for="primary-alt" class="block text-xs font-medium text-gray-600 mb-1">Alt text</label>
                <input id="primary-alt" v-model="form.primary_image_alt" type="text" maxlength="255" :placeholder="autoAlt('primary')" class="w-full border border-gray-300 rounded-lg px-3 py-1.5 text-sm outline-none focus:border-teal-500" />
                <p v-if="errors.primary_image_alt" class="text-red-500 text-xs">{{ errors.primary_image_alt }}</p>
              </div>
              <p v-if="errors.primary_image" class="text-red-500 text-xs mt-1">{{ errors.primary_image }}</p>
            </div>
            
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">{{ isEdit ? 'Add Gallery Images' : 'Gallery Images (Multiple)' }}</label>
              <div class="grid sm:grid-cols-2 gap-3">
                <div v-for="(image, index) in form.gallery_images" :key="image.path" class="flex items-start gap-3">
                  <div class="relative w-24 shrink-0 aspect-square rounded-lg border border-gray-200 overflow-hidden bg-gray-50">
                    <img :src="image.url" alt="" class="w-full h-full object-cover">
                    <button type="button" @click="removeGalleryImage(index)" title="Remove" class="absolute top-1 right-1 p-1 rounded-full bg-white/90 text-red-500 hover:text-red-700 shadow-sm">
                      <Trash2 :size="14" />
                    </button>
                  </div>
                  <div class="flex-1 min-w-0">
                    <label :for="`gallery-alt-${index}`" class="block text-xs font-medium text-gray-600 mb-1">Alt text</label>
                    <textarea :id="`gallery-alt-${index}`" v-model="image.alt" rows="2" maxlength="255" :placeholder="autoAlt(image.path)" class="w-full border border-gray-300 rounded-lg px-3 py-1.5 text-sm outline-none focus:border-teal-500"></textarea>
                    <p v-if="errors[`gallery_image_alts.${index}`]" class="text-red-500 text-xs">{{ errors[`gallery_image_alts.${index}`] }}</p>
                  </div>
                </div>
                <button type="button" @click="galleryPicker = true" class="w-24 aspect-square rounded-lg border border-dashed border-gray-300 hover:border-teal-400 bg-gray-50 flex flex-col items-center justify-center gap-1 text-gray-500 hover:text-teal-600 transition">
                  <Plus :size="20" />
                  <span class="text-xs font-medium">Add images</span>
                </button>
              </div>
              <p class="text-gray-400 text-xs mt-1">Pick from the media library or upload new photos (up to 10 MB each, compressed automatically).</p>
              <p v-if="errors.gallery_images" class="text-red-500 text-xs mt-1">{{ errors.gallery_images }}</p>
              <MediaPicker v-model:open="galleryPicker" multiple title="Add gallery images" @select="addGalleryImages" />
            </div>
          </div>
        </div>
        
        <!-- Attributes & Variants Generator -->
        <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
          <div class="flex justify-between items-center mb-4 border-b border-gray-100 pb-2">
            <h2 class="text-lg font-bold text-gray-800">Advanced Variant Generator</h2>
          </div>
          
          <!-- Attributes builder -->
          <div class="mb-6 bg-gray-50 p-4 rounded-lg border border-gray-200">
            <div class="flex justify-between items-center mb-3">
              <h3 class="text-sm font-bold text-gray-700">1. Define Attributes</h3>
              <button type="button" @click="addAttribute" class="flex items-center gap-1 text-xs text-teal-600 hover:text-teal-700 font-medium bg-teal-50 px-2 py-1 rounded border border-teal-100 transition">
                <Plus :size="14" /> Add Attribute
              </button>
            </div>
            
            <div v-if="form.attributes.length === 0" class="text-xs text-gray-500 mb-2 italic">
              No attributes defined. You can add attributes like "Color" or "Size" to auto-generate combinations.
            </div>
            
            <div class="space-y-3 mb-4">
              <div v-for="(attr, index) in form.attributes" :key="index" class="flex items-start gap-3">
                <div class="w-1/3">
                  <input v-model="attr.name" type="text" placeholder="e.g. Color" class="w-full px-2 py-1.5 text-sm border border-gray-300 rounded focus:outline-none focus:border-teal-500">
                </div>
                <div class="flex-1">
                  <input v-model="attr.values" type="text" placeholder="Values separated by comma (e.g. Red, Blue, Green)" class="w-full px-2 py-1.5 text-sm border border-gray-300 rounded focus:outline-none focus:border-teal-500">
                </div>
                <button type="button" @click="removeAttribute(index)" class="mt-1.5 text-red-400 hover:text-red-600">
                  <Trash2 :size="16" />
                </button>
              </div>
            </div>
            
            <button type="button" @click="generateVariants" :disabled="form.attributes.length === 0" class="w-full bg-gray-800 text-white text-sm font-medium py-2 rounded shadow-sm hover:bg-gray-700 disabled:opacity-50 transition">
              2. Generate Variant Combinations
            </button>
          </div>
          
          <div class="flex justify-between items-center mb-3 mt-8">
            <h3 class="text-sm font-bold text-gray-700">3. Pricing & Stock</h3>
            <button type="button" @click="addVariant" class="text-xs text-blue-600 hover:underline">
              + Manually add row
            </button>
          </div>

          <div v-if="form.variants.length === 0" class="text-center py-6 text-gray-400 text-sm border-2 border-dashed border-gray-200 rounded-lg">
            No variants generated yet. Product will use the base price and stock.
          </div>
          
          <div class="space-y-3">
            <div v-for="(variant, index) in form.variants" :key="'var-'+index" class="p-3 border border-gray-200 rounded-lg bg-white relative shadow-sm group">
              <button type="button" @click="removeVariant(index)" class="absolute top-2 right-2 text-red-400 opacity-0 group-hover:opacity-100 hover:text-red-600 p-1 transition bg-white rounded-full shadow-sm">
                <Trash2 :size="14" />
              </button>
              
              <div class="grid grid-cols-1 md:grid-cols-6 gap-3 pr-6">
                <div class="md:col-span-2">
                  <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Variant Name</label>
                  <input v-model="variant.name" type="text" required class="w-full px-2 py-1.5 text-sm border border-gray-300 rounded focus:outline-none focus:border-teal-500 font-medium">
                </div>
                <div>
                  <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">SKU</label>
                  <input v-model="variant.sku" type="text" placeholder="Optional" class="w-full px-2 py-1.5 text-sm border border-gray-300 rounded focus:outline-none focus:border-teal-500">
                </div>
                <div>
                  <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Price (৳)</label>
                  <input v-model="variant.price" type="number" step="0.01" required class="w-full px-2 py-1.5 text-sm border border-gray-300 rounded focus:outline-none focus:border-teal-500 font-medium text-teal-700">
                </div>
                <div>
                  <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Cost (৳)</label>
                  <input v-model="variant.cost_price" type="number" step="0.01" min="0" placeholder="Product cost" class="w-full px-2 py-1.5 text-sm border border-gray-300 rounded focus:outline-none focus:border-teal-500">
                </div>
                <div>
                  <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Stock</label>
                  <input v-model="variant.stock" type="number" required class="w-full px-2 py-1.5 text-sm border border-gray-300 rounded focus:outline-none focus:border-teal-500">
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Specification sheet -->
        <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
          <h2 class="text-lg font-bold text-gray-800 mb-4 border-b border-gray-100 pb-2">Specifications</h2>
          <label class="block text-sm font-medium text-gray-700 mb-1">Specification table</label>
          <select v-model="form.spec_table_id" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:border-teal-500">
            <option value="">None</option>
            <option v-for="table in specTables" :key="table.id" :value="table.id">{{ table.name }}</option>
          </select>
          <p v-if="!specTables.length" class="text-gray-400 text-xs mt-1">Create tables under Product Specification → Tables.</p>

          <div v-for="group in specTable?.groups || []" :key="group.name" class="mt-5">
            <h3 class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">{{ group.name }}</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
              <div v-for="attr in group.attributes" :key="attr.id" :class="{ 'md:col-span-2': attr.type === 'textarea' }">
                <label class="block text-sm text-gray-700 mb-1">{{ attr.name }}</label>
                <textarea v-if="attr.type === 'textarea'" v-model="form.spec_values[attr.id]" rows="2" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-md focus:outline-none focus:border-teal-500"></textarea>
                <select v-else-if="attr.type === 'select' || attr.type === 'radio'" v-model="form.spec_values[attr.id]" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-md focus:outline-none focus:border-teal-500">
                  <option value="">—</option>
                  <option v-for="opt in attr.options || []" :key="opt.value" :value="opt.value">{{ opt.value }}</option>
                </select>
                <div v-else-if="attr.type === 'checkbox'" class="flex flex-wrap gap-3 py-1">
                  <label v-for="opt in attr.options || []" :key="opt.value" class="flex items-center gap-1.5 text-sm text-gray-700">
                    <input type="checkbox" :value="opt.value" v-model="form.spec_values[attr.id]" class="rounded border-gray-300 text-teal-600"> {{ opt.value }}
                  </label>
                </div>
                <input v-else v-model="form.spec_values[attr.id]" type="text" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-md focus:outline-none focus:border-teal-500">
              </div>
            </div>
          </div>
        </div>

        <!-- Search engine (SEO) -->
        <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
          <h2 class="text-lg font-bold text-gray-800 mb-1 border-b border-gray-100 pb-2">Search engine (SEO)</h2>
          <p class="text-xs text-gray-500 mb-4">Optional. Leave empty to use the automatic templates from SEO settings. More options (social image, canonical) in SEO → SEO manager.</p>

          <div class="border border-gray-200 rounded-lg p-3 mb-4 bg-gray-50/50">
            <div class="text-[18px] leading-6 text-[#1a0dab] line-clamp-1">{{ form.seo.meta_title || form.title || 'Product title' }}</div>
            <div class="text-sm text-[#4d5156] mt-1 line-clamp-2">{{ form.seo.meta_description || 'An automatic description will be generated from the product.' }}</div>
          </div>

          <div class="space-y-4">
            <div>
              <div class="flex justify-between mb-1">
                <label class="text-sm font-medium text-gray-700">SEO title</label>
                <span class="text-xs" :class="form.seo.meta_title.length > 60 ? 'text-amber-600' : 'text-gray-400'">{{ form.seo.meta_title.length }} / 60</span>
              </div>
              <input v-model="form.seo.meta_title" type="text" :placeholder="form.title" maxlength="255" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:border-teal-500" />
            </div>
            <div>
              <div class="flex justify-between mb-1">
                <label class="text-sm font-medium text-gray-700">Meta description</label>
                <span class="text-xs" :class="form.seo.meta_description.length > 160 ? 'text-amber-600' : 'text-gray-400'">{{ form.seo.meta_description.length }} / 160</span>
              </div>
              <textarea v-model="form.seo.meta_description" rows="3" maxlength="500" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:border-teal-500"></textarea>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Focus keyword</label>
                <input v-model="form.seo.focus_keyword" type="text" placeholder="e.g. smart watch price in bd" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:border-teal-500" />
              </div>
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Meta keywords</label>
                <input v-model="form.seo.meta_keywords" type="text" placeholder="comma, separated" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:border-teal-500" />
              </div>
            </div>
            <label class="flex items-center gap-2 text-sm text-gray-700">
              <input type="checkbox" v-model="form.seo.noindex" class="rounded border-gray-300 text-teal-600" />
              Hide this product from search engines (noindex)
            </label>
          </div>
        </div>
        
      </div>
      
      <!-- Right Sidebar Column -->
      <div class="flex flex-col gap-6">
        
        <!-- Organization / Categorization -->
        <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
          <h2 class="text-lg font-bold text-gray-800 mb-4 border-b border-gray-100 pb-2">Organization</h2>
          
          <div class="space-y-4">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
              <select v-model="form.status" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:border-teal-500">
                <option value="active">Active (Visible)</option>
                <option value="inactive">Inactive (Hidden)</option>
                <option value="draft">Draft (Hidden, not ready yet)</option>
              </select>
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Show on</label>
              <div class="rounded-md border border-gray-200 bg-gray-50/50 p-3 space-y-2">
                <label class="flex items-center gap-2 text-sm text-gray-700 cursor-pointer">
                  <input type="checkbox" v-model="form.is_retail" class="rounded border-gray-300 text-teal-600 focus:ring-teal-500">
                  Retail website
                </label>
                <label class="flex items-center gap-2 text-sm text-gray-700 cursor-pointer">
                  <input type="checkbox" v-model="form.is_wholesale" class="rounded border-gray-300 text-teal-600 focus:ring-teal-500">
                  Wholesale website
                </label>
              </div>
              <p v-if="errors.is_retail" class="text-red-500 text-xs mt-1">{{ errors.is_retail }}</p>
            </div>

            <div v-if="form.is_wholesale">
              <label class="block text-sm font-medium text-gray-700 mb-1">Wholesale minimum quantity</label>
              <input v-model="form.wholesale_min_qty" type="number" min="1" step="1" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:border-teal-500">
              <p class="text-xs text-gray-500 mt-1">The smallest quantity a wholesale customer can order. Leave 1 for the shop-wide minimum.</p>
              <p v-if="errors.wholesale_min_qty" class="text-red-500 text-xs mt-1">{{ errors.wholesale_min_qty }}</p>
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">"Buy retail" link</label>
              <input v-model="form.retail_url" type="url" placeholder="https://" :disabled="!form.is_retail" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:border-teal-500 disabled:bg-gray-100 disabled:text-gray-400 disabled:cursor-not-allowed">
              <p v-if="form.is_retail" class="text-xs text-gray-500 mt-1">The wholesale product page shows a "Buy retail" button that opens this link. Leave empty to hide the button.</p>
              <p v-else class="text-xs text-amber-600 mt-1">This product isn't on the retail website. Tick "Retail website" above to add this link.</p>
              <p v-if="errors.retail_url" class="text-red-500 text-xs mt-1">{{ errors.retail_url }}</p>
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">"Buy in wholesale" link</label>
              <input v-model="form.wholesale_url" type="url" placeholder="https://" :disabled="!form.is_wholesale" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:border-teal-500 disabled:bg-gray-100 disabled:text-gray-400 disabled:cursor-not-allowed">
              <p v-if="form.is_wholesale" class="text-xs text-gray-500 mt-1">The retail product page shows a "Buy in wholesale" button that opens this link. Leave empty to hide the button.</p>
              <p v-else class="text-xs text-amber-600 mt-1">This product isn't on the wholesale website. Tick "Wholesale website" above to add this link.</p>
              <p v-if="errors.wholesale_url" class="text-red-500 text-xs mt-1">{{ errors.wholesale_url }}</p>
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Delivery time</label>
              <div class="rounded-md border border-gray-200 bg-gray-50/50 p-3 space-y-2">
                <div v-for="d in deliveryTimeFields" :key="d.key">
                  <label class="block text-xs text-gray-600 mb-0.5">{{ d.label }}</label>
                  <input v-model="form[d.key]" type="text" maxlength="100" :placeholder="d.placeholder" class="w-full px-3 py-1.5 text-sm border border-gray-300 rounded-md focus:outline-none focus:border-teal-500 bg-white">
                  <p v-if="errors[d.key]" class="text-red-500 text-xs mt-1">{{ errors[d.key] }}</p>
                </div>
              </div>
              <p class="text-xs text-gray-500 mt-1">Local is shown when the product is in stock in a warehouse in your country; there's no air/sea choice then. Otherwise the customer picks air or sea. Leave air or sea empty to use the shop-wide time.</p>
            </div>
            
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Category <span class="text-red-500">*</span></label>
              <select v-model="form.category_id" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:border-teal-500">
                <option value="" disabled>Select Category</option>
                <option v-for="cat in categories" :key="cat.id" :value="cat.id">{{ cat.name }}</option>
              </select>
              <p v-if="errors.category_id" class="text-red-500 text-xs mt-1">{{ errors.category_id }}</p>
            </div>
            
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Subcategory</label>
              <select v-model="form.sub_category_id" :disabled="!availableSubCategories.length" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:border-teal-500 disabled:bg-gray-100 disabled:text-gray-400">
                <option value="">Select Subcategory (Optional)</option>
                <option v-for="sub in availableSubCategories" :key="sub.id" :value="sub.id">{{ sub.name }}</option>
              </select>
              <p v-if="errors.sub_category_id" class="text-red-500 text-xs mt-1">{{ errors.sub_category_id }}</p>
            </div>
            
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1 font-semibold">Assign Sellers</label>
              <div class="border border-gray-200 rounded-md p-3 max-h-40 overflow-y-auto space-y-2 bg-gray-50/50">
                <div v-for="seller in sellers" :key="seller.id" class="flex items-center gap-2">
                  <input 
                    type="checkbox" 
                    :id="'seller-' + seller.id" 
                    :value="seller.id" 
                    v-model="form.seller_ids" 
                    class="rounded border-gray-300 text-teal-600 focus:ring-teal-500"
                  />
                  <label :for="'seller-' + seller.id" class="text-xs text-gray-700 font-bold cursor-pointer">
                    {{ seller.store_name }}
                  </label>
                </div>
                <div v-if="sellers.length === 0" class="text-xs text-gray-400 italic">
                  No sellers registered yet.
                </div>
              </div>
              <p v-if="errors.seller_ids" class="text-red-500 text-xs mt-1">{{ errors.seller_ids }}</p>
            </div>
          </div>
        </div>
        
        <!-- Catalog -->
        <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
          <h2 class="text-lg font-bold text-gray-800 mb-4 border-b border-gray-100 pb-2">Catalog</h2>
          <div class="space-y-4">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Brand</label>
              <select v-model="form.brand_id" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:border-teal-500">
                <option value="">No brand</option>
                <option v-for="brand in brands" :key="brand.id" :value="brand.id">{{ brand.name }}</option>
              </select>
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">HS code</label>
              <select v-model="form.hs_code_id" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:border-teal-500">
                <option value="">Not classified</option>
                <option v-for="hs in hsCodes" :key="hs.id" :value="hs.id">{{ hs.code }} — {{ hs.description }}</option>
              </select>
              <p class="text-gray-400 text-xs mt-1">Customs tariff code. Bills of Entry use its duty rates.</p>
            </div>
            <div v-for="list in pickLists" :key="list.key">
              <label class="block text-sm font-medium text-gray-700 mb-1">{{ list.label }}</label>
              <div class="border border-gray-200 rounded-md p-3 max-h-32 overflow-y-auto space-y-1.5 bg-gray-50/50">
                <label v-for="item in list.items" :key="item.id" class="flex items-center gap-2 text-xs text-gray-700 font-bold cursor-pointer">
                  <input type="checkbox" :value="item.id" v-model="form[list.key]" class="rounded border-gray-300 text-teal-600 focus:ring-teal-500"> {{ item.name }}
                </label>
                <p v-if="!list.items.length" class="text-xs text-gray-400 italic">None created yet.</p>
              </div>
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Customer options</label>
              <div class="border border-gray-200 rounded-md p-3 max-h-32 overflow-y-auto space-y-1.5 bg-gray-50/50">
                <label v-for="option in options" :key="option.id" class="flex items-center gap-2 text-xs text-gray-700 font-bold cursor-pointer">
                  <input type="checkbox" :value="option.id" v-model="form.option_ids" class="rounded border-gray-300 text-teal-600 focus:ring-teal-500">
                  {{ option.name }}<span v-if="option.is_required" class="text-red-500">*</span>
                </label>
                <p v-if="!options.length" class="text-xs text-gray-400 italic">Create options under Catalog → Product Options.</p>
              </div>
              <p class="text-gray-400 text-xs mt-1">Extra choices shoppers pick on the product page, such as gift wrap.</p>
            </div>
          </div>
        </div>

        <!-- Default Pricing & Inventory -->
        <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
          <h2 class="text-lg font-bold text-gray-800 mb-4 border-b border-gray-100 pb-2">Pricing & Inventory</h2>
          
          <div class="space-y-4">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Base Price <span class="text-red-500">*</span></label>
              <div class="relative">
                <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-500">৳</span>
                <input v-model="form.base_price" type="number" step="0.01" required class="w-full pl-8 pr-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:border-teal-500">
              </div>
              <p v-if="errors.base_price" class="text-red-500 text-xs mt-1">{{ errors.base_price }}</p>
            </div>
            
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Original Price (Strikethrough)</label>
              <div class="relative">
                <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-500">৳</span>
                <input v-model="form.original_price" type="number" step="0.01" class="w-full pl-8 pr-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:border-teal-500">
              </div>
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Cost Price</label>
              <div class="relative">
                <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-500">৳</span>
                <input v-model="form.cost_price" type="number" step="0.01" min="0" class="w-full pl-8 pr-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:border-teal-500">
              </div>
              <p class="text-gray-400 text-xs mt-1">What one unit costs you, used to calculate profit. Purchase orders update it automatically. If you leave it empty, sales show no cost until you add it.</p>
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Approximate Weight (kg)</label>
              <input v-model="form.weight" type="number" step="0.001" min="0" placeholder="e.g. 0.15" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:border-teal-500">
              <p class="text-gray-400 text-xs mt-1">Shown on the product page to estimate shipping.</p>
            </div>
            
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Base Stock <span class="text-red-500">*</span></label>
              <input v-model="form.stock" type="number" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:border-teal-500">
              <p v-if="errors.stock" class="text-red-500 text-xs mt-1">{{ errors.stock }}</p>
              <p class="text-gray-400 text-xs mt-1">Total across warehouses. Changing it records an adjustment in the default warehouse.</p>
            </div>
          </div>
        </div>
        
        <!-- Actions -->
        <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 flex flex-col gap-3">
          <button 
            type="submit" 
            :disabled="isSubmitting"
            class="w-full bg-teal-600 hover:bg-teal-700 disabled:opacity-50 text-white py-3 rounded-lg font-bold flex items-center justify-center gap-2 transition"
          >
            <Save :size="18" />
            {{ isSubmitting ? 'Saving...' : (isEdit ? 'Update Product' : 'Save Product') }}
          </button>
          
          <Link 
            href="/admin/products" 
            class="w-full bg-gray-100 hover:bg-gray-200 text-gray-700 py-3 rounded-lg font-bold flex items-center justify-center transition"
          >
            Cancel
          </Link>
        </div>
        
      </div>
    </form>
  </div>
</template>
