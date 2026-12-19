=== WP Banner ===
Contributors: andrusi4ka
Tags: parallax, layers, scroll, animation, wpbakery
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.7.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Banners drawn from layers that move as the page scrolls: a photo, a title and a cutout in front of it, for a sense of depth.

== Description ==

WP Banner adds a "WP Banner" menu (for administrators only) where you build scenes from layers and show them anywhere with `[wp_banner id="123"]`, the "WP Banner" block or the "WP Banner" WPBakery element. It works with any theme; with Woodmart it also offers its fonts, colours and container.

* Layers of images, titles, texts, buttons, shortcodes and overlays, the front one at the top of the list; drag a layer to change its depth, hide, duplicate or delete it from its row.
* The classic mountain effect: the photo at the back, a title in the middle, a transparent cutout of the same photo in front.
* Scroll animation, each behind a switch: horizontal and vertical travel, zoom, and the opacity a layer ends at. Image edges never show while the layers move.
* Animation, for each layer: motion of its own that runs by itself, as well as the scroll motion, from the moment the page loads or once the banner is in view: zoom (with its direction), fade, or a slide sideways or up and down; start and end and duration per device, a delay, back and forth / from the start / once, and its easing. Paused while the banner is off the screen.
* Entrance animation, for each layer: how it comes in, once — fading in, sliding in from a side or zooming into place — as the page loads or once the banner is in view; its duration, delay and easing. The Animation above (now Loop animation) is for motion that runs on.
* Text animation, for titles: the letters (or words) come in one after another, once — fading in, scattered from random heights, unfolding from their middle line, popping in or dropping from above, blurred if you like — in an order of your choice (left to right, right to left, from the middle, from both ends, random), with their duration, the interval between them, a delay and easing. Works with the title's Gradient and accent words; screen readers read the title whole.
* Follow the mouse, for each layer: on computers it moves a little with the pointer; front layers moving more than back ones add depth.
* Per device (desktop, tablet, mobile): position, scale, opacity, motion, image fit, the image itself and the text size; tablet and mobile follow the larger screen until given their own. Each slider resets to its default.
* Scene attributes: an Element ID and extra CSS classes on the banner's block.
* Image objects: an image that does not fill the scene (Fill the scene off), with its own Width and Height per device (Auto: its proportions), placed where you put it.
* Image position: the part of a photo kept in view where its layer crops it, with each device's crop shown.
* Text layers: paragraphs, headings and lists written in WordPress's editor (bold, italic, underline, colours, alignment, lists, links), with their font, size and width per device, colour and shadow.
* Rotation for each layer, per device; a turned photo that fills the scene grows so its corners never show.
* A name for each layer, the first field of its settings.
* Shortcode layers: another plugin's element (a slider…) by its shortcode, in its place among the layers, with its Width per device.
* Button layers: text, a link (also in a new window), Filled / Border / Underline, Square / Rounded / Round corners, preset sizes per device, colours; clickable on the banner.
* Overlay layers: a colour or a gradient shading the layers under it (e.g. the photo under the title), over the whole scene or a band of it (its container, a width and a height per device in %, px or vw / vh, its position); a blur of what is under it (frosted glass), per device; filters of what is under it, a rotation, a Loop animation (zoom or slide) and, as the page scrolls, travel, zoom and a fade out (for an overlay smaller than the scene).
* Gradient for an overlay (as in WP Swiper): linear or radial, up to ten colours with opacity.
* Container, for each layer: it lines up with the page's content (the theme's container: Woodmart's or a block theme's content width), a width of your own (per device), or the whole scene.
* Title: line breaks, heading (h1–h5; h2 by default), colour (with opacity and the theme's colours, as in WP Swiper), an accent colour for the words wrapped in <u></u> (as Woodmart's titles; the theme's primary colour by default), font (with Woodmart: its fonts in a list with a search box, Google fonts loaded with the banner), weight (the font's own weights), size and letter spacing per device, case, italic and a shadow.
* Scene height in px, vh, % or Auto (fills the parent column), per device.
* Placed by class: inside a row, column or block with the scene's class, the element becomes that block's background, as wide and tall as the block, behind its content.
* The WPBakery element lists the scenes, with "Edit scene" and "Add scene"; with Woodmart it is under "Theme elements".
* Undo and Redo in the editor (Ctrl + Z, Ctrl + Shift + Z); the scene's earlier versions under Revisions (WordPress 6.4 or later).
* Preview beside the settings, as on a desktop, tablet or phone (or a screen size of your own), turned sideways too, with a page under the banner and a scroll simulation.
* Shape layers: an SVG of several objects (strips, a torn edge…), each a window onto a photo layer (with filters of its own: colour over black and white, sharp over blurred), an image, a colour or gradient, or frosted glass; a border along its outline (inside, centre or outside), rounded corners for rectangles, a shadow, invert (a window cut out), opacity, an entrance animation (fade, its window sliding in, reveal from a side, zoom; on glass its blur comes in), a loop animation (its window drifting, zoom, fade) and its own travel as the page scrolls; the drawing fitted to the scene per device (cover, contain, stretch, or a custom size by height or width at its own position), its empty space trimmed if wanted. The whole Shape has an entrance animation, a loop animation, scroll motion and follows the mouse too: all its windows at once, what they show staying in place. Only the shapes of the SVG are kept: its scripts, styles and links are removed.
* Button icons: a Font Awesome Free icon (in the text colour) or an image of its own, left or right of the text, its size and gap per device; new icons from WP Banner → Settings → Icons.
* Filters for image layers: black and white, blur, brightness, contrast, saturation; for overlays the same, of the layers under them; each per device.
* Respects the visitor's reduced-motion setting.

