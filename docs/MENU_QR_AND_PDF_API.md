# توثيق APIs المنيو (QR Code و PDF Menu) وإعدادات `pdf_menu`

هذا الملف يوثّق الـ APIs التي تم إضافتها وتعديلها في المشروع للتعامل مع:
1. توليد **QR Code بصيغة Base64** لرابط المنيو (بدون Auth).
2. جلب رابط ملف **PDF Menu** للمستخدم (بدون Auth).
3. رفع وتحديث وحذف **`pdf_menu`** في إعدادات المتجر (`BusinessSetup`) من لوحة تحكم الأدمن (مع Auth).

---

## 1. جلب QR Code للمنيو بصيغة Base64 (Public - بدون Auth)

يقوم هذا الـ Endpoint بتوليد صورة QR Code بصيغة `data:image/svg+xml;base64,...` للرابط:
`rtrim(BusinessSetup::first()->table_order_url, '/') . '/menu'`
وفي حال عدم وجود قيمة في `table_order_url`، يتم استخدام `url('/menu')` كـ Fallback.

### Endpoint
```http
GET /api/user/menu/qr
```

### Headers
| Header | Required | Value | الشرح |
| :--- | :--- | :--- | :--- |
| `Accept` | اختياري (مُوصى به) | `application/json` | لضمان رجوع الاستجابة بصيغة JSON |

### Query Parameters
| Parameter | Type | Required | Default | Validation | الشرح |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `size` | `integer` | اختياري | `250` | `min:100`, `max:1000` | حجم صورة الـ QR Code بالبكسل |

### Body / Form-Data
لا يوجد (طلب `GET`).

### Response (200 OK)
```json
{
  "status": true,
  "data": {
    "url": "https://menu.mazoom.online/menu",
    "qr_base64": "data:image/svg+xml;base64,PD94bWwgdmVyc2lvbj0iMS4wIiBlbmNvZGluZz0iVVRGLTgiPz4KPHN2ZyB4bWxucz0i..."
  }
}
```

### Response (422 Unprocessable Entity) — عند إرسال `size` غير صالح
```json
{
  "message": "The size field must be at least 100.",
  "errors": {
    "size": [
      "The size field must be at least 100."
    ]
  }
}
```

### مثال استخدام في الـ Frontend
```html
<img src="data:image/svg+xml;base64,..." alt="Menu QR Code" />
```

---

## 2. جلب رابط ملف PDF Menu (Public - بدون Auth)

يقوم هذا الـ Endpoint بإرجاع رابط ملف الـ PDF المخزّن في `BusinessSetup::first()->pdf_menu`.

### Endpoint
```http
GET /api/user/menu/pdf
```

### Headers
| Header | Required | Value | الشرح |
| :--- | :--- | :--- | :--- |
| `Accept` | اختياري (مُوصى به) | `application/json` | لضمان رجوع الاستجابة بصيغة JSON |

### Query Parameters
| Parameter | Type | Required | Default | Validation | الشرح |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `lang` | `string` | اختياري | `ar` | `in:ar,en` | لغة الاستجابة (اختياري للتوافق مع باقي endpoints المستخدم) |

### Body / Form-Data
لا يوجد (طلب `GET`).

### Response (200 OK) — عند وجود ملف PDF
```json
{
  "status": true,
  "data": {
    "pdf_menu": "https://ecommerce.mazoom.online/storage/business_setup/menu_file.pdf"
  }
}
```

### Response (200 OK) — عند عدم وجود ملف PDF
```json
{
  "status": true,
  "data": {
    "pdf_menu": null
  }
}
```

---

## 3. عرض إعدادات المتجر للأدمن (`pdf_menu`) (Admin - يتطلب Auth)

### Endpoint
```http
GET /api/admin/business-setup
```

### Headers
| Header | Required | Value | الشرح |
| :--- | :--- | :--- | :--- |
| `Authorization` | إجباري | `Bearer {admin_token}` | توكن الأدمن (JWT) |
| `Accept` | اختياري (مُوصى به) | `application/json` | لضمان رجوع الاستجابة بصيغة JSON |

