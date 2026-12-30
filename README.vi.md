<p align="center"><img src="docs/presentation/images/banner-vi.png" alt="HiTechCloud Lưu trữ & Sao lưu cho BILLmanager: Module xử lý BILLmanager 6 đặt Lưu trữ & Sao lưu của HiTechCloud theo biểu giá của bạn"></p>

# HiTechCloud Lưu trữ & Sao lưu cho BILLmanager

[English](README.md) · **Tiếng Việt**

Module xử lý `pmhitechcloudstorage` cho ISPsystem BILLmanager 6. Nhà cung cấp hosting dùng module để bán lại vStorage, Cloud Object Storage (S3), Enterprise File Storage, HA-NAS và Cloud Backup của HiTechCloud: khách đặt mua và trả tiền trên BILLmanager, module đặt dịch vụ trên tài khoản [my.hitechcloud.vn](https://my.hitechcloud.vn) của nhà cung cấp qua User API công khai và trả bằng số dư. Mã dùng chung là [hitechcloud-billmanager-core](https://github.com/hitechcloudvn/hitechcloud-billmanager-core), đã đóng gói trong zip phát hành.

**Showcase**: [tính năng, luồng xử lý, thành phần](docs/presentation/SHOWCASE.vi.md) · **Bài giới thiệu**: [PowerPoint](docs/presentation/hitechcloud-billmanager-storage-vi.pptx), [PDF](docs/presentation/hitechcloud-billmanager-storage-vi.pdf)

<p align="center"><img src="docs/presentation/images/features-vi.png" alt="Module xử lý làm được gì: Đặt đơn và trả tiền; Gắn biểu giá; Gia hạn đúng một lần mỗi kỳ; Đồng bộ trạng thái; Tạm ngưng minh bạch; Lỗi thành task"></p>

## Cách hoạt động

<p align="center"><img src="docs/presentation/images/flow-vi.png" alt="Đơn đã trả tiền → Tra biểu giá → Đặt và trả tiền → Kho lưu trữ sẵn sàng"></p>

## Cài đặt

1. Tải `hitechcloud-billmanager-storage-vX.Y.Z.zip` ở [Releases](https://github.com/hitechcloudvn/hitechcloud-billmanager-storage/releases), đối chiếu `SHA256SUMS`, giải nén trên máy BILLmanager và chạy `sh hitechcloud-billmanager-storage/install.sh` bằng root. Cần `php-cli` 8.1+ có `pdo_mysql`, `simplexml`, `dom` và `proc_open`; script chép `processing/pmhitechcloudstorage`, `etc/xml/billmgr_mod_pmhitechcloudstorage.xml` và `lib/hitechcloud-billmanager-storage/` vào `/usr/local/mgr5` rồi xoá cache XML của BILLmanager.
2. *Products → Product types → Add*: tên nội bộ **`hitechcloudstorage`** (nên dùng; không có trường bắt buộc), hoặc dùng loại chuẩn `storage`, `backupservice`, loại này có thể đòi trường riêng khi mở dịch vụ.
3. *Integration → Processing modules → Add → HiTechCloud Storage & Backup*. Điền cấu hình bên dưới; *Check connection* gọi `GET /details`.
4. Tạo biểu giá thuộc loại sản phẩm đó với module xử lý này, rồi gắn mỗi biểu giá với một sản phẩm HiTechCloud (mục sau).

## Cấu hình

| Cấu hình | Ý nghĩa |
|---|---|
| Environment | *Production* (`api.hitechcloud.vn`) hoặc *OTE sandbox* (`ote.hitechcloud.vn`: đọc tài khoản thật, mọi đặt mua/thanh toán chỉ mô phỏng). Nên bắt đầu bằng OTE. |
| API token | Token cá nhân `hbuat_…` tạo trên my.hitechcloud.vn (nên dùng; bắt buộc khi bật 2FA). BILLmanager lưu ở dạng mã hoá. |
| Email / Password | Chỉ khi không dùng token. Mỗi lần BILLmanager gọi là một tiến trình mới nên mật khẩu nghĩa là đăng nhập mỗi lần (bị giới hạn tần suất). |
| Pay from account credit | Trả hoá đơn HiTechCloud (đặt mua, gia hạn, nâng cấp) bằng số dư. Tắt: tự trả trên my.hitechcloud.vn rồi chạy lại thao tác. |
| Suspension | Khi User API không tạm ngưng được: báo lỗi kèm việc, hoặc chỉ đổi trạng thái trong BILLmanager. |
| Closing a service | Huỷ cuối kỳ đã trả (mặc định) hoặc chấm dứt ngay. |
| Hostname domain | Tuỳ chọn: dịch vụ không có tham số `domain` được đặt mua với tên `s<mã dịch vụ>.<tên miền này>`. |
| Product map | Mỗi dòng một biểu giá: `<mã biểu giá>=<mã sản phẩm HiTechCloud> [JSON tuỳ chọn]`, ví dụ `12=3028 {"3656":{"21223":1}}`. |

## Biểu giá → sản phẩm

Module lấy sản phẩm HiTechCloud của biểu giá từ tham số biểu giá `hitechcloud_product_id` / `hitechcloud_config` (form biểu giá của module), nếu không có thì từ *Product map*, rồi tới tên nội bộ của biểu giá nếu là số. Kỳ đặt mua quyết định chu kỳ (1, 3, 6, 12, 24, 36, 48 hoặc 60 tháng). Xem sản phẩm, chu kỳ và giá đã cộng markup:

```bash
HITECHCLOUD_TOKEN=hbuat_... /usr/local/mgr5/lib/hitechcloud-billmanager-storage/vendor/bin/hitechcloud-billmanager-catalog storage --markup=1.2 --rounding=1000
```

Mã tuỳ chọn cấu hình (hệ điều hành, vị trí…) lấy ở `GET /order/{product_id}` của User API.

## Ánh xạ lệnh

| Lệnh BILLmanager | HiTechCloud User API | Hoàn tất |
|---|---|---|
| `open` | `POST /order/{product}` + `POST /invoice/{id}/credit`; mã gốc lưu ở `hitechcloud_service_id`, chạy lại không đặt mua lần hai | `hitechcloudstorage.open` (hàm open của loại sản phẩm) |
| `prolong` | `POST /service/{id}/renew` + trả bằng số dư, mỗi ngày hết hạn một lần | `service.postprolong` |
| `suspend` / `resume` | **User API không có**: module báo lỗi và tạo việc, trừ khi đặt *Suspension* = "chỉ trong BILLmanager" (khi đó chỉ BILLmanager đổi trạng thái; dịch vụ gốc vẫn chạy và vẫn tính tiền) | `service.postsuspend` / `service.postresume` |
| `setparam` | đổi biểu giá → `POST /service/{id}/upgrade` (+ trả bằng số dư); bị từ chối → `service.changepricelist.rollback`. Thay đổi add-on không được chuyển lên | `service.postsetparam` |
| `close` | `POST /service/{id}/cancel` (cuối kỳ hoặc ngay) | `service.postclose` |
| `sync_item` | `GET /service/{id}` → tham số `hitechcloud_status`, `hitechcloud_next_due` | `service.saveparam` |
| `check_connection` / `tune_connection` | `GET /details` / danh sách chọn của form cấu hình | không có |

Lỗi được ghi vào thao tác đang chạy để BILLmanager tự chạy lại; lỗi cấu hình (và lỗi sau 10 lần) chuyển thao tác sang thủ công và tạo việc cho bộ phận phụ trách module.

## Giới hạn

1. **Chưa chạy trên BILLmanager thật** (phần mềm thương mại; bản thử phải cài trên máy chủ riêng, hiện không có máy). Làm theo tài liệu và ví dụ PHP của ISPsystem, đã kiểm bằng mô phỏng giao thức và trên OTE (bên dưới). Hãy thử trên BILLmanager của bạn với môi trường OTE trước.
2. Thao tác không hỗ trợ sẽ báo lỗi rõ ràng, không giả thành công; dịch vụ gốc tính tiền vào tài khoản HiTechCloud của bạn từ lúc tạo.
3. Chưa làm: nhập/đồng bộ biểu giá từ HiTechCloud, thống kê, đổi mật khẩu, đăng nhập bảng điều khiển.

## Đã kiểm thử

1. CI: chạy chính chương trình module như BILLmanager chạy, với BILLmanager mô phỏng (CSDL SQLite có các cột của BILLmanager, `mgrctl` giả) và User API giả có trạng thái: đặt mua + thanh toán + kích hoạt, chạy lại không đặt lần hai, tìm sản phẩm theo tham số/Product map/tên nội bộ, hoá đơn chưa trả rồi chạy lại, gia hạn mỗi kỳ một lần, tạm ngưng theo đúng nhóm, đổi biểu giá và hoàn tác, đồng bộ, đóng.
2. OTE: 27/12/2026, sản phẩm 1589 (vStorage 01), chu kỳ 1 tháng: `open`, `sync_item`, `prolong`, `close` chạy được với OTE API thật; `suspend`/`resume` bị từ chối đúng thiết kế (User API không có tạm ngưng) và tạo việc thủ công.

## Giấy phép

MIT

## Tài liệu dự án

[Giấy phép](LICENSE) · [Chính sách bảo mật](SECURITY.md) · [Đóng góp](CONTRIBUTING.md) · [Quy tắc ứng xử](CODE_OF_CONDUCT.md) · [Hỗ trợ](SUPPORT.md) · [Nhật ký thay đổi](CHANGELOG.vi.md)
