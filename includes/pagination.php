<?php
function paginationData(int $totalRows, int $perPage = 4): array {
    $page = max(1, (int)($_GET['page'] ?? 1));
    $totalPages = max(1, (int)ceil($totalRows / $perPage));
    $page = min($page, $totalPages);
    return ['page' => $page, 'perPage' => $perPage, 'totalPages' => $totalPages, 'offset' => ($page - 1) * $perPage];
}

function paginationLinks(array $pagination): void {
    if ($pagination['totalPages'] <= 1) return;
    $params = $_GET; unset($params['page']);
    echo '<nav class="mt-3"><ul class="pagination justify-content-center mb-0">';
    for ($i = 1; $i <= $pagination['totalPages']; $i++) {
        $params['page'] = $i;
        $url = '?' . http_build_query($params);
        $active = $i === $pagination['page'] ? ' active' : '';
        echo '<li class="page-item' . $active . '"><a class="page-link" href="' . htmlspecialchars($url) . '">' . $i . '</a></li>';
    }
    echo '</ul></nav>';
}
