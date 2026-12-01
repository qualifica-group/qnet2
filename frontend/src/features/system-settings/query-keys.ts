/** Query keys of the system settings page (spec 0440). */
export const systemSettingsKeys = {
  all: ['system-settings'] as const,
  parentCategoryMenus: () => [...systemSettingsKeys.all, 'parent-category-menus'] as const,
}
