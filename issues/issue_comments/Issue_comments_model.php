<?php
/**
 * Issue_comments_model - Handles data operations for issue comments
 * and for the agent registry.
 *
 * Only Issue_comments (this module's controller) may use this model.
 * Other modules call the controller's public methods instead.
 */
class Issue_comments_model extends Model {

    private string $table_name = 'issue_comments';
    private string $agents_table = 'issue_agents';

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
     * Fetch every comment belonging to a single issue, oldest first.
     *
     * Ordering is oldest-to-newest (date_created, then id as a stable
     * tie-breaker) so comments read as a conversation. Records are passed
     * through prepare_record_for_display() like any other display query.
     *
     * @param int $issue_id The parent issue id.
     * @return array<object> Comments ordered oldest first ([] when none).
     */
    public function fetch_for_issue(int $issue_id): array {
        if ($issue_id < 1) {
            return [];
        }

        $sql = 'SELECT * FROM '.$this->table_name
            .' WHERE issue_id = :issue_id'
            .' ORDER BY date_created ASC, id ASC';

        $rows = $this->db->query_bind($sql, ['issue_id' => $issue_id], 'object');

        return $this->prepare_records_for_display($rows);
    }

    /**
     * Resolve an agent identity from a plain-text posting token.
     *
     * Tokens are stored only as SHA-256 hashes; the plain token is shown
     * once when the agent is created and never persisted. Inactive agents
     * resolve to false, exactly like an unknown token.
     *
     * @param string $token Plain-text agent token from the request.
     * @return object|false Agent row (id, trongate_user_id, display_name) or false.
     */
    public function get_agent_by_token(string $token): object|false {
        $token = trim($token);

        if ($token === '') {
            return false;
        }

        $hash = hash('sha256', $token);

        $sql = 'SELECT id, trongate_user_id, display_name'
            .' FROM '.$this->agents_table
            .' WHERE token_hash = :token_hash AND active = 1'
            .' LIMIT 1';

        $rows = $this->db->query_bind($sql, ['token_hash' => $hash], 'object');

        if (empty($rows)) {
            return false;
        }

        $agent = $rows[0];

        $this->db->query_bind(
            'UPDATE '.$this->agents_table.' SET last_used_at = :now WHERE id = :id',
            ['now' => time(), 'id' => $agent->id]
        );

        return $agent;
    }

    /**
     * Prepare multiple issue comments records for display in views.
     *
     * @param array $rows Array of issue comment record objects from database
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
     * Prepare raw issue comment database data for display in views.
     *
     * @param object $record_obj Raw data from database
     * @return object Enhanced data with formatted fields
     */
    public function prepare_record_for_display(object $record_obj): object {
        $record_obj->comment_body = trim($record_obj->comment_body);

        // The author_user_id is authoritative. When it maps to an
        // administrator, the current username is the display name; agents
        // and legacy rows fall back to the snapshot taken at write time.
        $name = $this->resolve_author_name(
            (int) ($record_obj->author_user_id ?? 0),
            (string) ($record_obj->author_name ?? '')
        );

        $record_obj->author_name = $name;
        $record_obj->author_initials = $this->get_initials($name);
        $record_obj->author_colour = $this->get_author_colour($name);

        return $record_obj;
    }

    /**
     * Resolve the current display name for a comment author.
     *
     * @param int $user_id Author's trongate_users id (0 when unknown).
     * @param string $fallback Snapshot name stored with the comment.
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
     * Build up to two initials for an author name.
     *
     * @param string $name Display name.
     * @return string Uppercase initials ("?" when the name is empty).
     */
    private function get_initials(string $name): string {
        $parts = preg_split('/\s+/', trim($name));
        $initials = '';

        if (!empty($parts[0])) {
            $initials .= mb_substr($parts[0], 0, 1);
        }

        if (count($parts) > 1) {
            $initials .= mb_substr(end($parts), 0, 1);
        }

        $initials = mb_strtoupper($initials);

        return ($initials === '') ? '?' : $initials;
    }

    /**
     * Deterministic per-author colour so the same name always looks the same.
     *
     * @param string $name Display name.
     * @return string Hex colour.
     */
    private function get_author_colour(string $name): string {
        $palette = ['#2f6f9f', '#8a5a2b', '#3d7a5a', '#7a4a8a', '#a14a4a', '#4a6a8a', '#7a6a2b'];
        $index = abs((int) crc32(mb_strtolower($name))) % count($palette);

        return $palette[$index];
    }

    /**
     * Create a new issue comment record.
     *
     * @param array $data Issue Comment data
     * @return int Returns the ID of the newly created record
     */
    public function create_new_record(array $data): int {
        // A brand-new comment has never been edited.
        if (!array_key_exists('last_updated', $data)) {
            $data['last_updated'] = 0;
        }

        return $this->db->insert($data, $this->table_name);
    }

    /**
     * Update an existing issue comment record.
     *
     * Every update stamps 'last_updated' with the current unix timestamp
     * so views can tell an edited comment from one posted as-is.
     *
     * @param int $update_id The ID of the record to update
     * @param array $data The data to update
     * @return void
     */
    public function update_record(int $update_id, array $data): void {
        $data['last_updated'] = time();
        $this->db->update($update_id, $data, $this->table_name);
    }

    /**
     * Delete every comment belonging to an issue.
     *
     * Used when the parent issue is deleted so its comments are removed
     * with it rather than left orphaned (issue_id = 0).
     *
     * @param int $issue_id The parent issue id.
     * @return int Number of comments deleted.
     */
    public function delete_by_issue_id(int $issue_id): int {
        if ($issue_id < 1) {
            return 0;
        }

        $sql = 'SELECT COUNT(*) AS total FROM '.$this->table_name.' WHERE issue_id = :issue_id';
        $rows = $this->db->query_bind($sql, ['issue_id' => $issue_id], 'object');
        $total = isset($rows[0]) ? (int) $rows[0]->total : 0;

        $sql = 'DELETE FROM '.$this->table_name.' WHERE issue_id = :issue_id';
        $this->db->query_bind($sql, ['issue_id' => $issue_id]);

        return $total;
    }

    /**
     * Delete a issue comment record.
     *
     * @param int $update_id The ID of the record to delete
     * @return void
     */
    public function delete_record(int $update_id): void {
        $this->db->delete($update_id, $this->table_name);
    }
}
