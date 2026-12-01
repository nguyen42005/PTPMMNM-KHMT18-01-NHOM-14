import math
import re
from typing import Any

MODEL_VERSION = "textrank-2.0"

STOPWORDS = {
    "và", "của", "là", "có", "các", "những", "một", "trong", "cho", "để",
    "với", "từ", "được", "này", "đó", "khi", "thì", "mà", "như", "tại",
    "về", "đến", "trên", "dưới", "sau", "trước", "sẽ", "đã", "đang", "cần",
    "the", "a", "an", "and", "or", "is", "are", "in", "on", "at", "to", "for",
}

HEADING_PREFIXES = (
    "thông báo", "quyết định", "biên bản", "kế hoạch", "báo cáo",
    "chương ", "phần ", "mục ", "phụ lục",
)

ACTION_PRIORITY_TERMS = (
    "hạn cuối", "thời hạn", "gia hạn", "trước ngày", "hết hiệu lực",
    "không còn được áp dụng", "chính thức", "xác nhận lại", "bắt buộc",
    "chịu trách nhiệm", "kết luận", "chuyển sang", "nghiệm thu",
    "hoàn thành", "bao gồm", "điều kiện", "liên hệ", "nộp tại",
)

INVALIDATION_TERMS = (
    "hết hiệu lực", "không còn được áp dụng", "thay thế",
    "bãi bỏ", "hủy bỏ", "đính chính", "điều chỉnh", "gia hạn",
)

OLD_INFO_CUES = ("ban đầu", "trước đây", "theo thông báo cũ", "mốc cũ")
DATE_RE = re.compile(r"\b\d{1,2}[/-]\d{1,2}(?:[/-]\d{2,4})?\b")
TIME_RE = re.compile(r"\b\d{1,2}\s*(?:giờ|h)\s*\d{0,2}\b", re.IGNORECASE)


def split_sentences(text: str) -> list[dict[str, Any]]:
    """Split text into sentence segments while preserving exact character offsets.

    Avoids splitting inside decimal/section numbers such as '1.1.2' or 'v1.0',
    and merges consecutive bullet list items with their ':' lead-in line.
    """
    segments: list[dict[str, Any]] = []
    boundary_re = re.compile(r"(?:[.!?]+(?=\s|$)|\r?\n+)", re.UNICODE)
    pos = 0
    length = len(text)

    for match in boundary_re.finditer(text):
        end = match.end() if text[match.start()] in ".!?" else match.start()
        chunk = text[pos:end]
        stripped = chunk.strip()
        if stripped:
            leading_ws = len(chunk) - len(chunk.lstrip())
            start_offset = pos + leading_ws
            end_offset = start_offset + len(stripped)
            segments.append(
                {
                    "segment_index": len(segments),
                    "content": stripped,
                    "start_offset": start_offset,
                    "end_offset": end_offset,
                }
            )
        pos = match.end()

    if pos < length:
        chunk = text[pos:length]
        stripped = chunk.strip()
        if stripped:
            leading_ws = len(chunk) - len(chunk.lstrip())
            start_offset = pos + leading_ws
            end_offset = start_offset + len(stripped)
            segments.append(
                {
                    "segment_index": len(segments),
                    "content": stripped,
                    "start_offset": start_offset,
                    "end_offset": end_offset,
                }
            )
    return _merge_bullet_lists(text, segments)


def _is_bullet(content: str) -> bool:
    return bool(re.match(r"^(?:[-*•+]|\d+\))\s+", content))


def _merge_bullet_lists(text: str, segments: list[dict[str, Any]]) -> list[dict[str, Any]]:
    """Group consecutive bullet list items (and their ':' lead-in) into one segment."""
    if not segments:
        return segments

    merged: list[dict[str, Any]] = []
    i = 0
    n = len(segments)
    while i < n:
        if _is_bullet(segments[i]["content"]):
            start_idx = i
            if merged and merged[-1]["content"].rstrip().endswith(":"):
                lead = merged.pop()
                start_offset = lead["start_offset"]
            else:
                start_offset = segments[start_idx]["start_offset"]

            j = i
            while j + 1 < n and _is_bullet(segments[j + 1]["content"]):
                j += 1
            end_offset = segments[j]["end_offset"]
            merged.append(
                {
                    "segment_index": len(merged),
                    "content": text[start_offset:end_offset],
                    "start_offset": start_offset,
                    "end_offset": end_offset,
                }
            )
            i = j + 1
        else:
            seg = dict(segments[i])
            seg["segment_index"] = len(merged)
            merged.append(seg)
            i += 1
    return merged


