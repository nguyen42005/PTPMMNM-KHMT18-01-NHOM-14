USE tom_tat_tai_lieu;

-- Nạp tài liệu mẫu demo (chỉ nạp nếu chưa có dữ liệu)
INSERT INTO documents (id, title, content, source_info, usage_rights)
SELECT 1,
       'Thông báo lịch tổng kết và hạn nộp đồ án FIT4111',
       'Bộ môn Khoa học máy tính thông báo kế hoạch nghiệm thu đồ án cuối kỳ cho các nhóm sinh viên. Trong tuần này, các nhóm cần rà soát lại toàn bộ mã nguồn trên GitHub và kiểm tra hướng dẫn cài đặt trong tệp README. Nhóm kỹ thuật cần hoàn thành kiểm thử tích hợp giữa ứng dụng PHP và dịch vụ Python trước ngày thứ Năm. Các nhóm cũng phải chuẩn bị sẵn một bộ dữ liệu mẫu để chạy thử trực tiếp trên lớp. Đặc biệt lưu ý, hạn nộp báo cáo cuối kỳ, bản phát hành release và mã nguồn là 17h00 thứ Sáu.',
       'Thông báo nội bộ môn học FIT4111',
       'Tài liệu mẫu giảng dạy - được phép dùng thử'
WHERE NOT EXISTS (SELECT 1 FROM documents WHERE id = 1);

INSERT INTO document_segments (id, document_id, segment_index, content, start_offset, end_offset)
SELECT 1, 1, 0, 'Bộ môn Khoa học máy tính thông báo kế hoạch nghiệm thu đồ án cuối kỳ cho các nhóm sinh viên.', 0, 91
WHERE NOT EXISTS (SELECT 1 FROM document_segments WHERE id = 1);

INSERT INTO document_segments (id, document_id, segment_index, content, start_offset, end_offset)
SELECT 2, 1, 1, 'Trong tuần này, các nhóm cần rà soát lại toàn bộ mã nguồn trên GitHub và kiểm tra hướng dẫn cài đặt trong tệp README.', 92, 207
WHERE NOT EXISTS (SELECT 1 FROM document_segments WHERE id = 2);

INSERT INTO document_segments (id, document_id, segment_index, content, start_offset, end_offset)
SELECT 3, 1, 2, 'Nhóm kỹ thuật cần hoàn thành kiểm thử tích hợp giữa ứng dụng PHP và dịch vụ Python trước ngày thứ Năm.', 208, 311
WHERE NOT EXISTS (SELECT 1 FROM document_segments WHERE id = 3);

INSERT INTO document_segments (id, document_id, segment_index, content, start_offset, end_offset)
SELECT 4, 1, 3, 'Các nhóm cũng phải chuẩn bị sẵn một bộ dữ liệu mẫu để chạy thử trực tiếp trên lớp.', 312, 396
WHERE NOT EXISTS (SELECT 1 FROM document_segments WHERE id = 4);

INSERT INTO document_segments (id, document_id, segment_index, content, start_offset, end_offset)
SELECT 5, 1, 4, 'Đặc biệt lưu ý, hạn nộp báo cáo cuối kỳ, bản phát hành release và mã nguồn là 17h00 thứ Sáu.', 397, 490
WHERE NOT EXISTS (SELECT 1 FROM document_segments WHERE id = 5);

-- Ý tham chiếu thống nhất bởi hai người đọc
INSERT INTO reference_points (id, document_id, segment_id, content, agreed_by)
SELECT 1, 1, 2, 'Rà soát mã nguồn trên GitHub và hướng dẫn cài đặt trong README.', 'Nguyễn Văn A & Trần Thị B'
WHERE NOT EXISTS (SELECT 1 FROM reference_points WHERE id = 1);

INSERT INTO reference_points (id, document_id, segment_id, content, agreed_by)
SELECT 2, 1, 3, 'Hoàn thành kiểm thử tích hợp PHP và Python trước thứ Năm.', 'Nguyễn Văn A & Trần Thị B'
WHERE NOT EXISTS (SELECT 1 FROM reference_points WHERE id = 2);

