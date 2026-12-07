# Thông báo đẩy qua PWA (Web Push)

Ngày: 2026-12-07 · Trạng thái: chờ duyệt (đã qua reviewer đọc thử)

## Mục đích

Khách, shop và tài xế đang phải mở app (hoặc chờ Telegram/Zalo) mới biết đơn hàng, tiền về hay
chuyến giao thay đổi. Mục tiêu: điện thoại **hiện thông báo ngay** khi có sự kiện quan trọng, kể cả
khi không mở app, bằng Web Push chuẩn của trình duyệt (chủ shop chọn hướng A).

## Hiện trạng

- `public/sw.js`: service worker (scope `/`) đăng ký ở `layouts/dashboard` và
  `layouts/mobile-customer`; hiện chỉ có `install/activate/fetch` (trang offline cho `/m`).
  Chưa có `push`/`notificationclick`.
- Layout: portal khách và tài xế dùng `layouts/mobile-customer` (tài xế qua `layouts/driver`);
  admin/nhân viên dùng `layouts/dashboard`. Chỉ `mobile-customer` có `<meta name="csrf-token">`.
- Danh tính: khách portal = `session('portal_customer_id')` (middleware `portal`, gắn
  `$request->attributes->get('portalCustomer')`); nhân viên/tài xế = `auth()->user()`
  (`users.role` ∈ admin, employee, driver).
- Điểm sự kiện (đã có, đang gọi `ZaloNotifier` / `ShopNotifier`=Telegram):
  - Khách đặt đơn: `Portal\OrderController@store` (`ShopNotifier::notifyNewOrder`).
  - Shop xác nhận: `Admin\OrderController@confirm`.
  - Bắt đầu giao: `Driver\DeliveryController@start`, `Api\OrderController@start`.
  - Giao xong: `Driver\DeliveryController@complete`, `Api\OrderController@complete`
    (trạng thái đơn `partially_delivered` hoặc `delivered`).
  - Hủy đơn: `Admin\OrderController@cancel` (hiện không báo ai).
  - Gán chuyến cho tài xế: `Admin\OrderController@storeDeliveryNote` (`DeliveryNote.driver_id`).
  - Tiền về: `BankTransferMatcher::match()` (tự khớp) và `PayPersonalWebhookController`
    (giao dịch không khớp → "Chưa gán").
- `QUEUE_CONNECTION=sync`; không có worker hàng đợi.

## Mục tiêu

Thông báo (tiêu đề + nội dung ngắn tiếng Việt + đường dẫn mở khi bấm):

| Người nhận | Sự kiện | Mở khi bấm |
|---|---|---|
| Khách của đơn | Đơn được xác nhận | `portal.orders.show` |
| Khách của đơn | Đang giao | `portal.orders.show` |
| Khách của đơn | Giao một phần / Đã giao đủ | `portal.orders.show` |
| Khách của đơn | Đơn bị hủy *(quyết định của Claude, xem dưới)* | `portal.orders.show` |
| Khách của công trình | Đã nhận tiền chuyển khoản (tự khớp) | `portal.home` |
| Mọi user `admin` | Có đơn mới | `admin.orders.show` (hoặc danh sách đơn chờ) |
| Mọi user `admin` | Tiền về đã tự trừ nợ | `admin.bank-transfers.index` |
| Mọi user `admin` | Tiền về **chưa gán** | `admin.bank-transfers.index` |
| Tài xế của chuyến | Được gán chuyến mới | trang chuyến của tài xế (`driver.show` hoặc `driver.index`) |

- Nút **"Bật thông báo"**: trang chủ portal (`/m`), trang tài xế, và topbar/sidebar của dashboard
  (chỉ hiện cho user `admin`). Chỉ xin quyền khi người dùng tự bấm. Trạng thái nút: chưa bật /
  đã bật / bị chặn (hướng dẫn mở quyền trong cài đặt trình duyệt) / không hỗ trợ (iPhone chưa thêm
  vào màn hình chính → hướng dẫn "Thêm vào màn hình chính").
- Telegram (`ShopNotifier`) và `ZaloNotifier` **giữ nguyên**, Web Push chạy song song.

## Không làm

- Không thông báo cho nhân viên `employee` (đợt này).
- Không cài đặt bật/tắt từng loại sự kiện; bật = nhận tất cả loại dành cho vai trò đó.
- Không dùng Firebase/FCM, không app native, không thay Zalo ZNS.
- Không thêm worker hàng đợi.

## Chống mục tiêu

- Gửi thông báo làm chậm/lỗi thao tác chính (xác nhận đơn, webhook, hoàn thành chuyến).
- Khách nhận thông báo đơn/công trình của khách khác; tài xế nhận chuyến của người khác.
- Gửi trùng (một sự kiện ra nhiều thông báo trên cùng một máy).
- Lộ khóa VAPID riêng; giữ đăng ký hết hạn mãi mãi (gửi lỗi liên tục).

## Các hướng đã cân nhắc

