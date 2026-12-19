import { createI18n } from 'vue-i18n'
import messages from '@/locales/messages'

const storageKey = 'erbyfarm.locale'
const supportedLocales = ['id', 'en']

const savedLocale = localStorage.getItem(storageKey)
const initialLocale = supportedLocales.includes(savedLocale) ? savedLocale : 'id'

export const i18n = createI18n({
  legacy: false,
  locale: initialLocale,
  fallbackLocale: 'id',
  messages,
})

export function setLocale(locale) {
  if (!supportedLocales.includes(locale))
    throw new Error(`Unsupported locale: ${locale}`)

  i18n.global.locale.value = locale
  localStorage.setItem(storageKey, locale)
  document.documentElement.lang = locale
}

export function localeFromLanguage(language) {
  const normalized = language?.trim().toLowerCase()

  if (normalized === 'en' || normalized?.startsWith('english'))
    return 'en'

  if (normalized === 'id' || normalized?.startsWith('indonesian') || normalized?.startsWith('bahasa indonesia'))
    return 'id'

  return null
}

export default app => {
  app.use(i18n)
  document.documentElement.lang = initialLocale
}
