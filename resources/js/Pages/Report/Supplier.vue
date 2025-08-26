<template>
  <admin-layout :title="$t('x_report', { x: $t('Supplier') })">
    <div class="px-4 md:px-0">
      <!-- Download CSV Button -->
      <div class="mb-6">
        <button
          @click="downloadCsv"
          class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md shadow-sm text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500"
        >
          <svg class="h-5 w-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
          </svg>
          Download CSV Report
        </button>
      </div>

      <!-- Supplier Dropdown -->
      <div class="mb-6">
        <label for="supplier" class="block text-sm font-medium text-gray-700">Select Supplier</label>
        <select
          id="supplier"
          v-model="selectedSupplierId"
          class="mt-1 block w-full pl-3 pr-10 py-2 text-base border-gray-300 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm rounded-md"
        >
          <option value="">Select a supplier</option>
          <option v-for="supplier in suppliers?.data" :key="supplier.id" :value="supplier.id">
            {{ supplier.name }}
          </option>
        </select>
      </div>

      <!-- Checkins Table -->
      <div v-if="selectedSupplier" class="mt-6">
        <table class="min-w-full divide-y divide-gray-200">
          <thead class="bg-gray-50">
            <tr>
              <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Reference Number</th>
              <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Supplier Name</th>
              <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Debit (Approved)</th>
              <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
            </tr>
          </thead>
          <tbody class="bg-white divide-y divide-gray-200">
            <tr v-for="checkin in selectedSupplier.checkins" :key="checkin.id">
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ checkin.reference }}</td>
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ selectedSupplier.name }}</td>
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                {{ formatPrice(getCheckinTotal(checkin)) }}
              </td>
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $date(checkin.date) }}</td>
            </tr>
            <tr v-if="!selectedSupplier.checkins?.length">
              <td colspan="4" class="px-6 py-4 text-center text-sm text-gray-500">No check-ins found</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </admin-layout>
</template>

<script>
import AdminLayout from '@/Layouts/AdminLayout.vue';

export default {
  props: {
    suppliers: { type: Object, default: () => ({}) }
  },
  components: {
    AdminLayout
  },
  data() {
    return {
      selectedSupplierId: ''
    };
  },
  computed: {
    selectedSupplier() {
      const supplier = this.suppliers?.data?.find(s => s.id === this.selectedSupplierId) || null;
      console.log('Selected Supplier:', {
        id: this.selectedSupplierId,
        supplier: supplier,
        checkins: supplier?.checkins,
        checkouts: supplier?.checkouts
      });
      return supplier;
    }
  },
  methods: {
    formatPrice(price) {
      const amount = parseFloat(price || 0);
      return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD',
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
      }).format(amount);
    },
    getCheckinTotal(checkin) {
      if (!checkin.items) return 0;
      return checkin.items.reduce((total, item) => {
        return total + (item.price * item.quantity);
      }, 0);
    },
    downloadCsv() {
      if (!this.selectedSupplierId) {
        alert('Please select a supplier first');
        return;
      }
      // Download CSV with supplier ID parameter
      window.location.href = route('reports.supplier.csv', { supplier_id: this.selectedSupplierId });
    }
  }
};
</script>
