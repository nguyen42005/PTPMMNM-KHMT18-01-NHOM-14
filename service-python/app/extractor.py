from io import BytesIO
from pathlib import Path

from docx import Document as DocxDocument
from pypdf import PdfReader

SUPPORTED_EXTENSIONS = {".txt", ".md", ".pdf", ".docx"}


def extract_text_from_bytes(filename: str, raw_bytes: bytes) -> str:
    """Extract plain UTF-8 text from .txt, .md, .pdf, or .docx bytes."""
    ext = Path(filename).suffix.lower()
    if ext not in SUPPORTED_EXTENSIONS:
        raise ValueError(f"Định dạng tệp '{ext or 'không rõ'}' chưa được hỗ trợ. Chỉ hỗ trợ .txt, .md, .pdf, .docx.")

    if ext in {".txt", ".md"}:
        return raw_bytes.decode("utf-8", errors="replace").strip()

    if ext == ".docx":
        doc = DocxDocument(BytesIO(raw_bytes))
        paragraphs = [p.text.strip() for p in doc.paragraphs if p.text and p.text.strip()]
        return "\n".join(paragraphs).strip()

    if ext == ".pdf":
        reader = PdfReader(BytesIO(raw_bytes))
        pages = []
        for page in reader.pages:
            txt = (page.extract_text() or "").strip()
            if txt:
                pages.append(txt)
        return "\n".join(pages).strip()

    return ""
