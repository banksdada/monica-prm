<template>
  <layout :layout-data="layoutData" :inside-vault="true">
    <main class="relative sm:mt-24">
      <div class="mx-auto max-w-7xl px-2 py-2 sm:px-6 sm:py-6 lg:px-8">
        <!-- title -->
        <div
          class="mb-5 flex flex-wrap items-center justify-between gap-2 border-b border-gray-200 pb-2 dark:border-gray-700">
          <div class="flex items-center gap-2">
            <Briefcase class="h-4 w-4 text-gray-600" />

            {{ $t('Deals pipeline') }}
          </div>

          <div class="flex items-center gap-4">
            <button
              type="button"
              class="text-sm text-gray-500 hover:text-gray-900 dark:hover:text-gray-100"
              @click="fieldsPanelShown = !fieldsPanelShown">
              {{ $t('Fields') }}
            </button>

            <button
              type="button"
              class="text-sm text-gray-500 hover:text-gray-900 dark:hover:text-gray-100"
              @click="toggleView">
              <span class="flex items-center gap-1">
                <LayoutList v-if="view === 'board'" class="h-4 w-4" />
                <LayoutGrid v-else class="h-4 w-4" />
                {{ view === 'board' ? $t('List view') : $t('Board view') }}
              </span>
            </button>

            <pretty-button v-if="!createModalShown" :text="$t('Add a deal')" :icon="'plus'" @click="showCreateModal" />
          </div>
        </div>

        <!-- stats -->
        <div class="mb-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
          <div
            v-for="total in totals"
            :key="total.currency"
            class="rounded-lg border border-gray-200 bg-white p-3 text-sm dark:border-gray-700 dark:bg-gray-900">
            <p class="text-xs uppercase tracking-wide text-gray-500">
              {{ total.currency }} {{ $t('weighted pipeline') }}
            </p>
            <p class="mt-1 text-lg font-semibold">{{ formatAmount(total.weighted_amount) }}</p>
            <p class="text-xs text-gray-500">
              {{ formatAmount(total.open_amount) }} {{ $t('open') }} ({{ total.open_count }}) ·
              {{ formatAmount(total.won_amount) }} {{ $t('won') }} ({{ total.won_count }})
            </p>
          </div>

          <div class="rounded-lg border border-gray-200 bg-white p-3 text-sm dark:border-gray-700 dark:bg-gray-900">
            <p class="text-xs uppercase tracking-wide text-gray-500">{{ $t('Win rate') }}</p>
            <p class="mt-1 text-lg font-semibold">{{ winRate === null ? '—' : `${winRate}%` }}</p>
            <p class="text-xs text-gray-500">{{ wonCount }} {{ $t('won') }} / {{ lostCount }} {{ $t('lost') }}</p>
          </div>

          <div class="rounded-lg border border-gray-200 bg-white p-3 text-sm dark:border-gray-700 dark:bg-gray-900">
            <p class="text-xs uppercase tracking-wide text-gray-500">{{ $t('Avg. sales cycle') }}</p>
            <p class="mt-1 text-lg font-semibold">
              {{ avgCycleDays === null ? '—' : `${avgCycleDays} ${$t('days')}` }}
            </p>
            <p class="text-xs text-gray-500">{{ $t('From creation to won') }}</p>
          </div>
        </div>

        <!-- filters + saved views -->
        <div class="mb-5 rounded-lg border border-gray-200 bg-white p-3 dark:border-gray-700 dark:bg-gray-900">
          <div class="flex flex-wrap items-center gap-2">
            <input
              v-model="filters.search"
              type="search"
              :placeholder="$t('Search deals…')"
              class="w-52 rounded-md border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-800" />

            <select
              v-model="filters.stage"
              class="rounded-md border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-800">
              <option value="">{{ $t('All stages') }}</option>
              <option v-for="stage in data.stages" :key="stage.value" :value="stage.value">{{ stage.label }}</option>
            </select>

            <select
              v-model="filters.owner_id"
              class="rounded-md border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-800">
              <option value="">{{ $t('All owners') }}</option>
              <option v-for="owner in data.owners" :key="owner.id" :value="owner.id">{{ owner.name }}</option>
            </select>

            <select
              v-model="filters.status"
              class="rounded-md border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-800">
              <option value="">{{ $t('All statuses') }}</option>
              <option value="open">{{ $t('Open') }}</option>
              <option value="won">{{ $t('Won') }}</option>
              <option value="lost">{{ $t('Lost') }}</option>
            </select>

            <label class="flex items-center gap-1 text-xs text-gray-500">
              <input v-model="filters.rotting" type="checkbox" class="rounded-xs border-gray-300" />
              {{ $t('Rotting only') }}
            </label>

            <span class="text-xs text-gray-400">{{ $t('Close date') }}</span>
            <input
              v-model="filters.close_date_from"
              type="date"
              class="rounded-md border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-800" />
            <input
              v-model="filters.close_date_to"
              type="date"
              class="rounded-md border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-800" />

            <button
              v-if="hasFilters"
              type="button"
              class="text-xs text-gray-500 hover:text-gray-900 dark:hover:text-gray-100"
              @click="clearFilters">
              {{ $t('Clear') }}
            </button>

            <button
              type="button"
              class="ms-auto text-xs text-blue-500 hover:underline"
              @click="saveViewShown = !saveViewShown">
              {{ $t('Save this view') }}
            </button>
          </div>

          <form v-if="saveViewShown" class="mt-3 flex gap-2" @submit.prevent="saveView()">
            <input
              v-model="viewName"
              :placeholder="$t('View name')"
              class="w-56 rounded-md border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-800"
              required />
            <button
              type="submit"
              class="rounded-md bg-gray-800 px-3 py-1 text-sm text-white dark:bg-gray-200 dark:text-gray-900">
              {{ $t('Save') }}
            </button>
          </form>

          <div v-if="localSavedViews.length > 0" class="mt-3 flex flex-wrap gap-2">
            <span
              v-for="savedView in localSavedViews"
              :key="savedView.id"
              class="flex items-center gap-1 rounded-full border border-gray-200 px-2 py-0.5 text-xs dark:border-gray-700">
              <button type="button" class="hover:underline" @click="applyView(savedView)">{{ savedView.name }}</button>
              <button type="button" class="text-gray-400 hover:text-red-500" @click="destroyView(savedView)">×</button>
            </span>
          </div>
        </div>

        <!-- custom fields manager -->
        <div
          v-if="fieldsPanelShown"
          class="mb-5 rounded-lg border border-gray-200 bg-white p-3 dark:border-gray-700 dark:bg-gray-900">
          <h3 class="mb-2 text-sm font-semibold">{{ $t('Custom fields') }}</h3>

          <ul v-if="localFields.length > 0" class="mb-3">
            <li
              v-for="field in localFields"
              :key="field.id"
              class="flex items-center justify-between border-b border-gray-100 py-1 text-sm last:border-b-0 dark:border-gray-800">
              <span
                >{{ field.name }} <span class="text-xs text-gray-400">({{ field.type }})</span></span
              >
              <button type="button" class="text-gray-400 hover:text-red-500" @click="destroyField(field)">×</button>
            </li>
          </ul>

          <form class="flex flex-wrap items-center gap-2" @submit.prevent="addField()">
            <input
              v-model="fieldForm.name"
              :placeholder="$t('Field name')"
              class="w-48 rounded-md border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-800"
              required />

            <select
              v-model="fieldForm.type"
              class="rounded-md border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-800">
              <option value="text">{{ $t('Text') }}</option>
              <option value="textarea">{{ $t('Long text') }}</option>
              <option value="number">{{ $t('Number') }}</option>
              <option value="date">{{ $t('Date') }}</option>
              <option value="select">{{ $t('Select') }}</option>
            </select>

            <input
              v-if="fieldForm.type === 'select'"
              v-model="fieldForm.options"
              :placeholder="$t('Options, comma separated')"
              class="w-56 rounded-md border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-800" />

            <button
              type="submit"
              class="rounded-md bg-gray-800 px-3 py-1 text-sm text-white dark:bg-gray-200 dark:text-gray-900">
              {{ $t('Add field') }}
            </button>
          </form>
        </div>

        <!-- create deal -->
        <form
          v-if="createModalShown"
          class="mb-6 rounded-lg border border-gray-200 bg-gray-50 dark:border-gray-700 dark:bg-gray-900"
          @submit.prevent="submit()">
          <div class="border-b border-gray-200 p-5 dark:border-gray-700">
            <errors :errors="form.errors" />

            <div class="grid gap-4 sm:grid-cols-2">
              <text-input
                ref="newDeal"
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

              <div v-for="field in localFields" :key="field.id">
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

          <div class="flex justify-between p-5">
            <pretty-span :text="$t('Cancel')" :class="'me-3'" @click="createModalShown = false" />
            <pretty-button :text="$t('Create deal')" :state="loadingState" :icon="'plus'" />
          </div>
        </form>

        <!-- board view -->
        <div v-if="view === 'board'" class="flex gap-3 overflow-x-auto pb-4">
          <div
            v-for="stage in data.stages"
            :key="stage.value"
            class="w-72 shrink-0 rounded-lg border p-2"
            :class="stageStyle(stage.value).column"
            @dragover.prevent
            @drop="dropOn(stage.value)">
            <header
              class="mb-2 flex items-center justify-between px-1 text-sm font-semibold"
              :class="stageStyle(stage.value).header">
              <span class="flex items-center gap-2">
                <span class="h-2 w-2 rounded-full" :class="stageStyle(stage.value).dot" />
                {{ stage.label }}
              </span>
              <span class="text-xs text-gray-500">{{ dealsInStage(stage.value).length }}</span>
            </header>

            <div class="space-y-2">
              <div
                v-for="deal in dealsInStage(stage.value)"
                :key="deal.id"
                draggable="true"
                class="cursor-grab rounded-lg border border-gray-200 bg-white p-3 shadow-xs active:cursor-grabbing dark:border-gray-700 dark:bg-gray-900"
                @dragstart="dragging = deal">
                <InertiaLink :href="deal.url.show" class="font-medium text-gray-900 hover:underline dark:text-gray-100">
                  {{ deal.name }}
                </InertiaLink>

                <p v-if="deal.amount !== null" class="mt-1 text-sm text-gray-600 dark:text-gray-300">
                  {{ deal.currency }} {{ deal.amount_formatted }}
                </p>

                <div class="mt-2 flex flex-wrap items-center gap-2 text-xs text-gray-500">
                  <InertiaLink
                    v-if="deal.contact"
                    :href="deal.contact.url.show"
                    class="flex items-center gap-1 hover:underline">
                    <avatar :data="deal.contact.avatar" :class="'h-4 w-4 rounded-full'" />
                    {{ deal.contact.name }}
                  </InertiaLink>
                  <span v-if="deal.company">🏭 {{ deal.company.name }}</span>
                </div>

                <div class="mt-1 flex items-center justify-between gap-2 text-xs">
                  <span v-if="deal.owner" class="text-gray-500">👤 {{ deal.owner.name }}</span>
                  <span
                    v-if="deal.is_rotting"
                    class="rounded-full bg-amber-100 px-2 py-0.5 font-medium text-amber-800 dark:bg-amber-900/40 dark:text-amber-200">
                    ⏰ {{ data.rotting_days }} {{ $t('days') }}
                  </span>
                </div>

                <p v-if="deal.expected_close_date" class="mt-1 text-xs text-gray-400">
                  {{ $t('Close date') }}: {{ deal.expected_close_date.formatted }}
                </p>
              </div>

              <p v-if="dealsInStage(stage.value).length === 0" class="px-1 py-3 text-center text-xs text-gray-400">
                {{ $t('No deals') }}
              </p>
            </div>
          </div>
        </div>

        <!-- list view -->
        <div v-else class="overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700">
          <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-700">
            <thead class="bg-gray-50 dark:bg-gray-900">
              <tr>
                <th class="px-4 py-2 text-left font-medium">{{ $t('Deal') }}</th>
                <th class="px-4 py-2 text-left font-medium">{{ $t('Stage') }}</th>
                <th class="px-4 py-2 text-left font-medium">{{ $t('Amount') }}</th>
                <th class="px-4 py-2 text-left font-medium">{{ $t('Contact') }}</th>
                <th class="px-4 py-2 text-left font-medium">{{ $t('Company') }}</th>
                <th class="px-4 py-2 text-left font-medium">{{ $t('Owner') }}</th>
                <th class="px-4 py-2 text-left font-medium">{{ $t('Close date') }}</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 bg-white dark:divide-gray-700 dark:bg-gray-800">
              <tr v-for="deal in filteredDeals" :key="deal.id" class="hover:bg-slate-50 dark:hover:bg-slate-900">
                <td class="px-4 py-2">
                  <InertiaLink :href="deal.url.show" class="text-blue-500 hover:underline">{{ deal.name }}</InertiaLink>
                </td>
                <td class="px-4 py-2">
                  <span class="rounded-full px-2 py-0.5 text-xs font-medium" :class="stageStyle(deal.stage).badge">
                    {{ stageLabel(deal.stage) }}
                  </span>
                </td>
                <td class="px-4 py-2">
                  {{ deal.amount !== null ? `${deal.currency} ${deal.amount_formatted}` : '—' }}
                </td>
                <td class="px-4 py-2">{{ deal.contact?.name ?? '—' }}</td>
                <td class="px-4 py-2">{{ deal.company?.name ?? '—' }}</td>
                <td class="px-4 py-2">{{ deal.owner?.name ?? '—' }}</td>
                <td class="px-4 py-2">{{ deal.expected_close_date?.formatted ?? '—' }}</td>
              </tr>
              <tr v-if="filteredDeals.length === 0">
                <td colspan="7" class="px-4 py-6 text-center text-gray-500">{{ $t('No deals yet.') }}</td>
              </tr>
            </tbody>
          </table>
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
import PrettySpan from '@/Shared/Form/PrettySpan.vue';
import TextArea from '@/Shared/Form/TextArea.vue';
import TextInput from '@/Shared/Form/TextInput.vue';
import { stageStyle } from '@/Shared/Deals/stageStyles';
import { Briefcase, LayoutGrid, LayoutList } from 'lucide-vue-next';

