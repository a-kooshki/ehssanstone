## Ehsnestone Static + PHP Contact Form

این پروژه به‌صورت مستقیم روی هاست لینوکس با cPanel قابل اجراست.

### راه‌اندازی روی cPanel
1. فایل‌های پروژه را داخل `public_html` آپلود کنید.
2. مطمئن شوید `send-message.php` کنار `index.html` قرار دارد.
3. در cPanel > **Select PHP Version**، PHP 7.4 یا بالاتر را فعال کنید.
4. در cPanel > **Email Accounts**، ایمیل `info@ehsnestone.com` را ایجاد کنید (یا به ایمیل مقصد دلخواه تغییر دهید).
5. در cPanel > **Email Deliverability** و **MX/SMTP** تنظیمات ایمیل را سالم نگه دارید تا `mail()` کار کند.

### تست سریع
- سایت را باز کنید.
- فرم تماس را پر کنید و ارسال بزنید.
- پیام موفقیت داخل فرم نمایش داده می‌شود و ایمیل باید به `info@ehsnestone.com` برسد.

### فایل‌های کلیدی
- `index.html`: رابط کاربری و ارسال فرم با `fetch` به `send-message.php`
- `send-message.php`: اعتبارسنجی ورودی‌ها و ارسال ایمیل با `mail()`


### فونت سفارشی (از فایل ZIP)
- فایل زیپ فونت را در مسیر `fonts/` اکسترکت کنید.
- نام فایل‌ها را به `ehsan-font.woff2` یا `ehsan-font.ttf` بگذارید تا به‌صورت خودکار در سایت اعمال شود.


### سیستم نظردهی کاربران
- `submit-review.php`: ثبت نظر کاربر با وضعیت `pending`
- `reviews.php`: نمایش فقط نظرات تاییدشده در سایت
- `review-moderate.php`: تایید/رد نظر توسط ادمین (نیازمند `admin_key`)
- داده‌ها در `data/reviews.json` ذخیره می‌شود.

نمونه تایید نظر:
```bash
curl -X POST https://your-domain/review-moderate.php \
  -H 'Content-Type: application/json' \
  -d '{"admin_key":"YOUR_KEY","id":"REVIEW_ID","action":"approve"}'
```

> پیشنهاد امنیتی: مقدار `REVIEW_ADMIN_KEY` را در تنظیمات محیط هاست تنظیم کنید.
