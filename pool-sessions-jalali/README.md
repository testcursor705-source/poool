# Pool Sessions (Jalali) - افزونه سانس‌های استخر با تقویم شمسی

[![WordPress](https://img.shields.io/badge/WordPress-6.0+-blue.svg)](https://wordpress.org/)
[![PHP](https://img.shields.io/badge/PHP-8.0+-green.svg)](https://php.net/)
[![License](https://img.shields.io/badge/License-MIT-yellow.svg)](https://opensource.org/licenses/MIT)

افزونه Pool Sessions (Jalali) یک راه‌حل کامل و مینیمال برای مدیریت سانس‌های استخر با استفاده از تقویم شمسی است. این افزونه با رابط کاربری فوق‌العاده تمیز طراحی شده و از RTL و موبایل‌فرست پشتیبانی می‌کند.

## 🎯 ویژگی‌های کلیدی

- **پنل ادمین ساده**: یک صفحه با تقویم شمسی ماهانه
- **مدیریت آسان سانس‌ها**: کلیک روی روز و افزودن/ویرایش/حذف سانس‌ها
- **فرانت‌اند مینیمال**: نمایش برنامه ماهانه با انتخاب جنسیت و سرویس
- **پشتیبانی از تقویم شمسی**: تبدیل خودکار تاریخ‌ها
- **ایمپورت فایل‌ها**: پشتیبانی از CSV، XLSX و ICS
- **نمونه فایل‌ها**: فایل‌های نمونه برای دانلود
- **RTL و موبایل‌فرست**: طراحی واکنش‌گرا و راست‌چین

## 📋 پیش‌نیازها

- WordPress 6.0 یا بالاتر
- PHP 8.0 یا بالاتر
- پشتیبانی از REST API

## 🚀 نصب

### نصب از فایل ZIP

1. فایل ZIP افزونه را دانلود کنید
2. در پنل ادمین WordPress، به بخش **افزونه‌ها > افزودن** بروید
3. فایل ZIP را آپلود کنید
4. افزونه را فعال کنید

### نصب دستی

1. فایل‌های افزونه را در پوشه `/wp-content/plugins/pool-sessions-jalali/` کپی کنید
2. افزونه را از پنل ادمین فعال کنید

## 📖 راهنمای سریع

### برای ادمین‌ها

1. **مدیریت سانس‌ها**: از منوی "سانس‌های استخر" استفاده کنید
2. **افزودن سانس**: روی روز مورد نظر کلیک کنید و سانس جدید اضافه کنید
3. **ایمپورت**: فایل‌های CSV، XLSX یا ICS را ایمپورت کنید

### برای کاربران

1. **مشاهده برنامه**: از شورت‌کد `[pool_calendar]` استفاده کنید
2. **فیلتر کردن**: جنسیت و سرویس مورد نظر را انتخاب کنید
3. **مشاهده جزئیات**: روی سانس‌ها کلیک کنید تا یادداشت‌ها را ببینید

## 🔧 شورت‌کد

### شورت‌کد اصلی

```
[pool_calendar]
```

### شورت‌کد با پارامترها

```
[pool_calendar gender="male" service="pool" initial_year="1404" initial_month="6"]
```

#### پارامترها

| پارامتر | مقدار پیش‌فرض | توضیحات |
|---------|---------------|----------|
| `gender` | `all` | جنسیت (all, male, female) |
| `service` | `*` | سرویس (برای همه سرویس‌ها از * استفاده کنید) |
| `initial_year` | سال جاری | سال جلالی اولیه |
| `initial_month` | ماه جاری | ماه جلالی اولیه |

## 📁 ساختار فایل‌ها

```
pool-sessions-jalali/
├── pool-sessions-jalali.php      # فایل اصلی افزونه
├── readme.txt                     # فایل readme برای WordPress.org
├── README.md                      # فایل README کامل
├── includes/                      # کلاس‌های اصلی
│   ├── class-post-type.php       # نوع پست سفارشی
│   ├── class-rest-api.php        # REST API
│   ├── class-admin-page.php      # صفحه ادمین
│   ├── class-jalali.php          # تبدیل تاریخ شمسی
│   └── class-assets.php          # مدیریت فایل‌ها
├── assets/                        # فایل‌های استاتیک
│   ├── js/                       # فایل‌های JavaScript
│   │   ├── frontend.js           # فرانت‌اند
│   │   └── admin.js              # ادمین
│   ├── css/                      # فایل‌های CSS
│   │   ├── frontend.css          # استایل فرانت‌اند
│   │   └── admin.css             # استایل ادمین
│   └── samples/                  # فایل‌های نمونه
│       ├── pool-sessions-sample.csv
│       ├── pool-sessions-sample.xlsx
│       └── pool-sessions-sample.ics
├── languages/                     # فایل‌های ترجمه
└── uninstall.php                  # فایل حذف
```

## 🎨 شخصی‌سازی

### CSS Variables

می‌توانید رنگ‌ها و استایل‌ها را با استفاده از CSS Variables تغییر دهید:

```css
:root {
    --psj-primary-color: #007cba;
    --psj-secondary-color: #6c757d;
    --psj-success-color: #28a745;
    --psj-danger-color: #dc3545;
    --psj-border-radius: 8px;
}
```

### فیلترها

افزونه از فیلترهای WordPress پشتیبانی می‌کند:

```php
// تغییر عنوان رویداد
add_filter('psj_event_title', function($title, $session) {
    return $session['service'] . ' - ' . $session['gender'];
}, 10, 2);

// تغییر رنگ سرویس
add_filter('psj_service_color', function($color, $service) {
    $custom_colors = [
        'pool' => '#ff6b6b',
        'massage' => '#4ecdc4'
    ];
    return $custom_colors[$service] ?? $color;
}, 10, 2);
```

## �� عملکرد و کش

افزونه از سیستم کش WordPress برای بهبود عملکرد استفاده می‌کند:

- **کش ماهانه**: نتایج هر ماه برای 1 ساعت کش می‌شود
- **Invalidation**: کش هنگام تغییر سانس‌ها پاک می‌شود
- **Transient**: استفاده از WordPress Transients برای کش

## 🔒 امنیت

- **Nonce**: استفاده از nonce برای فرم‌ها
- **Capability**: بررسی دسترسی‌های کاربر
- **Sanitization**: پاک‌سازی و اعتبارسنجی ورودی‌ها
- **REST API**: استفاده از REST API با احراز هویت

## 🌐 REST API

افزونه REST API خود را ارائه می‌دهد:

### دریافت سانس‌ها
```
GET /wp-json/pool/v1/sessions?year=1404&month=6&gender=male&service=pool
```

### دریافت سرویس‌ها
```
GET /wp-json/pool/v1/services
```

### ذخیره سانس‌های روز
```
POST /wp-json/pool/v1/day/1404-06-05
```

## 📱 واکنش‌گرایی

افزونه کاملاً واکنش‌گرا طراحی شده:

- **موبایل‌فرست**: اولویت با تجربه موبایل
- **RTL**: پشتیبانی کامل از راست‌چین
- **Breakpoints**: طراحی برای تمام اندازه‌های صفحه

## 🧪 تست

### تست پذیرش

1. **پنل ادمین**: انتخاب ماه/سال و جنسیت/سرویس
2. **افزودن سانس**: کلیک روی روز و افزودن سانس جدید
3. **فرانت‌اند**: نمایش برنامه با شورت‌کد
4. **ایمپورت**: آپلود و پردازش فایل‌ها

### تست عملکرد

- بررسی عملکرد در WP_DEBUG=true
- تست کش و invalidation
- تست REST API endpoints

## 🤝 مشارکت

مشارکت‌های شما خوش‌آمد است! لطفاً:

1. پروژه را Fork کنید
2. شاخه جدیدی ایجاد کنید (`git checkout -b feature/amazing-feature`)
3. تغییرات را commit کنید (`git commit -m 'Add amazing feature'`)
4. شاخه را push کنید (`git push origin feature/amazing-feature`)
5. Pull Request ایجاد کنید

## 📄 مجوز

این پروژه تحت مجوز MIT منتشر شده است. برای جزئیات بیشتر فایل [LICENSE](LICENSE) را ببینید.

## 👨‍💻 نویسنده

**hoseinmos** - [GitHub](https://github.com/hoseinmos)

## 🙏 تشکر

- WordPress Community
- Jalali Calendar Algorithm
- Contributors و Testers

## 📞 پشتیبانی

برای پشتیبانی و گزارش مشکلات:

- [Issues](https://github.com/hoseinmos/pool-sessions-jalali/issues)
- [Discussions](https://github.com/hoseinmos/pool-sessions-jalali/discussions)

---

⭐ اگر این افزونه برایتان مفید بود، لطفاً آن را ستاره‌گذاری کنید!
