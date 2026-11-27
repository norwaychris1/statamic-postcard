# Changelog

## 1.0.0

- First release.
- Draws a 1200 x 630 PNG for each entry with PHP GD and a bundled open font (Inter).
- Draws or refreshes the image when an entry is saved, for the collections you choose.
- Settings page in the control panel (colours, sizes, logo, image field, collections) with a preview.
- `{{ postcard:meta }}` Antlers tag and `<x-postcard-meta :id="$id" />` Blade component for the og:image and twitter:image tags.
- `php please postcard:generate` for entries that already exist.
- Removes an entry's image when the entry is deleted.