### Query Parameters
| Parameter | Type | Required | Validation | الشرح |
| :--- | :--- | :--- | :--- | :--- |
| `lang` | `string` | اختياري | `in:ar,en` | لغة الاستجابة |

### Response (200 OK)
```json
{
  "status": true,
  "data": {
    "id": 1,
    "name": "مطعم كودكسا",
    "phone": "01012345678",
    "face": "https://facebook.com/codexa",
    "instagram": "https://instagram.com/codexa",
    "whats": "01012345678",
    "logo": "https://ecommerce.mazoom.online/storage/business_setup/logo.png",
    "raw_logo": "business_setup/logo.png",
    "menu": [
      "https://ecommerce.mazoom.online/storage/business_setup/menu1.png"
    ],
    "raw_menu": [
      "business_setup/menu1.png"
    ],
    "pdf_menu": "https://ecommerce.mazoom.online/storage/business_setup/menu.pdf",
    "raw_pdf_menu": "business_setup/menu.pdf",
    "description": "وصف المطعم",
    "branch_cover": 5,
    "start_day": "09:00",
    "end_day": "03:00",
    "table_order_url": "https://menu.mazoom.online",
    "has_gift": false,
    "price_gift": 1,
    "dinein_tax": 14,
    "is_open": true,
    "is_overnight": true,
    "working_hours_text": "من 09:00 إلى 03:00",
    "created_at": "2026-10-22T20:00:00+00:00",
    "updated_at": "2026-12-15T18:00:00+00:00"
  }
}
```

### Response (401 Unauthorized)
```json
{
  "message": "Unauthenticated."
}
```

---

## 4. إنشاء أو تحديث إعدادات المتجر مع `pdf_menu` (Admin - يتطلب Auth)

يدعم هذا الـ Endpoint إضافة أو تعديل `pdf_menu` كملف PDF:
- **عند رفع ملف جديد في `pdf_menu`:** يتم رفعه على `storage/app/public/business_setup`، وإذا كان هناك ملف قديم محفوظ في `pdf_menu` يتم **حذفه تلقائيًا** من السيرفر.
- **عند إرسال `pdf_menu` بقيمة فارغة (`""` أو `null`):** يتم حذف الملف القديم وتعيين `pdf_menu = null`.
- **عند عدم إرسال `pdf_menu` في الطلب:** تبقى قيمة `pdf_menu` القديمة كما هي دون تغيير.

### Endpoints
```http
POST /api/admin/business-setup
POST /api/admin/business-setup/{id}
PUT  /api/admin/business-setup/{id}
PATCH /api/admin/business-setup/{id}
```
> **ملاحظة مهمة عند رفع الملفات (Form-Data):** في PHP/Laravel يُنصح باستخدام `POST` عند إرسال `multipart/form-data` مع ملفات (أو إرسال `POST` مع `_method=PUT` في الـ Form-Data).

### Headers
| Header | Required | Value | الشرح |
| :--- | :--- | :--- | :--- |
| `Authorization` | إجباري | `Bearer {admin_token}` | توكن الأدمن (JWT) |
| `Accept` | إجباري | `application/json` | لضمان رجوع أخطاء الـ Validation بصيغة JSON |
| `Content-Type` | إجباري عند رفع ملف | `multipart/form-data` | مطلوب لرفع الملفات (`logo`, `menu[]`, `pdf_menu`) |

### Route Parameters
| Parameter | Type | Required | الشرح |
| :--- | :--- | :--- | :--- |
| `id` | `integer` | اختياري | معرف السجل (مثل `1`). إذا لم يُرسل يتم استخدام `BusinessSetup::first()` أو إنشاء سجل جديد |

