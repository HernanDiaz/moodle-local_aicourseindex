<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace local_aicourseindex;

use local_aicourseindex\ai\result;

/**
 * Audit log (table local_aicourseindex_log) of the AI course plugins: every AI call they make and every
 * teacher's decision on what they prepared. Each entry says which plugin wrote it and, optionally, what it is
 * about there (an item id, such as a draft answer).
 *
 * @package    local_aicourseindex
 * @copyright  2026 Hernán Díaz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class audit {
    /** @var int Default time the log keeps the text sent to the AI and its response: 30 days. */
    public const DEFAULT_RETENTION = 30 * 86400;

    /**
     * Record an AI call.
     *
     * @param string $component Plugin that made it, e.g. local_aiforumassist.
     * @param int $courseid Course.
     * @param string $action What it was for, named by the plugin (answer, preview, reminder...).
     * @param string $prompt Prompt sent (student names already replaced).
     * @param result $result Outcome of the call.
     * @param int $itemid What it produced or is about in that plugin, if anything.
     * @param int $userid Teacher who made the call (e.g. a preview), or 0 for the assistant's own work.
     * @return int Log row id.
     */
    public static function ai_call(
        string $component,
        int $courseid,
        string $action,
        string $prompt,
        result $result,
        int $itemid = 0,
        int $userid = 0
    ): int {
        global $DB;
        return (int) $DB->insert_record('local_aicourseindex_log', (object) [
            'courseid' => $courseid, 'component' => $component, 'itemid' => $itemid, 'userid' => $userid,
            'action' => $action, 'provider' => $result->provider, 'model' => $result->model,
            'prompthash' => hash('sha256', $prompt), 'prompt' => $prompt,
            'response' => $result->success ? $result->text : null, 'tokensin' => $result->tokensin,
            'tokensout' => $result->tokensout, 'durationms' => $result->durationms, 'error' => $result->error,
            'timecreated' => time(),
        ]);
    }

    /**
     * Link a logged entry to what it produced, once that exists.
     *
     * @param int $logid Log row.
     * @param int $itemid Item id in the plugin that wrote the entry.
     */
    public static function set_item(int $logid, int $itemid): void {
        global $DB;
        $DB->set_field('local_aicourseindex_log', 'itemid', $itemid, ['id' => $logid]);
    }

    /**
     * Record something that is not an AI call, such as a teacher's decision on a draft.
     *
     * @param string $component Plugin that records it.
     * @param int $courseid Course.
     * @param string $action What happened (publish, discard...).
     * @param int $itemid What it is about in that plugin.
     * @param int $userid Who did it.
     * @return int Log row id.
     */
    public static function record(string $component, int $courseid, string $action, int $itemid, int $userid): int {
        global $DB;
        return (int) $DB->insert_record('local_aicourseindex_log', (object) [
            'courseid' => $courseid, 'component' => $component, 'itemid' => $itemid, 'userid' => $userid,
            'action' => $action, 'durationms' => 0, 'timecreated' => time(),
        ]);
    }

    /**
     * Entries of one action of a plugin in a course since a moment, e.g. for a daily limit of AI calls.
     *
     * @param string $component Plugin.
     * @param int $courseid Course.
     * @param string $action Action.
     * @param int $since Timestamp.
     * @return int
     */
    public static function count_since(string $component, int $courseid, string $action, int $since): int {
        global $DB;
        return $DB->count_records_select(
            'local_aicourseindex_log',
            'courseid = :courseid AND component = :component AND action = :action AND timecreated >= :since',
            ['courseid' => $courseid, 'component' => $component, 'action' => $action, 'since' => $since]
        );
    }

    /**
     * Remove the text sent to the AI and the AI's response from log entries older than the site's retention time.
     * The rest of each entry (course, action, item, tokens, time) stays, for daily limits and the history.
     *
     * @param int $now Current time.
     * @return int Entries whose texts were removed.
     */
    public static function forget_old(int $now): int {
        global $DB;
        $keep = get_config('local_aicourseindex', 'logretention');
        $keep = $keep === false ? self::DEFAULT_RETENTION : (int) $keep;
        if ($keep <= 0) {
            return 0;
        }
        $params = ['before' => $now - $keep];
        $count = $DB->count_records_select(
            'local_aicourseindex_log',
            'timecreated < :before AND (prompt IS NOT NULL OR response IS NOT NULL)',
            $params
        );
        if ($count) {
            $DB->set_field_select('local_aicourseindex_log', 'prompt', null, 'timecreated < :before', $params);
            $DB->set_field_select('local_aicourseindex_log', 'response', null, 'timecreated < :before', $params);
        }
        return $count;
    }

    /**
     * Remove the text sent to the AI and its response from the entries about some items of a plugin, e.g. when a
     * student's data is deleted. The entries themselves stay, for daily limits and the history.
     *
     * @param string $component Plugin.
     * @param int[] $itemids Items.
     */
    public static function forget_items(string $component, array $itemids): void {
        global $DB;
        $itemids = array_values(array_filter(array_map('intval', $itemids)));
        if (!$itemids) {
            return;
        }
        foreach (array_chunk($itemids, 1000) as $chunk) {
            [$insql, $params] = $DB->get_in_or_equal($chunk, SQL_PARAMS_NAMED, 'item');
            $params['component'] = $component;
            $where = "component = :component AND itemid $insql";
            $DB->set_field_select('local_aicourseindex_log', 'prompt', null, $where, $params);
            $DB->set_field_select('local_aicourseindex_log', 'response', null, $where, $params);
        }
    }
}
