# Image Enhancer

Checks newly uploaded image assets for quality issues such as blur, noise, motion blur, and poor sharpness. The plugin sends the image to OpenAI for analysis and can notify users when the returned quality score is below the configured threshold. Enhanced replacement images and one-off custom edits can be generated with OpenAI, Grok Imagine, or Google Nano Banana. Control-panel editors can also turn an image into a downloadable video without changing the asset.

## Requirements

Image Enhancer 3 requires Craft CMS 5.11.0 or later (within Craft 5), and PHP 8.2 or later (within PHP 8).

### Upgrading from 2.x

Version 3.0.0 removes Craft 4 support. Keep Image Enhancer 2.x on Craft 4. Upgrade the application to PHP 8.2+ and Craft 5.11.0+ first, then update this plugin to `^3.0`, run `php craft up`, restart queue workers, and reload the control panel. Existing settings, runtime prompt overrides, assets and relations are retained; the 3.0.0 release adds no schema migration (3.3.0 adds the MCP request table). The Craft minimum also avoids the older SVG Sanitizer 0.22 dependency line.

You need an OpenAI API key to analyze images. AI enhancement also requires an API key for the selected enhancement provider.

## MCP image tools

Image Enhancer 3.3 adds optional MCP discovery, queued enhancement and read-only status tools. Agents can produce exact-size separate assets and attach them to explicitly selected unpublished drafts, with permission checks, conflict detection and idempotent retries. The operation `enhance` does what the Enhance button does: it uses the site's own enhancement prompt and tuning levels to make a picture clearer without changing what is in it, and keeps the picture's ratio. To get a clearer picture in another ratio, change the ratio with `crop` or `generative_expand` and run `enhance` on the result. See [MCP configuration, examples and limitations](docs/mcp-image-enhancement.md). Updating to 3.3 requires `php craft up` and a queue-worker restart. MCP responses distinguish the durable `operationId` from the actual Craft `queueJobId`; legacy `requestId`/`jobId` aliases remain supported. Read-only status separates native queue execution/progress from image checkpoints and draft attachment outcomes. Missing queue rows never imply successful output. Provider failures include redacted rejection details and request IDs, plus model and image-size context, in both MCP status and Craft queue details. Craft GC compacts completed request details after 30 days while preserving idempotency/provenance and recoverable work.

### The queue must run as the website's system user

Image operations keep their results in `storage/image-enhancer`, a folder only its owner may open. When the queue runs as another system user than the website (for example `php craft queue/listen` started from your own shell), it cannot write there. The operation then fails before the provider is called, with a message that names the folder and the system user. Run the queue as the website's user, for example `sudo -u www-data php craft queue/listen`, and submit the operation again.

## Permissions

Non-admin users need the **Image Enhancer → Use AI image tools** permission (`craft-image-enhancer:use-ai-tools`) to use the Enhance modal, the upload requirement assistant, and the AI action endpoints. Grant it to the relevant user groups after upgrading to 1.20.0. Replacing a file with a kept preview additionally requires Craft's own **Replace files** (and, for other users' uploads, **Replace files uploaded by other users**) permission on the volume. The notification test actions and runtime settings are admin-only.

## Configuration

Configure the plugin from the Craft control panel plugin settings.

### General

- **Run quality check on upload**: Admins can turn upload analysis on or off from **Utilities → Image Enhancer**. This runtime toggle is stored in the database instead of project config, so it can be changed directly on production without a code deploy.
- **Runtime prompt overrides**: Admins can override the AI enhancement prompt and face blur detection prompt from **Utilities → Image Enhancer**. The **Edit Enhance prompt** link below the Enhance button in the Image Enhancer window opens that field in a new tab (shown only to users who can open the utility). Leave an override empty to use the plugin settings/default prompt. These overrides are stored in the database and take effect immediately on production.

### ChatGPT

