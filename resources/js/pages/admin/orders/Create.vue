<script>
import AdminLayout from '@/layouts/AdminLayout.vue';
import CustomerRtoBadge from '@/components/admin/CustomerRtoBadge.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ArrowLeft, Search, Trash2, Check } from '@lucide/vue';
import axios from 'axios';

// crypto.randomUUID only exists on https pages; this also works on a local http address.
const uuid = () => '10000000-1000-4000-8000-100000000000'.replace(/[018]/g, (c) =>
  (c ^ (crypto.getRandomValues(new Uint8Array(1))[0] & (15 >> (c / 4)))).toString(16));

export default {
  layout: AdminLayout,
  components: { Head, Link, CustomerRtoBadge, ArrowLeft, Search, Trash2, Check },
  props: {
    sources: Object,
    shippingMethods: Object,
    paymentMethods: Array,
    offer: Object,
    cities: Array,
  },
  data() {
    return {
      mode: 'existing',
      customer: null,
      customerSearch: '',
      customers: null,
      productSearch: '',
      products: null,
      lines: [],
      nextLine: 1,
      form: {
        source: 'facebook',
        name: '',
        phone: '',
        email: '',
        district: '',
        city: '',
        address: '',
        notes: '',
        shipping_method: 'air',
        payment_method: this.paymentMethods[0]?.code || '',
        delivery_fee: 0,
        apply_offer: true,
        discount_type: 'fixed',
        discount_value: '',
      },
      feeEdited: false,
      key: uuid(),
      quote: null,
      quoting: false,
      errors: {},
      saving: false,
    };
  },
  computed: {
    districts() {
      return [...new Set(this.cities.map((city) => city.district))].sort();
    },
    cityOptions() {
      const inDistrict = this.cities.filter((city) => this.same(city.district, this.form.district));
      return inDistrict.length ? inDistrict : this.cities;
    },
    /** Everything the price depends on. */
    pricing() {
      return {
        customer_id: this.mode === 'existing' ? this.customer?.id ?? null : null,
        items: this.lines.map((line) => ({
          product_id: line.product.id,
          variant_id: line.variant_id || null,
          quantity: line.quantity,
          options: line.options,
        })),
        apply_offer: this.form.apply_offer,
        discount_type: this.form.discount_type,
        discount_value: this.form.discount_value === '' ? null : this.form.discount_value,
        delivery_fee: this.form.delivery_fee === '' ? null : this.form.delivery_fee,
      };
    },
    hasCustomer() {
      return this.mode === 'new' || this.customer !== null;
    },
    canSave() {
      return this.hasCustomer && this.quote !== null && !this.quoting && !this.saving;
    },
  },
  watch: {
    pricing: {
      deep: true,
      handler() {
        // The old total no longer matches what is on screen.
        this.quoting = this.lines.length > 0;
        this.quoteRequest = (this.quoteRequest || 0) + 1;
        clearTimeout(this.quoteTimer);
        this.quoteTimer = setTimeout(this.fetchQuote, 350);
      },
    },
    customerSearch() {
      clearTimeout(this.customerTimer);
      this.customerTimer = setTimeout(() => this.lookup('customers', this.customerSearch), 300);
    },
    productSearch() {
      clearTimeout(this.productTimer);
      this.productTimer = setTimeout(() => this.lookup('products', this.productSearch), 300);
    },
  },
  beforeUnmount() {
    [this.quoteTimer, this.customerTimer, this.productTimer].forEach(clearTimeout);
  },
  methods: {
    same(a, b) {
      return (a || '').trim().toLowerCase() === (b || '').trim().toLowerCase();
    },
    money(value) {
      return '৳' + Number(value).toLocaleString('en-US', { maximumFractionDigits: 2 });
    },
    async lookup(list, search) {
      if (search.trim().length < 2) {
        this[list] = null;
        return;
      }
      try {
        const { data } = await axios.get(`/admin/orders/create/${list}`, { params: { search } });
        // Typing may have moved on while this was loading.
        if (search === (list === 'customers' ? this.customerSearch : this.productSearch)) {
          this[list] = data[list];
        }
      } catch {
        this.errors = { ...this.errors, general: 'The search failed. Check your connection and try again.' };
      }
    },
    setMode(mode) {
      if (mode === this.mode) return;
      this.mode = mode;
      this.customer = null;
      this.clearErrors('name', 'phone', 'email', 'address');
      Object.assign(this.form, { name: '', phone: '', email: '', district: '', city: '', address: '' });
    },
    chooseCustomer(customer) {
      this.customer = customer;
      this.customerSearch = '';
      this.customers = null;
      this.clearErrors('name', 'phone', 'email', 'address');
      ['name', 'phone', 'district', 'city', 'address'].forEach((field) => {
        this.form[field] = customer[field] || '';
      });
      this.cityChanged();
    },
    /** A known city brings its district and usual delivery charge, unless the charge was typed in. */
    cityChanged() {
      const matches = this.cities.filter((city) => this.same(city.name, this.form.city));
      const city = matches.find((match) => this.same(match.district, this.form.district)) || (matches.length === 1 && !this.form.district ? matches[0] : null);
      if (!city) return;
      this.form.district = city.district;
      if (!this.feeEdited) this.form.delivery_fee = city.fee;
    },
    addProduct(product) {
      const options = {};
      product.options.forEach((option) => {
        options[option.id] = option.type === 'checkbox' ? [] : '';
      });
      this.lines.push({
        key: this.nextLine++,
        product,
        variant_id: product.variants.length === 1 ? product.variants[0].id : '',
        quantity: product.minimum,
        options,
      });
      this.productSearch = '';
      this.products = null;
    },
    removeLine(index) {
      this.lines.splice(index, 1);
    },
    /** Nothing left to choose, so the line can be priced. */
    isComplete(line) {
      return (!line.product.variants.length || line.variant_id)
        && line.quantity > 0
        && line.product.options.every((option) => !option.is_required || line.options[option.id].length > 0);
    },
    lineStock(line) {
      if (!line.product.variants.length) return line.product.stock;
      return line.product.variants.find((variant) => variant.id === line.variant_id)?.stock ?? null;
    },
    clearErrors(...fields) {
      this.errors = Object.fromEntries(Object.entries(this.errors).filter(([field]) => !fields.includes(field)));
    },
    lineError(index) {
      return Object.entries(this.errors).find(([field]) => field === `items.${index}` || field.startsWith(`items.${index}.`))?.[1];
    },
    readErrors(error) {
      const errors = error.response?.status === 422 ? error.response.data.errors : null;
      return errors
        ? Object.fromEntries(Object.entries(errors).map(([field, messages]) => [field, messages[0]]))
        : { general: (error.response?.status === 409 && error.response.data.message) || 'Something went wrong. Check your connection and try again.' };
    },
    async fetchQuote() {
      const request = this.quoteRequest;
      if (!this.lines.length || !this.lines.every(this.isComplete)) {
        this.quote = null;
        this.quoting = false;
        this.clearErrors(...Object.keys(this.errors).filter((field) => field.startsWith('items')));
        return;
      }
      // Pricing errors are about to be worked out again; keep the ones on the customer's details.
      const others = Object.fromEntries(Object.entries(this.errors)
        .filter(([field]) => !/^(customer_id|items|discount|delivery_fee|expected_total|general)/.test(field)));
      try {
        const { data } = await axios.post('/admin/orders/create/quote', this.pricing);
        if (request !== this.quoteRequest) return;
        this.quote = data;
        this.errors = others;
      } catch (error) {
        if (request !== this.quoteRequest) return;
        this.quote = null;
        this.errors = { ...others, ...this.readErrors(error) };
      }
      this.quoting = false;
    },
    async save() {
      if (!this.canSave) return;
      this.saving = true;
      this.errors = {};
      try {
        const { data } = await axios.post('/admin/orders', {
          ...this.form,
          ...this.pricing,
          email: this.mode === 'new' ? this.form.email || null : null,
          expected_total: this.quote.summary.final_price,
          key: this.key,
        });
        router.visit(`/admin/orders?created=${data.order_number}`);
      } catch (error) {
        const errors = this.readErrors(error);
        if (errors.expected_total) {
          // Show the new total next to the message.
          await this.fetchQuote();
        }
        this.errors = errors;
        this.saving = false;
      }
    },
  },
};
</script>

