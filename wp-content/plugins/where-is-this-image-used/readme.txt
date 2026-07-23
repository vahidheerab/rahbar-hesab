=== MediaMan - Where is this Image Used? ===
Contributors: meticulouschris
Tags: media library
Requires at least: 5.0
Tested up to: 6.8
Stable tag: 1.0.2
Requires PHP: 7.4
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html

Improve the default Media Library to see where your images are being used across your WordPress site.

== Description ==

Wondering if this image is even used on your site? Can it safely be deleted?

Or you need to update an image, but not sure which pages will be affected?

You're curious if you've used this image too many times...

With this plugin, when **choosing an image in the Media Library**, you'll see a section **"Where is it used"** in the image details on the right.

= Limitations =
This plugin scans the database for the image -- that means it will find the image when you've inserted it using the WordPress admin, such as:

* Content inside a Page/Post/Custom Post type
* Featured images
* ACF fields
* Site Icon (favicon)

That also means it WON'T find places where the image is used outside of the admin, such as:
* Code (PHP, HTML, CSS that you wrote that links directly to the image)
* Other websites that link to it
* The image used in your email signature

= Tested plugins that are compatible =
* ACF
* WooCommerce

Do you use a plugin that manages images on your site but this plugin doesn't see them? Let me know and I can figure out how to include those images in the search.

= Features =

* View where any image is used across your WordPress site
* Notes on where to look for the image so it's easier to find on the edit screen (Feature image? Page content? ACF field?)
* Quick links to edit and view the page contianing the image
* No configuration needed - just install and activate

= Use Cases =

* Find unused images that can be safely deleted
* Audit duplicate images so you can decide which one to keep
* Locate where specific images are being used
* Notice images that are over-used (pick a different image for some more variety)
* Identify orphaned images
* Track featured image usage

= How It Works =

1. Open the WordPress Media Library
2. Click on any image to view its details
3. Look for the "Where is it used" section in the image details sidebar (on bottom right)
4. See a list of all places where the image is used, with links to edit those pages

== Installation ==

1. Upload the `where-is-this-image-used` folder to the `/wp-content/plugins/` directory
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Open the Media Library and click on any image to see where it's used

== Frequently Asked Questions ==

= Does this plugin work with all image types? =

Yes, the plugin works with all image types supported by WordPress, including JPG, PNG, GIF, and WebP.

= Will this plugin slow down my site? =

No, the plugin only runs in the WordPress admin area and the list is generated asynchronously, after the dialog loads. Once you select an image and the image details are loaded on the right -- then it will begin generating the list of places where this image is used.

= Does it work with page builders? =

Yes, the plugin can detect images used in most page builders, including Gutenberg, Elementor, Divi, and others.

= Can I see where an image is used in themes or plugins? =

Currently, the plugin only shows usage within WordPress content (posts, pages, custom post types, etc.). Theme and plugin usage is not tracked.

== Screenshots ==

1. Where to find the image usage details when viewing an image from the Media Library.
2. Where to find the image usage details when inserting an image onto a page.

== Changelog ==

= 1.0.2 =
* Security improvements

= 1.0.1 =
* Minor visual enhancements

= 1.0.0 =
* Initial release

== Upgrade Notice ==
= 1.0.0 =
Initial release

== Privacy Policy ==

Where Image Used does not collect any personal data. It only scans your WordPress content to find where images are used within your site. 