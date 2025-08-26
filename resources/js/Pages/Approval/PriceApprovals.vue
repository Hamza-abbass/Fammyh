<template>
  <admin-layout :title="$t('Price Approvals')">
    <div class="px-4 md:px-0">
             <tec-section-title class="-mx-4 md:mx-0 mb-6">
         <template #title>{{ $t('Price Approvals') }}</template>
         <template #description>{{ $t('Review and approve price changes for checkin items') }}</template>
       </tec-section-title>

       <!-- Success/Error Messages -->
       <div v-if="message" class="mb-6">
         <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative" role="alert">
           <span class="block sm:inline">{{ message }}</span>
         </div>
       </div>
       
       <div v-if="errors && Object.keys(errors).length > 0" class="mb-6">
         <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative" role="alert">
           <span class="block sm:inline">{{ Object.values(errors)[0] }}</span>
         </div>
       </div>

                           <div class="bg-white -mx-4 md:mx-0 md:rounded-md shadow-sm overflow-x-auto">
         
         <table class="w-full whitespace-nowrap">
          <thead>
            <tr class="text-left font-bold">
              <th class="px-6 pt-6 pb-4">{{ $t('Checkin') }}</th>
              <th class="px-6 pt-6 pb-4">{{ $t('Item') }}</th>
              <th class="px-6 pt-6 pb-4">{{ $t('Price Change') }}</th>
              <th class="px-6 pt-6 pb-4">{{ $t('Requested By') }}</th>
              <th class="px-6 pt-6 pb-4">{{ $t('Date') }}</th>
              <th class="px-6 pt-6 pb-4">{{ $t('Actions') }}</th>
            </tr>
          </thead>
                   <tbody>
           <tr v-if="!pendingPriceApprovals || !pendingPriceApprovals.data">
             <td class="border-t px-6 py-4" colspan="6">
               <div class="text-center text-gray-500 py-8">
                 <p>Loading data...</p>
                 <p class="text-sm">If this persists, check browser console for errors</p>
               </div>
             </td>
           </tr>
           <tr 
             v-else-if="pendingPriceApprovals.data.length === 0"
             class="border-t px-6 py-4"
           >
             <td colspan="6">
               <div class="text-center text-gray-500 py-8">
                 {{ $t('No pending price approvals found.') }}
               </div>
             </td>
           </tr>
           <tr 
             v-else
             v-for="approval in pendingPriceApprovals.data" 
             :key="approval.id" 
             class="hover:bg-gray-100 focus-within:bg-gray-100"
           >
              <td class="border-t">
                <div class="px-6 py-4">
                  <div class="font-medium">{{ approval.checkin?.reference || 'N/A' }}</div>
                  <div class="text-sm text-gray-500">{{ approval.checkin?.date || 'N/A' }}</div>
                  <div class="text-sm text-gray-500">{{ approval.checkin?.contact?.name || 'N/A' }}</div>
                </div>
              </td>
              <td class="border-t">
                <div class="px-6 py-4">
                  <div class="font-medium">{{ approval.item?.name || 'N/A' }}</div>
                  <div class="text-sm text-gray-500">{{ approval.item?.code || 'N/A' }}</div>
                </div>
              </td>
              <td class="border-t">
                <div class="px-6 py-4">
                  <div class="flex items-center space-x-2">
                    <div class="text-sm">
                      <span class="text-gray-500">{{ $t('Old') }}:</span>
                      <span class="font-medium ml-1">{{ formatPrice(approval.old_price) }}</span>
                    </div>
                    <div class="text-gray-400">→</div>
                    <div class="text-sm">
                      <span class="text-gray-500">{{ $t('New') }}:</span>
                      <span class="font-medium ml-1 text-green-600">{{ formatPrice(approval.new_price) }}</span>
                    </div>
                  </div>
                  <div class="text-sm text-red-600 font-medium mt-1">
                    {{ $t('Difference') }}: {{ formatPrice(approval.price_difference) }}
                  </div>
                </div>
              </td>
              <td class="border-t">
                <div class="px-6 py-4">
                  <div class="text-sm">{{ approval.checkin?.user?.name || 'N/A' }}</div>
                  <div class="text-xs text-gray-500">{{ approval.checkin?.warehouse?.name || 'N/A' }}</div>
                </div>
              </td>
                             <td class="border-t">
                 <div class="px-6 py-4">
                   <div class="text-sm">{{ formatDate(approval.created_at) }}</div>
                   <div class="text-xs text-gray-500">{{ formatTime(approval.created_at) }}</div>
                 </div>
               </td>
              <td class="border-t">
                <div class="px-6 py-4 flex space-x-2">
                  <button
                    @click="approvePrice(approval.id)"
                    class="px-3 py-1 bg-green-600 text-white text-sm rounded hover:bg-green-700 transition-colors"
                    :disabled="processing === approval.id"
                  >
                    <span v-if="processing === approval.id">{{ $t('Processing...') }}</span>
                    <span v-else>{{ $t('Approve') }}</span>
                  </button>
                  <button
                    @click="rejectPrice(approval.id)"
                    class="px-3 py-1 bg-red-600 text-white text-sm rounded hover:bg-red-700 transition-colors"
                    :disabled="processing === approval.id"
                  >
                    <span v-if="processing === approval.id">{{ $t('Processing...') }}</span>
                    <span v-else>{{ $t('Reject') }}</span>
                  </button>
                  <button
                    @click="viewDetails(approval)"
                    class="px-3 py-1 bg-blue-600 text-white text-sm rounded hover:bg-blue-700 transition-colors"
                  >
                    {{ $t('View') }}
                  </button>
                </div>
              </td>
                         </tr>
           </tbody>
        </table>
      </div>

      <pagination class="mt-6" :meta="pendingPriceApprovals.meta" :links="pendingPriceApprovals.links" />

      <!-- Price Approval Details Modal -->
      <modal :show="showDetails" max-width="4xl" :closeable="true" @close="closeDetails">
        <div class="px-6 py-4">
          <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-semibold">{{ $t('Price Approval Details') }}</h3>
                           <button @click="closeDetails" class="text-gray-400 hover:text-gray-600">
                 <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                   <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                 </svg>
               </button>
          </div>
          
          <div v-if="selectedApproval" class="space-y-6">
            <!-- Checkin Details -->
            <div class="bg-gray-50 p-4 rounded-lg">
              <h4 class="font-medium text-gray-900 mb-3">{{ $t('Checkin Information') }}</h4>
              <div class="grid grid-cols-2 gap-4 text-sm">
                <div>
                  <span class="text-gray-500">{{ $t('Reference') }}:</span>
                  <span class="ml-2 font-medium">{{ selectedApproval.checkin?.reference }}</span>
                </div>
                <div>
                  <span class="text-gray-500">{{ $t('Date') }}:</span>
                  <span class="ml-2 font-medium">{{ selectedApproval.checkin?.date }}</span>
                </div>
                <div>
                  <span class="text-gray-500">{{ $t('Contact') }}:</span>
                  <span class="ml-2 font-medium">{{ selectedApproval.checkin?.contact?.name }}</span>
                </div>
                <div>
                  <span class="text-gray-500">{{ $t('Warehouse') }}:</span>
                  <span class="ml-2 font-medium">{{ selectedApproval.checkin?.warehouse?.name }}</span>
                </div>
                <div>
                  <span class="text-gray-500">{{ $t('Created By') }}:</span>
                  <span class="ml-2 font-medium">{{ selectedApproval.checkin?.user?.name }}</span>
                </div>
              </div>
            </div>

            <!-- Item Details -->
            <div class="bg-gray-50 p-4 rounded-lg">
              <h4 class="font-medium text-gray-900 mb-3">{{ $t('Item Information') }}</h4>
              <div class="grid grid-cols-2 gap-4 text-sm">
                <div>
                  <span class="text-gray-500">{{ $t('Name') }}:</span>
                  <span class="ml-2 font-medium">{{ selectedApproval.item?.name }}</span>
                </div>
                <div>
                  <span class="text-gray-500">{{ $t('Code') }}:</span>
                  <span class="ml-2 font-medium">{{ selectedApproval.item?.code }}</span>
                </div>
              </div>
            </div>

            <!-- Price Change Details -->
            <div class="bg-yellow-50 p-4 rounded-lg border border-yellow-200">
              <h4 class="font-medium text-yellow-900 mb-3">{{ $t('Price Change Summary') }}</h4>
              <div class="grid grid-cols-3 gap-4 text-sm">
                <div class="text-center">
                  <div class="text-gray-500">{{ $t('Original Price') }}</div>
                  <div class="text-lg font-bold text-gray-700">{{ formatPrice(selectedApproval.old_price) }}</div>
                </div>
                <div class="text-center">
                  <div class="text-gray-500">{{ $t('New Price') }}</div>
                  <div class="text-lg font-bold text-green-600">{{ formatPrice(selectedApproval.new_price) }}</div>
                </div>
                <div class="text-center">
                  <div class="text-gray-500">{{ $t('Difference') }}</div>
                  <div class="text-lg font-bold text-red-600">{{ formatPrice(selectedApproval.price_difference) }}</div>
                </div>
              </div>
            </div>

            <!-- Approval Actions -->
            <div class="flex justify-end space-x-3 pt-4 border-t">
              <button
                @click="approvePrice(selectedApproval.id)"
                class="px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700 transition-colors"
                :disabled="processing === selectedApproval.id"
              >
                <span v-if="processing === selectedApproval.id">{{ $t('Processing...') }}</span>
                <span v-else>{{ $t('Approve Price Change') }}</span>
              </button>
              <button
                @click="rejectPrice(selectedApproval.id)"
                class="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700 transition-colors"
                :disabled="processing === selectedApproval.id"
              >
                <span v-if="processing === selectedApproval.id">{{ $t('Processing...') }}</span>
                <span v-else>{{ $t('Reject Price Change') }}</span>
              </button>
            </div>
          </div>
        </div>
      </modal>
    </div>
  </admin-layout>
