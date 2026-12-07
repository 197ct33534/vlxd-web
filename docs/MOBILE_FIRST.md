# Mobile-First VLXD — hướng dẫn vận hành

## Chạy migration

```bash
composer install --ignore-platform-reqs   # nếu PHP < 8.3 (zipstream)
# Local nhanh: DB_CONNECTION=sqlite + file database/database.sqlite
# Production: cấu hình MySQL trong .env
php artisan migrate
php artisan db:seed
php artisan storage:link
php artisan serve
```

**Tài khoản demo** (`MobileDemoSeeder`):
| Vai trò | Đăng nhập |
|---------|-----------|
| Admin shop | `admin@vlxd.test` / `password` → `/admin/orders` |
| Tài xế | `driver@vlxd.test` / `password` → `/driver` |
| Portal khách | SĐT `0901234567` → `/m` |

Cập nhật `store_info.phone` / `zalo_oa_url` trong DB để nút Gọi / Zalo hiện đúng.

## URL chính

| Ai | URL | Ghi chú |
|----|-----|---------|
| Khách (thầu/thợ) | `/m` | Đăng nhập bằng SĐT khớp `customers.phone` |
| Shop admin | `/admin/orders` | Sửa giá, xác nhận, gán tài xế, **xuất hóa đơn** |
| Tài xế | `/driver` | User `role=driver` (hoặc admin) |
| API | `/api/v1/*` | Token: `POST /api/v1/auth/token` |
| Tính KL | `/m/calculator` | Bê tông / gạch / vữa → đẩy sang đặt hàng |
| Cửa hàng | `/admin/store-info` | SĐT + Zalo CTA portal |

## API tài xế (Sanctum)

```http
POST /api/v1/auth/token
{ "email": "driver@vlxd.test", "password": "password", "device_name": "android" }

GET  /api/v1/orders
GET  /api/v1/orders/{id}
POST /api/v1/orders/{id}/start
POST /api/v1/orders/{id}/complete   # multipart: delivery_photo, delivery_lat, delivery_lng
DELETE /api/v1/auth/token
```

Header: `Authorization: Bearer {token}`

Telegram nội bộ (optional): `TELEGRAM_BOT_TOKEN` + `TELEGRAM_CHAT_ID` — nhận tin khi khách đặt đơn mới.

## PWA

- Manifest: `/manifest.webmanifest`
- Service worker: `/sw.js` (cache shell `/m`, nhận Web Push: xem mục Thông báo đẩy)
- Trên Android Chrome: mở `/m` → Add to Home Screen

## Zalo ZNS

Điền biến trong `.env` (xem `.env.example`). Không có token thì `ZaloNotifier` chỉ ghi log — an toàn cho local.

## Mini App

Skeleton: `/zalo-miniapp/` → redirect `/m`. Chi tiết: [ZALO_MINIAPP.md](./ZALO_MINIAPP.md).

OAuth Zalo ↔ customer: làm sau khi PWA có traffic đơn thật.

## Portal poll trạng thái

`GET /m/orders/{order}/status` — JSON; trang chi tiết đơn tự poll mỗi 8s đến khi `delivered`/`cancelled`.

## Trả nợ bằng QR (VietQR) + tự đối soát

**Bật tính năng:** `/store-settings` → chọn **Ngân hàng nhận chuyển khoản** (danh sách BIN trong
`config/vietqr_banks.php`) + nhập **Số tài khoản**, **Chủ tài khoản**. Chưa chọn ngân hàng thì portal
không hiện nút QR (khách thấy "Liên hệ shop").

**Phía khách:** `/m` → công trình còn nợ có nút **Trả nợ bằng QR** → `/m/projects/{id}/pay`.
Mã QR tạo trên server (`App\Support\VietQr`), số tiền mặc định = nợ (sửa được, không vượt nợ),
nội dung chuyển khoản cố định **`VLXD CT{id}`**. Trang tự hỏi
`GET /m/projects/{id}/pay/status?since=` mỗi 8 giây và báo "Đã nhận" khi tiền về.

**Tự đối soát:** webhook SePay `POST /api/webhooks/pay-personal` (cần `PAY_PERSONAL_WEBHOOK_SECRET`)
lưu giao dịch rồi `BankTransferMatcher` tìm mã `VLXD CT{id}` (trong `code` của SePay, không có thì
trong nội dung; chấp nhận viết liền/thường/gạch nối) → tạo phiếu thu "Chuyển khoản" và trừ nợ FIFO.

