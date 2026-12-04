# Trả nợ bằng QR trên portal + tự đối soát — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Khách trả nợ công trình bằng mã VietQR trên `/m`; tiền vào qua webhook SePay có mã `VLXD CT{id}` tự tạo phiếu thu và trừ nợ FIFO; giao dịch không khớp được admin gán tay / bỏ qua.

**Architecture:** Lớp thuần `App\Support\VietQr` dựng chuỗi EMVCo; `TransferCodeParser` đọc mã; `BankTransferMatcher` (service, transaction + khóa dòng) tạo `Payment` và gọi `PaymentAllocationService`. Webhook gọi matcher sau khi lưu giao dịch. Portal có trang trả nợ (QR vẽ bằng npm `qrcode`) và endpoint JSON để poll.

**Tech Stack:** Laravel 10, Blade, Alpine 3, Tailwind 3 (Vite), Pest 2, npm `qrcode`. PHP chạy bằng `C:\laragon\bin\php\php-8.3.30-Win32-vs16-x64\php.exe`.

**Spec:** `docs/superpowers/specs/2026-12-04-portal-qr-debt-payment-design.md`

## Global Constraints

- Mã chuyển khoản: `VLXD CT{project_id}`; nhận diện chuẩn hóa `VLXDCT(\d+)(?!\d)`.
- VietQR: `00=01`, `01=12` (có tiền) / `11`, `38={00=A000000727, 01={00=BIN, 01=STK}, 02=QRIBFTTA}`, `53=704`, `54=tiền`, `58=VN`, `62={08=nội dung}`, `63`=CRC16-CCITT-FALSE (0x1021, init 0xFFFF) trên chuỗi kể cả `6304`, 4 hex HOA.
- Một giao dịch tạo tối đa một phiếu (`bank_transfer_events.payment_id` unique).
- Webhook luôn trả 204 cho giao dịch hợp lệ kể cả khi đối soát lỗi (`report()` lỗi).
- Khách chỉ truy cập công trình có `customer_id = session('portal_customer_id')`, ngược lại 404.
- Không gọi dịch vụ ngoài để tạo QR. Chữ hiển thị tiếng Việt.
- Mỗi task: `vendor/bin/pest` + `npm run build` sạch trước khi commit; làm trên nhánh `feat/portal-qr-payment`, cuối cùng fast-forward `main`.

## Review Focus

- Hai webhook song song cùng giao dịch → vẫn 1 phiếu (khóa dòng + unique) — test Task 4 gọi `match()` hai lần.
- Nội dung có cả mã khác trước mã đúng (ví dụ `VLXD CT1 lan 2 VLXD CT12`) → lấy mã đầu tiên khớp hợp lệ; `CT1` không ăn vào `CT12` — test Task 3.
- Shop chưa chọn ngân hàng nhưng khách vào thẳng URL trả nợ → trang báo "Liên hệ shop", không lỗi 500 — test Task 6.
- Nợ còn < 1.000đ → ô số tiền vẫn hợp lệ (min = min(1000, nợ)) — test Task 6.
- Xóa phiếu tự động rồi gán lại sang công trình khác → nợ hai công trình đúng — test Task 5.

---

### Task 1: Chuỗi VietQR

**Files:** Create `app/Support/VietQr.php`; Test `tests/Unit/VietQrTest.php`

**Interfaces:** Produces `VietQr::payload(string $bin, string $account, ?int $amount, string $addInfo): string` và `VietQr::crc16(string $data): string` (4 hex HOA).

- [ ] **Step 1: Failing tests** — `crc16('123456789') === '29B1'`; payload có tiền bắt đầu `000201010212`, chứa `38` với `0010A000000727`, `0006970436`, `01` + độ dài + STK, `0208QRIBFTTA`, `5303704`, `54` + độ dài + `500000`, `5802VN`, `62` bọc `08` + nội dung; kết thúc `6304` + `crc16(phần trước + '6304')`; payload không tiền có `010211` và không có trường `54`; mọi trường TLV có độ dài 2 chữ số đúng bằng độ dài giá trị (parse lại chuỗi top-level thành map và so).
- [ ] **Step 2:** `vendor/bin/pest tests/Unit/VietQrTest.php` — Expected: FAIL (class not found).
- [ ] **Step 3:** Implement theo Global Constraints (hàm tlv(id, value) nội bộ).
- [ ] **Step 4:** Chạy lại — Expected: PASS.
- [ ] **Step 5:** Commit `feat: build VietQR payloads`.

