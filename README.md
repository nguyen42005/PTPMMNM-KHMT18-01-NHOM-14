# Công cụ tóm tắt tài liệu có dẫn nguồn (FIT4111)

Ứng dụng web **PHP + MySQL (TiDB Cloud)** kết nối dịch vụ **Python (FastAPI + TextRank)** giúp tóm tắt tài liệu ngắn thành **3–5 ý chính** kèm liên kết trực tiếp tới đoạn văn bản nguồn, hỗ trợ hiệu đính, duyệt, so sánh và chia sẻ bản có nguồn.

## 1. Môi trường đã kiểm thử
- **Hệ điều hành:** Windows 11
- **Python:** 3.12.10 (`fastapi`, `uvicorn`, `pydantic`, `pytest`, `pymysql`)
- **PHP:** >= 8.1 (PDO MySQL, cURL, mbstring)
- **Cơ sở dữ liệu:** MySQL 8.0+ / TiDB Cloud Serverless (cổng 4000, TLS/SSL)

## 2. Cấu trúc thư mục
- `app-php/`: Ứng dụng web PHP (`public/`, `templates/`, `src/`, `tests/`, `composer.json`)
- `service-python/`: Dịch vụ Python FastAPI + TextRank (`app/`, `tests/`, `requirements.txt`)
- `database/`: Script tạo bảng (`migrations/001_init_schema.sql`) và dữ liệu mẫu (`seed/001_seed_sample.sql`)
- `data/sample/`: Dữ liệu mẫu (`demo_documents.json`, `request_sample.json`)
- `scripts/`: Script nạp DB (`seed_db.py`)
- `docs/`: [Phân tích nghiệp vụ](docs/PHAN_TICH_NGHIEP_VU.md), [Thiết kế CSDL](docs/THIET_KE_CSDL.md), [API Contract](docs/API_CONTRACT.md)

## 3. Cài đặt và chạy

### Bước 1: Tạo cấu hình môi trường
```powershell
Copy-Item .env.example .env
```
Chỉnh sửa `.env` với thông tin MySQL hoặc TiDB Cloud (`DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`, `DB_SSL`).

### Bước 2: Cài đặt thư viện Python và khởi tạo dữ liệu mẫu
```powershell
pip install -r service-python/requirements.txt pymysql
python scripts/seed_db.py
```

### Bước 3: Khởi động dịch vụ Python (cổng 8000)
```powershell
cd service-python
python -m uvicorn app.main:app --host 127.0.0.1 --port 8000
```
Kiểm tra dịch vụ sẵn sàng: mở `http://127.0.0.1:8000/health` (trả về `"status": "ok"`).

### Bước 4: Khởi động ứng dụng PHP (cổng 8080)
Mở terminal mới tại thư mục gốc dự án:
```powershell
php -S 127.0.0.1:8080 -t app-php/public
```
Truy cập web tại: `http://127.0.0.1:8080`.

## 4. Chạy kiểm thử

### Kiểm thử dịch vụ Python
```powershell
cd service-python
python -m pytest -v
```

### Kiểm thử API Python trực tiếp bằng PowerShell
```powershell
curl.exe -X POST -H "Content-Type: application/json" --data-binary "@data/sample/request_sample.json" http://127.0.0.1:8000/v1/summarize
```

### Kiểm thử luồng PHP → Python → MySQL (khi dịch vụ Python đang chạy)
```powershell
php app-php/tests/SummaryFlowTest.php
```

## 5. Dữ liệu, mô hình và giấy phép
- **Mã nguồn dự án:** Phát hành theo giấy phép [MIT License](LICENSE).
- **Thuật toán:** Tóm tắt trích xuất **TextRank** tự cài đặt bằng Python thuần (`service-python/app/textrank.py`), sử dụng FastAPI (MIT), Pydantic (MIT), Uvicorn (BSD-3-Clause).
- **Dữ liệu mẫu:** Lưu trong [demo_documents.json](data/sample/demo_documents.json), do nhóm biên soạn phục vụ kiểm thử học phần FIT4111, kèm ý chính tham chiếu thống nhất bởi hai người đọc.
- **Trường hợp hệ thống còn hạn chế:** Với văn bản quá ngắn hoặc các câu có ít từ khóa trùng lặp (ví dụ câu chứa thông tin hạn nộp nằm tách biệt ở cuối đoạn), TextRank thuần theo độ trùng từ có thể xếp hạng câu đó thấp hơn ngưỡng chọn (bỏ sót ý), cần người biên tập rà soát và bổ sung khi hiệu đính.

## 6. Ví dụ dùng lại (chia sẻ ngoài màn hình biên tập)
Sau khi nạp dữ liệu mẫu bằng `scripts/seed_db.py`, mở trực tiếp đường dẫn chia sẻ của bản đã duyệt:
- `http://127.0.0.1:8080/?page=share&token=demo-share-fit4111`
- Bấm nút **Kiểm tra đoạn nguồn** ở từng ý để đối chiếu và làm nổi đoạn văn bản gốc tương ứng.
- Hoặc xuất bản JSON qua: `http://127.0.0.1:8080/?action=export_json&id=2`.
