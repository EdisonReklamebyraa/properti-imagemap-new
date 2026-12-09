<template>
    <div class="image-map-editor">
        <div class="grid gap-4 md:grid-cols-2">
            <div>
                <Label class="mb-1.5" :text="__('Image')" />
                <assets-fieldtype
                    handle="images"
                    :config="meta.images.config"
                    :meta="imagesMeta"
                    :value="value.images || []"
                    :read-only="isReadOnly"
                    @update:value="onImagesChanged"
                    @update:meta="imagesMeta = $event"
                />

                <Button
                    v-if="hasImages && !replacing && !isReadOnly"
                    class="mt-2"
                    size="sm"
                    :text="__('Replace Explorer Image')"
                    @click="replacing = true"
                />

                <div v-if="replacing" class="mt-2 rounded-lg border border-gray-200 p-3 dark:border-gray-700">
                    <div class="mb-1 flex items-center justify-between">
                        <Label :text="__('Pick the image to use instead')" />
                        <Button size="sm" variant="ghost" :text="__('Cancel')" @click="replacing = false" />
                    </div>
                    <Description class="mb-2" :text="__('The polygons already drawn will stay where they are.')" />
                    <assets-fieldtype
                        handle="replacement"
                        :config="meta.replacement.config"
                        :meta="replacementMeta"
                        :value="[]"
                        @update:value="onReplacementPicked"
                        @update:meta="replacementMeta = $event"
                    />
                </div>
            </div>

            <div>
                <Label class="mb-1.5" :text="__('Buildings')" />
                <relationship-fieldtype
                    handle="entries"
                    :config="meta.entries.config"
                    :meta="entriesMeta"
                    :value="value.entries || []"
                    :read-only="isReadOnly"
                    @update:value="onEntriesChanged"
                    @update:meta="entriesMeta = $event"
                />
            </div>
        </div>

        <div v-if="images.length" class="mt-6">
            <Label class="mb-1.5" :text="__('Editor')" />
            <div class="mb-2 flex gap-2">
                <Button
                    :variant="zoom ? 'primary' : 'default'"
                    :text="__('Forstørr område')"
                    @click="zoom = !zoom"
                />
                <Select
                    class="flex-1"
                    :options="imageOptions"
                    :model-value="selectedImage"
                    @update:model-value="selectedImage = $event"
                />
                <Combobox
                    class="flex-1"
                    searchable
                    :options="entryOptions"
                    :model-value="selectedEntry"
                    @update:model-value="selectedEntry = $event ?? 'showAll'"
                />
            </div>

            <svg-edit
                v-if="selectedImage"
                v-model:selected="selectedEntry"
                :polygons="polygons"
                :zoom-enabled="zoom"
                :images="images"
                :selected-image="selectedImage"
                @polygon-updated="updatePolygon"
                @zoom-updated="zoom = $event"
            />
        </div>
    </div>
</template>

<script>
import { FieldtypeMixin as Fieldtype } from '@statamic/cms';
import { Button, Combobox, Description, Label, Select } from '@statamic/cms/ui';
import SvgEdit from '../SvgEdit.vue';

