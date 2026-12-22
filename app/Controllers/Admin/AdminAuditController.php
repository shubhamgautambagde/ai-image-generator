<?php
class AdminAuditController extends Controller
{
    public function index(Request $request): void
    {
        $filters = [
            'action'  => trim((string)$request->query('action', '')),
            'user_id' => (int)$request->query('user_id', 0) ?: null,
        ];
        $filters = array_filter($filters, fn($v) => $v !== null && $v !== '');
        $this->view('admin/audit', [
            'title'   => 'Audit log',
            'entries' => (new AuditRepository())->list($filters, 50, 0),
            'filters' => $filters,
        ], 'admin');
    }
}
