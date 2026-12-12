# Changelog

All notable changes to `local_aicourseindex` (AI Course Index) are documented
here. The format follows [Keep a Changelog](https://keepachangelog.com/),
versions follow Moodle's `YYYYMMDDXX` plugin-version convention with a
parallel semantic-style release name.

## [v0.6.0-beta] — 2026-12-12

First release: the shared base of the AI course plugins, taken out of
AI Forum Assistant v0.5.0-beta (now AI Forum Pro), which is its first user.

### Added

- **Index of the course materials**: what students can see (section summaries,
  activity descriptions, pages, books, and PDF, Word, PowerPoint, OpenDocument,
  notebook and text files of resources and folders), split into fragments and
  searched by words; refreshed when activities change and every night, only in
  the courses a plugin says it uses (hook
  `\local_aicourseindex\hook\courses_in_use`). For teachers, a report of what it
  could read of each activity and file, problems first.
- **The teacher's notes** for the assistant in each course, travelling with
  course backups.
- **The AI assistant's user** (Tiko by default), without login, with its name
  and picture from the site settings and "(AI assistant)" as its last name.
- **AI calls** through Moodle's AI subsystem, with students' names, email
  addresses, usernames and ID numbers replaced with `[STUDENT]` (site setting,
  on by default), and an **audit log** of every call and teacher decision; the
  texts sent and the responses are removed after 30 days (site setting).
- Privacy API provider, English and Spanish strings.

### Upgrade

- Installed next to AI Forum Assistant v0.5, it takes over that plugin's
  assistant user; AI Forum Pro v0.6's upgrade then moves the rest of the
  shared data here.
