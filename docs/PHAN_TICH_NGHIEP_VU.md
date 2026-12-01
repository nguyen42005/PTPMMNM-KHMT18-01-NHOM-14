# Phân tích nghiệp vụ: Công cụ tóm tắt tài liệu có dẫn nguồn

## 1. Bối cảnh và mục tiêu
- **Bối cảnh:** Người đọc cần nắm nhanh nội dung chính của các tài liệu ngắn (3–5 ý chính) nhưng vẫn phải kiểm chứng được độ chính xác của từng ý ngay trong văn bản gốc.
- **Mục tiêu:** Xây dựng ứng dụng web (PHP) kết nối dịch vụ xử lý ngôn ngữ (Python - TextRank) cho phép:
  1. Tóm tắt tự động 3–5 ý chính kèm đoạn văn bản nguồn tương ứng.
  2. Cho phép người dùng rà soát, hiệu đính, sửa liên kết nguồn và duyệt bản tóm tắt.
  3. So sánh bản tự động với bản đã duyệt, ghi nhận lỗi (bỏ sót / thiếu căn cứ) để đánh giá.
  4. Xuất và chia sẻ bản đã duyệt kèm đường dẫn đối chiếu nguồn cho người khác.

---

## 2. Đối tượng sử dụng (Actors)

| Vai trò | Mô tả | Nhu cầu chính |
|---|---|---|
| **Người biên tập / duyệt** | Người tải tài liệu lên hệ thống và chịu trách nhiệm nội dung tóm tắt cuối cùng. | Tải/dán văn bản, chạy tóm tắt tự động, kiểm tra đoạn nguồn, sửa/thêm/xóa ý, duyệt và xuất bản. |
| **Người nhận / đọc** | Người được chia sẻ bản tóm tắt đã duyệt. | Mở bản tóm tắt từ đường dẫn ngoài màn hình biên tập, bấm vào từng ý để đối chiếu đoạn nguồn gốc. |
| **Người đánh giá (Demo/QA)** | Người kiểm thử độ chính xác của mô hình trên bộ mẫu. | So sánh bản tự động và bản đã duyệt cạnh nhau, ghi nhận ý bỏ sót và ý thiếu căn cứ. |

---

## 3. Luồng nghiệp vụ tổng quát

```mermaid
flowchart LR
    A[1. Nhập tài liệu] --> B[2. Tạo tóm tắt tự động<br/>PHP gọi Python TextRank]
    B --> C{Python thành công?}
    C -- Lỗi / Timeout --> C1[Báo lỗi, giữ dữ liệu<br/>Cho thử lại không trùng bản ghi]
    C -- Thành công --> D[3. Rà soát & Hiệu đính<br/>Xem/làm nổi đoạn nguồn]
    D --> E[4. Lưu bản đã duyệt]
    E --> F[5. So sánh & Đánh giá<br/>Bản tự động vs Bản duyệt]
    E --> G[6. Xuất & Chia sẻ<br/>Link xem kèm nguồn]
```

---

## 4. Đặc tả 5 nhóm chức năng bắt buộc

### 4.1. Quản lý tài liệu và các lần tóm tắt
- **Đầu vào:** Tải tệp văn bản hoặc dán nội dung trực tiếp; nhập tiêu đề, thông tin nguồn và quyền sử dụng tài liệu.
- **Xử lý:** Kiểm tra giới hạn đầu vào theo phạm vi thử; lưu tài liệu vào CSDL/kho tệp.
- **Đầu ra:** Hiển thị danh sách nhiều tài liệu và các lần/bản tóm tắt đã tạo trên cùng một màn hình.

### 4.2. Tạo bản tóm tắt có dẫn nguồn
- **Xử lý:** PHP gửi văn bản sang dịch vụ Python qua HTTP/JSON. Python áp dụng **TextRank** để trích xuất 3–5 ý chính và ghép vị trí/đoạn nguồn tương ứng.
- **Hiển thị:**
  - Liệt kê 3–5 ý tóm tắt.
  - Bấm vào từng ý sẽ mở và làm nổi câu/đoạn gốc tương ứng trong văn bản nguồn.
  - Đánh dấu rõ **ý chưa có căn cứ** để người dùng rà soát.

### 4.3. Hiệu đính và duyệt
- **Thao tác:** Người dùng sửa câu diễn đạt của ý, bổ sung ý mới, xóa ý không phù hợp và chỉnh lại đoạn nguồn gắn với ý (nếu cần).
- **Lưu trữ:** Lưu thành bản đã duyệt (có nhãn phân biệt với bản nháp/tự động). Khi mở lại, hệ thống phải hiển thị đúng nội dung ý và liên kết đoạn nguồn đã lưu.