### Form-Data / Body Fields
| Key | Type | Required | Validation | الشرح |
| :--- | :--- | :--- | :--- | :--- |
| `name` | `string` | إجباري | `required\|string\|max:255` | اسم المطعم |
| `phone` | `string` | إجباري | `required\|string\|max:255` | رقم الهاتف |
| `face` | `string` | إجباري | `required\|string\|max:255` | رابط فيسبوك |
| `instagram` | `string` | إجباري | `required\|string\|max:255` | رابط إنستغرام |
| `whats` | `string` | إجباري | `required\|string\|max:255` | رقم الواتساب |
| `description` | `string` | إجباري | `required\|string` | وصف المطعم |
| `logo` | `file` أو `string` | إجباري | صورة (`jpeg,png,jpg,gif,webp,svg`, max `4096KB`) أو مسار نصي | لوجو المطعم |
| `pdf_menu` | `file` أو `string\|null` | اختياري | ملف PDF (`mimes:pdf`, max `20480KB` / 20MB) أو مسار نصي أو `null` | ملف منيو PDF (يحذف القديم ويرفع الجديد عند التحديث) |
| `table_order_url` | `string\|null` | اختياري | `sometimes\|nullable\|string\|max:255` | رابط الموقع/المنيو الأساسي (يُستخدم في `/api/user/menu/qr`) |
| `branch_cover` | `number\|null` | اختياري | `nullable\|numeric\|min:0` | مسافة التغطية |
| `start_day` | `string\|null` | اختياري | `HH:MM` أو `HH:MM:SS` | بداية يوم العمل |
| `end_day` | `string\|null` | اختياري | `HH:MM` أو `HH:MM:SS` | نهاية يوم العمل |
| `has_gift` | `boolean\|null` | اختياري | `sometimes\|nullable\|boolean` | تفعيل الهدية |
| `price_gift` | `integer\|null` | اختياري | `sometimes\|nullable\|integer\|min:0` | سعر/قيمة الهدية |
| `dinein_tax` | `number\|null` | اختياري | `sometimes\|nullable\|numeric\|min:0` | ضريبة الصالة (%) |
| `menu[]` | `array` | اختياري | `sometimes\|nullable\|array` | صور المنيو |
| `new_menu[]` | `array` | اختياري | `sometimes\|nullable\|array` | صور إضافية تُضاف للمنيو |
| `deleted_menu[]` | `array` | اختياري | `sometimes\|nullable\|array` | صور مطلوب حذفها من المنيو |

### Response (200 OK)
```json
{
  "status": true,
  "message": "Business setup updated successfully.",
  "data": {
    "id": 1,
    "name": "مطعم كودكسا",
    "phone": "01012345678",
    "face": "https://facebook.com/codexa",
    "instagram": "https://instagram.com/codexa",
    "whats": "01012345678",
    "logo": "https://ecommerce.mazoom.online/storage/business_setup/logo.png",
    "raw_logo": "business_setup/logo.png",
    "menu": [],
    "raw_menu": [],
    "pdf_menu": "https://ecommerce.mazoom.online/storage/business_setup/new_menu.pdf",
    "raw_pdf_menu": "business_setup/new_menu.pdf",
    "description": "وصف المطعم",
    "branch_cover": 5,
    "start_day": "09:00",
    "end_day": "03:00",
    "table_order_url": "https://menu.mazoom.online",
    "has_gift": false,
    "price_gift": 1,
    "dinein_tax": 14,
    "is_open": true,
    "is_overnight": true,
    "working_hours_text": "من 09:00 إلى 03:00",
    "created_at": "2026-10-22T20:00:00+00:00",
    "updated_at": "2026-12-15T18:05:00+00:00"
  }
}
```

### Response (422 Unprocessable Entity) — مثال عند رفع ملف ليس PDF
```json
{
  "message": "The pdf menu field must be a file of type: pdf.",
  "errors": {
    "pdf_menu": [
      "The pdf menu field must be a file of type: pdf."
    ]
  }
}
```

---

## ملاحظة تشغيل قاعدة البيانات
بعد رفع التعديلات على السيرفر، تأكد من تشغيل الـ Migration لإضافة عمود `pdf_menu` في جدول `business_setups`:
```bash
php artisan migrate
```
