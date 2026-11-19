<script setup>
import { useRoute } from 'vue-router';
import { computed, ref, watch, onMounted } from 'vue';
import { navigation } from '@/config/navigation';
import { useAuthStore } from '@/stores/auth';
import { filterNavigation } from '@/utils/navigation';

defineProps({
  isOpen: {
    type: Boolean,
    default: true
  }
});

const emit = defineEmits(['close']);

const route = useRoute();
const authStore = useAuthStore();

// Hanya menu yang boleh dibuka grup aktif (lihat config/navigation.js).
const visibleNavigation = computed(() => filterNavigation(navigation, authStore.menuLinks));


const expandedMenus = ref({});

const toggleSubmenu = (menuName) => {
  expandedMenus.value[menuName] = !expandedMenus.value[menuName];
};

const handleMenuClick = (item) => {
  if (item.disabled) {
    return;
  }
  if (item.submenu) {
    toggleSubmenu(item.name);
  }
};

const checkActiveSubmenu = () => {
  navigation.forEach(group => {
    group.items.forEach(item => {
      if (item.submenu) {
        let isItemActive = false;
        
        item.submenu.forEach(sub => {
          if (sub.submenu) {
            const isSubActive = sub.submenu.some(nestedSub => route.path.startsWith(nestedSub.path));
            if (isSubActive) {
              expandedMenus.value[sub.name] = true;
              isItemActive = true;
            }
          } else {
            if (route.path.startsWith(sub.path)) {
              isItemActive = true;
            }
          }
        });

        if (isItemActive) {
          expandedMenus.value[item.name] = true;
        }
      }
    });
  });
};

const isItemActive = (item) => {
  if (!item.submenu) return route.path === item.path;
  return item.submenu.some(sub => {
    if (sub.submenu) return sub.submenu.some(s => route.path.startsWith(s.path));
    return route.path.startsWith(sub.path);
  });
};

const isSubItemActive = (sub) => {
  if (!sub.submenu) return route.path === sub.path;
  return sub.submenu.some(s => route.path.startsWith(s.path));
};

onMounted(() => {
  checkActiveSubmenu();
});

watch(() => route.path, () => {
  checkActiveSubmenu();
});
</script>

