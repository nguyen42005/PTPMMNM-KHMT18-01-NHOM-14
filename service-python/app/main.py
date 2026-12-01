from fastapi import FastAPI, File, Request, UploadFile
from fastapi.exceptions import RequestValidationError
from fastapi.responses import JSONResponse
from pydantic import BaseModel, Field, field_validator

from app.extractor import extract_text_from_bytes
from app.textrank import MODEL_VERSION, summarize_text

app = FastAPI(title="TextRank Summarizer Service", version="1.0.0")


class SummarizeRequest(BaseModel):
    request_id: str = Field(..., min_length=1, max_length=64)
    document_id: int | None = None
    text: str = Field(..., min_length=1)
    max_items: int | None = Field(default=None, ge=1, le=30)

    @field_validator("request_id", "text")
    @classmethod
    def must_not_be_blank(cls, value: str, info) -> str:
        if not value.strip():
            raise ValueError(f"Trường '{info.field_name}' không được để trống.")
        return value


@app.exception_handler(RequestValidationError)
async def validation_exception_handler(_request: Request, exc: RequestValidationError) -> JSONResponse:
    first_err = exc.errors()[0] if exc.errors() else {}
    loc = first_err.get("loc", [])
    field_name = str(loc[-1]) if loc else "body"
    message = first_err.get("msg", "Dữ liệu đầu vào không hợp lệ.")
    return JSONResponse(
        status_code=422,
        content={
            "error_code": "MISSING_OR_INVALID_FIELD",
            "field": field_name,
            "message": message,
        },
    )


@app.get("/health")
def health() -> dict[str, str]:
    return {
        "status": "ok",
        "service": "textrank-summarizer",
        "model_version": MODEL_VERSION,
    }


@app.post("/v1/summarize")
def summarize(payload: SummarizeRequest) -> dict:
    result = summarize_text(payload.text, max_items=payload.max_items)
    return {
        "request_id": payload.request_id,
        "model_version": result["model_version"],
        "segments": result["segments"],
        "items": result["items"],
    }


@app.post("/v1/extract-text")
async def extract_text(file: UploadFile = File(...)) -> JSONResponse:
    raw = await file.read()
    if not raw:
        return JSONResponse(
            status_code=422,
            content={"error_code": "EMPTY_FILE", "field": "file", "message": "Tệp tải lên bị rỗng."},
        )
    try:
        text = extract_text_from_bytes(file.filename or "", raw)
    except ValueError as exc:
        return JSONResponse(
            status_code=422,
            content={"error_code": "UNSUPPORTED_FILE", "field": "file", "message": str(exc)},
        )
    except Exception as exc:
        return JSONResponse(
            status_code=422,
            content={"error_code": "EXTRACT_FAILED", "field": "file", "message": f"Không đọc được nội dung tệp: {exc}"},
        )

    if not text:
        return JSONResponse(
            status_code=422,
            content={
                "error_code": "NO_TEXT_FOUND",
                "field": "file",
                "message": "Không tìm thấy văn bản trong tệp (nếu là PDF scan ảnh thì chưa hỗ trợ OCR).",
            },
        )

    return JSONResponse(
        status_code=200,
        content={
            "filename": file.filename,
            "char_count": len(text),
            "text": text,
        },
    )
