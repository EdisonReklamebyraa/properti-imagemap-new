<?php

namespace R8edge\Imagemap\Fieldtypes;

use Statamic\Facades\Entry;
use Statamic\Fields\Fieldtype;

class ImageMapEditor extends Fieldtype
{
    protected function configFieldItems(): array
    {
        return [
            'container' => [
                'display' => __('Container'),
                'instructions' => __('statamic::fieldtypes.assets.config.container'),
                'type' => 'asset_container',
                'max_items' => 1,
                'mode' => 'select',
                'width' => 50,
            ],
            'collections' => [
                'display' => __('Collections'),
                'type' => 'collections',
                'mode' => 'select',
            ],
        ];
    }

    /**
     * The blank/default value.
     *
     * @return array
     */
    public function defaultValue()
    {
        return [
            'entries' => [],
            'items' => [],
            'image' => null,
        ];
    }

    /**
     * Augment the data for front-end rendering, filtering out unpublished entries.
     *
     * @param mixed $value
     * @return array|mixed
     */
    public function augment($value)
    {
        if (empty($value['entries'])) {
            return $value;
        }

        $publishedIds = Entry::query()
            ->whereIn('id', $value['entries'])
            ->where('published', true)
            ->get()
            ->pluck('id')
            ->all();

        $value['entries'] = array_values(array_filter(
            $value['entries'],
            fn($id) => in_array($id, $publishedIds)
        ));

        if (!empty($value['items'])) {
            $value['items'] = array_values(array_filter(
                $value['items'],
                fn($item) => in_array($item['entryId'] ?? null, $publishedIds)
            ));
        }

        return $value;
    }

    /**
     * Pre-process the data before it gets sent to the publish page.
     *
     * @param mixed $data
     * @return array|mixed
     */
    public function preProcess($data)
    {
        return $data;
    }

    /**
     * Process the data before it gets saved.
     *
     * @param mixed $data
     * @return array|mixed
     */
    public function process($data)
    {
        return $data;
    }
}
