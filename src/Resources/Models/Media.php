<?php

namespace Henrotaym\LaravelTrustupMediaIo\Resources\Models;

use Henrotaym\LaravelTrustupMediaIo\Contracts\Transformers\Models\MediaTransformerContract;
use Henrotaym\LaravelTrustupMediaIo\Models\Media as MediaModel;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use JsonSerializable;
use Override;

class Media extends JsonResource
{
    /** @var MediaModel */
    public $resource;

    /**
     * Transform the resource into an array.
     *
     * @param  Request  $request
     * @return array|Arrayable|JsonSerializable
     */
    #[Override]
    public function toArray($request)
    {
        /** @var MediaTransformerContract */
        $transformer = app()->make(MediaTransformerContract::class);

        return $transformer->toArray($this->resource);
    }
}
