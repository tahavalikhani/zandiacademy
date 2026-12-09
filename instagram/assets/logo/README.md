# Logo files

Copied from the website's own files in this repository on 9 December 2026.
Nothing here is redrawn: every path and number is copied from the files below.

| File | What it is | Source |
| --- | --- | --- |
| badge.svg | The navy rounded-square badge: white z, red dot, on Nuit #0E1B3A. Vector, scales to any size. | ../../../assets/favicon.svg (from the logo pack, unchanged) |
| mark.svg | The ز / Z mark alone, no tile: navy stroke, red dot | the inline SVG in zandi_logo(), ../../../inc/template-tags.php. Geometry and viewBox unchanged; coloured with the pack's Encre #1D2E5C and Rouge #DC3327. |

Notes
- The badge uses a heavier stroke (16) than the mark (13): it is the pack's small-size version, which matters for a profile picture shown at about 110 px.
- The viewBox of mark.svg is tight to the round caps. It carries overflow="visible"; when rendering it, leave padding around it.
- The full logo export (about 88 files) is not in this repository; only the favicon set was installed. The SVGs are enough for every size. Ask Shima for the export only if a specific file from it is needed.
