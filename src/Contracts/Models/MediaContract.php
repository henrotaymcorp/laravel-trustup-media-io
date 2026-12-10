<?php

namespace Henrotaym\LaravelTrustupMediaIo\Contracts\Models;

use Deegitalbe\LaravelTrustupIoExternalModelRelations\Contracts\Models\ExternalModelContract;
use Henrotaym\LaravelTrustupMediaIoCommon\Contracts\Models\_Private\HasDimensionsContract;
use Henrotaym\LaravelTrustupMediaIoCommon\Contracts\Models\ConversionContract;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Collection;

interface MediaContract extends Arrayable, ExternalModelContract, HasDimensionsContract
{
    public function getName(): ?string;

    public function setName(?string $name): MediaContract;

    public function getId(): int;

    public function setId(int $id): MediaContract;

    public function getUrl(): string;

    public function setUrl(string $url): MediaContract;

    public function getOptimized(): ConversionContract;

    public function setOptimized(ConversionContract $optimized): MediaContract;

    public function getUuid(): string;

    public function setUuid(string $uuid): MediaContract;

    public function hasConversions(): bool;

    /** @return Collection<int, ConversionContract> */
    public function getConversions(): Collection;

    /**
     * @param  Collection<int, ConversionContract>  $conversions
     */
    public function setConversions(Collection $conversions): MediaContract;

    public function getThumbnail(): ?ConversionContract;

    public function getConversion(string $name): ?ConversionContract;

    public function getCollection(): ?string;

    public function setCollection(?string $collection): MediaContract;

    public function hasCustomProperties(): bool;

    public function getCustomProperties(): array;

    public function setCustomProperties(array $customProperties): MediaContract;

    public function getAppKey(): ?string;

    public function setAppKey(?string $appKey): MediaContract;

    public function getModelType(): string;

    public function setModelType(string $modelType): MediaContract;

    public function getModelId(): string;

    public function setModelId(string $modelId): MediaContract;
}
