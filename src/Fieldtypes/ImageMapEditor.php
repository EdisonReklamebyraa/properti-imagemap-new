<?php

namespace Properti\Imagemap\Fieldtypes;

use Statamic\Facades\Entry;
use Statamic\Fields\Field;
use Statamic\Fields\Fieldtype;

class ImageMapEditor extends Fieldtype
{
    protected $icon = 'map-search';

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

    public function defaultValue()
    {
        return [
            'entries' => [],
            'items' => [],
            'images' => [],
        ];
    }

    /**
     * Config and meta for the nested asset and entry pickers, built the way the
     * publish form builds them for blueprint fields, so the Vue component can
     * render them without fetching anything first.
     */
    public function preload()
    {
        $value = $this->field->value() ?? [];

        $images = $this->assetsField('images')->setValue($value['images'] ?? []);
        $replacement = $this->assetsField('replacement', ['max_files' => 1]);
        $entries = $this->entriesField()->setValue($value['entries'] ?? []);

        return [
            'images' => [
                'config' => $images->toPublishArray(),
                'meta' => $images->fieldtype()->preload(),
            ],
            'replacement' => [
                'config' => $replacement->toPublishArray(),
                'meta' => $replacement->fieldtype()->preload(),
            ],
            'entries' => [
                'config' => $entries->toPublishArray(),
                'meta' => $entries->fieldtype()->preload(),
            ],
        ];
    }

    /**
     * Augment the data for front-end rendering, filtering out unpublished entries.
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
            fn ($id) => in_array($id, $publishedIds)
        ));

        if (! empty($value['items'])) {
            $value['items'] = array_values(array_filter(
                $value['items'],
                fn ($item) => in_array($item['entryId'] ?? null, $publishedIds)
            ));
        }

        return $value;
    }

    public function preProcess($data)
    {
        return array_merge($this->defaultValue(), is_array($data) ? $data : []);
    }

    public function process($data)
    {
        return $data;
    }

    private function assetsField(string $handle, array $config = []): Field
    {
        return new Field($handle, array_merge([
            'type' => 'assets',
            'container' => $this->config('container'),
            'mode' => 'grid',
            'allow_uploads' => true,
        ], $config));
    }

    private function entriesField(): Field
    {
        return new Field('entries', [
            'type' => 'entries',
            'collections' => $this->config('collections', []),
            'mode' => 'default',
        ]);
    }
}
