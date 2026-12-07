# Thông báo đẩy qua PWA — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Khách, admin và tài xế nhận thông báo đẩy Web Push (VAPID) cho các sự kiện đơn hàng, tiền về và chuyến giao, bật bằng nút "Bật thông báo".

**Architecture:** Bảng `push_subscriptions` (morph User/Customer); `PushNotifier` chọn người nhận và gọi interface `PushSender` (bản thật dùng `minishlink/web-push`, test dùng bản giả) sau khi trả response. Service worker hiện thông báo và mở URL khi bấm. `BankTransferMatcher` thêm `attempt()` trả `MatchOutcome` để biết khi nào gửi.

**Tech Stack:** Laravel 10, Pest 2, `minishlink/web-push`, Alpine/Vite, service worker. PHP: `C:\laragon\bin\php\php-8.3.30-Win32-vs16-x64\php.exe`.

**Spec:** `docs/superpowers/specs/2026-12-07-web-push-notifications-design.md`

## Global Constraints

- Khóa: `config('push.vapid.public_key')`, `config('push.vapid.private_key')`, `config('push.vapid.subject')` (env `VAPID_PUBLIC_KEY`, `VAPID_PRIVATE_KEY`, `VAPID_SUBJECT`, mặc định subject = `config('app.url')`). Thiếu khóa → không gửi (log), nút ẩn.
- Gửi sau response (`dispatch(fn)->afterResponse()`), timeout WebPush 5 giây, một `flush()` cho mọi máy của một sự kiện; lỗi → `report()`, không làm hỏng request.
- 404/410 từ push service → xóa đăng ký. Thành công → `last_used_at = now()`.
- Payload JSON service worker: `{title, body, url, tag}`; `tag`: `order-{id}`, `transfer-{id}`, `note-{id}`.
- Telegram/Zalo giữ nguyên. Chữ tiếng Việt. `CACHE` SW → `vlxd-shell-v4`.
- Mỗi task: `vendor/bin/pest` + `npm run build` sạch, phpstan sạch ở task cuối; nhánh `feat/web-push`, cuối cùng hỏi chủ shop trước khi gộp/push.

## Review Focus

- Khách A bật thông báo, khách B dùng chung máy đăng nhập portal → thông báo chỉ tới chủ hiện tại (upsert theo endpoint + xóa khi đăng xuất) — test Task 2 (`re-owns an endpoint…`) và Task 2 (`logout removes…`).
- Push service trả lỗi mạng/timeout cho một máy → các máy khác vẫn nhận, request gốc vẫn thành công — test Task 3 (`a failing device does not block others`).
- Webhook SePay gửi lại cùng giao dịch → không gửi "Đã nhận tiền" lần hai — test Task 5.
- Tạo phiếu giao không chọn tài xế → không ai nhận "Được gán chuyến" — test Task 4.
- Trình duyệt không hỗ trợ push (iPhone chưa cài app) → nút không gây lỗi JS, hiện hướng dẫn — kiểm trình duyệt Task 6 (giả lập bằng xóa `PushManager`).

---

### Task 1: Thư viện, cấu hình, khóa VAPID

**Files:** `composer.json/lock`, Create `config/push.php`, `app/Services/Push/PushConfig.php`, `app/Console/Commands/GenerateVapidKeys.php`, Modify `.env.example`; Test `tests/Feature/PushConfigTest.php`

**Interfaces:** Produces lệnh `push:vapid-keys` (in `VAPID_PUBLIC_KEY=…` và `VAPID_PRIVATE_KEY=…`); `App\Services\Push\PushConfig::ready(): bool` (cả hai khóa có giá trị).

- [ ] **Step 1: Failing tests** — `artisan('push:vapid-keys')` exit 0, output khớp `/VAPID_PUBLIC_KEY=[A-Za-z0-9_-]{80,}/` và `/VAPID_PRIVATE_KEY=[A-Za-z0-9_-]{40,}/`; `PushConfig::ready()` false khi thiếu một khóa, true khi đủ.
- [ ] **Step 2:** FAIL. **Step 3:** `composer require minishlink/web-push` (chạy composer bằng PHP 8.3); command dùng `Minishlink\WebPush\VAPID::createVapidKeys()`. **Step 4:** PASS.
- [ ] **Step 5:** Commit `feat: add web push config and VAPID key command`.

### Task 2: Lưu đăng ký thiết bị

**Files:** Create migration `create_push_subscriptions_table`, `app/Models/PushSubscription.php`, `app/Http/Controllers/PushSubscriptionController.php`; Modify `routes/web.php`, `app/Http/Controllers/AuthController.php`, `app/Http/Controllers/Portal/AuthController.php`, `app/Models/User.php`, `app/Models/Customer.php`; Test `tests/Feature/PushSubscriptionTest.php`

