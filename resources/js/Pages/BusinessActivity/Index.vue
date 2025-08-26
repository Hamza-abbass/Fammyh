<template>
  <admin-layout :title="$t('Activities')">
    <div class="flex items-center justify-between mb-6">
      <h1 class="text-2xl font-semibold text-gray-900">{{ $t('Activities') }}</h1>
      <Link
        :href="route('business-activities.create')"
        class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-md"
      >
        {{ $t('Add New Activity') }}
      </Link>
    </div>

    <!-- Filters -->
    <div class="bg-white shadow-sm rounded-lg p-6 mb-6">
      <div class="flex flex-col md:flex-row gap-4">
        <div class="flex-1">
          <text-input
            v-model="filters.search"
            :placeholder="$t('Search activities...')"
            @input="filter"
          />
        </div>
        <div class="flex items-center space-x-2">
          <Link
            :href="route('business-activities.index')"
            :class="[
              'px-3 py-2 rounded-md text-sm font-medium',
              !filters.trashed
                ? 'bg-blue-100 text-blue-700'
                : 'text-gray-500 hover:text-gray-700'
            ]"
          >
            {{ $t('All') }}
          </Link>
          <Link
            :href="route('business-activities.index', { trashed: 'with' })"
            :class="[
              'px-3 py-2 rounded-md text-sm font-medium',
              filters.trashed === 'with'
                ? 'bg-blue-100 text-blue-700'
                : 'text-gray-500 hover:text-gray-700'
            ]"
          >
            {{ $t('With Trashed') }}
          </Link>
          <Link
            :href="route('business-activities.index', { trashed: 'only' })"
            :class="[
              'px-3 py-2 rounded-md text-sm font-medium',
              filters.trashed === 'only'
                ? 'bg-blue-100 text-blue-700'
                : 'text-gray-500 hover:text-gray-700'
            ]"
          >
            {{ $t('Only Trashed') }}
          </Link>
        </div>
      </div>
    </div>

    <!-- Activities List -->
    <div class="bg-white shadow-sm rounded-lg overflow-hidden">
      <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
          <thead class="bg-gray-50">
            <tr>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                {{ $t('Name') }}
              </th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                {{ $t('Code') }}
              </th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                {{ $t('Description') }}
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
            <tr v-for="activity in activities.data" :key="activity.id" class="hover:bg-gray-50">
              <td class="px-6 py-4 whitespace-nowrap">
                <div class="flex items-center">
                  <div class="text-sm font-medium text-gray-900">{{ activity.name }}</div>
                  <div v-if="activity.deleted_at" class="ml-2">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800">
                      {{ $t('Deleted') }}
                    </span>
                  </div>
                </div>
              </td>
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                {{ activity.code }}
              </td>
              <td class="px-6 py-4 text-sm text-gray-900">
                <div class="max-w-xs truncate" :title="activity.description">
                  {{ activity.description || '-' }}
                </div>
              </td>
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                {{ activity.created_at }}
              </td>
              <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                <div class="flex items-center justify-end space-x-2">
                  <Link
                    v-if="!activity.deleted_at"
                    :href="route('business-activities.edit', activity.id)"
                    class="text-blue-600 hover:text-blue-900"
                  >
                    {{ $t('Edit') }}
                  </Link>
                  <Link
                    v-if="!activity.deleted_at"
                    :href="route('business-activities.show', activity.id)"
                    class="text-green-600 hover:text-green-900"
                  >
                    {{ $t('View') }}
                  </Link>
                  <button
                    v-if="!activity.deleted_at"
                    @click="destroy(activity)"
                    class="text-red-600 hover:text-red-900"
                  >
                    {{ $t('Delete') }}
                  </button>
                  <button
                    v-if="activity.deleted_at"
                    @click="restore(activity)"
                    class="text-green-600 hover:text-green-900"
                  >
                    {{ $t('Restore') }}
                  </button>
                  <button
                    v-if="activity.deleted_at"
                    @click="destroyPermanently(activity)"
                    class="text-red-600 hover:text-red-900"
                  >
                    {{ $t('Permanently Delete') }}
                  </button>
                </div>
              </td>
            </tr>
            <tr v-if="activities.data.length === 0">
              <td colspan="5" class="px-6 py-4 text-center text-gray-500">
                {{ $t('No activities found.') }}
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Pagination -->
      <div v-if="activities.pagination && activities.pagination.last_page > 1" class="bg-white px-4 py-3 border-t border-gray-200 sm:px-6">
        <pagination :links="activities.pagination" />
      </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <Dialog
      :show="confirm"
      :close="closeModal"
      :action="deleteActivity"
      action-type="delete"
      title="Delete Activity?"
      action-text="Delete Activity"
      :content="$t('Are you sure you want to delete this activity?')"
    />

    <!-- Permanently Delete Confirmation Modal -->
    <Dialog
      :show="permanent"
      :close="closePermanentModal"
      :action="deleteActivityPermanently"
      action-type="delete"
      title="Permanently Delete Activity?"
      action-text="Permanently Delete Activity"
      :content="$t('Are you sure you want to permanently delete this activity? This action cannot be undone.')"
    />
  </admin-layout>
</template>

<script>
import { Link } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import TextInput from '@/Shared/TextInput.vue';
import Dialog from '@/Shared/Dialog.vue';
import Pagination from '@/Shared/Pagination.vue';

export default {
  props: ['filters', 'activities'],

  components: {
    Link,
    AdminLayout,
    TextInput,
    Dialog,
    Pagination,
  },

  data() {
    return {
      confirm: false,
      permanent: false,
      selectedActivity: null,
    };
  },

  methods: {
    filter() {
      this.$inertia.get(route('business-activities.index'), this.filters, {
        preserveState: true,
        preserveScroll: true,
      });
    },

    destroy(activity) {
      this.selectedActivity = activity;
      this.confirm = true;
    },

    deleteActivity() {
      this.$inertia.delete(route('business-activities.destroy', this.selectedActivity.id), {
        onSuccess: () => this.closeModal(),
      });
    },

    closeModal() {
      this.confirm = false;
      this.selectedActivity = null;
    },

    restore(activity) {
      this.$inertia.put(route('business-activities.restore', activity.id), {
        onSuccess: () => {
          // Activity restored
        },
      });
    },

    destroyPermanently(activity) {
      this.selectedActivity = activity;
      this.permanent = true;
    },

    deleteActivityPermanently() {
      this.$inertia.delete(route('business-activities.destroy.permanently', this.selectedActivity.id), {
        onSuccess: () => this.closePermanentModal(),
      });
    },

    closePermanentModal() {
      this.permanent = false;
      this.selectedActivity = null;
    },
  },
};
</script>
