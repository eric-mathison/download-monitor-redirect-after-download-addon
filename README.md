# Download Monitor - Redirect After Download

Adds per-download redirect URL + delay to Download Monitor downloads. Also adds a global settings page under the Download Monitor menu where admins can toggle "open in new tab" and set a global default delay.

Installation

1. Upload the `dlm-redirect-after-download` folder to `wp-content/plugins/`.
2. Activate the plugin in WordPress admin.
3. Go to **Download Monitor → DLM Redirect** to configure global behavior.
4. Edit a download in Download Monitor and enter a **Redirect URL** and **Delay (seconds)** in the sidebar meta box.

Notes

- The plugin opens downloads in a new tab by default (configurable). This helps ensure the download starts before the current page is redirected.
- Browsers or pop-up blockers may affect behavior; test across Chrome, Firefox and Safari.

License: MIT
