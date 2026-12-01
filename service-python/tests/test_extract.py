from io import BytesIO
from docx import Document as DocxDocument
from fastapi.testclient import TestClient

from app.main import app

client = TestClient(app)


def test_extract_txt():
    res = client.post(
        "/v1/extract-text",
        files={"file": ("sample.txt", "Hạn nộp báo cáo là thứ Sáu.".encode("utf-8"), "text/plain")},
    )
    assert res.status_code == 200
    data = res.json()
    assert "thứ Sáu" in data["text"]


def test_extract_docx():
    buf = BytesIO()
    doc = DocxDocument()
    doc.add_paragraph("Đoạn một trong file Word.")
    doc.add_paragraph("Hạn nộp đồ án là 17h00 thứ Sáu.")
    doc.save(buf)
    buf.seek(0)

    res = client.post(
        "/v1/extract-text",
        files={
            "file": (
                "thongbao.docx",
                buf.getvalue(),
                "application/vnd.openxmlformats-officedocument.wordprocessingml.document",
            )
        },
    )
    assert res.status_code == 200
    data = res.json()
    assert "Đoạn một trong file Word." in data["text"]
    assert "17h00 thứ Sáu" in data["text"]


def test_extract_unsupported_extension():
    res = client.post(
        "/v1/extract-text",
        files={"file": ("image.png", b"fake-png", "image/png")},
    )
    assert res.status_code == 422
    data = res.json()
    assert data["error_code"] == "UNSUPPORTED_FILE"
    assert data["field"] == "file"