def _is_heading(content: str) -> bool:
    """Detect document titles or section headings that lack standalone body value."""
    stripped = content.strip()
    if not stripped or "\n" in stripped:
        return False

    letters = [c for c in stripped if c.isalpha()]
    if letters and all(c.isupper() for c in letters):
        return True

    words = re.findall(r"[^\W_]+", stripped, re.UNICODE)
    if len(words) < 5:
        return True

    lower = stripped.lower()
    has_terminal_punct = stripped.endswith((".", "!", "?"))
    if not has_terminal_punct and lower.startswith(HEADING_PREFIXES) and len(words) <= 16:
        return True

    return False


def _detect_superseded_indices(segments: list[dict[str, Any]]) -> set[int]:
    """Identify earlier statements whose dates/rules are explicitly invalidated later."""
    invalidated_dates: set[str] = set()
    has_later_correction = False
    for seg in segments:
        lower = seg["content"].lower()
        if any(term in lower for term in INVALIDATION_TERMS):
            has_later_correction = True
            if "hết hiệu lực" in lower or "không còn được áp dụng" in lower:
                invalidated_dates.update(DATE_RE.findall(seg["content"]))

    superseded: set[int] = set()
    for i, seg in enumerate(segments):
        lower = seg["content"].lower()
        dates = set(DATE_RE.findall(seg["content"]))
        is_old_cue = any(cue in lower for cue in OLD_INFO_CUES)
        # Outdated deadline explicitly invalidated later, or old statement overridden by correction
        if is_old_cue and (
            (dates & invalidated_dates)
            or (has_later_correction and not any(t in lower for t in ("hết hiệu lực", "không còn được áp dụng")))
        ):
            superseded.add(i)
    return superseded


def _priority_multiplier(content: str, is_superseded: bool) -> float:
    """Weight sentences by concrete informational value (deadlines, rules, actions)."""
    if is_superseded:
        return 0.25

    lower = content.lower()
    mult = 1.0

    if DATE_RE.search(content) or TIME_RE.search(content):
        mult += 0.30
    if re.search(r"\b\d+(?:[.,]\d+)?%|\bphòng\s+[a-z0-9]+\b", lower):
        mult += 0.15

    term_hits = sum(1 for term in ACTION_PRIORITY_TERMS if term in lower)
    mult += min(0.45, term_hits * 0.15)

    # Strongly prioritize explicit invalidation/correction rules so old dates aren't misunderstood
    if "hết hiệu lực" in lower or "không còn được áp dụng" in lower:
        mult += 0.35

    # Mildly demote context-dependent connectors like "Theo đó,"
    if lower.startswith(("theo đó,", "theo đó ")):
        mult *= 0.70

    # Vague announcement without concrete date/time/action
    if ("ban hành thông báo đính chính" in lower or "thông báo đến" in lower) and not TIME_RE.search(content):
        if "hạn" not in lower and "nộp" not in lower:
            mult *= 0.60

    return mult


def tokenize(sentence: str) -> list[str]:
    """Tokenize a sentence into lowercase content words."""
    words = re.findall(r"[^\W_]+", sentence.lower(), re.UNICODE)
    return [w for w in words if w not in STOPWORDS and len(w) > 1]


def sentence_similarity(tokens_a: list[str], tokens_b: list[str]) -> float:
    """Compute normalized word-overlap similarity between two tokenized sentences."""
    if not tokens_a or not tokens_b:
        return 0.0
    set_a = set(tokens_a)
    set_b = set(tokens_b)
    overlap = len(set_a & set_b)
    if overlap == 0:
        return 0.0
    denom = math.log(len(set_a) + 1) + math.log(len(set_b) + 1)
    return overlap / denom if denom > 0 else 0.0