export default {
  components: {
    InertiaLink,
    Layout,
    Avatar,
    Errors,
    PrettyButton,
    PrettySpan,
    TextArea,
    TextInput,
    Briefcase,
    LayoutGrid,
    LayoutList,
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
      view: 'board',
      loadingState: '',
      createModalShown: false,
      dragging: null,
      saveViewShown: false,
      viewName: '',
      localSavedViews: [],
      fieldsPanelShown: false,
      localFields: [],
      fieldForm: {
        name: '',
        type: 'text',
        options: '',
        errors: [],
      },
      filters: {
        search: '',
        stage: '',
        owner_id: '',
        status: '',
        rotting: false,
        close_date_from: '',
        close_date_to: '',
      },
      localDeals: [],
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
    filteredDeals() {
      return this.localDeals.filter((deal) => {
        const filters = this.filters;

        if (filters.stage && deal.stage !== filters.stage) {
          return false;
        }

        if (filters.owner_id && String(deal.owner?.id) !== String(filters.owner_id)) {
          return false;
        }

        if (filters.status === 'open' && !['lead', 'qualified', 'proposal', 'negotiation'].includes(deal.stage)) {
          return false;
        }

        if (filters.status === 'won' && deal.stage !== 'won') {
          return false;
        }

        if (filters.status === 'lost' && deal.stage !== 'lost') {
          return false;
        }

        if (filters.rotting && !deal.is_rotting) {
          return false;
        }

        if (
          filters.close_date_from &&
          (!deal.expected_close_date || deal.expected_close_date.raw < filters.close_date_from)
        ) {
          return false;
        }

        if (
          filters.close_date_to &&
          (!deal.expected_close_date || deal.expected_close_date.raw > filters.close_date_to)
        ) {
          return false;
        }

        if (filters.search) {
          const haystack = [deal.name, deal.description, deal.contact?.name, deal.company?.name, deal.owner?.name]
            .filter(Boolean)
            .join(' ')
            .toLowerCase();

          if (!haystack.includes(filters.search.toLowerCase())) {
            return false;
          }
        }

        return true;
      });
    },

    hasFilters() {
      return Object.values(this.filters).some((value) => value !== '' && value !== false);
    },

    totals() {
      const groups = {};

      this.filteredDeals.forEach((deal) => {
        const currency = deal.currency;
        groups[currency] ??= {
          currency,
          open_amount: 0,
          open_count: 0,
          weighted_amount: 0,
          won_amount: 0,
          won_count: 0,
        };

        if (deal.stage === 'won') {
          groups[currency].won_amount += deal.amount ?? 0;
          groups[currency].won_count += 1;
        } else if (deal.stage !== 'lost') {
          groups[currency].open_amount += deal.amount ?? 0;
          groups[currency].open_count += 1;
          groups[currency].weighted_amount += ((deal.amount ?? 0) * (deal.probability ?? 0)) / 100;
        }
      });

      return Object.values(groups);
    },

    wonCount() {
      return this.localDeals.filter((deal) => deal.stage === 'won').length;
    },

    lostCount() {
      return this.localDeals.filter((deal) => deal.stage === 'lost').length;
    },

    winRate() {
      const closed = this.wonCount + this.lostCount;

      return closed === 0 ? null : Math.round((this.wonCount / closed) * 100);
    },

    avgCycleDays() {
      const won = this.localDeals.filter((deal) => deal.stage === 'won' && deal.closed_at_raw && deal.created_at_raw);

      if (won.length === 0) {
        return null;
      }

      const total = won.reduce(
        (sum, deal) => sum + (new Date(deal.closed_at_raw) - new Date(deal.created_at_raw)) / 86400000,
        0,
      );

      return Math.round(total / won.length);
    },
  },

  mounted() {
    this.localDeals = this.data.deals;
    this.localSavedViews = this.data.saved_views;
    this.localFields = this.data.custom_fields;
    this.localFields.forEach((field) => {
      this.form.custom_fields[field.id] = '';
    });
    this.form.currency = this.data.currencies[0] ?? 'USD';
    this.form.owner_id = this.layoutData?.user?.id ?? '';
  },

  methods: {
    stageStyle,

    stageLabel(value) {
      const stage = this.data.stages.find((s) => s.value === value);

      return stage ? stage.label : value;
    },

    dealsInStage(stage) {
      return this.filteredDeals.filter((deal) => deal.stage === stage);
    },

    formatAmount(amount) {
      return amount.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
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

    addField() {
      const options =
        this.fieldForm.type === 'select'
          ? this.fieldForm.options
              .split(',')
              .map((option) => option.trim())
              .filter((option) => option !== '')
          : null;

      axios
        .post(this.data.url.field_store, { name: this.fieldForm.name, type: this.fieldForm.type, options })
        .then((response) => {
          this.localFields.push(response.data.data);
          this.form.custom_fields[response.data.data.id] = '';
          this.fieldForm.name = '';
          this.fieldForm.options = '';
        })
        .catch((error) => {
          this.fieldForm.errors = error.response.data;
        });
    },

    destroyField(field) {
      axios.delete(field.url.destroy).then(() => {
        this.localFields = this.localFields.filter((f) => f.id !== field.id);
        delete this.form.custom_fields[field.id];
      });
    },

    toggleView() {
      this.view = this.view === 'board' ? 'list' : 'board';
    },

    clearFilters() {
      this.filters = {
        search: '',
        stage: '',
        owner_id: '',
        status: '',
        rotting: false,
        close_date_from: '',
        close_date_to: '',
      };
    },

    applyView(view) {
      this.clearFilters();
      Object.assign(this.filters, view.filters ?? {});
    },

    saveView() {
      axios
        .post(this.data.url.saved_view_store, { name: this.viewName, filters: this.filters })
        .then((response) => {
          this.localSavedViews.push(response.data.data);
          this.viewName = '';
          this.saveViewShown = false;
          this.flash(this.$t('The view has been saved'), 'success');
        })
        .catch((error) => {
          this.flash(this.$t('The view could not be saved.'), 'error');
          this.form.errors = error.response?.data ?? [];
        });
    },

    destroyView(view) {
      axios.delete(view.url.destroy).then(() => {
        this.localSavedViews = this.localSavedViews.filter((v) => v.id !== view.id);
      });
    },

    showCreateModal() {
      this.createModalShown = true;

      this.$nextTick().then(() => {
        this.$refs.newDeal?.focus();
      });
    },

    dropOn(stage) {
      if (!this.dragging || this.dragging.stage === stage) {
        this.dragging = null;

        return;
      }

      const deal = this.dragging;
      this.dragging = null;

      axios
        .put(deal.url.stage, { stage })
        .then((response) => {
          const index = this.localDeals.findIndex((x) => x.id === deal.id);
          this.localDeals.splice(index, 1, response.data.data);
        })
        .catch((error) => {
          this.flash(this.$t('The deal could not be moved.'), 'error');
          this.form.errors = error.response?.data ?? [];
        });
    },

    submit() {
      this.loadingState = 'loading';

      axios
        .post(this.data.url.store, {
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
          this.flash(this.$t('The deal has been created'), 'success');
          this.localDeals.unshift(response.data.data);
          this.loadingState = null;
          this.createModalShown = false;
          this.form.name = '';
          this.form.description = '';
          this.form.amount = '';
          this.form.expected_close_date = '';
          this.form.contact_id = '';
          this.form.company_id = '';
          this.form.owner_id = this.layoutData?.user?.id ?? '';
        })
        .catch((error) => {
          this.loadingState = null;
          this.form.errors = error.response.data;
        });
    },
  },
};
</script>
