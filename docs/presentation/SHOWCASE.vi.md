<p align="center"><img src="images/banner-vi.png" alt="HiTechCloud Lưu trữ & Sao lưu cho BILLmanager"></p>

# Showcase: HiTechCloud Lưu trữ & Sao lưu cho BILLmanager

[English](SHOWCASE.md) · **Tiếng Việt** · [Về README](../../README.vi.md)

Module xử lý BILLmanager 6 đặt Lưu trữ & Sao lưu của HiTechCloud theo biểu giá của bạn.

Tải về: [PowerPoint](hitechcloud-billmanager-storage-vi.pptx) · [PDF](hitechcloud-billmanager-storage-vi.pdf)

## Lưu trữ đối tượng và sao lưu theo giá của bạn

| Trước đây | Với dự án này |
| --- | --- |
| Gói lưu trữ tạo bằng tay, khoá S3 gửi khách qua email | open tự đặt đơn và trả bằng số dư của bạn |
| Thanh toán lỗi dễ thành đặt trùng đơn | Chạy lại chỉ trả hoá đơn còn mở, không đặt lần hai |
| Thao tác lỗi chỉ được biết khi khách phàn nàn | Lỗi được ghi vào thao tác; sau 10 lần thử thì mở task |

## Module xử lý làm được gì

<img src="images/features-vi.png" alt="Đặt đơn và trả tiền; Gắn biểu giá; Gia hạn đúng một lần mỗi kỳ; Đồng bộ trạng thái; Tạm ngưng minh bạch; Lỗi thành task">

## Từ hoá đơn đã trả đến kho lưu trữ dùng được

<img src="images/flow-vi.png" alt="Đơn đã trả tiền → Tra biểu giá → Đặt và trả tiền → Kho lưu trữ sẵn sàng">

## install.sh chép những gì

| Thành phần | Nhiệm vụ |
| --- | --- |
| processing/pmhitechcloudstorage | Tệp chạy mà BILLmanager gọi cho từng lệnh |
| etc/xml/ | billmgr_mod_pmhitechcloudstorage.xml: mô tả module, form cấu hình, form biểu giá |
| lib/ + vendor/ | hitechcloud-billmanager-core và SDK PHP HiTechCloud |
| install.sh, uninstall.sh | Chép vào /usr/local/mgr5 và xoá cache XML, hoặc gỡ ra |
| Loại sản phẩm | hitechcloudstorage (nên dùng), hoặc loại chuẩn storage, backupservice |

## Cài lên BILLmanager 6

1. Đối chiếu SHA256SUMS, giải nén, chạy install.sh bằng root
2. Thêm loại sản phẩm hitechcloudstorage
3. Thêm module xử lý, chọn OTE và kiểm tra kết nối
4. Tạo biểu giá và gắn mỗi biểu giá với một sản phẩm HiTechCloud

```bash
unzip hitechcloud-billmanager-storage-vX.Y.Z.zip
sh hitechcloud-billmanager-storage/install.sh

# list products, cycles and marked-up prices
export HITECHCLOUD_TOKEN=hbuat_...
cd /usr/local/mgr5/lib/hitechcloud-billmanager-storage
vendor/bin/hitechcloud-billmanager-catalog \
  storage --markup=1.2 --rounding=1000
```

## Cần kiểm tra trước khi bán

- **Chưa chạy trên BILLmanager thật.** Đã kiểm bằng mô phỏng BILLmanager và sandbox OTE. Hãy thử trên bản cài của bạn với OTE trước
- **Yêu cầu.** BILLmanager 6, php-cli 8.1+ có pdo_mysql, simplexml, dom, proc_open; token và số dư HiTechCloud
- **Chưa làm.** Nhập biểu giá, thống kê, đổi mật khẩu, đăng nhập control panel; thay đổi addon không được chuyển tiếp
- **API không có tạm ngưng.** Dịch vụ HiTechCloud vẫn chạy và vẫn tính tiền cho bạn, kể cả khi BILLmanager báo đã tạm ngưng

## Xem trước bài giới thiệu

[<img src="images/deck-vi.png" alt="Xem trước bài giới thiệu">](hitechcloud-billmanager-storage-vi.pdf)