def _jaccard(set_a: set[str], set_b: set[str]) -> float:
    if not set_a or not set_b:
        return 0.0
    return len(set_a & set_b) / len(set_a | set_b)


def textrank_scores(segments: list[dict[str, Any]], damping: float = 0.85, max_iter: int = 50) -> list[float]:
    """Run PageRank over sentence similarity graph to score each segment."""
    n = len(segments)
    if n == 0:
        return []
    if n == 1:
        return [1.0]

    tokenized = [tokenize(seg["content"]) for seg in segments]
    weights = [[0.0] * n for _ in range(n)]
    row_sums = [0.0] * n

    for i in range(n):
        for j in range(i + 1, n):
            sim = sentence_similarity(tokenized[i], tokenized[j])
            if sim > 0.0:
                weights[i][j] = sim
                weights[j][i] = sim
                row_sums[i] += sim
                row_sums[j] += sim

    scores = [1.0 / n] * n
    for _ in range(max_iter):
        next_scores = [0.0] * n
        for i in range(n):
            rank_sum = 0.0
            for j in range(n):
                if weights[j][i] > 0.0 and row_sums[j] > 0.0:
                    rank_sum += (weights[j][i] / row_sums[j]) * scores[j]
            next_scores[i] = (1.0 - damping) / n + damping * rank_sum
        diff = sum(abs(next_scores[i] - scores[i]) for i in range(n))
        scores = next_scores
        if diff < 1e-5:
            break

    max_score = max(scores) if scores else 1.0
    if max_score <= 0:
        return [1.0 / n] * n
    return [round(s / max_score, 4) for s in scores]


def summarize_text(text: str, max_items: int | None = None) -> dict[str, Any]:
    """Extract key sentences using priority-weighted TextRank and MMR diversity."""
    segments = split_sentences(text)
    if not segments:
        return {"model_version": MODEL_VERSION, "segments": [], "items": []}

    raw_scores = textrank_scores(segments)
    superseded = _detect_superseded_indices(segments)

    candidate_indices = [
        i for i, seg in enumerate(segments)
        if not _is_heading(seg["content"])
    ]
    if not candidate_indices:
        candidate_indices = list(range(len(segments)))

    weighted_scores: dict[int, float] = {}
    for i in candidate_indices:
        mult = _priority_multiplier(segments[i]["content"], i in superseded)
        weighted_scores[i] = raw_scores[i] * mult

    max_w = max(weighted_scores.values()) if weighted_scores else 1.0
    if max_w > 0:
        for i in weighted_scores:
            weighted_scores[i] = round(weighted_scores[i] / max_w, 4)

    token_sets = {i: set(tokenize(segments[i]["content"])) for i in candidate_indices}
    date_sets = {i: set(DATE_RE.findall(segments[i]["content"])) for i in candidate_indices}
    auto_k = min(5, max(3, round(len(candidate_indices) * 0.45)))
    target_k = min(max_items if max_items is not None else auto_k, len(candidate_indices))

    selected_indices: list[int] = []
    remaining = list(candidate_indices)

    while len(selected_indices) < target_k and remaining:
        best_idx = None
        best_mmr = -1e9
        for i in remaining:
            if not selected_indices:
                mmr = weighted_scores[i]
            else:
                max_sim = max(_jaccard(token_sets[i], token_sets[s]) for s in selected_indices)
                # Penalize repeating the exact same date across multiple summary points
                shared_dates = any(date_sets[i] & date_sets[s] for s in selected_indices)
                date_penalty = 0.45 if shared_dates else 0.0
                mmr = weighted_scores[i] - 0.65 * max_sim - date_penalty
            if mmr > best_mmr:
                best_mmr = mmr
                best_idx = i

        if best_idx is None:
            break
        selected_indices.append(best_idx)
        remaining.remove(best_idx)

    selected_in_order = sorted(selected_indices)
    items = []
    for order, seg_idx in enumerate(selected_in_order, start=1):
        seg = segments[seg_idx]
        items.append(
            {
                "item_order": order,
                "content": seg["content"],
                "segment_index": seg["segment_index"],
                "has_evidence": True,
                "confidence_score": weighted_scores[seg_idx],
            }
        )

    return {
        "model_version": MODEL_VERSION,
        "segments": segments,
        "items": items,
    }