Bundles [Plugin Update Checker](https://github.com/YahnisElsts/plugin-update-checker) 5 (MIT) and [Pickr](https://github.com/simonwep/pickr) 1.9.1 (MIT).

Reports to Relevant: once a day, and when one of Relevant's plugins is installed, updated, switched on or off or deleted, the site tells Relevant AS its address, its WordPress and PHP versions, the plugin's version and the newer one WordPress offers, how many users of each role have access, and the role (never the name) of the user behind the change; also what the plugin says of itself: its description, author, requirements, latest changes and the pictures of its README. This is how Relevant knows where a fix is needed. Relevant can ask the site to report or to update the plugin. Nothing runs on the site's own pages.

== Installation ==

1. Download `wp-banner.zip` from the latest release on https://github.com/Andrusi4ka/WP-Banner/releases.
2. In WordPress go to Plugins > Add New > Upload Plugin and upload the zip, then activate it.
3. Go to WP Banner > Add scene, add the layers and publish.
4. Add the "WP Banner" block (block editor) or element (WPBakery) and choose the scene, or paste the shortcode shown in the scene's "Shortcode" box into a page.

Deleting the plugin under Plugins removes its scenes and settings; the images stay in the media library.

== Changelog ==

= 1.7.0 =
* Reports to Relevant: the site tells Relevant AS which version of WP Banner it has and when it is installed, updated, switched on or off or deleted, so Relevant knows where an update is needed, and can update it from afar. No names are sent, only roles; what is sent is listed in the plugin's description. The banners work as before.
* Updates: the site reads one small file of the latest release instead of asking GitHub's API, which allows few requests from one server. No more "Could not determine if updates are available" (HTTP status code: 403) where many sites or plugins share a server. This update itself may still meet it once: try again an hour later.

= 1.6.0 =
* Padding and Margin for the whole scene (Scene settings → Size): Margin is room around the banner on the page; Padding is a safe area that titles, texts, buttons, shortcodes and image objects keep from the banner's edges, while photos filling it, overlays and shapes still go edge to edge. Per device.
* Overlays have Padding and Margin too: Margin moves the overlay's box (a 100% overlay becomes a frame), Padding draws its colour or gradient inside it.
* Developer mode shows Padding and Margin as a browser's inspector does: Padding green, Margin peach, with their sizes; the scene's safe area and Margin. Only what is chosen: the scene's data with Scene settings open, a layer's own when it is chosen.
* WPBakery's Backend editor marks a WP Banner element that is the background of its row or column (yellow, "background of .class").
* Placement: a "Generate and copy" button beside the class field gives the scene a class of its own and copies it; "Copy" once there is one.
* Padding, Margin, Border and Radius fields: emptied with Backspace they mean 0 (on tablet and mobile: the larger screen's), no need to type 0.
* "Clip layers to the banner" is now called "Overflow: hidden".

= 1.5.1 =
* Pulse in Firefox: the layer now grows evenly from its start size to its end size, as in Chrome and Safari. Before, it stayed small almost all the way and grew only once it had faded out, so the wave hardly showed.

= 1.5.0 =
* A new Loop animation, Pulse: the layer grows from its middle and fades out as it does, then begins again — e.g. an overlay with Radius 50% as a service area on a map. Its start and end size and duration per device; two copies with different Delays make waves one after another. For every layer but Shapes.

= 1.4.0 =
* Custom CSS for each scene (Scene settings → Custom CSS), in WordPress's code editor: write "selector" for the banner itself and the styles apply to this banner only, on the page and in the preview. Only administrators (those WordPress lets write their own code) can change it.
* A Shortcode layer covering the whole banner (Full width, Height 100%) no longer shows a thin line of the page at its edge: it reaches just past them, as a photo filling the banner does.

= 1.3.0 =
* Shortcode layers have a Height, per device (Size): Auto, as tall as their content (as before, and for layers saved before), or px, vh or % of the banner, the content stretched to it — e.g. an HTML block's row and its background filling the whole banner.
* A Shortcode layer's content keeps its own images: the banner's picture styles (size, fit, border, shadow, filters) no longer stretch the images inside it.
* No half pixel of the page at the banner's sides: a photo filling the banner now always reaches just past its edges, also at odd widths, 125% / 150% screen scaling and with reduced motion.

= 1.2.0 =
* Clip layers to the banner, per device (Scene settings → Size): switched off, the layers may go above and below the banner, over the blocks around it — e.g. a title moving out with the scroll. Its sides stay cut, so the page never scrolls sideways.
* Padding/Margin: the Padding field is now two boxes, one in the other. Margin is the room a layer keeps from its container's edges, per side and device, in px or %; its Position moves it within what is left. Each box has its own link; one switch turns both on.

= 1.1.0 =
* Attached to: a layer can follow another one. Place it where you want it and choose the layer: it stays there, and from then on it moves with that layer — as it scrolls, zooms, follows the mouse or grows taller (a title wrapping onto more lines). On a picture it keeps its spot on it, so a marker stays on its town however large the map is drawn.
* Move: drag the chosen layer right in the preview, on the device it shows.
* Show on: hide any layer on desktop, tablet or phone.
* Fill the scene per device: a photo can fill the scene on large screens and be a picture of its own size on phones.
* Insert into blocks by class per device: the banner can be a block's background on large screens and a block of its own on phones, switching as the screen changes.
* Images placed by their own size: Frame width Auto (as wide as the picture at its height, never wider than its container), and Width / Height named Frame width / Frame height.
* The Position window: Desktop / Tablet / Mobile buttons in its head; X or Y greyed where the layer fills its container that way; a place moved on one device no longer carried to another; attached layers drawn where they stand.

= 1.0.0 =
* Text animation for titles: the letters (or words) come in one after another, once — fading in, scattered from random heights, unfolding from their middle line, popping in or dropping from above — in the order you choose (left to right, right to left, from the middle, from both ends, random), with their duration, the interval between them, a delay, easing and blur. Works with the title's gradient and accent words; screen readers read the title whole; smooth in Chrome, Firefox and Safari.
* Buttons: a place of their own on tablets and phones.
* The Position window shows the scene as the site draws it, the layer being placed on top.
* Shape layers: Cover and Contain at a position of your choice.
* The preview keeps the screen size you typed for each scene (a new scene starts with the usual ones), uses the theme's text font (buttons no longer show in the browser's serif), and Update no longer shows a title whole before its entrance runs again.
* Safer: Shape SVGs only in UTF-8 (a DOCTYPE is refused however the file is encoded); the WP Banner block follows the WPBakery element right in WP Banner → Settings; a change in Woodmart's fonts can no longer stop the editor or the page.
* Tidier: unused shapes are removed after a week, at most once an hour; web fonts that arrive late are measured again; the editor checks every scene for a class already in use.

= 0.3.0 =
* Shape layers: an SVG's objects as windows onto a photo layer, an image, a colour or gradient, or frosted glass; a border along their outline, rounded corners for rectangles, a shadow, invert, opacity and filters; entrance, loop and scroll animation for each object and for the whole Shape; the drawing fitted per device (cover, contain, stretch, or a size and place of your own), its empty space trimmed if wanted.
* A new editor, as WP Swiper's: the layers as tiles across the top, a menu of each layer's blocks, the preview beside them.
* Entrance animation for each layer: fade, slide, zoom, from the banner's edge, flips and a turn.
* Layer names, rotation, padding, border and rounded corners; shadows for images, overlays, buttons and shortcodes.
* Filters per device: black and white, blur, brightness, contrast and saturation, for images, Shape objects, overlays (of what is under them) and shortcodes.
* Gradients for titles and buttons; icons for buttons (Font Awesome Free, or an image of your own); an eyedropper in the colour window where the browser has one.
* WP Banner → Settings: which roles may edit, add and delete scenes and use the WPBakery element; a newer icon list.
* A Developer mode in the preview: the scene's and the layers' boxes, sizes and distances.
* The block editor shows a scene that is not published yet, with a note; banners outside a page's content (widgets, templates) no longer show unstyled for a moment.
* Removed: export and import of scenes, the Decorative switch for images.

= 0.2.0 =
* Animation for each layer: zoom (with its direction), fade and slide, from the page's load or once the banner is in view, per device; paused off the screen.
* Follow the mouse: layers move a little with the pointer, for depth.
* Width for titles and texts, per device (Auto, %, px, vw).
* Decorative images, skipped by screen readers.
* Undo and Redo in the editor; revisions of a scene's settings (WordPress 6.4+).
* Duplicate, export and import scenes.
* The "WP Banner" block for the block editor.
* WPBakery's frontend editor: a banner added there moves at once.
* A gradient's direction shown as it is set; clearer help texts.
* Styles load in the page's head (no unstyled flash); a notice when a scene's settings cannot be saved.
* Without Woodmart, the title's accent words take a block theme's primary colour.

= 0.1.0 =
* Banners of layers that move as the page scrolls, with a visual editor and desktop, tablet and phone previews (a screen size of your own, turned sideways too).
* Layers: images (filling the scene, or objects with their own width and height), titles, texts (WordPress's editor), buttons, other plugins' shortcodes and overlays (a colour or a gradient, with blur).
* Titles: heading level, font from Woodmart's list, weight, size and letter spacing per device, case, italic, shadow, accent colour for words in <u></u>.
* Container for each layer (the theme's, a width of your own, or the whole scene) and a Position window that shows every device.
* Scene attributes: an Element ID and extra classes.
* Motion: travel, zoom and the opacity a layer ends at, each behind a switch; image edges kept out of view while layers move.
* Settings per device, tablet and mobile following the larger screen, with a reset beside each slider; an image of its own for tablet and phone.
* Placement by class: the element becomes the background of the row, column or block with the scene's class.
* WPBakery element with "Edit scene" and "Add scene"; under Woodmart's "Theme elements".
* Scene height in px, vh, % or Auto.
* Updates from GitHub releases; a "What's new" window after an update.