### Task 2: Ngân hàng của shop

**Files:** Create `config/vietqr_banks.php`, migration `add_bank_bin_to_store_info_table`; Modify `app/Models/StoreInfo.php`, `app/Http/Controllers/StoreInfoController.php`, `resources/views/store_settings/edit.blade.php` (và `resources/views/admin/store_info/edit.blade.php` nếu có route trỏ tới — `grep -rn "store_info.edit" app routes`); Test `tests/Feature/StoreBankSettingsTest.php`

**Interfaces:** Produces `config('vietqr_banks')` = `[bin => ['short' => ..., 'name' => ...]]` (18 ngân hàng trong spec); `StoreInfo::qrReady(): bool` (có `bank_bin` thuộc config và `bank_account`); `bank_bin` fillable.

- [ ] **Step 1: Failing tests** — admin PUT `route('store-settings.update')` với `bank_bin=970436` lưu được và `bank_name` trống được điền `Vietcombank`; `bank_bin=123456` bị lỗi validate; `qrReady()` false khi thiếu BIN hoặc STK, true khi đủ; trang edit có `<select name="bank_bin"` với option `970436`.
- [ ] **Step 2:** Chạy — FAIL.
- [ ] **Step 3:** Migration `string('bank_bin', 6)->nullable()->after('bank_name')`; validate `nullable|in:` keys config; điền `bank_name` từ config khi trống.
- [ ] **Step 4:** pest + build — PASS.
- [ ] **Step 5:** Commit `feat: let the shop pick its bank for VietQR`.

### Task 3: Mã chuyển khoản

**Files:** Create `app/Services/TransferCodeParser.php`; Modify `app/Models/Project.php`; Test `tests/Feature/TransferCodeParserTest.php`

**Interfaces:** Produces `Project::paymentCode(): string` (`"VLXD CT{$id}"`), `TransferCodeParser::projectId(?string $paymentCode, ?string $description): ?int` (thử paymentCode rồi description; trả id nếu `Project` tồn tại).

- [ ] **Step 1: Failing tests** (tạo project id 12 và 1 qua DB) — `('VLXD CT12', null)`→12; `(null, 'vlxdct12 thanh toan')`→12; `(null, 'CK VLXD-CT12')`→12; `('PAY42', 'VLXD CT12')`→12 (code không khớp → description); `(null, 'VLXD CT120')`→null khi không có id 120; `(null, 'VLXD CT1 lan 2')`→1 và không phải 12; `(null, 'VLXD CT999')`→null; `(null, null)`→null; `$project->paymentCode() === 'VLXD CT'.$project->id`.
- [ ] **Step 2:** FAIL. **Step 3:** Chuẩn hóa: bỏ ký tự không phải chữ/số, `strtoupper`, regex `/VLXDCT(\d+)(?!\d)/`. **Step 4:** PASS.
- [ ] **Step 5:** Commit `feat: parse VLXD transfer codes`.

### Task 4: Tự đối soát trong webhook

**Files:** Create migration `add_matching_to_bank_transfer_events_table`, `app/Models/BankTransferEvent.php`, `app/Services/BankTransferMatcher.php`; Modify `app/Http/Controllers/Api/PayPersonalWebhookController.php`, `app/Models/Payment.php` (deleting hook); Test `tests/Feature/BankTransferMatchingTest.php`

