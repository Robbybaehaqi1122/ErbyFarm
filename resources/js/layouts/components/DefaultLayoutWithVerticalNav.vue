<script setup>
import NavItems from '@/layouts/components/NavItems.vue'
import poultryosBanner from '@images/poultryos-banner.png'
import poultryosBannerSmall from '@images/poultryos-banner-small.png'
import VerticalNavLayout from '@layouts/components/VerticalNavLayout.vue'
import Footer from '@/layouts/components/Footer.vue'
import NavbarThemeSwitcher from '@/layouts/components/NavbarThemeSwitcher.vue'
import NavbarLanguageSwitcher from '@/layouts/components/NavbarLanguageSwitcher.vue'
import UserProfile from '@/layouts/components/UserProfile.vue'
import { useI18n } from 'vue-i18n'

const { t } = useI18n()
</script>

<template>
  <VerticalNavLayout>
    <!-- 👉 navbar -->
    <template #navbar="{ toggleVerticalOverlayNavActive }">
      <div class="d-flex h-100 align-center">
        <!-- 👉 Vertical nav toggle in overlay mode -->
        <IconBtn
          class="ms-n3 d-lg-none"
          @click="toggleVerticalOverlayNavActive(true)"
        >
          <VIcon icon="bx-menu" />
        </IconBtn>

        <!-- 👉 Search -->
        <div
          class="d-flex align-center cursor-pointer ms-lg-n3"
          style="user-select: none;"
        >
          <!-- 👉 Search Trigger button -->
          <IconBtn>
            <VIcon icon="bx-search" />
          </IconBtn>

          <span class="d-none d-md-flex align-center text-disabled ms-2">
            <span class="me-2">{{ t('nav.search') }}</span>
            <span class="meta-key">&#8984;K</span>
          </span>
        </div>

        <VSpacer />

        <IconBtn :aria-label="t('nav.notifications')">
          <VIcon icon="bx-bell" />
        </IconBtn>

        <NavbarThemeSwitcher class="me-1" />

        <NavbarLanguageSwitcher />

        <UserProfile />
      </div>
    </template>

    <template #vertical-nav-header="{ toggleIsOverlayNavActive }">
      <RouterLink
        to="/"
        class="app-logo app-title-wrapper"
      >
        <img
          :src="poultryosBanner"
          alt="PoultryOS"
          class="app-logo-banner app-logo-banner-full"
        >
        <img
          :src="poultryosBannerSmall"
          alt="PoultryOS"
          class="app-logo-banner app-logo-banner-small"
        >
      </RouterLink>

      <IconBtn
        class="d-block d-lg-none"
        @click="toggleIsOverlayNavActive(false)"
      >
        <VIcon icon="bx-x" />
      </IconBtn>
    </template>

    <template #vertical-nav-content>
      <NavItems />
    </template>

    <!-- 👉 Pages -->
    <slot />

    <!-- 👉 Footer -->
    <template #footer>
      <Footer />
    </template>
  </VerticalNavLayout>
</template>

<style lang="scss" scoped>
.meta-key {
  border: thin solid rgba(var(--v-border-color), var(--v-border-opacity));
  border-radius: 6px;
  block-size: 1.5625rem;
  line-height: 1.3125rem;
  padding-block: 0.125rem;
  padding-inline: 0.25rem;
}

.app-logo {
  display: flex;
  align-items: center;
  column-gap: 0.75rem;

  .app-logo-title {
    font-size: 1.25rem;
    font-weight: 500;
    line-height: 1.75rem;
    text-transform: uppercase;
  }

  .app-logo-banner {
    display: block;
    max-inline-size: 100%;
    object-fit: contain;
  }

  .app-logo-banner-full {
    inline-size: 212px;
  }

  .app-logo-banner-small {
    display: none;
    inline-size: 64px;
  }
}

:global(.layout-vertical-nav-collapsed .layout-vertical-nav:not(:hover) .app-logo-banner-full) {
  display: none;
}

:global(.layout-vertical-nav-collapsed .layout-vertical-nav:not(:hover) .app-logo-banner-small) {
  display: block;
}

:global(.v-theme--dark) .app-logo {
  padding: 4px 8px;
  border-radius: 8px;
  background-color: #fff;
}
</style>
