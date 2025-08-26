<template>
  <admin-layout :title="$t('Activity Details')">
    <div class="flex items-center justify-between mb-6">
      <div class="flex items-center">
        <Link class="text-blue-600 hover:text-blue-700" :href="route('business-activities.index')">{{ $t('Activities') }}</Link>
        <span class="text-blue-600 font-medium mx-2">/</span>
        <span class="text-gray-900">{{ activity.name }}</span>
      </div>
      <div class="flex items-center space-x-2">
        <Link
          :href="route('business-activities.edit', activity.id)"
          class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-md"
        >
          {{ $t('Edit') }}
        </Link>
        <Link
          :href="route('business-activities.index')"
          class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-md"
        >
          {{ $t('Back to List') }}
        </Link>
      </div>
    </div>

    <div class="bg-white shadow-sm rounded-lg overflow-hidden">
      <div class="px-6 py-4 border-b border-gray-200">
        <h2 class="text-lg font-medium text-gray-900">{{ $t('Activity Information') }}</h2>
      </div>
      
      <div class="px-6 py-4">
        <dl class="grid grid-cols-1 gap-x-4 gap-y-6 sm:grid-cols-2">
          <div>
            <dt class="text-sm font-medium text-gray-500">{{ $t('Name') }}</dt>
            <dd class="mt-1 text-sm text-gray-900">{{ activity.name }}</dd>
          </div>
          
          <div>
            <dt class="text-sm font-medium text-gray-500">{{ $t('Code') }}</dt>
            <dd class="mt-1 text-sm text-gray-900">{{ activity.code }}</dd>
          </div>
          
          <div class="sm:col-span-2">
            <dt class="text-sm font-medium text-gray-500">{{ $t('Description') }}</dt>
            <dd class="mt-1 text-sm text-gray-900">
              {{ activity.description || $t('No description provided') }}
            </dd>
          </div>
          
          <div>
            <dt class="text-sm font-medium text-gray-500">{{ $t('Created') }}</dt>
            <dd class="mt-1 text-sm text-gray-900">{{ activity.created_at }}</dd>
          </div>
          
          <div>
            <dt class="text-sm font-medium text-gray-500">{{ $t('Last Updated') }}</dt>
            <dd class="mt-1 text-sm text-gray-900">{{ activity.updated_at }}</dd>
          </div>
        </dl>
      </div>
    </div>
  </admin-layout>
</template>

<script>
import { Link } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';

export default {
  props: ['activity'],

  components: {
    Link,
    AdminLayout,
  },
};
</script>
