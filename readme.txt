=== Servitechnology WhatsApp Button ===
Contributors: crisorwen66ad9bab08
Tags: whatsapp, chat, floating button, messenger, contact
Requires at least: 6.0
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Premium floating WhatsApp button with intelligent collision detection. Automatically repositions itself if it detects other floating elements in the same area.

== Description ==

"Click to Chat by Servitechnology" provides a highly customizable and premium WhatsApp floating button for your WordPress site. Connect with your customers instantly!

### Key Features
*   **Intelligent Collision Detection**: The plugin uses a `MutationObserver` to scan the DOM for other sticky/fixed elements (like "Back to Top" buttons, cookie banners, or other chatbots) and automatically repositions the WhatsApp button to prevent overlapping.
*   **Customizable Appearance**: Change colors, sizes, and positions (bottom-left or bottom-right).
*   **Business Hours**: Optionally display the button only during specific working hours.
*   **Tooltip Bubbles**: Add a personalized call-to-action message next to the button.
*   **Pre-filled Messages**: Define a default text message that will be pre-loaded when the user opens the WhatsApp chat.
*   **Mobile Visibility Control**: Easily hide the button on mobile devices if needed.
*   **Independent Language System**: Force the plugin UI to display in English or Spanish independently from your site's default language.

== Installation ==

1. Upload the plugin files to the `/wp-content/plugins/servitechnology-whatsapp-button` directory, or install the plugin through the WordPress plugins screen directly.
2. Activate the plugin through the 'Plugins' screen in WordPress.
3. Use the 'Servitech WhatsApp' menu to configure the phone number and visual settings.

== Frequently Asked Questions ==

= Does it support WhatsApp Business? =
Yes. It uses the standard `wa.me` protocol, which works perfectly with both regular WhatsApp and WhatsApp Business accounts.

= How do I format the phone number? =
Enter the country code followed by your phone number, without any plus signs (+), spaces, or dashes. For example, if your number is `123456789` and your country code is `1`, enter `1123456789`.

= How does the collision detection work? =
The plugin calculates the height of other fixed elements in the same corner and applies a dynamic `transform: translateY()` to the WhatsApp button to stack them elegantly.

== Screenshots ==

1. Settings Panel - General Options and Preview
2. Diagnostics Tab - System configuration health check

== Changelog ==

= 1.1.0 =
* Security & sanitization: automatic digits-only phone normalization, strict whitelists for position/language/checkboxes, hex color fallback and size clamping (40-80px).
* Performance: debounced anti-collision engine scanning targeted DOM containers instead of `*`, plus cached language lookup in `gettext`.
* Improved business hours: now supports overnight schedules crossing midnight (e.g., 22:00 to 06:00).
* Unified plugin version metadata across header, constant and readme.

= 1.0.1 =
* Added independent ES/EN language selector and diagnostics improvements.

= 1.0.0 =
* Initial release.
