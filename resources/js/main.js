import { createApp } from 'vue'
import App from '@/App.vue'
import { registerPlugins } from '@core/utils/plugins'
import { router } from '@/plugins/router'
import { store } from '@/plugins/pinia'
import * as Sentry from '@sentry/vue'
import { createSentryPiniaPlugin } from '@sentry/vue'

// Styles
import '@core-scss/template/index.scss'
import '@layouts/styles/index.scss'
import '@styles/styles.scss'

// Create vue app
const app = createApp(App)

// Sentry (init before Pinia plugin so captureSentryPiniaPlugin can register)
Sentry.init({
  app,
  dsn: import.meta.env.VITE_SENTRY_DSN,
  environment: import.meta.env.VITE_SENTRY_ENVIRONMENT || 'development',
  release: import.meta.env.VITE_SENTRY_RELEASE || import.meta.env.MODE,
  integrations: [
    Sentry.browserTracingIntegration({ router }),
    Sentry.replayIntegration(),
    Sentry.feedbackIntegration({
      colorScheme: 'system',
    }),
  ],
  tracesSampleRate: import.meta.env.VITE_SENTRY_TRACES_SAMPLE_RATE
    ? Number(import.meta.env.VITE_SENTRY_TRACES_SAMPLE_RATE)
    : 1.0,
  tracePropagationTargets: [
    'localhost',
    /^https?:\/\/.*\/api/,
  ],
  replaysSessionSampleRate: 0.1,
  replaysOnErrorSampleRate: 1.0,
  dataCollection: {
    userInfo: true,
  },
})

// Pinia (already registered by registerPlugins; add Sentry plugin first)
store.use(createSentryPiniaPlugin())

// Register plugins
registerPlugins(app)

// Mount vue app
app.mount('#app')
