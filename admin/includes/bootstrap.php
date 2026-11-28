<?php
// admin/includes/bootstrap.php — nạp cấu hình chung, bắt buộc đăng nhập admin, các hàm tiện ích giao diện
require_once __DIR__ . '/../../config.php';

if (!isAdmin()) {
    header('Location: login.php');
    exit;
}

const PER_PAGE = 8;

function flash(?string $msg = null, string $type = 'ok'): ?array
{
    if ($msg !== null) { $_SESSION['admin_flash'] = ['msg' => $msg, 'type' => $type]; return null; }
    $f = $_SESSION['admin_flash'] ?? null;
    unset($_SESSION['admin_flash']);
    return $f;
}

function redirect(string $url): never { header('Location: ' . $url); exit; }

/** Yêu cầu POST hợp lệ (CSRF), nếu sai thì quay lại */
function requirePost(string $back): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrfValid()) {
        flash('Yêu cầu không hợp lệ hoặc phiên đã hết hạn, vui lòng thử lại.', 'err');
        redirect($back);
    }
}

function pageNum(): int { return max(1, (int) ($_GET['page'] ?? 1)); }

/** Giữ nguyên các tham số lọc, đổi tham số page */
function qs(array $over = []): string
{
    $q = array_filter(array_merge($_GET, $over), fn($v) => $v !== '' && $v !== null);
    return $q ? '?' . http_build_query($q) : '';
}

function renderPager(int $total, int $page, string $file): void
{
    $pages = (int) ceil($total / PER_PAGE);
    if ($pages <= 1) return;
    echo '<div class="pager">';
    for ($i = 1; $i <= $pages; $i++) {
        echo '<a href="' . h($file . qs(['page' => $i])) . '" class="' . ($i === $page ? 'on' : '') . '">' . $i . '</a>';
    }
    echo '</div>';
}

function badge(string $text, string $kind): string { return '<span class="badge ' . h($kind) . '">' . h($text) . '</span>'; }

function orderBadge(string $s): string
{
    return badge(AdminOrder::STATUS[$s] ?? $s, ['confirmed' => 'green', 'pending' => 'amber', 'cancelled' => 'red'][$s] ?? 'gray');
}

function payBadge(?string $s): string { return $s === 'paid' ? badge('Đã thanh toán', 'green') : badge('Chưa thanh toán', 'amber'); }

function deleteForm(string $action, int $id, string $confirm, string $extra = ''): string
{
    return '<form method="post" action="' . h($action) . '" class="inline" data-confirm="' . h($confirm) . '">'
        . csrfField() . '<input type="hidden" name="id" value="' . $id . '">' . $extra
        . '<button class="btn btn-danger btn-sm" type="submit">Xoá</button></form>';
}