</template>

<script>
import { ref } from 'vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import TecSectionTitle from '@/Jetstream/SectionTitle.vue';
import Modal from '@/Jetstream/Modal.vue';
import Pagination from '@/Shared/Pagination.vue';
import { useForm } from '@inertiajs/vue3';

export default {
  components: {
    AdminLayout,
    TecSectionTitle,
    Modal,
    Pagination,
  },

  props: {
    pendingPriceApprovals: Object,
    errors: Object,
    message: String,
  },

  mounted() {
    // Component is ready
  },

  setup() {
    const showDetails = ref(false);
    const selectedApproval = ref(null);
    const processing = ref(null);


    const formatPrice = (price) => {
      return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD',
      }).format(price || 0);
    };

    const formatDate = (dateString) => {
      if (!dateString) return 'N/A';
      return new Date(dateString).toLocaleDateString();
    };

    const formatTime = (dateString) => {
      if (!dateString) return 'N/A';
      return new Date(dateString).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
    };

    const viewDetails = (approval) => {
      selectedApproval.value = approval;
      showDetails.value = true;
    };

    const closeDetails = () => {
      showDetails.value = false;
      selectedApproval.value = null;
    };

    const approvePrice = async (approvalId) => {
      if (confirm('Are you sure you want to approve this price change?')) {
        processing.value = approvalId;
        
        try {
          const form = useForm({});
          await form.post(`/price-approvals/${approvalId}/approve`);
          
          // Controller will redirect back to this page
        } catch (error) {
          console.error('Error approving price:', error);
        } finally {
          processing.value = null;
        }
      }
    };

    const rejectPrice = async (approvalId) => {
      const reason = prompt('Please provide a reason for rejection:');
      if (reason !== null) {
        processing.value = approvalId;
        
        try {
          const form = useForm({ reason });
          await form.post(`/price-approvals/${approvalId}/reject`);
          
          // Controller will redirect back to this page
        } catch (error) {
          console.error('Error rejecting price:', error);
        } finally {
          processing.value = null;
        }
      }
    };

                    return {
                  showDetails,
                  selectedApproval,
                  processing,
                  formatPrice,
                  formatDate,
                  formatTime,
                  viewDetails,
                  closeDetails,
                  approvePrice,
                  rejectPrice,
                };
  },
};
</script>
