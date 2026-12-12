# AI Course Index for Moodle

> **Beta (v0.6).** Free software, provided as is, without any warranty: see [Limitations and responsibility](#limitations-and-responsibility).

AI Course Index is the shared base of the AI course plugins by the author of [AI Grader Pro](https://github.com/HernanDiaz/moodle-local_aigrader). It does nothing on its own: install it with a plugin that uses it, and Moodle asks for it when you do. The first one is [AI Forum Pro](https://github.com/HernanDiaz/moodle-local_aiforumassist), which answers students' forum questions from the course materials.

What it keeps in one place for those plugins:

- **The index of the course materials.** What students can see in a course: the course and section summaries, activity names and descriptions, pages, books, and the files of resources and folders (PDF, Word, PowerPoint, OpenDocument, Jupyter notebooks, text). Hidden activities and sections are left out, so an answer never reveals something students cannot see. The text is split into fragments, and a search by words finds the ones that answer a question (it compares the first letters of each word, so "prácticas" finds "práctica"). The index is refreshed when activities change and every night, only in the courses where a plugin uses it.
- **What it could read.** For teachers, a report of each activity and file, with the problems first: scanned PDFs without text, empty files, videos and other files it cannot read, and links (it reads their name and description, not the page they point to).
- **The teacher's notes** for the assistant in each course: what students ask that is not in the materials (office hours, how the exam works). They travel with course backups.
- **The AI assistant's user** (Tiko by default): a user without login that signs what the plugins post by themselves, with the name and picture chosen in the site settings and "(AI assistant)" as its last name.
- **AI calls** through Moodle's AI subsystem, with students' names, email addresses, usernames and ID numbers replaced with `[STUDENT]` before anything is sent (site setting, on by default), and an **audit log** of every call and every teacher decision. The text sent and the AI's response are removed from the log after 30 days (site setting; 0 keeps them); the rest of each entry stays.

## Settings

Site administration > Plugins > Local plugins > AI Course Index:

- Keep students' names away from the AI.
- How long the log keeps the text sent to the AI.
- The assistant's name and picture (Tiko and the fox by default).

## For developers

A plugin that uses AI Course Index declares it in `version.php` (`$plugin->dependencies = ['local_aicourseindex' => 2026121300];`) and:

- listens to the hook `\local_aicourseindex\hook\courses_in_use` in its `db/hooks.php`, adding the courses where it is on, so their index is kept up to date;
- searches the materials with `\local_aicourseindex\content\retriever::search($courseid, $question)`; `content\course_facts::build()` and `content\dates::between()` give the course outline and its deadlines;
- reads the notes with `\local_aicourseindex\notes::get($courseid)`;
- calls the AI with `\local_aicourseindex\ai\client::generate()`, after removing names with `\local_aicourseindex\name_redactor`, and logs each call with `\local_aicourseindex\audit::ai_call()`, naming itself as the component; its privacy provider calls `audit::forget_items()` when it deletes a student's items;
- posts as `\local_aicourseindex\assistant::user_id()`, named `assistant::name()`.

## Privacy

The index holds no personal data. The log keeps the teacher behind each decision or tried question and, for 30 days by default, the text sent to the AI, which may quote students with their names replaced. The plugin implements Moodle's Privacy API: a user's entries can be exported, and deleting a user removes them from their entries and the texts they sent.

## Limitations and responsibility

- **No warranty.** It is free software under the GNU GPL v3 or later, provided "as is", without any warranty, to the extent permitted by law (sections 15 and 16 of the licence). Questions and bug reports are welcome in [GitHub issues](https://github.com/HernanDiaz/moodle-local_aicourseindex/issues), answered when the author can.
- **Your site is responsible for the data.** The plugins run on your site and send text to the AI provider your site configures; the author receives no data. Choose a provider whose terms suit you, and tell students.
- **The search is by words**, not by meaning: a question worded very differently from the materials, or in another language, may not find them.

## Requirements

- Moodle 4.5 or later (it uses the AI subsystem introduced in 4.5).
- For the plugins that use it, an AI provider configured in Site administration > AI > AI providers, with the "Generate text" action enabled.

## Tests

19 PHPUnit tests: splitting, indexing and searching the materials, the report of what it could read, deadlines, the courses that keep their index up to date, the teacher's notes, the assistant's user, name and picture, the audit log and its retention, backup and restore, uninstalling, and the privacy provider.

## Third-party code

[smalot/pdfparser](https://github.com/smalot/pdfparser) (LGPL 3.0+) reads the text of PDF files, with its dependency symfony/polyfill-mbstring (MIT); see `thirdpartylibs.xml`.

## License

GPL-3.0-or-later. Free, with no paid version.
