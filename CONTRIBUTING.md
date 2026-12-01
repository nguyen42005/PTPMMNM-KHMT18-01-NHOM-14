# Hướng dẫn đóng góp (Contributing)

1. Tạo Issue mô tả rõ lỗi hoặc tính năng cần làm (kèm dữ liệu đầu vào và kết quả mong đợi).
2. Cập nhật nhánh `main` và tạo nhánh mới theo dạng `fix/<issue-id>-<mo-ta>` hoặc `feat/<issue-id>-<mo-ta>`.
3. Chạy kiểm thử Python (`pytest`) và PHP (`php app-php/tests/SummaryFlowTest.php`) trước khi commit.
4. Mở Pull Request vào `main`, ghi rõ cách kiểm thử và thêm `Closes #<issue-id>`.
