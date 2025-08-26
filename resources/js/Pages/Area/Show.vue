<template>
  <admin-layout :title="$t('Area Details')">
    <div class="px-4 md:px-0">
      <tec-section-title class="-mx-4 md:mx-0 mb-6">
        <template #title>{{ $t('Area Details') }}</template>
        <template #description>{{ $t('View area information') }}</template>
      </tec-section-title>

      <div class="bg-white rounded-md shadow-sm overflow-hidden">
        <!-- Header with actions -->
        <div class="p-6 border-b border-gray-200">
          <div class="flex items-center justify-between">
            <h2 class="text-xl font-semibold text-gray-900">{{ area.name }}</h2>
            <div class="flex items-center space-x-3">
              <a 
                v-if="$can('update-areas')"
                :href="route('areas.edit', area.id)"
                class="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700 active:bg-blue-900 focus:outline-none focus:border-blue-900 focus:ring ring-blue-300 disabled:opacity-25 transition ease-in-out duration-150"
              >
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                </svg>
                {{ $t('Edit Area') }}
              </a>
              <a 
                :href="route('areas.index')"
                class="inline-flex items-center px-4 py-2 bg-gray-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 active:bg-gray-900 focus:outline-none focus:border-gray-900 focus:ring ring-gray-300 disabled:opacity-25 transition ease-in-out duration-150"
              >
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
                {{ $t('Back to Areas') }}
              </a>
            </div>
          </div>
        </div>

        <!-- Area Details -->
        <div class="p-6">
          <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Basic Information -->
            <div class="space-y-4">
              <h3 class="text-lg font-medium text-gray-900">{{ $t('Basic Information') }}</h3>
              
              <div>
                <label class="block text-sm font-medium text-gray-700">{{ $t('Code') }}</label>
                <p class="mt-1 text-sm text-gray-900">{{ area.code }}</p>
              </div>

              <div>
                <label class="block text-sm font-medium text-gray-700">{{ $t('Name') }}</label>
                <p class="mt-1 text-sm text-gray-900">{{ area.name }}</p>
              </div>

              <div>
                <label class="block text-sm font-medium text-gray-700">{{ $t('Status') }}</label>
                <span
                  :class="area.active ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'"
                  class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium"
                >
                  {{ area.active ? $t('Active') : $t('Inactive') }}
                </span>
              </div>

              <div v-if="area.details">
                <label class="block text-sm font-medium text-gray-700">{{ $t('Details') }}</label>
                <p class="mt-1 text-sm text-gray-900">{{ area.details }}</p>
              </div>
            </div>

            <!-- Location Information -->
            <div class="space-y-4">
              <h3 class="text-lg font-medium text-gray-900">{{ $t('Location Information') }}</h3>
              
              <div>
                <label class="block text-sm font-medium text-gray-700">{{ $t('Warehouse') }}</label>
                <div v-if="area.warehouse" class="mt-1">
                  <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                    {{ area.warehouse.name }} ({{ area.warehouse.code }})
                  </span>
                </div>
                <p v-else class="mt-1 text-sm text-gray-400">{{ $t('No warehouse assigned') }}</p>
              </div>

              <div>
                <label class="block text-sm font-medium text-gray-700">{{ $t('Floor') }}</label>
                <div v-if="area.floor" class="mt-1">
                  <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                    {{ area.floor.name }} ({{ area.floor.code }})
                  </span>
                </div>
                <p v-else class="mt-1 text-sm text-gray-400">{{ $t('No floor assigned') }}</p>
              </div>
            </div>
          </div>

          <!-- Timestamps -->
          <div class="mt-8 pt-6 border-t border-gray-200">
            <h3 class="text-lg font-medium text-gray-900 mb-4">{{ $t('Timestamps') }}</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <label class="block text-sm font-medium text-gray-700">{{ $t('Created At') }}</label>
                <p class="mt-1 text-sm text-gray-900">{{ $date(area.created_at) }}</p>
              </div>
              <div>
                <label class="block text-sm font-medium text-gray-700">{{ $t('Updated At') }}</label>
                <p class="mt-1 text-sm text-gray-900">{{ $date(area.updated_at) }}</p>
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
import TecSectionTitle from '@/Jetstream/SectionTitle.vue';

export default {
  props: {
    area: {
      type: Object,
      required: true
    }
  },

  components: { 
    AdminLayout, 
    TecSectionTitle
  },
};
</script>
