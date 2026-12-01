<?php

declare(strict_types=1);

namespace App;

use PDO;

final class DocumentRepository
{
    public function __construct(private PDO $pdo) {}

    public function listDocumentsWithSummaries(?string $status = null, ?int $documentId = null): array
    {
        $docs = $this->pdo->query('SELECT * FROM documents ORDER BY created_at DESC, id DESC')->fetchAll();

        $sql = 'SELECT * FROM summaries WHERE 1=1';
        $params = [];
        if ($status !== null && $status !== '') {
            $sql .= ' AND status = :status';
            $params[':status'] = $status;
        }
        if ($documentId !== null && $documentId > 0) {
            $sql .= ' AND document_id = :doc_id';
            $params[':doc_id'] = $documentId;
        }
        $sql .= ' ORDER BY created_at DESC, id DESC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $summaries = $stmt->fetchAll();

        $grouped = [];
        foreach ($summaries as $s) {
            $grouped[(int) $s['document_id']][] = $s;
        }

        foreach ($docs as &$doc) {
            $doc['summaries'] = $grouped[(int) $doc['id']] ?? [];
        }
        unset($doc);

        if ($status !== null && $status !== '') {
            $docs = array_values(array_filter(
                $docs,
                static fn (array $d): bool => !empty($d['summaries'])
            ));
        }

        return $docs;
    }

    public function findDocument(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM documents WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function createDocument(
        string $title,
        string $content,
        string $sourceInfo,
        string $usageRights,
        ?string $filePath = null
    ): int {
        $stmt = $this->pdo->prepare(
            'INSERT INTO documents (title, content, source_info, usage_rights, file_path)
             VALUES (:title, :content, :source_info, :usage_rights, :file_path)'
        );
        $stmt->execute([
            ':title' => $title,
            ':content' => $content,
            ':source_info' => $sourceInfo,
            ':usage_rights' => $usageRights,
            ':file_path' => $filePath,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function updateDocument(int $id, string $title, string $sourceInfo, string $usageRights): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE documents SET title = :title, source_info = :source_info, usage_rights = :usage_rights WHERE id = :id'
        );
        $stmt->execute([
            ':title' => $title,
            ':source_info' => $sourceInfo,
            ':usage_rights' => $usageRights,
            ':id' => $id,
        ]);
    }

    public function deleteDocument(int $id): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM documents WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }

    public function getSegments(int $documentId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM document_segments WHERE document_id = :doc_id ORDER BY segment_index ASC'
        );
        $stmt->execute([':doc_id' => $documentId]);
        return $stmt->fetchAll();
    }

    /**
     * Lưu hoặc cập nhật danh sách đoạn nguồn cho tài liệu, trả về map [segment_index => segment_id].
     */
    public function syncSegments(int $documentId, array $segments): array
    {
        $existing = $this->getSegments($documentId);
        if (count($existing) === count($segments) && count($existing) > 0) {
            $map = [];
            foreach ($existing as $row) {
                $map[(int) $row['segment_index']] = (int) $row['id'];
            }
            return $map;
        }

        $del = $this->pdo->prepare('DELETE FROM document_segments WHERE document_id = :doc_id');
        $del->execute([':doc_id' => $documentId]);

        if (empty($segments)) {
            return [];
        }

        // Batch-insert theo từng lô 100 đoạn để giảm số lần gọi mạng tới TiDB Cloud
        foreach (array_chunk($segments, 100) as $chunk) {
            $placeholders = [];
            $params = [];
            foreach ($chunk as $i => $seg) {
                $placeholders[] = "(?, ?, ?, ?, ?)";
                $params[] = $documentId;
                $params[] = (int) $seg['segment_index'];
                $params[] = $seg['content'];
                $params[] = (int) ($seg['start_offset'] ?? 0);
                $params[] = (int) ($seg['end_offset'] ?? 0);
            }
            $sql = 'INSERT INTO document_segments (document_id, segment_index, content, start_offset, end_offset) VALUES '
                . implode(', ', $placeholders);
            $this->pdo->prepare($sql)->execute($params);
        }

        $map = [];
        foreach ($this->getSegments($documentId) as $row) {
            $map[(int) $row['segment_index']] = (int) $row['id'];
        }
        return $map;
    }

    public function getReferencePoints(int $documentId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT rp.*, ds.segment_index
             FROM reference_points rp
             LEFT JOIN document_segments ds ON ds.id = rp.segment_id
             WHERE rp.document_id = :doc_id
             ORDER BY rp.id ASC'
        );
        $stmt->execute([':doc_id' => $documentId]);
        return $stmt->fetchAll();
    }
}
