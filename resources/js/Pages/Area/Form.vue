<template>
  <admin-layout :title="edit ? $t('Edit Area') : $t('Create Area')">
    <div class="px-4 md:px-0">
      <tec-section-title class="-mx-4 md:mx-0 mb-6">
        <template #title>{{ edit ? $t('Edit Area') : $t('Create Area') }}</template>
        <template #description>{{ edit ? $t('Update area information') : $t('Add a new area to the system') }}</template>
      </tec-section-title>

      <div class="bg-white rounded-md shadow-sm overflow-hidden">
        <form @submit.prevent="submit" class="p-6">
          <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Location (Warehouse) Field -->
            <div>
              <label for="warehouse_id" class="block text-sm font-medium text-gray-700 mb-2">
                {{ $t('Location') }} <span class="text-red-500">*</span>
              </label>
              <select
                id="warehouse_id"
                v-model="form.warehouse_id"
                @change="onWarehouseChange"
                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                :class="{ 'border-red-500': form.errors.warehouse_id }"
                required
              >
                <option value="">{{ $t('Select Location') }}</option>
                <option
                  v-for="warehouse in warehouses"
                  :key="warehouse.id"
                  :value="warehouse.id"
                >
                  {{ warehouse.name }} ({{ warehouse.code }})
                </option>
              </select>
              <p v-if="form.errors.warehouse_id" class="mt-1 text-sm text-red-600">
                {{ form.errors.warehouse_id }}
              </p>
            </div>

            <!-- Floor Field -->
            <div>
              <label for="floor_id" class="block text-sm font-medium text-gray-700 mb-2">
                {{ $t('Floor') }} <span class="text-red-500">*</span>
              </label>
              <select
                id="floor_id"
                v-model="form.floor_id"
                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                :class="{ 'border-red-500': form.errors.floor_id }"
                required
                :disabled="!form.warehouse_id"
              >
                <option value="">{{ $t('Select Floor') }}</option>
                <option
                  v-for="floor in availableFloors"
                  :key="floor.id"
                  :value="floor.id"
                >
                  {{ floor.name }} ({{ floor.code }})
                </option>
              </select>
              <p v-if="form.errors.floor_id" class="mt-1 text-sm text-red-600">
                {{ form.errors.floor_id }}
              </p>
            </div>

            <!-- Code Field -->
            <div>
              <label for="code" class="block text-sm font-medium text-gray-700 mb-2">
                {{ $t('Code') }} <span class="text-red-500">*</span>
              </label>
              <input
                id="code"
                v-model="form.code"
                type="text"
                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                :class="{ 'border-red-500': form.errors.code }"
                :placeholder="$t('Enter area code')"
                required
                maxlength="20"
              />
              <p v-if="form.errors.code" class="mt-1 text-sm text-red-600">
                {{ form.errors.code }}
              </p>
            </div>

            <!-- Name Field -->
            <div>
              <label for="name" class="block text-sm font-medium text-gray-700 mb-2">
                {{ $t('Name') }} <span class="text-red-500">*</span>
              </label>
              <input
                id="name"
                v-model="form.name"
                type="text"
                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                :class="{ 'border-red-500': form.errors.name }"
                :placeholder="$t('Enter area name')"
                required
                maxlength="255"
              />
              <p v-if="form.errors.name" class="mt-1 text-sm text-red-600">
                {{ form.errors.name }}
              </p>
            </div>

            <!-- Details Field -->
            <div class="md:col-span-2">
              <label for="details" class="block text-sm font-medium text-gray-700 mb-2">
                {{ $t('Details') }}
              </label>
              <textarea
                id="details"
                v-model="form.details"
                rows="3"
                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                :class="{ 'border-red-500': form.errors.details }"
                :placeholder="$t('Enter additional details')"
              ></textarea>
              <p v-if="form.errors.details" class="mt-1 text-sm text-red-600">
                {{ form.errors.details }}
              </p>
            </div>

            <!-- Active Status -->
            <div class="md:col-span-2">
              <label class="flex items-center">
                <input
                  v-model="form.active"
                  type="checkbox"
                  class="rounded border-gray-300 text-blue-600 shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200 focus:ring-opacity-50"
                />
                <span class="ml-2 text-sm text-gray-700">{{ $t('Active') }}</span>
              </label>
            </div>
          </div>

          <!-- Action Buttons -->
          <div class="flex items-center justify-end mt-6 space-x-3">
            <Link
              :href="route('areas.index')"
              class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest shadow-sm hover:bg-gray-50 active:bg-gray-900 active:text-white disabled:opacity-25 transition ease-in-out duration-150"
            >
              {{ $t('Cancel') }}
            </Link>

            <button
              type="submit"
              :disabled="form.processing"
              class="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700 active:bg-blue-900 focus:outline-none focus:border-blue-900 focus:ring ring-blue-300 disabled:opacity-25 transition ease-in-out duration-150"
            >
              <div v-if="form.processing" class="mr-2">
                <svg class="animate-spin h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                  <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
              </div>
              {{ edit ? $t('Update Area') : $t('Create Area') }}
            </button>
          </div>
        </form>
      </div>

      <!-- Delete Section for Edit Mode -->
      <div v-if="edit" class="mt-6 bg-white rounded-md shadow-sm overflow-hidden">
        <div class="p-6 border-t border-gray-200">
          <h3 class="text-lg font-medium text-gray-900 mb-4">{{ $t('Delete Area') }}</h3>
          <p class="text-sm text-gray-600 mb-4">
            {{ $t('Once an area is deleted, all of its resources and data will be permanently deleted.') }}
          </p>
          <div class="flex items-center space-x-3">
            <button
              @click="deleteArea"
              class="inline-flex items-center px-4 py-2 border border-transparent rounded-md font-semibold text-xs text-red-600 uppercase tracking-widest hover:bg-red-50 active:bg-red-900 active:text-white disabled:opacity-25 transition ease-in-out duration-150"
            >
              {{ $t('Delete Area') }}
            </button>
          </div>
        </div>
      </div>
    </div>
  </admin-layout>
</template>

<script>
import { Link } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import TecSectionTitle from '@/Jetstream/SectionTitle.vue';

export default {
  props: ['edit', 'warehouses', 'floors'],

  components: { AdminLayout, TecSectionTitle, Link },

  data() {
    return {
      form: this.$inertia.form({
        warehouse_id: this.edit?.warehouse_id || '',
        floor_id: this.edit?.floor_id || '',
        name: this.edit?.name || '',
        code: this.edit?.code || '',
        details: this.edit?.details || '',
        active: this.edit?.active !== undefined ? this.edit.active : true,
      }),
    };
  },

  computed: {
    availableFloors() {
      if (!this.form.warehouse_id) return [];
      return this.floors.filter(floor => floor.warehouse_id == this.form.warehouse_id);
    },
  },

  methods: {
    submit() {
      if (this.edit) {
        this.form.put(this.route('areas.update', this.edit.id));
      } else {
        this.form.post(this.route('areas.store'));
      }
    },

    onWarehouseChange() {
      // Reset floor selection when warehouse changes
      this.form.floor_id = '';
    },

    deleteArea() {
      if (confirm(this.$t('Are you sure you want to delete this area? This action cannot be undone.'))) {
        this.form.delete(this.route('areas.destroy', this.edit.id));
      }
    },
  },
};
</script>