**Interfaces:**
- Migration thêm: `project_id` FK nullable nullOnDelete, `payment_id` FK nullable **unique** nullOnDelete, `matched_at`, `match_source` (string 10 nullable), `debt_before_match` (unsignedBigInteger nullable), `ignored_at` (timestamp nullable).
- `BankTransferEvent` (table `bank_transfer_events`, `$timestamps = false`, casts dates; `belongsTo` project, payment).
- `BankTransferMatcher::match(int $eventId, ?int $projectId = null, string $source = 'auto'): ?Payment`.
- `Payment::deleting` → `BankTransferEvent::where('payment_id', id)->update([project_id, payment_id, matched_at, match_source, debt_before_match => null])`.

- [ ] **Step 1: Failing tests** (helper gửi webhook có chữ ký như `PayPersonalWebhookTest`; StoreInfo có `bank_account=123456`):
  - nội dung `VLXD CT{id}` 1.000.000 với nợ 1.500.000 → 1 `Payment` (`payment_method=bank_transfer`, `amount=1000000`, `reference_code`=referenceCode), `project.total_debt == 500000`, event có `payment_id`, `match_source=auto`, `debt_before_match=1500000`.
  - gửi lại cùng `id` → vẫn 1 phiếu; gọi `app(BankTransferMatcher::class)->match($eventId)` thêm lần nữa → cùng phiếu, vẫn 1.
  - `accountNumber` = `999999` (khác shop) → không phiếu; event `payment_id` null.
  - đã có `Payment` tay cùng project, `reference_code=BANK42` → không tạo phiếu mới; event trỏ `payment_id` tới phiếu tay.
  - mô tả `Thanh toan PAY42` → không phiếu (giữ test cũ `PayPersonalWebhookTest` xanh).
  - xóa phiếu tự động (`$payment->delete()`) → event `payment_id/project_id/matched_at` null.
  - matcher ném lỗi (mock `PaymentAllocationService` ném exception) → webhook vẫn 204, event còn trong DB, không phiếu.
- [ ] **Step 2:** FAIL.
- [ ] **Step 3:** Matcher: `DB::transaction` + `BankTransferEvent::lockForUpdate()->findOrFail()`; có `payment_id` → trả phiếu; `ignored_at` khác null và source auto → null; source auto: kiểm tài khoản (bỏ khoảng trắng, chỉ khi cả hai có), parse mã; tìm phiếu cùng project + reference_code; không thì tạo `Payment` (`payment_date`=transaction_at, `payment_type`=`Payment::normalizeType('tung_dot')`, `for_project`='project', `note`='Chuyển khoản tự động – '.Str::limit(description,200)) + `allocate($payment, null)`; ghi `debt_before_match` = `total_debt` trước khi allocate. Webhook: sau insertOrIgnore, lấy id theo `provider_event_id`, `try { match } catch (Throwable $e) { report($e); }`.
- [ ] **Step 4:** pest + phpstan + build — PASS.
- [ ] **Step 5:** Commit `feat: auto-match signed bank transfers to project debt`.

### Task 5: Trang Chuyển khoản của admin

**Files:** Modify `app/Http/Controllers/Admin/BankTransferController.php`, `resources/views/admin/bank-transfers/index.blade.php`, `routes/web.php`; Test `tests/Feature/AdminBankTransfersTest.php`

**Interfaces:** Routes (nhóm admin hiện có, tên `admin.`): `POST /admin/bank-transfers/{event}/assign` → `admin.bank-transfers.assign` (`project_id` required|exists); `POST …/{event}/ignore` → `admin.bank-transfers.ignore`; `POST …/{event}/restore` → `admin.bank-transfers.restore`. Consumes `BankTransferMatcher::match($id, $projectId, 'manual')`.

- [ ] **Step 1: Failing tests** — trang liệt kê hiện nhãn "Chưa gán" / "Đã gán" (tên công trình, link phiếu) / "Bỏ qua" và "Trả dư" khi `amount > debt_before_match`; assign tạo phiếu, nợ giảm, `match_source=manual`; assign lần hai → redirect với lỗi, vẫn 1 phiếu; ignore đặt `ignored_at`, restore xóa; employee bị 403 ở 3 route; xóa phiếu đã gán rồi assign sang công trình khác → nợ công trình cũ trở lại, công trình mới giảm.
- [ ] **Step 2:** FAIL. **Step 3:** Controller dùng `BankTransferEvent::with('project','payment')`; form gán có `<select>` công trình (tên khách – công trình). Chặn ignore khi đã gán.
- [ ] **Step 4:** pest + build — PASS. **Step 5:** Commit `feat: assign or ignore unmatched bank transfers`.

