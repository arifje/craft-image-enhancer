# Changelog

## 3.11.1 - 2026-12-17

- Fix the Enhance button rejecting still WebP assets in enabled control panel fields. Editing uses temporary PNG copies and saves back to WebP with the original asset ID and filename.
- Explain when an animated WebP needs a still frame or the server lacks WebP support.

## 3.11.0 - 2026-12-10

- Add an **Edit Enhance prompt** link below the Enhance button in the Image Enhancer window. It opens **Utilities → Image Enhancer** in a new tab at the AI enhancement prompt override. Only users who can open that utility see the link; users who are not admins see **View Enhance prompt** because only admins can change the override.

## 3.10.0 - 2026-12-10

- Split Quick actions from Custom edit. **Quick actions** is its own button with only the preset buttons and an **Apply quick action** button; **Custom edit** shows only your own instruction field. The two are never combined in one request.
- The default **Enhance** prompt now also removes overlays that are not part of the real scene: captions, subtitles, lower thirds, titles, logos, watermarks, channel bugs, stickers, timestamps, hashtags and screenshot interface elements. Text and logos that physically exist in the scene (signs, products, clothing) are kept. Sites that still have the previous default saved in their settings get the new default automatically; custom prompts and Utility overrides are unchanged.

## 3.9.0 - 2026-12-09

- Add quick edits to Custom edit: one-click presets to remove logos and watermarks, overlaid text and captions, screenshot interface elements or background people, clean up clutter, reduce glare, fix lighting, restore an old photo, or add a soft background blur. Combine several and add your own instructions; the presets only describe the edit, the provider and approval flow are unchanged.

## 3.8.3 - 2026-12-08

- Say plainly when an image operation cannot write in `storage/image-enhancer` or the temporary folder, which happens when the queue runs as another system user than the website. The message names the folder and the system user, and the check runs before the provider is called, so no paid request is lost on it.
- Write the real cause of an unexpected processing failure to the server log. The tool answer still only shows the error type.

## 3.8.2 - 2026-11-30

- Accept still WebP files from private assistant uploads and existing assets. Image operations use a temporary PNG and preserve the original file.

## 3.8.1 - 2026-11-21

- Show bounded, redacted provider rejection reasons, error codes, parameters and request IDs in MCP failures and Craft queue details.
- Include processing stage, operation, provider/model, input dimensions/type/bytes and target dimensions to make failures actionable.
- Preserve the original failure details when a failed job is manually retried without repeating a paid provider request.

## 3.8.0 - 2026-11-17

- Add private MCP enhancement candidates with authenticated previews, explicit save/discard, idempotent promotion and GC cleanup. Preserve legacy immediate asset creation by default.
- Process private AI Assistant uploads and chain temporary candidates without creating intermediate assets. Preserve original files and enforce ownership, permissions and draft conflict checks.
- Add native Docker integration tests for candidate lifecycle, concurrent actions, failure cases, expiry and assistant review approval/rejection.

## 3.7.2 - 2026-11-16

- Fix full-project static analysis for optional AI Assistant integration tests, mutable provider request capture and policy assertions. Guard missing isolated Craft bootstraps with actionable errors. No production behavior changes.

## 3.7.1 - 2026-11-16

- Retain safe HTTP status and failure categories in MCP operation status and queue errors, with the operation ID. Keep raw provider responses, request URLs and unexpected exception messages private; failed paid operations are not retried automatically.

## 3.7.0 - 2026-11-14

- New MCP operation `enhance` for `image_enhance`: what the Enhance button of the control panel does. The provider gets the site's own enhancement prompt and the tuning levels for clarity, contrast, colour and noise, so the picture comes back clearer (sharper, less noise and blur, better colour and light) with the same people, objects and framing. Before, agents had only `preserve_scene`, whose fixed prompt allows only "exposure, colour balance and mild noise", so a thumbnail or social card made through MCP had the right size but not the better quality that the Enhance button gives.
- `enhance` keeps the picture's ratio. Dimensions or a ratio that differ from the picture's by more than 1 % are refused before anything is queued, with what to do instead: change the ratio with `crop` or `generative_expand`, and enhance that result (or the other way round). A provider picture whose ratio differs from the source by more than 4 % fails instead of being cut off; a smaller difference is trimmed at the edges.
- `instructions` are optional for `enhance` and are added after the site's prompt as extra direction; they never replace it.
- `image_enhancement_options` lists `enhance` for each provider and in the operations, and status and provenance report `enhancementPrompt` (`site-default` for `enhance`, `preservation` for `preserve_scene`).
- `preserve_scene`, `crop`, `pad` and `generative_expand` work as before. No migration.

## 3.6.1 - 2026-11-11

