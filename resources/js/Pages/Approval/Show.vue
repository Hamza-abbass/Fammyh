<template>
  <admin-layout :title="$t('Approval Details')">
    <div class="max-w-7xl mx-auto py-6 sm:px-6 lg:px-8">
      <div class="px-4 py-6 sm:px-0">
        <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg">
          <div class="p-6">
            <div class="flex items-center justify-between mb-6">
              <h2 class="text-lg font-semibold text-gray-900">{{ $t('Approval Details') }}</h2>
              <Link
                :href="route('approvals.index')"
                class="inline-flex items-center px-3 py-2 border border-gray-300 text-sm leading-4 font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
              >
                {{ $t('Back to Approvals') }}
              </Link>
            </div>

            <div v-if="approvalRequest" class="space-y-6">
              <!-- Approval Request Info -->
              <div class="bg-gray-50 rounded-lg p-4">
                <h3 class="text-md font-medium text-gray-900 mb-3">{{ $t('Request Information') }}</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                  <div>
                    <p class="text-sm text-gray-600">{{ $t('Module Type') }}</p>
                    <p class="text-sm font-medium text-gray-900">{{ $t(approvalRequest.module_type) }}</p>
                  </div>
                  <div>
                    <p class="text-sm text-gray-600">{{ $t('Module ID') }}</p>
                    <p class="text-sm font-medium text-gray-900">#{{ approvalRequest.module_id }}</p>
                  </div>
                  <div>
                    <p class="text-sm text-gray-600">{{ $t('Requested by') }}</p>
                    <p class="text-sm font-medium text-gray-900">{{ approvalRequest.requester?.name || 'Unknown' }}</p>
                  </div>
                  <div>
                    <p class="text-sm text-gray-600">{{ $t('Requested at') }}</p>
                    <p class="text-sm font-medium text-gray-900">{{ $formatJSDate(approvalRequest.created_at) }}</p>
                  </div>
                  <div>
                    <p class="text-sm text-gray-600">{{ $t('Status') }}</p>
                    <span 
                      :class="{
                        'px-2 py-1 text-xs font-medium rounded-full': true,
                        'bg-yellow-100 text-yellow-800': approvalRequest.status === 'pending',
                        'bg-green-100 text-green-800': approvalRequest.status === 'approved',
                        'bg-red-100 text-red-800': approvalRequest.status === 'rejected'
                      }"
                    >
                      {{ $t(approvalRequest.status) }}
                    </span>
                  </div>
                  <div v-if="approvalRequest.notes">
                    <p class="text-sm text-gray-600">{{ $t('Request Notes') }}</p>
                    <p class="text-sm font-medium text-gray-900">{{ approvalRequest.notes }}</p>
                  </div>
                </div>
              </div>

              <!-- Module Details -->
              <div v-if="approvalRequest.module" class="bg-blue-50 rounded-lg p-4">
                <h3 class="text-md font-medium text-gray-900 mb-3">{{ $t('Module Details') }}</h3>
                <div class="text-sm text-gray-700">
                  <pre class="whitespace-pre-wrap">{{ JSON.stringify(approvalRequest.module, null, 2) }}</pre>
                </div>
              </div>

              <!-- Approval Actions -->
              <div v-if="approvalRequest.status === 'pending'" class="bg-white border border-gray-200 rounded-lg p-4">
                <h3 class="text-md font-medium text-gray-900 mb-3">{{ $t('Take Action') }}</h3>
                
                <!-- Approve Form -->
                <form @submit.prevent="approve" class="mb-4">
                  <div class="mb-4">
                    <label for="approve-notes" class="block text-sm font-medium text-gray-700 mb-2">
                      {{ $t('Approval Notes') }} ({{ $t('Optional') }})
                    </label>
                    <textarea
                      id="approve-notes"
                      v-model="approveNotes"
                      rows="3"
                      class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                      :placeholder="$t('Add any notes about this approval...')"
                    ></textarea>
                  </div>
                  <button
                    type="submit"
                    class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-green-600 hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500"
                  >
                    {{ $t('Approve') }}
                  </button>
                </form>

                <!-- Reject Form -->
                <form @submit.prevent="reject">
                  <div class="mb-4">
                    <label for="reject-notes" class="block text-sm font-medium text-gray-700 mb-2">
                      {{ $t('Rejection Notes') }} <span class="text-red-500">*</span>
                    </label>
                    <textarea
                      id="reject-notes"
                      v-model="rejectNotes"
                      rows="3"
                      required
                      class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                      :placeholder="$t('Please provide a reason for rejection...')"
                    ></textarea>
                  </div>
                  <button
                    type="submit"
                    class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-red-600 hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500"
                  >
                    {{ $t('Reject') }}
                  </button>
                </form>
              </div>

              <!-- Approval Result -->
              <div v-else class="bg-gray-50 rounded-lg p-4">
                <h3 class="text-md font-medium text-gray-900 mb-3">{{ $t('Approval Result') }}</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                  <div>
                    <p class="text-sm text-gray-600">{{ $t('Approved by') }}</p>
                    <p class="text-sm font-medium text-gray-900">{{ approvalRequest.approver?.name || 'Unknown' }}</p>
                  </div>
                  <div>
                    <p class="text-sm text-gray-600">{{ $t('Approved at') }}</p>
                    <p class="text-sm font-medium text-gray-900">{{ $formatJSDate(approvalRequest.approved_at) }}</p>
                  </div>
                  <div v-if="approvalRequest.notes" class="md:col-span-2">
                    <p class="text-sm text-gray-600">{{ $t('Notes') }}</p>
                    <p class="text-sm font-medium text-gray-900">{{ approvalRequest.notes }}</p>
                  </div>
                </div>
              </div>
            </div>

            <div v-else class="text-center py-8">
              <p class="text-gray-500">{{ $t('Approval request not found.') }}</p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </admin-layout>
</template>

<script>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

export default {
  props: {
    approvalRequest: {
      type: Object,
      default: null,
    },
  },

  components: {
    AdminLayout,
    Link,
  },

  setup(props) {
    const approveNotes = ref('');
    const rejectNotes = ref('');

    const approve = () => {
      useForm({ notes: approveNotes.value }).post(route('approvals.approve', props.approvalRequest.id));
    };

    const reject = () => {
      if (!rejectNotes.value.trim()) {
        alert('Please provide rejection notes.');
        return;
      }
      useForm({ notes: rejectNotes.value }).post(route('approvals.reject', props.approvalRequest.id));
    };

    return {
      approveNotes,
      rejectNotes,
      approve,
      reject,
    };
  },
};
</script>
