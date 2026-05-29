export const PERMISSIONS = [
  { key: 'view_inventory', label: 'عرض المخزون' },
  { key: 'add_products', label: 'إضافة منتجات' },
  { key: 'edit_inventory', label: 'تعديل المخزون' },
  { key: 'delete_products', label: 'حذف المنتجات' },
  { key: 'use_pos', label: 'استخدام الكاشير' },
  { key: 'view_sales_invoices', label: 'عرض فواتير المبيعات' },
  { key: 'view_purchase_invoices', label: 'عرض فواتير الشراء' },
  { key: 'create_purchase_invoices', label: 'إنشاء فواتير شراء' },
  { key: 'process_returns', label: 'تنفيذ الإرجاع' },
  { key: 'view_dashboard', label: 'عرض التقارير' },
  { key: 'manage_employees', label: 'إدارة الموظفين' },
];

export const ALL_PERMISSION_KEYS = PERMISSIONS.map((p) => p.key);
