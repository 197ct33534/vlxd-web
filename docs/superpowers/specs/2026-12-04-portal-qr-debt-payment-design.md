# Trả nợ bằng mã QR trên portal khách, tự đối soát chuyển khoản

Ngày: 2026-12-04 · Trạng thái: chờ duyệt (đã qua reviewer đọc thử)

## Mục đích

Khách (thầu, thợ, chủ nhà) dùng portal `/m` trên điện thoại để xem công nợ theo công trình,
nhưng muốn trả thì phải tự gõ số tài khoản, số tiền, nội dung; shop thì phải dò sao kê để biết
khoản nào của ai rồi nhập phiếu thu bằng tay. Mục tiêu: khách bấm **"Trả nợ bằng QR"**, quét
bằng app ngân hàng là xong; tiền về đúng mã thì hệ thống **tự trừ nợ** (chủ shop đã chọn) và
màn hình khách báo "Đã nhận".

## Hiện trạng (đã có)

- `store_info`: `bank_name` (chữ tự do), `bank_account`, `bank_owner`. Sửa ở
  `/store-settings` (`StoreInfoController@edit/update`, view `store_settings/edit`).
  Có thêm view `admin/store_info/edit` cũng có 3 ô này.
- Webhook SePay `PayPersonalWebhookController` (`routes/api.php`): kiểm chữ ký HMAC, chỉ lưu
  giao dịch `transferType = in` vào `bank_transfer_events` (`provider_event_id` unique, `amount`,
  `payment_code` = mã SePay tách từ nội dung, `description`, `reference_code`, …). Chưa nối với
  công trình. Trang admin `/admin/bank-transfers` chỉ liệt kê.
- Phiếu thu: `Payment` (`project_id`, `payment_date`, `amount`, `note`, `payment_type`,
  `for_project`, `payment_method` ∈ {cash, bank_transfer}, `reference_code`, `proof_image`) +
  `PaymentAllocationService::allocate($payment, ?int $invoiceId)` (xóa phân bổ cũ, trừ FIFO,
  gọi `ProjectDebtService::recalculate` → `total_debt = max(0, invoice − paid)`).
  Mẫu tạo phiếu: `InvoiceController@storePayment`.
- Portal: trang chủ `portal/home` liệt kê công trình của khách với "Còn nợ"; session
  `portal_customer_id`; middleware `portal`. Trang chi tiết đơn đã có mẫu poll JSON 8 giây.
- Bảo mật portal: khách chỉ xem công trình có `customer_id = portal_customer_id`.

## Mục tiêu

1. Mỗi công trình có **mã chuyển khoản cố định**: `VLXD CT{project_id}` (ví dụ `VLXD CT12`).
2. Trên `/m`, mỗi công trình còn nợ > 0 có nút **"Trả nợ bằng QR"** → trang trả nợ:
   số tiền (mặc định = nợ hiện tại, sửa được), mã VietQR, thông tin tài khoản shop, nội dung
   chuyển khoản + nút sao chép (số tài khoản, nội dung), trạng thái "Đang chờ tiền về…".
3. Mã QR là **VietQR (chuẩn EMVCo/NAPAS) tạo trên server**, vẽ ở trình duyệt bằng thư viện npm
   `qrcode` (bundle qua Vite). Không gọi dịch vụ ngoài.
4. Webhook nhận tiền vào → **đối soát ngay trong cùng request**: tìm mã → tạo `Payment`
   (`payment_method = bank_transfer`, `reference_code` = mã tham chiếu ngân hàng, `note` =
   "Chuyển khoản tự động – {nội dung}") → `allocate($payment, null)` (FIFO) → đánh dấu giao dịch đã
   khớp. Idempotent: một giao dịch tạo tối đa một phiếu (SePay gửi lại không trừ hai lần).