- **ChatGPT API Key**: Your OpenAI API key, entered directly or selected from an environment variable.
- **ChatGPT Prompt**: The prompt used to evaluate each image.
- **ChatGPT Model**: Choose a fixed OpenAI model, or select **Latest available model**.
- **Language of the ChatGPT result**: The language used for the returned reason.

When **Latest available model** is selected, the plugin fetches the available OpenAI models for the configured API key and uses the newest supported GPT model it can find. When a fixed model is selected, the plugin sends that exact model string to OpenAI.

### Notifications

- **Threshold**: Notifications are sent when the returned score is below this value.
- **Slack**: Enable Slack notifications and configure a Slack bot token and channel.
- **Email**: Enable email notifications to send the result to the author, with an optional CC recipient.
- **Debug logging**: Writes `ImageEnhancer DEBUG` lines to Craft's `web.log` while queue jobs run.
- **Test notifications**: Send a Slack or email test notification directly from the settings page.

Only the OpenAI API key is required to run the analysis. Slack and email can be configured independently.
When enhancement is enabled, Slack notifications include a compact article, author, action, and image link summary.
Slack notifications can be sent through a webhook URL or through a bot token and channel. If a webhook URL is configured, it is used first.

### Enhancement

Enhancement runs only when an image score is below the notification threshold.

- **Disabled**: Analyze and notify only.
- **Imagick safe optimization**: Creates a locally enhanced version. This uses Imagick to improve clarity, sharpen the image, optionally upscale smaller images to the configured max width, strip metadata, and rewrite JPEG/PNG output without changing scene context.
- **AI enhancement**: Creates a provider-generated edit using OpenAI, Grok Imagine, or Google Nano Banana. The AI face handling setting controls whether AI enhancement is allowed for images with visible faces, or whether those images fall back to Imagick safe optimization.
- **AI image provider**: Choose the provider used for AI enhancement. OpenAI uses the ChatGPT API key from the ChatGPT tab. Grok Imagine and Google Nano Banana use their own API key fields. **Choose in frontend** lets editors choose the provider and model in the control-panel Enhance modal.
- **AI tuning levels**: Use simple 1-10 settings for clarity/detail, contrast/depth, color intensity, and noise/artifact cleanup. The selected levels are added to the image prompt so editors can choose a more colorful/contrasty result or a softer, more restrained result.
- **AI enhancement prompt**: Controls the default prompt used by all AI enhancement providers. This is stored in project config and can be overridden at runtime from the Utility screen. The default prompt removes overlays that are not part of the real scene (captions, subtitles, lower thirds, logos, watermarks, channel bugs, stickers, screenshot interface elements) and keeps text and logos that physically exist in the scene. A saved copy of an earlier default prompt follows the new default automatically; a prompt you wrote yourself is never replaced.
- **Quick actions**: One-click edits, separate from Custom edit: remove logos & watermarks, remove text & captions, remove screenshot UI, remove background people, clean up clutter, reduce glare & reflections, fix lighting, restore old photo and soft background blur. Pick one or more and apply them; no free text is involved. They follow the same queued preview and approval workflow.
- **Custom edits**: Editors enter a one-off instruction such as `Flip the image horizontally` or `Remove all persons`. A custom edit replaces the standard conservative enhancement prompt for that request, then follows the same queued preview and approval workflow. The prompt is limited to 4,000 characters.
- **Create Video**: Editors can animate the current image with optional motion instructions. They choose Google Gemini Omni Flash or an available Grok Imagine video model before queueing a 720p MP4, and the browser remembers that video provider/model choice. The result is offered as a protected download and never creates, relates, or replaces a Craft asset.
- **Face blur detection prompt**: Controls the default prompt used by the **Blur faces** action to detect face/head boxes. The API only returns boxes; Imagick applies the anonymization locally. This is stored in project config and can be overridden at runtime from the Utility screen.
- **Enhancement trigger**: Choose whether enhancement runs only when the quality score is below the threshold, or always runs immediately and skips the quality check.
- **Enhanced image handling**: Choose whether the enhanced file replaces the original asset, or is added next to the original asset for manual review.

