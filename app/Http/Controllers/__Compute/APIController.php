<?php

namespace App\Http\Controllers\__Compute;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Helpers\APIServices\InvoiceService;

class APIController extends Controller
{

    protected $services = [
        'invoices'  => InvoiceService::class,
    ];

    protected function authorizeRequest(Request $request): void
    {
        if ($request->header('Authorization') !== 'The@pi007') {
            abort(Response::HTTP_METHOD_NOT_ALLOWED, 'Invalid authorization key');
        }
    }

    protected function service(string $resource)
    {
        if (! isset($this->services[$resource])) {
            abort(Response::HTTP_NOT_FOUND, "Resource \"{$resource}\" not found");
        }

        return app($this->services[$resource]);
    }

    public function index(Request $request, string $resource)
    {
        $this->authorizeRequest($request);
        return $this->service($resource)->list($request);
    }

    public function store(Request $request, string $resource)
    {
        $this->authorizeRequest($request);
        return $this->service($resource)->create($request);
    }

    public function update(Request $request, string $resource, $id)
    {
        $this->authorizeRequest($request);
        return $this->service($resource)->update($request, $id);
    }

    public function destroy(Request $request, string $resource, $id)
    {
        $this->authorizeRequest($request);
        return $this->service($resource)->delete($id);
    }
}