<?php

namespace App\Http\Resources\Collections;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class BaseResourceCollection extends ResourceCollection
{
    protected string $resourceClass;
    protected array $extra;

    public function __construct($resource, string $resourceClass, array $extra = [])
    {
        parent::__construct($resource);

        $this->resourceClass = $resourceClass;
        $this->extra = $extra;
    }

    public function toArray($request): array
    {
        $resourceClass = $this->resourceClass;

        $result = [
            'status'  => true,
            'code'    => 200,
            'message' => 'Success',
            'total'   => $this->collection->count(),
            'data'    => $resourceClass::collection($this->collection),

        ];

        if (!empty($this->extra)) {
            $result['meta'] = $this->extra;
        }

        return $result;
    }
}
