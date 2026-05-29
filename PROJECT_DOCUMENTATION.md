# توثيق شامل لمشروع PosUltra1
## نظام نقطة البيع المتكامل

---

## 📋 جدول المحتويات
1. [هيكل المشروع الكامل](#هيكل-المشروع-الكامل)
2. [أنواع الملفات](#أنواع-الملفات)
3. [توثيق الملفات والدوال](#توثيق-الملفات-والدوال)
4. [قاعدة البيانات](#قاعدة-البيانات)

---

## 📁 هيكل المشروع الكامل

```
posultra1/
├── 📄 index.php                    [لوحة التحكم والتقارير المالية]
├── 📄 pos.php                      [واجهة نقطة البيع (POS)]
├── 📄 inventory.php                [إدارة المخزون والمنتجات]
├── 📁 api/                         [نقاط الاتصال والواجهات البرمجية]
│   ├── check_barcode.php           [التحقق من الباركود والمنتج]
│   ├── add_product.php             [إضافة/تحديث المنتجات والمخزون]
│   ├── get_inventory.php           [جلب قائمة المخزون بالفلترة والبحث]
│   ├── make_sale.php               [معالجة عملية البيع والصرف]
│   └── create_invoice.php          [حفظ الفاتورة وخصم المخزون]
├── 📁 config/                      [ملفات الإعدادات والاتصال]
│   └── db.php                      [اتصال قاعدة البيانات PDO]
├── 📁 includes/                    [الملفات المشتركة والتخطيطات]
│   ├── header.php                  [رأس الصفحة والملاحة]
│   └── footer.php                  [تذييل الصفحة وملفات JavaScript]
└── 📁 assets/                      [الملفات الثابتة والموارد]
    ├── 📁 css/
    │   └── style.css               [أنماط CSS الرئيسية]
    └── 📁 js/
        ├── main.js                 [وظائف JavaScript المشتركة]
        └── pos.js                  [وظائف سلة التسوق والفاتورة]
```

---

## 📊 أنواع الملفات

| نوع الملف | العدد | الوصف |
|---------|------|-------|
| `.php` (صفحات رئيسية) | 3 | الصفحات الرئيسية للنظام |
| `.php` (API) | 5 | نقاط الاتصال والعمليات الخلفية |
| `.php` (الإعدادات) | 1 | إعدادات قاعدة البيانات |
| `.php` (المشاركات) | 2 | ملفات مشتركة (رأس وتذييل) |
| `.js` | 2 | ملفات JavaScript الديناميكية |
| `.css` | 1 | ملف الأنماط الرئيسي |
| **المجموع** | **14** | |

---

## 🔍 توثيق الملفات والدوال

### 📄 ملفات الصفحات الرئيسية

#### 1️⃣ **index.php** - لوحة التحكم والتقارير المالية
**الموقع:** `c:\xampp\htdocs\posultra1\index.php`

**الوصف:**
- صفحة لوحة التحكم الرئيسية
- عرض التقارير المالية
- ملخص المبيعات الإجمالية

**الدوال:**
- بدون دوال مخصصة (صفحة ثابتة أساساً)

**المعلومات:**
```php
تعليق: // Dashboard and financial reports
```

---

#### 2️⃣ **pos.php** - واجهة نقطة البيع
**الموقع:** `c:\xampp\htdocs\posultra1\pos.php`

**الوصف:**
- الواجهة الرئيسية لنقطة البيع (Point of Sale)
- عرض سلة المشتريات
- معالجة عمليات البيع
- حساب التغيير والمبالغ

**المتغيرات الهامة:**
```php
$current_branch_id = 1;  // رقم الفرع الحالي للاختبار
```

**الواجهة:**
- جدول يعرض المنتجات المضافة إلى السلة
- عمود للباركود واسم المنتج
- عمود السعر والكمية والإجمالي
- حقل لإدخال المبلغ المدفوع من الزبون
- حساب تلقائي للصرف (التغيير)
- زر تأكيد وحفظ الفاتورة (F8)

**المكتبات:**
- Tailwind CSS (للتصميم)
- FontAwesome (للأيقونات)
- PDO MySQL (لقاعدة البيانات)

**الدوال المتوقعة من JavaScript:**
- `clearCart()` - تفريغ السلة
- `calculateChange()` - حساب الصرف
- `submitInvoice()` - حفظ الفاتورة

---

#### 3️⃣ **inventory.php** - إدارة المخزون والمنتجات
**الموقع:** `c:\xampp\htdocs\posultra1\inventory.php`

**الوصف:**
- صفحة إدارة المخزون العام
- إضافة/تحديث المنتجات
- البحث والفلترة في المنتجات
- عرض حالات المخزون

**المتغيرات الهامة:**
```php
$current_branch_id = 1;  // الفرع الحالي (الفرع الرئيسي)
```

**الواجهة:**
- حقل بحث (البحث بالاسم أو الباركود أو الفئة)
- زر "إضافة منتج جديد"
- جدول المنتجات يعرض:
  - الباركود
  - اسم المنتج
  - الفئة (العائلة)
  - سعر الجملة
  - سعر التجزئة
  - الكمية الحالية
  - حالة المخزون (نفد / على وشك النفاد / متوفر)

**نافذة منبثقة (Modal):**
- تسجيل منتج جديد
- حقول: الباركود، الاسم، الفئة، سعر الشراء، سعر الجملة، سعر التجزئة
- حقل الكمية المضافة
- حد الأمان (safety_limit)

**الدوال المتوقعة من JavaScript:**
- `toggleModal(show)` - فتح/إغلاق النافذة المنبثقة
- `loadInventory()` - تحميل وعرض المخزون
- `saveProduct(event)` - حفظ المنتج الجديد
- `checkSmartLink()` - التحقق من الباركود

---

### 🔌 ملفات API (نقاط الاتصال)

#### 1️⃣ **api/check_barcode.php** - التحقق من الباركود
**الموقع:** `c:\xampp\htdocs\posultra1\api\check_barcode.php`

**نوع الطلب:** `GET`

**المعاملات:**
```
GET /api/check_barcode.php?barcode=123456789
```

**الاستجابة (JSON):**

**عند وجود المنتج:**
```json
{
    "status": "found",
    "exists": true,
    "id": 1,
    "product_id": 1,
    "name": "اسم المنتج",
    "product_name": "اسم المنتج",
    "barcode": "123456789",
    "price": 49.99,
    "retail_price": 49.99,
    "branches": {
        "1": {
            "quantity": 50
        }
    },
    "data": { ...تفاصيل المنتج الكاملة... }
}
```

**عند عدم وجود المنتج:**
```json
{
    "status": "not_found",
    "exists": false
}
```

**الدوال الرئيسية:**
1. **جلب بيانات المنتج من قاعدة البيانات**
   - الاستعلام: `SELECT id, name, category, wholesale_price, retail_price, safety_limit, barcode FROM products WHERE barcode = ? LIMIT 1`
   - تحويل النتائج إلى JSON

2. **جلب المخزون حسب الفروع**
   - الاستعلام: `SELECT branch_id, quantity FROM branch_inventory WHERE product_id = ?`
   - بناء مصفوفة الكميات حسب الفرع

---

#### 2️⃣ **api/add_product.php** - إضافة/تحديث المنتجات
**الموقع:** `c:\xampp\htdocs\posultra1\api\add_product.php`

**نوع الطلب:** `POST`

**المعاملات (POST):**
```
barcode (string)      - باركود المنتج *مطلوب
name (string)         - اسم المنتج *مطلوب
category (string)     - فئة المنتج *مطلوب
supplier_id (int)     - رقم المورد (اختياري)
wholesale_price (float) - سعر الجملة *مطلوب
retail_price (float)  - سعر التجزئة *مطلوب
safety_limit (int)    - حد الأمان للمخزون *مطلوب
branch_id (int)       - رقم الفرع *مطلوب
quantity (int)        - الكمية المضافة *مطلوب
cost_price (float)    - سعر الشراء الحالي *مطلوب
```

**الاستجابة (JSON):**

**عند النجاح:**
```json
{
    "success": true,
    "message": "تم حفظ المنتج وتحديث مخزون الفرع بنجاح!"
}
```

**عند الفشل:**
```json
{
    "success": false,
    "message": "وصف الخطأ هنا"
}
```

**الدوال الرئيسية:**

1. **التحقق من وجود المنتج مسبقاً**
   - الاستعلام: `SELECT id FROM products WHERE barcode = ?`
   - إذا موجود: استخدام الرقم المعرف الحالي
   - إذا غير موجود: إنشاء منتج جديد

2. **إدراج منتج جديد في جدول products**
   - الاستعلام: 
   ```sql
   INSERT INTO products (barcode, name, category, supplier_id, wholesale_price, retail_price, safety_limit) 
   VALUES (?, ?, ?, ?, ?, ?, ?)
   ```

3. **تحديث/إضافة مخزون الفرع**
   - الاستعلام:
   ```sql
   INSERT INTO branch_inventory (product_id, branch_id, quantity, cost_price) 
   VALUES (?, ?, ?, ?) 
   ON DUPLICATE KEY UPDATE 
   quantity = quantity + VALUES(quantity), 
   cost_price = VALUES(cost_price)
   ```
   - **ملاحظة مهمة:** يستخدم `ON DUPLICATE KEY UPDATE` لزيادة الكمية إذا كان المنتج موجوداً بالفعل

4. **استخدام Transactions**
   - `$pdo->beginTransaction()` - بدء عملية
   - `$pdo->commit()` - حفظ التغييرات
   - `$pdo->rollBack()` - التراجع عند الخطأ

---

#### 3️⃣ **api/get_inventory.php** - جلب المخزون بالبحث
**الموقع:** `c:\xampp\htdocs\posultra1\api\get_inventory.php`

**نوع الطلب:** `GET`

**المعاملات:**
```
GET /api/get_inventory.php?branch_id=1&search=كلمة البحث
```

**المعاملات الاختيارية:**
- `branch_id` (int, default: 1) - رقم الفرع
- `search` (string) - كلمة البحث

**الاستجابة (JSON):**

**عند النجاح:**
```json
{
    "success": true,
    "data": [
        {
            "id": 1,
            "barcode": "123456789",
            "name": "اسم المنتج",
            "category": "الفئة",
            "wholesale_price": 30.00,
            "retail_price": 49.99,
            "quantity": 50,
            "status": "متوفر",
            "status_color": "success"
        }
    ]
}
```

**حالات المخزون:**
- `"متوفر"` (green/success) - الكمية > حد الأمان
- `"على وشك النفاد"` (orange/warning) - الكمية ≤ حد الأمان والكمية > 0
- `"نفد من المخزن"` (red/danger) - الكمية = 0

**الدوال الرئيسية:**

1. **بناء استعلام البحث**
   ```php
   - ربط جدول المنتجات (products) بمخزون الفرع (branch_inventory)
   - استخدام LEFT JOIN لضمان ظهور جميع المنتجات حتى لو لم تكن بهذا الفرع
   - COALESCE() للتعامل مع القيم الفارغة
   ```

2. **تطبيق شرط البحث**
   ```sql
   WHERE p.name LIKE :search 
      OR p.barcode LIKE :search 
      OR p.category LIKE :search
   ```

3. **تحديد حالة المخزون**
   ```php
   if ($quantity == 0) → "نفد من المخزن" (danger)
   elseif ($quantity <= $safety_limit) → "على وشك النفاد" (warning)
   else → "متوفر" (success)
   ```

---

#### 4️⃣ **api/make_sale.php** - معالجة البيع
**الموقع:** `c:\xampp\htdocs\posultra1\api\make_sale.php`

**الوصف:** ملف بدون محتوى حالياً (في انتظار التطوير)

**التعليق:**
```php
// Process POS sales transactions
```

**الهدف المتوقع:**
- معالجة عمليات البيع من واجهة POS
- تسجيل العمليات والمبيعات

---

#### 5️⃣ **api/create_invoice.php** - إنشاء وحفظ الفاتورة
**الموقع:** `c:\xampp\htdocs\posultra1\api\create_invoice.php`

**نوع الطلب:** `POST` (JSON)

**المعاملات (JSON):**
```json
{
    "branch_id": 1,
    "total_amount": 1200.50,
    "paid_amount": 1500.00,
    "cart": [
        {
            "id": 1,
            "quantity": 2,
            "price": 49.99
        },
        {
            "id": 2,
            "quantity": 1,
            "price": 99.99
        }
    ]
}
```

**الاستجابة (JSON):**

**عند النجاح:**
```json
{
    "success": true,
    "message": "تم حفظ الفاتورة وتحديث المخزن بنجاح!",
    "invoice_id": 123
}
```

**عند الفشل:**
```json
{
    "success": false,
    "message": "وصف الخطأ هنا"
}
```

**الدوال الرئيسية:**

1. **بدء عملية تراكمية آمنة (Transaction)**
   ```php
   $pdo->beginTransaction();
   ```

2. **إدراج الفاتورة في جدول sales_invoices**
   ```sql
   INSERT INTO sales_invoices (branch_id, user_id, total_amount, paid_amount, change_amount, created_at) 
   VALUES (?, ?, ?, ?, ?, NOW())
   ```
   - تحديد الصرف: `change_amount = paid_amount - total_amount`

3. **حلقة معالجة عناصر السلة**
   ```php
   foreach ($cart as $item) {
       // إدراج كل عنصر في جدول sales_invoice_items
       // خصم الكمية من branch_inventory
   }
   ```

4. **إدراج عناصر الفاتورة**
   ```sql
   INSERT INTO sales_invoice_items (invoice_id, product_id, quantity, price, total) 
   VALUES (?, ?, ?, ?, ?)
   ```

5. **خصم المخزون من فرع محدد**
   ```sql
   UPDATE branch_inventory 
   SET quantity = quantity - ? 
   WHERE product_id = ? AND branch_id = ?
   ```

6. **تأكيد العمليات أو التراجع**
   ```php
   $pdo->commit();     // عند النجاح
   $pdo->rollBack();   // عند الفشل
   ```

---

### ⚙️ ملفات الإعدادات

#### **config/db.php** - اتصال قاعدة البيانات
**الموقع:** `c:\xampp\htdocs\posultra1\config\db.php`

**الوصف:**
- ملف الاتصال الرئيسي بقاعدة البيانات MySQL
- إعدادات PDO والخيارات الأمنية

**المتغيرات الأساسية:**
```php
$host     = 'localhost';      // اسم السيرفر
$db       = 'posultra';       // اسم قاعدة البيانات
$user     = 'root';           // اسم المستخدم
$password = '';               // كلمة السر (فارغة في XAMPP)
$charset  = 'utf8mb4';        // ترميز Unicode للعربية
```

**خيارات PDO:**
```php
PDO::ATTR_ERRMODE            // إظهار الأخطاء (ERRMODE_EXCEPTION)
PDO::ATTR_DEFAULT_FETCH_MODE // جلب البيانات كمصفوفات (FETCH_ASSOC)
PDO::ATTR_EMULATE_PREPARES   // تعطيل المحاكاة لأمان SQL Injection
```

**كائن الاتصال:**
```php
$pdo = new PDO($dsn, $user, $password, $options);
```

**معالجة الأخطاء:**
```php
try { ... }
catch (\PDOException $e) { die("فشل الاتصال..."); }
```

---

### 📝 ملفات المشاركات

#### **includes/header.php** - رأس الصفحة
**الموقع:** `c:\xampp\htdocs\posultra1\includes\header.php`

**الوصف:** ملف مشترك لرأس الصفحة والملاحة
**التعليق:**
```php
// Header and sidebar navigation
```

**المحتوى المتوقع:**
- عناصر HTML الأساسية للرأس
- شريط الملاحة (Navbar)
- القائمة الجانبية (Sidebar)

---

#### **includes/footer.php** - تذييل الصفحة
**الموقع:** `c:\xampp\htdocs\posultra1\includes\footer.php`

**الوصف:** ملف مشترك لتذييل الصفحة وملفات الموارد
**التعليق:**
```php
// Footer and JavaScript files
```

**المحتوى المتوقع:**
- عناصر التذييل
- استدعاء ملفات JavaScript
- استدعاء مكتبات الطرف الثالث

---

### 🎨 ملفات الموارد

#### **assets/css/style.css** - الأنماط الرئيسية
**الموقع:** `c:\xampp\htdocs\posultra1\assets\css\style.css`

**الوصف:** ملف CSS الرئيسي للتصميم
**التعليق:**
```css
/* Main stylesheet */
```

**ملاحظة:**
- يستخدم المشروع Tailwind CSS بشكل أساسي (عبر CDN)
- قد يحتوي هذا الملف على أنماط إضافية مخصصة

---

#### **assets/js/main.js** - وظائف JavaScript المشتركة
**الموقع:** `c:\xampp\htdocs\posultra1\assets\js\main.js`

**الوصف:** ملف JavaScript للوظائف المشتركة
**التعليق:**
```javascript
// Main JavaScript for popups and auto search
```

**الدوال المتوقعة:**
- معالجة النوافذ المنبثقة (Modals)
- وظائف البحث التلقائي

---

#### **assets/js/pos.js** - وظائف سلة التسوق
**الموقع:** `c:\xampp\htdocs\posultra1\assets\js\pos.js`

**الوصف:** ملف JavaScript لإدارة سلة المشتريات
**التعليق:**
```javascript
// JavaScript for POS shopping cart
```

**الدوال المتوقعة:**
```javascript
// إدارة السلة
clearCart()              // تفريغ السلة
addToCart()              // إضافة منتج للسلة
removeFromCart()         // حذف منتج من السلة
updateCartQuantity()     // تحديث كمية المنتج

// حسابات مالية
calculateChange()        // حساب المبلغ المتبقي
calculateTotal()         // حساب الإجمالي
formatPrice()            // تنسيق الأسعار

// عمليات البيع
submitInvoice()          // حفظ الفاتورة
processCheckout()        // معالجة الخروج من السلة
```

---

## 🗄️ قاعدة البيانات

### الجداول المتوقعة:

#### 1. **products** - المنتجات الأساسية
```sql
CREATE TABLE products (
    id INT PRIMARY KEY AUTO_INCREMENT,
    barcode VARCHAR(255) UNIQUE,
    name VARCHAR(255),
    category VARCHAR(100),
    supplier_id INT,
    wholesale_price DECIMAL(10, 2),
    retail_price DECIMAL(10, 2),
    safety_limit INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

#### 2. **branch_inventory** - مخزون الفروع
```sql
CREATE TABLE branch_inventory (
    id INT PRIMARY KEY AUTO_INCREMENT,
    product_id INT NOT NULL,
    branch_id INT NOT NULL,
    quantity INT DEFAULT 0,
    cost_price DECIMAL(10, 2),
    UNIQUE KEY unique_product_branch (product_id, branch_id),
    FOREIGN KEY (product_id) REFERENCES products(id)
);
```

#### 3. **sales_invoices** - فواتير المبيعات
```sql
CREATE TABLE sales_invoices (
    id INT PRIMARY KEY AUTO_INCREMENT,
    branch_id INT NOT NULL,
    user_id INT NOT NULL,
    total_amount DECIMAL(12, 2),
    paid_amount DECIMAL(12, 2),
    change_amount DECIMAL(12, 2),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

#### 4. **sales_invoice_items** - عناصر الفاتورة
```sql
CREATE TABLE sales_invoice_items (
    id INT PRIMARY KEY AUTO_INCREMENT,
    invoice_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT,
    price DECIMAL(10, 2),
    total DECIMAL(12, 2),
    FOREIGN KEY (invoice_id) REFERENCES sales_invoices(id),
    FOREIGN KEY (product_id) REFERENCES products(id)
);
```

---

## 📚 ملخص الدوال المهمة

### 🔧 دوال PHP الأساسية

| الملف | الدالة | الوصف |
|------|--------|-------|
| db.php | `new PDO(...)` | إنشاء اتصال قاعدة البيانات |
| check_barcode.php | `$stmt->prepare()` | تحضير استعلام للتحقق من الباركود |
| add_product.php | `$pdo->beginTransaction()` | بدء عملية آمنة لإضافة المنتج |
| get_inventory.php | `$stmt->bindValue()` | ربط المتغيرات بالاستعلام |
| create_invoice.php | `$pdo->commit()` | حفظ الفاتورة والمخزون |

### 💻 دوال JavaScript المتوقعة

| الملف | الدالة | الوصف |
|------|--------|-------|
| pos.js | `clearCart()` | تفريغ السلة من المنتجات |
| pos.js | `calculateChange()` | حساب المبلغ المتبقي للزبون |
| pos.js | `submitInvoice()` | حفظ الفاتورة في قاعدة البيانات |
| inventory.php | `toggleModal(show)` | فتح/إغلاق نافذة إضافة المنتج |
| inventory.php | `loadInventory()` | تحميل قائمة المخزون |
| inventory.php | `saveProduct(event)` | حفظ المنتج الجديد |

---

## 🔐 ميزات الأمان

1. **Prepared Statements** - منع SQL Injection
2. **Transactions** - ضمان عدم تضارب البيانات
3. **Character Set UTF-8MB4** - دعم كامل للعربية
4. **PDO Error Mode** - إظهار الأخطاء أثناء التطوير

---

## 🌐 التكامل التقني

### البروتوكول:
- **Frontend** ← AJAX/Fetch API → **Backend**

### البيانات:
- **Format:** JSON (للـ API)
- **Encoding:** UTF-8MB4 (للعربية)
- **Method:** GET/POST

### المكتبات الخارجية:
- **Tailwind CSS** (CDN) - التصميم
- **FontAwesome 6.4.0** (CDN) - الأيقونات
- **PDO MySQL** - قاعدة البيانات

---

**تم إنشاء هذه الوثيقة:** 29 مايو 2026
**الإصدار:** 1.0
