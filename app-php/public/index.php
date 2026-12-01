<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';

set_time_limit(120);

use App\Database;
use App\DocumentRepository;
use App\PythonClient;
use App\SummaryRepository;

session_start();

$pdo = Database::connection();
$docRepo = new DocumentRepository($pdo);
$sumRepo = new SummaryRepository($pdo);
$python = new PythonClient();

$action = $_GET['action'] ?? '';
$page = $_GET['page'] ?? 'home';

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'create_document') {
        $title = trim((string) ($_POST['title'] ?? ''));
        $sourceInfo = trim((string) ($_POST['source_info'] ?? ''));
        $usageRights = trim((string) ($_POST['usage_rights'] ?? 'Tài liệu được phép dùng thử'));
        $content = trim((string) ($_POST['content'] ?? ''));
        $rawMax = trim((string) ($_POST['max_items'] ?? ''));
        $maxItems = ($rawMax !== '' && (int) $rawMax > 0) ? max(1, min(30, (int) $rawMax)) : null;

        if (isset($_FILES['text_file']) && $_FILES['text_file']['error'] !== UPLOAD_ERR_NO_FILE) {
            $uploadErr = (int) $_FILES['text_file']['error'];
            if ($uploadErr !== UPLOAD_ERR_OK) {
                $errMap = [
                    UPLOAD_ERR_INI_SIZE => 'Tệp tải lên vượt quá giới hạn dung lượng cho phép của PHP (upload_max_filesize).',
                    UPLOAD_ERR_FORM_SIZE => 'Tệp tải lên vượt quá giới hạn dung lượng biểu mẫu.',
                    UPLOAD_ERR_PARTIAL => 'Tệp chỉ được tải lên một phần, vui lòng thử lại.',
                    UPLOAD_ERR_NO_TMP_DIR => 'Thiếu thư mục tạm để lưu tệp tải lên.',
                    UPLOAD_ERR_CANT_WRITE => 'Không thể ghi tệp tải lên vào đĩa.',
                ];
                $_SESSION['flash_error'] = $errMap[$uploadErr] ?? "Lỗi tải tệp lên (mã lỗi: $uploadErr).";
                redirect('?page=home');
            }
            $origName = (string) ($_FILES['text_file']['name'] ?? 'upload.txt');
            $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
            if (in_array($ext, ['txt', 'md'], true)) {
                $uploaded = file_get_contents($_FILES['text_file']['tmp_name']);
                if ($uploaded !== false && trim($uploaded) !== '') {
                    $content = trim($uploaded);
                }
            } elseif (in_array($ext, ['pdf', 'docx'], true)) {
                $extRes = $python->extractText($_FILES['text_file']['tmp_name'], $origName);
                if (!$extRes['ok']) {
                    $_SESSION['flash_error'] = $extRes['error'];
                    redirect('?page=home');
                }
                $content = trim((string) ($extRes['data']['text'] ?? ''));
            } else {
                $_SESSION['flash_error'] = 'Định dạng tệp .' . $ext . ' chưa được hỗ trợ. Chỉ hỗ trợ .txt, .md, .pdf, .docx.';
                redirect('?page=home');
            }
        }

        if ($title === '') {
            $_SESSION['flash_error'] = 'Vui lòng nhập tiêu đề tài liệu.';
            redirect('?page=home');
        }
        if ($content === '') {
            $_SESSION['flash_error'] = 'Vui lòng dán nội dung văn bản hoặc chọn tệp hợp lệ có chứa chữ.';
            redirect('?page=home');
        }

        $docId = $docRepo->createDocument($title, $content, $sourceInfo, $usageRights);
        $reqId = 'req-' . bin2hex(random_bytes(8));
        $res = $sumRepo->generateOrRetryAutoSummary($docId, $reqId, $maxItems, $python, $docRepo);

        if (!$res['ok']) {
            $_SESSION['flash_error'] = $res['error'];
        } else {
            $_SESSION['flash_success'] = 'Đã tạo tài liệu và tóm tắt tự động thành công.';
        }
        redirect('?page=summary&id=' . (int) $res['summary_id']);
    }

    if ($action === 'summarize') {
        $docId = (int) ($_POST['document_id'] ?? 0);
        $reqId = trim((string) ($_POST['request_id'] ?? ''));
        $rawMax = trim((string) ($_POST['max_items'] ?? ''));
        $maxItems = ($rawMax !== '' && (int) $rawMax > 0) ? max(1, min(30, (int) $rawMax)) : null;
        if ($reqId === '') {
            $reqId = 'req-' . bin2hex(random_bytes(8));
        }

        $res = $sumRepo->generateOrRetryAutoSummary($docId, $reqId, $maxItems, $python, $docRepo);
        if (!$res['ok']) {
            $_SESSION['flash_error'] = $res['error'];
        } else {
            $_SESSION['flash_success'] = 'Đã tạo bản tóm tắt tự động.';
        }
        redirect($res['summary_id'] ? '?page=summary&id=' . (int) $res['summary_id'] : '?page=home');
    }

    if ($action === 'save_summary') {
        $summaryId = (int) ($_POST['summary_id'] ?? 0);
        $items = $_POST['items'] ?? [];
        $approve = ((string) ($_POST['approve'] ?? '0')) === '1';

        $newId = $sumRepo->saveEditedOrApproved($summaryId, is_array($items) ? $items : [], $approve);
        $_SESSION['flash_success'] = $approve ? 'Đã lưu và duyệt bản tóm tắt.' : 'Đã lưu bản nháp hiệu đính.';
        redirect('?page=summary&id=' . $newId);
    }

    if ($action === 'add_eval') {
        $docId = (int) ($_POST['document_id'] ?? 0);
        $summaryId = (int) ($_POST['summary_id'] ?? 0);
        $itemId = !empty($_POST['summary_item_id']) ? (int) $_POST['summary_item_id'] : null;
        $segId = !empty($_POST['expected_segment_id']) ? (int) $_POST['expected_segment_id'] : null;
        $issueType = (string) ($_POST['issue_type'] ?? 'missing_point');
        $note = trim((string) ($_POST['note'] ?? ''));

        if ($note !== '' && in_array($issueType, ['missing_point', 'ungrounded', 'wrong_source'], true)) {
            $sumRepo->addEvaluationNote($docId, $summaryId, $itemId, $segId, $issueType, $note);
            $_SESSION['flash_success'] = 'Đã lưu ghi nhận đánh giá.';
        } else {
            $_SESSION['flash_error'] = 'Vui lòng nhập nội dung ghi nhận đánh giá.';
        }
        redirect('?page=compare&id=' . $summaryId);
    }

    if ($action === 'update_document') {
        $docId = (int) ($_POST['document_id'] ?? 0);
        $title = trim((string) ($_POST['title'] ?? ''));
        $sourceInfo = trim((string) ($_POST['source_info'] ?? ''));
        $usageRights = trim((string) ($_POST['usage_rights'] ?? ''));
        if ($docId > 0 && $title !== '' && $usageRights !== '') {
            $docRepo->updateDocument($docId, $title, $sourceInfo, $usageRights);
            $_SESSION['flash_success'] = 'Đã cập nhật thông tin tài liệu.';
        } else {
            $_SESSION['flash_error'] = 'Tiêu đề và quyền sử dụng không được để trống.';
        }
        redirect('?page=home');
    }

    if ($action === 'delete_document') {
        $docId = (int) ($_POST['document_id'] ?? 0);
        if ($docId > 0) {
            $docRepo->deleteDocument($docId);
            $_SESSION['flash_success'] = 'Đã xóa tài liệu và các bản tóm tắt liên quan.';
        }
        redirect('?page=home');
    }

    if ($action === 'delete_summary') {
        $summaryId = (int) ($_POST['summary_id'] ?? 0);
        if ($summaryId > 0) {
            $sumRepo->deleteSummary($summaryId);
            $_SESSION['flash_success'] = 'Đã xóa bản tóm tắt.';
        }
        redirect('?page=home');
    }

    if ($action === 'delete_eval') {
        $noteId = (int) ($_POST['note_id'] ?? 0);
        $summaryId = (int) ($_POST['summary_id'] ?? 0);
        if ($noteId > 0) {
            $sumRepo->deleteEvaluationNote($noteId);
            $_SESSION['flash_success'] = 'Đã xóa ghi nhận đánh giá.';
        }
        redirect('?page=compare&id=' . $summaryId);
    }

    if ($action === 'enable_share') {
        $summaryId = (int) ($_POST['summary_id'] ?? 0);
        if ($summaryId > 0) {
            $tok = $sumRepo->enableShare($summaryId);
            $_SESSION['flash_success'] = $tok !== ''
                ? 'Đã tạo liên kết chia sẻ công khai.'
                : 'Chỉ bản tóm tắt Đã duyệt mới có thể tạo liên kết chia sẻ.';
        }
        redirect('?page=summary&id=' . $summaryId);
    }

    if ($action === 'disable_share') {
        $summaryId = (int) ($_POST['summary_id'] ?? 0);
        if ($summaryId > 0) {
            $sumRepo->disableShare($summaryId);
            $_SESSION['flash_success'] = 'Đã thu hồi liên kết chia sẻ.';
        }
        redirect('?page=summary&id=' . $summaryId);
    }
}

