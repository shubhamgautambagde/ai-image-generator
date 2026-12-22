<?php
class AdminPlansController extends Controller
{
    public function index(): void
    {
        $this->view('admin/plans', [
            'title' => 'Plans & entitlements',
            'plans' => (new PlanRepository())->all(false),
        ], 'admin');
    }

    public function save(Request $request, array $vars): void
    {
        $v = Validator::make($request->input(), [
            'slug'          => 'required|max:40',
            'name'          => 'required|max:80',
            'price_monthly' => 'required',
            'currency_code' => 'max:3',
            'monthly_credits' => 'int',
            'max_dimension' => 'int',
        ])->validate();
        if ($v->fails()) {
            Flash::add('error', $v->firstError());
            Response::redirect(route('admin.plans'));
        }
        $price = (float)$request->input('price_monthly', 0);
        if ($price < 0) {
            Flash::add('error', 'Price cannot be negative.');
            Response::redirect(route('admin.plans'));
        }
        $data = [
            'id'              => (int)($vars['id'] ?? 0) ?: null,
            'slug'            => slugify((string)$request->input('slug')),
            'name'            => (string)$request->input('name'),
            'description'     => (string)$request->input('description', ''),
            'price_monthly'   => $price,
            'currency_code'   => strtoupper(substr((string)$request->input('currency_code', 'INR'), 0, 3)),
            'monthly_credits' => (int)$request->input('monthly_credits', 0),
            'max_dimension'   => max(256, (int)$request->input('max_dimension', 1024)),
            'enabled'         => $request->input('enabled') ? 1 : 0,
            'sort_order'      => (int)$request->input('sort_order', 0),
            'features'        => array_values(array_filter(array_map('trim', explode("\n", (string)$request->input('features', ''))))),
        ];
        (new PlanRepository())->save($data);
        AuditService::log('admin.plan_save', 'plan', $data['id'] ?? null, ['slug' => $data['slug']]);
        Flash::add('success', 'Plan saved.');
        Response::redirect(route('admin.plans'));
    }
}
