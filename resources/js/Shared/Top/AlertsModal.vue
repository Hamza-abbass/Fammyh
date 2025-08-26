<template>
  <modal :show="show" :max-width="maxWidth" :closeable="closeable" @close="close">
    <div class="relative px-6 py-4">
      <h3 class="text-lg font-bold">
        {{ $t('Application Alerts') }}
      </h3>
      <button
        @click="close()"
        class="fixed top-2 right-2 flex items-center justify-center h-8 w-8 rounded-full text-gray-600 hover:text-gray-800 hover:bg-gray-300 focus:outline-hidden"
      >
        <icons name="cross" class="h-5 w-5" />
      </button>

      <div class="mt-4">
        <!-- Tabs -->
        <div class="border-b border-gray-200 mb-4">
          <nav class="-mb-px flex space-x-8" aria-label="Tabs">
            <button
              @click="activeTab = 'alerts'"
              :class="[
                activeTab === 'alerts'
                  ? 'border-blue-500 text-blue-600'
                  : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300',
                'whitespace-nowrap py-2 px-1 border-b-2 font-medium text-sm'
              ]"
            >
              {{ $t('Alerts') }}
            </button>
            <button
              @click="activeTab = 'approvals'"
              :class="[
                activeTab === 'approvals'
                  ? 'border-blue-500 text-blue-600'
                  : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300',
                'whitespace-nowrap py-2 px-1 border-b-2 font-medium text-sm'
              ]"
            >
              {{ $t('Pending Approvals') }}
              <span v-if="totalPendingApprovals > 0" class="ml-2 inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800">
                {{ totalPendingApprovals }}
              </span>
            </button>
          </nav>
        </div>

        <section class="py-2 mx-auto max-w-7xl">
          <loading v-if="loading" />
          
          <!-- Alerts Tab -->
          <div v-if="activeTab === 'alerts'">
            <div v-if="!got_alerts && !loading">
              {{ $t('There is no data to display.') }}
            </div>
            <div v-else class="grid grid-cols-1 sm:grid-cols-2 gap-5">
            <Link
              :key="warehouse.id"
              v-for="warehouse in alerts.warehouses"
              :href="route('alerts.list', warehouse.id)"
              class="p-4 border rounded-md hover:bg-gray-100"
            >
              <div class="flex items-start justify-between">
                <h2 class="mb-2 text-lg font-semibold leading-none text-gray-900 truncate">
                  {{ $t(warehouse.name) }} ({{ warehouse.code }})
                </h2>
                <span
                  class="flex items-center space-x-1 text-sm font-medium leading-none"
                  :class="(warehouse.alert / warehouse.stock_count) * 100 > 20 ? 'text-red-500' : 'text-yellow-500'"
                >
                  <icons name="down" />
                  <span>{{ $number((warehouse.alert / warehouse.stock_count) * 100) }}%</span>
                </span>
              </div>
              <p class="text-sm leading-none text-gray-600">{{ $t('x items are low in stock.', { x: warehouse.alert }) }}</p>
            </Link>
            <template v-if="alerts.draft">
              <template :key="draft" v-for="draft in Object.keys(alerts.draft)">
                <template v-if="draft != 'warehouses'">
                  <Link :href="route(draft + '.index', { draft: 'yes' })" class="p-4 border rounded-md hover:bg-gray-100">
                    <div class="flex items-start justify-between">
                      <h2 class="mb-2 text-lg font-semibold leading-none text-gray-900 truncate">
                        {{ $t($capitalize(draft)) }}
                      </h2>
                    </div>
                    <p class="text-sm leading-none text-gray-600">{{ $t('x records are still draft.', { x: alerts.draft[draft] }) }}</p>
                  </Link>
                </template>
              </template>
            </template>
          </div>
        </div>
          
          <!-- Approvals Tab -->
          <div v-if="activeTab === 'approvals'">
            <div v-if="!got_pending_approvals && !loading">
              {{ $t('There are no pending approvals.') }}
            </div>
            <div v-else class="grid grid-cols-1 sm:grid-cols-2 gap-5">
              <Link
                v-if="alerts.pendingApprovals?.checkins > 0"
                :href="route('checkins.index', { approval_status: 'pending' })"
                class="p-4 border rounded-md hover:bg-gray-100"
              >
                <div class="flex items-start justify-between">
                  <h2 class="mb-2 text-lg font-semibold leading-none text-gray-900 truncate">
                    {{ $t('Checkins') }}
                  </h2>
                  <span class="flex items-center space-x-1 text-sm font-medium leading-none text-orange-500">
                    <icons name="info" />
                    <span>{{ alerts.pendingApprovals.checkins }}</span>
                  </span>
                </div>
                <p class="text-sm leading-none text-gray-600">{{ $t('x checkins pending approval', { x: alerts.pendingApprovals.checkins }) }}</p>
              </Link>
              
              <Link
                v-if="alerts.pendingApprovals?.checkouts > 0"
                :href="route('checkouts.index', { approval_status: 'pending' })"
                class="p-4 border rounded-md hover:bg-gray-100"
              >
                <div class="flex items-start justify-between">
                  <h2 class="mb-2 text-lg font-semibold leading-none text-gray-900 truncate">
                    {{ $t('Checkouts') }}
                  </h2>
                  <span class="flex items-center space-x-1 text-sm font-medium leading-none text-orange-500">
                    <icons name="info" />
                    <span>{{ alerts.pendingApprovals.checkouts }}</span>
                  </span>
                </div>
                <p class="text-sm leading-none text-gray-600">{{ $t('x checkouts pending approval', { x: alerts.pendingApprovals.checkouts }) }}</p>
              </Link>
              
              <Link
                v-if="alerts.pendingApprovals?.transfers > 0"
                :href="route('transfers.index', { approval_status: 'pending' })"
                class="p-4 border rounded-md hover:bg-gray-100"
              >
                <div class="flex items-start justify-between">
                  <h2 class="mb-2 text-lg font-semibold leading-none text-gray-900 truncate">
                    {{ $t('Transfers') }}
                  </h2>
                  <span class="flex items-center space-x-1 text-sm font-medium leading-none text-orange-500">
                    <icons name="info" />
                    <span>{{ alerts.pendingApprovals.adjustments }}</span>
                  </span>
                </div>
                <p class="text-sm leading-none text-gray-600">{{ $t('x transfers pending approval', { x: alerts.pendingApprovals.transfers }) }}</p>
              </Link>
              
              <Link
                v-if="alerts.pendingApprovals?.adjustments > 0"
                :href="route('adjustments.index', { approval_status: 'pending' })"
                class="p-4 border rounded-md hover:bg-gray-100"
              >
                <div class="flex items-start justify-between">
                  <h2 class="mb-2 text-lg font-semibold leading-none text-gray-900 truncate">
                    {{ $t('Adjustments') }}
                  </h2>
                  <span class="flex items-center space-x-1 text-sm font-medium leading-none text-orange-500">
                    <icons name="info" />
                    <span>{{ alerts.pendingApprovals.adjustments }}</span>
                  </span>
                </div>
                <p class="text-sm leading-none text-gray-600">{{ $t('x adjustments pending approval', { x: alerts.pendingApprovals.adjustments }) }}</p>
              </Link>
              
              <Link
                v-if="alerts.pendingApprovals?.prices > 0"
                :href="route('prices.index', { approval_status: 'pending' })"
                class="p-4 border rounded-md hover:bg-gray-100"
              >
                <div class="flex items-start justify-between">
                  <h2 class="mb-2 text-lg font-semibold leading-none text-gray-900 truncate">
                    {{ $t('Price Approvals') }}
                  </h2>
                  <span class="flex items-center space-x-1 text-sm font-medium leading-none text-orange-500">
                    <icons name="info" />
                    <span>{{ alerts.pendingApprovals.prices }}</span>
                  </span>
                </div>
                <p class="text-sm leading-none text-gray-600">{{ $t('x price approvals pending', { x: alerts.pendingApprovals.prices }) }}</p>
              </Link>
            </div>
          </div>
        </section>
      </div>
    </div>
  </modal>