- An MCP image enhancement of a freshly made image (a frame taken from a video, a new upload) failed with "The source asset changed after submission". The request remembered when the asset record was last saved, and plugins save a new asset again right after upload (transforms, metadata, renaming) without touching the image. The check now compares the image file itself (size, dimensions and the file's modified time), so only a replaced file stops the request. Requests queued before this release keep their old check.

## 3.6.0 - 2026-11-11

- The MCP image tools now also work when called from inside Craft, such as by the AI assistant through MCP Tools' `LocalClient`. They used to accept only an HTTP token and refused those calls with "Connect over HTTP with a user-bound Craft MCP Tools token".
- Queued requests store who started them (a token, or the Craft user and scope of a local call) through MCP Tools' `Caller`, and check it again before the paid call and before attaching. Requests queued before this release keep their token check.
- Requires Craft MCP Tools 1.8 or later when installed alongside it.

## 3.5.0 - 2026-11-02

- Remember the last explicitly selected Layers or AI tools tab across editor sessions and page reloads.
- Return to the chosen tab after accepting an AI result; automatic tool and processing switches do not overwrite the preference.
- Keep tab controls usable when browser storage is unavailable.

## 3.4.1 - 2026-11-01

- Clarify MCP operation and native Craft queue identifiers while preserving `requestId` and `jobId` aliases.
- Report native queue progress, failures, retries, expired reservations and missing jobs separately from durable image and attachment outcomes, without writes during polling.
- Retain failed processing in Craft's queue manager and reuse its original job for storage recovery, with guards against repeating paid work.
- Compact completed MCP request details after 30 days through Craft GC while retaining idempotency, provenance, output assets and recoverable operations.

## 3.4.0 - 2026-11-01

- Keep the before/after comparison visible after accepting AI results into the editing session. Reopen it at any time to compare the original image with the current composition.
- Add a light/dark theme toggle in the editor header and remember the choice in the browser.
- Preserve editable layers, undo/redo, subsequent enhancements and the single final save while comparing.
- Add native browser coverage for persistent comparison, keyboard controls, continued editing, responsive light-theme layout and theme persistence.

## 3.3.0 - 2026-10-31

- Add optional native Craft MCP Tools for enhancement discovery, queued image processing and read-only status.
- Preserve source assets, validate exact output pixels, and save separate results using shared provider and format processing.
- Support explicitly selected unpublished draft Assets fields and exclusive nested ownership, native upload destinations, relation replacement and human-edit conflict detection.
- Persist idempotency, provenance and generation/storage/attachment outcomes; recover retained images after storage failure without another provider call.
- Require live user/token permissions, disclose AI costs and fidelity limits, and keep provider diagnostics and credentials out of tool responses.
- Add the schema 1.3.0 migration, MCP examples and isolated native integration coverage. Run `php craft up` and restart queue workers after updating.

## 3.2.0 - 2026-10-30

- Combine crop, resize, fit and AI extend with AI enhancement and editable layers in one session, then save the finished image once.
- Keep layers aligned with format changes, include dimensions in undo/redo, and show the current composition in the live format preview.
- Use the current session image for subsequent format operations and accept resized final compositions within the existing image limits.
- Keep one Enhance button per asset card after Craft refreshes or saves an asset, and clean up existing duplicate buttons.

## 3.1.0 - 2026-10-30

- Combine successive AI enhancements, custom edits, automatic face blur, shapes, text, image layers and local blurs in one editor session, then save the finished image once.
- Apply AI results to the editor automatically and preserve each result in undo/redo history. Further AI edits use the currently selected base image while layers remain editable.
- Validate preview ownership and the original asset binding both when queueing and when processing another edit. Keep the original unchanged until the final save and clean up accepted previews when closing the session.

## 3.0.0 — 2026-10-21

### Breaking

- Require Craft CMS `^5.11.0` and PHP `^8.2`; Craft 4 sites must stay on 2.x until their application upgrade is complete.
- Remove Craft 4 utility registration and repaired-asset rendering branches.

### Development

- Add explicit PHPStan tooling and a complete Composer check script for static analysis, style and regression tests.
- See README for upgrade order and `docs/craft5-only-2026-10-21.md` for validation evidence and limitations.

## 2.2.1 — 2026-10-21

### Fixed

- Recognize selected Assets fields when Craft 5 assigns a different field layout handle.
- Recheck user, plugin and asset permissions before queued editor operations run, while preserving authorized temporary upload repair.
- Cancel late queued operations when an editor cancels before the enqueue response arrives.
- Reject malformed request parameters with HTTP 400 instead of PHP errors or unintended scalar casts.
- Handle malformed Google image and video response collections without PHP errors.

### Tested

- Added provider-response, native Craft 5 queue, browser, upload repair and permission regressions. See `docs/audit-2026-10-20.md` for exact coverage and remaining limitations.