<template>
  <Head title="New order | Order Management" />

  <div class="mb-6">
    <Link href="/admin/orders" class="inline-flex items-center gap-1.5 text-sm text-gray-600 hover:text-teal-600"><ArrowLeft :size="16" /> All orders</Link>
    <h1 class="mt-2 text-2xl font-black text-gray-900 tracking-tight">New order</h1>
    <p class="text-gray-500 text-sm mt-0.5">For customers who order by Facebook, WhatsApp or phone</p>
  </div>

  <form @submit.prevent="save" @keydown.enter="$event.target.tagName === 'INPUT' && $event.preventDefault()" class="grid gap-6 lg:grid-cols-3 items-start">
    <div class="lg:col-span-2 space-y-6 min-w-0">
      <!-- Customer -->
      <section class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
          <h2 class="font-bold text-gray-800">Customer</h2>
          <div class="inline-flex rounded-lg border border-gray-200 overflow-hidden text-sm">
            <button v-for="(label, value) in { existing: 'Existing customer', new: 'New customer' }" :key="value" type="button" @click="setMode(value)"
              class="px-3 py-1.5 font-medium transition" :class="mode === value ? 'bg-teal-600 text-white' : 'bg-white text-gray-600 hover:bg-gray-50'" :aria-pressed="mode === value">{{ label }}</button>
          </div>
        </div>

        <div v-if="mode === 'existing' && !customer" class="relative">
          <label for="customer-search" class="sr-only">Find a customer</label>
          <Search :size="16" class="absolute left-3.5 top-3 text-gray-400" />
          <input id="customer-search" v-model="customerSearch" type="text" autocomplete="off" placeholder="Name, phone or email" class="field pl-10" />
          <div v-if="customers" class="mt-2 border border-gray-200 rounded-lg divide-y divide-gray-100 max-h-72 overflow-y-auto">
            <button v-for="match in customers" :key="match.id" type="button" @click="chooseCustomer(match)" class="w-full text-left px-4 py-2.5 hover:bg-teal-50 text-sm">
              <span class="font-semibold text-gray-800">{{ match.name }}</span>
              <CustomerRtoBadge :count="match.rto_count" />
              <span class="block text-xs text-gray-500">{{ [match.phone, match.email].filter(Boolean).join(' · ') || 'No phone or email' }}</span>
            </button>
            <p v-if="!customers.length" class="px-4 py-3 text-sm text-gray-500">
              No customer found. <button type="button" class="text-teal-700 font-semibold underline" @click="setMode('new')">Add a new customer</button>
            </p>
          </div>
        </div>

        <div v-if="customer" class="mb-4 flex items-center justify-between gap-3 rounded-lg bg-gray-50 border border-gray-100 px-4 py-2.5 text-sm">
          <div class="min-w-0">
            <span class="font-semibold text-gray-800">{{ customer.name }}</span>
            <CustomerRtoBadge :count="customer.rto_count" />
            <span class="block text-xs text-gray-500 truncate">{{ [customer.phone, customer.email].filter(Boolean).join(' · ') }}</span>
          </div>
          <button type="button" @click="customer = null" class="text-teal-700 font-semibold text-sm">Change</button>
        </div>

        <div v-if="hasCustomer" class="grid gap-4 sm:grid-cols-2">
          <div>
            <label for="name" class="label">Name</label>
            <input id="name" v-model="form.name" type="text" class="field" />
            <p v-if="errors.name" class="error">{{ errors.name }}</p>
          </div>
          <div>
            <label for="phone" class="label">Phone</label>
            <input id="phone" v-model="form.phone" type="tel" class="field" />
            <p v-if="errors.phone" class="error">{{ errors.phone }}</p>
          </div>
          <div v-if="mode === 'new'" class="sm:col-span-2">
            <label for="email" class="label">Email (optional)</label>
            <input id="email" v-model="form.email" type="email" class="field" />
            <p class="mt-1 text-xs text-gray-500">The customer needs this email to sign in and see the order on the website.</p>
            <p v-if="errors.email" class="error">{{ errors.email }}</p>
          </div>
          <div>
            <label for="district" class="label">District</label>
            <input id="district" v-model="form.district" type="text" list="districts" autocomplete="off" class="field" @change="cityChanged" />
            <datalist id="districts"><option v-for="district in districts" :key="district" :value="district" /></datalist>
            <p v-if="errors.district" class="error">{{ errors.district }}</p>
          </div>
          <div>
            <label for="city" class="label">City / area</label>
            <input id="city" v-model="form.city" type="text" list="cities" autocomplete="off" class="field" @change="cityChanged" />
            <datalist id="cities"><option v-for="(city, i) in cityOptions" :key="i" :value="city.name">{{ city.district }}</option></datalist>
            <p v-if="errors.city" class="error">{{ errors.city }}</p>
          </div>
          <div class="sm:col-span-2">
            <label for="address" class="label">Delivery address</label>
            <textarea id="address" v-model="form.address" rows="2" class="field h-auto py-2"></textarea>
            <p v-if="errors.address" class="error">{{ errors.address }}</p>
          </div>
        </div>
      </section>

      <!-- Products -->
      <section class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
        <h2 class="font-bold text-gray-800 mb-4">Products</h2>
        <div class="relative">
          <label for="product-search" class="sr-only">Find a product</label>
          <Search :size="16" class="absolute left-3.5 top-3 text-gray-400" />
          <input id="product-search" v-model="productSearch" type="text" autocomplete="off" placeholder="Product name, SKU or 1688 ID" class="field pl-10" />
          <div v-if="products" class="mt-2 border border-gray-200 rounded-lg divide-y divide-gray-100 max-h-80 overflow-y-auto">
            <button v-for="product in products" :key="product.id" type="button" :disabled="product.stock <= 0" @click="addProduct(product)"
              class="w-full flex items-center gap-3 text-left px-4 py-2.5 hover:bg-teal-50 text-sm disabled:opacity-50 disabled:hover:bg-white">
              <img v-if="product.image" :src="product.image" alt="" class="w-10 h-10 rounded object-cover border border-gray-100" />
              <span v-else class="w-10 h-10 rounded bg-gray-100 shrink-0"></span>
              <span class="min-w-0 flex-1">
                <span class="block font-semibold text-gray-800 truncate">{{ product.title }}</span>
                <span class="block text-xs text-gray-500">{{ money(product.price) }} · {{ product.stock > 0 ? `${product.stock} in stock` : 'Out of stock' }}<template v-if="product.variants.length"> · {{ product.variants.length }} variants</template></span>
              </span>
            </button>
            <p v-if="!products.length" class="px-4 py-3 text-sm text-gray-500">No product on sale matches.</p>
          </div>
        </div>
        <p v-if="errors.items" class="error">{{ errors.items }}</p>

        <div v-if="lines.length" class="mt-4 divide-y divide-gray-100">
          <div v-for="(line, index) in lines" :key="line.key" class="py-4 flex gap-3">
            <img v-if="line.product.image" :src="line.product.image" alt="" class="w-12 h-12 rounded object-cover border border-gray-100" />
            <span v-else class="w-12 h-12 rounded bg-gray-100 shrink-0"></span>
            <div class="flex-1 min-w-0">
              <div class="flex items-start justify-between gap-3">
                <div class="font-semibold text-sm text-gray-800">{{ line.product.title }}</div>
                <button type="button" @click="removeLine(index)" class="p-1 text-red-500 hover:bg-red-50 rounded" :aria-label="`Remove ${line.product.title}`"><Trash2 :size="16" /></button>
              </div>
              <div class="mt-2 flex flex-wrap items-end gap-3">
                <div v-if="line.product.variants.length" class="min-w-48">
                  <label :for="`variant-${line.key}`" class="label">Variant</label>
                  <select :id="`variant-${line.key}`" v-model="line.variant_id" class="field">
                    <option value="" disabled>Choose a variant</option>
                    <option v-for="variant in line.product.variants" :key="variant.id" :value="variant.id" :disabled="variant.stock <= 0">
                      {{ variant.name }} · {{ money(variant.price) }} · {{ variant.stock > 0 ? `${variant.stock} in stock` : 'out of stock' }}
                    </option>
                  </select>
                </div>
                <div v-for="option in line.product.options" :key="option.id" class="min-w-40">
                  <template v-if="option.type === 'checkbox'">
                    <span class="label">{{ option.name }}{{ option.is_required ? '' : ' (optional)' }}</span>
                    <label v-for="value in option.values" :key="value.label" class="mr-3 inline-flex items-center gap-1.5 text-sm text-gray-700">
                      <input v-model="line.options[option.id]" type="checkbox" :value="value.label" class="rounded border-gray-300 text-teal-600" /> {{ value.label }}
                    </label>
                  </template>
                  <template v-else>
                    <label :for="`option-${line.key}-${option.id}`" class="label">{{ option.name }}{{ option.is_required ? '' : ' (optional)' }}</label>
                    <input v-if="['text', 'textarea'].includes(option.type)" :id="`option-${line.key}-${option.id}`" v-model="line.options[option.id]" type="text" maxlength="255" class="field" />
                    <select v-else :id="`option-${line.key}-${option.id}`" v-model="line.options[option.id]" class="field">
                      <option value="">{{ option.is_required ? 'Choose' : 'None' }}</option>
                      <option v-for="value in option.values" :key="value.label" :value="value.label">{{ value.label }}</option>
                    </select>
                  </template>
                </div>
                <div class="w-24">
                  <label :for="`quantity-${line.key}`" class="label">Quantity</label>
                  <input :id="`quantity-${line.key}`" v-model.number="line.quantity" type="number" min="1" step="1" class="field" />
                </div>
                <div v-if="quote?.lines[index] && !quoting" class="ml-auto text-right text-sm">
                  <div class="text-xs text-gray-500">
                    <span v-if="quote.lines[index].regular_price > quote.lines[index].unit_price" class="line-through mr-1">{{ money(quote.lines[index].regular_price) }}</span>
                    {{ money(quote.lines[index].unit_price) }} each
                  </div>
                  <div class="font-bold text-gray-900">{{ money(quote.lines[index].subtotal) }}</div>
                </div>
              </div>
              <p v-if="lineError(index)" class="error">{{ lineError(index) }}</p>
              <p v-else-if="lineStock(line) !== null && line.quantity > lineStock(line)" class="error">Only {{ lineStock(line) }} in stock.</p>
              <p v-else-if="line.quantity < line.product.minimum" class="mt-1 text-xs text-amber-700">The website asks for at least {{ line.product.minimum }} of this product.</p>
            </div>
          </div>
        </div>
        <p v-else class="mt-4 text-sm text-gray-500">No products yet. Search above to add one.</p>
      </section>
    </div>

    <!-- Order details and total -->
    <section class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 space-y-4 lg:sticky lg:top-6">
      <div class="grid grid-cols-2 gap-4">
        <div>
          <label for="source" class="label">Order from</label>
          <select id="source" v-model="form.source" class="field">
            <option v-for="(label, value) in sources" :key="value" :value="value">{{ label }}</option>
          </select>
          <p v-if="errors.source" class="error">{{ errors.source }}</p>
        </div>
        <div>
          <label for="shipping_method" class="label">Shipping</label>
          <select id="shipping_method" v-model="form.shipping_method" class="field">
            <option v-for="(label, value) in shippingMethods" :key="value" :value="value">{{ label }}</option>
          </select>
          <p v-if="errors.shipping_method" class="error">{{ errors.shipping_method }}</p>
        </div>
      </div>
      <div>
        <label for="payment_method" class="label">Payment method</label>
        <select id="payment_method" v-model="form.payment_method" class="field">
          <option v-for="method in paymentMethods" :key="method.code" :value="method.code">{{ method.name }}</option>
        </select>
        <p v-if="!paymentMethods.length" class="error">No payment method is active. Turn one on under Payments → Payment methods.</p>
        <p v-if="errors.payment_method" class="error">{{ errors.payment_method }}</p>
      </div>
      <div>
        <label for="delivery_fee" class="label">Delivery charge (৳)</label>
        <input id="delivery_fee" v-model="form.delivery_fee" type="number" min="0" step="0.01" class="field" @input="feeEdited = true" />
        <p v-if="errors.delivery_fee" class="error">{{ errors.delivery_fee }}</p>
      </div>
      <div>
        <label for="discount_value" class="label">Discount</label>
        <div class="flex gap-2">
          <input id="discount_value" v-model="form.discount_value" type="number" min="0" step="0.01" placeholder="0" class="field" />
          <select v-model="form.discount_type" aria-label="Discount type" class="field w-20 shrink-0">
            <option value="fixed">৳</option>
            <option value="percent">%</option>
          </select>
        </div>
        <p v-if="errors.discount_value" class="error">{{ errors.discount_value }}</p>
      </div>
      <label v-if="offer.percent > 0" class="flex items-start gap-2 text-sm text-gray-700">
        <input v-model="form.apply_offer" type="checkbox" class="mt-0.5 rounded border-gray-300 text-teal-600" />
        <span>Apply the website's {{ offer.percent }}% offer<span class="block text-xs text-gray-500">{{ offer.title }}</span></span>
      </label>
      <div>
        <label for="notes" class="label">Note (the customer can see this)</label>
        <textarea id="notes" v-model="form.notes" rows="2" class="field h-auto py-2"></textarea>
        <p v-if="errors.notes" class="error">{{ errors.notes }}</p>
      </div>

      <div class="border-t border-gray-100 pt-4 space-y-1.5 text-sm text-gray-600 transition" :class="{ 'opacity-40': quoting }" aria-live="polite">
        <template v-if="quote">
          <div class="flex justify-between"><span>Products</span><span>{{ money(quote.summary.product_total) }}</span></div>
          <div v-if="quote.summary.offer_discount > 0" class="flex justify-between"><span>Website offer</span><span>−{{ money(quote.summary.offer_discount) }}</span></div>
          <div v-if="quote.summary.manual_discount > 0" class="flex justify-between"><span>Discount</span><span>−{{ money(quote.summary.manual_discount) }}</span></div>
          <div v-if="quote.summary.tax_total > 0" class="flex justify-between"><span>{{ quote.summary.tax_name }}{{ quote.summary.tax_included ? ' (included)' : '' }}</span><span>{{ money(quote.summary.tax_total) }}</span></div>
          <div class="flex justify-between"><span>Delivery charge</span><span>{{ money(quote.summary.delivery_fee) }}</span></div>
          <div class="flex justify-between border-t border-gray-100 pt-2 text-base font-bold text-gray-900"><span>Total</span><span>{{ money(quote.summary.final_price) }}</span></div>
          <div class="flex justify-between"><span>Advance ({{ quote.summary.advance_percent }}%)</span><span>{{ money(quote.summary.pay_now) }}</span></div>
          <div class="flex justify-between"><span>On delivery</span><span>{{ money(quote.summary.pay_on_delivery) }}</span></div>
        </template>
        <p v-else>{{ lines.length ? 'Choose the variant, options and quantity of each product to see the total.' : 'Add products to see the total.' }}</p>
      </div>

      <p v-if="errors.expected_total || errors.general || errors.customer_id" class="error">{{ errors.expected_total || errors.general || errors.customer_id }}</p>
      <p v-else-if="!hasCustomer && quote" class="text-sm text-gray-500">Choose a customer to finish the order.</p>
      <button type="submit" :disabled="!canSave" class="w-full h-11 bg-teal-600 hover:bg-teal-700 text-white font-semibold rounded-lg flex items-center justify-center gap-2 transition disabled:opacity-50">
        <Check :size="18" /> {{ saving ? 'Creating…' : 'Create order' }}
      </button>
    </section>
  </form>
</template>

<style scoped>
@reference "tailwindcss";
.field { @apply w-full h-10 px-3 rounded-lg border border-gray-200 bg-white text-sm text-gray-800 outline-none focus:border-teal-500; }
.field.pl-10 { @apply pl-10; }
textarea.field { @apply h-auto; }
.field.w-20 { @apply w-20; }
.label { @apply block text-xs font-semibold text-gray-500 mb-1; }
.error { @apply mt-1 text-xs text-red-600; }
</style>
