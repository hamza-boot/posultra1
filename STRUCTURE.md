# 📊 هيكل مشروع PosUltra

## 🌳 شجرة المشروع الكاملة

```
posultra1/
│
├── 📄 index.php                          [لوحة التحكم - Dashboard]
├── 📄 pos.php                            [واجهة نقطة البيع - Point of Sale]
├── 📄 inventory.php                      [إدارة المخزون - Inventory Management]
│
├── 📁 api/                               [نقاط الاتصال والواجهات البرمجية - API Endpoints]
│   ├── check_barcode.php                 [✓ التحقق من الباركود]
│   ├── add_product.php                   [✓ إضافة/تحديث المنتجات]
│   ├── get_inventory.php                 [✓ جلب المخزون بالبحث والفلترة]
│   ├── make_sale.php                     [⏳ معالجة البيع (قيد الإنشاء)]
│   └── create_invoice.php                [✓ حفظ الفاتورة وخصم المخزون]
│
├── 📁 config/                            [ملفات الإعدادات - Configuration]
│   └── db.php                            [إعدادات قاعدة البيانات - Database Connection]
│
├── 📁 includes/                          [الملفات المشتركة - Shared Files]
│   ├── header.php                        [رأس الصفحة والقوائم - Header & Navigation]
│   └── footer.php                        [تذييل الصفحة - Footer & Scripts]
│
└── 📁 assets/                            [الملفات الثابتة والموارد - Static Files]
    ├── 📁 css/
    │   └── style.css                     [أنماط CSS الرئيسية - Main Styles]
    │
    └── 📁 js/
        ├── main.js                       [وظائف JavaScript المشتركة - Shared Functions]
        └── pos.js                        [وظائف سلة التسوق والفاتورة - Cart & Invoice]
```

---

## 📋 وصف كل مجلد وملف

### 🏠 **الملفات الرئيسية (Root Level)**

| الملف | الوصف | الحالة |
|------|-------|--------|
| `index.php` | لوحة التحكم الرئيسية - عرض التقارير والملخصات | ✅ جاهز |
| `pos.php` | واجهة البيع - إدارة سلة المشتريات والفاتورة | ✅ جاهز |
| `inventory.php` | إدارة المخزون - إضافة/تعديل المنتجات | ✅ جاهز |

---

### 🔌 **مجلد API - نقاط الاتصال**
```
api/
├── check_barcode.php
│   ├── الطلب: GET /api/check_barcode.php?barcode=123456789
│   ├── الوظيفة: البحث عن المنتج وإرجاع بيانات والمخزون من جميع الفروع
│   └── الاستجابة: JSON {success, product_data, inventory_per_branch}
│
├── add_product.php
│   ├── الطلب: POST (form-data)
│   ├── المعاملات: barcode, name, category, prices, quantity, branch_id
│   ├── الوظيفة: إضافة منتج جديد أو تحديث مخزون الفرع
│   └── الميزة: استخدام Transactions للأمان
│
├── get_inventory.php
│   ├── الطلب: GET /api/get_inventory.php?branch_id=1&search=كلمة
│   ├── الوظيفة: جلب قائمة المخزون مع البحث والفلترة
│   └── الاستجابة: قائمة المنتجات مع حالة المخزون (متوفر/تحذير/نفد)
│
├── make_sale.php
│   ├── الطلب: POST (JSON)
│   ├── الوظيفة: معالجة عملية البيع والحسابات
│   └── الحالة: قيد التطوير ⏳
│
└── create_invoice.php
    ├── الطلب: POST (JSON)
    ├── المعاملات: branch_id, total_amount, paid_amount, cart[]
    ├── الوظيفة: حفظ الفاتورة وخصم المخزون
    └── الاستجابة: invoice_id وتأكيد الحفظ
```

---

### ⚙️ **مجلد Config - الإعدادات**
```
config/
└── db.php
    ├── المضيف: localhost
    ├── قاعدة البيانات: posultra
    ├── المستخدم: root
    ├── كلمة المرور: (فارغة في XAMPP)
    ├── الترميز: utf8mb4
    └── الطريقة: PDO Prepared Statements
```

---

### 📦 **مجلد Includes - الملفات المشتركة**
```
includes/
├── header.php
│   ├── رأس صفحة HTML
│   ├── قوائم التنقل
│   └── الملفات المشتركة (CSS مشترك)
│
└── footer.php
    ├── تذييل الصفحة
    └── تضمين ملفات JavaScript
```

