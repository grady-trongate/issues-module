<?php
/**
 * Issues_model - Handles data operations for issue records.
 *
 * Demonstrates proper data conversion patterns and separation
 * of concerns between database operations and presentation logic.
 */
class Issues_model extends Model {
    
    private string $table_name = 'issues';

    /**
     * Return the list of searchable column names (used by the controller for validation).
     *
     * @return array<string>
     */
    public function get_searchable_columns(): array {
        return ['issue_headline'];
    }

    /**
     * Get issue form data from POST and prepare it for database or view display.
     *
     * @return array Form data with proper types
     */
    public function get_data_from_post(): array {
        return [
            'issue_headline' => post('issue_headline', true),
            'resolved' => (int) (bool) post('resolved', true)
        ];
    }

    /**
     * Get the opening comment body from POST.
     *
     * Kept separate from get_data_from_post() because this value belongs
     * to the issue_comments table, not to the issues table. Newlines are
     * preserved (no whitespace collapsing) so multi-line comments survive.
     *
     * @return string Trimmed comment body.
     */
    public function get_comment_body_from_post(): string {

        $comment_body = post('comment_body');
        if ($comment_body === '') {
            $str = '


';
            return $str.'Please post your response on this page when you\'re finished';
        } else {
            return trim((string) post('comment_body'));
        }

    }

    /**
     * Retrieve a single record from the database by ID.
     *
     * @param int $update_id Record ID.
     * @param bool $prepare_for_display Whether to pass the record through prepare_record_for_display().
     * @return array|bool Associative array on success or false on failure.
     */
    public function get_data_from_db(int $update_id, bool $prepare_for_display = false): array|bool {
        $record_obj = $this->db->get_where($update_id, $this->table_name);

        if ($record_obj === false) {
            return false;
        }

        if ($prepare_for_display === true) {
            $record_obj = $this->prepare_record_for_display($record_obj);
        }

        return (array) $record_obj;
    }

    /**
     * Retrieve a record for editing or delete confirmation (no display transformations).
     *
     * @param int $update_id Record ID.
     * @return array|bool Associative array on success or false on failure.
     */
    public function get_data_for_edit(int $update_id): array|bool {
        return $this->get_data_from_db($update_id, false);
    }

    /**
     * Find a record by ID and return it as an object.
     *
     * @param int $update_id Record ID.
     * @return object|bool Record object on success or false on failure.
     */
    public function find_by_id(int $update_id): object|bool {
        return $this->db->get_where($update_id, $this->table_name);
    }

    /**
     * Fetch paginated issues records.
     *
     * @param int $limit Records per page
     * @param int $offset Records to skip
     * @return array<object>
     */
    public function fetch_records(int $limit, int $offset): array {
        $sql = $this->comment_stats_select().' ORDER BY i.id DESC LIMIT '.$limit.' OFFSET '.$offset;
        return $this->db->query($sql, 'object');
    }

    /**
     * Base SELECT with per-issue comment aggregates.
     *
     * "Date Created" is the opening comment's timestamp — an issues row has
     * no timestamp of its own, and the opening comment is always written in
     * the same request as the issue. "Number of Responses" is the comment
     * count minus one, because the first comment is the issue's opening
     * description rather than a response to it.
     *
     * @return string SQL SELECT fragment (no WHERE/ORDER/LIMIT).
     */
    private function comment_stats_select(): string {
        return 'SELECT i.*, '
            .'(SELECT MIN(c.date_created) FROM issue_comments c WHERE c.issue_id = i.id) AS first_comment_date, '
            .'(SELECT COUNT(*) FROM issue_comments c WHERE c.issue_id = i.id) AS comment_count '
            .'FROM '.$this->table_name.' i';
    }
    
    /**
     * Count all issues records in the database table.
     *
     * @return int Total number of issues records.
     */
    public function count_all(): int {
        return $this->db->count($this->table_name);
    }

    /**
     * Search issues records across searchable columns.
     *
     * @param string $query The search query string.
     * @param string $column Specific column to search, or empty string to search all.
     * @param int $limit Maximum records to return.
     * @param int $offset Records to skip.
     * @return array<object>
     */
    public function search_records(string $query, string $column, int $limit, int $offset): array {
        $searchable_columns = $this->get_searchable_columns();

        // Validate column against whitelist before interpolating into SQL.
        if ($column !== '' && !in_array($column, $searchable_columns, true)) {
            $column = '';
        }

        if ($column !== '') {
            $sql = $this->comment_stats_select().' WHERE i.'.$column.' LIKE :query ORDER BY i.id DESC LIMIT '.$limit.' OFFSET '.$offset;
        } else {
            $conditions = [];
            foreach ($searchable_columns as $col) {
                $conditions[] = 'i.'.$col.' LIKE :query';
            }
            $sql = $this->comment_stats_select().' WHERE ('.implode(' OR ', $conditions).') ORDER BY i.id DESC LIMIT '.$limit.' OFFSET '.$offset;
        }

        return $this->db->query_bind($sql, ['query' => '%'.$query.'%'], 'object');
    }

