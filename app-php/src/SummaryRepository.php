<?php

declare(strict_types=1);

namespace App;

use PDO;
use Throwable;

final class SummaryRepository
{
    public function __construct(private PDO $pdo) {}

    public function generateOrRetryAutoSummary(
        int $documentId,
        string $requestId,
        ?int $maxItems,
        PythonClient $python,
        DocumentRepository $docRepo
    ): array {
        $doc = $docRepo->findDocument($documentId);
        if (!$doc) {
            return ['ok' => false, 'error' => 'Không tìm thấy tài liệu.', 'summary_id' => null];
        }

        // Idempotency: kiểm tra request_id đã tồn tại chưa
        $existing = $this->findByRequestId($requestId);
        if ($existing && in_array($existing['status'], ['draft', 'approved'], true)) {
            return ['ok' => true, 'summary_id' => (int) $existing['id']];
        }

        if ($existing) {
            $summaryId = (int) $existing['id'];
            $upd = $this->pdo->prepare("UPDATE summaries SET status = 'pending', error_message = NULL WHERE id = :id");
            $upd->execute([':id' => $summaryId]);
        } else {
            $ins = $this->pdo->prepare(
                "INSERT INTO summaries (document_id, request_id, origin, status)
                 VALUES (:doc_id, :req_id, 'auto', 'pending')"
            );
            $ins->execute([':doc_id' => $documentId, ':req_id' => $requestId]);
            $summaryId = (int) $this->pdo->lastInsertId();
        }

        $res = $python->summarize($requestId, $documentId, $doc['content'], $maxItems);
        if (!$res['ok']) {
            $fail = $this->pdo->prepare(
                "UPDATE summaries SET status = 'failed', error_message = :err WHERE id = :id"
            );
            $fail->execute([':err' => $res['error'], ':id' => $summaryId]);
            return ['ok' => false, 'error' => $res['error'], 'summary_id' => $summaryId];
        }

        $data = $res['data'];
        $this->pdo->beginTransaction();
        try {
            $segmentMap = $docRepo->syncSegments($documentId, $data['segments'] ?? []);

            $delItems = $this->pdo->prepare('DELETE FROM summary_items WHERE summary_id = :sid');
            $delItems->execute([':sid' => $summaryId]);

            $insItem = $this->pdo->prepare(
                'INSERT INTO summary_items (summary_id, segment_id, item_order, content, has_evidence, confidence_score, is_user_edited)
                 VALUES (:sid, :seg_id, :item_order, :content, :has_evidence, :score, 0)'
            );

            foreach ($data['items'] ?? [] as $item) {
                $segIdx = $item['segment_index'] ?? null;
                $segId = ($segIdx !== null && isset($segmentMap[(int) $segIdx])) ? $segmentMap[(int) $segIdx] : null;
                $hasEvidence = !empty($item['has_evidence']) && $segId !== null ? 1 : 0;

                $insItem->execute([
                    ':sid' => $summaryId,
                    ':seg_id' => $segId,
                    ':item_order' => (int) ($item['item_order'] ?? 1),
                    ':content' => (string) ($item['content'] ?? ''),
                    ':has_evidence' => $hasEvidence,
                    ':score' => $item['confidence_score'] ?? null,
                ]);
            }

            $done = $this->pdo->prepare(
                "UPDATE summaries SET status = 'draft', model_version = :ver, error_message = NULL WHERE id = :id"
            );
            $done->execute([
                ':ver' => $data['model_version'] ?? 'textrank-1.0',
                ':id' => $summaryId,
            ]);

            $this->pdo->commit();
            return ['ok' => true, 'summary_id' => $summaryId];
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            $fail = $this->pdo->prepare(
                "UPDATE summaries SET status = 'failed', error_message = :err WHERE id = :id"
            );
            $fail->execute([':err' => $e->getMessage(), ':id' => $summaryId]);
            return ['ok' => false, 'error' => 'Lỗi lưu kết quả tóm tắt: ' . $e->getMessage(), 'summary_id' => $summaryId];
        }
    }

