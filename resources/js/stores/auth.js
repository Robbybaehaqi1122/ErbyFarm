import { http } from '@/services/http'
import { localeFromLanguage, setLocale } from '@/plugins/i18n'

const defaultModuleAccess = {
  farms: { view: ['admin', 'developer', 'operator', 'viewer'], create: ['admin', 'developer', 'operator'], update: ['admin', 'developer', 'operator'], delete: ['admin', 'developer'] },
  houses: { view: ['admin', 'developer', 'operator', 'viewer'], create: ['admin', 'developer', 'operator'], update: ['admin', 'developer', 'operator'], delete: ['admin', 'developer'] },
  livestock: { view: ['admin', 'developer', 'operator', 'viewer'], create: ['admin', 'developer', 'operator'], update: ['admin', 'developer', 'operator'], delete: ['admin', 'developer'] },
  production: { view: ['admin', 'developer', 'operator', 'viewer'], create: ['admin', 'developer', 'operator'], update: ['admin', 'developer', 'operator'], delete: ['admin', 'developer'] },
  reports: { view: ['admin', 'developer', 'operator', 'viewer'] },
  finance: { view: ['admin', 'developer', 'operator', 'viewer'], create: ['admin', 'developer', 'operator'], update: ['admin', 'developer', 'operator'], delete: ['admin', 'developer'] },
  inventory: { view: ['admin', 'developer', 'operator', 'viewer'], create: ['admin', 'developer', 'operator'], update: ['admin', 'developer', 'operator'], delete: ['admin', 'developer'] },
  health: { view: ['admin', 'developer', 'operator', 'viewer'], create: ['admin', 'developer', 'operator'], update: ['admin', 'developer', 'operator'], delete: ['admin', 'developer'] },
}

export const useAuthStore = defineStore('auth', () => {
  const user = ref(null)
  const initialized = ref(false)
  const loading = ref(false)

  let initialization = null

  const isAuthenticated = computed(() => Boolean(user.value))
  const roles = computed(() => user.value?.roles ?? [])
  const isDeveloper = computed(() => roles.value.includes('developer'))
  const isAdmin = computed(() => roles.value.includes('admin') || isDeveloper.value)

  watch(user, currentUser => {
    const preferredLocale = localeFromLanguage(currentUser?.language)

    if (preferredLocale)
      setLocale(preferredLocale)
  })

  async function fetchUser({ force = false } = {}) {
    if (initialized.value && !force)
      return user.value

    if (initialization && !force)
      return initialization

    initialization = (async () => {
      try {
        const response = await http.get('/api/auth/me')

        user.value = response.user
      }
      catch (error) {
        if (error.status !== 401)
          console.error(error)

        user.value = null
      }
      finally {
        initialized.value = true
        initialization = null
      }

      return user.value
    })()

    return initialization
  }

  async function login(credentials) {
    loading.value = true

    try {
      const response = await http.post('/api/auth/login', credentials)

      user.value = response.user
      initialized.value = true

      return user.value
    }
    finally {
      loading.value = false
    }
  }

  async function logout() {
    loading.value = true

    try {
      await http.post('/api/auth/logout')
    }
    catch (error) {
      if (error.status !== 401)
        console.error(error)
    }
    finally {
      user.value = null
      initialized.value = true
      loading.value = false
    }
  }

  function hasRole(...allowed) {
    return allowed.flat().some(role => roles.value.includes(role))
  }

  function canAccessModule(module, action) {
    if (isDeveloper.value)
      return true

    if (user.value?.permissions_configured)
      return user.value.module_permissions?.includes(`${module}.${action}`) ?? false

    return defaultModuleAccess[module]?.[action]?.some(role => roles.value.includes(role)) ?? false
  }

  return {
    user,
    roles,
    isAuthenticated,
    isAdmin,
    isDeveloper,
    initialized,
    loading,
    fetchUser,
    login,
    logout,
    hasRole,
    canAccessModule,
  }
})
