<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';

use App\Database;
use App\DocumentRepository;
use App\PythonClient;
use App\SummaryRepository;

$pdo = Database::connection();
$docRepo = new DocumentRepository($pdo);
$sumRepo = new SummaryRepository($pdo);
$python = new PythonClient();

// Ca kiểm thử tự động qua PHP -> Python -> MySQL với tài liệu có hạn nộp thứ Sáu ở đoạn cuối
$demoText = 'Nhóm phát triển rà soát mã nguồn trên GitHub. '
    . 'Các thành viên kiểm thử tích hợp PHP và Python trước thứ Năm. '
    . 'Hạn nộp báo cáo cuối kỳ và mã nguồn là 17h00 thứ Sáu.';

$docId = $docRepo->createDocument(
    'Ca kiểm thử tự động PHP-Python',
    $demoText,
    'PHP Automated Test',
    'Tài liệu kiểm thử nội bộ'
);

$reqId = 'php-test-' . bin2hex(random_bytes(4));
$res1 = $sumRepo->generateOrRetryAutoSummary($docId, $reqId, 3, $python, $docRepo);
assert($res1['ok'] === true, 'Gọi Python thất bại: ' . ($res1['error'] ?? ''));

// Kiểm tra idempotency: gọi lại cùng request_id không tạo bản ghi trùng
$res2 = $sumRepo->generateOrRetryAutoSummary($docId, $reqId, 3, $python, $docRepo);
assert($res2['summary_id'] === $res1['summary_id'], 'Idempotency thất bại: tạo bản ghi trùng');

// Kiểm tra hiệu đính & duyệt giữ nguyên liên kết nguồn và mở được qua share_token
$auto = $sumRepo->findSummaryWithItems((int) $res1['summary_id']);
assert(count($auto['items']) >= 1, 'Không có ý tóm tắt nào');

$approvedId = $sumRepo->saveEditedOrApproved((int) $res1['summary_id'], $auto['items'], true);
$approved = $sumRepo->findSummaryWithItems($approvedId);
assert($approved['status'] === 'approved', 'Trạng thái phải là approved');
assert(empty($approved['share_token']), 'Chưa tự động chia sẻ khi mới duyệt');

$token = $sumRepo->enableShare($approvedId);
assert($token !== '', 'Phải sinh share_token khi bấm Tạo link chia sẻ');

$shared = $sumRepo->findByShareToken($token);
assert($shared !== null && (int) $shared['id'] === $approvedId, 'Không mở được qua share_token');

echo "SummaryFlowTest PASSED (doc_id=$docId, approved_id=$approvedId)\n";
