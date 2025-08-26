<template>
  <admin-layout :title="$t('Floors')">
    <div class="px-4 md:px-0">
      <tec-section-title class="-mx-4 md:mx-0 mb-6">
        <template #title>{{ $t('Floors') }}</template>
        <template #description>{{ $t('Please review the data in the table below') }}</template>
      </tec-section-title>

      <div class="bg-white rounded-md shadow-sm overflow-hidden">
        <div class="p-6 border-b border-gray-200">
          <div class="flex items-center justify-between">
            <div class="flex items-center">
              <div class="relative">
                <input
                  v-model="search"
                  type="text"
                  class="w-64 pl-10 pr-4 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                  :placeholder="$t('Search floors...')"
                />
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                  <svg class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                  </svg>
                </div>
              </div>
            </div>

            <div class="flex items-center space-x-3">
              <tec-dropdown align="right" width="48" v-if="$can(['create-floors'])">
                <template #trigger>
                  <button class="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700 active:bg-blue-900 focus:outline-none focus:border-blue-900 focus:ring ring-blue-300 disabled:opacity-25 transition ease-in-out duration-150">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                    </svg>
                    {{ $t('Create Floor') }}
                  </button>
                </template>

                <template #content>
                  <div class="w-48">
                    <tec-dropdown-link :href="route('floors.create')">
                      {{ $t('Create New Floor') }}
                    </tec-dropdown-link>
                  </div>
                </template>
              </tec-dropdown>
            </div>
          </div>
        </div>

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
                v-for="floor in floors.data"
                :key="floor.id"
                class="hover:bg-gray-50"
              >
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                  {{ floor.code }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                  {{ floor.name }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                  <span v-if="floor.warehouse" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                    {{ floor.warehouse.name }} ({{ floor.warehouse.code }})
                  </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                  <span
                    :class="floor.active ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'"
                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium"
                  >
                    {{ floor.active ? $t('Active') : $t('Inactive') }}
                  </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                  {{ $date(floor.created_at) }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                  <div class="flex items-center justify-end space-x-2">
                    <a 
                      :href="route('floors.show', floor.id)"
                      class="text-green-600 hover:text-green-900 font-medium"
                    >
                      {{ $t('View') }}
                    </a>
                    <a 
                      v-if="$can('update-floors')"
                      :href="route('floors.edit', floor.id)"
                      class="text-blue-600 hover:text-blue-900 font-medium"
                    >
                      {{ $t('Edit') }}
                    </a>
                    <button
                      v-if="$can('delete-floors')"
                      @click="deleteFloor(floor)"
                      class="text-red-600 hover:text-red-900 font-medium"
                    >
                      {{ $t('Delete') }}
                    </button>
                  </div>
                </td>
              </tr>

              <tr v-if="floors.data.length === 0">
                <td colspan="6" class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 text-center">
                  {{ $t('No floors found.') }}
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <div class="px-6 py-3 border-t border-gray-200">
          <pagination class="mt-6" :meta="floors.meta" :links="floors.links" />
        </div>
      </div>
    </div>
  </admin-layout>
</template>

<script>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import TecSectionTitle from '@/Jetstream/SectionTitle.vue';
import TecDropdown from '@/Jetstream/Dropdown.vue';
import TecDropdownLink from '@/Jetstream/DropdownLink.vue';
import Pagination from '@/Shared/Pagination.vue';

export default {
  props: ['filters', 'floors'],

  components: { AdminLayout, TecSectionTitle, TecDropdown, TecDropdownLink, Pagination },

  data() {
    return {
      search: this.filters.search || '',
    };
  },

  watch: {
    search(newValue) {
      this.debouncedSearch(newValue);
    },
  },

  created() {
    this.debouncedSearch = this.debounce(this.performSearch, 300);
  },

  methods: {
    goto(url) {
      if (this.$can('update-floors')) {
        this.$inertia.visit(url);
      }
    },

    performSearch() {
      const query = {};
      if (this.search) query.search = this.search;

      this.$inertia.visit(this.route('floors.index', Object.keys(query).length ? query : { remember: 'forget' }), {
        preserveState: true,
        replace: true,
      });
    },

    deleteFloor(floor) {
      if (confirm(this.$t('Are you sure you want to delete this floor?'))) {
        this.$inertia.delete(this.route('floors.destroy', floor.id));
      }
    },

    debounce(func, wait) {
      let timeout;
      return function executedFunction(...args) {
        const later = () => {
          clearTimeout(timeout);
          func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
      };
    },
  },
};
</script>