    /**
     * Count search results for issues records.
     *
     * @param string $query The search query string.
     * @param string $column Specific column to search, or empty string to search all.
     * @return int Number of matching records.
     */
    public function count_search_results(string $query, string $column): int {
        $searchable_columns = $this->get_searchable_columns();

        // Validate column against whitelist before interpolating into SQL.
        if ($column !== '' && !in_array($column, $searchable_columns, true)) {
            $column = '';
        }

        if ($column !== '') {
            $sql = 'SELECT COUNT(*) as total FROM '.$this->table_name.' WHERE '.$column.' LIKE :query';
        } else {
            $conditions = [];
            foreach ($searchable_columns as $col) {
                $conditions[] = $col.' LIKE :query';
            }
            $sql = 'SELECT COUNT(*) as total FROM '.$this->table_name.' WHERE ('.implode(' OR ', $conditions).')';
        }

        $result = $this->db->query_bind($sql, ['query' => '%'.$query.'%'], 'object');
        return (int) ($result[0]->total ?? 0);
    }

    /**
     * Prepare multiple issues records for display in list views.
     *
     * @param array $rows Array of issue record objects from database
     * @return array Array of objects with formatted display fields
     */
    public function prepare_records_for_display(array $rows): array {
        $prepared = [];
        foreach ($rows as $row) {
            $prepared[] = $this->prepare_record_for_display($row);
        }
        return $prepared;
    }

    /**
     * Prepare raw issue database data for display in views.
     *
     * @param object $record_obj Raw data from database
     * @return object Enhanced data with formatted fields
     */
    public function prepare_record_for_display(object $record_obj): object {
        $record_obj->issue_headline = trim($record_obj->issue_headline);
        $record_obj->resolved = ($record_obj->resolved == 1) ? 'yes' : 'no';
        $record_obj->author_name = $this->resolve_author_name(
            (int) ($record_obj->author_user_id ?? 0),
            (string) ($record_obj->author_name ?? '')
        );

        // Aggregates are only present on list queries (comment_stats_select()).
        if (isset($record_obj->comment_count)) {
            $record_obj->num_responses = max(0, ((int) $record_obj->comment_count) - 1);
        }

        $first_comment_date = (int) ($record_obj->first_comment_date ?? 0);
        $record_obj->date_created = ($first_comment_date > 0)
            ? date('jS F Y', $first_comment_date)
            : '—';

        return $record_obj;
    }

    /**
     * Resolve the identity to stamp on a new issue.
     *
     * The user id comes from the authenticated session. The display name is
     * read from the matching trongate_administrators row, so the browser
     * never supplies its own identity.
     *
     * @param int $user_id Authenticated trongate_users id.
     * @return array{author_user_id:int|null,author_name:string}
     */
    public function get_author_identity(int $user_id): array {
        if ($user_id < 1) {
            return ['author_user_id' => null, 'author_name' => 'Unknown'];
        }

        $rows = $this->db->query_bind(
            'SELECT username FROM trongate_administrators WHERE trongate_user_id = :user_id LIMIT 1',
            ['user_id' => $user_id],
            'object'
        );

        $name = trim((string) ($rows[0]->username ?? ''));

        return [
            'author_user_id' => $user_id,
            'author_name' => ($name !== '') ? $name : ('User #'.$user_id)
        ];
    }

    /**
     * Return the current display name for an author.
     *
     * When the author has a matching administrator row the name is read live
     * from that record; otherwise the snapshot stored with the issue is used.
     *
     * @param int $user_id Author's trongate_users id (0 when unknown).
     * @param string $fallback Snapshot name stored on the issue.
     * @return string Display name.
     */
    private function resolve_author_name(int $user_id, string $fallback): string {
        if ($user_id > 0) {
            $rows = $this->db->query_bind(
                'SELECT username FROM trongate_administrators WHERE trongate_user_id = :user_id LIMIT 1',
                ['user_id' => $user_id],
                'object'
            );

            $name = trim((string) ($rows[0]->username ?? ''));
            if ($name !== '') {
                return $name;
            }
        }

        $fallback = trim($fallback);

        return ($fallback !== '') ? $fallback : 'Unknown';
    }

    /**
     * Create a new issue record.
     *
     * @param array $data Issue data
     * @return int Returns the ID of the newly created record
     */
    public function create_new_record(array $data): int {
        return $this->db->insert($data, $this->table_name);
    }

    /**
     * Update an existing issue record.
     *
     * @param int $update_id The ID of the record to update
     * @param array $data The data to update
     * @return void
     */
    public function update_record(int $update_id, array $data): void {
        $this->db->update($update_id, $data, $this->table_name);
    }

    /**
     * Delete a issue record.
     *
     * @param int $update_id The ID of the record to delete
     * @return void
     */
    public function delete_record(int $update_id): void {
        $this->db->delete($update_id, $this->table_name);
    }
}
