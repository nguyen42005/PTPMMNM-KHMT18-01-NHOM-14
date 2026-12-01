from fastapi.testclient import TestClient

from app.main import app

client = TestClient(app)


def test_health():
    res = client.get("/health")
    assert res.status_code == 200
    data = res.json()
    assert data["status"] == "ok"
    assert data["model_version"] == "textrank-2.0"


def test_summarize_with_citations_and_offsets():
    text = (
        "Nhóm phát triển bắt đầu rà soát yêu cầu từ đầu tuần. "
        "Các thành viên thống nhất dùng PHP và Python cho hệ thống. "
        "CSDL MySQL lưu trữ tài liệu và các đoạn nguồn liên kết. "
        "Giao diện hỗ trợ mở đoạn gốc khi bấm vào từng ý tóm tắt. "
        "Hạn nộp báo cáo cuối kỳ và mã nguồn là 17h00 thứ Sáu."
    )
    res = client.post(
        "/v1/summarize",
        json={
            "request_id": "test-req-001",
            "document_id": 1,
            "text": text,
            "max_items": 4,
        },
    )
    assert res.status_code == 200
    data = res.json()
    assert data["request_id"] == "test-req-001"
    assert len(data["segments"]) == 5
    assert len(data["items"]) == 4

    for seg in data["segments"]:
        assert text[seg["start_offset"] : seg["end_offset"]] == seg["content"]

    for item in data["items"]:
        assert item["has_evidence"] is True
        assert 0 <= item["segment_index"] < len(data["segments"])
        assert 0.0 <= item["confidence_score"] <= 1.0


def test_validation_error_returns_field_and_code():
    res = client.post(
        "/v1/summarize",
        json={"request_id": "test-req-002", "text": "   ", "max_items": 3},
    )
    assert res.status_code == 422
    data = res.json()
    assert data["error_code"] == "MISSING_OR_INVALID_FIELD"
    assert data["field"] == "text"


def test_section_numbers_are_not_split_into_fragments():
    text = (
        "CHƯƠNG 1.\n"
        "1.1.2 Tổng quan hệ thống quản lý đào tạo.\n"
        "1.4.3 Thuật toán xếp hạng được triển khai bằng Java hướng đối tượng.\n"
        "Báo cáo phân tích cách chuyển đổi yêu cầu thành mô hình kỹ thuật cụ thể.\n"
        "Hạn nộp báo cáo cuối kỳ là 17h00 thứ Sáu."
    )
    res = client.post(
        "/v1/summarize",
        json={"request_id": "test-req-003", "text": text, "max_items": 3},
    )
    assert res.status_code == 200
    data = res.json()
    seg_contents = [s["content"] for s in data["segments"]]
    assert "1." not in seg_contents
    assert "2." not in seg_contents
    for seg in data["segments"]:
        assert text[seg["start_offset"] : seg["end_offset"]] == seg["content"]
    for item in data["items"]:
        assert len(item["content"].split()) >= 5


def test_bullet_list_is_grouped_into_single_point():
    text = (
        "Ngày 25/11/2026, nhóm phát triển tổ chức cuộc họp đánh giá tiến độ dự án.\n\n"
        "Cuộc họp thống nhất các nhiệm vụ sau:\n"
        "- Nguyễn Văn A chịu trách nhiệm sửa lỗi đặt lịch trước ngày 03/12/2026.\n"
        "- Trần Văn B phụ trách kiểm tra bảo mật tài khoản trước ngày 05/12/2026.\n"
        "- Lê Thị C hoàn thiện tài liệu hướng dẫn sử dụng trước ngày 07/12/2026.\n"
        "- Phạm Văn D tổng hợp kết quả kiểm thử và lập báo cáo dự án.\n\n"
        "Thời hạn cuối cùng để Phạm Văn D gửi báo cáo tổng kết dự án là 16 giờ 30 ngày 10/12/2026."
    )
    res = client.post(
        "/v1/summarize",
        json={"request_id": "test-req-004", "text": text, "max_items": 3},
    )
    assert res.status_code == 200
    data = res.json()
    for seg in data["segments"]:
        assert text[seg["start_offset"] : seg["end_offset"]] == seg["content"]

    combined_items = "\n".join(it["content"] for it in data["items"])
    assert "Nguyễn Văn A" in combined_items
    assert "Trần Văn B" in combined_items
    assert "Lê Thị C" in combined_items
    assert "Phạm Văn D" in combined_items


def test_graduation_notice_filters_title_duplicates_and_outdated_deadline():
    text = (
        "THÔNG BÁO VỀ VIỆC NỘP HỒ SƠ XÉT TỐT NGHIỆP\n"
        "Phòng Đào tạo thông báo đến sinh viên khóa CNTT17 về việc chuẩn bị hồ sơ xét tốt nghiệp năm 2026.\n"
        "Theo thông báo ban đầu được ban hành ngày 20/11/2026, sinh viên phải hoàn thiện hồ sơ và nộp tại phòng A201 trước ngày 10/12/2026.\n"
        "Hồ sơ bao gồm đơn xin xét tốt nghiệp, bản sao căn cước công dân và các giấy tờ liên quan đến điều kiện tốt nghiệp.\n"
        "Ngày 27/11/2026, do điều chỉnh kế hoạch tiếp nhận hồ sơ, Phòng Đào tạo đã ban hành thông báo đính chính.\n"
        "Theo đó, thời hạn nộp hồ sơ được gia hạn đến ngày 15/12/2026.\n"
        "Sinh viên vẫn nộp hồ sơ tại phòng A201 theo hướng dẫn cũ.\n"
        "Ngoài ra, sinh viên cần kiểm tra tình trạng hoàn thành học phí và các học phần bắt buộc trước khi nộp hồ sơ.\n"
        "Những trường hợp còn thiếu điểm học phần cần liên hệ bộ phận quản lý đào tạo để được xác nhận.\n"
        "Thông tin chính thức được xác nhận lại: hạn cuối nộp hồ sơ là 16 giờ 00 ngày 15/12/2026.\n"
        "Mốc ngày 10/12/2026 trong thông báo ban đầu đã hết hiệu lực và không còn được áp dụng.\n"
        "Sinh viên nộp hồ sơ sau thời điểm quy định sẽ được chuyển sang đợt xét tốt nghiệp tiếp theo dự kiến tổ chức vào tháng 3/2027."
    )
    res = client.post(
        "/v1/summarize",
        json={"request_id": "test-req-005", "text": text, "max_items": 5},
    )
    assert res.status_code == 200
    items = res.json()["items"]
    assert len(items) == 5
    contents = [it["content"] for it in items]

    # Không lấy tiêu đề làm luận điểm
    assert "THÔNG BÁO VỀ VIỆC NỘP HỒ SƠ XÉT TỐT NGHIỆP" not in contents
    # Không giữ hạn cũ đã hết hiệu lực làm ý chính
    assert not any("trước ngày 10/12/2026" in c for c in contents)
    # Ưu tiên hạn mới chính thức và không lặp lại sự kiện 15/12/2026
    items_15_12 = [c for c in contents if "15/12/2026" in c]
    assert len(items_15_12) == 1
    assert "16 giờ 00 ngày 15/12/2026" in items_15_12[0]
