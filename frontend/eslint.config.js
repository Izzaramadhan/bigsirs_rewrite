import { defineConfig, globalIgnores } from 'eslint/config'
import globals from 'globals'
import js from '@eslint/js'
import pluginVue from 'eslint-plugin-vue'
import pluginVitest from '@vitest/eslint-plugin'
import pluginOxlint from 'eslint-plugin-oxlint'
import skipFormatting from 'eslint-config-prettier/flat'

export default defineConfig([
  {
    name: 'app/files-to-lint',
    files: ['**/*.{vue,js,mjs,jsx}'],
  },

  globalIgnores(['**/dist/**', '**/dist-ssr/**', '**/coverage/**', '**/*.cjs']),

  {
    languageOptions: {
      globals: {
        ...globals.browser,
      },
    },
  },

  js.configs.recommended,
  ...pluginVue.configs['flat/essential'],

  {
    ...pluginVitest.configs.recommended,
    files: ['src/**/__tests__/*'],
  },

  ...pluginOxlint.buildFromOxlintConfigFile('.oxlintrc.json'),

  {
    // Modul yang sudah memakai design system. Tambahkan path modul berikutnya
    // di sini DAN di src/assets/styles/index.css (@source) saat migrasi.
    name: 'app/design-system',
    files: [
      'src/components/ui/**/*.vue',
      'src/components/master-data/beds/**/*.vue',
      'src/views/master-data/bed/BedView.vue',
      'src/views/billing/{BillingView,BillingOrderView}.vue',
      'src/views/billing/components/{BillingDailyListCard,BillingFiltersCard,BillingDetailModal,BillingOrderCategoryTab,BillingOrdersTab,BillingPaymentModal,BillingReceiptModal,BillingVerifyModal}.vue',
      'src/views/pharmacy/{PharmacyView,PharmacyExaminationView}.vue',
      'src/views/pharmacy/components/{PharmacyFiltersBar,PharmacyListCard,PharmacyOrderDetailModal,PharmacyActionPreviewModal,PharmacySearchableSelect,PharmacyDocumentPreviewModal}.vue',
    ],
    rules: {
      'vue/no-restricted-block': [
        'error',
        {
          element: 'style',
          message:
            'Pakai utility Tailwind + token. Lihat docs/frontend/standar-ui.md. Butuh gaya baru? Tambah variant di components/ui.',
        },
      ],
      'vue/no-static-inline-styles': 'error',
      // Larang warna arbitrer seperti bg-[#fff] / text-[rgb(...)] — pakai token.
      'vue/no-restricted-class': ['error', '/\\[(#|rgb|hsl)/'],
      'vue/require-default-prop': 'error',
      'vue/require-explicit-emits': 'error',
      'vue/no-unused-properties': 'error',
    },
  },

  skipFormatting,
])