<template>
  <aside class="app-sidebar" :class="{ 'app-sidebar--open': isOpen }" aria-label="Sidebar Navigasi">
    <router-link
      to="/dashboard"
      class="sidebar-brand"
      aria-label="BigSirs SIMRS - Dashboard"
    >
      <img
        src="@/assets/logo/logo-sisfo.webp"
        alt=""
        class="sidebar-brand__logo"
      />
      <span class="sidebar-brand__text">
        <strong>BigSirs SIMRS</strong>
        <small>PT SISFOMEDIKA</small>
      </span>
    </router-link>

    <nav class="sidebar-nav">
      <template v-for="(group, idx) in visibleNavigation" :key="idx">
        <h3 class="nav-group-title">{{ group.label }}</h3>
        <ul class="nav-list">
          <li v-for="item in group.items" :key="item.name" class="nav-item">
            <!-- Normal Link -->
            <router-link
              v-if="!item.disabled && !item.submenu"
              :to="item.path"
              class="nav-link"
              :class="{ 'nav-link--active': route.path === item.path || (item.path !== '/dashboard' && route.path.startsWith(item.path + '/')) }"
              :aria-current="route.path === item.path ? 'page' : undefined"
            >
              <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path :d="item.icon" />
              </svg>
              <span>{{ item.name }}</span>
            </router-link>

            <!-- Submenu Parent -->
            <button
              v-else-if="!item.disabled && item.submenu"
              class="nav-link nav-link--submenu"
              :class="{ 'nav-link--active-parent': isItemActive(item) }"
              type="button"
              @click="handleMenuClick(item)"
              :aria-expanded="expandedMenus[item.name] || false"
              :aria-controls="'submenu-' + item.name.replace(/\s+/g, '-').toLowerCase()"
            >
              <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path :d="item.icon" />
              </svg>
              <span>{{ item.name }}</span>
              <svg class="submenu-icon" :class="{ 'submenu-icon--open': expandedMenus[item.name] }" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="6 9 12 15 18 9"></polyline>
              </svg>
            </button>

            <!-- Disabled -->
            <button
              v-else
              class="nav-link nav-link--disabled"
              type="button"
              @click="handleMenuClick(item)"
              title="Fitur belum tersedia"
            >
              <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path :d="item.icon" />
              </svg>
              <span>{{ item.name }}</span>
            </button>

            <!-- Submenu Items (Level 2) -->
            <div
              v-if="item.submenu"
              class="submenu-collapse"
              :class="{ 'submenu-collapse--open': expandedMenus[item.name] }"
            >
              <div class="submenu-collapse__inner">
                <ul class="submenu-list" :id="'submenu-' + item.name.replace(/\s+/g, '-').toLowerCase()">
                  <li v-for="sub in item.submenu" :key="sub.name" class="submenu-item">
                    <!-- Nested Submenu Group (Level 2 Parent + Level 3 Items) -->
                    <template v-if="sub.submenu">
                      <button
                        v-if="!sub.disabled"
                        class="submenu-link submenu-link--group"
                        :class="{ 'submenu-link--active-parent': isSubItemActive(sub) }"
                        type="button"
                        @click="handleMenuClick(sub)"
                        :aria-expanded="expandedMenus[sub.name] || false"
                        :aria-controls="'submenu-' + sub.name.replace(/\s+/g, '-').toLowerCase()"
                      >
                        <span>{{ sub.name }}</span>
                        <svg class="submenu-icon" :class="{ 'submenu-icon--open': expandedMenus[sub.name] }" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                          <polyline points="6 9 12 15 18 9"></polyline>
                        </svg>
                      </button>

                      <div
                        class="submenu-collapse"
                        :class="{ 'submenu-collapse--open': expandedMenus[sub.name] }"
                      >
                        <div class="submenu-collapse__inner">
                          <ul class="nested-submenu-list" :id="'submenu-' + sub.name.replace(/\s+/g, '-').toLowerCase()">
                            <li v-for="nestedSub in sub.submenu" :key="nestedSub.name" class="nested-submenu-item">
                              <router-link
                                v-if="!nestedSub.disabled"
                                :to="nestedSub.path"
                                class="nested-submenu-link"
                                :class="{ 'nested-submenu-link--active': route.path === nestedSub.path }"
                              >
                                {{ nestedSub.name }}
                              </router-link>
                              <button
                                v-else
                                class="nested-submenu-link nested-submenu-link--disabled"
                                type="button"
                                title="Fitur belum tersedia"
                              >
                                {{ nestedSub.name }}
                              </button>
                            </li>
                          </ul>
                        </div>
                      </div>
                    </template>

                    <!-- Normal Submenu Link -->
                    <router-link
                      v-else-if="!sub.disabled"
                      :to="sub.path"
                      class="submenu-link"
                      :class="{ 'submenu-link--active': route.path === sub.path }"
                    >
                      {{ sub.name }}
                    </router-link>
                    
                    <!-- Disabled Submenu Link -->
                    <button
                      v-else
                      class="submenu-link submenu-link--disabled"
                      type="button"
                      title="Fitur belum tersedia"
                    >
                      {{ sub.name }}
                    </button>
                  </li>
                </ul>
              </div>
            </div>
          </li>
        </ul>
      </template>
    </nav>

    <div class="sidebar-footer">
      <div class="integration-status">
        <h4 class="integration-title">Status Integrasi Nasional</h4>
        <ul class="integration-list">
          <li>
            <span>SatuSehat Kemenkes</span>
            <span class="status-badge status-online">ONLINE</span>
          </li>
          <li>
            <span>BPJS V-Claim 2.0</span>
            <span class="status-badge status-online">ONLINE</span>
          </li>
        </ul>
      </div>
    </div>
  </aside>

  <div v-if="isOpen" class="sidebar-overlay" @click="emit('close')" aria-hidden="true"></div>
</template>

<style scoped>
.app-sidebar {
  position: fixed;
  top: 0;
  left: 0;
  bottom: 0;
  width: var(--sidebar-width);
  background: #ffffff;
  border-right: 1px solid var(--color-border-soft);
  z-index: 40;
  display: flex;
  flex-direction: column;
  transition: transform 0.3s ease;
}

.sidebar-brand {
  height: var(--topbar-height);
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 0 1.25rem;
  border-bottom: 1px solid var(--color-border-soft);
  min-width: 0;
  text-decoration: none;
}

.sidebar-brand__logo {
  display: block;
  width: 38px;
  height: 38px;
  flex-shrink: 0;
  object-fit: contain;
}

.sidebar-brand__text {
  display: flex;
  min-width: 0;
  flex-direction: column;
  line-height: 1.2;
}

.sidebar-brand__text strong {
  color: var(--color-text-navy);
  font-size: 0.95rem;
  font-weight: 700;
}

.sidebar-brand__text small {
  margin-top: 3px;
  color: var(--color-text-secondary);
  font-size: 0.65rem;
  letter-spacing: 0.05em;
  font-weight: 600;
}

.sidebar-nav {
  flex: 1;
  overflow-y: auto;
  padding: 1.5rem 1rem;
}

.nav-group-title {
  font-size: 0.7rem;
  font-weight: 600;
  color: var(--color-text-secondary);
  margin-bottom: 0.75rem;
  letter-spacing: 0.05em;
}

.nav-list {
  list-style: none;
  padding: 0;
  margin: 0 0 1.5rem 0;
}

.nav-item {
  margin-bottom: 0.25rem;
}

.nav-link {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  padding: 0.6rem 0.75rem;
  border-radius: 8px;
  text-decoration: none;
  color: var(--color-text-navy);
  font-size: 0.9rem;
  font-weight: 500;
  transition: all 0.2s;
  background: transparent;
  border: none;
  width: 100%;
  text-align: left;
  cursor: pointer;
  font-family: inherit;
}

