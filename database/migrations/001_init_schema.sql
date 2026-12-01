-- Migration 001: Khởi tạo cơ sở dữ liệu Công cụ tóm tắt tài liệu có dẫn nguồn
-- Hệ quản trị: MySQL 8.0+ (InnoDB, utf8mb4)

CREATE DATABASE IF NOT EXISTS tom_tat_tai_lieu
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE tom_tat_tai_lieu;

-- 1. Tài liệu gốc
CREATE TABLE IF NOT EXISTS documents (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    content LONGTEXT NOT NULL,
    source_info VARCHAR(500) NULL COMMENT 'Thông tin nguồn tài liệu (URL, tác giả, tên văn bản)',
    usage_rights VARCHAR(255) NOT NULL DEFAULT 'Nội bộ / Dùng thử' COMMENT 'Quyền sử dụng tài liệu',
    file_path VARCHAR(500) NULL COMMENT 'Đường dẫn tệp gốc nếu người dùng tải tệp lên',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Các đoạn/câu của tài liệu gốc để làm nổi và gắn liên kết nguồn
CREATE TABLE IF NOT EXISTS document_segments (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    document_id BIGINT UNSIGNED NOT NULL,
    segment_index INT UNSIGNED NOT NULL COMMENT 'Thứ tự đoạn/câu trong văn bản (bắt đầu từ 0 hoặc 1)',
    content TEXT NOT NULL,
    start_offset INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Vị trí ký tự bắt đầu trong documents.content',
    end_offset INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Vị trí ký tự kết thúc trong documents.content',
    CONSTRAINT fk_segments_document
        FOREIGN KEY (document_id) REFERENCES documents(id)
        ON DELETE CASCADE,
    UNIQUE KEY uk_document_segment_idx (document_id, segment_index)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Các lần tạo bản tóm tắt (tự động, nháp, đã duyệt, hoặc lỗi)
CREATE TABLE IF NOT EXISTS summaries (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    document_id BIGINT UNSIGNED NOT NULL,
    parent_summary_id BIGINT UNSIGNED NULL COMMENT 'Tham chiếu bản tự động gốc khi tạo bản hiệu đính/duyệt',
    request_id VARCHAR(64) NOT NULL COMMENT 'Mã yêu cầu duy nhất (idempotency key) tránh tạo trùng khi thử lại',
    origin ENUM('auto', 'edited') NOT NULL DEFAULT 'auto' COMMENT 'auto: Python tạo, edited: người dùng hiệu đính',
    status ENUM('pending', 'draft', 'approved', 'failed') NOT NULL DEFAULT 'pending',
    model_version VARCHAR(64) NULL COMMENT 'Phiên bản thuật toán/mô hình Python (vd: textrank-1.0)',
    error_message TEXT NULL COMMENT 'Thông báo lỗi nếu dịch vụ Python lỗi hoặc quá thời gian',
    share_token VARCHAR(64) NULL COMMENT 'Token chia sẻ bản đã duyệt ra ngoài màn hình biên tập',
    approved_at TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_summaries_document
        FOREIGN KEY (document_id) REFERENCES documents(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_summaries_parent
        FOREIGN KEY (parent_summary_id) REFERENCES summaries(id)
        ON DELETE SET NULL,
    UNIQUE KEY uk_summaries_request_id (request_id),
    UNIQUE KEY uk_summaries_share_token (share_token),
    INDEX idx_summaries_doc_status (document_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Từng ý tóm tắt trong một bản tóm tắt (3–5 ý)
CREATE TABLE IF NOT EXISTS summary_items (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    summary_id BIGINT UNSIGNED NOT NULL,
    segment_id BIGINT UNSIGNED NULL COMMENT 'Đoạn nguồn liên kết, NULL nếu ý chưa có căn cứ',
    item_order TINYINT UNSIGNED NOT NULL DEFAULT 1,
    content TEXT NOT NULL,
    has_evidence TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1: có đoạn nguồn căn cứ, 0: chưa có căn cứ',
    confidence_score DECIMAL(5,4) NULL COMMENT 'Điểm xếp hạng TextRank hoặc độ khớp bằng chứng',
    is_user_edited TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_items_summary
        FOREIGN KEY (summary_id) REFERENCES summaries(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_items_segment
        FOREIGN KEY (segment_id) REFERENCES document_segments(id)
        ON DELETE SET NULL,
    INDEX idx_items_summary_order (summary_id, item_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Ý chính tham chiếu do hai người đọc thống nhất (phục vụ đánh giá bộ mẫu)
CREATE TABLE IF NOT EXISTS reference_points (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    document_id BIGINT UNSIGNED NOT NULL,
    segment_id BIGINT UNSIGNED NULL,
    content TEXT NOT NULL,
    agreed_by VARCHAR(255) NULL COMMENT 'Tên hai người đọc đã thống nhất',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_ref_document
        FOREIGN KEY (document_id) REFERENCES documents(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_ref_segment
        FOREIGN KEY (segment_id) REFERENCES document_segments(id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Ghi nhận lỗi đánh giá (ý bỏ sót, ý thiếu căn cứ, sai nguồn)
CREATE TABLE IF NOT EXISTS evaluation_notes (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    document_id BIGINT UNSIGNED NOT NULL,
    summary_id BIGINT UNSIGNED NOT NULL,
    summary_item_id BIGINT UNSIGNED NULL COMMENT 'NULL nếu là lỗi bỏ sót ý',
    expected_segment_id BIGINT UNSIGNED NULL COMMENT 'Đoạn nguồn đúng nếu là bỏ sót hoặc sai nguồn',
    issue_type ENUM('missing_point', 'ungrounded', 'wrong_source') NOT NULL,
    note TEXT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_eval_document
        FOREIGN KEY (document_id) REFERENCES documents(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_eval_summary
        FOREIGN KEY (summary_id) REFERENCES summaries(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_eval_item
        FOREIGN KEY (summary_item_id) REFERENCES summary_items(id)
        ON DELETE SET NULL,
    CONSTRAINT fk_eval_expected_segment
        FOREIGN KEY (expected_segment_id) REFERENCES document_segments(id)
        ON DELETE SET NULL,
    INDEX idx_eval_summary_type (summary_id, issue_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
