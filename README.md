# properti/imagemap

A Statamic 6 fieldtype (`image_map_editor`) for drawing a polygon per entry on
an image: the estate explorer of Properti sites. Pick one or more images and
the entries (e.g. plots), then draw each entry's outline on each image.

Stored as:

```yaml
images: ['assets::explorer.jpg']
entries: [<entry id>, ...]
items:
  - { entryId: <entry id>, assetId: 'assets::explorer.jpg', label: '101', polygon: 'x,y x,y ...' }
```

Polygon points are in the image's own pixel space. "Replace Explorer Image"
swaps the image and rescales the polygons to the new image's size.
Augmentation drops unpublished entries and their items.

## Development

The built CP script in `resources/dist` is committed, so sites need no build
step. After changing anything in `resources/js`:

```sh
composer install   # provides vendor/statamic/cms for the @statamic/cms imports
npm install
npm run build
```

Commit `resources/dist` with the change, then tag a release.
