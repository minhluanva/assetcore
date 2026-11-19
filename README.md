# AssetCore

Hệ thống quản lý tài sản & thiết bị IT nội bộ — theo dõi tài sản, kho vận, quy trình phê duyệt, bàn giao thiết bị và báo cáo, xây dựng trên Laravel 11 + Filament 3.

## Tính năng chính

- **Quản lý tài sản & thiết bị**: tài sản (Asset), thiết bị (Device), phần cứng (Hardware), phần mềm/license (Software, LicenseType), phụ kiện (Peripheral), model sản phẩm, thương hiệu, màu sắc, vòng đời tài sản (Lifecycle).
- **Quản lý nhân sự & phân bổ**: hồ sơ nhân viên (Employee), phòng ban/dự án (Division, Project, DepartmentProject), gán tài sản cho nhân viên (Assignment) kèm trạng thái theo dõi.
- **Kho vận**: nhập kho (WarehouseInbound), xuất kho (WarehouseOutbound), gợi ý nhập bổ sung (Restock Suggestion), lô nhập/điều chỉnh kho (RestockBatch, RestockOrder, RestockOrderAdjustment).
- **Quy trình phê duyệt nhiều bước**: ApprovalFlow / ApprovalStep / ApprovalRequest / ApprovalLog cho các yêu cầu tài sản (AssetRequest) và yêu cầu vật tư (SupplyRequest).
- **Bàn giao thiết bị (Handover)**: tạo biên bản bàn giao, xuất PDF, lưu log kế toán bàn giao (HandoverAccountingLog), có xem trước và tải PDF qua link riêng.
- **Báo cáo & xuất dữ liệu**: xuất báo cáo phân bổ, báo cáo tài sản, báo cáo nhân viên ra Excel/PDF (Laravel Excel, DomPDF).
- **Hỗ trợ (Support Ticket)**: quản lý yêu cầu hỗ trợ nội bộ.
- **Xác thực doanh nghiệp**: đăng nhập qua LDAP (LdapAuthService) và Microsoft Azure AD (Laravel Socialite).
- **Phân quyền theo vai trò**: quản lý vai trò/quyền hạn qua Filament Shield (dựa trên Spatie Permission).
- **Đa ngôn ngữ**: hỗ trợ sẵn Tiếng Việt, Tiếng Anh, Tiếng Nhật.

## Công nghệ sử dụng

| Thành phần | Công nghệ |
|---|---|
| Backend | PHP 8.2+, Laravel 11 |
| Admin panel | Filament 3 (Forms, Actions, Infolists, Notifications) |
| Giao diện động | Livewire 3 + Volt |
| Phân quyền | Filament Shield (Spatie Permission) |
| Xuất dữ liệu | Laravel Excel (maatwebsite/excel), Laravel DomPDF |
| Xác thực ngoài | Laravel Socialite (Microsoft Azure AD), LDAP |
| Frontend build | Vite, TailwindCSS |
| Kiểm thử | Pest |

## Yêu cầu hệ thống

- PHP >= 8.2
- Composer 2.x
- Node.js + npm/pnpm (build asset frontend)
- MySQL (hoặc tương thích MySQL)
- Extension PHP cần thiết cho Laravel 11 tiêu chuẩn (mbstring, openssl, pdo, tokenizer, xml, ctype, json, bcmath, fileinfo)

## Cài đặt

```bash
# 1. Clone project
git clone <repository-url>
cd assetcore

# 2. Cài dependency PHP
composer install

# 3. Cài dependency frontend
npm install

# 4. Tạo file cấu hình môi trường
cp .env.example .env
php artisan key:generate

# 5. Cấu hình kết nối database trong .env
#    DB_DATABASE, DB_USERNAME, DB_PASSWORD

# 6. Chạy migration
php artisan migrate

# 7. (Tùy chọn) Seed dữ liệu mẫu
php artisan db:seed

# 8. Build frontend
npm run build

# 9. Chạy server
php artisan serve
```

Sau khi cài đặt, truy cập trang quản trị tại `/admin`.

> **Lưu ý bảo mật**: trước khi triển khai production, đặt `APP_DEBUG=false` và `APP_ENV=production` trong `.env`.

## Cấu trúc thư mục đáng chú ý

```
app/
├── Filament/          # Resource & Page cho admin panel (mỗi entity 1 resource)
│   ├── App/            # Panel dành cho người dùng nội bộ (nhân viên)
│   └── Resources/       # Panel quản trị (admin)
├── Livewire/           # Component Livewire (VD: trang xem lại restock)
├── Models/             # Eloquent model
├── Policies/           # Phân quyền chi tiết theo model
├── Services/           # Business logic (ApprovalService, HandoverService, WarehouseService...)
├── Http/Controllers/   # Controller cho export & xác thực Socialite
└── Console/Commands/   # Lệnh artisan tùy chỉnh (kiểm tra vòng đời tài sản, cập nhật tài sản retired)

database/
├── migrations/         # Migration
├── schema/              # Schema dump
└── seeders/             # Seeder dữ liệu mẫu

routes/web.php          # Route ứng dụng, export, xác thực Socialite
```

## Chạy kiểm thử

```bash
php artisan test
```

## Giấy phép

Proprietary — mọi quyền được bảo lưu. Vui lòng liên hệ tác giả để biết điều khoản sử dụng/phân phối.