**Interfaces:**
- Bảng như spec (`endpoint_hash` char 64 unique). `PushSubscription::hashEndpoint(string $endpoint): string` (sha256). `User::pushSubscriptions()`, `Customer::pushSubscriptions()` (`morphMany`, morph name `subscriber`).
- Routes: `POST /push-subscriptions` `push.store`, `DELETE /push-subscriptions` `push.destroy` (middleware `auth`); `POST /m/push-subscriptions` `portal.push.store`, `DELETE /m/push-subscriptions` `portal.push.destroy` (middleware `portal`). Body `{endpoint, keys:{p256dh, auth}, contentEncoding?}`; DELETE body `{endpoint}`.
- Session key `push_endpoint_hashes` (mảng hash) được thêm khi store; logout (2 controller) xóa các đăng ký có hash trong session trước khi invalidate/forget.

- [ ] **Step 1: Failing tests** — admin POST → 201, dòng có `subscriber_type` User + id; portal POST → chủ Customer; cùng endpoint POST lại bởi user khác → vẫn 1 dòng, chủ mới (`re-owns an endpoint…`); endpoint `http://` hoặc thiếu `keys.auth` → 422; DELETE chỉ xóa dòng của chính chủ (của người khác giữ nguyên) → 204; khách chưa đăng nhập POST portal → redirect `portal.login`; `logout removes this device's subscription` cho cả `logout` và `portal.logout`.
- [ ] **Step 2:** FAIL. **Step 3:** Implement (upsert theo `endpoint_hash`). **Step 4:** PASS. **Step 5:** Commit `feat: store web push subscriptions per user or customer`.

### Task 3: Gửi thông báo

**Files:** Create `app/Services/Push/{PushMessage,PushResult,PushSender,WebPushSender,PushNotifier,PushConfig}.php` (PushConfig từ Task 1), Modify `app/Providers/AppServiceProvider.php` (bind `PushSender` → `WebPushSender`); Test `tests/Feature/PushNotifierTest.php` + fake `tests/Support/FakePushSender.php`

**Interfaces:**
- `PushMessage(string $title, string $body, string $url, string $tag)` + `toArray(): array`.
- `PushResult(bool $ok, bool $expired)`.
- `interface PushSender { /** @param PushSubscription[] $subs @return array<int, PushResult> keyed by subscription id */ public function sendMany(array $subs, PushMessage $m): array; }`
- `PushNotifier::toCustomer(Customer $c, PushMessage $m): void`, `toUser(User $u, PushMessage $m): void`, `toAdmins(PushMessage $m): void` — gom đăng ký người nhận, `dispatch(fn)->afterResponse()` gọi `sendMany`, xử lý kết quả (expired → delete, ok → last_used_at). `PushConfig::ready()` false → return ngay.
- `FakePushSender` ghi lại `[subscriptionId => PushMessage]`, có thể cấu hình kết quả theo endpoint (ok/expired/throw).

- [ ] **Step 1: Failing tests** (bind fake, set khóa VAPID giả): `toCustomer` gửi tới đúng 2 máy của khách, không tới khách khác; `toAdmins` tới mọi admin, không tới employee/driver; expired → đăng ký bị xóa; ok → `last_used_at` có giá trị; thiếu khóa → không gọi sender; `a failing device does not block others` (fake ném lỗi cho 1 endpoint → máy còn lại vẫn được ghi nhận, không exception lọt ra).
- [ ] **Step 2:** FAIL. **Step 3:** `WebPushSender`: `new WebPush(['VAPID' => [...]], [], 5)` (timeout 5), `queueNotification` từng máy, `flush()`, map `MessageSentReport` → `PushResult` (`isSubscriptionExpired()`); bọc mỗi report trong try/catch. **Step 4:** PASS. **Step 5:** Commit `feat: send web push messages to customers, users and admins`.

### Task 4: Sự kiện đơn hàng & chuyến giao

**Files:** Modify `app/Http/Controllers/Portal/OrderController.php` (store), `app/Http/Controllers/Admin/OrderController.php` (confirm, cancel, storeDeliveryNote), `app/Http/Controllers/Driver/DeliveryController.php` (start, complete), `app/Http/Controllers/Api/OrderController.php` (start, complete); Create `app/Services/Push/OrderPushMessages.php`; Test `tests/Feature/OrderPushNotificationsTest.php`

**Interfaces:** `OrderPushMessages::forCustomer(Order $o, string $event): PushMessage` (event ∈ confirmed, delivering, partially_delivered, delivered, cancelled; url `route('portal.orders.show', $o)`, tag `order-{id}`); `::newOrderForAdmins(Order $o): PushMessage` (url `route('admin.orders.show', $o)`); `::tripForDriver(DeliveryNote $n): PushMessage` (url `route('driver.show', $n)`, tag `note-{id}`).

- [ ] **Step 1: Failing tests** (fake sender, khóa giả, khách + admin + 2 tài xế có đăng ký): khách đặt đơn → admin nhận (url admin.orders.show); confirm → khách của đơn nhận "xác nhận"; cancel → khách nhận; driver start → khách nhận "đang giao"; complete → khách nhận theo trạng thái mới; API start/complete tương tự; storeDeliveryNote có `driver_id` → đúng tài xế đó nhận, tài xế kia không; storeDeliveryNote không `driver_id` → không ai; `assignDriver` → không ai; sender ném lỗi → confirm vẫn 302.
- [ ] **Step 2:** FAIL. **Step 3:** Thêm lời gọi `PushNotifier` cạnh lời gọi Zalo/Telegram hiện có. **Step 4:** PASS. **Step 5:** Commit `feat: push order, delivery and trip events`.