5. Trang trả nợ **poll** (8 giây) một endpoint JSON; khi có phiếu chuyển khoản mới của công trình
   kể từ lúc mở trang → hiện "Đã nhận {số tiền} đ", nợ mới, nút về trang chủ.
6. Giao dịch **không khớp mã** hiện ở `/admin/bank-transfers` với trạng thái "Chưa gán" và thao
   tác **"Gán vào công trình"** (chọn công trình) → dùng chung đường đối soát ở mục 4. Giao dịch
   đã khớp hiện công trình + link phiếu.
7. Thông tin cửa hàng có ô chọn **Ngân hàng** (danh sách cố định, lưu mã BIN vào cột mới
   `store_info.bank_bin`). Thiếu `bank_bin` hoặc `bank_account` → portal không hiện nút QR
   (thay bằng dòng "Liên hệ shop để thanh toán").

## Không làm

- Không thay đổi luồng thu tiền mặt / phiếu thu tay hiện có.
- Không làm thông báo đẩy, Zalo, email (tính năng sau).
- Không thanh toán theo hóa đơn cụ thể từ portal (chỉ theo công trình, FIFO).
- Không lưu/hiện số tài khoản của khách.

## Chống mục tiêu

- Trừ nợ hai lần cho một giao dịch (webhook gửi lại, hai request song song).
- Gán nhầm tiền sang công trình của khách khác do nhận diện mã lỏng (ví dụ `CT1` khớp `CT12`).
- Khách thấy hoặc thao tác được công trình không phải của mình.
- Mã QR sai (app ngân hàng báo lỗi hoặc điền sai số tài khoản/số tiền).
- Webhook lỗi 500 làm SePay gửi lại mãi; lỗi đối soát không được làm mất giao dịch đã lưu.

## Các hướng đã cân nhắc

- **A. Tự tạo VietQR trên server + vẽ QR ở trình duyệt** — **được chọn**. Không phụ thuộc
  dịch vụ ngoài, test chính xác được chuỗi và CRC; phải thêm ô chọn ngân hàng (BIN).
- **B. Ảnh QR của SePay (`qr.sepay.vn`)**. Nhanh nhất nhưng phụ thuộc dịch vụ ngoài lúc khách
  cần trả tiền, gửi số tài khoản/số tiền/mã sang bên thứ ba mỗi lần mở, test chỉ kiểm được link.
- **Chờ shop duyệt trước khi trừ nợ** — loại: chủ shop chọn tự trừ nợ; webhook có chữ ký nên
  không giả mạo được, shop vẫn xóa được phiếu nếu nhầm.

## Cách làm (đã quyết)

**Dữ liệu**
- Migration: `store_info.bank_bin` (string 6, nullable).
- Migration: `bank_transfer_events` thêm `project_id` (FK nullable, nullOnDelete),
  `payment_id` (FK nullable, **unique**, nullOnDelete), `matched_at` (timestamp nullable),
  `match_source` (string: `auto` | `manual`, nullable), `ignored_at` (timestamp nullable).
- `config/vietqr_banks.php`: danh sách ngân hàng `[bin => ['short' => 'VCB', 'name' => 'Vietcombank']]`
  cho các ngân hàng phổ biến (Vietcombank 970436, BIDV 970418, VietinBank 970415, Agribank 970405,
  Techcombank 970407, MB 970422, ACB 970416, VPBank 970432, TPBank 970423, Sacombank 970403,
  VIB 970441, SHB 970443, HDBank 970437, OCB 970448, MSB 970426, SeABank 970440,
  Eximbank 970431, LPBank 970449). Người làm đối chiếu lại BIN với danh sách NAPAS trước khi dùng.

**Mã chuyển khoản**
- `Project::paymentCode(): string` → `"VLXD CT{$this->id}"`.
- Nhận diện (một chỗ, ví dụ `App\Services\TransferCodeParser::projectId(?string $paymentCode, ?string $description): ?int`):
  ưu tiên `payment_code`, rồi `description`; chuẩn hóa (bỏ dấu cách/gạch, viết hoa) rồi khớp
  `VLXDCT(\d+)` với **ranh giới sau số** (`(?!\d)`), để `VLXDCT1` không khớp `VLXDCT12…`.
  Trả về id chỉ khi công trình tồn tại.

