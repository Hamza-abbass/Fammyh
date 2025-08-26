<template>
  <admin-layout :title="$t('Areas')">
    <div class="px-4 md:px-0">
      <tec-section-title class="-mx-4 md:mx-0 mb-6">
        <template #title>{{ $t('Areas') }}</template>
        <template #description>{{ $t('Manage your warehouse areas') }}</template>
      </tec-section-title>

      <div class="bg-white rounded-md shadow-sm overflow-hidden">
        <!-- Header with search and create button -->
        <div class="p-6 border-b border-gray-200">
          <div class="flex items-center justify-between">
            <div class="flex items-center">
              <div class="relative">
                <input
                  v-model="search"
                  type="text"
                  class="w-64 pl-10 pr-4 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                  :placeholder="$t('Search areas...')"
                />
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                  <svg class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                  </svg>
                </div>
              </div>
            </div>

            <a 
              v-if="$can('create-areas')"
              :href="route('areas.create')" 
              class="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700 active:bg-blue-900 focus:outline-none focus:border-blue-900 focus:ring ring-blue-300 disabled:opacity-25 transition ease-in-out duration-150"
            >
              <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
              </svg>
              {{ $t('Create Area') }}
            </a>
          </div>
        </div>

        <!-- Areas Table -->
        <div class="overflow-x-auto">
          <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
              <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  {{ $t('Code') }}
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  {{ $t('Name') }}
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  {{ $t('Location') }}
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  {{ $t('Floor') }}
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  {{ $t('Status') }}
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  {{ $t('Created') }}
                </th>
                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                  {{ $t('Actions') }}
                </th>
              </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
              <tr
                v-for="area in areas.data"
                :key="area.id"
                class="hover:bg-gray-50"
              >
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                  {{ area.code }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                  {{ area.name }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                  <span v-if="area.warehouse" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                    {{ area.warehouse.name }} ({{ area.warehouse.code }})
                  </span>
                  <span v-else class="text-gray-400">-</span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                  <span v-if="area.floor" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                    {{ area.floor.name }} ({{ area.floor.code }})
                  </span>
                  <span v-else class="text-gray-400">-</span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                  <span
                    :class="area.active ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'"
                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium"
                  >
                    {{ area.active ? $t('Active') : $t('Inactive') }}
                  </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                  {{ $date(area.created_at) }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                  <div class="flex items-center justify-end space-x-2">
                    <a 
                      :href="route('areas.show', area.id)"
                      class="text-green-600 hover:text-green-900 font-medium"
                    >
                      {{ $t('View') }}
                    </a>
                    <a 
                      v-if="$can('update-areas')"
                      :href="route('areas.edit', area.id)"
                      class="text-blue-600 hover:text-blue-900 font-medium"
                    >
                      {{ $t('Edit') }}
                    </a>
                    <button
                      v-if="$can('delete-areas')"
                      @click="deleteArea(area)"
                      class="text-red-600 hover:text-red-900 font-medium"
                    >
                      {{ $t('Delete') }}
                    </button>
                  </div>
                </td>
              </tr>

              <tr v-if="!areas.data || areas.data.length === 0">
                <td colspan="7" class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 text-center">
                  {{ $t('No areas found.') }}
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Pagination -->
        <div v-if="areas.meta && areas.links" class="px-6 py-3 border-t border-gray-200">
          <pagination class="mt-6" :meta="areas.meta" :links="areas.links" />
        </div>
      </div>
    </div>
  </admin-layout>
</template>

<script>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import TecSectionTitle from '@/Jetstream/SectionTitle.vue';
import Pagination from '@/Shared/Pagination.vue';

export default {
  props: {
    filters: {
      type: Object,
      default: () => ({})
    },
    areas: {
      type: Object,
      required: true
    }
  },

  components: { 
    AdminLayout, 
    TecSectionTitle, 
    Pagination 
  },

  data() {
    return {
      search: this.filters.search || '',
    };
  },

  watch: {
    search(newValue) {
      this.performSearch();
    },
  },

  methods: {
    performSearch() {
      const query = {};
      if (this.search) query.search = this.search;
      
      this.$inertia.visit(this.route('areas.index', query), {
        preserveState: true,
        replace: true,
      });
    },

    deleteArea(area) {
      if (confirm(this.$t('Are you sure you want to delete this area?'))) {
        this.$inertia.delete(this.route('areas.destroy', area.id));
      }
    },
  },
};
</script>