### Task 6: Trang trả nợ trên portal

**Files:** Create `app/Http/Controllers/Portal/PaymentController.php`, `resources/views/portal/payments/show.blade.php`, `resources/js/vietqr.js`; Modify `routes/web.php` (nhóm `portal` có middleware `portal`), `resources/views/portal/home.blade.php`, `vite.config.js`, `package.json` (`qrcode@^1.5`); Test `tests/Feature/PortalQrPaymentTest.php`

**Interfaces:** Routes `GET /m/projects/{project}/pay` → `portal.payments.show`; `GET /m/projects/{project}/pay/status` → `portal.payments.status` (query `since` int). Consumes `VietQr::payload`, `Project::paymentCode`, `StoreInfo::qrReady`. JSON: `{received: bool, amount: int|null, total_debt: int}`. View đặt payload vào `data-vietqr-payload` trên `<canvas>`; `resources/js/vietqr.js` vẽ mọi canvas có thuộc tính này (`@push('scripts') @vite('resources/js/vietqr.js')`).

- [ ] **Step 1: Failing tests** (đăng nhập portal bằng `withSession(['portal_customer_id' => $c->id])`; StoreInfo `bank_bin=970436`, `bank_account=0123456789`):
  - trang trả nợ công trình của mình 200, chứa `VLXD CT{id}`, `data-vietqr-payload="000201`, số tiền mặc định = nợ;
  - `?amount=700000` → payload chứa `5406700000`; `?amount=` > nợ hoặc < min → lỗi validate (redirect back);
  - nợ 500đ → `?amount=500` hợp lệ;
  - công trình khách khác → 404; chưa đăng nhập → redirect `portal.login`;
  - `qrReady()` false → 200 với "Liên hệ shop", không có `data-vietqr-payload`; trang chủ không có nút "Trả nợ bằng QR";
  - trang chủ có nút khi `total_debt > 0` và qrReady; không có khi nợ = 0;
  - status trước khi có phiếu → `received=false`; sau khi `match()` một giao dịch của công trình với `matched_at` sau `since` → `received=true`, `amount` đúng, `total_debt` mới.
- [ ] **Step 2:** FAIL. **Step 3:** Controller kiểm sở hữu; amount: int, min = min(1000, nợ), max = ceil(nợ); trang: số tiền + "Cập nhật mã" (GET), canvas QR, khối ngân hàng/STK/chủ TK/nội dung với nút sao chép (`navigator.clipboard`), Alpine poll 8 giây tới status (dừng khi received hoặc 15 phút) → hiện "Đã nhận {x} đ" + nợ mới + nút "Về trang chủ". `npm i qrcode@^1.5`.
- [ ] **Step 4:** pest + build — PASS.
- [ ] **Step 5: Trình duyệt 375px:** đăng nhập portal `0901234567`, mở trang trả nợ, thấy QR + sao chép; gửi webhook có chữ ký tới local (script trong scratchpad trên ổ D:) với `VLXD CT{id}` → trang đổi sang "Đã nhận"; kiểm nợ trang chủ giảm. Ghi số dư trước/sau.
- [ ] **Step 6:** Commit `feat: pay project debt by VietQR from the customer portal`.

### Task 7: Tài liệu + kiểm tra tổng

**Files:** Modify `docs/MOBILE_FIRST.md` (mục "Trả nợ bằng QR": chọn ngân hàng ở `/store-settings`, mã `VLXD CT{id}`, webhook SePay, gán/bỏ qua ở `/admin/bank-transfers`, dặn nhân viên không nhập tay khoản có mã).

- [ ] **Step 1:** Viết tài liệu. **Step 2:** `vendor/bin/pest`, `vendor/bin/phpstan analyse --memory-limit=1G`, `npm run build` — all sạch.
- [ ] **Step 3:** Commit `docs: describe QR debt payment and transfer matching`.
