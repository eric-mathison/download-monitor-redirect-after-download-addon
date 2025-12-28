Manual testing checklist

1. Ensure Download Monitor plugin is installed and active.
2. Create a download item and upload a test file.
3. Edit the download: set a Redirect URL and Delay (e.g. https://example.com/thank-you, 3 seconds).
4. Insert the download into a page using the block or shortcode and publish.
5. Visit the page and click the download link:
   - A new tab should open and start the download (if 'Open in new tab' enabled).
   - The original page should redirect to the Redirect URL after the configured delay.
6. Try with pop-up blocker enabled (Chrome) to confirm fallback behavior.
7. Go to **Download Monitor → DLM Redirect** and change global settings (e.g., disable 'open in new tab'), then verify same-tab behavior.
8. Test without per-download Redirect URL to confirm no redirect occurs.
9. Test across Chrome, Firefox, Safari (and relevant mobile browsers).

Notes: Certain downloads (e.g., forcing content-disposition or direct file serving) depend on the file host; same-tab redirect may interrupt the download in some browsers.