if ($action === 'export_json') {
    $id = (int) ($_GET['id'] ?? 0);
    $summary = $sumRepo->findSummaryWithItems($id);
    if (!$summary) {
        http_response_code(404);
        exit('Không tìm thấy bản tóm tắt.');
    }
    $document = $docRepo->findDocument((int) $summary['document_id']);
    header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="summary-' . $id . '.json"');
    echo json_encode([
        'document' => [
            'id' => (int) $document['id'],
            'title' => $document['title'],
            'source_info' => $document['source_info'],
            'usage_rights' => $document['usage_rights'],
        ],
        'summary_id' => (int) $summary['id'],
        'status' => $summary['status'],
        'items' => array_map(static fn (array $it): array => [
            'item_order' => (int) $it['item_order'],
            'content' => $it['content'],
            'has_evidence' => (bool) $it['has_evidence'],
            'segment_index' => $it['segment_index'] !== null ? (int) $it['segment_index'] : null,
            'source_segment' => $it['segment_content'],
        ], $summary['items']),
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

$flashError = $_SESSION['flash_error'] ?? null;
$flashSuccess = $_SESSION['flash_success'] ?? null;
unset($_SESSION['flash_error'], $_SESSION['flash_success']);

$render = static function (string $template, array $vars = []) use ($flashError, $flashSuccess, $pdo): void {
    extract($vars);
    $navSummaryId = !empty($summary['id']) ? (int) $summary['id'] : (int) $pdo->query('SELECT id FROM summaries ORDER BY id DESC LIMIT 1')->fetchColumn();
    $navShareToken = (!empty($summary['share_token']) && ($summary['status'] ?? '') === 'approved')
        ? (string) $summary['share_token']
        : (string) $pdo->query("SELECT share_token FROM summaries WHERE status = 'approved' AND share_token IS NOT NULL ORDER BY id DESC LIMIT 1")->fetchColumn();
    ob_start();
    require dirname(__DIR__) . '/templates/' . $template . '.php';
    $content = ob_get_clean();
    require dirname(__DIR__) . '/templates/layout.php';
};

if ($page === 'summary') {
    $id = (int) ($_GET['id'] ?? 0);
    if ($id <= 0) {
        $filterStatus = isset($_GET['status']) ? trim((string) $_GET['status']) : 'approved';
        $sql = 'SELECT s.id, s.origin, s.status, s.share_token, d.title, d.source_info
                FROM summaries s JOIN documents d ON d.id = s.document_id';
        $params = [];
        if ($filterStatus !== '' && $filterStatus !== 'all') {
            $sql .= ' WHERE s.status = :status';
            $params[':status'] = $filterStatus;
        }
        $sql .= ' ORDER BY s.id DESC';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $render('pick_list', [
            'pageTitle' => 'Chọn bản tóm tắt để hiệu đính',
            'listHeading' => 'Hiệu đính & Đối chiếu',
            'listSubtitle' => 'Chọn một bản tóm tắt bên dưới để kiểm tra đoạn nguồn, chỉnh sửa và duyệt.',
            'emptyMessage' => 'Không có bản tóm tắt nào phù hợp bộ lọc.',
            'targetPage' => 'summary',
            'filterStatus' => $filterStatus,
            'showStatusFilter' => true,
            'items' => $stmt->fetchAll(),
        ]);
        exit;
    }
    $summary = $sumRepo->findSummaryWithItems($id);
    if (!$summary) {
        $_SESSION['flash_error'] = 'Không tìm thấy bản tóm tắt.';
        redirect('?page=home');
    }
    $document = $docRepo->findDocument((int) $summary['document_id']);
    $segments = $docRepo->getSegments((int) $summary['document_id']);
    $allSummaries = $pdo->query('SELECT s.id, s.origin, s.status, d.title FROM summaries s JOIN documents d ON d.id = s.document_id ORDER BY s.id DESC')->fetchAll();
    $render('summary', [
        'pageTitle' => 'Hiệu đính: ' . $document['title'],
        'summary' => $summary,
        'document' => $document,
        'segments' => $segments,
        'allSummaries' => $allSummaries,
    ]);
    exit;
}

if ($page === 'compare') {
    $id = (int) ($_GET['id'] ?? 0);
    if ($id <= 0) {
        $filterStatus = isset($_GET['status']) ? trim((string) $_GET['status']) : 'approved';
        $sql = 'SELECT s.id, s.origin, s.status, s.share_token, d.title, d.source_info
                FROM summaries s JOIN documents d ON d.id = s.document_id';
        $params = [];
        if ($filterStatus !== '' && $filterStatus !== 'all') {
            $sql .= ' WHERE s.status = :status';
            $params[':status'] = $filterStatus;
        }
        $sql .= ' ORDER BY s.id DESC';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $render('pick_list', [
            'pageTitle' => 'Chọn bản tóm tắt để so sánh & đánh giá',
            'listHeading' => 'So sánh & Đánh giá',
            'listSubtitle' => 'Chọn một bản tóm tắt bên dưới để đối chiếu bản tự động với bản đã hiệu đính.',
            'emptyMessage' => 'Không có bản tóm tắt nào phù hợp bộ lọc.',
            'targetPage' => 'compare',
            'filterStatus' => $filterStatus,
            'showStatusFilter' => true,
            'items' => $stmt->fetchAll(),
        ]);
        exit;
    }
    $summary = $sumRepo->findSummaryWithItems($id);
    if (!$summary) {
        $_SESSION['flash_error'] = 'Không tìm thấy bản tóm tắt.';
        redirect('?page=home');
    }
    $document = $docRepo->findDocument((int) $summary['document_id']);
    $segments = $docRepo->getSegments((int) $summary['document_id']);
    $autoId = !empty($summary['parent_summary_id']) ? (int) $summary['parent_summary_id'] : ($summary['origin'] === 'auto' ? (int) $summary['id'] : 0);
    $autoSummary = $autoId > 0 ? $sumRepo->findSummaryWithItems($autoId) : null;
    $evaluationNotes = $sumRepo->getEvaluationNotes((int) $summary['id']);
    $referencePoints = $docRepo->getReferencePoints((int) $summary['document_id']);
    $allSummaries = $pdo->query('SELECT s.id, s.origin, s.status, d.title FROM summaries s JOIN documents d ON d.id = s.document_id ORDER BY s.id DESC')->fetchAll();

    $render('compare', [
        'pageTitle' => 'So sánh: ' . $document['title'],
        'summary' => $summary,
        'autoSummary' => $autoSummary,
        'document' => $document,
        'segments' => $segments,
        'evaluationNotes' => $evaluationNotes,
        'referencePoints' => $referencePoints,
        'allSummaries' => $allSummaries,
    ]);
    exit;
}

if ($page === 'share') {
    $token = trim((string) ($_GET['token'] ?? ''));
    if ($token === '') {
        $items = $pdo->query("SELECT s.id, s.origin, s.status, s.share_token, d.title, d.source_info FROM summaries s JOIN documents d ON d.id = s.document_id WHERE s.status = 'approved' AND s.share_token IS NOT NULL ORDER BY s.id DESC")->fetchAll();
        $render('pick_list', [
            'pageTitle' => 'Danh sách bản chia sẻ đã duyệt',
            'listHeading' => 'Bản chia sẻ đã duyệt',
            'listSubtitle' => 'Chọn một bản đã duyệt bên dưới để mở xem dưới góc nhìn người nhận.',
            'emptyMessage' => 'Chưa có bản tóm tắt nào được duyệt để chia sẻ.',
            'targetPage' => 'share',
            'items' => $items,
        ]);
        exit;
    }
    $summary = $sumRepo->findByShareToken($token);
    if (!$summary) {
        http_response_code(404);
        exit('Đường dẫn chia sẻ không hợp lệ hoặc bản tóm tắt chưa được duyệt.');
    }
    $document = $docRepo->findDocument((int) $summary['document_id']);
    $segments = $docRepo->getSegments((int) $summary['document_id']);
    $allApproved = $pdo->query("SELECT s.id, s.share_token, d.title FROM summaries s JOIN documents d ON d.id = s.document_id WHERE s.status = 'approved' AND s.share_token IS NOT NULL ORDER BY s.id DESC")->fetchAll();
    $render('share', [
        'pageTitle' => 'Bản chia sẻ: ' . $document['title'],
        'summary' => $summary,
        'document' => $document,
        'segments' => $segments,
        'allApproved' => $allApproved,
    ]);
    exit;
}

$filterStatus = isset($_GET['status']) ? trim((string) $_GET['status']) : 'approved';
$filterDocId = !empty($_GET['doc_id']) ? (int) $_GET['doc_id'] : null;
$allDocuments = $docRepo->listDocumentsWithSummaries();
$documents = $docRepo->listDocumentsWithSummaries(
    ($filterStatus !== '' && $filterStatus !== 'all') ? $filterStatus : null,
    $filterDocId
);

$render('home', [
    'pageTitle' => 'Quản lý tài liệu & Tóm tắt có dẫn nguồn',
    'allDocuments' => $allDocuments,
    'documents' => $documents,
    'filterStatus' => $filterStatus,
    'filterDocId' => $filterDocId,
]);