Imagick safe optimization requires the PHP Imagick extension. AI enhancement requires an API key for the selected provider. Face detection for the optional safe fallback uses the configured ChatGPT/OpenAI model before deciding whether generative image editing is safe to run. If safe fallback is enabled and no OpenAI key is available for face detection, the plugin uses Imagick safe optimization. The default AI prompt is tuned for clearer results while forbidding identity changes, facial reconstruction, and invented detail; saved settings that are empty or still use a previous default are upgraded to this prompt automatically.
AI-enhanced replacements are cropped back to the original asset dimensions so the original field ratio is retained without white padding.

### Enhancement Provider Setup

#### OpenAI

1. Create an API key in the OpenAI platform dashboard.
2. Enter it in **Settings → ChatGPT → ChatGPT API Key**.
3. In **Enhancement**, set **AI image provider** to **OpenAI**.
4. Choose an OpenAI image model, for example `gpt-image-2.5-sunburst` or `gpt-image-2.5-flare`.

The same OpenAI key is used for quality analysis, face detection fallback, and OpenAI image enhancement.

OpenAI model options are loaded from the [Models API](https://developers.openai.com/api/reference/resources/models/methods/list) using the saved API key and cached in Craft for **15 minutes**. The settings page and control-panel editor share this list, and request validation uses the same options. New `gpt-image-*` models appear automatically when returned for your account, including dated snapshots; the `chatgpt-image-latest` alias is also supported. The selected model ID is sent unchanged to the image editing API. The ChatGPT settings selector reuses the cached discovery response.

With no key, an unavailable API, or no compatible models returned, the selector uses built-in fallback options, including GPT Image 2.5 Sunburst and Flare. Your saved compatible model stays selectable even if it is absent from discovery. Failed lookups are also cached for 15 minutes to avoid repeated delays. Fallback options do not guarantee model access for your account. After saving a new API key, reload settings; changing the resolved key uses a separate cache entry. An unchanged key picks up new models on the next page load after cache expiry (or after clearing Craft's data cache).

API key fields support Craft environment-variable references. Add keys to `.env`, for example `OPENAI_API_KEY=sk-...`, and select `$OPENAI_API_KEY` from the field suggestions. The saved project config contains only the environment-variable reference; Craft resolves the key when making API requests. The xAI and Google fields work the same way.

#### Grok Imagine / xAI

1. Create an xAI API key in the xAI console.
2. In **Enhancement**, set **AI image provider** to **Grok Imagine (xAI)**.
3. Enter the key under **Enhancement → Video generation and shared credentials → xAI API key**.
4. Choose `grok-imagine-image-2.0`, `grok-imagine-image`, `grok-imagine-image-quality`, or `grok-imagine-image-pro` (an alias of Quality). These options are also available in the editor when **Choose in frontend** is enabled. Existing installations keep their selected model.

Grok Imagine enhancement uses xAI's image editing API with the source image sent as a base64 data URI.
The same xAI key makes Grok Imagine available in the control-panel **Create Video** selector, regardless of the selected still-image provider.

#### Google Nano Banana

1. Create a Gemini API key in Google AI Studio.
2. Enter the key under **Enhancement → Video generation and shared credentials → Google AI API key**. This field remains visible because it is also used by **Create Video**.
3. For Google image enhancement, set **AI image provider** to **Google Nano Banana**.
4. Choose a Nano Banana model:
   - `gemini-3.1-flash-image` for Nano Banana 2.
   - `gemini-3-pro-image` for Nano Banana Pro.
   - `gemini-2.5-flash-image` for the original Nano Banana model.

Google enhancement uses the Gemini `generateContent` image API with the source image sent inline as base64 data.

The control-panel **Create Video** action lets the editor choose a separately configured video provider and model. Google sends the source image and optional instructions to `gemini-omni-1.1-flash`; xAI supports `grok-imagine-video-1.5` and `grok-imagine-video`. Only providers with configured API keys are offered when at least one key is available. The chosen pair is remembered in the browser for the next request. Generated MP4 files remain in protected temporary storage while available for download; choosing **Done** removes them immediately. See Google's [Gemini Omni Flash video documentation](https://ai.google.dev/gemini-api/docs/omni) and xAI's [image-to-video documentation](https://docs.x.ai/developers/model-capabilities/video/image-to-video) for access, safety restrictions, and billing details.

#### Editor provider choice

1. Add API keys for every provider editors should be allowed to use.
2. In **Enhancement**, set **AI image provider** to **Choose in frontend**.

When this mode is enabled, the settings page shows all provider API key and model fields, and the control-panel modal shows provider and model selectors. Requests are validated against the known provider/model options before a queue job is created.

### Control Panel Asset Fields

The plugin adds a compact **Enhance** button for JPEG, PNG and still WebP assets in enabled Craft asset fields. It opens a resizable image editor with light and dark workspace themes, a tool rail, a layer list, and a transform inspector.

- The **Layers** / **AI tools** tab you click is remembered in this browser across editor sessions and page reloads. AI results return to your chosen tab; automatic processing/tool switches do not change that preference.
- Switch themes with the sun button in the editor header. Your choice is remembered in this browser; dark remains the default. Theme changes do not affect exported image pixels.
- Compare the original image with the current composition using the comparison button beside Undo. After an AI result, comparison stays open until you choose **Done**, toggle comparison off, or select a drawing tool/layer. Drag the range slider or use its arrow/Home/End keys. The comparison includes your layers; after a format change the original fits inside the new dimensions without stretching.
- Draw rectangles, ellipses, and local pixelated blur regions; add text and PNG/JPEG/WebP image layers.
- Drag layers to move them or use the inspector for exact position, size, rotation, color, and opacity. Drag the corner handle to resize; hold Shift to preserve proportions.
- Duplicate, reorder, hide, lock, or delete layers, with undo/redo for document changes. Blur affects the image and visible layers beneath it.
- Zoom, fit, pan, maximize, or drag the bottom-right corner to resize the modal. Drag the left edge of the side panel to make it wider or narrower (arrow keys work when the edge is focused; double-click resets it); the width is remembered in the browser. Keyboard shortcuts include V/H/R/O/T/B for tools, arrows to nudge (Shift for 10 pixels), and Cmd/Ctrl+Z, Shift+Z, D, and S for undo, redo, duplicate, and save.
- **Download image** exports the current composition. **Save image** flattens it into the original JPEG, PNG or WebP format and replaces the existing Craft asset file. Asset IDs and relations are preserved; dimensions change only when you apply a new format. Layers are temporary and are not retained after saving or closing.

The **AI tools** tab supports enhancement, quick actions, custom edits, automatic face blur and format changes in the same editing session. Each completed result becomes the current base image automatically; the next AI edit uses that result. Shapes, text, imported images and local blur layers remain editable above it. **Undo/Redo** steps through AI results, layer edits and format changes, restoring canvas dimensions and choosing the base image for the next AI operation. The original asset stays unchanged until you click **Save image** once to flatten and save the complete composition. Failed or canceled operations retain the previous composition. Video results remain download-only and require saving pending image edits first.

Local drawing and composition need no provider API key. The editor accepts base images up to 24 megapixels and 8192 pixels per edge, up to 40 layers, and imported image files up to 10 MB/24 megapixels each. Flattened saves are limited to 25 MB; PHP and the web server must permit that upload size (`upload_max_filesize`, `post_max_size`, and the request-body limit). No database migration or frontend build step is required for 2.0.0 or 2.1.0.

The editor streams the source through an authenticated, uncached endpoint and checks Craft's asset and replacement permissions on every save. Invalid uploads, running operations, and stale asset versions are rejected while the edits remain in the modal. Closing with unsaved changes asks for confirmation. The invalid-upload assistant keeps its dedicated repair workflow and field-requirement details.

If **AI image provider** is set to **Choose in frontend**, the modal also shows provider and model selectors and remembers the last selected combination in the browser.

The **Quick actions** button opens a set of toggle buttons with ready-made edits. Select one or more and click **Apply quick action**; the selected instructions are sent in the listed order. Hover a quick action to see its full instruction; each asks the provider to change only what it describes. The **Custom edit** button is separate and accepts only your own one-off generative instruction; quick actions and custom text are never combined in one request. Both use the selected provider and model. Prompts stay in the open modal so a failed or canceled request can be adjusted and retried, but they are not stored in browser persistence or returned by the status endpoint. The queue job retains the prompt while it is needed to execute or retry the request.

The **Blur faces** action uses the ChatGPT/OpenAI API key to detect face/head bounding boxes and then applies a fragmented oval anonymization mask locally with Imagick. The **Custom blur** action activates the editor's local blur layer tool, so regions can be moved, resized, reordered or removed without another AI request. Automatic face blur creates a temporary result and adds it to the session history. Accepted previews are cleaned up when the editor closes, subject to asset deletion permissions. Abandoned previews older than 24 hours are removed during Craft's garbage collection. AI source previews remain available for one hour; if a source expires, the editor reports it without reverting to the original. The browser composition can still be saved or downloaded.

The AI action endpoints are control-panel only and require the **Use AI image tools** permission.

WebP editing requires WebP support in Craft’s image driver on both the web server and queue worker. The editor uses PNG for temporary previews and browser uploads, then encodes WebP when you save or keep the result. Browsers without WebP export support download a PNG. For animated WebP files, select a still frame first.

#### Change format

**AI tools → Change format** turns an image into another aspect ratio and size, for example a 9:16 phone photo into a 16:9 header image. Choose a preset (**16:9**, **4:5**, **1:1**, **9:16**, **3:2**) or **Custom**, adjust the width and height if needed, and pick how the new format is filled:

- **Crop** cuts the image to the new ratio around the asset's focal point. Instant and local (no AI). The suggested size keeps the cropped pixels without upscaling.
- **Fit with blurred background** keeps the whole image and fills the new area with a blurred, enlarged copy of it. Instant and local; requires Imagick.
- **AI extend** asks the selected provider to continue the scene into the new area, with optional instructions such as `continue the beach and the sky`. The plugin sends a canvas with the image in the centre; OpenAI also receives a mask so only the new area is painted, with an exact size for `gpt-image-2` and the closest standard size for older GPT image models. Afterwards the original's own pixels are placed back in the centre with a soft edge, so the subject stays sharp and unchanged with every provider. Requires Imagick and the provider's API key.

While the panel is open, the stage shows a live preview of the new format: the exact crop around the focal point, the blurred fit, or for AI extend the layout with the areas the AI will fill marked. The AI result itself appears after the queued job finishes.

The result becomes the current editor image automatically. Crop, resize, enhance and add layers in any order, then click **Save image** once. Existing layers move and scale with the image; layers outside a crop remain in the document and can be repositioned or restored with undo. The live format preview includes layers. **Undo/Redo** restores the dimensions, base image and layer positions together. Only the final save replaces the asset file (same asset ID and relations, new dimensions), requiring Craft's **Replace files** permission. Formats must be 64–8192 pixels per edge, at most 24 megapixels, and between 1:4 and 4:1 (1:3 to 3:1 for AI extend). Check field requirements such as minimum width after changing the format of an existing asset.

#### Upload Requirement Assistant

Enable **Assist image uploads that do not meet field requirements** on the **Volumes** settings tab to replace Craft's generic “asset is not selectable” message for repairable image uploads. The assistant applies to the asset fields selected under **Enable Image Enhancer tools in these asset fields**.

When an uploaded image fails a width, height, or file-size selection condition, the plugin keeps it in Craft's temporary upload folder and shows a modal with:

- The filename, current dimensions, file size, and failed field rules.
- A proportional local resize using Craft's configured GD or Imagick image driver.
- Queued AI enhancement using the configured provider, including the before/after comparison.
- A discard action that permanently removes the temporary upload.

After local or AI processing, the plugin evaluates the complete field selection condition again. Only a passing image is moved into the field's configured upload folder and selected in the field. Unsupported failures continue through Craft's normal rejection path, and closing or discarding the assistant cleans up the temporary asset.

### Asset Volumes

Select the asset volumes that should be analyzed. Images uploaded to other volumes are skipped.

## Usage

1. Enter an OpenAI API key for analysis.
2. Make sure **Run quality check on upload** is turned on under **Utilities → Image Enhancer**.
3. Choose a model or keep **Latest available model** selected.
4. Select the asset volumes that should be checked.
5. Choose whether low-scoring images should be enhanced and replaced, or whether every uploaded image should always be enhanced.
6. If using AI enhancement, choose the AI image provider and enter the required provider API key.
7. Configure Slack and/or email notifications if needed.
8. Upload a JPEG or PNG image asset to a selected volume.

When **Enhancement mode** and **Run quality check on upload** are both enabled, the plugin queues an analysis job immediately after upload. If the returned score is below the configured threshold, enabled enhancement and notifications are run. With enhancement mode disabled, new uploads do not create an automatic analysis job.
The queue job reports milestone progress while it loads the asset, runs the quality check, enhances/replaces the image, and sends notifications. If runtime prompt overrides are set in **Utilities → Image Enhancer**, queued enhancement and face-blur jobs use those prompts instead of the project-config defaults.

To troubleshoot a queue run, enable debug logging and watch Craft's web log:

```bash
tail -f storage/logs/web.log | grep 'ImageEnhancer DEBUG'
```

Debug output includes the PHP process user, original asset ownership, temporary replacement ownership, and final replaced file ownership so server permission issues can be traced.

## Development checks

Regression checks (some use framework classes from Composer; run against both supported Craft versions):

```bash
for t in tests/*.php; do php "$t"; done
node tests/editor-document.js
node tests/editor-session.js
```

- `tests/openai-models.php`: OpenAI model discovery, cache expiry, credential changes, fallbacks, and OpenAI/Grok request validation.
- `tests/controllers-security.php`: status ownership, cancel scoping, and preview binding.
Static analysis includes analysis-only contracts for optional MCP Tools and AI Assistant integrations. Native Craft probes still require their guarded external test site; missing bootstrap files fail explicitly.

- `tests/mcp-safe-errors.php`: durable error classification, wrapped HTTP failures, uncertain transport outcomes and suppression of sensitive request/response details.
- `tests/storage-access.php`: an unwritable storage folder is found and named in the failure message.
- `tests/jobs-helpers.php`: score parsing, face boxes, file-size targets, retry classification, and download host checks.
- `tests/settings-validation.php`: settings validation rules.
- `tests/custom-edit-presets.php`: Quick action presets (unique keys, concise prompts, all of them combined within the instruction limit).
- `tests/enhance-prompt.php`: the default Enhance prompt removes overlays (captions, logos, watermarks) but keeps in-scene text, and saved copies of earlier defaults upgrade to it.

## Current Limitations

- Only newly uploaded image assets are analyzed.
- Only JPEG and PNG files are analyzed. Files are read through Craft's filesystem API, so remote volumes work, but generated videos are kept in node-local temporary storage and are not shared across multiple web nodes.
- AI enhancement can alter image details more than Imagick safe optimization, depending on the selected provider, configured prompt, and model output.
- Custom edits are generative and can intentionally alter image content or composition. Always review the before/after preview before keeping the result.
- The upload requirement assistant repairs numeric width, height, and file-size selection conditions while preserving the source aspect ratio. Other failed selection-condition rules remain non-repairable.

- `tests/browser/asset-button-refresh.cjs`: native Craft card refreshes, duplicate-button cleanup and repeated asset saves in the isolated audit site (Puppeteer driver supplied by `IE_BROWSER_DRIVER`).
- `tests/editor-images.php`: composite format, byte-size, dimension, and pixel bounds.
- `tests/reformat-geometry.php`: format validation, focal-point crop boxes, canvas placement, default sizes, and OpenAI output sizes.
- `tests/editor-document.js`: layers, transformed hit testing, locks, visibility, history, and document limits.
- `tests/editor-session.js`: consecutive AI and format results, preserved layers and dimensions, undo/redo source selection, and session cleanup tracking.
- `tests/editor-http.py`: real authenticated source and upload checks, including CSRF, stale versions, invalid bytes, preview ownership, and a successful native asset replacement.

Run the HTTP checks only on a disposable test asset (the final assertion replaces its file):

```bash
EDITOR_TEST_PASSWORD='local-test-password' python3 tests/editor-http.py http://localhost:8404 ASSET_ID admin
EDITOR_TEST_PASSWORD='local-test-password' python3 tests/editor-http.py http://localhost:8405 ASSET_ID admin
```

Use separate browser sessions or distinct hostnames when testing the two Docker sites: localhost ports share cookies. Manual coverage should include drawing and transforming layers, image import, blur, visibility/locking/order, undo/redo, unsaved-close protection, resize/maximize and mobile layout, AI preview acceptance/discard, save/reopen, and denied replacement permissions. Test AI responses with a local HTTP mock when provider keys are unavailable; do not confuse simulated responses with live provider verification.


### Temporary MCP image candidates (3.8+)

Use `image_enhance` with `outputMode: "temporary"` to inspect generated pixels before creating a Craft asset. The default `asset` mode preserves existing integrations. Poll `image_enhancement_status`: `awaiting_review` means processing finished successfully, with no asset yet. AI Assistant's updated integration can read the private `enhancement://` preview locally; signed-in owners can open `result.reviewUrl` in the CP. These are not public image URLs.

Choose exactly one source: an existing JPEG, PNG or still WebP `sourceAssetId`; an owned AI Assistant `sourceUploadId` with `sourceAssetId: null`; or an owned temporary `sourceOperationId` with `sourceAssetId: null`. Keep intermediate candidates until their dependent operation finishes. Uploaded sources use AI Assistant's configured upload destination unless a draft field supplies one. Original uploads must still exist when the worker starts; successfully generated pixels remain savable after the upload expires.

Call `image_enhancement_save(operationId)` only for the inspected, chosen result. It rechecks permissions, creates one native asset and performs any originally requested draft attachment. Duplicate saves return that same result without generating again. Draft conflicts preserve the saved image without overwriting editor changes. `image_enhancement_discard(operationId)` removes only a private candidate, never a Craft asset or entry. Save, discard, worker replay and GC share the operation mutex. Abandoned candidates use the existing 30-day Craft GC cleanup; minimal idempotency records remain. No migration is needed.

The enhanced AI Assistant review flow presents the private candidate before promotion. Other MCP clients must implement their own review UI. Provider costs still apply to generated candidates even if discarded. This mode does not change other plugins' download/import behavior.

The guarded native integration fixture is `tests/craft-candidates.php`: run it in Docker with `CRAFT_DB_DATABASE=ai_assistant_review_candidates`, a disposable copy of a Craft test database with MCP Tools and AI Assistant installed, and the test site's vendor autoloader as its first argument. It refuses other database names. It creates its test assets under private `/tmp` storage, uses local crops instead of paid providers, and verifies the assistant integration against `/workspace/Codex/craft-plugins/craft-ai-assistent`.

MCP image operations accept still WebP uploads and assets alongside JPEG and PNG. A WebP source is converted privately to PNG before processing. Cropping and padding use local image tools. The original file is preserved.