**VietQR**
- `App\Support\VietQr::payload(string $bin, string $account, ?int $amount, string $addInfo): string`:
  chuỗi EMVCo: `00`=`01`; `01`=`12` (có số tiền) hoặc `11`; `38` = {`00`=`A000000727`,
  `01`={`00`=BIN, `01`=số tài khoản}, `02`=`QRIBFTTA`}; `53`=`704`; `54`=số tiền (nếu có);
  `58`=`VN`; `62`={`08`=nội dung}; `63`=CRC16-CCITT-FALSE (poly 0x1021, init 0xFFFF) tính trên
  toàn chuỗi kể cả `6304`, in 4 ký tự hex viết hoa.
- Nội dung chuyển khoản chỉ gồm chữ không dấu/số/dấu cách (an toàn cho mọi ngân hàng).

**Portal**
- `GET /m/projects/{project}/pay?amount=` → `portal.payments.show`: kiểm công trình thuộc khách
  (không thì 404). `amount` mặc định = `total_debt` làm tròn đồng; hợp lệ 1.000 – 999.999.999.999;
  ô số tiền + nút "Cập nhật mã" submit GET lại (mã QR luôn tạo trên server).
  Truyền `payload` cho view; view vẽ QR bằng `qrcode` vào `<canvas>`.
- `GET /m/projects/{project}/pay/status?since={unix}` → JSON
  `{ received: bool, amount: int|null, total_debt: int }`: có `Payment` chuyển khoản tự động của
  công trình tạo sau `since` → `received = true`, tổng số tiền các phiếu đó.
- Trang dùng `layouts.mobile-customer`, poll 8 giây, dừng khi `received` hoặc sau 15 phút.
- `portal/home`: thêm nút "Trả nợ bằng QR" khi `total_debt > 0` và shop đã cấu hình ngân hàng.

**Đối soát**
- `App\Services\BankTransferMatcher::match(int $eventId, ?int $projectId = null, string $source = 'auto'): ?Payment`:
  trong `DB::transaction`, `lockForUpdate` dòng giao dịch; đã có `payment_id` → trả phiếu cũ
  (idempotent). `$projectId` null → dùng `TransferCodeParser`; không ra công trình → trả null.
  Tạo `Payment` (`payment_date` = `transaction_at`, `payment_type` như `storePayment`,
  `for_project = 'project'`), `allocate($payment, null)`, cập nhật giao dịch
  (`project_id`, `payment_id`, `matched_at`, `match_source`).
- Webhook: sau `insertOrIgnore`, lấy id giao dịch theo `provider_event_id` và gọi `match()`.
  Lỗi đối soát → `report()` và vẫn trả 204 (giao dịch đã lưu, admin gán tay sau).
- Admin: `POST /admin/bank-transfers/{event}/assign` (`project_id` required) →
  `match($event, $projectId, 'manual')`; từ chối nếu giao dịch đã khớp.

**Cấu hình cửa hàng**
- Form `/store-settings`: thêm `<select name="bank_bin">` từ `config('vietqr_banks')`;
  validate `nullable|in:` các BIN trong config. Giữ ô `bank_name` (hiển thị) — khi chọn ngân hàng
  mà `bank_name` trống thì điền tên từ config. Nếu `admin/store_info/edit` còn được route tới thì
  thêm ô chọn y hệt.

**Trường hợp biên (quyết định của Claude sau khi reviewer hỏi)**
- *Mã SePay không khớp:* `payment_code` có giá trị nhưng không ra `VLXD CT…` → thử tiếp
  `description`. Không cần cấu hình tiền tố ở dashboard SePay.