INSERT INTO reference_points (id, document_id, segment_id, content, agreed_by)
SELECT 3, 1, 5, 'Hạn nộp báo cáo cuối kỳ, bản release và mã nguồn là 17h00 thứ Sáu.', 'Nguyễn Văn A & Trần Thị B'
WHERE NOT EXISTS (SELECT 1 FROM reference_points WHERE id = 3);

-- Bản tóm tắt tự động mẫu (ví dụ minh họa có lỗi bỏ sót hạn nộp thứ Sáu)
INSERT INTO summaries (id, document_id, parent_summary_id, request_id, origin, status, model_version)
SELECT 1, 1, NULL, 'seed-auto-001', 'auto', 'draft', 'textrank-1.0'
WHERE NOT EXISTS (SELECT 1 FROM summaries WHERE id = 1);

INSERT INTO summary_items (id, summary_id, segment_id, item_order, content, has_evidence, confidence_score, is_user_edited)
SELECT 1, 1, 2, 1, 'Trong tuần này, các nhóm cần rà soát lại toàn bộ mã nguồn trên GitHub và kiểm tra hướng dẫn cài đặt trong tệp README.', 1, 0.9200, 0
WHERE NOT EXISTS (SELECT 1 FROM summary_items WHERE id = 1);

INSERT INTO summary_items (id, summary_id, segment_id, item_order, content, has_evidence, confidence_score, is_user_edited)
SELECT 2, 1, 3, 2, 'Nhóm kỹ thuật cần hoàn thành kiểm thử tích hợp giữa ứng dụng PHP và dịch vụ Python trước ngày thứ Năm.', 1, 0.8500, 0
WHERE NOT EXISTS (SELECT 1 FROM summary_items WHERE id = 2);

INSERT INTO summary_items (id, summary_id, segment_id, item_order, content, has_evidence, confidence_score, is_user_edited)
SELECT 3, 1, NULL, 3, 'Các nhóm cần chuẩn bị sẵn bộ dữ liệu mẫu trước buổi bảo vệ.', 0, 0.4100, 0
WHERE NOT EXISTS (SELECT 1 FROM summary_items WHERE id = 3);

-- Ghi nhận đánh giá mẫu trên bản tự động
INSERT INTO evaluation_notes (id, document_id, summary_id, summary_item_id, expected_segment_id, issue_type, note)
SELECT 1, 1, 1, NULL, 5, 'missing_point', 'Bỏ sót hạn nộp báo cáo và mã nguồn lúc 17h00 thứ Sáu ở đoạn cuối.'
WHERE NOT EXISTS (SELECT 1 FROM evaluation_notes WHERE id = 1);

-- Bản đã duyệt mẫu kèm share_token để kiểm tra luồng chia sẻ
INSERT INTO summaries (id, document_id, parent_summary_id, request_id, origin, status, model_version, share_token, approved_at)
SELECT 2, 1, 1, 'seed-approved-001', 'edited', 'approved', 'textrank-1.0', 'demo-share-fit4111', NOW()
WHERE NOT EXISTS (SELECT 1 FROM summaries WHERE id = 2);

INSERT INTO summary_items (id, summary_id, segment_id, item_order, content, has_evidence, confidence_score, is_user_edited)
SELECT 4, 2, 2, 1, 'Rà soát toàn bộ mã nguồn trên GitHub và tệp hướng dẫn README trong tuần này.', 1, 0.9200, 1
WHERE NOT EXISTS (SELECT 1 FROM summary_items WHERE id = 4);

INSERT INTO summary_items (id, summary_id, segment_id, item_order, content, has_evidence, confidence_score, is_user_edited)
SELECT 5, 2, 3, 2, 'Hoàn thành kiểm thử tích hợp giữa PHP và Python trước thứ Năm.', 1, 0.8500, 1
WHERE NOT EXISTS (SELECT 1 FROM summary_items WHERE id = 5);

INSERT INTO summary_items (id, summary_id, segment_id, item_order, content, has_evidence, confidence_score, is_user_edited)
SELECT 6, 2, 5, 3, 'Hạn nộp báo cáo cuối kỳ, release và mã nguồn là 17h00 thứ Sáu.', 1, 1.0000, 1
WHERE NOT EXISTS (SELECT 1 FROM summary_items WHERE id = 6);