export default {
    mixins: [Fieldtype],

    components: { Button, Combobox, Description, Label, Select, SvgEdit },

    data() {
        return {
            zoom: false,
            selectedEntry: 'showAll',
            selectedImage: null,
            replacing: false,
            // Image data for the editor: { id, url, label, width, height }.
            images: [],
            imagesMeta: this.meta.images.meta,
            replacementMeta: this.meta.replacement.meta,
            entriesMeta: this.meta.entries.meta,
        };
    },

    computed: {
        hasImages() {
            return (this.value.images || []).length > 0;
        },

        // Titles of the selected entries, from the relationship field's meta.
        entryTitles() {
            const titles = {};
            (this.entriesMeta?.data || []).forEach((item) => (titles[item.id] = item.title));
            return titles;
        },

        imageOptions() {
            return this.images.map((image) => ({ value: image.id, label: image.label }));
        },

        entryOptions() {
            return [{ value: 'showAll', label: __('Velg eiendom / vis alle') }].concat(
                (this.value.entries || []).map((id) => ({ value: id, label: this.entryTitles[id] || id })),
            );
        },

        // One item per entry and image: the stored one, or an empty polygon to draw.
        polygons() {
            return this.buildItems(this.value);
        },
    },

    mounted() {
        this.loadImages(this.value.images || []).then((images) => {
            this.images = images;
            this.selectedImage = images[0]?.id ?? null;
        });
    },

    methods: {
        /**
         * The assets fieldtype endpoint gives us the URL and alt text, but not the
         * dimensions, so read those from the image itself.
         */
        loadImages(ids) {
            if (!ids.length) {
                return Promise.resolve([]);
            }

            return this.$axios.post(cp_url('assets-fieldtype'), { assets: ids }).then((response) =>
                Promise.all(
                    response.data.map((asset) =>
                        this.naturalSize(asset.url).then(({ width, height }) => ({
                            id: asset.id,
                            url: asset.url,
                            label: asset.values?.alt || asset.basename || asset.id,
                            width,
                            height,
                        })),
                    ),
                ),
            );
        },

        naturalSize(url) {
            return new Promise((resolve) => {
                const image = new Image();
                image.onload = () => resolve({ width: image.naturalWidth, height: image.naturalHeight });
                image.onerror = () => resolve({ width: 0, height: 0 });
                image.src = url;
            });
        },

        onImagesChanged(ids) {
            const previousIds = this.value.images || [];
            const previousImages = this.images;

            const removed = previousIds.filter((id) => !ids.includes(id));
            const added = ids.filter((id) => !previousIds.includes(id));

            this.loadImages(ids).then((images) => {
                let items = this.value.items || [];

                // One image swapped for another: keep the polygons that are already drawn by
                // moving them onto the new assetId they are keyed by. Their points are stored
                // in the image's own pixel space, so rescale them to leave them where they are.
                if (removed.length === 1 && added.length === 1) {
                    const from = previousImages.find((image) => image.id === removed[0]);
                    const to = images.find((image) => image.id === added[0]);

                    items = items.map((item) =>
                        item.assetId !== removed[0]
                            ? item
                            : { ...item, assetId: added[0], polygon: this.rescalePolygon(item.polygon, from, to) },
                    );
                }

                this.images = images;
                this.selectedImage = images[0]?.id ?? null;
                this.saveItems({ ...this.value, images: ids, items });
            });
        },

        /**
         * Swap the image currently open in the editor for the one just picked, leaving any
         * other images in the field alone. Handing onImagesChanged a list where only that
         * one entry differs is what lets it carry the polygons across.
         */
        onReplacementPicked(ids) {
            if (!ids || ids.length !== 1) {
                return;
            }

            const replacement = ids[0];
            const images = this.value.images || [];
            const current = this.selectedImage || images[0];

            this.replacing = false;

            if (!current || images.includes(replacement)) {
                return;
            }

            this.onImagesChanged(images.map((id) => (id === current ? replacement : id)));
        },

        rescalePolygon(polygon, from, to) {
            if (!polygon || !from || !to || !from.width || !from.height || !to.width || !to.height) {
                return polygon;
            }

            const xFactor = to.width / from.width;
            const yFactor = to.height / from.height;

            if (xFactor === 1 && yFactor === 1) {
                return polygon;
            }

            return polygon
                .split(' ')
                .filter((point) => point !== '')
                .map((point) => {
                    const [x, y] = point.split(',');

                    return [Math.round(x * xFactor * 100) / 100, Math.round(y * yFactor * 100) / 100].join(',');
                })
                .join(' ');
        },

        onEntriesChanged(entries) {
            if (!entries.includes(this.selectedEntry)) {
                this.selectedEntry = 'showAll';
            }

            this.saveItems({ ...this.value, entries });
        },

        buildItems(value) {
            const existing = value.items || [];

            return (value.entries || []).flatMap((entryId) =>
                (value.images || []).map(
                    (assetId) =>
                        existing.find((item) => item.entryId === entryId && item.assetId === assetId) || {
                            entryId,
                            assetId,
                            label: this.entryTitles[entryId] || '',
                            polygon: '',
                        },
                ),
            );
        },

        // Save the value with `items` holding exactly one item per entry and image.
        saveItems(value) {
            this.update({ ...value, items: this.buildItems(value) });
        },

        updatePolygon({ entryId, assetId, polygon }) {
            // The editor reports the polygon of every entry it opens; only save actual edits.
            const current = (this.value.items || []).find((item) => item.entryId === entryId && item.assetId === assetId);
            if ((current?.polygon || '') === (polygon || '')) {
                return;
            }

            const items = this.buildItems(this.value).map((item) =>
                item.entryId === entryId && item.assetId === assetId ? { ...item, polygon } : item,
            );

            this.update({ ...this.value, items });
        },
    },
};
</script>
