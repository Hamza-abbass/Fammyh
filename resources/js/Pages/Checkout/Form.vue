<template>
  <admin-layout :title="$t(edit ? 'edit_x' : 'create_x', { x: $t('Checkout') })">
    <tec-form-section @submitted="submit">
      <template #title>
        <template v-if="edit">
          <div class="flex items-center">
            <Link class="text-blue-600 hover:text-blue-700" :href="route('checkouts.index')">{{ $t('Checkouts') }}</Link>
            <span class="text-blue-600 font-medium mx-2">/</span>
            {{ $t('Checkout') }} ({{ edit.reference }})
          </div>
        </template>
        <template v-else>
          {{ $t('create_x', { x: $t('Checkout') }) }}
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
              <text-input type="date" v-model="form.date" :error="$page.props.errors.date" :label="$t('Date')" />
              <text-input 
                readonly 
                class="bg-gray-50" 
                v-model="form.reference" 
                :error="$page.props.errors.reference" 
                :label="$t('Reference')" 
              />
              <template v-if="!$super && $user.warehouse_id">
                <text-input
                  disabled
                  readonly
                  :label="$t('Warehouse')"
                  :modelValue="warehouses.find(w => w.id == $user.warehouse_id)?.name"
                />
              </template>
              <template v-else>
                <auto-complete
                  json
                  id="warehouse"
                  :label="$t('Warehouse')"
                  :suggestions="warehouses"
                  v-model="form.warehouse_id"
                  :error="$page.props.errors.warehouse_id"
                />
              </template>
              
              <!-- Notes -->
              <text-input
                id="sup_location"
                type="text"
                :label="$t('Notes')"
                v-model="form.sup_location"
                :error="$page.props.errors.sup_location"
                :placeholder="$t('Enter notes or additional information')"
                class="mt-4"
              />
              
              <!-- Duration -->
              <text-input
                id="duration"
                type="text"
                :label="$t('Duration (H:MM)')"
                v-model="form.duration"
                :error="$page.props.errors.duration"
                placeholder="1:30"
              />
            </div>
            <div class="flex flex-col gap-6 w-full lg:w-1/2">
              <!-- Category Selection -->
              <select-input
                id="category"
                :label="$t('Category')"
                v-model="form.category_id"
                :error="$page.props.errors.category_id"
              >
                <option value="">{{ $t('Select Category') }}</option>
                <option
                  v-for="category in categories"
                  :key="category.id"
                  :value="category.id"
                >
                  {{ category.name }} ({{ category.code }})
                </option>
              </select-input>
              
              <select-input
                id="activity"
                :label="$t('Activity Type')"
                v-model="form.activity_id"
                :error="$page.props.errors.activity_id"
              >
                <option value="">{{ $t('Select Activity Type') }}</option>
                <option
                  v-for="activity in activities"
                  :key="activity.id"
                  :value="activity.id"
                >
                  {{ activity.name }} ({{ activity.code }})
                </option>
              </select-input>
              
              <!-- Floor and Area Selection Row -->
              <div class="flex flex-col lg:flex-row gap-6">
                <!-- Floor Selection -->
                <div class="w-full lg:w-1/2">
                  <auto-complete
                    json
                    id="floor"
                    :label="$t('Floor')"
                    :suggestions="filteredFloors"
                    v-model="form.floor_id"
                    :error="$page.props.errors.floor_id"
                    :placeholder="form.warehouse_id ? $t('Select Floor') : $t('Select Location first')"
                    :disabled="!form.warehouse_id"
                    :class="!form.warehouse_id ? 'opacity-50 cursor-not-allowed' : ''"
                  />
                  <p v-if="!form.warehouse_id" class="mt-1 text-sm text-gray-500">
                    {{ $t('Please select a Location first') }}
                  </p>
                  <p v-else-if="filteredFloors.length === 0" class="mt-1 text-sm text-yellow-600">
                    {{ $t('No floors available for this location') }}
                  </p>
                  <p v-else class="mt-1 text-sm text-gray-500">
                    {{ filteredFloors.length }} {{ $t('floor(s) available') }}
                  </p>
                </div>
                
                <!-- Area Selection -->
                <div class="w-full lg:w-1/2">
                  <auto-complete
                    json
                    id="area"
                    :label="$t('Area')"
                    :suggestions="filteredAreas"
                    v-model="form.area_id"
                    :error="$page.props.errors.area_id"
                    :placeholder="getAreaPlaceholder()"
                    :disabled="!form.warehouse_id || !form.floor_id"
                    :class="(!form.warehouse_id || !form.floor_id) ? 'opacity-50 cursor-not-allowed' : ''"
                  />
                  <p v-if="!form.warehouse_id" class="mt-1 text-sm text-gray-500">
                    {{ $t('Please select a Location first') }}
                  </p>
                  <p v-else-if="!form.floor_id" class="mt-1 text-sm text-gray-500">
                    {{ $t('Please select a Floor first') }}
                  </p>
                  <p v-else-if="filteredAreas.length === 0" class="mt-1 text-sm text-yellow-600">
                    {{ $t('No areas available for this floor') }}
                  </p>
                  <p v-else class="mt-1 text-sm text-gray-500">
                    {{ filteredAreas.length }} {{ $t('area(s) available') }}
                  </p>
                </div>
              </div>
              

              




              









            


            </div>
          </div>
          <div class="p-4 md:px-6 bg-gray-50 -mx-4 md:-mx-6">
            <auto-complete
              keep-focus
              reset-search
              :json="false"
              id="add-item"
              @change="itemSelected"
              :suggestions="route('items.search')"
              :placeholder="$t('Scan barcode or search items')"
              :defaultText="$t('Scan barcode or search items for next')"
            />

            <div v-if="smallScreen" class="pt-4">
                              <div
                  v-if="form.items.length === 0"
                  class="-mx-4 md:-mx-6 -mb-4 p-4 bg-blue-50 border-blue-200 rounded-md"
                >
                  <div class="text-blue-800 text-sm">
                    {{ $t('No items added yet. You can add items by searching or scanning barcodes, or save the checkout without items.') }}
                  </div>
                  <div v-if="$page.props.errors.items" class="text-red-600 mt-2">{{ $page.props.errors.items }}</div>
                </div>
              <div v-else>
                <div
                  :key="item.id"
                  v-for="(item, ii) in form.items"
                  class="-mx-4 -mb-6 p-4 md:-mx-6 border-b border-blue-100"
                  :class="{
                    'bg-blue-50': ii % 2 == 0,
                    'bg-indigo-50': ii % 2 != 0,
                    error:
                      $page.props.errors['items.' + ii + '.variation_id'] ||
                      $page.props.errors['items.' + ii + '.quantity'] ||
                      $page.props.errors['items.' + ii + '.weight'],
                  }"
                >
                  <h4 class="text-base font-bold" :class="{ '-mb-4': item.has_variants }">{{ item.name }} ({{ item.code }})</h4>
                  <template v-if="item.has_variants && item.variants.length && item.selected.variations">
                    <div v-for="v in item.selected.variations" :key="v.sku">
                      <span class="mt-8 block" v-html="$meta(v.meta)" />
                      <div class="w-full block sm:flex items-center justify-stretch gap-4">
                        <div class="mt-4 grow flex items-center gap-4">
                          <div class="w-1/4">
                            <div class="text-sm text-gray-700">{{ categories.find(c => c.id === form.category_id)?.name }} ({{ categories.find(c => c.id === form.category_id)?.code }})</div>
                          </div>
                          <text-input
                            type="number"
                            v-model="v.weight"
                            :label="$t('Weight')"
                            class="w-1/4"
                            v-if="$settings.track_weight == 1 && item.track_weight == 1"
                          />
                          <div class="w-1/4">
                            <select-input :label="$t('Unit')" v-model="v.unit_id" class="w-full">
                              <option :value="item.unit.id">{{ item.unit.name }}</option>
                              <template v-if="item.unit.subunits && item.unit.subunits.length">
                                <option v-for="sub in item.unit.subunits" :key="sub.id" :value="sub.id">{{ sub.name }}</option>
                              </template>
                            </select-input>
                          </div>
                          <text-input :label="$t('Quantity')" type="number" v-model="v.quantity" class="w-1/4" />
                        </div>
                      </div>
                    </div>
                  </template>
                  <template v-else>
                    <div class="w-full block sm:flex items-center justify-stretch gap-4">
                      <div class="mt-4 grow flex items-center gap-4">
                        <div class="w-1/4">
                          <div class="text-sm text-gray-700">{{ categories.find(c => c.id === form.category_id)?.name }} ({{ categories.find(c => c.id === form.category_id)?.code }})</div>
                        </div>
                        <text-input
                          type="number"
                          :label="$t('Weight')"
                          v-model="item.weight"
                          class="w-1/4"
                          v-if="$settings.track_weight == 1 && item.track_weight == 1"
                        />
                        <div class="w-1/4">
                          <select-input :label="$t('Unit')" v-model="item.unit_id" class="w-full">
                            <option :value="item.unit.id">{{ item.unit.name }}</option>
                            <template v-if="item.unit.subunits && item.unit.subunits.length">
                              <option v-for="sub in item.unit.subunits" :key="sub.id" :value="sub.id">{{ sub.name }}</option>
                            </template>
                          </select-input>
                        </div>
                        <text-input :label="$t('Quantity')" type="number" v-model="item.quantity" class="w-1/4" />
                      </div>
                    </div>
                  </template>
                  <div class="mt-4">
                    <div v-if="$page.props.errors['items.' + ii + '.variation_id']" class="text-red-600 pt-1 rounded-md">
                      {{ $page.props.errors['items.' + ii + '.variation_id'].split('when').shift() }}.
                    </div>
                    <div v-if="$page.props.errors['items.' + ii + '.quantity']" class="text-red-600 pt-1 rounded-md">
                      {{ $page.props.errors['items.' + ii + '.quantity'] }}
                    </div>
                    <div v-if="$page.props.errors['items.' + ii + '.weight']" class="text-red-600 pt-1 rounded-md">
                      {{ $page.props.errors['items.' + ii + '.weight'].split('when').shift() }}.
                    </div>
                  </div>
                </div>
              </div>
            </div>
            <div v-else class="bg-white mt-4 rounded-md shadow-sm overflow-x-auto">
              <table class="w-full">
                <thead>
                  <tr class="text-left font-bold">
                    <th class="px-2 lg:pl-6 py-4 w-4"><icons name="trash" /></th>
                    <th class="px-2 lg:px-6 py-4">{{ $t('Item') }}</th>
                    <th class="px-2 lg:px-6 py-4 text-center w-32 xl:w-56">{{ $t('Category') }}</th>
                    <th class="px-2 lg:px-6 py-4 text-center" :class="$settings.track_weight ? 'w-32 xl:w-56' : 'w-px'">
                      <span v-if="$settings.track_weight">{{ $t('Weight') }}</span>
                    </th>
                    <th class="px-2 lg:px-6 py-4 text-center w-32 xl:w-56">{{ $t('Unit') }}</th>
                    <th class="px-2 lg:px-6 py-4 text-center w-32 xl:w-56">
                      <div>{{ $t('Price') }}</div>
                      <div class="text-xs text-gray-500">{{ $t('Current/Original') }}</div>
                    </th>
                    <th class="px-2 lg:px-6 py-4 text-center w-32 xl:w-56">{{ $t('Quantity') }}</th>
                    <th class="px-2 lg:px-6 py-4 text-center w-32 xl:w-56">{{ $t('Total') }}</th>
                  </tr>
                </thead>
                <template v-if="form.items.length">
                  <template v-for="(item, ii) in form.items" :key="item.id">
                    <template v-if="item.selected && item.selected.variations && item.selected.variations.length">
                      <tbody class="group">
                        <tr
                          class="group-hover:bg-gray-100 focus-within:bg-gray-100"
                          :class="{
                            error:
                              $page.props.errors['items.' + ii + '.variation_id'] ||
                              $page.props.errors['items.' + ii + '.quantity'] ||
                              $page.props.errors['items.' + ii + '.weight'],
                          }"
                        >
                          <td class="border-t">
                            <div class="px-2 lg:pl-6 pb-2 focus:text-indigo-500"></div>
                          </td>
                          <td class="border-t" colspan="4">
                            <div class="px-2 lg:px-6 py-2 focus:text-indigo-500">
                              <!-- <button
                                type="button"
                                class="w-full text-left rounded-md transition-all hover:bg-blue-100 -my-1 py-1 hover:pl-5 focus:outline-hidden focus:ring-3 focus:ring-gray-300 focus:bg-blue-100"
                              > -->
                              <h4 class="w-full lg:w-auto font-bold">
                                <span class="text-base">{{ item.name }} ({{ item.code }})</span>
                              </h4>
                              <!-- </button> -->
                            </div>
                          </td>
                        </tr>
                        <tr
                          :key="variation.id"
                          v-for="(variation, vi) in item.selected.variations"
                          class="group-hover:bg-gray-100 focus-within:bg-gray-100"
                          :class="{
                            error:
                              $page.props.errors['items.' + ii + '.variation_id'] ||
                              $page.props.errors['items.' + ii + '.quantity'] ||
                              $page.props.errors['items.' + ii + '.weight'],
                          }"
                        >
                          <td>
                            <div class="px-2 lg:pl-6 pb-2 focus:text-indigo-500">
                              <button
                                type="button"
                                @click="removeItem(item, ii, vi)"
                                class="text-red-400 hover:text-red-600 w-5 h-5 flex items-center justify-center"
                              >
                                <icons name="trash" />
                              </button>
                            </div>
                          </td>
                          <td>
                            <div class="px-2 lg:px-6 pb-2 focus:text-indigo-500">
                              <div v-html="$meta(variation.meta)"></div>
                            </div>
                          </td>
                          <td>
                            <div class="px-2 xl:px-6 pb-2 text-right">
                              <div class="text-sm text-gray-700 py-2">{{ categories.find(c => c.id === form.category_id)?.name }} ({{ categories.find(c => c.id === form.category_id)?.code }})</div>
                            </div>
                          </td>
                          <td>
                            <div class="px-2 xl:px-6 pb-2 text-right" v-if="$settings.track_weight == 1 && item.track_weight == 1">
                              <text-input type="number" v-model="variation.weight" size="small" class="w-full block" />
                            </div>
                          </td>
                          <td>
                            <div class="px-2 xl:px-6 pb-2 text-right" v-if="item.unit">
                              <select-input v-model="variation.unit_id" size="small" class="w-full block">
                                <option :value="item.unit.id">{{ item.unit.name }}</option>
                                <template v-if="item.unit.subunits && item.unit.subunits.length">
                                  <option v-for="sub in item.unit.subunits" :key="sub.id" :value="sub.id">{{ sub.name }}</option>
                                </template>
                              </select-input>
                            </div>
                          </td>
                          <td>
                            <div class="px-2 xl:px-6 pb-2 text-right">
                              <text-input type="number" step="0.01" v-model="variation.price" size="small" class="w-full block" />
                              <div class="text-xs text-gray-500 mt-1">
                                {{ $t('Original') }}: {{ variation.stored_price || 0 }}
                              </div>
                            </div>
                          </td>
                          <td>
                            <div class="px-2 xl:px-6 pb-2 text-right">
                              <text-input type="number" v-model="variation.quantity" size="small" class="w-full block" />
                            </div>
                          </td>
                          <td>
                            <div class="px-2 xl:px-6 pb-2 text-right font-semibold">
                              {{ formatCurrency((variation.price || 0) * (variation.quantity || 0)) }}
                            </div>
                          </td>
                        </tr>
                        <tr
                          v-if="
                            $page.props.errors['items.' + ii + '.variation_id'] ||
                            $page.props.errors['items.' + ii + '.quantity'] ||
                            $page.props.errors['items.' + ii + '.weight']
                          "
                          class="group-hover:bg-gray-100 focus-within:bg-gray-100"
                          :class="{
                            error:
                              $page.props.errors['items.' + ii + '.variation_id'] ||
                              $page.props.errors['items.' + ii + '.quantity'] ||
                              $page.props.errors['items.' + ii + '.weight'],
                          }"
                        >
                          <td>
                            <div class="px-2 lg:pl-6 pb-2 focus:text-indigo-500"></div>
                          </td>
                          <td colspan="4">
                            <div class="px-2 lg:px-6 pb-2 focus:text-indigo-500">
                              <div v-if="$page.props.errors['items.' + ii + '.variation_id']" class="text-red-600 pt-1 rounded-md">
                                {{ $page.props.errors['items.' + ii + '.variation_id'].split('when').shift() }}.
                              </div>
                              <div v-if="$page.props.errors['items.' + ii + '.quantity']" class="text-red-600 pt-1 rounded-md">
                                {{ $page.props.errors['items.' + ii + '.quantity'] }}
                              </div>
                              <div v-if="$page.props.errors['items.' + ii + '.weight']" class="text-red-600 pt-1 rounded-md">
                                {{ $page.props.errors['items.' + ii + '.weight'].split('when').shift() }}.
                              </div>
                            </div>
                          </td>
                        </tr>
                      </tbody>
                    </template>
                    <tbody v-else>
                      <tr
                        class="hover:bg-gray-100 focus-within:bg-gray-100"
                        :class="{
                          error:
                            $page.props.errors['items.' + ii + '.variation_id'] ||
                            $page.props.errors['items.' + ii + '.quantity'] ||
                            $page.props.errors['items.' + ii + '.weight'],
                        }"
                      >
                        <td class="border-t">
                          <div class="px-2 lg:pl-6 py-2 focus:text-indigo-500">
                            <button
                              type="button"
                              @click="removeItem(item, ii)"
                              class="text-red-400 hover:text-red-600 w-5 h-5 flex items-center justify-center"
                            >
                              <icons name="trash" />
                            </button>
                          </div>
                        </td>
                        <td class="border-t">
                          <div class="px-2 lg:px-6 py-2 focus:text-indigo-500">
                            <!-- <button
                            type="button"
                            class="w-full text-left rounded-md hover:bg-blue-100 -m-1 p-1 lg:-mx-5 lg:px-5 focus:outline-hidden focus:ring-3 focus:ring-gray-300 focus:bg-blue-100"
                          > -->
                            <h4 class="w-full lg:w-auto">
                              <span class="text-base">{{ item.name }} ({{ item.code }})</span>
                            </h4>
                            <!-- </button> -->

                            <div v-if="$page.props.errors['items.' + ii + '.variation_id']" class="text-red-600 pt-1 rounded-md">
                              {{ $page.props.errors['items.' + ii + '.variation_id'].split('when').shift() }}.
                            </div>
                            <div v-if="$page.props.errors['items.' + ii + '.quantity']" class="text-red-600 pt-1 rounded-md">
                              {{ $page.props.errors['items.' + ii + '.quantity'] }}
                            </div>
                            <div v-if="$page.props.errors['items.' + ii + '.weight']" class="text-red-600 pt-1 rounded-md">
                              {{ $page.props.errors['items.' + ii + '.weight'].split('when').shift() }}.
                            </div>
                          </div>
                        </td>
                        <td class="border-t">
                          <div class="px-2 xl:px-6 py-2 text-right">
                            <div class="text-sm text-gray-700 py-2">{{ categories.find(c => c.id === form.category_id)?.name }} ({{ categories.find(c => c.id === form.category_id)?.code }})</div>
                          </div>
                        </td>
                        <td class="border-t">
                          <div class="px-2 xl:px-6 py-2 text-right" v-if="$settings.track_weight == 1 && item.track_weight == 1">
                            <text-input type="number" v-model="item.weight" size="small" class="w-full block" />
                          </div>
                        </td>
                        <td class="border-t">
                          <div class="px-2 xl:px-6 py-2 text-right" v-if="item.unit">
                            <select-input v-model="item.unit_id" size="small" class="w-full block">
                              <option :value="item.unit.id">{{ item.unit.name }}</option>
                              <template v-if="item.unit.subunits && item.unit.subunits.length">
                                <option v-for="sub in item.unit.subunits" :key="sub.id" :value="sub.id">{{ sub.name }}</option>
                              </template>
                            </select-input>
                          </div>
                        </td>
                                                  <td class="border-t">
                            <div class="px-2 xl:px-6 py-2 text-right">
                              <text-input type="number" step="0.01" v-model="item.price" size="small" class="w-full block" />
                              <div class="text-xs text-gray-500 mt-1">
                                {{ $t('Original') }}: {{ item.stored_price || 0 }}
                              </div>
                            </div>
                          </td>
                          <td class="border-t">
                            <div class="px-2 xl:px-6 py-2 text-right">
                              <text-input type="number" v-model="item.quantity" size="small" class="w-full block" />
                            </div>
                          </td>
                          <td class="border-t">
                            <div class="px-2 xl:px-6 py-2 text-right font-semibold">
                              {{ formatCurrency((item.price || 0) * (item.quantity || 0)) }}
                            </div>
                          </td>
                      </tr>
                    </tbody>
                  </template>
                </template>
                <tbody v-if="form.items.length === 0">
                  <tr>
                    <td class="border-t px-2 lg:px-6 py-4 bg-blue-50 border-blue-200" colspan="8">
                      <div class="text-blue-800 text-sm text-center">
                        {{ $t('No items added yet. You can add items by searching or scanning barcodes, or save the checkout without items.') }}
                      </div>
                      <div v-if="$page.props.errors.items" class="text-red-600 mt-2 text-center">{{ $page.props.errors.items }}</div>
                    </td>
                  </tr>
                </tbody>
                <!-- Total Summary -->
                <tfoot>
                  <tr class="bg-gray-50">
                    <td class="border-t" colspan="6"></td>
                    <td class="border-t px-2 lg:px-6 py-4 text-right font-bold">
                      {{ $t('Total Quantity') }}:
                      <span class="ml-2">{{ totalQuantity }}</span>
                    </td>
                    <td class="border-t px-2 lg:px-6 py-4 text-right font-bold">
                      {{ $t('Total Amount') }}:
                      <span class="ml-2">{{ formatCurrency(totalAmount) }}</span>
                    </td>
                  </tr>
                </tfoot>
              </table>
            </div>
          </div>
          <div>
            <label for="file-upload" class="font-medium text-gray-700">{{ $t('Attachments') }}</label>
            <div v-if="edit && edit.attachments && edit.attachments.length" class="print:hidden py-4 w-full">
              <ul role="list" class="border border-gray-200 rounded-md divide-y divide-gray-200">
                <li
                  v-for="attachment in edit.attachments"
                  :key="attachment.id"
                  class="pl-3 pr-4 py-3 flex items-center justify-between text-sm"
                >
                  <div class="w-0 flex-1 flex items-center">
                    <icons name="clip" class="shrink-0 h-5 w-5 text-gray-400" />
                    <span class="ml-2 flex-1 w-0 truncate"> {{ attachment.title }} </span>
                  </div>
                  <div class="ml-4 shrink-0 flex items-center gap-4">
                    <a class="font-medium text-indigo-600 hover:text-indigo-500" :href="route('media.download', attachment.id)">
                      {{ $t('Download') }}
                    </a>
                    <button class="font-medium text-red-600 hover:text-red-500" @click="deleteAttachment(attachment.id)">
                      {{ $t('Delete') }}
                    </button>
                  </div>
                </li>
              </ul>
            </div>
            <div
              :class="$page.props.errors.excel ? 'border-red-500' : 'border-gray-300'"
              class="mt-1 flex justify-center px-6 py-3 border-2 border-dashed rounded-md"
            >
              <div class="space-y-1 text-center">
                <div class="flex items-center justify-center text-gray-600">
                  <label
                    for="file-upload"
                    class="relative cursor-pointer bg-white rounded-md font-medium text-indigo-600 hover:text-indigo-500 focus-within:outline-hidden focus-within:ring-2 focus-within:ring-offset-2 focus-within:ring-gray-300"
                  >
                    <span v-if="files.length" class="font-semibold">{{ $t('Add more files') }}</span>
                    <span v-else class="font-semibold">{{ $t('Select files') }}</span>
                    <input
                      multiple
                      ref="file"
                      type="file"
                      class="sr-only"
                      id="file-upload"
                      name="file-upload"
                      @change="updateFile"
                      accept=".png,.jpg,.jpeg,.pdf,.doc,.docx,.xls,.xlsx,.zip"
                    />
                  </label>
                  <p class="pl-1">{{ $t('or drag and drop') }}</p>
                </div>
                <div class="text-sm text-gray-700">
                  <div>
                    {{ $t('You can select .png, .jpg, .pdf, .docx, .xlsx & .zip files.') }}
                  </div>
                </div>
                <div v-if="files.length" class="inline-block pt-4">
                  <div class="px-3 py-1 rounded-md border font-bold text-base">
                    {{ $t('Selected Files') }}:
                    <div class="text-left" v-for="(f, fi) in files" :key="fi">{{ fi + 1 }}. {{ f }}</div>
                  </div>
                </div>
                <div v-if="$page.props.errors.excel" class="mt-4 pt-2 text-red-600 rounded-md">
                  {{ $page.props.errors.files }}
                </div>
              </div>
            </div>
          </div>
          <textarea-input v-model="form.details" :error="$page.props.errors.details" :label="$t('Details')" />
          <div>
            <check-box
              id="draft"
              class="mb-2"
              v-model:checked="form.draft"
              v-if="!edit || edit.draft == 1"
              :error="$page.props.errors.draft"
              :label="$t('This record is draft')"
            />
          </div>

          <!-- Approval Status Display -->
          <div v-if="edit && edit.approved_by" class="mt-4 p-4 bg-green-50 border border-green-200 rounded-md">
            <div class="flex items-center">
              <div class="flex-shrink-0">
                <svg class="h-5 w-5 text-green-400" viewBox="0 0 20 20" fill="currentColor">
                  <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                </svg>
              </div>
              <div class="ml-3">
                <p class="text-sm font-medium text-green-800">
                  {{ $t('Approved') }}
                </p>
                <p class="text-sm text-green-700">
                  {{ $t('Approved by') }}: {{ edit.approved_by_name || 'Unknown' }} 
                  {{ edit.approved_at ? `on ${$formatJSDate(edit.approved_at)}` : '' }}
                </p>
              </div>
            </div>
          </div>

          <div v-else-if="edit && approvalStatus && approvalStatus.status === 'pending'" class="mt-4 p-4 bg-yellow-50 border border-yellow-200 rounded-md">
            <div class="flex items-center">
              <div class="flex-shrink-0">
                <svg class="h-5 w-5 text-yellow-400" viewBox="0 0 20 20" fill="currentColor">
                  <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                </svg>
              </div>
              <div class="ml-3">
                <p class="text-sm font-medium text-yellow-800">
                  {{ $t('Pending Approval') }}
                </p>
                <p class="text-sm text-yellow-700">
                  {{ $t('Waiting for approval from') }}: {{ approvalStatus.approver_role }}
                </p>
                <p class="text-sm text-yellow-700">
                  {{ $t('Requested by') }}: {{ approvalStatus.requested_by }} 
                  {{ approvalStatus.requested_at ? `on ${$formatJSDate(approvalStatus.requested_at)}` : '' }}
                </p>
              </div>
            </div>
          </div>

          <div v-else-if="edit && approvalStatus && approvalStatus.status === 'rejected'" class="mt-4 p-4 bg-red-50 border border-red-200 rounded-md">
            <div class="flex items-center">
              <div class="flex-shrink-0">
                <svg class="h-5 w-5 text-red-400" viewBox="0 0 20 20" fill="currentColor">
                  <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
                </svg>
              </div>
              <div class="ml-3">
                <p class="text-sm font-medium text-red-800">
                  {{ $t('Rejected') }}
                </p>
                <p class="text-sm text-red-700">
                  {{ approvalStatus.notes || $t('No rejection reason provided') }}
                </p>
              </div>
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
              {{ $t('delete_x', { x: $t('Checkout') }) }}
            </button>
            <button
              v-else
              type="button"
              @click="deletePermanently"
              class="text-red-600 px-4 py-2 rounded-sm border-2 border-transparent hover:border-gray-300 focus:outline-hidden focus:border-gray-300"
            >
              {{ $t('delete_x', { x: $t('Permanently') }) }}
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

    <!-- Select Variation Modal -->
    <select-variant-modal
      v-if="select_variant"
      :show="select_variant"
      :nf="unknown_variation"
      :variants="item.variants"
      @selected="variantSelected"
      @close="select_variant = false"
    />

    <!-- Delete User Confirmation Modal -->
    <Dialog
      max-width="md"
      :show="permanent"
      action-type="delete"
      title="Delete Checkout?"
      :close="closePermanentModal"
      action-text="Delete Permanently"
      :action="deleteCategoryPermanently"
      :content="`<p class='mb-2'>${$t('Are you sure you want to delete the record permanently?')}</p>
        <p>${$t('Once deleted, all of its resources and data will be permanently deleted.')}</p>`"
    />

    <!-- Delete Account Confirmation Modal -->
    <Dialog
      :show="confirm"
      :close="closeModal"
      :action="deleteItem"
      action-type="delete"
      title="Delete Checkout?"
      action-text="Delete Checkout"
      :content="$t('Are you sure you want to delete the record?')"
    />

    <!-- Restore Account Confirmation Modal -->
    <Dialog
      :show="restoreConf"
      :action="restoreItem"
      title="Restore Checkout!"
      :close="closeRestoreModal"
      action-text="Restore Checkout"
      :content="$t('Are you sure you want to restore the record?')"
    />
  </admin-layout>
</template>

<script>
import _isEqual from 'lodash/isEqual';
import throttle from 'lodash/throttle';
import Dialog from '@/Shared/Dialog.vue';
import CheckBox from '@/Shared/CheckBox.vue';
import TextInput from '@/Shared/TextInput.vue';
import SelectInput from '@/Shared/SelectInput.vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import AutoComplete from '@/Shared/AutoComplete.vue';
import LoadingButton from '@/Shared/LoadingButton.vue';
import TextareaInput from '@/Shared/TextareaInput.vue';
import TecFormSection from '@/Jetstream/FormSection.vue';
import TrashedMessage from '@/Shared/TrashedMessage.vue';
import TecActionMessage from '@/Jetstream/ActionMessage.vue';
import SelectVariantModal from '@/Shared/SelectVariantModal.vue';
import TecSecondaryButton from '@/Jetstream/SecondaryButton.vue';

export default {
        props: ['edit', 'contacts', 'suppliers', 'warehouses', 'floors', 'areas', 'activities','categories', 'nextReference'],

  components: {
    Dialog,
    CheckBox,
    TextInput,
    SelectInput,
    AdminLayout,
    AutoComplete,
    LoadingButton,
    TextareaInput,
    TecFormSection,
    TrashedMessage,
    TecActionMessage,
    SelectVariantModal,
    TecSecondaryButton,
  },

  data() {
    return {
      files: [],
      item: null,
      confirm: false,
      selected: false,
      permanent: false,
      restoreConf: false,
      select_variant: false,
      unknown_variation: null,
      wIW: window.innerWidth,
      approvalStatus: null,
      form: this.$inertia.form({
        _method: this.edit ? 'PUT' : 'POST',
        items: [],
        attachments: null,
        details: this.edit ? this.edit.details : null,
        draft: this.edit ? this.edit.draft == 1 : false,
        reference: this.edit ? this.edit.reference : this.nextReference,
        contact_id: this.edit ? this.edit.contact_id : 1,
        supplier_id: this.edit ? this.edit.supplier_id : null,
        date: this.edit ? this.edit.date : this.$formatJSDate(new Date()),
        warehouse_id: this.edit ? this.edit.warehouse_id : this.$super ? null : this.$user?.warehouse_id,
        floor_id: this.edit ? this.edit.floor_id : null,
        area_id: this.edit ? this.edit.area_id : null,
        sup_location: this.edit ? this.edit.sup_location : null,
        activity_id: this.edit ? this.edit.activity_id : null,
        category_id: this.edit ? this.edit.category_id : null,
        duration: this.edit ? this.edit.duration : null,
      }),
    };
  },

  computed: {
    smallScreen() {
      return this.wIW < 1024;
    },
    totalAmount() {
      let total = 0;
      if (this.form.items && this.form.items.length > 0) {
        this.form.items.forEach(item => {
          if (item.selected && item.selected.variations && item.selected.variations.length) {
            // Handle variations
            item.selected.variations.forEach(variation => {
              total += (variation.price || 0) * (variation.quantity || 0);
            });
          } else {
            // Handle regular items
            total += (item.price || 0) * (item.quantity || 0);
          }
        });
      }
      return total;
    },
    totalQuantity() {
      let total = 0;
      if (this.form.items && this.form.items.length > 0) {
        this.form.items.forEach(item => {
          if (item.selected && item.selected.variations && item.selected.variations.length) {
            // Handle variations
            item.selected.variations.forEach(variation => {
              total += parseFloat(variation.quantity || 0);
            });
          } else {
            // Handle regular items
            total += parseFloat(item.quantity || 0);
          }
        });
      }
      return total;
    },
    
    filteredFloors() {
      if (!this.form.warehouse_id) {
        return [];
      }
      return this.floors.filter(floor => floor.warehouse_id == this.form.warehouse_id);
    },
    
    filteredAreas() {
      if (!this.form.warehouse_id || !this.form.floor_id) {
        return [];
      }
      return this.areas.filter(area => 
        area.warehouse_id == this.form.warehouse_id && 
        area.floor_id == this.form.floor_id
      );
    },
  },

  watch: {
    select_variant: function (show) {
      this.unknown_variation = null;
      document.body.style.overflow = show ? 'hidden' : 'auto';
    },
    
    'form.warehouse_id': function (newWarehouseId, oldWarehouseId) {
      if (newWarehouseId !== oldWarehouseId) {
        // Reset floor and area when warehouse changes
        this.form.floor_id = null;
        this.form.area_id = null;
      }
    },
    
    'form.floor_id': function (newFloorId, oldFloorId) {
      if (newFloorId !== oldFloorId) {
        // Reset area when floor changes
        this.form.area_id = null;
      }
    },
  },

  created() {
    if (this.edit) {
      this.form.items = this.edit.items.map(i => {
        let item = {
          ...i.item,
          id: i.id,
          item_id: i.item_id,
          unit_id: i.unit_id,
          weight: parseFloat(i.weight),
          quantity: parseFloat(i.quantity),
          old_quantity: parseFloat(i.quantity),
          selected: {
            serials: [],
            variations: i.variations.map(v => {
              let variations = {
                ...v,
                weight: parseFloat(v.pivot.weight),
                unit_id: v.pivot.unit_id || i.unit_id,
                quantity: parseFloat(v.pivot.quantity),
                old_quantity: parseFloat(v.pivot.quantity),
              };
              return variations;
            }),
          },
        };
        return item;
      });
    }
  },

  mounted() {
    if (!this.edit && !this.$super) {
      this.form.warehouse_id = this.$user.warehouse_id;
    }
    if (this.edit) {
      this.loadApprovalStatus();
    }
    window.addEventListener('resize', this.onResize);
  },

  unmounted() {
    window.removeEventListener('resize', this.onResize);
  },

  methods: {
    formatCurrency(amount) {
      return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD',
      }).format(amount || 0);
    },
    getAreaPlaceholder() {
      if (!this.form.warehouse_id) {
        return this.$t('Select Location first');
      }
      if (!this.form.floor_id) {
        return this.$t('Select Floor first');
      }
      return this.$t('Select Area');
    },
    
    onResize: throttle(function () {
      this.wIW = window.innerWidth;
    }, 250),
    removeItem(item, ii, vi) {
      if (vi) {
        item.selected.variations.splice(vi, 1);
        if (item.selected.variations.length < 1) {
          item.selected.variations = [];
          this.form.items.splice(ii, 1);
        }
      } else {
        this.form.items.splice(ii, 1);
      }
    },
    variantSelected(meta) {
      let variation = null;
      if (typeof meta === 'object' && meta !== null) {
        variation = this.item.variations.find(v => _isEqual(v.meta, meta));
      } else {
        variation = this.item.variations.find(v => v.sku == meta);
      }
      if (variation) {
        if (!this.item.selected) {
          this.item.selected = { variations: [], serials: [] };
        }
        variation.quantity = 1;
        variation.unit_id = this.item.unit_id;
        variation.weight = this.$settings.track_weight == 1 && this.item.track_weight == 1 ? 1 : 0;
        let item = this.form.items.find(i => i.item_id == this.item.id);
        if (item) {
          item.quantity = parseFloat(item.quantity || 0) + 1;
          item.weight = parseFloat(item.weight || 0) + (this.$settings.track_weight == 1 && item.track_weight == 1 ? 1 : 0);
          let exist = item.selected.variations.length ? item.selected.variations.find(v => v.id == variation.id) : null;
          if (exist) {
            exist.quantity = parseFloat(exist.quantity || 0) + 1;
            exist.weight = parseFloat(exist.weight || 0) + (this.$settings.track_weight == 1 && item.track_weight == 1 ? 1 : 0);
          } else {
            item.selected.variations.push(variation);
          }
        } else {
          this.item.selected.variations = [{ ...variation }];
          this.form.items.push({
            ...this.item,
            quantity: 1,
            unit_id: this.item.unit_id,
            weight: this.$settings.track_weight == 1 && this.item.track_weight == 1 ? 1 : 0,
          });
        }
        this.item = null;
        this.select_variant = false;
      } else {
        this.unknown_variation = this.$t('No match found for the item variation.');
        this.$page.props.flash.error = this.unknown_variation;
      }
    },
    itemSelected(v) {
      v.item_id = v.id;
      v.selected = v.selected || { variations: [], serials: [] };
      if (v.has_variants && v.variants.length > 0) {
        this.item = { ...v, variants: v.variants.map(vr => ({ ...vr, selected: null })) };
        this.select_variant = true;
      } else {
        let item = this.form.items.find(i => i.id == v.id);
        if (item) {
          item.quantity = parseFloat(item.quantity || 0) + 1;
          item.weight = parseFloat(item.weight || 0) + (this.$settings.track_weight == 1 && item.track_weight == 1 ? 1 : 0);
        } else {
          this.form.items.push({ ...v, quantity: 1, unit_id: v.unit_id, weight: v.track_weight == 1 ? 1 : 0 });
        }
      }
    },
    updateFile(e) {
      Array.from(e.target.files).forEach(file => this.files.push(file.name));
    },
    submit() {
      if (this.$refs.file) {
        this.form.attachments = this.$refs.file.files;
      }

      this.form
        .transform(data => ({
          ...data,
          items: data.items && data.items.length > 0 ? data.items.map(i => ({
            ...i,
            unit: null,
            variants: null,
            variations: null,
            unit_id: i.unit_id || null,
            selected: {
              serials: i.selected.serials && i.selected.serials.length ? i.selected.serials.map(s => s.id) : [],
              variations: i.selected.variations.map(v => {
                let fv = {};
                return (fv[v.id] = {
                  weight: v.weight,
                  variation_id: v.id,
                  quantity: v.quantity,
                  unit_id: v.unit_id || null,
                  old_quantity: v.old_quantity,
                });
              }),
            },
          })) : [],
        }))
        .post(this.edit ? route('checkouts.update', this.edit.id) : route('checkouts.store'), { preserveScroll: true });
    },
    destroy() {
      this.confirm = true;
    },
    deleteItem() {
      this.form.delete(route('checkouts.destroy', this.edit.id), {
        onSuccess: () => this.closeModal(),
      });
    },
    closeModal() {
      this.confirm = false;
    },
    restore() {
      this.restoreConf = true;
    },
    restoreItem() {
      this.$inertia.put(this.route('checkouts.restore', this.edit.id), {
        onSuccess: () => (this.restoreConf = false),
      });
    },
    closeRestoreModal() {
      this.restoreConf = false;
    },
    deletePermanently() {
      this.permanent = true;
    },
    deleteCategoryPermanently() {
      this.form.delete(route('checkouts.destroy.permanently', this.edit.id), {
        onSuccess: () => this.closeModal(),
      });
    },
    closePermanentModal() {
      this.permanent = false;
    },
    deleteAttachment(id) {
      this.$inertia.form({ _method: 'DELETE' }).delete(route('media.delete', id));
    },

    /**
     * Load approval status for the checkout
     */
    async loadApprovalStatus() {
      try {
        const response = await fetch(route('approvals.status', 'checkout', this.edit.id));
        if (response.ok) {
          const data = await response.json();
          this.approvalStatus = data;
        }
      } catch (error) {
        console.error('Failed to load approval status:', error);
      }
    },
  },
};
</script>