- *Đúng tài khoản:* khi cả `account_number` của giao dịch và `store_info.bank_account` đều có,
  chỉ tự khớp nếu hai số trùng nhau (so sau khi bỏ khoảng trắng); không trùng → để "Chưa gán".
- *Trùng với phiếu nhập tay:* trước khi tạo phiếu, nếu giao dịch có `reference_code` và đã có
  `Payment` cùng công trình với `reference_code` đó → gắn giao dịch vào phiếu sẵn có, không tạo phiếu
  mới. Giao dịch đã lưu **trước khi** tính năng chạy không tự khớp lại (không backfill); admin gán
  tay nếu cần. Ghi chú vận hành: báo nhân viên không nhập tay các khoản chuyển khoản có mã `VLXD CT`.
- *Tiền không phải trả nợ:* thêm trạng thái **bỏ qua** — cột `ignored_at` (timestamp nullable) +
  nút "Bỏ qua" ở trang admin; giao dịch bỏ qua không hiện trong nhóm "Chưa gán" và có thể "Khôi phục".
- *Xóa phiếu tự động bị nhầm:* khi một `Payment` bị xóa, giao dịch đang trỏ tới nó được trả về
  "Chưa gán" (xóa `project_id`, `payment_id`, `matched_at`, `match_source`) — làm bằng model event
  `Payment::deleting`, để gán lại đúng công trình. Điều kiện "đã khớp" = `payment_id` khác null.
  Sửa số tiền phiếu tự động qua `updatePayment` vẫn được phép (coi là chỉnh tay), không đồng bộ ngược.
- *Trả dư:* portal giới hạn số tiền tối đa = nợ hiện tại. Nếu khách tự sửa số tiền trong app ngân
  hàng và chuyển dư, phiếu vẫn ghi đủ số tiền đã nhận; `ProjectDebtService` đã tính
  `total_debt = max(0, invoice − paid)` nên phần dư nằm trong `total_paid` và tự trừ vào hóa đơn sau
  (tín dụng ngầm, như phiếu tay hiện nay). Trang admin đánh dấu "Trả dư" khi số tiền > nợ lúc khớp.

## Kiểm tra (định nghĩa xong)

- Unit: `VietQr::payload` — cấu trúc từng trường, độ dài TLV, CRC (vector chuẩn `"123456789"` →
  `29B1`), có/không số tiền; `TransferCodeParser` — `VLXD CT12`, `vlxdct12`, `VLXD-CT12 thanh toan`,
  `CT1` không khớp `CT12`, công trình không tồn tại → null.
- Feature: webhook có chữ ký với nội dung đúng mã → 1 phiếu, nợ giảm, phân bổ FIFO; gửi lại cùng
  giao dịch → vẫn 1 phiếu; mã sai → giao dịch "Chưa gán", không phiếu; admin gán tay → phiếu tạo,
  gán lần hai bị từ chối; sai số tài khoản shop → không tự khớp; đã có phiếu tay cùng
  `reference_code` → không tạo phiếu mới; xóa phiếu tự động → giao dịch về "Chưa gán"; bỏ qua /
  khôi phục giao dịch.
- Feature portal: khách xem trang trả nợ công trình của mình 200 (có payload, mã `VLXD CT{id}`);
  công trình của khách khác 404; chưa cấu hình ngân hàng → không có nút/QR; status endpoint trả
  `received` đúng trước và sau khi có phiếu.
- Trình duyệt 375px: trang trả nợ hiển thị QR, sao chép được, poll đổi sang "Đã nhận" khi giả lập
  webhook (gửi request có chữ ký tới local).
- Toàn bộ test, phpstan, build sạch.

## Để người làm tự quyết

- Bố cục chi tiết trang trả nợ (theo phong cách portal hiện có), chữ trên nút.
- Cách hiển thị trạng thái khớp ở trang admin.
- Tên migration/route cụ thể theo quy ước dự án.
