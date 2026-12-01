# API Contract: Ứng dụng PHP ↔ Dịch vụ Python

Dịch vụ Python chạy mặc định tại `http://127.0.0.1:8000` (cấu hình qua biến môi trường `PYTHON_SERVICE_URL`), giao tiếp với PHP qua HTTP + JSON (`Content-Type: application/json; charset=utf-8`).

---

## 1. Kiểm tra trạng thái dịch vụ (`GET /health`)

Dùng để kiểm tra dịch vụ Python đã sẵn sàng trước khi PHP gửi yêu cầu hoặc khi khởi động hệ thống.

**Response `200 OK`:**
```json
{
  "status": "ok",
  "service": "textrank-summarizer",
  "model_version": "textrank-1.0"
}
```

---

## 2. Tóm tắt tài liệu và ghép đoạn nguồn (`POST /v1/summarize`)

Python tách văn bản thành các câu/đoạn (`segments`), chạy thuật toán **TextRank** để chọn `3–5` ý chính và gắn chỉ số đoạn nguồn tương ứng.

### Request Body
```json
{
  "request_id": "req-20261201-0001",
  "document_id": 1,
  "text": "Cuộc họp tổng kết dự án sẽ diễn ra vào sáng thứ Tư. Nhóm kỹ thuật cần hoàn thành kiểm thử tích hợp trước thứ Năm. Hạn nộp báo cáo cuối kỳ và mã nguồn là 17h00 thứ Sáu.",
  "max_items": 3
}
```

| Trường | Kiểu | Bắt buộc | Mô tả |
|---|---|---|---|
| `request_id` | `string` | Có | Mã định danh duy nhất cho mỗi lần gọi (idempotency & truy vết). |
| `document_id` | `integer` | Không | ID tài liệu phía PHP để đối chiếu log. |
| `text` | `string` | Có | Nội dung văn bản gốc (không rỗng, giới hạn tối đa `20000` ký tự). |
| `max_items` | `integer` | Không | Số ý muốn trích xuất (mặc định `5`, hợp lệ trong khoảng `3` đến `5`). |

### Response `200 OK`
```json
{
  "request_id": "req-20261201-0001",
  "model_version": "textrank-1.0",
  "segments": [
    {
      "segment_index": 0,
      "content": "Cuộc họp tổng kết dự án sẽ diễn ra vào sáng thứ Tư.",
      "start_offset": 0,
      "end_offset": 51
    },
    {
      "segment_index": 1,
      "content": "Nhóm kỹ thuật cần hoàn thành kiểm thử tích hợp trước thứ Năm.",
      "start_offset": 52,
      "end_offset": 113
    },
    {
      "segment_index": 2,
      "content": "Hạn nộp báo cáo cuối kỳ và mã nguồn là 17h00 thứ Sáu.",
      "start_offset": 114,
      "end_offset": 167
    }
  ],
  "items": [
    {
      "item_order": 1,
      "content": "Hạn nộp báo cáo cuối kỳ và mã nguồn là 17h00 thứ Sáu.",
      "segment_index": 2,
      "has_evidence": true,
      "confidence_score": 0.9124
    },
    {
      "item_order": 2,
      "content": "Nhóm kỹ thuật cần hoàn thành kiểm thử tích hợp trước thứ Năm.",
      "segment_index": 1,
      "has_evidence": true,
      "confidence_score": 0.7840
    },
    {
      "item_order": 3,
      "content": "Cuộc họp tổng kết dự án sẽ diễn ra vào sáng thứ Tư.",
      "segment_index": 0,
      "has_evidence": true,
      "confidence_score": 0.6512
    }
  ]
}
```

**Lưu ý nghiệp vụ:**
- Khi một ý không tìm được đoạn nguồn đạt ngưỡng tin cậy, Python trả về `"segment_index": null`, `"has_evidence": false` để giao diện PHP đánh dấu **ý chưa có căn cứ**.
- PHP lưu `segments` vào bảng `document_segments` và ánh xạ `segment_index` sang `document_segments.id` khi lưu `summary_items`.

---

## 3. Mã lỗi và xử lý ngoại lệ

Khi dữ liệu đầu vào thiếu hoặc sai định dạng, Python trả về HTTP `400` hoặc `422` kèm mã lỗi và tên trường liên quan:

```json
{
  "error_code": "MISSING_OR_INVALID_FIELD",
  "field": "text",
  "message": "Trường 'text' không được để trống."
}
```

| Tình huống | HTTP Status | Cách PHP xử lý |
|---|---|---|
| Thiếu/sai trường (`text`, `max_items`, `request_id`) | `400` / `422` | Hiển thị đúng tên trường cần sửa cho người dùng. |
| Dịch vụ Python lỗi nội bộ | `500` | Cập nhật `summaries.status = 'failed'`, lưu `error_message`, giữ nguyên tài liệu và cho phép thử lại. |
| Quá thời gian chờ (`PYTHON_TIMEOUT_SECONDS`) | Timeout | Cập nhật `summaries.status = 'failed'`, giữ nguyên `request_id` để bấm **Thử lại** không tạo bản ghi trùng. |

---

## 4. Lệnh thử nhanh từ PowerShell

Lưu JSON mẫu vào `data/sample/request_sample.json` rồi chạy:

```powershell
curl.exe -X POST -H "Content-Type: application/json" --data-binary "@data/sample/request_sample.json" http://127.0.0.1:8000/v1/summarize
```
