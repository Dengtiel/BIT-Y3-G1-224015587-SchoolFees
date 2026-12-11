<?php
declare(strict_types=1);

final class DashboardController extends Controller
{
    public function index(): void
    {
        $this->requireLogin();
        view('dashboard/index', [
            'title'      => 'Dashboard',
            'totals'     => (new Fee())->totals(),
            'students'   => (new Student())->count(),
            'monthTotal' => (new Payment())->sumThisMonth(),
            'recent'     => (new Payment())->recent(6),
        ]);
    }
}
