import ImageMapEditor from './components/fieldtypes/ImageMapEditor.vue';

Statamic.booting(() => {
    Statamic.$components.register('image_map_editor-fieldtype', ImageMapEditor);
});
