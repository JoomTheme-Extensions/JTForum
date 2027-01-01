# JT Forum 1.5.1 Stable · JED review notes

- The toolbar encodes the fixed Joomla logout return path using Base64.
- AttachmentStorage::readLegacy decodes old 0.7.0 attachment payloads with strict Base64 decoding.
- MemberTrait encodes the resized profile avatar for storage and display.
- Forum HtmlView uses the Joomla com_users login return URL format.
- The Privacy plugin encodes binary attachments for user data export.
- AttachmentPolicy reads a little-endian RIFF length by comparing the packed expected length to check WebP file size.
- SupportFields and SupportoptionsRule reject ASCII control characters including DEL.

These operations process data. They do not hide executable PHP or backlinks.

The privacy plugin imports Joomla\Component\Privacy\Administrator\Plugin\PrivacyPlugin directly from com_privacy. No legacy class alias is used.

MemberTrait re-encodes a cropped JPEG thumbnail using GD. Base64 is used for the thumbnail data URI and privacy export. Uploaded originals are not retained.

The publisher confirms authorization for the domain joomlatr.org. JED Checker 3.4.0 reports TM1 for each of the seven manifests based on the substring in the host. The original author URL is retained for review.