</template>

<script>
import Modal from '@/Jetstream/Modal.vue';
import Loading from '@/Shared/Loading.vue';
import { Link } from '@inertiajs/vue3';

export default {
  emits: ['close'],

  components: { Loading, Modal, Link },

  props: {
    show: {
      default: false,
    },
    maxWidth: {
      default: '2xl',
    },
    closeable: {
      default: true,
    },
  },

  data() {
    return {
      alerts: [],
      loading: true,
      activeTab: 'alerts',
    };
  },

  watch: {
    show: {
      immediate: true,
      handler(show) {
        if (show) {
          this.loading = true;
          axios
            .get('/alerts')
            .then(res => {
              console.log('Alerts response:', res.data);
              this.alerts = res.data;
            })
            .catch(err => {
              console.error('Error fetching alerts:', err);
            })
            .finally(() => (this.loading = false));
        }
      },
    },
  },

  computed: {
    got_alerts() {
      return this.alerts.warehouses ? this.alerts.warehouses.filter(w => w.alerts > 0) : this.alerts.draft ? true : false;
    },
    got_pending_approvals() {
      console.log('Computing got_pending_approvals:', this.alerts.pendingApprovals);
      return this.alerts.pendingApprovals && typeof this.alerts.pendingApprovals === 'object' && Object.values(this.alerts.pendingApprovals).some(count => count > 0);
    },
    totalPendingApprovals() {
      console.log('Computing totalPendingApprovals:', this.alerts.pendingApprovals);
      if (!this.alerts.pendingApprovals || typeof this.alerts.pendingApprovals !== 'object') return 0;
      return Object.values(this.alerts.pendingApprovals).reduce((total, count) => total + (count || 0), 0);
    },
  },

  methods: {
    close() {
      this.$emit('close');
    },
  },
};
</script>
