<?php
class CollectionController extends Controller
{
    public function index(): void
    {
        $this->view('app/collections', [
            'title'      => 'Collections',
            'collections' => (new CollectionRepository())->listForUser($this->userId()),
        ], 'app');
    }

    public function create(Request $request): void
    {
        $v = Validator::make($request->input(), ['name' => 'required|min:2|max:120'])->validate();
        if ($v->fails()) {
            Flash::add('error', $v->firstError());
            Response::redirect(route('collections'));
        }
        (new CollectionRepository())->create($this->userId(), (string)$v->safe(['name'])['name']);
        Flash::add('success', 'Collection created.');
        Response::redirect(route('collections'));
    }

    public function addItem(Request $request, array $vars): void
    {
        $repo = new CollectionRepository();
        $collectionId = (int)($vars['id'] ?? 0) ?: (int)$request->input('collection_id', 0);
        $collection = $repo->findOwned($collectionId, $this->userId());
        if (!$collection) {
            Response::forbidden();
        }
        $asset = (new AssetRepository())->findOwned((int)$request->input('asset_id', 0), $this->userId());
        if (!$asset) {
            Flash::add('error', 'That image was not found in your gallery.');
            Response::redirect(route('collections'));
        }
        $repo->addItem((int)$collection['id'], (int)$asset['id']);
        Flash::add('success', 'Added to collection.');
        Response::redirect(route('asset.detail', ['id' => $asset['id']]));
    }

    public function delete(Request $request, array $vars): void
    {
        $repo = new CollectionRepository();
        if (!$repo->findOwned((int)$vars['id'], $this->userId())) {
            Response::forbidden();
        }
        $repo->deleteOwned((int)$vars['id'], $this->userId());
        Flash::add('success', 'Collection deleted.');
        Response::redirect(route('collections'));
    }
}
