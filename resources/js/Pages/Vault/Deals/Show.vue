<template>
  <layout :layout-data="layoutData" :inside-vault="true">
    <main class="relative sm:mt-24">
      <div class="mx-auto max-w-3xl px-2 py-2 sm:px-6 sm:py-6 lg:px-8">
        <!-- breadcrumb -->
        <div class="mb-5 flex items-center justify-between border-b border-gray-200 pb-2 dark:border-gray-700">
          <InertiaLink
            :href="data.url.index"
            class="flex items-center gap-1 text-sm text-gray-500 hover:text-gray-900 dark:hover:text-gray-100">
            <ChevronLeft class="h-4 w-4" />
            {{ $t('Deals') }}
          </InertiaLink>

          <span class="rounded-full px-2 py-0.5 text-xs font-medium" :class="stageStyle(localDeal.stage).badge">
            {{ stageLabel(localDeal.stage) }}
          </span>
        </div>

        <!-- header -->
        <h1 class="mb-1 text-2xl font-bold text-gray-900 dark:text-gray-100">{{ localDeal.name }}</h1>

        <p v-if="localDeal.amount !== null" class="mb-3 text-lg text-gray-600 dark:text-gray-300">
          {{ localDeal.currency }} {{ localDeal.amount_formatted }}
        </p>

        <p v-if="localDeal.description" class="mb-4 whitespace-pre-line text-gray-700 dark:text-gray-300">
          {{ localDeal.description }}
        </p>

        <!-- associations -->
        <div class="mb-6 flex flex-wrap items-center gap-4 text-sm">
          <InertiaLink
            v-if="localDeal.contact"
            :href="localDeal.contact.url.show"
            class="flex items-center gap-2 text-blue-500 hover:underline">
            <avatar :data="localDeal.contact.avatar" :class="'h-6 w-6 rounded-full'" />
            {{ localDeal.contact.name }}
          </InertiaLink>

          <InertiaLink
            v-if="localDeal.company"
            :href="localDeal.company.url.show"
            class="text-blue-500 hover:underline">
            🏭 {{ localDeal.company.name }}
          </InertiaLink>

          <span v-if="localDeal.expected_close_date" class="text-gray-500">
            {{ $t('Expected close date') }}: {{ localDeal.expected_close_date.formatted }}
          </span>

          <span class="text-gray-400">{{ $t('Created') }}: {{ localDeal.created_at }}</span>

          <span v-if="localDeal.closed_at" class="text-gray-400">{{ $t('Closed') }}: {{ localDeal.closed_at }}</span>

          <span v-if="localDeal.owner" class="text-gray-500">👤 {{ localDeal.owner.name }}</span>

          <span
            v-if="localDeal.is_rotting"
            class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-800 dark:bg-amber-900/40 dark:text-amber-200">
            ⏰ {{ $t('No activity for') }} {{ data.rotting_days }} {{ $t('days') }}
          </span>
        </div>

        <!-- edit form -->
        <form
          class="rounded-lg border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-900"
          @submit.prevent="update()">
          <div class="border-b border-gray-200 p-5 dark:border-gray-700">
            <errors :errors="form.errors" />

            <div class="grid gap-4 sm:grid-cols-2">
              <text-input
                v-model="form.name"
                :label="$t('Deal name')"
                :type="'text'"
                :input-class="'block w-full'"
                :required="true"
                :autocomplete="false"
                :maxlength="255" />

              <div class="flex gap-2">
                <text-input
                  v-model="form.amount"
                  :label="$t('Amount')"
                  :type="'number'"
                  :input-class="'block w-full'"
                  :min="0"
                  :step="'0.01'" />

                <div class="w-28">
                  <label class="mb-2 block text-sm dark:text-gray-100">{{ $t('Currency') }}</label>
                  <select
                    v-model="form.currency"
                    class="block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-800">
                    <option v-for="currency in data.currencies" :key="currency" :value="currency">
                      {{ currency }}
                    </option>
                  </select>
                </div>
              </div>

              <div>
                <label class="mb-2 block text-sm dark:text-gray-100">{{ $t('Stage') }}</label>
                <select
                  v-model="form.stage"
                  class="block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-800">
                  <option v-for="stage in data.stages" :key="stage.value" :value="stage.value">
                    {{ stage.label }}
                  </option>
                </select>
              </div>

              <text-input
                v-model="form.expected_close_date"
                :label="$t('Expected close date')"
                :type="'date'"
                :input-class="'block w-full'" />

              <div>
                <label class="mb-2 block text-sm dark:text-gray-100">{{ $t('Contact') }}</label>
                <select
                  v-model="form.contact_id"
                  class="block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-800">
                  <option value="">{{ $t('No contact') }}</option>
                  <option v-for="contact in data.contacts" :key="contact.id" :value="contact.id">
                    {{ contact.name }}
                  </option>
                </select>
              </div>

              <div>
                <label class="mb-2 block text-sm dark:text-gray-100">{{ $t('Company') }}</label>
                <select
                  v-model="form.company_id"
                  class="block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-800">
                  <option value="">{{ $t('No company') }}</option>
                  <option v-for="company in data.companies" :key="company.id" :value="company.id">
                    {{ company.name }}
                  </option>
                </select>
              </div>

              <div>
                <label class="mb-2 block text-sm dark:text-gray-100">{{ $t('Owner') }}</label>
                <select
                  v-model="form.owner_id"
                  class="block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-800">
                  <option v-for="owner in data.owners" :key="owner.id" :value="owner.id">{{ owner.name }}</option>
                </select>
              </div>

              <div v-for="field in data.custom_fields" :key="field.id">
                <label class="mb-2 block text-sm dark:text-gray-100">{{ field.name }}</label>

                <select
                  v-if="field.type === 'select'"
                  v-model="form.custom_fields[field.id]"
                  class="block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-800">
                  <option value=""></option>
                  <option v-for="option in field.options" :key="option" :value="option">{{ option }}</option>
                </select>

                <textarea
                  v-else-if="field.type === 'textarea'"
                  v-model="form.custom_fields[field.id]"
                  rows="2"
                  class="block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-800" />

                <input
                  v-else
                  v-model="form.custom_fields[field.id]"
                  :type="fieldInputType(field.type)"
                  class="block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-800" />
              </div>
            </div>

            <text-area
              v-model="form.description"
              :label="$t('Description')"
              :textarea-class="'block w-full'"
              :maxlength="65535"
              :class="'mt-4'" />
          </div>

          <div class="flex items-center justify-between p-5">
            <span
              class="cursor-pointer text-sm text-red-500 hover:text-red-900 dark:hover:text-red-100"
              @click="destroy()">
              {{ $t('Delete the deal') }}
            </span>

            <pretty-button :text="$t('Save')" :state="loadingState" :icon="'check'" />
          </div>
        </form>

        <!-- tasks -->
        <div class="mt-8">
          <h2 class="mb-3 text-lg font-semibold text-gray-900 dark:text-gray-100">{{ $t('Tasks') }}</h2>

          <form
            class="mb-4 rounded-lg border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900"
            @submit.prevent="addTask()">
            <errors :errors="taskForm.errors" />

            <div class="flex flex-wrap items-end gap-2">
              <text-input
                v-model="taskForm.label"
                :label="$t('Task')"
                :input-class="'block w-full'"
                :required="true"
                :maxlength="255"
                class="min-w-48 flex-1" />

              <text-input
                v-model="taskForm.due_at"
                :label="$t('Due date')"
                :type="'date'"
                :input-class="'block w-full'" />

              <pretty-button :text="$t('Add task')" :state="taskLoadingState" :icon="'plus'" />
            </div>
          </form>

          <ul
            v-if="localTasks.length > 0"
            class="mb-4 rounded-lg border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-900">
            <li
              v-for="task in localTasks"
              :key="task.id"
              class="flex items-center justify-between gap-2 border-b border-gray-200 px-4 py-2 last:border-b-0 dark:border-gray-700">
              <label class="flex cursor-pointer items-center gap-2">
                <input
                  type="checkbox"
                  class="rounded-xs border-gray-300"
                  :checked="task.completed"
                  @change="toggleTask(task)" />

                <span :class="{ 'text-gray-400 line-through': task.completed }">{{ task.label }}</span>

                <span
                  v-if="task.due_at"
                  class="rounded-full px-2 py-0.5 text-xs font-medium"
                  :class="
                    task.due_at.is_late
                      ? 'bg-red-400/10 text-red-600 dark:bg-red-600/10 dark:text-red-400'
                      : 'bg-sky-400/10 text-sky-600 dark:bg-sky-600/10 dark:text-sky-400'
                  ">
                  {{ task.due_at.formatted }}
                </span>
              </label>

              <button type="button" class="text-gray-400 hover:text-red-500" @click="destroyTask(task)">×</button>
            </li>
          </ul>

          <p
            v-else
            class="mb-4 rounded-lg border border-gray-200 bg-white p-5 text-center text-sm text-gray-500 dark:border-gray-700 dark:bg-gray-900">
            {{ $t('No tasks yet.') }}
          </p>
        </div>

        <!-- line items -->
        <div class="mt-8">
          <div class="mb-3 flex items-center justify-between">
            <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100">{{ $t('Line items') }}</h2>
            <a :href="data.url.quote" target="_blank" class="text-sm text-blue-500 hover:underline">
              {{ $t('Open the quote') }} ↗
            </a>
          </div>

          <form
            class="mb-4 rounded-lg border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900"
            @submit.prevent="addLineItem()">
            <errors :errors="lineItemForm.errors" />

            <div class="flex flex-wrap items-end gap-2">
              <text-input
                v-model="lineItemForm.name"
                :label="$t('Name')"
                :input-class="'block w-full'"
                :required="true"
                :maxlength="255"
                class="min-w-48 flex-1" />
              <text-input
                v-model="lineItemForm.quantity"
                :label="$t('Qty')"
                :type="'number'"
                :input-class="'block w-full'"
                :min="0.01"
                :step="'0.01'" />
              <text-input
                v-model="lineItemForm.unit_price"
                :label="$t('Unit price')"
                :type="'number'"
                :input-class="'block w-full'"
                :min="0"
                :step="'0.01'" />
              <pretty-button :text="$t('Add item')" :state="lineItemLoadingState" :icon="'plus'" />
            </div>
          </form>

          <table
            v-if="localLineItems.length > 0"
            class="w-full rounded-lg border border-gray-200 bg-white text-sm dark:border-gray-700 dark:bg-gray-900">
            <thead>
              <tr class="border-b border-gray-200 text-left text-xs uppercase text-gray-500 dark:border-gray-700">
                <th class="px-4 py-2">{{ $t('Name') }}</th>
                <th class="px-4 py-2 text-right">{{ $t('Qty') }}</th>
                <th class="px-4 py-2 text-right">{{ $t('Unit price') }}</th>
                <th class="px-4 py-2 text-right">{{ $t('Total') }}</th>
                <th class="w-10"></th>
              </tr>
            </thead>
            <tbody>
              <tr
                v-for="item in localLineItems"
                :key="item.id"
                class="border-b border-gray-100 last:border-b-0 dark:border-gray-800">
                <td class="px-4 py-2">{{ item.name }}</td>
                <td class="px-4 py-2 text-right">{{ item.quantity }}</td>
                <td class="px-4 py-2 text-right">{{ localDeal.currency }} {{ item.unit_price_formatted }}</td>
                <td class="px-4 py-2 text-right">{{ localDeal.currency }} {{ item.total_formatted }}</td>
                <td class="px-2">
                  <button type="button" class="text-gray-400 hover:text-red-500" @click="destroyLineItem(item)">
                    ×
                  </button>
                </td>
              </tr>
            </tbody>
            <tfoot>
              <tr class="border-t border-gray-200 dark:border-gray-700">
                <td colspan="3" class="px-4 py-2 text-right font-semibold">{{ $t('Total') }}</td>
                <td class="px-4 py-2 text-right font-semibold">{{ localDeal.currency }} {{ lineItemsTotal }}</td>
                <td></td>
              </tr>
            </tfoot>
          </table>

          <p
            v-else
            class="rounded-lg border border-gray-200 bg-white p-5 text-center text-sm text-gray-500 dark:border-gray-700 dark:bg-gray-900">
            {{ $t('No line items yet.') }}
          </p>
        </div>

        <!-- activity timeline -->
        <div class="mt-8">
          <h2 class="mb-3 text-lg font-semibold text-gray-900 dark:text-gray-100">{{ $t('Activity') }}</h2>

          <form
            class="mb-5 rounded-lg border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900"
            @submit.prevent="addActivity()">
            <errors :errors="activityForm.errors" />

            <text-area
              v-model="activityForm.body"
              :label="$t('Add a note')"
              :textarea-class="'block w-full'"
              :maxlength="65535"
              :required="true" />

            <div class="mt-3 flex justify-end">
              <pretty-button :text="$t('Add note')" :state="activityLoadingState" :icon="'plus'" />
            </div>
          </form>

          <ul v-if="localActivities.length > 0" class="space-y-3">
            <li
              v-for="activity in localActivities"
              :key="activity.id"
              class="rounded-lg border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
              <div class="flex items-start justify-between gap-2">
                <div>
                  <p class="text-sm text-gray-900 dark:text-gray-100">
                    <span v-if="activity.author" class="font-medium">{{ activity.author.name }}</span>
                    <span class="text-gray-400"> · {{ activity.created_at }}</span>
                  </p>

                  <p
                    v-if="activity.type === 'note'"
                    class="mt-2 whitespace-pre-line text-sm text-gray-700 dark:text-gray-300">
                    {{ activity.body }}
                  </p>

                  <p v-else-if="activity.type === 'stage_changed'" class="mt-2 text-sm text-gray-500">
                    {{ $t('Moved from') }}
                    <span class="font-medium">{{ stageLabel(activity.metadata?.from) }}</span>
                    {{ $t('to') }}
                    <span class="font-medium">{{ stageLabel(activity.metadata?.to) }}</span>
                  </p>

                  <p v-else-if="activity.type === 'created'" class="mt-2 text-sm text-gray-500">
                    {{ $t('Deal created') }}
                  </p>
                </div>

                <span
                  class="cursor-pointer text-xs text-red-500 hover:text-red-900 dark:hover:text-red-100"
                  @click="destroyActivity(activity)">
                  {{ $t('Delete') }}
                </span>
              </div>
            </li>
          </ul>

          <p
            v-else
            class="rounded-lg border border-gray-200 bg-white p-5 text-center text-sm text-gray-500 dark:border-gray-700 dark:bg-gray-900">
            {{ $t('No activity yet.') }}
          </p>
        </div>
      </div>
    </main>
  </layout>