### Task 5: Sự kiện tiền về

**Files:** Create `app/Services/MatchOutcome.php`; Modify `app/Services/BankTransferMatcher.php`, `app/Http/Controllers/Api/PayPersonalWebhookController.php`, `app/Http/Controllers/Admin/BankTransferController.php`; Test `tests/Feature/TransferPushNotificationsTest.php`

**Interfaces:** `MatchOutcome(string $status, ?Payment $payment)` với hằng `LINKED, ALREADY_LINKED, IGNORED, FOREIGN_ACCOUNT, NO_CODE, AMOUNT_MISMATCH, NOT_FOUND`; `BankTransferMatcher::attempt(int $eventId, ?int $projectId = null, string $source = 'auto'): MatchOutcome`; `match()` giữ chữ ký, trả `attempt()->payment`. Thông báo gửi **sau khi transaction commit** (`DB::afterCommit` hoặc gọi sau `attempt()` ở caller).

- [ ] **Step 1: Failing tests:** webhook tự khớp → khách công trình nhận "Đã nhận …" (url portal.home) + admin nhận "đã tự trừ nợ" (url admin.bank-transfers.index); gửi lại cùng giao dịch → không gửi thêm; admin gán tay → chỉ khách nhận; mô tả không mã → admin nhận "chưa gán"; amount mismatch → admin "chưa gán"; tài khoản khác → không ai; giao dịch đã bỏ qua + match → không ai; matcher rollback (allocation ném lỗi) → không ai nhận. Test cũ `BankTransferMatchingTest`, `AdminBankTransfersTest`, `PortalQrPaymentTest` vẫn xanh.
- [ ] **Step 2:** FAIL. **Step 3:** Implement. **Step 4:** PASS. **Step 5:** Commit `feat: push incoming transfer events`.

### Task 6: Service worker, nút "Bật thông báo", manifest

**Files:** Modify `public/sw.js`; Create `resources/js/push.js`, `resources/views/components/push-toggle.blade.php`, `public/manifest-admin.webmanifest`, `public/manifest-driver.webmanifest`; Modify `vite.config.js`, `resources/views/layouts/dashboard.blade.php` (csrf meta, manifest-admin, toggle cho admin), `resources/views/layouts/mobile-customer.blade.php` (manifest theo vai trò: route `driver.*` → manifest-driver), `resources/views/portal/home.blade.php`, `resources/views/driver/index.blade.php`; Test `tests/Feature/PushToggleTest.php`

**Interfaces:** `<x-push-toggle :subscribe-url="…" />` render `<button data-push-toggle data-subscribe-url data-vapid-key>` + vùng trạng thái; ẩn khi `!PushConfig::ready()`. `push.js` (Vite entry) xử lý 4 trạng thái (chưa bật / đã bật / bị chặn / không hỗ trợ), POST/DELETE JSON kèm `X-CSRF-TOKEN`.

- [ ] **Step 1: Failing tests:** có khóa → portal home, trang tài xế và dashboard (admin) có `data-push-toggle` với đúng `data-subscribe-url` (`portal.push.store` / `push.store`); employee không thấy; thiếu khóa → không có nút; dashboard có `<meta name="csrf-token"` và `manifest-admin.webmanifest`; trang tài xế dùng `manifest-driver.webmanifest`, portal dùng `manifest.webmanifest`; `public/sw.js` chứa `addEventListener('push'` và `'notificationclick'` và `vlxd-shell-v4`.
- [ ] **Step 2:** FAIL. **Step 3:** Implement. **Step 4:** pest + build PASS.
- [ ] **Step 5: Trình duyệt (Chrome, khóa VAPID local tạo bằng `push:vapid-keys`, chỉ đặt trong `.env` local, không commit):** bấm "Bật thông báo" (cho phép) → có dòng `push_subscriptions`; tạo sự kiện (xác nhận một đơn test hoặc gọi `PushNotifier` qua tinker) → thông báo hiện; giả lập không hỗ trợ (xóa `window.PushManager`) → nút hiện hướng dẫn, không lỗi console. Dọn dữ liệu test.
- [ ] **Step 6:** Commit `feat: enable web push from the portal, driver and admin screens`.

### Task 7: Tài liệu + kiểm tra tổng

**Files:** Modify `docs/MOBILE_FIRST.md` (mục "Thông báo đẩy": tạo khóa `php artisan push:vapid-keys`, đặt 3 biến `.env`, HTTPS bắt buộc, iPhone cần thêm vào màn hình chính, danh sách sự kiện).

- [ ] **Step 1:** Viết. **Step 2:** pest, phpstan (`--memory-limit=1G`), build — sạch. **Step 3:** Commit `docs: describe web push setup`.
