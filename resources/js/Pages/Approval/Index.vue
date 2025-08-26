<template>
  <admin-layout :title="$t('Pending Approvals')">
    <div class="max-w-7xl mx-auto py-6 sm:px-6 lg:px-8">
      <div class="px-4 py-6 sm:px-0">
        <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg">
          <div class="p-6">
            <h2 class="text-lg font-semibold text-gray-900 mb-4">{{ $t('Pending Approvals') }}</h2>
            
            <div v-if="pendingApprovals.length === 0" class="text-center py-8">
              <p class="text-gray-500">{{ $t('No pending approvals found.') }}</p>
            </div>
            
            <div v-else class="space-y-4">
              <div
                v-for="approval in pendingApprovals"
                :key="approval.id"
                class="border border-gray-200 rounded-lg p-4 hover:bg-gray-50"
              >
                <div class="flex items-center justify-between">
                  <div class="flex-1">
                    <div class="flex items-center space-x-3">
                      <div class="flex-shrink-0">
                        <div class="w-8 h-8 bg-blue-100 rounded-full flex items-center justify-center">
                          <span class="text-blue-600 font-semibold text-sm">
                            {{ getModuleIcon(approval.module_type) }}
                          </span>
                        </div>
                      </div>
                      <div class="flex-1">
                        <h3 class="text-sm font-medium text-gray-900">
                          {{ $t('Approval Required') }} - {{ $t(approval.module_type) }}
                        </h3>
                        <p class="text-sm text-gray-500">
                          {{ $t('Requested by') }}: {{ approval.requester?.name || 'Unknown' }}
                        </p>
                        <p class="text-sm text-gray-500">
                          {{ $t('Module ID') }}: {{ approval.module_id }}
                        </p>
                        <p class="text-sm text-gray-500">
                          {{ $t('Requested at') }}: {{ $formatJSDate(approval.created_at) }}
                        </p>
                      </div>
                    </div>
                  </div>
                  <div class="flex space-x-2">
                    <Link
                      :href="route('approvals.show', approval.id)"
                      class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                    >
                      {{ $t('Review') }}
                    </Link>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </admin-layout>
</template>

<script>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Link } from '@inertiajs/vue3';

export default {
  props: {
    pendingApprovals: {
      type: Array,
      default: () => [],
    },
  },

  components: {
    AdminLayout,
    Link,
  },

  methods: {
    getModuleIcon(moduleType) {
      const icons = {
        checkin: 'CI',
        checkout: 'CO',
        adjustment: 'AD',
        transfer: 'TR',
      };
      return icons[moduleType] || 'AP';
    },
  },
};
</script>
