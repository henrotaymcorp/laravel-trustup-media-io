<?php

namespace Henrotaym\LaravelTrustupMediaIo\Resources\Responses\Media\_Private;

use Henrotaym\LaravelTrustupMediaIo\Contracts\Responses\Media\_Private\MediaResponseContract;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use JsonSerializable;
use Override;

abstract class MediaResponse extends JsonResource
{
    /** @var MediaResponseContract */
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
        return $this->resource->toArray();
    }
}
