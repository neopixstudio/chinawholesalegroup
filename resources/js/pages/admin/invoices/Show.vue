<script>
import AdminLayout from '@/layouts/AdminLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, Printer } from '@lucide/vue';

export default {
  layout: AdminLayout,
  components: { Head, Link, ArrowLeft, Printer },
  props: {
    order: Object,
    paid: Number,
    due: Number,
    store: Object,
  },
  computed: {
    vat() {
      return Number(this.order.tax_total);
    },
    vatLabel() {
      // Orders placed before rates were stored only have the amount.
      const rate = this.order.tax_percent === null ? '' : ` (${Number(this.order.tax_percent)}%)`;
      return (this.order.tax_name || 'VAT') + rate;
    },
  },
  mounted() {
    document.body.classList.add('printing-invoice');
  },
  unmounted() {
    document.body.classList.remove('printing-invoice');
  },
  methods: {
    money(value) {
      return '৳' + Number(value).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    },
    print() {
      window.print();
    },
  },
};
</script>

<template>
  <Head :title="`Invoice INV-${order.order_number}`" />

  <div class="max-w-3xl mx-auto">
    <div class="mb-4 flex items-center justify-between print:hidden">
      <Link href="/admin/invoices" class="flex items-center gap-1.5 text-sm text-gray-600 hover:text-teal-600"><ArrowLeft :size="16" /> All invoices</Link>
      <button @click="print" class="bg-teal-600 hover:bg-teal-700 text-white px-4 py-2 rounded-lg font-medium flex items-center gap-2 transition"><Printer :size="17" /> Print</button>
    </div>

    <div id="invoice" class="bg-white rounded-xl border border-gray-100 shadow-sm p-8 text-sm text-gray-700 print:shadow-none print:border-0 print:p-0">
      <div class="flex flex-wrap justify-between gap-6 border-b border-gray-100 pb-6">
        <div>
          <div class="text-xl font-bold text-gray-900">{{ store.name }}</div>
          <div v-if="store.address" class="mt-1 text-gray-500 whitespace-pre-line">{{ store.address }}</div>
          <div v-if="store.phone" class="text-gray-500">{{ store.phone }}</div>
          <div v-if="store.email" class="text-gray-500">{{ store.email }}</div>
          <div v-if="store.legal_name && store.legal_name !== store.name" class="text-gray-500">{{ store.legal_name }}</div>
          <div v-if="store.bin || store.tin" class="text-gray-500 text-xs mt-1">
            <span v-if="store.bin">BIN: {{ store.bin }}</span><span v-if="store.bin && store.tin"> · </span><span v-if="store.tin">TIN: {{ store.tin }}</span>
          </div>
        </div>
        <div class="text-right">
          <div class="text-2xl font-bold tracking-wide text-gray-900">INVOICE</div>
          <div class="mt-1 font-mono">INV-{{ order.order_number }}</div>
          <div class="text-gray-500">{{ new Date(order.created_at).toLocaleDateString(undefined, { day: '2-digit', month: 'long', year: 'numeric' }) }}</div>
          <div class="mt-2 inline-block px-2.5 py-1 text-xs font-semibold rounded-full capitalize"
            :class="{ paid: 'bg-green-100 text-green-700', partially_paid: 'bg-amber-100 text-amber-700', unpaid: 'bg-red-100 text-red-600' }[order.payment_status]">
            {{ order.payment_status.replace('_', ' ') }}
          </div>
        </div>
      </div>

      <div class="grid sm:grid-cols-2 gap-6 py-6">
        <div>
          <div class="text-xs font-semibold uppercase tracking-wide text-gray-400 mb-1">Bill to</div>
          <div class="font-semibold text-gray-900">{{ order.customer_name }}</div>
          <div>{{ order.customer_email }}</div>
          <div v-if="order.customer_phone">{{ order.customer_phone }}</div>
          <div v-if="order.shipping_address" class="mt-1 whitespace-pre-line text-gray-500">{{ order.shipping_address }}</div>
        </div>
        <div class="sm:text-right">
          <div class="text-xs font-semibold uppercase tracking-wide text-gray-400 mb-1">Details</div>
          <div>Order: <span class="font-mono">{{ order.order_number }}</span></div>
          <div>Payment method: <span class="uppercase">{{ order.payment_method }}</span></div>
          <div>Shipping: {{ order.shipping_label }}</div>
          <div>Status: {{ order.status_label }}</div>
        </div>
      </div>

      <table class="w-full">
        <thead>
          <tr class="border-y border-gray-200 text-gray-500 text-xs uppercase tracking-wide">
            <th class="py-2.5 text-left font-semibold">Item</th>
            <th class="py-2.5 text-right font-semibold">Qty</th>
            <th class="py-2.5 text-right font-semibold">Unit price</th>
            <th class="py-2.5 text-right font-semibold">Amount</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="item in order.items" :key="item.id" class="border-b border-gray-100">
            <td class="py-3">
              <div class="font-medium text-gray-900">{{ item.product?.title ?? 'Deleted product' }}</div>
              <div v-if="item.variant" class="text-xs text-gray-400">{{ item.variant.name }}</div>
              <div v-if="item.options && item.options.length" class="text-xs text-gray-400">{{ item.options.map(o => o.name + ': ' + o.value).join(' · ') }}</div>
            </td>
            <td class="py-3 text-right tabular-nums">{{ item.quantity }}</td>
            <td class="py-3 text-right tabular-nums">{{ money(item.unit_price) }}</td>
            <td class="py-3 text-right tabular-nums font-medium">{{ money(item.subtotal) }}</td>
          </tr>
        </tbody>
      </table>

      <div class="mt-6 ml-auto w-full sm:w-72 space-y-1.5">
        <div v-if="Number(order.subtotal) > 0" class="flex justify-between"><span>Subtotal</span><span class="tabular-nums">{{ money(order.subtotal) }}</span></div>
        <div v-if="Number(order.offer_discount) > 0" class="flex justify-between"><span>Store offer</span><span class="tabular-nums">−{{ money(order.offer_discount) }}</span></div>
        <div v-if="Number(order.coupon_discount) > 0" class="flex justify-between"><span>Coupon {{ order.coupon_code }}</span><span class="tabular-nums">−{{ money(order.coupon_discount) }}</span></div>
        <div v-if="Number(order.manual_discount) > 0" class="flex justify-between"><span>Discount</span><span class="tabular-nums">−{{ money(order.manual_discount) }}</span></div>
        <div v-if="Number(order.points_discount) > 0" class="flex justify-between"><span>{{ order.points_used }} loyalty points</span><span class="tabular-nums">−{{ money(order.points_discount) }}</span></div>
        <div v-if="vat > 0 && !order.tax_included" class="flex justify-between"><span>{{ vatLabel }}</span><span class="tabular-nums">{{ money(vat) }}</span></div>
        <div v-if="Number(order.delivery_fee) > 0" class="flex justify-between"><span>Local delivery</span><span class="tabular-nums">{{ money(order.delivery_fee) }}</span></div>
        <div class="flex justify-between text-base font-bold text-gray-900 border-t border-gray-200 pt-1.5"><span>Total</span><span class="tabular-nums">{{ money(order.total_price) }}</span></div>
        <template v-if="vat > 0">
          <div v-if="order.tax_included" class="flex justify-between text-gray-500"><span>Includes {{ vatLabel }}</span><span class="tabular-nums">{{ money(vat) }}</span></div>
          <div class="flex justify-between text-gray-500"><span>Total excluding {{ order.tax_name || 'VAT' }}</span><span class="tabular-nums">{{ money(Number(order.total_price) - vat) }}</span></div>
        </template>
        <div class="flex justify-between text-gray-500"><span>Paid</span><span class="tabular-nums">{{ money(paid) }}</span></div>
        <div class="flex justify-between font-semibold border-t border-gray-200 pt-1.5" :class="due > 0 ? 'text-red-600' : 'text-gray-900'"><span>Amount due</span><span class="tabular-nums">{{ money(due) }}</span></div>
      </div>

      <p class="mt-10 text-center text-xs text-gray-400">Thank you for shopping with {{ store.name }}.</p>
    </div>
  </div>
</template>

<style>
@media print {
  /* Print only the invoice, not the admin chrome around it. */
  body.printing-invoice * { visibility: hidden; }
  body.printing-invoice #invoice, body.printing-invoice #invoice * { visibility: visible; }
  body.printing-invoice #invoice { position: absolute; inset: 0; }
}
</style>