### 4.4. So sánh và tra cứu
- **So sánh:** Mở bản tóm tắt tự động và bản đã duyệt cạnh nhau để đối chiếu.
- **Tra cứu:** Lọc danh sách theo tài liệu hoặc theo trạng thái (nháp / đã duyệt).
- **Đánh giá:** Ghi nhận **ý bỏ sót** và **ý thiếu căn cứ** trên bộ mẫu dùng để đánh giá.

### 4.5. Xuất và chia sẻ bản có nguồn
- **Xuất / Chia sẻ:** Xuất bản đã duyệt hoặc tạo đường dẫn (link) chia sẻ độc lập, mở từ ngoài màn hình biên tập.
- **Kiểm chứng:** Người nhận mở link có thể xem các ý đã duyệt và bấm vào từng ý để kiểm tra đoạn văn bản nguồn tương ứng.

---

## 5. Yêu cầu phi chức năng & Xử lý ngoại lệ

### 5.1. Dữ liệu và an toàn
- Có bộ dữ liệu mẫu gồm ý chính và đoạn nguồn do hai người đọc thống nhất.
- Ghi nhận quyền sử dụng tài liệu và kiểm soát giới hạn đầu vào theo phạm vi thử.
- Truy vấn CSDL từ PHP sử dụng **PDO có tham số** để tránh lỗi bảo mật SQL Injection.

### 5.2. Xử lý lỗi & Tính toàn vẹn (Idempotency)
- Khi dịch vụ Python gặp lỗi hoặc quá thời gian chờ (timeout):
  - PHP thông báo trạng thái rõ ràng cho người dùng.
  - Cho phép bấm **Thử lại** hoặc thực hiện bước thủ công phù hợp.
  - Thao tác thử lại phải **giữ nguyên dữ liệu đã lưu** và **không tạo bản ghi trùng** với yêu cầu cũ (gắn mã tác vụ / mã yêu cầu).

### 5.3. Giao diện và trải nghiệm người dùng (UI/UX)
- Giao diện hiển thị linh hoạt (responsive) trên máy tính và điện thoại.
- Các nút và trường nhập có nhãn rõ ràng, thao tác được bằng bàn phím.
- Có thông báo bằng chữ khi đang xử lý, khi có lỗi hoặc khi chưa có kết quả.
- Chọn một ý tóm tắt phải **làm nổi đoạn nguồn** tương ứng.
- Bản nháp và bản đã duyệt phải có **nhãn phân biệt** rõ ràng.

---

## 6. Quy tắc chất lượng tóm tắt
- Mỗi luận điểm phải chứa thông tin có giá trị độc lập.
- Không lấy tiêu đề, tên văn bản hay câu giới thiệu chung chung làm luận điểm.
- Không tạo nhiều luận điểm có nội dung gần như giống nhau (chống trùng lặp ngữ nghĩa).
- Ưu tiên thời hạn, số liệu, quyết định, trách nhiệm và kết luận.
- Với thông tin đính chính, phân biệt rõ thông tin cũ đã hết hiệu lực và thông tin hiện hành có hiệu lực.
- Mỗi luận điểm phải có đoạn nguồn chứng minh trực tiếp; điểm xếp hạng trích xuất chỉ thể hiện độ nổi bật của câu trong văn bản, không thay thế kiểm chứng đúng/sai.

## 7. Ca kiểm thử nghiệp vụ trọng tâm (Demo bảo vệ)
- **Dữ liệu thử:** Một tài liệu ngắn có chi tiết quan trọng nằm ở đoạn cuối (ví dụ: *hạn nộp thứ Sáu*).
- **Kịch bản kiểm tra:**
  1. Nếu bản tóm tắt tự động bỏ mất hạn nộp → ghi nhận **ý bỏ sót**.
  2. Nếu bản tóm tắt tự động đưa sai thông tin (ví dụ: *hạn thứ Năm*) → ghi nhận **sai nguồn / thiếu căn cứ**.
  3. Người dùng hiệu đính lại cho đúng, gắn đúng đoạn nguồn ở cuối văn bản, lưu bản duyệt.
  4. Mở lại bản đã duyệt (và mở qua link chia sẻ) → kiểm tra từng ý vẫn mở và làm nổi đúng đoạn nguồn.
