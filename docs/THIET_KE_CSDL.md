# Thiết kế Cơ sở dữ liệu (MySQL)

Tệp migration: [001_init_schema.sql](file:///d:/DoAn/Dung/MaNguonMo/database/migrations/001_init_schema.sql)

## 1. Sơ đồ quan hệ thực thể (ERD)

```mermaid
erDiagram
    documents ||--o{ document_segments : "chứa các đoạn"
    documents ||--o{ summaries : "có các bản tóm tắt"
    documents ||--o{ reference_points : "có ý chuẩn tham chiếu"
    documents ||--o{ evaluation_notes : "có ghi chú đánh giá"
    summaries ||--o{ summary_items : "gồm 3-5 ý"
    summaries ||--o{ summaries : "parent_summary_id"
    summaries ||--o{ evaluation_notes : "được đánh giá"
    document_segments ||--o{ summary_items : "làm bằng chứng"
    document_segments ||--o{ reference_points : "nguồn tham chiếu"
    summary_items ||--o{ evaluation_notes : "bị gắn lỗi"
```

## 2. Mô tả các bảng

| Bảng | Vai trò | Cột quan trọng |
|---|---|---|
| `documents` | Lưu tài liệu gốc, nguồn và quyền sử dụng. | `title`, `content`, `source_info`, `usage_rights`, `file_path` |
| `document_segments` | Tách văn bản thành từng câu/đoạn có vị trí ký tự để làm nổi khi bấm vào ý tóm tắt. | `document_id`, `segment_index`, `content`, `start_offset`, `end_offset` |
| `summaries` | Lưu mỗi lần tóm tắt (tự động, nháp, đã duyệt hoặc lỗi). | `request_id` (chống trùng khi retry), `origin` (`auto`/`edited`), `status` (`pending`/`draft`/`approved`/`failed`), `parent_summary_id` (so sánh cạnh nhau), `share_token` (chia sẻ ngoài) |
| `summary_items` | Lưu từng ý tóm tắt và liên kết tới đoạn nguồn. | `summary_id`, `segment_id`, `item_order`, `content`, `has_evidence`, `confidence_score`, `is_user_edited` |
| `reference_points` | Lưu ý chính và đoạn nguồn do hai người đọc thống nhất. | `document_id`, `segment_id`, `content`, `agreed_by` |
| `evaluation_notes` | Ghi nhận lỗi khi đánh giá bộ mẫu hoặc demo. | `summary_id`, `summary_item_id`, `issue_type` (`missing_point`, `ungrounded`, `wrong_source`), `note` |

## 3. Đáp ứng yêu cầu nghiệp vụ
- **Truy xuất nguồn sau hiệu đính:** `summary_items.segment_id` gắn trực tiếp vào `document_segments.id`, giữ nguyên liên kết kể cả khi người dùng sửa câu diễn đạt của `summary_items.content`.
- **Chống trùng lặp khi thử lại (Idempotency):** `summaries.request_id` có ràng buộc `UNIQUE`, giúp PHP thử lại khi Python timeout/lỗi mà không tạo bản ghi trùng.
- **So sánh bản tự động vs bản đã duyệt:** `summaries.parent_summary_id` nối bản đã duyệt với bản `auto` gốc để hiển thị cạnh nhau.
- **Chia sẻ độc lập:** `summaries.share_token` cho phép mở bản đã duyệt từ ngoài màn hình biên tập và đối chiếu từng ý với `document_segments`.