- **A. Web Push chuẩn (VAPID) với `minishlink/web-push`** — **được chọn**: không phụ thuộc bên thứ
  ba, miễn phí, Chrome Android + iOS 16.4+ (PWA đã thêm vào màn hình chính).
- **B. Firebase Cloud Messaging** — loại: cần dự án Google + SDK, dữ liệu qua Google, không thêm lợi
  ích cho web app.
- **C. Chỉ Zalo ZNS** — loại cho đợt này: tốn phí mỗi tin, phải duyệt mẫu.

## Cách làm (đã quyết)

**Thư viện & cấu hình**
- `composer require minishlink/web-push` (bản hỗ trợ PHP 8.1+ và Laravel 10; chạy composer bằng
  PHP 8.3 như các lần trước).
- `config/push.php`: `vapid.public_key` = `env('VAPID_PUBLIC_KEY')`, `vapid.private_key` =
  `env('VAPID_PRIVATE_KEY')`, `vapid.subject` = `env('VAPID_SUBJECT', config('app.url'))`.
  Thêm 3 biến vào `.env.example` (để trống). Thiếu khóa → bỏ qua gửi (ghi log), nút "Bật thông báo"
  ẩn.
- Lệnh `php artisan push:vapid-keys` in cặp khóa mới (dùng `Minishlink\WebPush\VAPID::createVapidKeys()`)
  để dán vào `.env`; không tự ghi `.env`.

**Dữ liệu**
- Bảng `push_subscriptions`: `id`, `subscriber_type` + `subscriber_id` (morph tới `User` hoặc
  `Customer`), `endpoint` (text) + `endpoint_hash` (char 64, **unique**, sha256 của endpoint),
  `public_key` (p256dh), `auth_token`, `content_encoding` (default `aes128gcm`), `user_agent`
  (nullable), `last_used_at` (nullable), timestamps. Model `PushSubscription`.
- Cùng endpoint đăng ký lại (đổi người dùng trên cùng máy) → cập nhật chủ sở hữu (upsert theo
  `endpoint_hash`).

**Đăng ký / hủy**
- Portal (middleware `portal`): `POST /m/push-subscriptions` → `portal.push.store`,
  `DELETE /m/push-subscriptions` → `portal.push.destroy` (chủ = khách đang đăng nhập).
- Nhân viên/tài xế (middleware `auth`): `POST /push-subscriptions` → `push.store`,
  `DELETE /push-subscriptions` → `push.destroy` (chủ = `auth()->user()`).
- Body JSON: `{ endpoint, keys: { p256dh, auth }, contentEncoding? }`; validate endpoint là URL
  `https://` (≤ 2000 ký tự), keys bắt buộc. Trả 201/204.
- `<meta name="csrf-token">` thêm vào `layouts/dashboard`.

**Gửi**
- `App\Services\Push\PushMessage` (title, body, url, tag) và interface
  `App\Services\Push\PushSender::send(PushSubscription $s, PushMessage $m): PushResult`
  (`ok`, `expired`). Bản thật `WebPushSender` (dùng `Minishlink\WebPush\WebPush`); test bind bản giả.
- `App\Services\Push\PushNotifier`:
  `toCustomer(Customer $c, PushMessage $m)`, `toUser(User $u, PushMessage $m)`,
  `toAdmins(PushMessage $m)` (mọi `User` role `admin`). Gửi **sau khi trả response**
  (`dispatch(fn () => …)->afterResponse()`), lỗi từng máy chỉ `report()`; kết quả `expired`
  (404/410) → xóa đăng ký; thành công → cập nhật `last_used_at`. Thiếu khóa VAPID → không gửi.
- `tag` để trình duyệt gộp thông báo trùng (vd. `order-{id}`, `transfer-{id}`).
- Gọi tại các điểm sự kiện ở trên (cạnh các lời gọi Zalo/Telegram hiện có). Tiền về: gọi sau khi
  transaction của matcher commit (không gửi khi rollback) — tự khớp → khách công trình + admin;
  không khớp (webhook, chưa bỏ qua) → admin.

**Service worker**
- `push`: đọc JSON `{title, body, url, tag}` → `showNotification(title, { body, tag, data: {url},
  icon: '/images/pwa-192.png', badge: '/images/pwa-192.png' })`.
- `notificationclick`: đóng thông báo, focus tab cùng origin đang mở URL đó hoặc `clients.openWindow(url)`.
- Tăng `CACHE` lên `vlxd-shell-v4` để máy cũ nhận SW mới.

**Frontend**
- `resources/js/push.js` (Vite entry): gắn vào mọi phần tử `[data-push-toggle]` có
  `data-subscribe-url`, `data-vapid-key`; xử lý xin quyền, `pushManager.subscribe({ userVisibleOnly:
  true, applicationServerKey })`, gửi lên server; nút hiển thị 4 trạng thái nêu ở Mục tiêu; bấm khi
  đã bật → hủy đăng ký (gọi DELETE + `subscription.unsubscribe()`).
- Component Blade `<x-push-toggle :subscribe-url="…" />` dùng chung cho 3 nơi.

