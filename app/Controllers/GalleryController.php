<?php
class GalleryController extends Controller
{
    public function index(Request $request): void
    {
        $repo = new AssetRepository();
        $page = max(1, (int)$request->query('page', 1));
        $limit = 24;
        $offset = ($page - 1) * $limit;
        $filters = [
            'q'        => trim((string)$request->query('q', '')),
            'favorite' => $request->query('favorite') ? 1 : 0,
            'aspect'   => (string)$request->query('aspect', ''),
            'style'    => (string)$request->query('style', ''),
        ];
        $filters = array_filter($filters, fn($v) => $v !== '' && $v !== 0);
        $rows = $repo->gallery($this->userId(), $filters, $limit, $offset);
        $total = $repo->countGallery($this->userId(), $filters);
        $this->view('app/gallery', [
            'title'   => 'Private gallery',
            'assets'  => $rows,
            'total'   => $total,
            'page'    => $page,
            'pages'   => (int)ceil($total / $limit),
            'filters' => $filters,
            'styles'  => StudioController::STYLES,
            'aspects' => StudioController::ASPECTS,
        ], 'app');
    }

    public function detail(Request $request, array $vars): void
    {
        $repo = new AssetRepository();
        $asset = $repo->findOwned((int)$vars['id'], $this->userId());
        if (!$asset) {
            Response::forbidden();
        }
        $job = (new JobRepository())->find((int)$asset['job_id']);
        $this->view('app/asset-detail', [
            'title'       => 'Image #' . $asset['id'],
            'asset'       => $asset,
            'job'         => $job,
            'variants'    => $repo->variantsOf((int)$asset['id']),
            'events'      => (new ModerationRepository())->eventsForAsset((int)$asset['id']),
            'collections' => (new CollectionRepository())->listForUser($this->userId()),
        ], 'app');
    }
}