</template>

<script>
import { Link as InertiaLink } from '@inertiajs/vue3';
import Layout from '@/Layouts/Layout.vue';
import Avatar from '@/Shared/Avatar.vue';
import Errors from '@/Shared/Form/Errors.vue';
import PrettyButton from '@/Shared/Form/PrettyButton.vue';
import TextArea from '@/Shared/Form/TextArea.vue';
import TextInput from '@/Shared/Form/TextInput.vue';
import { stageStyle } from '@/Shared/Deals/stageStyles';
import { ChevronLeft } from 'lucide-vue-next';

export default {
  components: {
    InertiaLink,
    Layout,
    Avatar,
    Errors,
    PrettyButton,
    TextArea,
    TextInput,
    ChevronLeft,
  },

  props: {
    layoutData: {
      type: Object,
      default: null,
    },
    data: {
      type: Object,
      default: null,
    },
  },

  data() {
    return {
      loadingState: '',
      activityLoadingState: '',
      taskLoadingState: '',
      localDeal: null,
      localActivities: [],
      localTasks: [],
      localLineItems: [],
      lineItemLoadingState: '',
      lineItemForm: {
        name: '',
        quantity: 1,
        unit_price: 0,
        errors: [],
      },
      taskForm: {
        label: '',
        due_at: '',
        errors: [],
      },
      activityForm: {
        body: '',
        errors: [],
      },
      form: {
        name: '',
        description: '',
        amount: '',
        currency: 'USD',
        stage: 'lead',
        expected_close_date: '',
        contact_id: '',
        company_id: '',
        owner_id: '',
        custom_fields: {},
        errors: [],
      },
    };
  },

  computed: {
    lineItemsTotal() {
      const total = this.localLineItems.reduce((sum, item) => sum + item.total, 0);

      return total.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    },
  },

  mounted() {
    this.localDeal = this.data.deal;
    this.localActivities = this.data.activities;
    this.localTasks = this.data.tasks;
    this.localLineItems = this.data.line_items;

    this.form.name = this.localDeal.name;
    this.form.description = this.localDeal.description ?? '';
    this.form.amount = this.localDeal.amount ?? '';
    this.form.currency = this.localDeal.currency;
    this.form.stage = this.localDeal.stage;
    this.form.expected_close_date = this.localDeal.expected_close_date?.raw ?? '';
    this.form.contact_id = this.localDeal.contact?.id ?? '';
    this.form.company_id = this.localDeal.company?.id ?? '';
    this.form.owner_id = this.localDeal.owner?.id ?? this.layoutData?.user?.id ?? '';
    this.form.custom_fields = { ...(this.localDeal.custom_fields ?? {}) };
    this.data.custom_fields.forEach((field) => {
      this.form.custom_fields[field.id] ??= '';
    });
  },

  methods: {
    stageStyle,

    stageLabel(value) {
      const stage = this.data.stages.find((s) => s.value === value);

      return stage ? stage.label : value;
    },

    fieldInputType(type) {
      if (type === 'number') {
        return 'number';
      }

      if (type === 'date') {
        return 'date';
      }

      return 'text';
    },

    update() {
      this.loadingState = 'loading';

      axios
        .put(this.localDeal.url.update, {
          name: this.form.name,
          description: this.form.description || null,
          amount: this.form.amount || null,
          currency: this.form.currency,
          stage: this.form.stage,
          expected_close_date: this.form.expected_close_date || null,
          contact_id: this.form.contact_id || null,
          company_id: this.form.company_id || null,
          owner_id: this.form.owner_id || null,
          custom_fields: this.form.custom_fields,
        })
        .then((response) => {
          this.flash(this.$t('The deal has been updated'), 'success');
          this.localDeal = response.data.data;
          if (response.data.activity) {
            this.localActivities.unshift(response.data.activity);
          }
          this.loadingState = null;
        })
        .catch((error) => {
          this.loadingState = null;
          this.form.errors = error.response.data;
        });
    },

    addActivity() {
      this.activityLoadingState = 'loading';

      axios
        .post(this.data.url.activity_store, { body: this.activityForm.body })
        .then((response) => {
          this.flash(this.$t('The note has been added'), 'success');
          this.localActivities.unshift(response.data.data);
          this.activityForm.body = '';
          this.activityLoadingState = null;
        })
        .catch((error) => {
          this.activityLoadingState = null;
          this.activityForm.errors = error.response.data;
        });
    },

    destroyActivity(activity) {
      if (confirm(this.$t('Are you sure? This action cannot be undone.'))) {
        axios.delete(activity.url.destroy).then(() => {
          this.localActivities = this.localActivities.filter((x) => x.id !== activity.id);
        });
      }
    },

    addTask() {
      this.taskLoadingState = 'loading';

      axios
        .post(this.data.url.task_store, { label: this.taskForm.label, due_at: this.taskForm.due_at || null })
        .then((response) => {
          this.flash(this.$t('The task has been added'), 'success');
          this.localTasks.push(response.data.data);
          this.sortTasks();
          this.taskForm.label = '';
          this.taskForm.due_at = '';
          this.taskLoadingState = null;
        })
        .catch((error) => {
          this.taskLoadingState = null;
          this.taskForm.errors = error.response.data;
        });
    },

    toggleTask(task) {
      axios.put(task.url.toggle).then((response) => {
        const index = this.localTasks.findIndex((x) => x.id === task.id);
        this.localTasks.splice(index, 1, response.data.data);
        this.sortTasks();
      });
    },

    destroyTask(task) {
      axios.delete(task.url.destroy).then(() => {
        this.localTasks = this.localTasks.filter((x) => x.id !== task.id);
      });
    },

    sortTasks() {
      this.localTasks.sort((a, b) => {
        if (a.completed !== b.completed) {
          return a.completed ? 1 : -1;
        }

        return (a.due_at?.raw ?? '9999-12-31').localeCompare(b.due_at?.raw ?? '9999-12-31');
      });
    },

    addLineItem() {
      this.lineItemLoadingState = 'loading';

      axios
        .post(this.data.url.line_item_store, {
          name: this.lineItemForm.name,
          quantity: this.lineItemForm.quantity,
          unit_price: this.lineItemForm.unit_price,
        })
        .then((response) => {
          this.flash(this.$t('The line item has been added'), 'success');
          this.localLineItems.push(response.data.data);
          this.lineItemForm.name = '';
          this.lineItemForm.quantity = 1;
          this.lineItemForm.unit_price = 0;
          this.lineItemLoadingState = null;
        })
        .catch((error) => {
          this.lineItemLoadingState = null;
          this.lineItemForm.errors = error.response.data;
        });
    },

    destroyLineItem(item) {
      axios.delete(item.url.destroy).then(() => {
        this.localLineItems = this.localLineItems.filter((x) => x.id !== item.id);
      });
    },

    destroy() {
      if (confirm(this.$t('Are you sure? This action cannot be undone.'))) {
        axios.delete(this.localDeal.url.destroy).then(() => {
          window.location.href = this.data.url.index;
        });
      }
    },
  },
};
</script>