- Chỉ tự khớp tiền vào **đúng số tài khoản shop**.
- Mỗi giao dịch tối đa **một** phiếu (SePay gửi lại không trừ hai lần).
- Đã có phiếu nhập tay cùng **mã tham chiếu ngân hàng** → gắn vào phiếu đó, không tạo mới.
- Xóa phiếu tự động bị nhầm → giao dịch về **Chưa gán** để gán lại.

**Phía shop:** `/admin/bank-transfers` — giao dịch **Chưa gán** (khách ghi sai nội dung) → chọn công
trình và **Gán**; tiền không phải trả nợ → **Bỏ qua** (có **Khôi phục**). Nhãn **Trả dư** khi số tiền
lớn hơn nợ lúc khớp (phần dư tự trừ vào hóa đơn sau).

> Vận hành: dặn nhân viên **không nhập tay** các khoản chuyển khoản có nội dung `VLXD CT…` —
> hệ thống tự ghi.

## Thông báo đẩy (Web Push)

**Bật tính năng:** tạo cặp khóa một lần rồi dán vào `.env` (giữ bí mật khóa riêng, không commit):

```bash
php artisan push:vapid-keys
```

```dotenv
VAPID_PUBLIC_KEY=...
VAPID_PRIVATE_KEY=...
VAPID_SUBJECT=mailto:chu-shop@example.com   # bỏ trống = APP_URL; Apple cần mailto: hoặc https://
```

Chạy `php artisan config:clear` (hoặc `config:cache`) và `php artisan migrate` (bảng
`push_subscriptions`). Thiếu khóa → không gửi gì và nút **Bật thông báo** bị ẩn. Đổi khóa làm mọi
máy đã bật phải bật lại.

- **HTTPS bắt buộc** (trừ `localhost`). Trình duyệt chặn thông báo trên HTTP thường.
- **iPhone/iPad (iOS 16.4+):** chỉ nhận được khi đã **Thêm vào MH chính** và mở app từ màn hình
  chính; trong Safari thường nút hiện hướng dẫn thay vì bật.
- **Nút bật/tắt:** portal `/m` (thẻ dưới ô công nợ), trang tài xế `/driver`, dashboard (menu
  **Tài khoản**, chỉ admin). Mỗi máy bật riêng, tối đa 5 máy mỗi tài khoản (bật máy thứ 6 thì máy
  cũ nhất bị bỏ); **đăng xuất** tắt thông báo của máy đó.
- Chỉ nhận đăng ký từ push service của Chrome/Android, Firefox, Safari/iPhone và Edge.
- Cài app riêng: admin dùng `/manifest-admin.webmanifest` (mở `/dashboard`), tài xế
  `/manifest-driver.webmanifest` (mở `/driver`), khách `/manifest.webmanifest` (mở `/m`).

**Ai nhận gì** (bấm thông báo mở đúng trang):

| Người nhận | Sự kiện |
|---|---|
| Admin | Khách đặt đơn mới trên portal; tiền về **đã tự trừ nợ**; tiền về **chưa gán** (thiếu mã công trình hoặc khác số tiền phiếu nhập tay) |
| Khách | Đơn được xác nhận / đang giao / giao một phần / giao đủ / bị hủy; đã nhận tiền chuyển khoản (tự khớp hoặc admin gán tay) |
| Tài xế | Được giao chuyến mới (tạo phiếu giao có chọn tài xế) |

Gửi sau khi trả trang (không làm chậm thao tác), timeout 5 giây; máy đã gỡ đăng ký (404/410) tự bị
xóa. Lỗi push service chỉ ghi log.

> Windows local: thư viện cần `OPENSSL_CONF` trỏ tới `openssl.cnf` của PHP (vd.
> `C:\laragon\bin\php\php-8.3.x\extras\ssl\openssl.cnf`) **trước khi** PHP khởi động, nếu không sẽ
> không mã hóa được payload. `php artisan serve` không truyền biến này, nên chạy
> `php -S 127.0.0.1:8000 -t public`. Lệnh `push:vapid-keys` tự xử lý. Linux/Docker không cần.
