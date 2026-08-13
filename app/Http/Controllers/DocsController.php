<?php

namespace App\Http\Controllers;

use App\Support\EndpointGuide;
use Dedoc\Scramble\CacheableGenerator;
use Illuminate\Contracts\View\View;

/**
 * The hand-written half of the documentation. Scramble owns /docs and
 * /openapi.json; this is the guide that sits in front of them.
 */
class DocsController extends Controller
{
    /**
     * Every endpoint, grouped by how much use it gets.
     *
     * The generated reference has to list operations alphabetically. Someone
     * integrating for the first time needs them in the order they will call
     * them, with the price of each call attached.
     */
    public function endpoints(CacheableGenerator $generator, EndpointGuide $guide): View
    {
        $spec = $generator();

        return view('docs.endpoints', [
            'groups' => $guide->groups($spec),
            'version' => data_get($spec, 'info.version', config('scramble.info.version')),
            'baseUrl' => data_get($spec, 'servers.0.url', url('/')),
            'theme' => config('scramble.renderers.elements.theme', 'light'),
        ]);
    }
}