.nav-link:hover:not(.nav-link--disabled) {
  background: var(--color-primary-light);
}

.nav-link--active {
  background: var(--color-primary) !important;
  color: #ffffff;
}

.nav-link--disabled {
  color: #94a3b8;
  cursor: not-allowed;
}

.nav-icon {
  width: 18px;
  height: 18px;
}

.nav-link--submenu {
  justify-content: space-between;
}

.nav-link--submenu span {
  flex: 1;
}

.submenu-icon {
  width: 16px;
  height: 16px;
  transition: transform 250ms ease-in-out;
}

.submenu-icon--open {
  transform: rotate(180deg);
}

.submenu-collapse {
  display: grid;
  grid-template-rows: 0fr;
  transition: grid-template-rows 250ms ease-in-out, visibility 250ms ease-in-out;
  visibility: hidden;
}

.submenu-collapse--open {
  grid-template-rows: 1fr;
  visibility: visible;
}

.submenu-collapse__inner {
  min-height: 0;
  overflow: hidden;
  opacity: 0;
  transform: translateY(-4px);
  transition: opacity 250ms ease-in-out, transform 250ms ease-in-out;
}

.submenu-collapse--open > .submenu-collapse__inner {
  opacity: 1;
  transform: translateY(0);
}

@media (prefers-reduced-motion: reduce) {
  .submenu-collapse,
  .submenu-collapse__inner,
  .submenu-icon {
    transition: none !important;
  }

  .submenu-collapse__inner {
    transform: none !important;
  }
}

.nav-link--active-parent {
  color: var(--color-primary);
  background: var(--color-primary-light);
}

.nav-link--active-parent .nav-icon {
  color: var(--color-primary);
}

.submenu-list {
  list-style: none;
  padding: 0;
  margin: 0;
  padding-left: 2.25rem;
  margin-top: 0.25rem;
}

.submenu-item {
  margin-bottom: 0.2rem;
}

.submenu-link {
  display: flex;
  align-items: center;
  padding: 0.5rem 0.75rem;
  font-size: 0.85rem;
  color: var(--color-text-secondary);
  text-decoration: none;
  border-radius: 6px;
  transition: all 0.2s;
  background: transparent;
  border: none;
  width: 100%;
  text-align: left;
  font-family: inherit;
  font-weight: 500;
  cursor: pointer;
}

.submenu-link--group {
  justify-content: space-between;
}

.submenu-link:hover:not(.submenu-link--disabled) {
  color: var(--color-primary);
  background: var(--color-page-bg);
}

.submenu-link--active {
  color: var(--color-primary);
  font-weight: 600;
  background: var(--color-page-bg);
}

.submenu-link--active-parent {
  color: var(--color-primary);
  background: var(--color-page-bg);
}

.submenu-link--disabled {
  color: #94a3b8;
  cursor: not-allowed;
}

.nested-submenu-list {
  list-style: none;
  padding: 0;
  margin: 0;
  padding-left: 1rem;
  margin-top: 0.15rem;
}

.nested-submenu-item {
  margin-bottom: 0.15rem;
}

.nested-submenu-link {
  display: block;
  padding: 0.4rem 0.75rem;
  font-size: 0.8rem;
  color: var(--color-text-secondary);
  text-decoration: none;
  border-radius: 6px;
  transition: all 0.2s;
  background: transparent;
  border: none;
  width: 100%;
  text-align: left;
  font-family: inherit;
  font-weight: 500;
  cursor: pointer;
}

.nested-submenu-link:hover:not(.nested-submenu-link--disabled) {
  color: var(--color-primary);
  background: var(--color-page-bg);
}

.nested-submenu-link--active {
  color: var(--color-primary);
  font-weight: 600;
  background: var(--color-page-bg);
}

.nested-submenu-link--disabled {
  color: #94a3b8;
  cursor: not-allowed;
}

.sidebar-footer {
  padding: 1.25rem;
  border-top: 1px solid var(--color-border-soft);
}

.integration-status {
  background: var(--color-page-bg);
  border-radius: 8px;
  padding: 0.75rem;
}

.integration-title {
  font-size: 0.7rem;
  color: var(--color-text-secondary);
  margin: 0 0 0.5rem 0;
  font-weight: 600;
}

.integration-list {
  list-style: none;
  padding: 0;
  margin: 0;
  font-size: 0.75rem;
}

.integration-list li {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 0.25rem;
  color: var(--color-text-navy);
}

.status-badge {
  font-size: 0.6rem;
  padding: 0.15rem 0.4rem;
  border-radius: 12px;
  font-weight: 600;
}

.status-online {
  background: #d1fae5;
  color: #059669;
}

.sidebar-overlay {
  display: none;
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: rgba(0, 0, 0, 0.4);
  z-index: 30;
}

@media (max-width: 1024px) {
  .app-sidebar {
    transform: translateX(-100%);
  }
  .app-sidebar--open {
    transform: translateX(0);
  }
  .sidebar-overlay {
    display: block;
  }
}
</style>
