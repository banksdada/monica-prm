<template>
  <div class="mb-12">
    <!-- title + cta -->
    <div class="mb-3 mt-8 items-center justify-between sm:mt-0 sm:flex">
      <h3 class="mb-4 sm:mb-0">
        <span class="me-1"> 🔗 </span>
        {{ $t('Webhooks') }}
      </h3>
      <pretty-button
        v-if="!createModalShown"
        :text="$t('Add a webhook')"
        :icon="'plus'"
        @click="createModalShown = true" />
    </div>

    <!-- create webhook -->
    <form
      v-if="createModalShown"
      class="mb-6 rounded-lg border border-gray-200 bg-gray-50 dark:border-gray-700 dark:bg-gray-900"
      @submit.prevent="submit()">
      <div class="border-b border-gray-200 p-5 dark:border-gray-700">
        <errors :errors="form.errors" />

        <text-input
          v-model="form.name"
          :label="$t('Name')"
          :type="'text'"
          :input-class="'block w-full'"
          :required="true"
          :autocomplete="false"
          :maxlength="255"
          :class="'mb-4'" />

        <text-input
          v-model="form.url"
          :label="$t('Payload URL')"
          :type="'url'"
          :input-class="'block w-full'"
          :required="true"
          :autocomplete="false"
          :maxlength="2048"
          :class="'mb-4'" />

        <p class="mb-2 block text-sm">{{ $t('Events') }}</p>
        <div class="grid grid-cols-1 gap-1 sm:grid-cols-2">
          <label v-for="event in data.webhook_events" :key="event" class="flex items-center gap-2 text-sm">
            <input v-model="form.events" type="checkbox" :value="event" class="rounded-xs border-gray-300" />
            {{ event }}
          </label>
        </div>
        <p class="mt-2 text-xs text-gray-500">{{ $t('Leave every event unchecked to receive all of them.') }}</p>
      </div>

      <div class="flex justify-between p-5">
        <pretty-span :text="$t('Cancel')" :class="'me-3'" @click="createModalShown = false" />
        <pretty-button :text="$t('Create webhook')" :state="loadingState" :icon="'plus'" />
      </div>
    </form>

    <!-- list -->
    <ul
      v-if="localWebhooks.length > 0"
      class="mb-6 rounded-lg border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-900">
      <li
        v-for="webhook in localWebhooks"
        :key="webhook.id"
        class="item-list border-b border-gray-200 hover:bg-slate-50 dark:border-gray-700 dark:bg-slate-900 dark:hover:bg-slate-800">
        <div class="flex items-center justify-between px-5 py-2">
          <div class="min-w-0">
            <p class="flex items-center gap-2">
              <span class="font-medium">{{ webhook.name }}</span>
              <span
                class="rounded-full px-2 py-0.5 text-xs"
                :class="
                  webhook.active
                    ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-200'
                    : 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-300'
                ">
                {{ webhook.active ? $t('active') : $t('paused') }}
              </span>
            </p>
            <p class="truncate text-xs text-gray-500">{{ webhook.url }}</p>
            <p class="text-xs text-gray-400">
              {{ webhook.events.length > 0 ? webhook.events.join(', ') : $t('All events') }}
            </p>
            <p class="mt-1 text-xs text-gray-400">
              {{ $t('Secret') }}: <code class="select-all">{{ webhook.secret }}</code>
            </p>
          </div>

          <ul class="shrink-0 text-sm">
            <li class="me-4 inline cursor-pointer text-blue-500 hover:underline" @click="toggle(webhook)">
              {{ webhook.active ? $t('Pause') : $t('Resume') }}
            </li>
            <li
              class="inline cursor-pointer text-red-500 hover:text-red-900 dark:hover:text-red-100"
              @click="destroy(webhook)">
              {{ $t('Delete') }}
            </li>
          </ul>
        </div>
      </li>
    </ul>

    <!-- blank state -->
    <div
      v-if="localWebhooks.length === 0"
      class="mb-6 rounded-lg border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-900">
      <p class="p-5 text-center">
        {{ $t('Webhooks let your website, app or automations react to changes in the CRM.') }}
      </p>
    </div>
  </div>
</template>

<script>
import Errors from '@/Shared/Form/Errors.vue';
import PrettyButton from '@/Shared/Form/PrettyButton.vue';
import PrettySpan from '@/Shared/Form/PrettySpan.vue';
import TextInput from '@/Shared/Form/TextInput.vue';

export default {
  components: {
    Errors,
    PrettyButton,
    PrettySpan,
    TextInput,
  },

  props: {
    data: {
      type: Object,
      default: null,
    },
  },

  data() {
    return {
      loadingState: '',
      createModalShown: false,
      localWebhooks: [],
      form: {
        name: '',
        url: '',
        events: [],
        errors: [],
      },
    };
  },

  mounted() {
    this.localWebhooks = this.data.webhooks;
  },

  methods: {
    submit() {
      this.loadingState = 'loading';

      axios
        .post(this.data.url.webhook_store, { name: this.form.name, url: this.form.url, events: this.form.events })
        .then((response) => {
          this.flash(this.$t('The webhook has been created'), 'success');
          this.localWebhooks.push(response.data.data);
          this.loadingState = null;
          this.createModalShown = false;
          this.form.name = '';
          this.form.url = '';
          this.form.events = [];
        })
        .catch((error) => {
          this.loadingState = null;
          this.form.errors = error.response.data;
        });
    },

    toggle(webhook) {
      axios.put(webhook.urls.update, { active: !webhook.active }).then((response) => {
        const index = this.localWebhooks.findIndex((x) => x.id === webhook.id);
        this.localWebhooks.splice(index, 1, response.data.data);
      });
    },

    destroy(webhook) {
      if (confirm(this.$t('Are you sure? This action cannot be undone.'))) {
        axios.delete(webhook.urls.destroy).then(() => {
          this.flash(this.$t('The webhook has been deleted'), 'success');
          this.localWebhooks = this.localWebhooks.filter((x) => x.id !== webhook.id);
        });
      }
    },
  },
};
</script>
