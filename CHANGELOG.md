# laravel-trustup-media-io

## 2.2.0

### Minor Changes

- af80853: Add timeouts to media reads, searches and uploads

  - Stop an unanswered read or search after 3 seconds by default, report it and return a failed result
  - Stop an unanswered upload after 10 seconds by default, report it and return a failed result
  - Accept `TRUSTUP_MEDIA_IO_READ_TIMEOUT` and `TRUSTUP_MEDIA_IO_UPLOAD_TIMEOUT` to override the limits, where 0 or an empty value means no limit
  - Keep the 30 second framework default for deletions
  <!-- release-note: impact=internal linear=TDD-8403 -->

## 2.1.1

### Patch Changes

- 10b97ce: Require laravel-trustup-media-io-common ^2.0.2, which fixes base64 detection crashing on raw content containing ';base64,'.

## 2.1.0

### Minor Changes

- 4432075: Add MediaEndpoint::search (POST payload lookup) and use it to load external media relations, preventing HTTP 414 failures that silently dropped media on large uuid batches. Requires trustup-io-media with the POST /media/search route.

## 2.0.1

### Patch Changes

- 84e5ffb: Add changeset release infrastructure + bun

## 1.4.0

### Minor Changes

- 91e53fb: Allow to create files with explicit naming easily.