    public function findByRequestId(string $requestId): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM summaries WHERE request_id = :req_id');
        $stmt->execute([':req_id' => $requestId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findSummaryWithItems(int $summaryId): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM summaries WHERE id = :id');
        $stmt->execute([':id' => $summaryId]);
        $summary = $stmt->fetch();
        if (!$summary) {
            return null;
        }

        $itemsStmt = $this->pdo->prepare(
            'SELECT si.*, ds.segment_index, ds.content AS segment_content
             FROM summary_items si
             LEFT JOIN document_segments ds ON ds.id = si.segment_id
             WHERE si.summary_id = :sid
             ORDER BY si.item_order ASC, si.id ASC'
        );
        $itemsStmt->execute([':sid' => $summaryId]);
        $summary['items'] = $itemsStmt->fetchAll();
        return $summary;
    }

    public function findByShareToken(string $token): ?array
    {
        $stmt = $this->pdo->prepare("SELECT id FROM summaries WHERE share_token = :tok AND status = 'approved'");
        $stmt->execute([':tok' => $token]);
        $row = $stmt->fetch();
        return $row ? $this->findSummaryWithItems((int) $row['id']) : null;
    }

    /**
     * Lưu bản hiệu đính hoặc duyệt. Nếu đang sửa bản auto, tạo bản edited mới để giữ nguyên bản auto cho so sánh.
     */
    public function saveEditedOrApproved(int $sourceSummaryId, array $items, bool $approve): int
    {
        $source = $this->findSummaryWithItems($sourceSummaryId);
        if (!$source) {
            throw new \RuntimeException('Không tìm thấy bản tóm tắt nguồn.');
        }

        $this->pdo->beginTransaction();
        try {
            if ($source['origin'] === 'auto') {
                $reqId = 'edit-' . bin2hex(random_bytes(8));
                $ins = $this->pdo->prepare(
                    "INSERT INTO summaries (document_id, parent_summary_id, request_id, origin, status, model_version, share_token, approved_at)
                     VALUES (:doc_id, :parent_id, :req_id, 'edited', :status, :ver, NULL, :approved_at)"
                );
                $ins->execute([
                    ':doc_id' => $source['document_id'],
                    ':parent_id' => $sourceSummaryId,
                    ':req_id' => $reqId,
                    ':status' => $approve ? 'approved' : 'draft',
                    ':ver' => $source['model_version'],
                    ':approved_at' => $approve ? date('Y-m-d H:i:s') : null,
                ]);
                $targetId = (int) $this->pdo->lastInsertId();
            } else {
                $targetId = $sourceSummaryId;
                $upd = $this->pdo->prepare(
                    'UPDATE summaries
                     SET status = :status,
                         approved_at = COALESCE(approved_at, :approved_at)
                     WHERE id = :id'
                );
                $upd->execute([
                    ':status' => $approve ? 'approved' : 'draft',
                    ':approved_at' => $approve ? date('Y-m-d H:i:s') : null,
                    ':id' => $targetId,
                ]);
                $this->pdo->prepare('DELETE FROM summary_items WHERE summary_id = :sid')->execute([':sid' => $targetId]);
            }

            $insItem = $this->pdo->prepare(
                'INSERT INTO summary_items (summary_id, segment_id, item_order, content, has_evidence, confidence_score, is_user_edited)
                 VALUES (:sid, :seg_id, :ord, :content, :has_ev, :score, 1)'
            );
            $order = 1;
            foreach ($items as $it) {
                $text = trim((string) ($it['content'] ?? ''));
                if ($text === '') {
                    continue;
                }
                $segId = !empty($it['segment_id']) ? (int) $it['segment_id'] : null;
                $insItem->execute([
                    ':sid' => $targetId,
                    ':seg_id' => $segId,
                    ':ord' => $order++,
                    ':content' => $text,
                    ':has_ev' => $segId !== null ? 1 : 0,
                    ':score' => $it['confidence_score'] ?? null,
                ]);
            }

            $this->pdo->commit();
            return $targetId;
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function getEvaluationNotes(int $summaryId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT en.*, ds.segment_index AS expected_segment_index
             FROM evaluation_notes en
             LEFT JOIN document_segments ds ON ds.id = en.expected_segment_id
             WHERE en.summary_id = :sid
             ORDER BY en.created_at DESC, en.id DESC'
        );
        $stmt->execute([':sid' => $summaryId]);
        return $stmt->fetchAll();
    }

    public function addEvaluationNote(
        int $documentId,
        int $summaryId,
        ?int $summaryItemId,
        ?int $expectedSegmentId,
        string $issueType,
        string $note
    ): int {
        $stmt = $this->pdo->prepare(
            'INSERT INTO evaluation_notes (document_id, summary_id, summary_item_id, expected_segment_id, issue_type, note)
             VALUES (:doc_id, :sid, :item_id, :seg_id, :type, :note)'
        );
        $stmt->execute([
            ':doc_id' => $documentId,
            ':sid' => $summaryId,
            ':item_id' => $summaryItemId,
            ':seg_id' => $expectedSegmentId,
            ':type' => $issueType,
            ':note' => $note,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function deleteSummary(int $summaryId): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM summaries WHERE id = :id');
        $stmt->execute([':id' => $summaryId]);
    }

    public function deleteEvaluationNote(int $noteId): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM evaluation_notes WHERE id = :id');
        $stmt->execute([':id' => $noteId]);
    }

    public function enableShare(int $summaryId): string
    {
        $token = bin2hex(random_bytes(12));
        $stmt = $this->pdo->prepare(
            "UPDATE summaries SET share_token = COALESCE(share_token, :tok) WHERE id = :id AND status = 'approved'"
        );
        $stmt->execute([':tok' => $token, ':id' => $summaryId]);
        $row = $this->findSummaryWithItems($summaryId);
        return (string) ($row['share_token'] ?? '');
    }

    public function disableShare(int $summaryId): void
    {
        $stmt = $this->pdo->prepare('UPDATE summaries SET share_token = NULL WHERE id = :id');
        $stmt->execute([':id' => $summaryId]);
    }
}