**Quyết định của Claude**
- Thêm thông báo **"Đơn bị hủy"** cho khách: rẻ, và người dùng hợp lý sẽ mong biết đơn của mình bị
  hủy. Bỏ được nếu chủ shop không muốn.
- *Sự kiện tiền về (sau khi reviewer hỏi):* `BankTransferMatcher` thêm
  `attempt(int $eventId, ?int $projectId = null, string $source = 'auto'): MatchOutcome`
  (`MatchOutcome` gồm `status` ∈ `linked` | `already_linked` | `ignored` | `foreign_account` |
  `no_code` | `amount_mismatch` | `not_found`, và `?Payment $payment`); `match()` giữ nguyên chữ ký,
  gọi `attempt()` và trả `payment`. Gửi thông báo **chỉ khi `linked`** (mới gắn, không phải lần gửi
  lại): khách của công trình nhận "Đã nhận X đ" (cả khi admin gán tay); admin nhận "Tiền về đã tự
  trừ nợ" **chỉ khi `source = auto`** (gán tay thì admin đã biết). Webhook: `no_code` hoặc
  `amount_mismatch` → admin nhận "Tiền về chưa gán"; `ignored`, `foreign_account`, `already_linked`
  → không gửi gì.
- *Gán chuyến:* chỉ báo khi **tạo phiếu giao có `driver_id`** (`storeDeliveryNote`), vì trang tài xế
  liệt kê theo `delivery_notes.driver_id`. `assignDriver` (chỉ đặt `orders.driver_id`) không báo.
  Bấm thông báo mở `driver.show` của phiếu giao đó.
- *Production chạy `php:8.4-apache` (mod_php):* `afterResponse()` có thể chưa đóng kết nối trước khi
  gửi. Giảm rủi ro: `WebPush` đặt timeout 5 giây, gửi tất cả máy của một sự kiện bằng một lần
  `flush()` (song song), và chỉ gửi tới đăng ký của đúng người nhận (thường 1–3 máy). Ghi chú vận hành:
  nếu sau này chuyển sang PHP-FPM thì kết nối đóng ngay, không cần đổi code.
- *Cài lên màn hình chính cho admin/tài xế (iPhone cần cài mới nhận push):* thêm
  `public/manifest-admin.webmanifest` (`start_url: /dashboard`, `scope: /`) gắn vào
  `layouts/dashboard`, và `public/manifest-driver.webmanifest` (`start_url: /driver`) dùng khi trang
  tài xế (`@section('driver_desktop')` / route `driver.*`) render `layouts/mobile-customer`; khách
  giữ manifest hiện có (`start_url: /m`). Icon dùng chung `pwa-192/512`.
- *Đăng xuất trên máy dùng chung:* khi đăng ký, lưu `endpoint_hash` vào session
  (`push_endpoint_hashes`); khi đăng xuất (nhân viên `logout`, portal `portal.logout`) server xóa các
  đăng ký có hash đó → người đã thoát không còn nhận thông báo, không cần JS trước khi submit form
  đăng xuất. Lần đăng nhập sau, nút hiện "Bật thông báo" (trình duyệt đã có quyền nên bấm là xong,
  không hỏi lại).

## Kiểm tra (định nghĩa xong)

- Unit/feature với `PushSender` giả: mỗi sự kiện gửi đúng người nhận và đúng URL; khách/tài xế khác
  không nhận; thiếu khóa VAPID → không gửi, không lỗi; `expired` → xóa đăng ký; lỗi sender không làm
  hỏng request (xác nhận đơn vẫn 302, webhook vẫn 204).
- Đăng ký: portal và user lưu đúng chủ; endpoint trùng → cập nhật chủ, không thêm dòng; validate
  sai → 422; hủy xóa đúng dòng của chính mình; đăng xuất xóa đăng ký của máy đó.
- Tiền về: `linked` auto → khách + admin; gán tay → chỉ khách; gửi lại webhook (`already_linked`) →
  không gửi; `no_code` / `amount_mismatch` → admin "chưa gán"; `ignored` / `foreign_account` → không.
- Gán chuyến: tạo phiếu giao có tài xế → tài xế đó nhận; không có tài xế / `assignDriver` → không ai.
- Manifest: dashboard trỏ `manifest-admin`, trang tài xế trỏ `manifest-driver`, portal giữ manifest cũ.
- Lệnh `push:vapid-keys` in 2 khóa.
- Trình duyệt (Chrome desktop, có khóa VAPID local tạo bằng lệnh trên): bấm "Bật thông báo" →
  có dòng `push_subscriptions`; gửi thử một sự kiện → thông báo hiện, bấm mở đúng trang. iPhone
  thật: chủ shop tự thử (không có thiết bị).
- Toàn bộ test, phpstan, build sạch.

## Để người làm tự quyết

- Chữ chính xác của từng thông báo (ngắn, tiếng Việt, có mã đơn / số tiền).
- Vị trí nút trên dashboard (topbar hay sidebar) miễn chỉ admin thấy.
- Tên migration, tên route con theo quy ước dự án.