---

### 🎨 **مجلد Assets - الملفات الثابتة**
```
assets/
├── css/
│   └── style.css
│       ├── أنماط عامة
│       ├── Tailwind CSS (من CDN)
│       └── Font Awesome (من CDN)
│
└── js/
    ├── main.js
    │   ├── وظائف مشتركة
    │   └── معالجات الأخطاء
    │
    └── pos.js
        ├── إضافة/حذف من السلة
        ├── حساب الإجماليات
        ├── حساب الصرف (التغيير)
        └── إرسال الفاتورة
```

---

## 📊 إحصائيات المشروع

| الفئة | العدد | التفاصيل |
|------|------|--------|
| **صفحات PHP** | 3 | index, pos, inventory |
| **نقاط API** | 5 | 4 مكتملة + 1 قيد التطوير |
| **ملفات الإعدادات** | 1 | db.php |
| **ملفات مشتركة** | 2 | header, footer |
| **ملفات JavaScript** | 2 | main.js, pos.js |
| **ملفات CSS** | 1 | style.css |
| **إجمالي الملفات** | **14** | |

---

## 🔄 سير العمل الرئيسي

### 1️⃣ **عملية البيع (POS)**
```
pos.php
  ↓ (GET) /api/check_barcode.php
  ↓ (البحث عن المنتج بالباركود)
  ↓ (إضافة للسلة)
  ↓ (حساب الإجمالي والصرف - JavaScript)
  ↓ (POST) /api/create_invoice.php
  ↓ (حفظ الفاتورة وخصم المخزون)
  ✅ الفاتورة محفوظة والمخزون محدث
```

### 2️⃣ **إدارة المخزون**
```
inventory.php
  ↓ (عرض قائمة المخزون)
  ↓ (GET) /api/get_inventory.php
  ↓ (البحث والفلترة)
  ↓ (POST) /api/add_product.php
  ↓ (إضافة منتج جديد أو تحديث كمية)
  ✅ المنتج محفوظ والمخزون محدث
```

---

## 🔐 أمان البيانات

- ✅ استخدام **Prepared Statements** لمنع SQL Injection
- ✅ استخدام **Transactions** للعمليات المعقدة
- ✅ **Rollback** تلقائي عند حدوث خطأ
- ✅ معالجة أخطاء **PDOException**
- ✅ التحقق من صحة البيانات

---

## 📱 التكنولوجيا المستخدمة

| التقنية | الاستخدام |
|--------|----------|
| **PHP 7+** | البرمجة الخلفية |
| **PDO** | اتصال قاعدة البيانات |
| **MySQL** | قاعدة البيانات |
| **JavaScript** | الديناميكية والتفاعل |
| **Tailwind CSS** | التصميم المتجاوب |
| **Font Awesome** | الأيقونات |
| **JSON** | تبادل البيانات |

---

## 📝 المتطلبات

- **متطلبات تقنية:**
  - PHP 7.0+
  - MySQL 5.7+
  - Composer (اختياري لإدارة المكتبات)

- **متطلبات المتصفح:**
  - دعم JavaScript ES6+
  - دعم CSS3 و Flexbox/Grid
  - دعم Fetch API أو Ajax

---

## 🚀 كيفية الاستخدام

1. **النسخ الاحتياطي:**
   ```bash
   نسخ المشروع من htdocs/posultra1
   ```

2. **إعداد قاعدة البيانات:**
   ```sql
   إنشاء قاعدة بيانات: posultra
   استخدام الجداول المطلوبة
   ```

3. **تشغيل التطبيق:**
   ```
   http://localhost/posultra1/
   ```

4. **الدخول إلى:**
   - لوحة التحكم: `http://localhost/posultra1/`
   - نقطة البيع: `http://localhost/posultra1/pos.php`
   - المخزون: `http://localhost/posultra1/inventory.php`

---

## 📞 الدعم والملاحظات

- جميع الأخطاء يتم عرضها في JSON للتطوير
- جميع المدخلات يتم تنظيفها (Trim)
- جميع الأرقام يتم التحقق منها (Validation)
- الاستجابات دائماً بصيغة JSON

---

**آخر تحديث:** مايو 2026
