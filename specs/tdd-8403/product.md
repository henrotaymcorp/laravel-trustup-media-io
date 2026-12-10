# Product Spec : Media calls stop waiting on an unreachable media server

Ticket : TDD-8403, branch `tdd-8403`

## Problem Statement

Applications that attach files to their records through this media package call the media server to read, search, upload and delete those files. Many of these calls happen while a person is waiting on a screen: loading a company shows its logo, opening a record shows its attachments.

Today the package sets no time limit on any of these calls. When the media server cannot be reached, each call waits up to 30 seconds before giving up. On 2026-12-10, during a network incident at the hosting provider, calls to the media server hung for 20 to 30 seconds or failed after about 19 seconds. Every waiting call held one of the worksite application's request workers, the workers ran out, and the whole application slowed down or failed for its users, not only the screens that show files.

In normal conditions these calls are fast. Measured on the media server from 3 to 9 December, 99 % of reads finish within 188 milliseconds, 99 % of searches within 320 milliseconds and 99 % of uploads within 1.4 seconds (99.9 % within 7 seconds). Deletions are slow by nature: they average 7 seconds and 95 % finish within 13 seconds.

The worksite application already works around this with its own copy of the limits, outside the package. Leaving the package alone means every other application relying on it keeps waiting 30 seconds per call during the next incident, and the worksite application keeps maintaining a local replacement of a package behavior.

## Actors

-   Consuming application : an application that reads, searches, uploads and deletes files through this package (for example, the worksite application showing a company logo or storing an attachment)

## Acceptance Criteria

### AC-1 : Reads and searches give up after a short limit

-   **Who** : Consuming application
-   **Given** : the media server does not answer
-   **When** : the consuming application reads or searches the files of a record through this package
-   **Then** : the system shall stop waiting after the read limit the consuming application configured, or after 3 seconds when it configured none, then report the failure to error monitoring and hand back a failed result, as it does today when the media server answers with an error

### AC-2 : Uploads give up after a longer limit

-   **Who** : Consuming application
-   **Given** : the media server does not answer
-   **When** : the consuming application uploads a file to a record through this package
-   **Then** : the system shall stop waiting after the upload limit the consuming application configured, or after 10 seconds when it configured none, then report the failure to error monitoring and hand back a failed result, as it does today when the media server answers with an error

### AC-3 : Deletions keep their current waiting time

-   **Who** : Consuming application
-   **Given** : the media server takes several seconds to answer
-   **When** : the consuming application deletes files through this package
-   **Then** : the system shall wait for the media server as long as it does today, with no short limit

## Edge Cases

-   A read, search or upload that the media server answers within its limit : the result is the same as today
-   A search and an upload are both sent the same way to the media server : each still gets its own limit, the search the read limit and the upload the upload limit

## Out of Scope

-   Retrying a call that reached its limit
-   A configurable limit for deletions
-   The limits of other packages or applications calling other servers

## Impacted repos

-   laravel-trustup-media-io : provider. Bounds each media call by kind with the default limits above and lets a consuming application adjust the read and upload limits through its configuration.
-   worksite-api : consumer. Needs the package's limits in place of its own copy, so it moves to the new package version and stops replacing the package behavior.
