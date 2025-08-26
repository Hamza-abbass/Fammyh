<template>
  <admin-layout :title="$t(edit ? 'edit_x' : 'create_x', { x: $t('Activity') })">
    <tec-form-section @submitted="update">
      <template #title>
        <template v-if="edit">
          <div class="flex items-center">
            <Link class="text-blue-600 hover:text-blue-700" :href="route('business-activities.index')">{{ $t('Activities') }}</Link>
            <span class="text-blue-600 font-medium mx-2">/</span>
            {{ edit.name }}
          </div>
        </template>
        <template v-else>
          {{ $t('create_x', { x: $t('Activity') }) }}
        </template>
      </template>

      <template #description>{{
        edit ? $t('Update the record by modifying the details in the form below') : $t('Please fill the form below to add new record.')
      }}</template>

      <template #form>
        <trashed-message v-if="edit && edit.deleted_at" class="mb-6" @restore="restore">
          {{ $t('This record has been deleted.') }}
        </trashed-message>

        <div class="flex flex-col gap-6">
          <div class="flex flex-col lg:flex-row gap-6">
            <div class="flex flex-col gap-6 w-full lg:w-1/2">
              <text-input v-model="form.name" :error="$page.props.errors.name" :label="$t('Name')" />
              <text-input v-model="form.code" :error="$page.props.errors.code" :label="$t('Code')" />
            </div>
            <div class="flex flex-col gap-6 w-full lg:w-1/2">
              <textarea-input v-model="form.description" :error="$page.props.errors.description" :label="$t('Description')" />
            </div>
          </div>
        </div>
      </template>

      <template #actions>
        <div class="w-full flex items-center justify-between">
          <template v-if="edit">
            <button
              type="button"
              @click="destroy"
              v-if="!edit.deleted_at"
              class="text-red-600 px-4 py-2 rounded-sm border-2 border-transparent hover:border-gray-300 focus:outline-hidden focus:border-gray-300"
            >
              {{ $t('delete_x', { x: $t('Activity') }) }}
            </button>
            <button
              v-else
              type="button"
              @click="deletePermanently"
              class="text-red-600 px-4 py-2 rounded-sm border-2 border-transparent hover:border-gray-300 focus:outline-hidden focus:border-gray-300"
            >
              {{ $t('Permanently') }}
            </button>
          </template>
          <div v-else></div>
          <div class="flex items-center">
            <tec-action-message :on="form.recentlySuccessful" class="mx-3">{{ $t('Saved.') }}</tec-action-message>
            <loading-button type="submit" :loading="form.processing" :disabled="form.processing">{{ $t('Save') }}</loading-button>
          </div>
        </div>
      </template>
    </tec-form-section>

    <!-- Delete Confirmation Modal -->
    <Dialog
      :show="confirm"
      :close="closeModal"
      :action="deleteActivity"
      action-type="delete"
      title="Delete Activity?"
      action-text="Delete Activity"
      :content="$t('Are you sure you want to delete the record?')"
    />

    <!-- Permanently Delete Confirmation Modal -->
    <Dialog
      :show="permanent"
      :close="closePermanentModal"
      :action="deleteActivityPermanently"
      action-type="delete"
      title="Permanently Delete Activity?"
      action-text="Permanently Delete Activity"
      :content="$t('Are you sure you want to permanently delete the record? This action cannot be undone.')"
    />

    <!-- Restore Confirmation Modal -->
    <Dialog
      :show="restoreConf"
      :action="restoreActivity"
      title="Restore Activity!"
      :close="closeRestoreModal"
      action-text="Restore Activity"
      :content="$t('Are you sure you want to restore the record?')"
    />
  </admin-layout>
</template>

<script>
import { Link } from '@inertiajs/vue3';
import Dialog from '@/Shared/Dialog.vue';
import TextInput from '@/Shared/TextInput.vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import LoadingButton from '@/Shared/LoadingButton.vue';
import TextareaInput from '@/Shared/TextareaInput.vue';
import TecFormSection from '@/Jetstream/FormSection.vue';
import TecActionMessage from '@/Jetstream/ActionMessage.vue';
import TrashedMessage from '@/Shared/TrashedMessage.vue';

export default {
  props: ['edit'],

  components: {
    Link,
    Dialog,
    TextInput,
    AdminLayout,
    LoadingButton,
    TextareaInput,
    TecFormSection,
    TecActionMessage,
    TrashedMessage,
  },

  data() {
    return {
      confirm: false,
      permanent: false,
      restoreConf: false,
      form: this.$inertia.form({
        _method: this.edit ? 'put' : 'post',
        name: this.edit ? this.edit.name : '',
        code: this.edit ? this.edit.code : '',
        description: this.edit ? this.edit.description : '',
      }),
    };
  },

  methods: {
    update() {
      this.form.post(this.edit ? this.route('business-activities.update', this.edit.id) : this.route('business-activities.store'), {
        preserveScroll: true,
      });
    },

    destroy() {
      this.confirm = true;
    },

    deleteActivity() {
      this.$inertia.delete(this.route('business-activities.destroy', this.edit.id), {
        onSuccess: () => this.closeModal(),
      });
    },

    closeModal() {
      this.confirm = false;
    },

    deletePermanently() {
      this.permanent = true;
    },

    deleteActivityPermanently() {
      this.$inertia.delete(this.route('business-activities.destroy.permanently', this.edit.id), {
        onSuccess: () => this.closePermanentModal(),
      });
    },

    closePermanentModal() {
      this.permanent = false;
    },

    restore() {
      this.restoreConf = true;
    },

    restoreActivity() {
      this.$inertia.put(this.route('business-activities.restore', this.edit.id), {
        onSuccess: () => this.closeRestoreModal(),
      });
    },

    closeRestoreModal() {
      this.restoreConf = false;
    },
  },
};
</script>
